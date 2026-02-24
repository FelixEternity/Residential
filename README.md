# 🏠 ระบบบันทึกค่าไฟฟ้าและน้ำประปา - บ้านพักครูในวิทยาลัย
## Residential Utility Management System

**Last Updated:** February 24, 2026

---

## 📖 สารบัญ
1. [ภาพรวมระบบ](#ภาพรวมระบบ)
2. [โครงสร้างระบบ](#โครงสร้างระบบ)
3. [โครงสร้างไฟล์และโฟลเดอร์](#โครงสร้างไฟล์และโฟลเดอร์)
4. [ฟังก์ชันของแต่ละหน้า](#ฟังก์ชันของแต่ละหน้า)
5. [ตัวอย่างการใช้งาน](#ตัวอย่างการใช้งาน)
6. [การติดตั้ง](#การติดตั้ง)
7. [API Documentation](#api-documentation)

---

## 📝 ภาพรวมระบบ

ระบบ **Residential Utility Management** ออกแบบมาเพื่อ:
- 📊 จดบันทึกการใช้ไฟฟ้าและน้ำประปา
- 💰 คำนวณและออกบิลรายเดือน
- 📋 จัดการข้อมูลบ้านพักและผู้พักอาศัย
- 👥 บริหารข้อมูลบุคลากรและตำแหน่ง
- 📍 จัดการโซนที่พักหลายแหล่ง
- 🔐 ระบบสิทธิ์การเข้าใช้งาน (Admin, User)

**เป้าหมายกลุ่มผู้ใช้:**
- ผู้ดูแลระบบ (Admin) - จัดการทั้งระบบ
- เจ้าหน้าที่ - บันทึกการใช้ทรัพยากร
- ผู้พักอาศัย - ตรวจสอบบิล

---

## 🏗️ โครงสร้างระบบ

```
┌─────────────────────────────────────────────┐
│       Frontend Layer (PHP Pages)            │
│  (ข้อมูล, ฟอร์ม, ตารางแสดงผลทั้งหมด)        │
└──────────────────┬──────────────────────────┘
                   │ AJAX Requests
                   ↓
┌─────────────────────────────────────────────┐
│    Backend Layer (API Handlers)             │
│  (ประมวลผลข้อมูล, บันทึก, ลบ, แก้ไข)        │
├─────────────────────────────────────────────┤
│  - Auth Handler (เข้าสู่ระบบ)                │
│  - Admin Handler (จัดการแอดมิน)              │
│  - House/Person/Meter Handlers              │
│  - Recording Handlers (บิล)                  │
└──────────────────┬──────────────────────────┘
                   │ SQL Queries
                   ↓
┌─────────────────────────────────────────────┐
│    Database Layer (MySQL/MariaDB)           │
│  (residential database)                     │
├─────────────────────────────────────────────┤
│  Tables: users, houses, meters,             │
│  electric_readings, water_readings, etc.    │
└─────────────────────────────────────────────┘
```

---

## 📂 โครงสร้างไฟล์และโฟลเดอร์

```
residential/
│
├── 📄 ประหนึ่งหน้าหลัก (Frontend Pages)
│   ├── index.php                   # 🔍 หน้าแสดงบิลลูกบ้าน (Public)
│   ├── login.php                   # 🔐 หน้าเข้าสู่ระบบ
│   ├── dashboard.php               # 📊 หน้าแดชบอร์ด (Admin)
│   ├── admin_manager.php           # 👤 จัดการแอดมิน
│   ├── house_info.php              # 🏠 จัดการข้อมูลบ้านพัก
│   ├── location_info.php           # 📍 จัดการโซนที่พัก
│   ├── person_info.php             # 👥 จัดการข้อมูลบุคลากร
│   ├── position_info.php           # 🏷️ จัดการตำแหน่ง
│   ├── meter_info.php              # ⚡ จัดการข้อมูลมิเตอร์
│   ├── electric_recording.php      # ⚡ จดบันทึกค่าไฟฟ้า
│   ├── water_recording.php         # 💧 จดบันทึกค่าน้ำประปา
│   ├── rate_setting.php            # 💲 กำหนดอัตราค่าบริการ
│   ├── residency_history.php       # 📜 ประวัติการเข้าพัก
│   └── billing_report.php          # 📄 รายงานค่าใช้จ่าย
│
├── 📁 backend/ (API Handlers)
│   ├── config.php                  # ⚙️ ตั้งค่าฐานข้อมูล
│   ├── security_helper.php         # 🔒 ฟังก์ชันความปลอดภัย CSRF Token
│   ├── auth_guard.php              # 🚨 ตรวจสอบสิทธิ์การเข้าใช้งาน
│   ├── auth_handler.php            # 📝 จัดการการเข้า-ออกระบบ
│   ├── admin_handler.php           # 👤 API สำหรับจัดการแอดมิน
│   ├── house_handler.php           # 🏠 API สำหรับบ้านพัก
│   ├── location_handler.php        # 📍 API สำหรับโซนที่พัก
│   ├── person_handler.php          # 👥 API สำหรับบุคลากร
│   ├── position_handler.php        # 🏷️ API สำหรับตำแหน่ง
│   ├── meter_handler.php           # ⚡ API สำหรับมิเตอร์
│   ├── electric_reading_handler.php # ⚡ API สำหรับบิลไฟฟ้า
│   ├── water_recording_handler.php # 💧 API สำหรับบิลน้ำ
│   ├── residency_handler.php       # 📜 API สำหรับประวัติพัก
│   ├── rate_setting_handler.php    # 💲 API สำหรับอัตราค่า
│   ├── billing_report_handler.php  # 📄 API สำหรับรายงานบิล
│   ├── dashboard_handler.php       # 📊 API สำหรับแดชบอร์ด
│   ├── my_bill_handler.php         # 💳 API แสดงบิลลูกบ้าน
│   └── logout.php                  # 🚪 ออกจากระบบ
│
├── 📁 Script/ (JavaScript Files)
│   ├── admin_manager.js            # 👤 ลอจิก UI จัดการแอดมิน
│   ├── dashboard.js                # 📊 โหลดแดชบอร์ด + Graph
│   ├── house_handler.js            # 🏠 ลอจิก CRUD บ้านพัก
│   ├── location_handler.js         # 📍 ลอจิก CRUD โซน
│   ├── person_handler.js           # 👥 ลอจิก CRUD บุคลากร
│   ├── position_handler.js         # 🏷️ ลอจิก CRUD ตำแหน่ง
│   ├── meter_handler.js            # ⚡ ลอจิก CRUD มิเตอร์
│   ├── electric_recording_handler.js # ⚡ จดบันทึกไฟ
│   ├── water_recording.js          # 💧 จดบันทึกน้ำ
│   ├── residency_handler.js        # 📜 บันทึกการย้ายเข้า/ออก
│   ├── rate_setting_handler.js     # 💲 ตั้งค่าอัตราค่า
│   ├── billing_report.js           # 📄 โหลดรายงานบิล
│   └── my_bill.js                  # 💳 แสดงบิลลูกบ้าน
│
├── 📁 Layout/ (HTML Templates)
│   ├── layout_header.php           # 📋 Header + Navigation
│   ├── layout_sidebar.php          # 📌 Sidebar Menu
│   └── layout_footer.php           # 📌 Footer
│
├── 📁 Database/
│   └── config.php                  # ⚙️ ตั้งค่าการเชื่อมต่อ DB
│
└── 📄 README.md (ไฟล์นี้)
```

---

## 📄 ฟังก์ชันของแต่ละหน้า

### 🔌 Frontend Pages (หน้า Web)

#### 1. **index.php** 🔍
**วัตถุประสงค์:** หน้าข้อมูลบิลสำหรับลูกบ้านทั่วไป (ไม่ต้องเข้าสู่ระบบ)

**ฟังก์ชันหลัก:**
- ค้นหาตามเลขบ้านและเลือกเดือน
- แสดงข้อมูลใช้ไฟฟ้า-น้ำประปา
- คำนวณค่าใช้จ่ายอัตโนมัติ
- พิมพ์ใบแจ้งหนี้
- ดาวน์โหลดเป็น PDF (html2pdf.js)

**เทคโนโลยี:**
- Bootstrap 5.3 (UI)
- jQuery (AJAX)
- html2pdf (ส่งออก PDF)

**Event Flow:**
```
ผู้ใช้กรอกค่าค้นหา → loadBill() → my_bill_handler.php → ดึงข้อมูล DB → แสดงผล
```

---

#### 2. **login.php** 🔐
**วัตถุประสงค์:** หน้าเข้าสู่ระบบสำหรับแอดมิน/เจ้าหน้าที่

**ฟังก์ชันหลัก:**
- ยืนยันชื่อผู้ใช้ + รหัสผ่าน
- บันทึก Session/Cookie
- ตรวจสอบ CSRF Token
- Redirect ไปหน้า Dashboard

**ความปลอดภัย:**
```php
- CSRF Token: ใช้ security_helper.php สร้างโทเคน
- Session Cookie: HttpOnly + Secure flags
- Password: Hash ด้วย password_hash()
```

**API ที่ใช้:**
- POST `backend/auth_handler.php` (action=login)

**ตัวอย่าง Request:**
```json
{
  "action": "login",
  "username": "admin",
  "password": "secret123",
  "csrf_token": "a1b2c3d4e5..."
}
```

---

#### 3. **dashboard.php** 📊
**วัตถุประสงค์:** หน้าแดชบอร์ดสำหรับแอดมิน (Admin Only)

**ตรวจสอบ:** `backend/auth_guard.php` (ต้องมี session role='admin')

**ฟังก์ชันแสดงผล:**
- 📊 สถิติ: บ้านทั้งหมด, มีผู้พัก, บ้านว่าง, ประชากร
- 📈 กราฟ: สถิติการใช้ไฟฟ้า/น้ำ 6 เดือนล่าสุด (Chart.js)
- 📋 รายการ: การย้ายเข้าล่าสุด

**API ที่ใช้:**
- GET `backend/dashboard_handler.php` (action=get_stats)
- GET `backend/dashboard_handler.php` (action=get_chart_data)
- GET `backend/dashboard_handler.php` (action=get_recent_moves)

---

#### 4. **admin_manager.php** 👤
**วัตถุประสงค์:** จัดการแอดมิน (เพิ่ม/แก้ไข/ลบ)

**คุณสมบัติ:**
- 🔍 ค้นหา Admin ตามชื่อผู้ใช้
- ➕ เพิ่ม Admin ใหม่
- ✏️ แก้ไขข้อมูล
- 🗑️ ลบ Admin
- 📅 แสดงวันที่สร้าง

**Modal Form:**
- Username (บังคับ)
- Password (บังคับ สำหรับสร้าง, optional สำหรับแก้ไข)
- Role (เลือก: admin, staff)

**API ที่ใช้:**
- GET `backend/admin_handler.php` (action=list)
- POST `backend/admin_handler.php` (action=create)
- POST `backend/admin_handler.php` (action=update)
- POST `backend/admin_handler.php` (action=delete)

---

#### 5. **house_info.php** 🏠
**วัตถุประสงค์:** จัดการข้อมูลบ้านพัก

**คุณสมบัติ:**
- 🔍 ค้นหาตามชื่อบ้าน/โซน/ผู้อาศัย
- ➕ เพิ่มบ้านพักใหม่
- ✏️ แก้ไขข้อมูล
- 🗑️ ลบบ้าน
- 📍 เลือกโซนที่พัก
- 📊 Pagination
- 📸 อัพโหลดและแสดงรูปภาพบ้าน

**Modal Form:**
- รูปภาพบ้าน (ตัวเลือก) - JPG/PNG
- ชื่อบ้าน/เลขที่ (บังคับ)
- โซนที่พัก (บังคับ)
- ติดตั้งมิเตอร์ (ตัวเลือก):
  - เลือก Meter อย่างน้อย 1 ตัว

**API ที่ใช้:**
- POST `backend/house_handler.php` (action=read)
- POST `backend/house_handler.php` (action=create)
- POST `backend/house_handler.php` (action=update)
- POST `backend/house_handler.php` (action=delete)

---

#### 6. **location_info.php** 📍
**วัตถุประสงค์:** จัดการโซนที่พัก (เช่น Zone A, Zone B)

**คุณสมบัติ:**
- 🔍 ค้นหาโซน
- ➕ เพิ่มโซนใหม่
- ✏️ แก้ไข
- 🗑️ ลบ
- 📊 แสดงจำนวนบ้านต่อโซน

**API ที่ใช้:**
- GET `backend/location_handler.php` (action=list)
- POST `backend/location_handler.php` (action=create/update/delete)

---

#### 7. **person_info.php** 👥
**วัตถุประสงค์:** จัดการข้อมูลบุคลากร

**ฟิลด์ข้อมูล:**
- ชื่อ-นามสกุล (บังคับ)
- ตำแหน่ง (บังคับ)
- เลขบ้าน (ตัวเลือก)
- เบอร์โทรศัพท์
- อีเมล

**API ที่ใช้:**
- GET `backend/person_handler.php` (action=list)
- POST `backend/person_handler.php` (action=create/update/delete)

---

#### 8. **position_info.php** 🏷️
**วัตถุประสงค์:** จัดการตำแหน่ง (เช่น ครู, เจ้าหน้าที่)

**ฟังก์ชัน:**
- ➕ เพิ่มตำแหน่งใหม่
- ✏️ แก้ไข
- 🗑️ ลบ
- แสดงจำนวนบุคลากรต่อตำแหน่ง

**API ที่ใช้:**
- GET `backend/position_handler.php` (action=list)
- POST `backend/position_handler.php` (action=create/update/delete)

---

#### 9. **meter_info.php** ⚡
**วัตถุประสงค์:** จัดการข้อมูลมิเตอร์

**ฟิลด์ข้อมูล:**
- Serial No. (บังคับ)
- ประเภท: "ไฟฟ้า" หรือ "น้ำ" (บังคับ)
- ติดตั้งที่บ้าน (ตัวเลือก)

**API ที่ใช้:**
- GET `backend/meter_handler.php` (action=list)
- POST `backend/meter_handler.php` (action=create/update/delete)

---

#### 10. **electric_recording.php** ⚡
**วัตถุประสงค์:** จดบันทึกการใช้ไฟฟ้า

**กระบวนการ:**
1. เลือกเดือน-ปี
2. กดค้นหา → โหลดตารางบ้านทั้งหมด
3. ดูค่า Previous Reading (อ่านจากการจดก่อนหน้า)
4. กรอก Current Reading (ค่า "ครั้งนี้ จด")
5. ระบบคำนวณ Usage นอกป้อนข้อมูล = Previous
6. บันทึก

**ตัวอักษรเด่น:**
- ตรวจสอบว่า Current > Previous เสมอ
- ไม่สามารถแก้ไขบิลในอดีต (Read-Only)
- คำนวณ Usage = Current - Previous

**API ที่ใช้:**
- GET `backend/electric_reading_handler.php` (action=list)
- POST `backend/electric_reading_handler.php` (action=save/update)

---

#### 11. **water_recording.php** 💧
**วัตถุประสงค์:** จดบันทึกการใช้น้ำประปา

**คล้ายกับ electric_recording.php** แต่สำหรับ Water meter

**API ที่ใช้:**
- GET `backend/water_recording_handler.php` (action=list)
- POST `backend/water_recording_handler.php` (action=save/update)

---

#### 12. **rate_setting.php** 💲
**วัตถุประสงค์:** กำหนดอัตราค่าไฟฟ้า/น้ำประปา

**คุณสมบัติ:**
- เลือกโซนที่พัก
- กำหนด เดือน/ปี
- กรอกอัตรา:
  - ค่าไฟ (บาท/หน่วย)
  - ค่าน้ำ (บาท/หน่วย)
- เก็บประวัติอัตรา

**ลักษณะพิเศษ:**
- ถ้าเดือนปีเดียวกันมี 2 อัตรา → อัปเดตแทน
- ประวัติอัตรา → บันทึกเพื่อตรวจสอบ

**API ที่ใช้:**
- GET `backend/rate_setting_handler.php` (action=get_rates)
- POST `backend/rate_setting_handler.php` (action=save)

---

#### 13. **residency_history.php** 📜
**วัตถุประสงค์:** บันทึกประวัติการเข้า-ออกพัก

**ฟังก์ชัน:**
- 📍 เพิ่มการย้ายเข้า:
  - เลือกผู้พัก
  - เลือกบ้าน
  - วันย้ายเข้า
  - บันทึกค่าของ Meter เมื่อเข้า
- 📍 ย้ายออก:
  - เลือกรายการพัก
  - วันย้ายออก
  - บันทึกค่า Meter เมื่อออก
  - คำนวณ Total Usage = Out - In

**API ที่ใช้:**
- GET `backend/residency_handler.php` (action=list)
- POST `backend/residency_handler.php` (action=move_in/move_out)

---

#### 14. **billing_report.php** 📄
**วัตถุประสงค์:** ออกรายงานค่าใช้จ่ายรวม

**คุณสมบัติ:**
- เลือกเดือน-ปี
- แสดงตารางสรุป:
  - บ้าน | ผู้พัก | Usage-ไฟ | Usage-น้ำ | ค่าไฟ | ค่าน้ำ | รวม
- 📊 รวมยอดตามโซน
- 🖨️ พิมพ์ได้
- 📥 ส่งออก PDF/Excel 

**ข้อกำหนด:**
- ต้องมีอัตราค่า (rate_setting)
- ต้องมีบิลไฟ-น้ำ (recording)

**API ที่ใช้:**
- GET `backend/billing_report_handler.php` (action=get_report)

---

### 🔧 Backend Files (API Handlers)

#### **security_helper.php** 🔒
ฟังก์ชันความปลอดภัย

```php
verifyCsrfToken($token)  // ตรวจสอบ CSRF Token
e($string)               // Escape HTML (ป้องกัน XSS)
```

---

#### **auth_guard.php** 🚨
ตรวจสอบสิทธิ์ก่อนเข้าหน้า

```php
// ตรวจสอบ:
- Session role === 'admin' ?
- ถ้าไม่ใช่ → Redirect ไปหน้า login.php
```

---

#### **auth_handler.php** 📝
จัดการการเข้า-ออกระบบ

**Action:**
- `login`: ตรวจสอบ username/password
- `logout`: ทำลาย Session (เรียกจาก logout.php)

**ตัวอักษรเด่น:**
- ตรวจสอบ password ด้วย `password_verify()`
- บันทึก session: role, user_id, username
- ตรวจสอบ CSRF Token ทุกครั้ง

**Response:**
```json
{
  "status": "success|error",
  "message": "...",
  "user_id": 1,
  "username": "admin"
}
```

---

#### **admin_handler.php** 👤
API สำหรับจัดการแอดมิน

**Actions:**
- `list`: ดึงรายการแอดมิน (Pagination)
- `create`: สร้างแอดมินใหม่
- `update`: แก้ไขข้อมูล
- `delete`: ลบแอดมิน

**Validation:**
- username ต้องไม่ซ้ำ
- password minimum 6 ตัวอักษร
- role ต้องเป็น admin/staff

---

#### **house_handler.php** 🏠
API สำหรับบ้านพัก

**Actions:**
- `list`: ดึงบ้าน (Pagination)
- `create`: สร้างบ้านใหม่
- `update`: แก้ไข
- `delete`: ลบ
- `get_by_location`: ดึงบ้านตามโซน

**ความสัมพันธ์:**
- house → location
- house ← meters (1:Many)
- house ← residencies (1:Many)

---

#### **location_handler.php** 📍
API สำหรับโซนที่พัก

**Actions:**
- `list`: รายการโซน
- `create/update/delete`: CRUD
- `count_houses`: นับบ้านต่อโซน

---

#### **person_handler.php** 👥
API สำหรับบุคลากร

**Fields:**
- name, position_id, house_id, phone, email
- created_at, updated_at

---

#### **position_handler.php** 🏷️
API สำหรับตำแหน่ง

**ข้อควรระวัง:**
- ถ้าลบตำแหน่ง → ตรวจสอบบุคลากรที่ใช้อยู่

---

#### **meter_handler.php** ⚡
API สำหรับมิเตอร์

**Fields:**
- serial_no (Unique)
- meter_type: "electric" | "water"
- house_id (Nullable - มิเตอร์ทั่วไป)

---

#### **electric_reading_handler.php** ⚡
API สำหรับบิลไฟฟ้า

**Process:**
- ดึง Meters ทั้งหมด
- สำหรับแต่ละ Meter:
  - Reading ก่อนหน้า (เดือนปีที่ระบุ)
  - ฟอร์มกรอก Current Reading
  - Usage = Current - Previous
  - Save

**Validation:**
- Current >= Previous
- ไม่สามารถแก้ไขบิลเก่า (Optional)

---

#### **water_recording_handler.php** 💧
คล้ายกับ electric_reading_handler

---

#### **rate_setting_handler.php** 💲
API สำหรับอัตราค่า

**Upsert Logic:**
```sql
INSERT INTO rates (...) VALUES (...)
ON DUPLICATE KEY UPDATE elec_rate = ..., water_rate = ...
```

---

#### **residency_handler.php** 📜
API สำหรับประวัติพัก

**Actions:**
- `move_in`: บันทึกการเข้าพัก
- `move_out`: บันทึกการออกพัก
- `list`: ประวัติทั้งหมด

**Fields:**
- person_id, house_id, move_in_date, move_out_date
- initial_electric_reading, initial_water_reading
- final_electric_reading, final_water_reading

---

#### **billing_report_handler.php** 📄
API สำหรับรายงานบิล

**Process:**
1. เลือก Month/Year
2. ดึง Rates สำหรับโซน
3. ดึง Readings ทั้งหมด
4. คำนวณ Cost = Reading × Rate
5. รวมยอด

----

#### **dashboard_handler.php** 📊
API สำหรับแดชบอร์ด

**Queries:**
- Count houses (occupied, vacant, total)
- Count persons
- Electric/Water usage (6 months)
- Recent residency changes

---

#### **my_bill_handler.php** 💳
API สำหรับแสดงบิลลูกบ้าน

**ข้อมูลที่ดึง:**
- ค้นหาบ้านจากเลขบ้าน
- งวดเดือน
- Current Readings
- Rates
- Calculate Total

---

### 🎨 JavaScript Files

#### **admin_manager.js**
```javascript
openAdminModal()      // เปิด Modal เพิ่มแอดมิน
saveAdmin()          // บันทึกแอดมิน
loadAdmins()         // โหลดรายการ
deleteAdmin(id)      // ลบแอดมิน
searchAdmin()        // ค้นหา
```

---

#### **dashboard.js**
```javascript
loadStats()          // โหลดสถิติ
loadChartData()      // โหลดกราฟ
loadRecentMoves()    // โหลดรายการย้ายเข้า
initChart()          // สร้าง Chart.js
```

---

#### **house_handler.js, location_handler.js, person_handler.js, etc.**
แบบเดียวกัน:
```javascript
openModal()          // เปิด Modal
save()               // บันทึก
load()               // โหลดรายการ
delete()             // ลบ
search()             // ค้นหา
paginate()           // เปลี่ยนหน้า
```

---

## 💾 Database Schema

```sql
-- Users (Admin/Staff)
CREATE TABLE users (
  user_id INT PRIMARY KEY AUTO_INCREMENT,
  username VARCHAR(50) UNIQUE NOT NULL,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin', 'staff') DEFAULT 'staff',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Locations (โซน)
CREATE TABLE locations (
  location_id INT PRIMARY KEY AUTO_INCREMENT,
  location_name VARCHAR(100) NOT NULL UNIQUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Houses (บ้าน)
CREATE TABLE houses (
  house_id INT PRIMARY KEY AUTO_INCREMENT,
  house_number VARCHAR(50) NOT NULL,
  location_id INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (location_id) REFERENCES locations(location_id),
  UNIQUE(house_number, location_id)
);

-- Positions (ตำแหน่ง)
CREATE TABLE positions (
  position_id INT PRIMARY KEY AUTO_INCREMENT,
  position_name VARCHAR(100) NOT NULL UNIQUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Persons (บุคลากร)
CREATE TABLE persons (
  person_id INT PRIMARY KEY AUTO_INCREMENT,
  first_name VARCHAR(50) NOT NULL,
  last_name VARCHAR(50) NOT NULL,
  position_id INT,
  house_id INT,
  phone VARCHAR(20),
  email VARCHAR(100),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (position_id) REFERENCES positions(position_id),
  FOREIGN KEY (house_id) REFERENCES houses(house_id)
);

-- Meters (มิเตอร์)
CREATE TABLE meters (
  meter_id INT PRIMARY KEY AUTO_INCREMENT,
  meter_serial VARCHAR(50) UNIQUE NOT NULL,
  meter_type ENUM('electric', 'water') NOT NULL,
  house_id INT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (house_id) REFERENCES houses(house_id)
);

-- Residency History (ประวัติพัก)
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
  FOREIGN KEY (person_id) REFERENCES persons(person_id),
  FOREIGN KEY (house_id) REFERENCES houses(house_id)
);

-- Electric Readings (บิลไฟ)
CREATE TABLE electric_readings (
  reading_id INT PRIMARY KEY AUTO_INCREMENT,
  meter_id INT NOT NULL,
  month INT NOT NULL,
  year INT NOT NULL,
  previous_reading DECIMAL(10,2),
  current_reading DECIMAL(10,2) NOT NULL,
  usage DECIMAL(10,2),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (meter_id) REFERENCES meters(meter_id),
  UNIQUE(meter_id, month, year)
);

-- Water Readings (บิลน้ำ)
CREATE TABLE water_readings (
  reading_id INT PRIMARY KEY AUTO_INCREMENT,
  meter_id INT NOT NULL,
  month INT NOT NULL,
  year INT NOT NULL,
  previous_reading DECIMAL(10,2),
  current_reading DECIMAL(10,2) NOT NULL,
  usage DECIMAL(10,2),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (meter_id) REFERENCES meters(meter_id),
  UNIQUE(meter_id, month, year)
);

-- Rate Settings (อัตราค่า)
CREATE TABLE rate_settings (
  rate_id INT PRIMARY KEY AUTO_INCREMENT,
  location_id INT NOT NULL,
  month INT NOT NULL,
  year INT NOT NULL,
  elec_rate DECIMAL(8,2) NOT NULL,
  water_rate DECIMAL(8,2) NOT NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (location_id) REFERENCES locations(location_id),
  UNIQUE(location_id, month, year)
);
```

---

## 🚀 ตัวอย่างการใช้งาน

### 1. ผู้บริหารสร้างบ้านพักใหม่
```
admin_manager.php → house_info.php
[เลือก]+เพิ่มบ้าน → กรอกชื่อ+โซน → เลือกมิเตอร์ → บันทึก
```

### 2. จดบันทึกค่าไฟฟ้า
```
electric_recording.php
[เลือกเดือน/ปี]+ค้นหา → [ระบบโหลด Meter ทั้งหมด]
กรอกค่า Current → [ระบบคำนวณ Usage] → บันทึก
```

### 3. ลูกบ้านตรวจสอบบิล
```
index.php (Public)
[กรอกเลขบ้าน+เดือน]+ค้นหา → แสดงใบแจ้งหนี้ → พิมพ์/ดาวน์โหลด PDF
```

### 4. ผู้บริหารออกรายงานความบิล
```
billing_report.php
[เลือกเดือน]+ค้นหา → [ระบบคำนวณอัตโนมัติ] → พิมพ์/ส่งออก
```

---

## 🔐 การติดตั้ง (Installation)

### ขั้นตอน 1: สร้างฐานข้อมูล
```bash
1. เปิด phpMyAdmin
2. สร้าง Database ชื่อ "residential"
3. Import SQL ตามเรค Schema ด้านบน
```

### ขั้นตอน 2: แก้ไข Config
```php
// Database/config.php
$host = 'localhost'; 
$db = 'residential';         // ชื่อ Database
$username = 'root';          // Username MySQL
$password = '';              // Password MySQL (เว้นไว้ถ้าไม่มี)
```

### ขั้นตอน 3: ข้อกำหนดการเข้าใช้งาน
```
- ใช้ XAMPP/WAMP/LAMP
- PHP 7.4+ (PDO extension)
- MySQL 5.7+
- ให้เว็บเซิร์ฟเวอร์อ่าน-เขียนโฟลเดอร์
```

### ขั้นตอน 4: สร้างแอดมินแรก
```sql
INSERT INTO users (username, password, role) VALUES (
  'admin',
  '$2y$10$...',  -- hash ของ 'admin123'
  'admin'
);
```

---

## 📡 API Documentation

### REST API ทั่วไป

**Endpoint Pattern:**
```
POST backend/[handler].php
Content-Type: application/x-www-form-urlencoded
```

**ตัวอักษรทั่วไป All API:**
```
- action (required) - สิ่งที่ต้องทำ
- csrf_token (required) - ป้องกัน CSRF
- [field] - ฟิลด์ข้อมูลอื่น
```

---

### ตัวอย่าง API Calls

#### **Create House**
```
POST backend/house_handler.php
{
  "action": "create",
  "house_number": "101",
  "location_id": 1,
  "meter_ids": [1, 2]  // Array
}
```

#### **Create Electric Reading**
```
POST backend/electric_reading_handler.php
{
  "action": "save",
  "month": 2,
  "year": 2026,
  "readings": {
    "1": 1234.5,   // meter_id: current_reading
    "2": 2345.6,
    ...
  }
}
```

#### **Get Billing Report**
```
GET backend/billing_report_handler.php?action=get_report&month=2&year=2026
Response:
{
  "success": true,
  "data": [
    {
      "house_number": "101",
      "person_name": "John Doe",
      "elec_usage": 100,
      "water_usage": 50,
      "elec_cost": 1000,
      "water_cost": 500,
      "total": 1500
    },
    ...
  ]
}
```

---

## 🛡️ ความปลอดภัย (Security)

### 1. **Authentication**
- ตรวจสอบ username/password
- บันทึก Session (บังคับใช้ HttpOnly Cookie)
- Logout → ทำลาย Session

### 2. **Authorization**
- `auth_guard.php` ตรวจสอบสิทธิ์หน้าแต่ละหน้า
- Admin page → role='admin' เท่านั้น

### 3. **CSRF Protection**
- Token ใน Form ทุกที่
- `verifyCsrfToken()` ตรวจสอบก่อนประมวลผล

### 4. **Input Sanitization**
- ตรวจสอบประเภทข้อมูล (Type Hint)
- Escape HTML: `htmlspecialchars()` (ฟังก์ชัน `e()`)
- Prevent SQL Injection: ใช้ Prepared Statements (PDO)

### 5. **Password Hashing**
```php
$password_hash = password_hash('plain_password', PASSWORD_BCRYPT);
// ตรวจสอบ:
password_verify('plain_password', $password_hash);
```

---

## 📚 อ้างอิง Libraries

| Library | Purpose | Version |
|---------|---------|---------|
| Bootstrap | CSS Framework | 5.3.0 |
| jQuery | DOM Manipulation | 3.6.0 |
| Chart.js | Charts | Latest |
| SweetAlert2 | Dialog/Alert | 11 |
| Font Awesome | Icons | 6.4.0 |
| html2pdf.js | PDF Export | 0.10.1 |
| Kanit Font | Thai Font | Google Fonts |

---

## 🐛 Troubleshooting

### ❌ ไม่เข้าระบบได้
- ตรวจสอบ username/password ใน `users` table
- ตรวจสอบการทำงาน `auth_handler.php`

### ❌ ไม่โหลดข้อมูลไดกราฟ (Dashboard)
- ตรวจสอบ `dashboard_handler.php`
- ดู Browser Console สำหรับ AJAX Error

### ❌ บิลคำนวณผิด
- ตรวจสอบ Rates ใน `rate_settings` table
- ตรวจสอบ Readings ใน `electric_readings`/`water_readings`

### ❌ หลัง Meter ไม่ได้
- ตรวจสอบ JavaScript Console
- ตรวจสอบ `electric_reading_handler.php` Response

---

## 📝 Notes

- ทุก API ต้องตรวจสอบ CSRF Token
- ทุก Admin Page ต้องตรวจสอบสิทธิ์ (auth_guard.php)
- ทุก Form ต้องใช้ Prepared Statements
- Password เก็บด้วย password_hash()
- Timezone ตั้งไว้ Asia/Bangkok (เวลาไทย)

---

## 👤 ผู้พัฒนา

- System Version: 1.0
- Last Updated: February 2026
- Framework: PHP + MySQL

---

**Happy Coding! 🎉**
