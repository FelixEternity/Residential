# 🔌 API Documentation

**Last Updated:** February 24, 2026

## BaseURL
```
/backend/[handler].php
```

## Authentication
ทั้งหมด API ต้องมี:
- `csrf_token` - ป้องกัน CSRF Attack
- `action` - ชี้บอกว่าต้องการอะไร

---

## 📝 Auth APIs

### POST: auth_handler.php

#### Login
```
Action: login
Method: POST
Content-Type: application/x-www-form-urlencoded

Parameters:
  - username (required) - ชื่อผู้ใช้งาน
  - password (required) - รหัสผ่าน
  - csrf_token (required) - โทเคน CSRF

Response (Success):
{
  "status": "success",
  "user_id": 1,
  "username": "admin",
  "role": "admin"
}

Response (Error):
{
  "status": "error",
  "message": "Username or password incorrect"
}

cURL Example:
curl -X POST http://localhost/residential/backend/auth_handler.php \
  -d "action=login&username=admin&password=123456&csrf_token=xxx"
```

#### Logout
```
Action: logout
Method: POST

Response:
{
  "status": "success",
  "message": "Logged out successfully"
}
```

---

## 👤 Admin APIs

### GET/POST: admin_handler.php

#### List Admins
```
Action: list
Method: GET
Parameters:
  - page (optional) - หน้าที่ (default: 1)
  - search (optional) - ค้นหา username

Response:
{
  "success": true,
  "data": [
    {
      "user_id": 1,
      "username": "admin",
      "role": "admin",
      "created_at": "2026-01-01 10:00:00"
    }
  ],
  "total": 5,
  "page": 1,
  "per_page": 20
}
```

#### Create Admin
```
Action: create
Method: POST
Parameters:
  - username (required) - ต้องไม่ซ้ำ
  - password (required) - min 6 chars
  - role (required) - admin/staff
  - csrf_token (required)

Response:
{
  "status": "success",
  "message": "Admin created successfully",
  "user_id": 2
}
```

#### Update Admin
```
Action: update
Method: POST
Parameters:
  - user_id (required)
  - username (optional) - ต้องไม่ซ้ำ
  - password (optional) - ว่างเว้นถ้าไม่ต้องเปลี่ยน
  - role (optional) - admin/staff
  - csrf_token (required)

Response:
{
  "status": "success",
  "message": "Admin updated successfully"
}
```

#### Delete Admin
```
Action: delete
Method: POST
Parameters:
  - user_id (required)
  - csrf_token (required)

Response:
{
  "status": "success",
  "message": "Admin deleted successfully"
}
```

---

## 🏠 House APIs

### GET/POST: house_handler.php

#### List Houses
```
Action: read
Method: POST
Parameters:
  - page (optional) - default: 1
  - limit (optional) - default: 10
  - search (optional) - ค้นหาชื่อบ้านหรือโซน

Response:
{
  "success": true,
  "data": [
    {
      "house_id": 1,
      "house_name": "บ้านเลขที่ 101",
      "house_image": "house_1_1234567890.jpg",
      "location_id": 1,
      "location_name": "โซน A",
      "residents": "สมชาย ใจดี",
      "elec_meter": "EM001",
      "water_meter": "WM001",
      "elec_id": 1,
      "water_id": 2
    }
  ],
  "total": 50,
  "page": 1,
  "per_page": 10
}
```

#### Create House
```
Action: create
Method: POST
Content-Type: multipart/form-data
Parameters:
  - house_name (required) - ชื่อบ้านพัก/เลขที่บ้าน
  - location_id (required) - โซนที่พัก
  - house_image (optional) - รูปภาพบ้าน (ไฟล์ JPG/PNG)
  - elec_meter_id (optional) - มิเตอร์ไฟฟ้า
  - water_meter_id (optional) - มิเตอร์น้ำประปา
  - csrf_token (required)

Example Form Data:
house_name=บ้านเลขที่ 101&location_id=1&house_image=[file]&csrf_token=xxx

Response:
{
  "status": "success",
  "message": "House created successfully",
  "house_id": 1
}
```

