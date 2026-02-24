# 🚀 Installation & Setup Guide

## ⚙️ System Requirements

### Minimum Requirements
- **PHP**: 7.4 or higher
- **MySQL**: 5.7 or higher (or MariaDB 10.3+)
- **Web Server**: Apache 2.4+ or Nginx
- **Extensions**: PDO, PDO MySQL

### Recommended Setup
- **PHP**: 8.0+
- **MySQL**: 8.0+
- **Apache**: 2.4.41+
- XAMPP/WAMP/LAMP pre-configured

---

## 📥 Installation Steps

### Step 1: Download & Extract Project

```bash
# Copy project folder to web root
# Windows XAMPP:
C:\xampp\htdocs\residential\

# Linux:
/var/www/html/residential/

# macOS:
/Library/WebServer/Documents/residential/
```

---

### Step 2: Create Database

#### Option A: Using phpMyAdmin (Easy)
```
1. เปิด phpMyAdmin: http://localhost/phpmyadmin
2. ใส่ "residential" ในช่องชื่อฐานข้อมูล
3. ตั้งค่า: utf8mb4_unicode_ci
4. กดสร้างฐานข้อมูล (Create)
```

#### Option B: Using MySQL CLI

```sql
mysql -u root -p

CREATE DATABASE residential 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE residential;
```

---

### Step 3: Import Database Schema

```bash
# Windows (Command Prompt)
cd C:\xampp\mysql\bin
mysql -u root -p residential < C:\xampp\htdocs\residential\database_backup.sql

# Linux/Mac (Terminal)
mysql -u root -p residential < /path/to/residential/database_backup.sql
```

**ถ้าไม่มี SQL file ให้รัน SQL ตามด้านล่าง:**

#### Create Tables (SQL Script)

```sql
-- Users
CREATE TABLE users (
  user_id INT PRIMARY KEY AUTO_INCREMENT,
  username VARCHAR(50) UNIQUE NOT NULL,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin', 'staff') DEFAULT 'staff',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Locations
CREATE TABLE locations (
  location_id INT PRIMARY KEY AUTO_INCREMENT,
  location_name VARCHAR(100) NOT NULL UNIQUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Positions
CREATE TABLE positions (
  position_id INT PRIMARY KEY AUTO_INCREMENT,
  position_name VARCHAR(100) NOT NULL UNIQUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Houses
CREATE TABLE houses (
  house_id INT PRIMARY KEY AUTO_INCREMENT,
  house_number VARCHAR(50) NOT NULL,
  location_id INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (location_id) REFERENCES locations(location_id) ON DELETE RESTRICT,
  UNIQUE KEY unique_house (house_number, location_id),
  KEY idx_location_id (location_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Persons
CREATE TABLE persons (
  person_id INT PRIMARY KEY AUTO_INCREMENT,
  first_name VARCHAR(50) NOT NULL,
  last_name VARCHAR(50) NOT NULL,
  position_id INT,
  house_id INT,
  phone VARCHAR(20),
  email VARCHAR(100),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (position_id) REFERENCES positions(position_id) ON DELETE SET NULL,
  FOREIGN KEY (house_id) REFERENCES houses(house_id) ON DELETE SET NULL,
  KEY idx_name (first_name, last_name),
  KEY idx_position (position_id),
  KEY idx_house (house_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Meters
CREATE TABLE meters (
  meter_id INT PRIMARY KEY AUTO_INCREMENT,
  meter_serial VARCHAR(50) UNIQUE NOT NULL,
  meter_type ENUM('electric', 'water') NOT NULL,
  house_id INT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (house_id) REFERENCES houses(house_id) ON DELETE SET NULL,
  KEY idx_serial (meter_serial),
  KEY idx_type (meter_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Residencies
CREATE TABLE residencies (
  residency_id INT PRIMARY KEY AUTO_INCREMENT,
  person_id INT NOT NULL,
  house_id INT NOT NULL,
  move_in_date DATE NOT NULL,
  move_out_date DATE,
  initial_elec_reading DECIMAL(10,2),
  initial_water_reading DECIMAL(10,2),
  final_elec_reading DECIMAL(10,2),
  final_water_reading DECIMAL(10,2),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (person_id) REFERENCES persons(person_id) ON DELETE RESTRICT,
  FOREIGN KEY (house_id) REFERENCES houses(house_id) ON DELETE RESTRICT,
  KEY idx_person (person_id),
  KEY idx_house (house_id),
  KEY idx_dates (move_in_date, move_out_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Electric Readings
CREATE TABLE electric_readings (
  reading_id INT PRIMARY KEY AUTO_INCREMENT,
  meter_id INT NOT NULL,
  month INT NOT NULL,
  year INT NOT NULL,
  previous_reading DECIMAL(10,2),
  current_reading DECIMAL(10,2) NOT NULL,
  usage DECIMAL(10,2),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (meter_id) REFERENCES meters(meter_id) ON DELETE RESTRICT,
  UNIQUE KEY unique_reading (meter_id, month, year),
  KEY idx_period (month, year)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Water Readings
CREATE TABLE water_readings (
  reading_id INT PRIMARY KEY AUTO_INCREMENT,
  meter_id INT NOT NULL,
  month INT NOT NULL,
  year INT NOT NULL,
  previous_reading DECIMAL(10,2),
  current_reading DECIMAL(10,2) NOT NULL,
  usage DECIMAL(10,2),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (meter_id) REFERENCES meters(meter_id) ON DELETE RESTRICT,
  UNIQUE KEY unique_reading (meter_id, month, year),
  KEY idx_period (month, year)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rate Settings
CREATE TABLE rate_settings (
  rate_id INT PRIMARY KEY AUTO_INCREMENT,
  location_id INT NOT NULL,
  month INT NOT NULL,
  year INT NOT NULL,
  elec_rate DECIMAL(8,2) NOT NULL,
  water_rate DECIMAL(8,2) NOT NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (location_id) REFERENCES locations(location_id) ON DELETE RESTRICT,
  UNIQUE KEY unique_rate (location_id, month, year),
  KEY idx_period (month, year)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### Step 4: Configure Database Connection

**File**: `Database/config.php`

```php
<?php
date_default_timezone_set('Asia/Bangkok'); // ← ตั้งเวลาไทย

