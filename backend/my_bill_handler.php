<?php
// ไฟล์: residential/backend/my_bill_handler.php

ini_set('display_errors', 0);
error_reporting(E_ALL);
ob_start();

require_once __DIR__ . '/../Database/config.php';

function send_json($data, $http_code = 200) {
    if (ob_get_length()) { @ob_clean(); }
    http_response_code($http_code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

$action = $_POST['action'] ?? '';

// --- ACTION 1: ดึงรายชื่อบ้าน ---
if ($action == 'get_houses') {
    try {
        $stmt = $conn->query("SELECT house_id, house_name FROM house_info ORDER BY house_name ASC");
        send_json($stmt->fetchAll(PDO::FETCH_ASSOC));
    } catch (PDOException $e) {
        send_json(['status' => 'error', 'message' => $e->getMessage()], 500);
    }
}

// --- ACTION 2: ดึงข้อมูลบิล ---
if ($action == 'get_bill') {
    $house_id = $_POST['house_id'] ?? null;
    $month = $_POST['month'] ?? null;
    $year = $_POST['year'] ?? null;

    if (!$house_id || !$month || !$year) {
        send_json(['status' => 'error', 'message' => 'Missing parameters'], 400);
    }

    try {
        // 1. ดึงเรทราคา (Rate)
        $stmtRate = $conn->prepare("SELECT elec_rate, water_rate FROM utility_rates WHERE location_id = (SELECT location_id FROM house_info WHERE house_id = :hid) AND bill_month = :m AND bill_year = :y");
        $stmtRate->execute([':hid' => $house_id, ':m' => $month, ':y' => $year]);
        $rates = $stmtRate->fetch(PDO::FETCH_ASSOC);

        $ELEC_RATE = $rates ? floatval($rates['elec_rate']) : 7.00;
        $WATER_RATE = $rates ? floatval($rates['water_rate']) : 15.00;

        // 2. Query ที่แก้ไขแล้ว: ค้นหา history ที่ตรงกับเดือน/ปี ของบิล และต้องมีข้อมูลการจดมิเตอร์
        $sql = "SELECT h.house_name, CONCAT(p.person_fname, ' ', p.person_lname) as fullname,
                    er.previous_reading as e_prev, er.current_reading as e_curr, er.usage_units as e_units,
                    wr.previous_reading as w_prev, wr.current_reading as w_curr, wr.usage_units as w_units
                FROM residency_history rh
                JOIN house_info h ON rh.house_id = h.house_id
                JOIN person_info p ON rh.person_id = p.person_id
                -- Join เพื่อหาบิลของเดือนนั้นๆ
                LEFT JOIN electric_readings er ON rh.history_id = er.history_id AND er.bill_month = :m AND er.bill_year = :y
                LEFT JOIN water_readings wr ON rh.history_id = wr.history_id AND wr.bill_month = :m1 AND wr.bill_year = :y1
                WHERE rh.house_id = :hid
                -- เงื่อนไข: ผู้เช่าต้องอยู่ในช่วงเวลานั้น (ย้ายเข้าก่อนสิ้นเดือน และ ย้ายออกหลังต้นเดือน หรือยังไม่ออก)
                AND rh.move_in_date <= LAST_DAY(STR_TO_DATE(CONCAT(:y_check, '-', :m_check, '-01'), '%Y-%m-%d'))
                AND (rh.move_out_date IS NULL OR rh.move_out_date >= STR_TO_DATE(CONCAT(:y_check2, '-', :m_check2, '-01'), '%Y-%m-%d'))
                -- เรียงลำดับเพื่อให้เจอรายการที่มีการจดมิเตอร์ก่อน (กรณีมีการย้ายเข้าออกหลายคนในเดือนเดียว)
                ORDER BY (er.reading_id IS NOT NULL OR wr.reading_id IS NOT NULL) DESC, rh.history_id DESC 
                LIMIT 1";

        $stmt = $conn->prepare($sql);
        $stmt->execute([
            ':hid' => $house_id,
            ':m' => $month, ':y' => $year,
            ':m1' => $month, ':y1' => $year,
            ':y_check' => $year, ':m_check' => $month,
            ':y_check2' => $year, ':m_check2' => $month
        ]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($result && ($result['e_units'] !== null || $result['w_units'] !== null)) {
            // คำนวณยอดเงิน
            $e_total = intval($result['e_units'] ?? 0) * $ELEC_RATE;
            $w_total = intval($result['w_units'] ?? 0) * $WATER_RATE;

            send_json([
                'status' => 'success',
                'data' => $result,
                'calc' => [
                    'e_rate' => $ELEC_RATE, 'w_rate' => $WATER_RATE,
                    'e_total' => $e_total, 'w_total' => $w_total,
                    'grand_total' => $e_total + $w_total
                ]
            ]);
        } else {
            send_json(['status' => 'not_found', 'message' => 'ไม่พบข้อมูลการจดมิเตอร์ในเดือนนี้']);
        }
    } catch (PDOException $e) {
        send_json(['status' => 'error', 'message' => $e->getMessage()], 500);
    }
}
send_json([]);
?>