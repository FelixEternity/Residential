<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../Database/config.php';
require_once __DIR__ . '/auth_guard.php'; 

$action = $_POST['action'] ?? '';

if ($action == 'get_report') {
    $month = $_POST['month'];
    $year = $_POST['year'];
    
    // สร้างวันที่สำหรับเช็คช่วงเวลา
    $startDateStr = "$year-$month-01";

    try {
        // [FIXED] แก้ไขชื่อตัวแปรใน SQL ให้ไม่ซ้ำกัน (:m1, :m2, :m3, etc.) เพื่อแก้ปัญหา Invalid parameter number
        $sql = "SELECT 
                    rh.history_id, 
                    h.house_name, 
                    l.location_name,
                    CONCAT(p.person_fname, ' ', p.person_lname) as fullname,
                    er.usage_units as elec_units,
                    er.current_reading as elec_curr,
                    wr.usage_units as water_units,
                    wr.current_reading as water_curr,
                    ur.elec_rate,
                    ur.water_rate
                FROM residency_history rh
                JOIN house_info h ON rh.house_id = h.house_id
                JOIN house_location l ON h.location_id = l.location_id
                JOIN person_info p ON rh.person_id = p.person_id
                -- Join Readings (เปลี่ยนชื่อตัวแปร :m, :y เป็น :m1, :y1 ฯลฯ)
                LEFT JOIN electric_readings er ON rh.history_id = er.history_id AND er.bill_month = :m1 AND er.bill_year = :y1
                LEFT JOIN water_readings wr ON rh.history_id = wr.history_id AND wr.bill_month = :m2 AND wr.bill_year = :y2
                LEFT JOIN utility_rates ur ON l.location_id = ur.location_id AND ur.bill_month = :m3 AND ur.bill_year = :y3
                WHERE 
                    -- เงื่อนไข: คนที่อยู่คาบเกี่ยวกับเดือนนี้
                    rh.move_in_date <= LAST_DAY(:start_date1)
                    AND (rh.move_out_date IS NULL OR rh.move_out_date >= :start_date2)
                ORDER BY l.location_id ASC, h.house_id ASC, rh.history_id DESC";

        $stmt = $conn->prepare($sql);
        
        // [FIXED] ส่งค่าเข้าไปให้ครบตามจำนวนตัวแปรที่ตั้งใหม่
        $stmt->execute([
            ':m1' => $month, 
            ':y1' => $year,
            ':m2' => $month, 
            ':y2' => $year,
            ':m3' => $month, 
            ':y3' => $year,
            ':start_date1' => $startDateStr,
            ':start_date2' => $startDateStr
        ]);
        
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $reportData = [];
        $total_elec = 0; $total_water = 0; $grand_total = 0;
        $missing_rates = false;

        $DEFAULT_ELEC_RATE = 7.00;
        $DEFAULT_WATER_RATE = 15.00;

        foreach ($rows as $r) {
            // เช็คว่ามีข้อมูลการจดอย่างน้อย 1 อย่าง หรือยังอยู่
            if ($r['elec_units'] === null && $r['water_units'] === null) {
                // (Optional Logic: กรองคนไม่อยู่จริงๆ ออกได้ที่นี่ถ้าต้องการ)
            }

            $e_units = intval($r['elec_units'] ?? 0);
            $w_units = intval($r['water_units'] ?? 0);
            
            // ใช้ราคา Default ถ้าไม่ได้ตั้งค่า
            if ($r['elec_rate'] === null) {
                $e_rate = $DEFAULT_ELEC_RATE;
                $w_rate = $DEFAULT_WATER_RATE;
                $missing_rates = true;
            } else {
                $e_rate = floatval($r['elec_rate']);
                $w_rate = floatval($r['water_rate']);
            }

            $e_price = $e_units * $e_rate;
            $w_price = $w_units * $w_rate;
            $total = $e_price + $w_price;

            $total_elec += $e_price;
            $total_water += $w_price;
            $grand_total += $total;

            $reportData[] = [
                'location_name' => $r['location_name'],
                'house_name' => $r['house_name'],
                'fullname' => $r['fullname'],
                'elec_units' => ($r['elec_units'] !== null) ? number_format($e_units) : '-',
                'elec_rate' => $e_rate,
                'elec_price' => $e_price,
                'water_units' => ($r['water_units'] !== null) ? number_format($w_units) : '-',
                'water_rate' => $w_rate,
                'water_price' => $w_price,
                'total_price' => $total
            ];
        }

        echo json_encode([
            'status' => 'success',
            'missing_rates' => $missing_rates,
            'data' => $reportData,
            'summary' => [
                'total_elec' => number_format($total_elec, 2),
                'total_water' => number_format($total_water, 2),
                'grand_total' => number_format($grand_total, 2)
            ]
        ]);
    } catch (PDOException $e) { 
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]); 
    }
    exit;
}
?>