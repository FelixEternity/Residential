<?php
// เริ่ม Session (ถ้ายังไม่มี)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. ล้างค่าตัวแปรใน Session
$_SESSION = [];

// 2. ลบ Session Cookie ที่ฝั่ง Browser (สำคัญมากสำหรับการ Logout ที่สมบูรณ์)
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// 3. ทำลาย Session ที่ฝั่ง Server
session_destroy();

// 4. ส่งกลับหน้า Login
header("Location: ../login.php");
exit;
?>