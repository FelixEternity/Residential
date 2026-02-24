<?php

ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

// ตั้งค่า Timezone เป็นไทย เพื่อให้เวลาจดมิเตอร์/ออกบิลถูกต้อง
date_default_timezone_set('Asia/Bangkok');

$host = 'localhost'; 
$db   = 'residential';
$username = "root";
$password = "";
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci, time_zone = '+07:00'"
];

try {
    $conn = new PDO($dsn, $username, $password, $options);
} catch (\PDOException $e) {
    // กรณี Connect ไม่ได้ ให้หยุดทำงานและแจ้ง Error (ปิดใน Production)
    // throw new \PDOException($e->getMessage(), (int)$e->getCode());
    die("Database Connection Failed: " . $e->getMessage());
}
?>