<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../Database/config.php';
require_once __DIR__ . '/auth_guard.php'; // 1. บังคับล็อกอิน

$action = $_POST['action'] ?? '';

if ($action === 'save') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verifyCsrfToken($token)) {
        echo json_encode(['status' => 'error', 'message' => 'Security Token Invalid']);
        exit;
    }
}

// 1. ดึงรายชื่อโซน (Location)
if ($action == 'get_locations') {
    try {
        $stmt = $conn->query("SELECT location_id, location_name FROM house_location ORDER BY location_id ASC");
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    } catch (PDOException $e) {
        echo json_encode([]);
    }
    exit;
}

// 2. อ่านข้อมูลเรทราคา
if ($action == 'read') {
    try {
        $sql = "SELECT u.*, l.location_name 
                FROM utility_rates u
                JOIN house_location l ON u.location_id = l.location_id
                ORDER BY u.bill_year DESC, u.bill_month DESC, u.location_id ASC";
        $stmt = $conn->query($sql);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    } catch (PDOException $e) {
        echo json_encode([]);
    }
    exit;
}

// 3. บันทึกข้อมูล
if ($action == 'save') {
    $loc = $_POST['location_id'];
    $m = (int)$_POST['month'];
    $y = (int)$_POST['year'];
    $e_rate = (float)$_POST['elec_rate'];
    $w_rate = (float)$_POST['water_rate'];

    // [FIXED] Validation: ตรวจสอบความถูกต้องของข้อมูล
    if ($m < 1 || $m > 12) {
        echo json_encode(['status' => 'error', 'message' => 'เดือนไม่ถูกต้อง']);
        exit;
    }
    if ($y < 2000 || $y > 2100) {
        echo json_encode(['status' => 'error', 'message' => 'ปีไม่ถูกต้อง']);
        exit;
    }
    if ($e_rate < 0 || $w_rate < 0) {
        echo json_encode(['status' => 'error', 'message' => 'ราคาต่อหน่วยห้ามติดลบ']);
        exit;
    }

    try {
        // ใช้ Logic: ตรวจสอบก่อนว่ามีอยู่แล้วหรือไม่ (Upsert Logic)
        $check = $conn->prepare("SELECT rate_id FROM utility_rates WHERE location_id = :loc AND bill_month = :m AND bill_year = :y");
        $check->execute([':loc' => $loc, ':m' => $m, ':y' => $y]);
        $exists = $check->fetch(PDO::FETCH_ASSOC);

        if ($exists) {
            // ถ้ามีแล้ว -> อัปเดต (Update)
            $sql = "UPDATE utility_rates SET elec_rate = :e, water_rate = :w WHERE rate_id = :id";
            $stmt = $conn->prepare($sql);
            $stmt->execute([':e' => $e_rate, ':w' => $w_rate, ':id' => $exists['rate_id']]);
            $msg = "อัปเดตราคาเรียบร้อย";
        } else {
            // ถ้ายังไม่มี -> เพิ่มใหม่ (Insert)
            $sql = "INSERT INTO utility_rates (location_id, bill_month, bill_year, elec_rate, water_rate) 
                    VALUES (:loc, :m, :y, :e, :w)";
            $stmt = $conn->prepare($sql);
            $stmt->execute([':loc' => $loc, ':m' => $m, ':y' => $y, ':e' => $e_rate, ':w' => $w_rate]);
            $msg = "บันทึกราคาใหม่เรียบร้อย";
        }
        
        echo json_encode(['status' => 'success', 'message' => $msg]);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}
?>