#### Update House
```
Action: update
Method: POST
Content-Type: multipart/form-data
Parameters:
  - house_id (required)
  - house_name (optional) - ชื่อบ้านพัก/เลขที่บ้าน
  - location_id (optional) - โซนที่พัก
  - house_image (optional) - รูปภาพบ้าน (ไฟล์ JPG/PNG)
  - elec_meter_id (optional) - มิเตอร์ไฟฟ้า
  - water_meter_id (optional) - มิเตอร์น้ำประปา
  - csrf_token (required)

Response:
{
  "status": "success",
  "message": "House updated successfully"
}
```

#### Delete House
```
Action: delete
Method: POST
Parameters:
  - house_id (required)
  - csrf_token (required)

Response:
{
  "status": "success",
  "message": "House deleted successfully"
}
```

---

## 📍 Location APIs

### GET/POST: location_handler.php

#### List Locations
```
Action: list
Method: GET
Parameters:
  - page (optional)
  - search (optional)

Response:
{
  "success": true,
  "data": [
    {
      "location_id": 1,
      "location_name": "โซน A",
      "house_count": 10,
      "created_at": "2026-01-01"
    }
  ]
}
```

#### Create Location
```
Action: create
Method: POST
Parameters:
  - location_name (required) - ต้องไม่ซ้ำ
  - csrf_token

Response:
{
  "status": "success",
  "location_id": 1
}
```

#### Update Location
```
Action: update
Method: POST
Parameters:
  - location_id (required)
  - location_name (required)
  - csrf_token
```

#### Delete Location
```
Action: delete
Method: POST
Parameters:
  - location_id (required)
  - csrf_token
```

---

## 👥 Person APIs

### GET/POST: person_handler.php

#### List Persons
```
Action: list
Method: GET
Parameters:
  - page (optional)
  - search (optional) - ชื่อ/ตำแหน่ง/บ้าน

Response:
{
  "success": true,
  "data": [
    {
      "person_id": 1,
      "first_name": "สมชาย",
      "last_name": "ใจดี",
      "position_id": 1,
      "position_name": "ครูผู้สอน",
      "house_id": 1,
      "house_number": "101",
      "phone": "0812345678",
      "email": "somchai@mail.com",
      "created_at": "2026-01-01"
    }
  ]
}
```

#### Create Person
```
Action: create
Method: POST
Parameters:
  - first_name (required)
  - last_name (required)
  - position_id (optional)
  - house_id (optional)
  - phone (optional)
  - email (optional)
  - csrf_token (required)

Response:
{
  "status": "success",
  "person_id": 1
}
```

#### Update Person
```
Action: update
Method: POST
Parameters:
  - person_id (required)
  - [other fields to update]
  - csrf_token
```

#### Delete Person
```
Action: delete
Method: POST
Parameters:
  - person_id (required)
  - csrf_token
```

---

## 🏷️ Position APIs

### GET/POST: position_handler.php

#### List Positions
```
Action: list
Method: GET

Response:
{
  "success": true,
  "data": [
    {
      "position_id": 1,
      "position_name": "ครูผู้สอน",
      "person_count": 5,
      "created_at": "2026-01-01"
    }
  ]
}
```

#### Create Position
```
Action: create
Method: POST
Parameters:
  - position_name (required)
  - csrf_token
```

#### Update/Delete
```
Action: update/delete
Method: POST
Parameters:
  - position_id (required)
  - position_name (for update)
  - csrf_token
```

---

## ⚡ Meter APIs

### GET/POST: meter_handler.php

#### List Meters
```
Action: list
Method: GET
Parameters:
  - page (optional)
  - search (optional) - serial no.
  - type (optional) - electric/water

Response:
{
  "success": true,
  "data": [
    {
      "meter_id": 1,
      "meter_serial": "EL001",
      "meter_type": "electric",
      "house_id": 1,
      "house_number": "101",
      "created_at": "2026-01-01"
    }
  ]
}
```

#### Create Meter
```
Action: create
Method: POST
Parameters:
  - meter_serial (required) - unique
  - meter_type (required) - electric/water
  - house_id (optional)
  - csrf_token

Response:
{
  "status": "success",
  "meter_id": 1
}
```

