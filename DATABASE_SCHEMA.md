# 🗄️ Database Schema - ระบบบ้านพักครู

**Last Updated:** February 24, 2026

## ภาพรวม
ระบบบันทึกค่าไฟฟ้าและน้ำประปาใช้ฐานข้อมูล **MySQL** โครงสร้างแบบ **Relational Database**

---

## 📊 ERD (Entity-Relationship Diagram)

```
┌─────────────────┐
│    USERS        │
├─────────────────┤
│ PK user_id      │
│    username     │
│    password     │
│    role         │
│    created_at   │
└─────────────────┘

┌──────────────────┐         ┌──────────────────┐
│   LOCATIONS      │         │     POSITIONS    │
├──────────────────┤         ├──────────────────┤
│ PK location_id   │         │ PK position_id   │
│    location_name │         │    position_name │
│    created_at    │         │    created_at    │
└──────────────────┘         └──────────────────┘
         │                            │
         │ 1:Many                     │ 1:Many
         │                            │
         ↓                            ↓
┌──────────────────┐         ┌──────────────────┐
│   HOUSE_INFO     │         │     PERSONS      │
├──────────────────┤         ├──────────────────┤
│ PK house_id      │         │ PK person_id     │
│    house_name    │         │    first_name    │
│    house_image   │         │    last_name     │
│ FK location_id   │─────┐   │ FK position_id   │
│    created_at    │     ├──→│ FK house_id      │
└──────────────────┘     │   │    phone         │
         │               │   │    email         │
         │               │   │    created_at    │
         │               │   └──────────────────┘
         │               │
         │ 1:Many        │
         │               │
         ├───────────────┘
         │
         ├──────────────────────┐
         │                      │
         ↓                      ↓
┌──────────────────┐   ┌──────────────────┐
│     METERS       │   │  RESIDENCIES    │
├──────────────────┤   ├──────────────────┤
│ PK meter_id      │   │ PK residency_id  │
│    meter_serial  │   │ FK person_id     │
│    meter_type    │   │ FK house_id      │
│ FK house_id      │   │    move_in_date  │
│    created_at    │   │    move_out_date │
└──────────────────┘   │    initial_elec  │
         │             │    initial_water │
         │             │    final_elec    │
         │ 1:Many      │    final_water   │
         │             │    created_at    │
         │             └──────────────────┘
         │
         ├─────────────────────┬─────────────────────┐
         │                     │                     │
         ↓                     ↓                     ↓
┌────────────────────┐ ┌────────────────────┐ ┌──────────────────┐
│ ELECTRIC_READINGS  │ │  WATER_READINGS   │ │ RATE_SETTINGS   │
├────────────────────┤ ├────────────────────┤ ├──────────────────┤
│ PK reading_id      │ │ PK reading_id      │ │ PK rate_id       │
│ FK meter_id        │ │ FK meter_id        │ │ FK location_id   │
│    month           │ │    month           │ │    month         │
│    year            │ │    year            │ │    year          │
│    previous_reading│ │    previous_reading│ │    elec_rate     │
│    current_reading │ │    current_reading │ │    water_rate    │
│    usage           │ │    usage           │ │    updated_at    │
│    created_at      │ │    created_at      │ └──────────────────┘
└────────────────────┘ └────────────────────┘        ↑
                                                      │
                                              1:Many
```

---

## 📋 Table Details

### 1. **USERS** - ผู้ใช้ระบบ (Admin/Staff)

```sql
CREATE TABLE users (
  user_id INT PRIMARY KEY AUTO_INCREMENT COMMENT 'รหัสผู้ใช้',
  username VARCHAR(50) UNIQUE NOT NULL COMMENT 'ชื่อผู้ใช้งาน',
  password VARCHAR(255) NOT NULL COMMENT 'รหัสผ่าน (Hash)',
  role ENUM('admin', 'staff') DEFAULT 'staff' COMMENT 'สิทธิ์การใช้งาน',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'วันที่สร้าง',
  KEY idx_username (username),
  KEY idx_role (role)
);
```

**Data Types:**
- `user_id`: Auto-increment
- `username`: Unique, max 50 chars
- `password`: bcrypt hash (255 chars)
- `role`: enum (admin/staff)

**Example:**
```
user_id | username | password                           | role  | created_at
1       | admin    | $2y$10$...bcrypt hash...           | admin | 2026-01-01
2       | staff1   | $2y$10$...bcrypt hash...           | staff | 2026-01-15
```

---

### 2. **LOCATIONS** - โซนที่พัก

