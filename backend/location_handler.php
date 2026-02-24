<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../Database/config.php';
require_once __DIR__ . '/auth_guard.php';

$action = $_POST['action'] ?? '';

if ($action === 'create' || $action === 'update' || $action === 'delete') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verifyCsrfToken($token)) {
        echo json_encode(['status' => 'error', 'message' => 'Security Token Invalid']);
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
            $whereSQL .= " AND location_name LIKE :s ";
            $params[':s'] = "%$search%";
        }

        // Count
        $countSql = "SELECT COUNT(*) FROM house_location $whereSQL";
        $stmt = $conn->prepare($countSql);
        $stmt->execute($params);
        $totalRows = $stmt->fetchColumn();
        $totalPages = ceil($totalRows / $limit);

        // Fetch Data
        // เพิ่มลูกเล่น: นับจำนวนบ้านในโซนนั้นมาโชว์ด้วย
        $sql = "SELECT l.*, COUNT(h.house_id) as house_count 
                FROM house_location l 
                LEFT JOIN house_info h ON l.location_id = h.location_id 
                $whereSQL 
                GROUP BY l.location_id 
                ORDER BY l.location_id ASC 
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
        $stmt = $conn->prepare("INSERT INTO house_location (location_name) VALUES (:name)");
        $stmt->execute([':name' => $_POST['location_name']]);
        echo json_encode(['status' => 'success', 'message' => 'เพิ่มโซนใหม่เรียบร้อย']);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}

// 3. Update
if ($action == 'update') {
    try {
        $stmt = $conn->prepare("UPDATE house_location SET location_name = :name WHERE location_id = :id");
        $stmt->execute([
            ':name' => $_POST['location_name'],
            ':id' => $_POST['location_id']
        ]);
        echo json_encode(['status' => 'success', 'message' => 'แก้ไขชื่อโซนเรียบร้อย']);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}

// 4. Delete
if ($action == 'delete') {
    try {
        $stmt = $conn->prepare("DELETE FROM house_location WHERE location_id = :id");
        $stmt->execute([':id' => $_POST['location_id']]);
        echo json_encode(['status' => 'success', 'message' => 'ลบข้อมูลสำเร็จ']);
    } catch (PDOException $e) {
        // ดักจับ Error กรณีลบไม่ได้เพราะมีบ้านผูกอยู่ (Foreign Key Constraint)
        if ($e->getCode() == '23000') {
            echo json_encode(['status' => 'error', 'message' => 'ไม่สามารถลบได้ เนื่องจากมีบ้านพักอยู่ในโซนนี้ หรือมีการกำหนดราคาไว้แล้ว']);
        } else {
            echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }
    exit;
}
?>