#### Get Meters by House
```
Action: get_by_house
Method: GET
Parameters:
  - house_id (required)
  - type (optional) - electric/water

Response:
{
  "success": true,
  "data": [
    {
      "meter_id": 1,
      "meter_serial": "EL001",
      "meter_type": "electric"
    }
  ]
}
```

---

## ⚡ Electric Reading APIs

### GET/POST: electric_reading_handler.php

#### List Readings
```
Action: list
Method: GET
Parameters:
  - month (required)
  - year (required)
  - page (optional)

Response:
{
  "success": true,
  "data": [
    {
      "reading_id": 1,
      "meter_id": 1,
      "meter_serial": "EL001",
      "house_number": "101",
      "resident_name": "สมชาย",
      "previous_reading": 1000,
      "current_reading": 1150,
      "usage": 150,
      "created_at": "2026-02-01"
    }
  ]
}
```

#### Save/Update Readings
```
Action: save
Method: POST
Parameters:
  - month (required)
  - year (required)
  - readings (required) - JSON Object
    Format: {"meter_id": "current_reading", "meter_id2": "current_reading2"}
    Example: {"1": "1150", "2": "2345.5"}
  - csrf_token

Example:
meter_readings={"1":1150,"2":2345.5}&month=2&year=2026&csrf_token=xxx

Response:
{
  "status": "success",
  "message": "Readings saved successfully",
  "saved_count": 2
}
```

#### Get Unrecorded Houses
```
Action: get_unrecorded
Method: GET
Parameters:
  - month (required)
  - year (required)

Response:
{
  "success": true,
  "data": [
    {
      "house_id": 1,
      "house_number": "101",
      "resident_name": "สมชาย",
      "meters": [
        {
          "meter_id": 1,
          "meter_serial": "EL001",
          "previous_reading": 1000
        }
      ]
    }
  ]
}
```

---

## 💧 Water Reading APIs

### GET/POST: water_recording_handler.php

เหมือน Electric Reading แต่สำหรับน้ำ

---

## 📄 Billing Report APIs

### GET: billing_report_handler.php

#### Get Report
```
Action: get_report
Method: GET
Parameters:
  - month (required)
  - year (required)
  - location_id (optional) - filter by zone

Response:
{
  "success": true,
  "data": {
    "period": "กุมภาพันธ์ 2026",
    "summary": [
      {
        "house_number": "101",
        "resident_name": "สมชาย ใจดี",
        "location_name": "โซน A",
        "elec_usage": 150,
        "water_usage": 50,
        "elec_rate": 5.00,
        "water_rate": 20.00,
        "elec_cost": 750,
        "water_cost": 1000,
        "total_cost": 1750
      }
    ],
    "totals": {
      "total_elec_cost": 3750,
      "total_water_cost": 5000,
      "grand_total": 8750
    }
  }
}
```

---

## 🏠 Residency APIs

### GET/POST: residency_handler.php

#### List Residencies
```
Action: list
Method: GET
Parameters:
  - page (optional)
  - search (optional) - person/house name
  - status (optional) - active/inactive

Response:
{
  "success": true,
  "data": [
    {
      "residency_id": 1,
      "person_id": 1,
      "person_name": "สมชาย ใจดี",
      "house_id": 1,
      "house_number": "101",
      "move_in_date": "2023-01-01",
      "move_out_date": null,
      "status": "active"
    }
  ]
}
```

#### Move In
```
Action: move_in
Method: POST
Parameters:
  - person_id (required)
  - house_id (required)
  - move_in_date (required) - YYYY-MM-DD
  - initial_elec_reading (optional)
  - initial_water_reading (optional)
  - csrf_token

Response:
{
  "status": "success",
  "residency_id": 1
}
```

#### Move Out
```
Action: move_out
Method: POST
Parameters:
  - residency_id (required)
  - move_out_date (required) - YYYY-MM-DD
  - final_elec_reading (optional)
  - final_water_reading (optional)
  - csrf_token

Response:
{
  "status": "success",
  "message": "Move out recorded successfully"
}
```

---

## 💲 Rate Setting APIs

### GET/POST: rate_setting_handler.php

