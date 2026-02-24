<?php
session_start();
if(file_exists('Database/config.php')) { include 'Database/config.php'; }

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit; // จบการทำงานทันที
}
include 'Layout/layout_header.php'; 
include 'Layout/layout_sidebar.php'; 
?>

<div class="card shadow mb-4">
    <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
        <h4 class="mb-0"><i class="fas fa-user-shield"></i> จัดการผู้ดูแลระบบ (Admin Manager)</h4>
        <button class="btn btn-light text-dark" onclick="openAdminModal()">
            <i class="fas fa-plus"></i> เพิ่มเจ้าหน้าที่
        </button>
    </div>
    <div class="card-body">
        
        <div class="row mb-3">
            <div class="col-md-4 ms-auto">
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="fas fa-search"></i></span>
                    <input type="text" id="searchInput" class="form-control" placeholder="ค้นหา Username...">
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle" id="adminTable">
                <thead class="table-light">
                    <tr>
                        <th style="width: 35%;">Username</th>
                        <th style="width: 25%;">สิทธิ์การใช้งาน</th>
                        <th style="width: 25%;">วันที่สร้าง</th>
                        <th style="width: 15%;" class="text-center">จัดการ</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="adminModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">ข้อมูลเจ้าหน้าที่</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="adminForm" onsubmit="return false;">
                    <input type="hidden" name="action" id="form_action">
                    <input type="hidden" name="admin_id" id="admin_id">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    
                    <div class="mb-3">
                        <label class="form-label">Username <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="username" id="username" required autocomplete="off">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">รหัสผ่าน <span class="text-danger" id="req_pass">*</span></label>
                        <div class="input-group">
                            <input type="password" class="form-control" name="password" id="password" autocomplete="new-password">
                            <button class="btn btn-outline-secondary" type="button" onclick="togglePass()">
                                <i class="fas fa-eye" id="icon_eye"></i>
                            </button>
                        </div>
                        <small class="text-muted d-none" id="pass_hint">
                            (ปล่อยว่างไว้ หากไม่ต้องการเปลี่ยนรหัสผ่าน)
                        </small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">สิทธิ์การใช้งาน</label>
                        <select class="form-select" name="role" id="role">
                            <option value="admin">ผู้ดูแลระบบสูงสุด (Admin)</option>
                            <option value="staff">เจ้าหน้าที่ทั่วไป (Staff)</option> </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ปิด</button>
                <button type="button" class="btn btn-dark" onclick="saveAdmin()">บันทึกข้อมูล</button>
            </div>
        </div>
    </div>
</div>

<?php include 'Layout/layout_footer.php'; ?>
<script src="script/admin_manager.js"></script>