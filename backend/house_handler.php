<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../Database/config.php';
require_once __DIR__ . '/auth_guard.php'; 

$action = $_POST['action'] ?? '';

if ($action !== 'read' && $action !== 'get_form_data') {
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
            $whereSQL .= " AND (h.house_name LIKE :s1 OR l.location_name LIKE :s2) ";
            $params[':s1'] = "%$search%";
            $params[':s2'] = "%$search%";
        }

        $joinSQL = " LEFT JOIN house_location l ON h.location_id = l.location_id 
                     LEFT JOIN residency_history r ON h.house_id = r.house_id AND r.move_out_date IS NULL
                     LEFT JOIN person_info p ON r.person_id = p.person_id ";

        $countSql = "SELECT COUNT(DISTINCT h.house_id) FROM house_info h $joinSQL $whereSQL";
        $stmt = $conn->prepare($countSql);
        $stmt->execute($params);
        $totalRows = $stmt->fetchColumn();
        $totalPages = ceil($totalRows / $limit);

        // [FIXED] เพิ่ม h.house_image ใน SELECT
        $sql = "SELECT h.house_id, h.house_name, h.house_image, l.location_name, l.location_id,
                       GROUP_CONCAT(DISTINCT CONCAT(p.person_fname, ' ', p.person_lname) SEPARATOR ', ') as residents,
                       (SELECT meter_serial FROM meter_info WHERE house_id = h.house_id AND meter_type = 'electric' LIMIT 1) as elec_meter,
                       (SELECT meter_serial FROM meter_info WHERE house_id = h.house_id AND meter_type = 'water' LIMIT 1) as water_meter,
                       (SELECT meter_id FROM meter_info WHERE house_id = h.house_id AND meter_type = 'electric' LIMIT 1) as elec_id,
                       (SELECT meter_id FROM meter_info WHERE house_id = h.house_id AND meter_type = 'water' LIMIT 1) as water_id
                FROM house_info h
                $joinSQL
                $whereSQL
                GROUP BY h.house_id
                ORDER BY h.house_id ASC 
                LIMIT :limit OFFSET :offset";
        
        $stmt = $conn->prepare($sql);
        foreach ($params as $key => $val) { $stmt->bindValue($key, $val); }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        
        echo json_encode(['status' => 'success', 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC), 'pagination' => ['current_page' => $page, 'total_pages' => $totalPages, 'total_rows' => $totalRows]]);
    } catch (PDOException $e) { echo json_encode(['status' => 'error', 'message' => $e->getMessage()]); }
    exit;
}

// 2. Get Form Data
if ($action == 'get_form_data') {
    try {
        $locs = $conn->query("SELECT * FROM house_location ORDER BY location_id ASC")->fetchAll(PDO::FETCH_ASSOC);
        $meters = $conn->query("SELECT meter_id, meter_serial, meter_type, house_id FROM meter_info ORDER BY meter_serial ASC")->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['locations' => $locs, 'meters' => $meters]);
    } catch (PDOException $e) { echo json_encode(['status' => 'error', 'message' => $e->getMessage()]); }
    exit;
}

// 3. Create House
if ($action == 'create') {
    try {
        // อัปโหลดไฟล์รูปภาพ (ถ้ามี)
        $imageName = null;
        if (isset($_FILES['house_image']) && $_FILES['house_image']['error'] === UPLOAD_ERR_OK) {
            $ext = pathinfo($_FILES['house_image']['name'], PATHINFO_EXTENSION);
            $imageName = 'house_' . time() . '_' . uniqid() . '.' . $ext;
            $uploadDir = __DIR__ . '/../uploads/houses/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
            move_uploaded_file($_FILES['house_image']['tmp_name'], $uploadDir . $imageName);
        }

        $conn->beginTransaction();
        $stmt = $conn->prepare("INSERT INTO house_info (house_name, location_id, house_image) VALUES (:name, :loc, :img)");
        $stmt->execute([':name' => $_POST['house_name'], ':loc' => $_POST['location_id'], ':img' => $imageName]);
        $houseId = $conn->lastInsertId();
        
        updateMeters($conn, $houseId, $_POST['elec_meter_id'] ?? null, $_POST['water_meter_id'] ?? null);
        $conn->commit();
        echo json_encode(['status' => 'success', 'message' => 'เพิ่มข้อมูลบ้านพักสำเร็จ']);
    } catch (PDOException $e) { $conn->rollBack(); echo json_encode(['status' => 'error', 'message' => $e->getMessage()]); }
    exit;
}

