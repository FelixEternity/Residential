<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../Database/config.php';
require_once __DIR__ . '/auth_guard.php'; 

$action = $_POST['action'] ?? '';

if ($action === 'move_in' || $action === 'move_out' || $action === 'delete') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verifyCsrfToken($token)) {
        echo json_encode(['status' => 'error', 'message' => 'Security Token Invalid (CSRF)']);
        exit;
    }
}

// 1. Read Data
if ($action == 'read') {
    try {
        $page = isset($_POST['page']) ? (int)$_POST['page'] : 1;
        $limit = isset($_POST['limit']) ? (int)$_POST['limit'] : 10;
        $search = $_POST['search'] ?? '';
        $offset = ($page - 1) * $limit;

        $whereSQL = " WHERE 1=1 ";
        $params = [];
        
        // [FIXED] ใช้ :s1, :s2, :s3 ไม่ให้ซ้ำกัน
        if (!empty($search)) {
            $whereSQL .= " AND (p.person_fname LIKE :s1 OR p.person_lname LIKE :s2 OR h.house_name LIKE :s3) ";
            $params[':s1'] = "%$search%";
            $params[':s2'] = "%$search%";
            $params[':s3'] = "%$search%";
        }
        
        $countSql = "SELECT COUNT(*) FROM residency_history r JOIN person_info p ON r.person_id = p.person_id JOIN house_info h ON r.house_id = h.house_id $whereSQL";
        $countStmt = $conn->prepare($countSql);
        $countStmt->execute($params);
        $totalRows = $countStmt->fetchColumn();
        $totalPages = ceil($totalRows / $limit);

        $sql = "SELECT r.*, CONCAT(p.person_fname, ' ', p.person_lname) as fullname, h.house_name, me.meter_serial as elec_serial, mw.meter_serial as water_serial
                FROM residency_history r
                JOIN person_info p ON r.person_id = p.person_id
                JOIN house_info h ON r.house_id = h.house_id
                LEFT JOIN meter_info me ON r.electric_meter_id = me.meter_id
                LEFT JOIN meter_info mw ON r.water_meter_id = mw.meter_id
                $whereSQL ORDER BY r.history_id DESC LIMIT :limit OFFSET :offset";

        $stmt = $conn->prepare($sql);
        foreach ($params as $key => $val) { $stmt->bindValue($key, $val); }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        echo json_encode(['status' => 'success', 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC), 'pagination' => ['current_page' => $page, 'total_pages' => $totalPages, 'total_rows' => $totalRows]]);
    } catch (PDOException $e) { echo json_encode(['status' => 'error', 'message' => $e->getMessage()]); }
    exit;
}

// 2. Get House Details
if ($action == 'get_house_details') {
    try {
        $house_id = $_POST['house_id'];
        $response = ['last_elec' => 0, 'last_water' => 0, 'elec_meter_id' => '', 'water_meter_id' => ''];
        $sql = "SELECT final_electric_reading, final_water_reading FROM residency_history WHERE house_id = :hid AND move_out_date IS NOT NULL ORDER BY move_out_date DESC LIMIT 1";
        $stmt = $conn->prepare($sql);
        $stmt->execute([':hid' => $house_id]);
        $lastReading = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($lastReading) {
            $response['last_elec'] = $lastReading['final_electric_reading'];
            $response['last_water'] = $lastReading['final_water_reading'];
        }
        $sqlMeters = "SELECT meter_id, meter_type FROM meter_info WHERE house_id = :hid";
        $stmtMeters = $conn->prepare($sqlMeters);
        $stmtMeters->execute([':hid' => $house_id]);
        $meters = $stmtMeters->fetchAll(PDO::FETCH_ASSOC);
        foreach ($meters as $m) {
            if ($m['meter_type'] == 'electric') $response['elec_meter_id'] = $m['meter_id'];
            if ($m['meter_type'] == 'water') $response['water_meter_id'] = $m['meter_id'];
        }
        echo json_encode($response);
    } catch (PDOException $e) { echo json_encode(['error' => $e->getMessage()]); }
    exit;
}