```sql
CREATE TABLE locations (
  location_id INT PRIMARY KEY AUTO_INCREMENT COMMENT 'รหัสโซน',
  location_name VARCHAR(100) NOT NULL UNIQUE COMMENT 'ชื่อโซน',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'วันที่สร้าง',
  KEY idx_location_name (location_name)
);
```

**Example:**
```
location_id | location_name | created_at
1           | โซน A         | 2026-01-01
2           | โซน B         | 2026-01-02
3           | แฟลต 1        | 2026-01-03
```

---

### 3. **HOUSE_INFO** - ข้อมูลบ้านพัก

```sql
CREATE TABLE house_info (
  house_id INT PRIMARY KEY AUTO_INCREMENT COMMENT 'รหัสบ้าน',
  house_name VARCHAR(100) NOT NULL COMMENT 'ชื่อบ้าน/เลขที่บ้าน',
  house_image VARCHAR(255) NULL COMMENT 'ชื่อไฟล์รูปภาพบ้าน',
  location_id INT NOT NULL COMMENT 'รหัสโซนที่พัก',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'วันที่สร้าง',
  FOREIGN KEY (location_id) REFERENCES house_location(location_id) ON DELETE RESTRICT,
  KEY idx_location_id (location_id),
  KEY idx_house_name (house_name)
);
```

**Example:**
```
house_id | house_name     | house_image          | location_id | created_at
1        | บ้านเลขที่ 101 | house_1_123456.jpg   | 1           | 2026-01-01
2        | บ้านเลขที่ 102 | NULL                 | 1           | 2026-01-01
3        | บ้านเลขที่ 201 | house_3_123457.jpg   | 2           | 2026-01-02
```

**ข้อกำหนด:**
- ชื่อบ้านสามารถซ้ำได้ในโซนต่างกัน
- house_image เก็บชื่อไฟล์ภาพ (ถ้ามี)

---

### 4. **POSITIONS** - ตำแหน่ง

```sql
CREATE TABLE positions (
  position_id INT PRIMARY KEY AUTO_INCREMENT COMMENT 'รหัสตำแหน่ง',
  position_name VARCHAR(100) NOT NULL UNIQUE COMMENT 'ชื่อตำแหน่ง',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'วันที่สร้าง',
  KEY idx_position_name (position_name)
);
```

**Example:**
```
position_id | position_name | created_at
1           | ครูผู้สอน      | 2026-01-01
2           | เจ้าหน้าที่    | 2026-01-01
3           | อาจารย์       | 2026-01-02
```

---

### 5. **PERSONS** - บุคลากร

```sql
CREATE TABLE persons (
  person_id INT PRIMARY KEY AUTO_INCREMENT COMMENT 'รหัสบุคลากร',
  first_name VARCHAR(50) NOT NULL COMMENT 'ชื่อจริง',
  last_name VARCHAR(50) NOT NULL COMMENT 'นามสกุล',
  position_id INT COMMENT 'รหัสตำแหน่ง',
  house_id INT COMMENT 'รหัสบ้าน',
  phone VARCHAR(20) COMMENT 'เบอร์โทร',
  email VARCHAR(100) COMMENT 'อีเมล',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'วันที่สร้าง',
  FOREIGN KEY (position_id) REFERENCES positions(position_id) ON DELETE SET NULL,
  FOREIGN KEY (house_id) REFERENCES house_info(house_id) ON DELETE SET NULL,
  KEY idx_name (first_name, last_name),
  KEY idx_position_id (position_id),
  KEY idx_house_id (house_id)
);
```

**Example:**
```
person_id | first_name | last_name | position_id | house_id | phone       | email
1         | สมชาย     | ใจดี      | 1           | 1        | 0812345678  | somchai@mail
2         | วิชา      | สำเร็จ    | 2           | 2        | 0898765432  | vicha@mail
```

---

### 6. **METERS** - มิเตอร์ไฟฟ้า/น้ำ

```sql
CREATE TABLE meters (
  meter_id INT PRIMARY KEY AUTO_INCREMENT COMMENT 'รหัสมิเตอร์',
  meter_serial VARCHAR(50) UNIQUE NOT NULL COMMENT 'Serial No. มิเตอร์',
  meter_type ENUM('electric', 'water') NOT NULL COMMENT 'ประเภท (ไฟฟ้า/น้ำ)',
  house_id INT COMMENT 'รหัสบ้าน (NULL = มิเตอร์ทั่วไป)',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'วันที่สร้าง',
  FOREIGN KEY (house_id) REFERENCES house_info(house_id) ON DELETE SET NULL,
  KEY idx_serial (meter_serial),
  KEY idx_type (meter_type),
  KEY idx_house_id (house_id)
);
```

