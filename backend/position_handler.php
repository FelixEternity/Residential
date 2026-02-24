<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../Database/config.php';
require_once __DIR__ . '/auth_guard.php';

$action = $_POST['action'] ?? '';

if ($action === 'create' || $action === 'update' || $action === 'delete') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verifyCsrfToken($token)) {
        echo json_encode(['status' => 'error', 'message' => 'Security Token Invalid (CSRF)']);
        exit;
    }
}

// 1. Read Data
if ($action == 'read') {
    $page = isset($_POST['page']) ? (int)$_POST['page'] : 1;
    $limit = isset($_POST['limit']) ? (int)$_POST['limit'] : 10;
    $search = $_POST['search'] ?? '';
    $offset = ($page - 1) * $limit;

    try {
        $whereSQL = " WHERE 1=1 ";
        $params = [];

        if (!empty($search)) {
            $whereSQL .= " AND position_name LIKE :s ";
            $params[':s'] = "%$search%";
        }

        // Count Total
        $countSql = "SELECT COUNT(*) FROM position_info $whereSQL";
        $stmt = $conn->prepare($countSql);
        $stmt->execute($params);
        $totalRows = $stmt->fetchColumn();
        $totalPages = ceil($totalRows / $limit);

        // Fetch Data (พร้อมนับจำนวนคนในตำแหน่งนั้น - นับเฉพาะ Active)
        $sql = "SELECT pos.*, 
                (SELECT COUNT(*) FROM person_info p WHERE p.position_id = pos.position_id AND p.status = 1) as person_count
                FROM position_info pos
                $whereSQL
                ORDER BY pos.position_id ASC 
                LIMIT :limit OFFSET :offset";
        
        $stmt = $conn->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        echo json_encode([
            'status' => 'success',
            'data' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'pagination' => [
                'current_page' => $page,
                'total_pages' => $totalPages,
                'total_rows' => $totalRows
            ]
        ]);

    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}

// 2. Create
if ($action == 'create') {
    try {
        // [FIXED] เช็คชื่อตำแหน่งซ้ำ
        $chk = $conn->prepare("SELECT position_id FROM position_info WHERE position_name = :name");
        $chk->execute([':name' => $_POST['position_name']]);
        if ($chk->rowCount() > 0) {
            echo json_encode(['status' => 'error', 'message' => 'ชื่อตำแหน่งนี้มีอยู่แล้ว']);
            exit;
        }

        $stmt = $conn->prepare("INSERT INTO position_info (position_name) VALUES (:name)");
        $stmt->execute([':name' => $_POST['position_name']]);
        echo json_encode(['status' => 'success', 'message' => 'เพิ่มตำแหน่งเรียบร้อย']);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}

// 3. Update
if ($action == 'update') {
    try {
        $id = $_POST['position_id'];
        $name = $_POST['position_name'];

        // [FIXED] เช็คชื่อซ้ำ (ยกเว้นตัวเอง)
        $chk = $conn->prepare("SELECT position_id FROM position_info WHERE position_name = :name AND position_id != :id");
        $chk->execute([':name' => $name, ':id' => $id]);
        if ($chk->rowCount() > 0) {
            echo json_encode(['status' => 'error', 'message' => 'ชื่อตำแหน่งนี้มีอยู่แล้ว']);
            exit;
        }

        $stmt = $conn->prepare("UPDATE position_info SET position_name = :name WHERE position_id = :id");
        $stmt->execute([
            ':name' => $name,
            ':id' => $id
        ]);
        echo json_encode(['status' => 'success', 'message' => 'แก้ไขข้อมูลสำเร็จ']);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}

// 4. Delete
if ($action == 'delete') {
    try {
        $id = $_POST['position_id'];

        // เช็คก่อนลบ (ต้องนับ "ทุกคน" รวมถึงคนที่ Soft Delete ไปแล้วด้วย)
        // เพราะใน Database มี Foreign Key ผูกอยู่ ถ้าลบจะ Error
        $check = $conn->prepare("SELECT COUNT(*) FROM person_info WHERE position_id = :id");
        $check->execute([':id' => $id]);
        $count = $check->fetchColumn();

        if ($count > 0) {
            // แจ้งเตือนให้ชัดเจนว่ามีข้อมูลเก่าค้างอยู่
            echo json_encode(['status' => 'error', 'message' => "ไม่สามารถลบได้ เนื่องจากมีประวัติบุคลากร (ทั้งเก่าและปัจจุบัน) ผูกกับตำแหน่งนี้อยู่ ($count รายการ)"]);
            exit;
        }

        $stmt = $conn->prepare("DELETE FROM position_info WHERE position_id = :id");
        $stmt->execute([':id' => $id]);

        echo json_encode(['status' => 'success', 'message' => 'ลบข้อมูลเรียบร้อย']);
    } catch (PDOException $e) {
        // ดัก Error Code 23000 (Integrity Constraint Violation) เผื่อกรณีอื่น
        if ($e->getCode() == '23000') {
            echo json_encode(['status' => 'error', 'message' => 'ไม่สามารถลบได้ เนื่องจากข้อมูลถูกใช้งานอยู่']);
        } else {
            echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }
    exit;
}
?>