$host = 'localhost';        // ← ชื่อ Host
$db   = 'residential';      // ← ชื่อ Database
$username = "root";         // ← Username MySQL
$password = "";             // ← Password MySQL (ว่างเว้นถ้าไม่มี)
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
    die("Database Connection Failed: " . $e->getMessage());
}
?>
```

**สำหรับ XAMPP/WAMP:**
- MySQL Username: `root`
- MySQL Password: (empty)
- Database Host: `localhost`

---

### Step 5: Create First Admin Account

#### Option A: Using phpMyAdmin

```sql
-- คำสั่ง SQL
-- password hash สำหรับ "admin123" ด้วย password_hash()

INSERT INTO users (username, password, role) VALUES (
  'admin',
  '$2y$10$UMhvKwZvBDJpDpYlBLfBz.lQq6C8Y8K.jQFm2T2r3K3K.Z/gQPQM2',  -- hash of "admin123"
  'admin'
);
```

#### Option B: Using PHP Script

สร้างไฟล์ `init_admin.php` (ลบหลังใช้):

```php
<?php
include 'Database/config.php';

$username = 'admin';
$password = 'admin123';  // ← เปลี่ยนเป็นรหัสผ่านที่ต้องการ
$password_hash = password_hash($password, PASSWORD_BCRYPT);

try {
    $stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
    $stmt->execute([$username, $password_hash, 'admin']);
    echo "✅ Admin created successfully!<br>";
    echo "Username: " . $username . "<br>";
    echo "Password: " . $password . "<br>";
    echo "<p style='color:red'>⚠️ Delete this file after creating admin!</p>";
} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>
```

จากนั้น:
1. เปิด `http://localhost/residential/init_admin.php`
2. ดำเนินการสร้าง Admin
3. **ลบไฟล์ init_admin.php**

---

### Step 6: Verify Installation

#### Test 1: Check PHP Configuration
```
เปิด: http://localhost/residential/login.php

ควรเห็น:
- Bootstrap Design ✓
- Login Form ✓
- Kanit Thai Font ✓
```

#### Test 2: Test Database Connection
สร้างไฟล์ `test_db.php`:

```php
<?php
include 'Database/config.php';

try {
    $result = $conn->query("SELECT 1");
    if ($result) {
        echo "✅ Database connected successfully!";
    }
} catch (Exception $e) {
    echo "❌ Database error: " . $e->getMessage();
}
?>
```

#### Test 3: Login Test
```
URL: http://localhost/residential/login.php
Username: admin
Password: admin123
```

---

## 🔧 Configuration Options

### 1. Enable/Disable Errors Display

**File**: `Database/config.php`

```php
// Show errors on local development
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Hide errors on production
ini_set('display_errors', 0);
error_reporting(E_ALL);
```

### 2. HTTPS Configuration

**File**: `backend/security_helper.php`

```php
// ปกติ (HTTP - Local Development)
ini_set('session.cookie_secure', 0);

// Production (HTTPS)
ini_set('session.cookie_secure', 1);
```

### 3. Session Timeout

เพิ่มใน `backend/security_helper.php`:

```php
// Set session timeout to 1 hour
ini_set('session.gc_maxlifetime', 3600);
session_set_cookie_params(3600);
```

### 4. Upload Limits

เพิ่มใน `.htaccess` (ถ้าใช้ Apache):

```
php_value upload_max_filesize 10M
php_value post_max_size 10M
```

---

## 📁 Directory Permissions

### Linux/Mac
```bash
# Set permissions
chmod -R 755 residential/
chmod -R 775 residential/uploads/  # ถ้ามี
chmod 755 residential/Database/
```

### Windows
```bash
# Right-click folder → Properties → Security → Edit
# Add "Modify" permission หรือทำให้ Permission เต็ม
```

---