**Example:**
```
meter_id | meter_serial | meter_type | house_id | created_at
1        | EL001        | electric   | 1        | 2026-01-01
2        | WL001        | water      | 1        | 2026-01-01
3        | EL002        | electric   | 2        | 2026-01-02
4        | WL002        | water      | 2        | 2026-01-02
5        | EL-MAIN      | electric   | NULL     | 2026-01-01 (มิเตอร์ทั่วไป)
```

---

### 7. **RESIDENCIES** - ประวัติการพัก

```sql
CREATE TABLE residencies (
  residency_id INT PRIMARY KEY AUTO_INCREMENT COMMENT 'รหัสการพัก',
  person_id INT NOT NULL COMMENT 'รหัสบุคลากร',
  house_id INT NOT NULL COMMENT 'รหัสบ้าน',
  move_in_date DATE NOT NULL COMMENT 'วันย้ายเข้า',
  move_out_date DATE COMMENT 'วันย้ายออก (NULL = ยังพักอยู่)',
  initial_elec_reading DECIMAL(10,2) COMMENT 'ค่า Meter ไฟ เมื่อเข้า',
  initial_water_reading DECIMAL(10,2) COMMENT 'ค่า Meter น้ำ เมื่อเข้า',
  final_elec_reading DECIMAL(10,2) COMMENT 'ค่า Meter ไฟ เมื่อออก',
  final_water_reading DECIMAL(10,2) COMMENT 'ค่า Meter น้ำ เมื่อออก',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'วันที่บันทึก',
  FOREIGN KEY (person_id) REFERENCES persons(person_id) ON DELETE RESTRICT,
  FOREIGN KEY (house_id) REFERENCES house_info(house_id) ON DELETE RESTRICT,
  KEY idx_person (person_id),
  KEY idx_house (house_id),
  KEY idx_dates (move_in_date, move_out_date)
);
```

**Example:**
```
residency_id | person_id | house_id | move_in_date | move_out_date | initial_elec | ...
1            | 1         | 1        | 2023-01-01   | NULL          | 1000.00      | ...
2            | 2         | 2        | 2023-02-01   | 2025-12-15    | 2000.00      | ...
```

---

### 8. **ELECTRIC_READINGS** - บิลไฟฟ้า

```sql
CREATE TABLE electric_readings (
  reading_id INT PRIMARY KEY AUTO_INCREMENT COMMENT 'รหัสบิล',
  meter_id INT NOT NULL COMMENT 'รหัสมิเตอร์',
  month INT NOT NULL COMMENT 'เดือน (1-12)',
  year INT NOT NULL COMMENT 'ปี (ค.ศ.)',
  previous_reading DECIMAL(10,2) COMMENT 'ค่า Meter ก่อนหน้า',
  current_reading DECIMAL(10,2) NOT NULL COMMENT 'ค่า Meter ครั้งนี้',
  usage DECIMAL(10,2) COMMENT 'หน่วยใช้ = current - previous',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'วันที่บันทึก',
  FOREIGN KEY (meter_id) REFERENCES meters(meter_id) ON DELETE RESTRICT,
  UNIQUE KEY unique_reading (meter_id, month, year),
  KEY idx_period (month, year)
);
```

**Example:**
```
reading_id | meter_id | month | year | previous_reading | current_reading | usage  | created_at
1          | 1        | 1     | 2026 | 1000.00          | 1100.00         | 100.00 | 2026-02-01
2          | 1        | 2     | 2026 | 1100.00          | 1250.00         | 150.00 | 2026-03-01
```

---

### 9. **WATER_READINGS** - บิลน้ำ

```sql
CREATE TABLE water_readings (
  reading_id INT PRIMARY KEY AUTO_INCREMENT COMMENT 'รหัสบิล',
  meter_id INT NOT NULL COMMENT 'รหัสมิเตอร์',
  month INT NOT NULL COMMENT 'เดือน (1-12)',
  year INT NOT NULL COMMENT 'ปี (ค.ศ.)',
  previous_reading DECIMAL(10,2) COMMENT 'ค่า Meter ก่อนหน้า',
  current_reading DECIMAL(10,2) NOT NULL COMMENT 'ค่า Meter ครั้งนี้',
  usage DECIMAL(10,2) COMMENT 'หน่วยใช้ = current - previous',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'วันที่บันทึก',
  FOREIGN KEY (meter_id) REFERENCES meters(meter_id) ON DELETE RESTRICT,
  UNIQUE KEY unique_reading (meter_id, month, year),
  KEY idx_period (month, year)
);
```

