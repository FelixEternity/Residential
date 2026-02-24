<?php
// [SECURITY] ตั้งค่า Cookie Params ก่อนเริ่ม Session เสมอ
if (session_status() === PHP_SESSION_NONE) {
    // บังคับให้ Cookie ปลอดภัย (ป้องกัน JavaScript ขโมย Session)
    ini_set('session.cookie_httponly', 1); 
    ini_set('session.use_only_cookies', 1);
    
    // **สำคัญ** ถ้าใช้ HTTPS บน Server จริง ให้แก้เป็น 1
    ini_set('session.cookie_secure', 0); 

    session_start();
}

// สร้าง CSRF Token ถ้ายังไม่มี
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// [FIXED] เปลี่ยนชื่อฟังก์ชันเป็น verifyCsrfToken (ไม่มี underscore) ให้ตรงกับ auth_handler.php
function verifyCsrfToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// ฟังก์ชันป้องกัน XSS (แถมให้ เพื่อใช้ในไฟล์อื่น)
function e($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}
?>