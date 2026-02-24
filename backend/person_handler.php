<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../Database/config.php';
require_once __DIR__ . '/auth_guard.php';

$action = $_POST['action'] ?? '';

if ($action !== 'read' && $action !== 'get_positions' && $action !== 'get_houses') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verifyCsrfToken($token)) {
        echo json_encode(['status' => 'error', 'message' => 'Security Token Invalid']);
        exit;
    }
}

function getLatestReading($conn, $meterId, $type = 'electric') {
    if (!$meterId) return 0;
    $table = ($type == 'electric') ? 'electric_readings' : 'water_readings';
    $sql = "SELECT current_reading FROM $table r JOIN residency_history h ON r.history_id = h.history_id WHERE h.{$type}_meter_id = :mid ORDER BY r.reading_date DESC, r.reading_id DESC LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->execute([':mid' => $meterId]);
    $reading = $stmt->fetchColumn();
    if ($reading !== false) return $reading;
    $col = ($type == 'electric') ? 'final_electric_reading' : 'final_water_reading';
    $stmt2 = $conn->prepare("SELECT $col FROM residency_history WHERE {$type}_meter_id = :mid AND move_out_date IS NOT NULL ORDER BY move_out_date DESC LIMIT 1");
    $stmt2->execute([':mid' => $meterId]);
    $final = $stmt2->fetchColumn();
    return ($final !== false) ? $final : 0;
}

// 1. Read Data
if ($action == 'read') {
    $page = isset($_POST['page']) ? (int)$_POST['page'] : 1;
    $limit = isset($_POST['limit']) ? (int)$_POST['limit'] : 10;
    $search = $_POST['search'] ?? '';
    $offset = ($page - 1) * $limit;

    try {
        $whereSQL = " WHERE p.status = 1 ";
        $params = [];
        
        // ใช้ :s1, :s2, :s3, :s4 ไม่ให้ซ้ำกัน
        if (!empty($search)) {
            $whereSQL .= " AND (p.person_fname LIKE :s1 OR p.person_lname LIKE :s2 OR pos.position_name LIKE :s3 OR h.house_name LIKE :s4) ";
            $params[':s1'] = "%$search%";
            $params[':s2'] = "%$search%";
            $params[':s3'] = "%$search%";
            $params[':s4'] = "%$search%";
        }

        $joinSQL = " LEFT JOIN position_info pos ON p.position_id = pos.position_id 
                     LEFT JOIN residency_history r ON p.person_id = r.person_id AND r.move_out_date IS NULL
                     LEFT JOIN house_info h ON r.house_id = h.house_id ";

        $countSql = "SELECT COUNT(DISTINCT p.person_id) FROM person_info p $joinSQL $whereSQL";
        $stmt = $conn->prepare($countSql);
        $stmt->execute($params);
        $totalRows = $stmt->fetchColumn();
        $totalPages = ceil($totalRows / $limit);

        $sql = "SELECT p.*, pos.position_name, h.house_name, r.house_id, r.history_id FROM person_info p $joinSQL $whereSQL GROUP BY p.person_id ORDER BY p.person_id DESC LIMIT :limit OFFSET :offset";
        $stmt = $conn->prepare($sql);
        foreach ($params as $key => $val) { $stmt->bindValue($key, $val); }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        echo json_encode(['status' => 'success', 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC), 'pagination' => ['current_page' => $page, 'total_pages' => $totalPages, 'total_rows' => $totalRows]]);
    } catch (PDOException $e) { echo json_encode(['status' => 'error', 'message' => $e->getMessage()]); }
    exit;
}

// 2. Helpers (Positions & Houses)
if ($action == 'get_positions') { echo json_encode($conn->query("SELECT * FROM position_info ORDER BY position_id ASC")->fetchAll(PDO::FETCH_ASSOC)); exit; }
if ($action == 'get_houses') { echo json_encode($conn->query("SELECT house_id, house_name FROM house_info ORDER BY house_name ASC")->fetchAll(PDO::FETCH_ASSOC)); exit; }

// 3. Create
if ($action == 'create') {
    try {
        $conn->beginTransaction();
        $stmt = $conn->prepare("INSERT INTO person_info (person_fname, person_lname, position_id, status) VALUES (:fname, :lname, :pos, 1)");
        $stmt->execute([':fname' => $_POST['person_fname'], ':lname' => $_POST['person_lname'], ':pos' => $_POST['position_id']]);
        $personId = $conn->lastInsertId();

        if (!empty($_POST['house_id'])) {
            $hid = $_POST['house_id'];
            $elecId = !empty($_POST['elec_meter_id']) ? $_POST['elec_meter_id'] : null;
            $waterId = !empty($_POST['water_meter_id']) ? $_POST['water_meter_id'] : null;

            if($elecId) $conn->prepare("UPDATE meter_info SET house_id = :hid WHERE meter_id = :mid")->execute([':hid' => $hid, ':mid' => $elecId]);
            if($waterId) $conn->prepare("UPDATE meter_info SET house_id = :hid WHERE meter_id = :mid")->execute([':hid' => $hid, ':mid' => $waterId]);

            $startElec = getLatestReading($conn, $elecId, 'electric');
            $startWater = getLatestReading($conn, $waterId, 'water');

            $stmt = $conn->prepare("INSERT INTO residency_history (person_id, house_id, electric_meter_id, water_meter_id, move_in_date, starting_electric_reading, starting_water_reading) VALUES (:pid, :hid, :eid, :wid, CURDATE(), :selec, :swater)");
            $stmt->execute([':pid'=>$personId, ':hid'=>$hid, ':eid'=>$elecId, ':wid'=>$waterId, ':selec'=>$startElec, ':swater'=>$startWater]);
        }
        $conn->commit();
        echo json_encode(['status' => 'success', 'message' => 'เพิ่มข้อมูลสำเร็จ']);
    } catch (PDOException $e) { $conn->rollBack(); echo json_encode(['status' => 'error', 'message' => $e->getMessage()]); }
    exit;
}