#### Get Rates
```
Action: get_rates
Method: GET
Parameters:
  - location_id (optional)
  - month (optional)
  - year (optional)

Response:
{
  "success": true,
  "data": [
    {
      "rate_id": 1,
      "location_id": 1,
      "location_name": "โซน A",
      "month": 2,
      "year": 2026,
      "elec_rate": 5.00,
      "water_rate": 20.00,
      "updated_at": "2026-01-15 10:30:00"
    }
  ]
}
```

#### Save Rate
```
Action: save
Method: POST
Parameters:
  - location_id (required)
  - month (required)
  - year (required)
  - elec_rate (required)
  - water_rate (required)
  - csrf_token

Response:
{
  "status": "success",
  "message": "Rate saved successfully"
}
```

---

## 📊 Dashboard APIs

### GET: dashboard_handler.php

#### Get Statistics
```
Action: get_stats
Method: GET

Response:
{
  "success": true,
  "data": {
    "total_houses": 50,
    "occupied_houses": 45,
    "vacant_houses": 5,
    "total_persons": 60
  }
}
```

#### Get Chart Data
```
Action: get_chart_data
Method: GET
Parameters:
  - months (optional) - default: 6

Response:
{
  "success": true,
  "data": {
    "labels": ["December 2025", "January 2026", ...],
    "electric_data": [1000, 1050, 1100, ...],
    "water_data": [500, 510, 520, ...]
  }
}
```

#### Get Recent Moves
```
Action: get_recent_moves
Method: GET

Response:
{
  "success": true,
  "data": [
    {
      "person_name": "สมชาย ใจดี",
      "house_number": "101",
      "move_in_date": "2026-02-01",
      "location_name": "โซน A"
    }
  ]
}
```

---

## 💳 My Bill APIs

### GET: my_bill_handler.php

#### Get Bill
```
Action: get_bill
Method: GET
Parameters:
  - house_number (required)
  - month (required)
  - year (required)

Response:
{
  "success": true,
  "data": {
    "house_number": "101",
    "location_name": "โซน A",
    "resident_name": "สมชาย ใจดี",
    "period": "กุมภาพันธ์ 2026",
    "electric": {
      "current_reading": 1150,
      "previous_reading": 1000,
      "usage": 150,
      "rate": 5.00,
      "cost": 750
    },
    "water": {
      "current_reading": 350,
      "previous_reading": 300,
      "usage": 50,
      "rate": 20.00,
      "cost": 1000
    },
    "total_cost": 1750
  }
}
```

---

## ❌ Error Responses

All APIs return error response like:
```json
{
  "status": "error",
  "message": "Error description"
}
```

### Common Errors:
- `"Invalid CSRF token"` - Token ไม่ถูกต้อง
- `"Unauthorized"` - ไม่มีสิทธิ์
- `"Database error"` - ข้อผิดพลาดฐานข้อมูล
- `"Required field missing"` - ข้อมูลไม่ครบ

---

## 🔒 Security Notes

1. ทุก API ต้องมี CSRF Token
2. Admin API ต้องเช็ค Session role === 'admin'
3. ห้ามเผย Password ใน Response
4. ทำการ Input Validation ทุก Parameters
5. ใช้ Prepared Statements เสมอ
6. Escape Output HTML ด้วย htmlspecialchars()

---

## 📡 Request Examples

### JavaScript (jQuery)
```javascript
// POST Request
$.ajax({
  url: 'backend/admin_handler.php',
  method: 'POST',
  data: {
    action: 'create',
    username: 'newadmin',
    password: '123456',
    role: 'admin',
    csrf_token: $('[name="csrf_token"]').val()
  },
  dataType: 'json',
  success: function(res) {
    if (res.status === 'success') {
      alert('Success!');
    } else {
      alert(res.message);
    }
  }
});

// GET Request
$.get('backend/house_handler.php', {
  action: 'list',
  page: 1
}, function(res) {
  console.log(res.data);
});
```

### cURL
```bash
curl -X POST http://localhost/residential/backend/person_handler.php \
  -d "action=create" \
  -d "first_name=John" \
  -d "last_name=Doe" \
  -d "position_id=1" \
  -d "csrf_token=xxxx"
```

### Fetch API (Modern)
```javascript
fetch('backend/meter_handler.php?action=get_by_house&house_id=1')
  .then(r => r.json())
  .then(data => console.log(data));
```

---

**Last Updated: February 2026**
