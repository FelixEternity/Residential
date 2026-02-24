<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../Database/config.php';
require_once __DIR__ . '/auth_guard.php'; // บังคับล็อกอิน

// [SECURITY] ตรวจสอบ Role: เฉพาะ 'admin' เท่านั้นที่มีสิทธิ์เข้าถึงหน้านี้
if ($_SESSION['role'] !== 'admin') {
    echo json_encode(['status' => 'error', 'message' => 'สิทธิ์ไม่เพียงพอ (Access Denied)']);
    exit;
}

$action = $_POST['action'] ?? '';

// [SECURITY] ตรวจสอบ CSRF Token (ยกเว้น action 'read' เพื่อความสะดวกในการโหลดตาราง)
if ($action !== 'read') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verifyCsrfToken($token)) {
        echo json_encode(['status' => 'error', 'message' => 'Security Token Invalid (CSRF)']);
        exit;
    }
}

// 1. Read (ดึงข้อมูลเจ้าหน้าที่)
if ($action == 'read') {
    try {
        $search = $_POST['search'] ?? '';
        $params = [];
        $whereSQL = " WHERE 1=1 ";
        
        if (!empty($search)) {
            $whereSQL .= " AND username LIKE :s ";
            $params[':s'] = "%$search%";
        }
        
        // ดึงข้อมูลมาแสดง (ไม่ดึง Password)
        $sql = "SELECT admin_id, username, role, created_at FROM admin_users $whereSQL ORDER BY admin_id ASC";
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        
        echo json_encode(['status' => 'success', 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}

// 2. Create (เพิ่มเจ้าหน้าที่ใหม่)
if ($action == 'create') {
    try {
        $username = trim($_POST['username']);
        $password = $_POST['password'];
        $role = $_POST['role'];

        // Validation
        if (strlen($username) < 4 || strlen($password) < 4) {
            echo json_encode(['status' => 'error', 'message' => 'Username และ Password ต้องมีความยาวอย่างน้อย 4 ตัวอักษร']); 
            exit;
        }
        
        // ตรวจสอบค่า Role ว่าถูกต้องหรือไม่
        if (!in_array($role, ['admin', 'staff'])) {
            echo json_encode(['status' => 'error', 'message' => 'ค่า Role ไม่ถูกต้อง (ต้องเป็น admin หรือ staff เท่านั้น)']); 
            exit;
        }
        
        // ตรวจสอบ Username ซ้ำ
        $chk = $conn->prepare("SELECT admin_id FROM admin_users WHERE username = :u");
        $chk->execute([':u' => $username]);
        if($chk->rowCount() > 0) {
            echo json_encode(['status' => 'error', 'message' => 'Username นี้มีผู้ใช้งานแล้ว']); 
            exit; 
        }

        // Hash Password ก่อนบันทึก
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("INSERT INTO admin_users (username, password, role) VALUES (:u, :p, :r)");
        $stmt->execute([':u' => $username, ':p' => $passwordHash, ':r' => $role]);
        
        echo json_encode(['status' => 'success', 'message' => 'เพิ่มเจ้าหน้าที่เรียบร้อย']);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}

// 3. Update (แก้ไขข้อมูลเจ้าหน้าที่)
if ($action == 'update') {
    try {
        $id = $_POST['admin_id'];
        $username = trim($_POST['username']);
        $role = $_POST['role'];
        
        // ตรวจสอบค่า Role
        if (!in_array($role, ['admin', 'staff'])) {
            echo json_encode(['status' => 'error', 'message' => 'ค่า Role ไม่ถูกต้อง']); 
            exit;
        }

        // ตรวจสอบ Username ซ้ำ
        $chk = $conn->prepare("SELECT admin_id FROM admin_users WHERE username = :u AND admin_id != :id");
        $chk->execute([':u' => $username, ':id' => $id]);
        if($chk->rowCount() > 0) {
            echo json_encode(['status' => 'error', 'message' => 'Username นี้มีผู้ใช้งานแล้ว']); 
            exit; 
        }

        // ตรวจสอบว่ามีการเปลี่ยนรหัสผ่านหรือไม่
        if (!empty($_POST['password'])) {
             if (strlen($_POST['password']) < 4) {
                echo json_encode(['status' => 'error', 'message' => 'Password ต้องยาวอย่างน้อย 4 ตัวอักษร']); 
                exit;
            }
            $passwordHash = password_hash($_POST['password'], PASSWORD_DEFAULT);
            
            $stmt = $conn->prepare("UPDATE admin_users SET username=:u, password=:p, role=:r WHERE admin_id=:id");
            $stmt->execute([':u' => $username, ':p' => $passwordHash, ':r' => $role, ':id' => $id]);
        } else {
            // ไม่เปลี่ยนรหัสผ่าน
            $stmt = $conn->prepare("UPDATE admin_users SET username=:u, role=:r WHERE admin_id=:id");
            $stmt->execute([':u' => $username, ':r' => $role, ':id' => $id]);
        }
        
        echo json_encode(['status' => 'success', 'message' => 'แก้ไขข้อมูลสำเร็จ']);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}

// 4. Delete (ลบเจ้าหน้าที่)
if ($action == 'delete') {
    try {
        $targetId = $_POST['admin_id'];

        // ป้องกันการลบตัวเอง (Safety Check)
        if ($targetId == $_SESSION['admin_id']) { 
            echo json_encode(['status' => 'error', 'message' => 'ไม่สามารถลบบัญชีที่กำลังใช้งานอยู่ได้']);
            exit; 
        }
        
        // ป้องกันการลบ Admin คนสุดท้าย
        $count = $conn->query("SELECT COUNT(*) FROM admin_users")->fetchColumn();
        if ($count <= 1) {
            echo json_encode(['status' => 'error', 'message' => 'ไม่สามารถลบได้ ต้องมีผู้ดูแลระบบอย่างน้อย 1 คนในระบบ']);
            exit;
        }

        $stmt = $conn->prepare("DELETE FROM admin_users WHERE admin_id = :id");
        $stmt->execute([':id' => $targetId]);
        
        echo json_encode(['status' => 'success', 'message' => 'ลบข้อมูลเรียบร้อย']);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}
?>