## 🐛 Troubleshooting

### ❌ Cannot Connect to Database

**Error**: `SQLSTATE[HY000] [2002] No such file or directory`

**Solution:**
```
1. ตรวจสอบ MySQL Server ทำงาน
2. เปิด phpMyAdmin เพื่อเช็ค
3. ตรวจสอบ Database/config.php ค่า host/username
```

### ❌ Login ไม่ได้

**Error**: `Username or password incorrect`

**Solution:**
```
1. ตรวจสอบ Admin record ใน users table
2. ลองสร้าง Admin ใหม่
3. ตรวจสอบ password hash ถูกต้อง
```

### ❌ Session ไม่เก็บ

**Error**: Redirect ไปหน้า login ทุกครั้ง

**Solution:**
```php
// เพิ่มใน Database/config.php
session_save_path('/tmp');
```

### ❌ Thai Font ไม่แสดง

**Solution:**
- ตรวจสอบ `charset=utf8mb4`
- ตรวจสอบ HTML head: `<meta charset="UTF-8">`

### ❌ AJAX Request ไม่ได้

**Error**: CORS error หรือ 404

**Solution:**
```
1. ตรวจสอบ Backend URL ถูกต้อง
2. ตรวจสอบ CSRF Token ใน Request
3. ดู Browser Console เพื่อดู Error
```

---

## 📊 Initial Data Setup

### ตัวอย่างการเพิ่มข้อมูลแรก

```sql
-- เพิ่มโซน
INSERT INTO locations (location_name) VALUES ('โซน A'), ('โซน B');

-- เพิ่มตำแหน่ง
INSERT INTO positions (position_name) VALUES ('ครูผู้สอน'), ('เจ้าหน้าที่');

-- เพิ่มบ้าน
INSERT INTO houses (house_number, location_id) VALUES 
('101', 1), ('102', 1), ('103', 1),
('201', 2), ('202', 2);

-- เพิ่มมิเตอร์
INSERT INTO meters (meter_serial, meter_type, house_id) VALUES 
('EL001', 'electric', 1),
('WL001', 'water', 1),
('EL002', 'electric', 2),
('WL002', 'water', 2);

-- เพิ่มบุคลากร
INSERT INTO persons (first_name, last_name, position_id, house_id, phone, email) VALUES 
('สมชาย', 'ใจดี', 1, 1, '0812345678', 'somchai@mail.com'),
('วิชา', 'สำเร็จ', 2, 2, '0898765432', 'vicha@mail.com');

-- เพิ่มอัตราค่า
INSERT INTO rate_settings (location_id, month, year, elec_rate, water_rate) VALUES 
(1, 2, 2026, 5.00, 20.00),
(2, 2, 2026, 6.00, 22.00);
```

---

## 🚀 Starting Development Server

### XAMPP
```
1. เปิด XAMPP Control Panel
2. Start Apache & MySQL
3. เปิด: http://localhost/residential/login.php
```

### WAMP
```
1. Start WAMP
2. http://localhost/residential/login.php
```

### PHP Built-in Server
```bash
cd c:\xampp\htdocs\residential
php -S localhost:8000
# เปิด http://localhost:8000/login.php
```

### Docker (Optional)

สร้างไฟล์ `docker-compose.yml`:

```yaml
version: '3'

services:
  mysql:
    image: mysql:8.0
    environment:
      MYSQL_ROOT_PASSWORD: root
      MYSQL_DATABASE: residential
    ports:
      - "3306:3306"
    volumes:
      - mysql_data:/var/lib/mysql

  php:
    image: php:8.0-apache
    ports:
      - "80:80"
    volumes:
      - .:/var/www/html
    depends_on:
      - mysql
    environment:
      MYSQL_HOST: mysql
      MYSQL_DB: residential
      MYSQL_USER: root
      MYSQL_PASSWORD: root

volumes:
  mysql_data:
```

Run:
```bash
docker-compose up -d
```

---

## 📈 Post-Installation Checklist

- [ ] Database สร้างเรียบร้อย
- [ ] Tables import สำเร็จ
- [ ] Database config ถูกต้อง
- [ ] Admin account สร้างเรียบร้อย
- [ ] Login ได้สำเร็จ
- [ ] Dashboard โหลดข้อมูลได้
- [ ] เพิ่มข้อมูลตัวอย่าง (Locations, Persons, etc.)
- [ ] ตั้งค่าอัตราค่า (Rate Settings)
- [ ] ทดสอบฟีเจอร์หลักทั้งหมด

---

## 📚 Next Steps

1. **อ่านเอกสาร**: README.md, API_DOCUMENTATION.md
2. **ทดสอบ**: ลองใช้ทุกหน้าและฟีเจอร์
3. **ปรับแต่ง**: เปลี่ยนชื่อ, โลโก้, สี ตามต้องการ
4. **Backup**: สำรองข้อมูลฐานข้อมูลอย่างสม่ำเสมอ
5. **Deploy**: ส่งขึ้น Production Server

---

**Happy Installing! 🎉**

Last Updated: February 2026