โครงสร้างเดียวกับ ELECTRIC_READINGS

---

### 10. **RATE_SETTINGS** - อัตราค่าบริการ

```sql
CREATE TABLE rate_settings (
  rate_id INT PRIMARY KEY AUTO_INCREMENT COMMENT 'รหัสอัตรา',
  location_id INT NOT NULL COMMENT 'รหัสโซน',
  month INT NOT NULL COMMENT 'เดือน (1-12)',
  year INT NOT NULL COMMENT 'ปี (ค.ศ.)',
  elec_rate DECIMAL(8,2) NOT NULL COMMENT 'อัตราค่าไฟ (บาท/หน่วย)',
  water_rate DECIMAL(8,2) NOT NULL COMMENT 'อัตราค่าน้ำ (บาท/หน่วย)',
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'อัปเดตล่าสุด',
  FOREIGN KEY (location_id) REFERENCES locations(location_id) ON DELETE RESTRICT,
  UNIQUE KEY unique_rate (location_id, month, year),
  KEY idx_period (month, year)
);
```

**Example:**
```
rate_id | location_id | month | year | elec_rate | water_rate | updated_at
1       | 1           | 2     | 2026 | 5.00      | 20.00      | 2026-01-15 10:30:00
2       | 2           | 2     | 2026 | 6.00      | 22.00      | 2026-01-15 10:30:00
```

---

## 🔑 Key Relationships

### 1:Many Relationships
```
locations (1) ← → (Many) house_info
positions (1) ← → (Many) persons
meters (1) ← → (Many) electric_readings
meters (1) ← → (Many) water_readings
house_info (1) ← → (Many) residencies
persons (1) ← → (Many) residencies
locations (1) ← → (Many) rate_settings
```

---

## 📊 Sample Queries

### ค้นหาบิลลูกบ้าน
```sql
SELECT 
    h.house_number,
    r.month,
    r.year,
    elec.current_reading as elec_reading,
    water.current_reading as water_reading,
    (elec.usage * rate.elec_rate) as elec_cost,
    (water.usage * rate.water_rate) as water_cost,
    ((elec.usage * rate.elec_rate) + (water.usage * rate.water_rate)) as total_cost
FROM house_info h
JOIN electric_readings elec ON h.house_id = elec.meter_id
JOIN water_readings water ON h.house_id = water.meter_id
JOIN rate_settings rate ON h.location_id = rate.location_id
    AND elec.month = rate.month 
    AND elec.year = rate.year
WHERE h.house_name = 'บ้านเลขที่ 101' 
    AND elec.month = 2 
    AND elec.year = 2026;
```

### สถิติบ้านทั้งหมด
```sql
SELECT 
    COUNT(*) as total_houses,
    SUM(CASE WHEN EXISTS(
        SELECT 1 FROM residencies 
        WHERE house_id = house_info.house_id 
        AND move_out_date IS NULL
    ) THEN 1 ELSE 0 END) as occupied,
    COUNT(*) - SUM(CASE WHEN EXISTS(...) THEN 1 ELSE 0 END) as vacant
FROM house_info;
```

### ประวัติการพักแล้ว
```sql
SELECT 
    p.first_name,
    p.last_name,
    h.house_name,
    res.move_in_date,
    res.move_out_date,
    (res.final_elec_reading - res.initial_elec_reading) as total_elec_usage,
    (res.final_water_reading - res.initial_water_reading) as total_water_usage
FROM residencies res
JOIN persons p ON res.person_id = p.person_id
JOIN house_info h ON res.house_id = h.house_id
WHERE res.move_out_date IS NOT NULL
ORDER BY res.move_out_date DESC;
```

---

## 🔧 Maintenance

### Index Strategy
- Primary Key ทุก table
- UNIQUE constraints สำหรับ unique data
- Foreign Key สำหรับความสัมพันธ์
- Regular Index สำหรับ WHERE/JOIN

### Backup Strategy
```bash
# Backup Database
mysqldump -u root -p residential > backup_$(date +%Y%m%d).sql

# Restore
mysql -u root -p residential < backup_20260216.sql
```

---

## 📝 Notes

- ทุก timestamp ตั้ง timezone Bangkok (+7:00)
- Decimals ใช้เก็บค่าไฟ-น้ำ (DECIMAL(10,2))
- Foreign Key: ON DELETE RESTRICT/SET NULL
- ชื่อ table/field ใช้ snake_case
- Comments ในไทยทั้งหมดสำหรับง่ายต่อการดูแล

---

**Last Updated: February 2026**