// 3. Move In
if ($action == 'move_in') {
    try {
        $conn->beginTransaction();
        $pid = $_POST['person_id'];
        $hid = $_POST['house_id'];
        $date = $_POST['move_in_date'];

        // ป้องกันการเช่าซ้อน
        $chkActive = $conn->prepare("SELECT COUNT(*) FROM residency_history WHERE person_id = :pid AND move_out_date IS NULL");
        $chkActive->execute([':pid' => $pid]);
        if ($chkActive->fetchColumn() > 0) {
            echo json_encode(['status' => 'error', 'message' => 'ไม่สามารถทำรายการได้ บุคลากรรายนี้มีสถานะพักอาศัยอยู่ที่บ้านหลังอื่นในขณะนี้']);
            $conn->rollBack(); exit;
        }

        $elecId = !empty($_POST['electric_meter_id']) ? $_POST['electric_meter_id'] : NULL;
        $waterId = !empty($_POST['water_meter_id']) ? $_POST['water_meter_id'] : NULL;
        $startElec = $_POST['starting_electric_reading'] ?? 0;
        $startWater = $_POST['starting_water_reading'] ?? 0;

        // Validation Meters
        if ($elecId) {
            $chk1 = $conn->prepare("SELECT current_reading FROM electric_readings er JOIN residency_history rh ON er.history_id = rh.history_id WHERE rh.electric_meter_id = :mid ORDER BY er.reading_date DESC, er.reading_id DESC LIMIT 1");
            $chk1->execute([':mid' => $elecId]);
            $lastRead = $chk1->fetchColumn();
            $chk2 = $conn->prepare("SELECT final_electric_reading FROM residency_history WHERE electric_meter_id = :mid AND move_out_date IS NOT NULL ORDER BY move_out_date DESC LIMIT 1");
            $chk2->execute([':mid' => $elecId]);
            $lastFinal = $chk2->fetchColumn();
            $maxPrev = max($lastRead ?: 0, $lastFinal ?: 0);
            if ($startElec < $maxPrev) {
                echo json_encode(['status' => 'error', 'message' => "เลขมิเตอร์ไฟเริ่มต้น ($startElec) ต่ำกว่าค่าล่าสุดในระบบ ($maxPrev)"]);
                $conn->rollBack(); exit;
            }
        }
        
        if ($elecId) $conn->prepare("UPDATE meter_info SET house_id = :hid WHERE meter_id = :mid")->execute([':hid' => $hid, ':mid' => $elecId]);
        if ($waterId) $conn->prepare("UPDATE meter_info SET house_id = :hid WHERE meter_id = :mid")->execute([':hid' => $hid, ':mid' => $waterId]);

        $stmt = $conn->prepare("INSERT INTO residency_history (person_id, house_id, electric_meter_id, water_meter_id, move_in_date, starting_electric_reading, starting_water_reading) VALUES (:pid, :hid, :eid, :wid, :date, :s_elec, :s_water)");
        $stmt->execute([':pid' => $pid, ':hid' => $hid, ':eid' => $elecId, ':wid' => $waterId, ':date' => $date, ':s_elec' => $startElec, ':s_water' => $startWater]);

        $conn->commit();
        echo json_encode(['status' => 'success', 'message' => 'บันทึกการเข้าพักเรียบร้อย']);
    } catch (PDOException $e) { $conn->rollBack(); echo json_encode(['status' => 'error', 'message' => $e->getMessage()]); }
    exit;
}

// 4. Move Out
if ($action == 'move_out') {
    try {
        $conn->beginTransaction();
        $hid = $_POST['history_id'];
        $date = $_POST['move_out_date'];

        // ตรวจสอบวันที่ย้ายออก ต้องไม่น้อยกว่าวันที่ย้ายเข้า
        $chkDate = $conn->prepare("SELECT move_in_date FROM residency_history WHERE history_id = :id");
        $chkDate->execute([':id' => $hid]);
        $moveInDate = $chkDate->fetchColumn();
        
        if ($moveInDate && $date < $moveInDate) {
            echo json_encode(['status' => 'error', 'message' => "วันที่ย้ายออก ($date) ไม่สามารถเกิดขึ้นก่อนวันที่เข้าพัก ($moveInDate)"]);
            $conn->rollBack(); exit;
        }

        $f_elec = $_POST['final_electric_reading'];
        $f_water = $_POST['final_water_reading'];

        $stmt = $conn->prepare("UPDATE residency_history SET move_out_date = :date, final_electric_reading = :f_elec, final_water_reading = :f_water WHERE history_id = :id");
        $stmt->execute([':date' => $date, ':f_elec' => $f_elec, ':f_water' => $f_water, ':id' => $hid]);

        // Auto-Bill Logic
        $month = date('m', strtotime($date));
        $year = date('Y', strtotime($date));
        if (!empty($f_elec)) {
            $prevElec = 0;
            $stmtP = $conn->prepare("SELECT current_reading FROM electric_readings WHERE history_id = :hid ORDER BY reading_date DESC LIMIT 1");
            $stmtP->execute([':hid' => $hid]);
            $lastRec = $stmtP->fetchColumn();
            if ($lastRec === false) {
                 $stmtStart = $conn->prepare("SELECT starting_electric_reading FROM residency_history WHERE history_id = :hid");
                 $stmtStart->execute([':hid' => $hid]);
                 $prevElec = $stmtStart->fetchColumn();
            } else { $prevElec = $lastRec; }
            $usageElec = $f_elec - $prevElec;
            if ($usageElec >= 0) {
                $chkDup = $conn->prepare("SELECT reading_id FROM electric_readings WHERE history_id = :hid AND bill_month = :m AND bill_year = :y");
                $chkDup->execute([':hid' => $hid, ':m' => $month, ':y' => $year]);
                if ($chkDup->rowCount() == 0) {
                    $conn->prepare("INSERT INTO electric_readings (history_id, bill_month, bill_year, reading_date, previous_reading, current_reading, usage_units) VALUES (:hid, :m, :y, :d, :prev, :curr, :use)")->execute([':hid'=>$hid, ':m'=>$month, ':y'=>$year, ':d'=>$date, ':prev'=>$prevElec, ':curr'=>$f_elec, ':use'=>$usageElec]);
                }
            }
        }
        if (!empty($f_water)) {
            $prevWater = 0;
            $stmtP = $conn->prepare("SELECT current_reading FROM water_readings WHERE history_id = :hid ORDER BY reading_date DESC LIMIT 1");
            $stmtP->execute([':hid' => $hid]);
            $lastRec = $stmtP->fetchColumn();
            if ($lastRec === false) {
                 $stmtStart = $conn->prepare("SELECT starting_water_reading FROM residency_history WHERE history_id = :hid");
                 $stmtStart->execute([':hid' => $hid]);
                 $prevWater = $stmtStart->fetchColumn();
            } else { $prevWater = $lastRec; }
            $usageWater = $f_water - $prevWater;
            if ($usageWater >= 0) {
                $chkDup = $conn->prepare("SELECT reading_id FROM water_readings WHERE history_id = :hid AND bill_month = :m AND bill_year = :y");
                $chkDup->execute([':hid' => $hid, ':m' => $month, ':y' => $year]);
                if ($chkDup->rowCount() == 0) {
                    $conn->prepare("INSERT INTO water_readings (history_id, bill_month, bill_year, reading_date, previous_reading, current_reading, usage_units) VALUES (:hid, :m, :y, :d, :prev, :curr, :use)")->execute([':hid'=>$hid, ':m'=>$month, ':y'=>$year, ':d'=>$date, ':prev'=>$prevWater, ':curr'=>$f_water, ':use'=>$usageWater]);
                }
            }
        }

        $conn->commit();
        echo json_encode(['status' => 'success', 'message' => 'แจ้งย้ายออกเรียบร้อย']);
    } catch (PDOException $e) { $conn->rollBack(); echo json_encode(['status' => 'error', 'message' => $e->getMessage()]); }
    exit;
}

