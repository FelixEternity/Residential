<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../Database/config.php';
require_once __DIR__ . '/auth_guard.php';

$action = $_POST['action'] ?? '';

if ($action === 'save_reading') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verifyCsrfToken($token)) {
        echo json_encode(['status' => 'error', 'message' => 'Security Token Invalid']);
        exit;
    }
}

// --- ACTION: โหลดรายการที่จะจด ---
if ($action == 'load_sheet') {
    $month = $_POST['month'];
    $year = $_POST['year'];

    // 1. ดึงข้อมูลผู้เช่าที่มีมิเตอร์ไฟฟ้า และยังพักอยู่ (หรือย้ายออกในเดือนที่เลือก)
    $startDate = "$year-$month-01";
    
    // Join เพื่อเตรียมข้อมูล (เพิ่ม m.meter_id ใน SELECT เพื่อใช้เช็คต่อเนื่อง)
    $sql = "SELECT 
            MAX(rh.history_id) as history_id, 
            rh.house_id, 
            MAX(rh.starting_electric_reading) as starting_electric_reading,
            h.house_name, 
            GROUP_CONCAT(DISTINCT CONCAT(p.person_fname, ' ', p.person_lname) SEPARATOR ', ') as fullname,
            m.meter_serial,
            m.meter_id
            FROM residency_history rh
            JOIN house_info h ON rh.house_id = h.house_id
            JOIN person_info p ON rh.person_id = p.person_id
            JOIN meter_info m ON rh.electric_meter_id = m.meter_id
            WHERE rh.electric_meter_id IS NOT NULL 
            AND (rh.move_out_date IS NULL OR rh.move_out_date >= :startDate)
            GROUP BY m.meter_id  
            ORDER BY h.house_id ASC";

    $stmt = $conn->prepare($sql);
    $stmt->execute([':startDate' => $startDate]);
    $residents = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $data = [];
    foreach ($residents as $row) {
        // 2. ตรวจสอบว่าเดือนนี้จดไปหรือยัง?
        $stmt_curr = $conn->prepare("SELECT * FROM electric_readings WHERE history_id = :hid AND bill_month = :m AND bill_year = :y");
        $stmt_curr->execute([':hid' => $row['history_id'], ':m' => $month, ':y' => $year]);
        $current_record = $stmt_curr->fetch(PDO::FETCH_ASSOC);

        // 3. หาเลขมิเตอร์ครั้งก่อน (Previous Reading) - Logic แบบอัจฉริยะ
        $prev_reading = 0;
        
        if ($current_record) {
            // CASE A: ถ้าเคยจดเดือนนี้แล้ว ให้ใช้ค่า prev ที่บันทึกไว้เลย
            $prev_reading = $current_record['previous_reading'];
        } else {
            // CASE B: ยังไม่จด -> หาบิลล่าสุดของ "คนนี้"
            $stmt_prev = $conn->prepare("
                SELECT current_reading 
                FROM electric_readings 
                WHERE history_id = :hid 
                ORDER BY bill_year DESC, bill_month DESC 
                LIMIT 1
            ");
            $stmt_prev->execute([':hid' => $row['history_id']]);
            $last_bill = $stmt_prev->fetch(PDO::FETCH_ASSOC);

            if ($last_bill) {
                $prev_reading = $last_bill['current_reading'];
            } else {
                // CASE C: คนนี้ไม่มีบิลเก่า -> หาบิลล่าสุดของ "มิเตอร์ตัวนี้" (จากใครก็ได้ที่เคยอยู่ก่อนหน้า)
                $stmt_meter = $conn->prepare("
                    SELECT er.current_reading 
                    FROM electric_readings er 
                    JOIN residency_history rh ON er.history_id = rh.history_id
                    WHERE rh.electric_meter_id = :mid 
                    ORDER BY er.bill_year DESC, er.bill_month DESC 
                    LIMIT 1
                ");
                $stmt_meter->execute([':mid' => $row['meter_id']]);
                $meter_last = $stmt_meter->fetch(PDO::FETCH_ASSOC);

                if ($meter_last) {
                    $prev_reading = $meter_last['current_reading'];
                } else {
                    // CASE D: ไม่เจอประวัติอะไรเลย -> ใช้ค่าเริ่มต้นตอนย้ายเข้า
                    $prev_reading = $row['starting_electric_reading'];
                }
            }
        }

        $data[] = [
            'history_id' => $row['history_id'],
            'house_name' => $row['house_name'],
            'fullname'   => $row['fullname'],
            'meter_serial' => $row['meter_serial'],
            'prev_reading' => $prev_reading, // ส่งค่าที่แม่นยำที่สุดไปแสดง
            'current_reading' => $current_record ? $current_record['current_reading'] : '', 
            'usage' => $current_record ? $current_record['usage_units'] : '',
            'reading_id' => $current_record ? $current_record['reading_id'] : null,
            'is_saved' => $current_record ? true : false
        ];
    }

    echo json_encode($data);
    exit;
}

// --- ACTION: บันทึกข้อมูล ---
if ($action == 'save_reading') {
    try {
        $history_id = $_POST['history_id'];
        $month = $_POST['month'];
        $year = $_POST['year'];
        $curr = $_POST['current_reading'];
        // $prev = $_POST['prev_reading']; // ไม่ใช้ค่าจาก Client เพื่อความปลอดภัย
        $date = date('Y-m-d');

        // 1. ตรวจสอบ Prev Reading จาก Database อีกครั้ง (Security Check)
        // เพื่อป้องกันการ Hack ค่าหรือ Bug จากหน้าเว็บ
        $prev = 0;
        
        // 1.1 หาจาก History ปัจจุบัน
        $stmt_prev = $conn->prepare("SELECT current_reading FROM electric_readings WHERE history_id = :hid ORDER BY bill_year DESC, bill_month DESC LIMIT 1");
        $stmt_prev->execute([':hid' => $history_id]);
        $last_bill = $stmt_prev->fetch(PDO::FETCH_ASSOC);

        if ($last_bill) {
            $prev = $last_bill['current_reading'];
        } else {
            // 1.2 ถ้าไม่มี ให้หา Meter ID เพื่อไปหาประวัติเก่าของมิเตอร์
            $stmt_info = $conn->prepare("SELECT electric_meter_id, starting_electric_reading FROM residency_history WHERE history_id = :hid");
            $stmt_info->execute([':hid' => $history_id]);
            $res_info = $stmt_info->fetch(PDO::FETCH_ASSOC);
            
            if ($res_info) {
                 $stmt_meter = $conn->prepare("
                    SELECT er.current_reading 
                    FROM electric_readings er 
                    JOIN residency_history rh ON er.history_id = rh.history_id
                    WHERE rh.electric_meter_id = :mid 
                    ORDER BY er.bill_year DESC, er.bill_month DESC 
                    LIMIT 1
                ");
                $stmt_meter->execute([':mid' => $res_info['electric_meter_id']]);
                $meter_last = $stmt_meter->fetch(PDO::FETCH_ASSOC);

                if ($meter_last) {
                    $prev = $meter_last['current_reading'];
                } else {
                    $prev = $res_info['starting_electric_reading'];
                }
            }
        }

        $usage = $curr - $prev;

        // Validation
        if ($curr < $prev) {
            echo json_encode(['status' => 'error', 'message' => "เลขมิเตอร์ปัจจุบัน ($curr) ต่ำกว่าครั้งก่อน ($prev)"]);
            exit;
        }

        // 2. ตรวจสอบว่าเป็นการ Update หรือ Insert
        $check = $conn->prepare("SELECT reading_id FROM electric_readings WHERE history_id = :hid AND bill_month = :m AND bill_year = :y");
        $check->execute([':hid' => $history_id, ':m' => $month, ':y' => $year]);
        $existing = $check->fetch(PDO::FETCH_ASSOC);

        if ($existing) {
            // Update
            $stmt = $conn->prepare("UPDATE electric_readings SET current_reading = :curr, usage_units = :use, reading_date = :d, previous_reading = :prev WHERE reading_id = :rid");
            $stmt->execute([':curr' => $curr, ':use' => $usage, ':d' => $date, ':prev' => $prev, ':rid' => $existing['reading_id']]);
        } else {
            // Insert
            $stmt = $conn->prepare("INSERT INTO electric_readings (history_id, bill_month, bill_year, reading_date, previous_reading, current_reading, usage_units) 
                                    VALUES (:hid, :m, :y, :d, :prev, :curr, :use)");
            $stmt->execute([
                ':hid' => $history_id, ':m' => $month, ':y' => $year, 
                ':d' => $date, ':prev' => $prev, ':curr' => $curr, ':use' => $usage
            ]);
        }

        echo json_encode(['status' => 'success', 'message' => 'บันทึกเรียบร้อย', 'usage' => $usage, 'real_prev' => $prev]);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}
?>