// 4. Update
if ($action == 'update') {
    try {
        $conn->beginTransaction();
        $personId = $_POST['person_id'];
        $stmt = $conn->prepare("UPDATE person_info SET person_fname=:fname, person_lname=:lname, position_id=:pos WHERE person_id=:id");
        $stmt->execute([':fname'=>$_POST['person_fname'], ':lname'=>$_POST['person_lname'], ':pos'=>$_POST['position_id'], ':id'=>$personId]);

        $newHouseId = !empty($_POST['house_id']) ? $_POST['house_id'] : null;
        $stmt = $conn->prepare("SELECT house_id, history_id FROM residency_history WHERE person_id = :id AND move_out_date IS NULL");
        $stmt->execute([':id' => $personId]);
        $curr = $stmt->fetch(PDO::FETCH_ASSOC);
        $oldHouseId = $curr ? $curr['house_id'] : null;

        $elecId = !empty($_POST['elec_meter_id']) ? $_POST['elec_meter_id'] : null;
        $waterId = !empty($_POST['water_meter_id']) ? $_POST['water_meter_id'] : null;

        if ($newHouseId) {
            if($elecId) $conn->prepare("UPDATE meter_info SET house_id = :hid WHERE meter_id = :mid")->execute([':hid' => $newHouseId, ':mid' => $elecId]);
            if($waterId) $conn->prepare("UPDATE meter_info SET house_id = :hid WHERE meter_id = :mid")->execute([':hid' => $newHouseId, ':mid' => $waterId]);
        }

        if ($oldHouseId != $newHouseId) {
            if ($oldHouseId && $curr) $conn->prepare("UPDATE residency_history SET move_out_date = CURDATE() WHERE history_id = :hid")->execute([':hid' => $curr['history_id']]);
            if ($newHouseId) {
                $startElec = getLatestReading($conn, $elecId, 'electric');
                $startWater = getLatestReading($conn, $waterId, 'water');
                $stmt = $conn->prepare("INSERT INTO residency_history (person_id, house_id, electric_meter_id, water_meter_id, move_in_date, starting_electric_reading, starting_water_reading) VALUES (:pid, :hid, :eid, :wid, CURDATE(), :selec, :swater)");
                $stmt->execute([':pid'=>$personId, ':hid'=>$newHouseId, ':eid'=>$elecId, ':wid'=>$waterId, ':selec'=>$startElec, ':swater'=>$startWater]);
            }
        } else if ($newHouseId && $curr) {
            $conn->prepare("UPDATE residency_history SET electric_meter_id = :eid, water_meter_id = :wid WHERE history_id = :hid")->execute([':eid'=>$elecId, ':wid'=>$waterId, ':hid'=>$curr['history_id']]);
        }

        $conn->commit();
        echo json_encode(['status' => 'success', 'message' => 'แก้ไขข้อมูลสำเร็จ']);
    } catch (PDOException $e) { $conn->rollBack(); echo json_encode(['status' => 'error', 'message' => $e->getMessage()]); }
    exit;
}

// 5. Delete
if ($action == 'delete') {
    // [SECURITY] Staff ห้ามลบคน
    if ($_SESSION['role'] !== 'admin') {
        echo json_encode(['status' => 'error', 'message' => 'สิทธิ์ไม่เพียงพอ']);
        exit;
    }
    
    try {
        $conn->beginTransaction();
        $pid = $_POST['person_id'];

        // ตรวจสอบว่ายังมีประวัติการเช่าค้างอยู่หรือไม่ (Active Resident)
        $chk = $conn->prepare("SELECT COUNT(*) FROM residency_history WHERE person_id = :id AND move_out_date IS NULL");
        $chk->execute([':id' => $pid]);
        if ($chk->fetchColumn() > 0) {
            echo json_encode(['status' => 'error', 'message' => 'ไม่สามารถลบข้อมูลได้ เนื่องจากบุคลากรรายนี้กำลังพักอาศัยอยู่ในบ้านพัก กรุณาแจ้งย้ายออกก่อน']);
            $conn->rollBack(); exit;
        }

        // ถ้าไม่มีการเช่าค้างอยู่ ให้ Soft Delete ได้
        $conn->prepare("UPDATE person_info SET status = 0 WHERE person_id = :id")->execute([':id' => $pid]);

        $conn->commit();
        echo json_encode(['status' => 'success', 'message' => 'ลบข้อมูลเรียบร้อย']);
    } catch (PDOException $e) { $conn->rollBack(); echo json_encode(['status' => 'error', 'message' => $e->getMessage()]); }
    exit;
}
?>