// 4. Update House
if ($action == 'update') {
    try {
        $houseId = $_POST['house_id'];
        
        // ตรวจสอบการอัปโหลดไฟล์ใหม่
        $imageQueryPart = "";
        $imageName = null;
        if (isset($_FILES['house_image']) && $_FILES['house_image']['error'] === UPLOAD_ERR_OK) {
            $ext = pathinfo($_FILES['house_image']['name'], PATHINFO_EXTENSION);
            $imageName = 'house_' . time() . '_' . uniqid() . '.' . $ext;
            $uploadDir = __DIR__ . '/../uploads/houses/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
            move_uploaded_file($_FILES['house_image']['tmp_name'], $uploadDir . $imageName);
            
            $imageQueryPart = ", house_image = :img";
        }

        $conn->beginTransaction();
        
        $sql = "UPDATE house_info SET house_name = :name, location_id = :loc" . $imageQueryPart . " WHERE house_id = :id";
        $stmt = $conn->prepare($sql);
        
        $params = [':name' => $_POST['house_name'], ':loc' => $_POST['location_id'], ':id' => $houseId];
        if ($imageName !== null) {
            $params[':img'] = $imageName;
        }
        $stmt->execute($params);

        $stmt = $conn->prepare("UPDATE meter_info SET house_id = NULL WHERE house_id = :hid");
        $stmt->execute([':hid' => $houseId]);

        updateMeters($conn, $houseId, $_POST['elec_meter_id'] ?? null, $_POST['water_meter_id'] ?? null);
        $conn->commit();
        echo json_encode(['status' => 'success', 'message' => 'อัปเดตข้อมูลสำเร็จ']);
    } catch (PDOException $e) { $conn->rollBack(); echo json_encode(['status' => 'error', 'message' => $e->getMessage()]); }
    exit;
}

// 5. Delete House
if ($action == 'delete') {
    if ($_SESSION['role'] !== 'admin') {
        echo json_encode(['status' => 'error', 'message' => 'สิทธิ์ไม่เพียงพอ (Access Denied)']);
        exit;
    }

    try {
        $conn->beginTransaction();
        $id = $_POST['house_id'];

        $chk = $conn->prepare("SELECT COUNT(*) FROM residency_history WHERE house_id = :id");
        $chk->execute([':id' => $id]);
        if ($chk->fetchColumn() > 0) {
            echo json_encode(['status' => 'error', 'message' => 'ไม่สามารถลบได้ เนื่องจากมีประวัติการพักอาศัย']);
            $conn->rollBack(); exit;
        }
        
        // ลบรูปภาพทิ้งด้วย (Optional)
        $stmtImg = $conn->prepare("SELECT house_image FROM house_info WHERE house_id = :id");
        $stmtImg->execute([':id' => $id]);
        $oldImage = $stmtImg->fetchColumn();
        if ($oldImage && file_exists(__DIR__ . '/../uploads/houses/' . $oldImage)) {
            unlink(__DIR__ . '/../uploads/houses/' . $oldImage);
        }

        $stmt = $conn->prepare("UPDATE meter_info SET house_id = NULL WHERE house_id = :id");
        $stmt->execute([':id' => $id]);
        $stmt = $conn->prepare("DELETE FROM house_info WHERE house_id = :id");
        $stmt->execute([':id' => $id]);
        
        $conn->commit();
        echo json_encode(['status' => 'success', 'message' => 'ลบข้อมูลเรียบร้อยแล้ว']);
    } catch (PDOException $e) { $conn->rollBack(); echo json_encode(['status' => 'error', 'message' => $e->getMessage()]); }
    exit;
}

function updateMeters($conn, $houseId, $elecId, $waterId) {
    if (!empty($elecId)) {
        $stmtOld = $conn->prepare("SELECT house_id FROM meter_info WHERE meter_id = :mid");
        $stmtOld->execute([':mid' => $elecId]);
        $oldHouse = $stmtOld->fetchColumn();

        if ($oldHouse && $oldHouse != $houseId) {
            $conn->prepare("UPDATE residency_history SET electric_meter_id = NULL WHERE house_id = :hid AND electric_meter_id = :mid AND move_out_date IS NULL")
                 ->execute([':hid' => $oldHouse, ':mid' => $elecId]);
        }
        $conn->prepare("UPDATE meter_info SET house_id = :hid WHERE meter_id = :mid")->execute([':hid' => $houseId, ':mid' => $elecId]);
    }

    if (!empty($waterId)) {
        $stmtOld = $conn->prepare("SELECT house_id FROM meter_info WHERE meter_id = :mid");
        $stmtOld->execute([':mid' => $waterId]);
        $oldHouse = $stmtOld->fetchColumn();

        if ($oldHouse && $oldHouse != $houseId) {
            $conn->prepare("UPDATE residency_history SET water_meter_id = NULL WHERE house_id = :hid AND water_meter_id = :mid AND move_out_date IS NULL")
                 ->execute([':hid' => $oldHouse, ':mid' => $waterId]);
        }
        $conn->prepare("UPDATE meter_info SET house_id = :hid WHERE meter_id = :mid")->execute([':hid' => $houseId, ':mid' => $waterId]);
    }
    
    $chk = $conn->prepare("SELECT history_id FROM residency_history WHERE house_id = :hid AND move_out_date IS NULL");
    $chk->execute([':hid' => $houseId]);
    $active = $chk->fetch(PDO::FETCH_ASSOC);
    if ($active) {
        if (!empty($elecId)) $conn->prepare("UPDATE residency_history SET electric_meter_id = :mid WHERE history_id = :hid")->execute([':mid' => $elecId, ':hid' => $active['history_id']]);
        if (!empty($waterId)) $conn->prepare("UPDATE residency_history SET water_meter_id = :mid WHERE history_id = :hid")->execute([':mid' => $waterId, ':hid' => $active['history_id']]);
    }
}
?>