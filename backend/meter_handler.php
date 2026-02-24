<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../Database/config.php';
require_once __DIR__ . '/auth_guard.php';

$action = $_POST['action'] ?? '';

if ($action !== 'read' && $action !== 'get_houses') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verifyCsrfToken($token)) {
        echo json_encode(['status' => 'error', 'message' => 'Security Token Invalid']);
        exit;
    }
}

// 1. Read
if ($action == 'read') {
    $page = isset($_POST['page']) ? (int)$_POST['page'] : 1;
    $limit = isset($_POST['limit']) ? (int)$_POST['limit'] : 10;
    $search = $_POST['search'] ?? '';
    $offset = ($page - 1) * $limit;

    try {
        $whereSQL = " WHERE 1=1 ";
        $params = [];
        
        if (!empty($search)) {
            $whereSQL .= " AND (m.meter_serial LIKE :s1 OR h.house_name LIKE :s2) ";
            $params[':s1'] = "%$search%";
            $params[':s2'] = "%$search%";
        }
        
        $countSql = "SELECT COUNT(*) FROM meter_info m LEFT JOIN house_info h ON m.house_id = h.house_id $whereSQL";
        $stmt = $conn->prepare($countSql);
        $stmt->execute($params);
        $totalRows = $stmt->fetchColumn();
        $totalPages = ceil($totalRows / $limit);

        $sql = "SELECT m.*, h.house_name FROM meter_info m LEFT JOIN house_info h ON m.house_id = h.house_id $whereSQL ORDER BY m.meter_id DESC LIMIT :limit OFFSET :offset";
        $stmt = $conn->prepare($sql);
        foreach ($params as $key => $val) { $stmt->bindValue($key, $val); }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        
        echo json_encode(['status' => 'success', 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC), 'pagination' => ['current_page' => $page, 'total_pages' => $totalPages, 'total_rows' => $totalRows]]);
    } catch (PDOException $e) { echo json_encode(['status' => 'error', 'message' => $e->getMessage()]); }
    exit;
}

// 2. Get Houses
if ($action == 'get_houses') {
    echo json_encode(['houses' => $conn->query("SELECT house_id, house_name FROM house_info ORDER BY house_name ASC")->fetchAll(PDO::FETCH_ASSOC)]); exit;
}

// 3. Create / Update 
if ($action == 'create' || $action == 'update') {
    $houseId = !empty($_POST['house_id']) ? $_POST['house_id'] : NULL;
    $serial = $_POST['meter_serial'];
    $type = $_POST['meter_type'];

    try {
        $conn->beginTransaction();
        if ($action == 'create') {
            $stmt = $conn->prepare("INSERT INTO meter_info (meter_serial, meter_type, house_id) VALUES (:s, :t, :h)");
            $stmt->execute([':s' => $serial, ':t' => $type, ':h' => $houseId]);
            $meterId = $conn->lastInsertId();
        } else {
            $meterId = $_POST['meter_id'];
            $stmtOld = $conn->prepare("SELECT house_id FROM meter_info WHERE meter_id = :id");
            $stmtOld->execute([':id' => $meterId]);
            $oldHouse = $stmtOld->fetchColumn();
            
            if ($oldHouse && $oldHouse != $houseId) {
                $col = ($type == 'electric') ? 'electric_meter_id' : 'water_meter_id';
                $conn->prepare("UPDATE residency_history SET $col = NULL WHERE house_id = :hid AND $col = :mid AND move_out_date IS NULL")->execute([':hid' => $oldHouse, ':mid' => $meterId]);
            }
            $stmt = $conn->prepare("UPDATE meter_info SET meter_serial=:s, meter_type=:t, house_id=:h WHERE meter_id=:id");
            $stmt->execute([':s' => $serial, ':t' => $type, ':h' => $houseId, ':id' => $meterId]);
        }

        if ($houseId) {
            $chk = $conn->prepare("SELECT history_id FROM residency_history WHERE house_id = :hid AND move_out_date IS NULL");
            $chk->execute([':hid' => $houseId]);
            $active = $chk->fetch(PDO::FETCH_ASSOC);
            if ($active) {
                $col = ($type == 'electric') ? 'electric_meter_id' : 'water_meter_id';
                $conn->prepare("UPDATE residency_history SET $col = :mid WHERE history_id = :hid")->execute([':mid' => $meterId, ':hid' => $active['history_id']]);
            }
        }
        $conn->commit();
        echo json_encode(['status' => 'success', 'message' => 'บันทึกข้อมูลเรียบร้อย']);
    } catch (PDOException $e) { $conn->rollBack(); echo json_encode(['status' => 'error', 'message' => 'Error: ' . $e->getMessage()]); }
    exit;
}

// 4. Delete 
if ($action == 'delete') {
    if ($_SESSION['role'] !== 'admin') {
        echo json_encode(['status' => 'error', 'message' => 'สิทธิ์ไม่เพียงพอ']);
        exit;
    }
    try {
        $id = $_POST['meter_id'];
        $chk = $conn->prepare("SELECT COUNT(*) FROM residency_history WHERE electric_meter_id = :id OR water_meter_id = :id");
        $chk->execute([':id' => $id]);
        if ($chk->fetchColumn() > 0) {
            echo json_encode(['status' => 'error', 'message' => 'ลบไม่ได้: มิเตอร์มีประวัติการใช้งาน']);
            exit;
        }
        $conn->prepare("DELETE FROM meter_info WHERE meter_id = :id")->execute([':id' => $id]);
        echo json_encode(['status' => 'success', 'message' => 'ลบข้อมูลสำเร็จ']);
    } catch (PDOException $e) { echo json_encode(['status' => 'error', 'message' => $e->getMessage()]); }
    exit;
}
?>