if ($action == 'get_form_data') {
    $people = $conn->query("SELECT person_id, CONCAT(person_fname, ' ', person_lname) as name FROM person_info WHERE status = 1")->fetchAll(PDO::FETCH_ASSOC);
    $houses = $conn->query("SELECT house_id, house_name FROM house_info ORDER BY house_name ASC")->fetchAll(PDO::FETCH_ASSOC);
    $elecMeters = $conn->query("SELECT meter_id, meter_serial FROM meter_info WHERE meter_type = 'electric'")->fetchAll(PDO::FETCH_ASSOC);
    $waterMeters = $conn->query("SELECT meter_id, meter_serial FROM meter_info WHERE meter_type = 'water'")->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['people' => $people, 'houses' => $houses, 'elecMeters' => $elecMeters, 'waterMeters' => $waterMeters]); exit;
}
if ($action == 'get_latest_reading_for_moveout') {
    $hid = $_POST['history_id'];
    $stmt = $conn->prepare("SELECT starting_electric_reading, starting_water_reading FROM residency_history WHERE history_id = :id");
    $stmt->execute([':id' => $hid]);
    $residency = $stmt->fetch(PDO::FETCH_ASSOC);
    $latestElec = $residency['starting_electric_reading'];
    $latestWater = $residency['starting_water_reading'];
    $stmtElec = $conn->prepare("SELECT current_reading FROM electric_readings WHERE history_id = :id ORDER BY reading_date DESC LIMIT 1");
    $stmtElec->execute([':id' => $hid]);
    if ($row = $stmtElec->fetch(PDO::FETCH_ASSOC)) $latestElec = $row['current_reading'];
    $stmtWater = $conn->prepare("SELECT current_reading FROM water_readings WHERE history_id = :id ORDER BY reading_date DESC LIMIT 1");
    $stmtWater->execute([':id' => $hid]);
    if ($row = $stmtWater->fetch(PDO::FETCH_ASSOC)) $latestWater = $row['current_reading'];
    echo json_encode(['status' => 'success', 'latest_elec' => $latestElec, 'latest_water' => $latestWater]); exit;
}
if ($action == 'delete') {
    try {
        $conn->beginTransaction();
        $hid = $_POST['history_id'];
        $chkElec = $conn->prepare("SELECT COUNT(*) FROM electric_readings WHERE history_id = :id"); $chkElec->execute([':id' => $hid]);
        $chkWater = $conn->prepare("SELECT COUNT(*) FROM water_readings WHERE history_id = :id"); $chkWater->execute([':id' => $hid]);
        if ($chkElec->fetchColumn() > 0 || $chkWater->fetchColumn() > 0) {
            echo json_encode(['status' => 'error', 'message' => 'ไม่สามารถลบได้ เนื่องจากมีการจดหน่วยมิเตอร์แล้ว']);
            $conn->rollBack(); exit;
        }
        $conn->prepare("DELETE FROM residency_history WHERE history_id = :id")->execute([':id' => $hid]);
        $conn->commit();
        echo json_encode(['status' => 'success', 'message' => 'ลบข้อมูลเรียบร้อยแล้ว']);
    } catch (PDOException $e) { $conn->rollBack(); echo json_encode(['status' => 'error', 'message' => $e->getMessage()]); }
    exit;
}
?>