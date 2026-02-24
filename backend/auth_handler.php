<?php
require_once __DIR__ . '/../Database/config.php';
require_once __DIR__ . '/security_helper.php'; // [SECURITY] เปิดใช้งาน Helper

header('Content-Type: application/json');

// ตั้งค่า Timezone ให้ตรงกับ Database
date_default_timezone_set('Asia/Bangkok');
$conn->exec("SET time_zone = '+07:00'");

$action = $_POST['action'] ?? '';

if ($action === 'login') {
    // [SECURITY] 1. ตรวจสอบ CSRF Token (ป้องกันการยิง Login จากเว็บอื่น)
    // ใช้ชื่อฟังก์ชัน verifyCsrfToken ให้ตรงกับ security_helper.php
    $token = $_POST['csrf_token'] ?? '';
    if (!verifyCsrfToken($token)) {
        echo json_encode(['status' => 'error', 'message' => 'Security Token Invalid (Please refresh page)']);
        exit;
    }

    $username = trim($_POST['username']);
    $password = $_POST['password'];
    
    try {
        // 2. ดึงข้อมูล User
        $stmt = $conn->prepare("SELECT * FROM admin_users WHERE username = :user");
        $stmt->execute([':user' => $username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            // ตอบแบบคลุมเครือเพื่อความปลอดภัย (ไม่บอกว่า Username หรือ Password ที่ผิด)
            echo json_encode(['status' => 'error', 'message' => 'ชื่อผู้ใช้งานหรือรหัสผ่านไม่ถูกต้อง']);
            exit;
        }

        // 3. ตรวจสอบสถานะการล็อค (Brute Force Protection)
        if (!empty($user['locked_until'])) {
            $locked_until = new DateTime($user['locked_until']);
            $now = new DateTime();

            if ($now < $locked_until) {
                $diff = $locked_until->diff($now);
                $minutes = $diff->i + ($diff->h * 60);
                $seconds = $diff->s;
                $time_left = ($minutes > 0) ? "$minutes นาที" : "$seconds วินาที";
                
                echo json_encode(['status' => 'error', 'message' => "บัญชีถูกระงับชั่วคราว กรุณารอ $time_left"]);
                exit;
            }
        }

        // 4. ตรวจสอบรหัสผ่าน
        if (password_verify($password, $user['password'])) {
            // --- LOGIN SUCCESS ---
            
            // Reset การนับครั้งที่ผิด
            $conn->prepare("UPDATE admin_users SET login_attempts = 0, locked_until = NULL, last_login = NOW() WHERE admin_id = :id")
                 ->execute([':id' => $user['admin_id']]);

            // Regenerate Session ID ป้องกัน Session Fixation
            if (session_status() === PHP_SESSION_NONE) session_start();
            session_regenerate_id(true);
            
            $_SESSION['admin_id'] = $user['admin_id'];
            $_SESSION['admin_name'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['last_activity'] = time();

            echo json_encode(['status' => 'success', 'message' => 'เข้าสู่ระบบสำเร็จ']);

        } else {
            // --- LOGIN FAILED ---
            
            $attempts = $user['login_attempts'] + 1;
            
            if ($attempts >= 5) {
                // ผิดครบ 5 ครั้ง -> สั่งล็อค 15 นาที และรีเซ็ตจำนวนครั้งรอรอบใหม่หลังปลดล็อค
                // (Logic: ล็อคทันที, พอเวลาหมดก็จะเริ่มนับ 1 ใหม่เองในการ Login ครั้งถัดไปที่ผิด)
                $sql = "UPDATE admin_users SET login_attempts = 0, locked_until = DATE_ADD(NOW(), INTERVAL 15 MINUTE) WHERE admin_id = :id";
                $params = [':id' => $user['admin_id']];
                $msg = "คุณใส่รหัสผิดเกินกำหนด บัญชีถูกระงับ 15 นาที";
            } else {
                // ยังผิดไม่ครบ -> นับต่อ
                $sql = "UPDATE admin_users SET login_attempts = :att WHERE admin_id = :id";
                $params = [':att' => $attempts, ':id' => $user['admin_id']];
                
                $remaining = 5 - $attempts;
                $msg = "ชื่อผู้ใช้งานหรือรหัสผ่านไม่ถูกต้อง (เหลือโอกาส $remaining ครั้ง)";
            }
            
            $conn->prepare($sql)->execute($params);
            echo json_encode(['status' => 'error', 'message' => $msg]);
        }

    } catch (PDOException $e) {
        // [SECURITY] ซ่อน Error จริงจาก Database
        error_log($e->getMessage()); // บันทึกลง Server Log แทน
        echo json_encode(['status' => 'error', 'message' => 'เกิดข้อผิดพลาดภายในระบบ (System Error)']);
    }
    exit;
}

if ($action === 'logout') {
    if (session_status() === PHP_SESSION_NONE) session_start();
    
    // [SECURITY] ล้าง Session ให้เกลี้ยง (Clean Logout)
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
    
    echo json_encode(['status' => 'success']);
    exit;
}
?>