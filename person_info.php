<?php
session_start();
// ตรวจสอบ Path Config ให้ถูกต้อง (ใช้ __DIR__ เพื่อความชัวร์)
if(file_exists(__DIR__ . '/Database/config.php')) { include __DIR__ . '/Database/config.php'; }
else { include 'Database/config.php'; } // Fallback

include 'Layout/layout_header.php'; 
include 'Layout/layout_sidebar.php'; 
?>

<div class="card shadow mb-4">
    <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
        <h4 class="mb-0"><i class="fas fa-users"></i> จัดการข้อมูลผู้อยู่อาศัย</h4>
        <div>
            <a href="position_info.php" class="btn btn-outline-light me-2">
                <i class="fas fa-id-badge"></i> จัดการตำแหน่ง
            </a>
            <button class="btn btn-light text-success" onclick="openPersonModal()">
                <i class="fas fa-user-plus"></i> เพิ่มบุคลากร
            </button>
        </div>
    </div>
    <div class="card-body">
        <div class="row mb-3">
            <div class="col-md-4 ms-auto">
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="fas fa-search"></i></span>
                    <input type="text" id="searchInput" class="form-control" placeholder="ค้นหาชื่อ, ตำแหน่ง หรือบ้าน...">
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle" id="personTable">
                <thead class="table-light">
                    <tr>
                        <th style="width: 30%;">ชื่อ-นามสกุล</th>
                        <th style="width: 20%;">ตำแหน่ง</th>
                        <th style="width: 30%;">พักอยู่ที่ (บ้าน)</th>
                        <th style="width: 20%;" class="text-center">จัดการ</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>

        <div class="d-flex justify-content-between align-items-center mt-3">
            <span class="text-muted" id="pageInfo">กำลังโหลด...</span>
            <nav>
                <ul class="pagination justify-content-end mb-0" id="paginationControls"></ul>
            </nav>
        </div>
    </div>
</div>

<div class="modal fade" id="personModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">จัดการข้อมูล</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="personForm" onsubmit="return false;">
                    <input type="hidden" name="action" id="form_action">
                    <input type="hidden" name="person_id" id="person_id">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    
                    <div class="mb-3">
                        <label class="form-label">ชื่อจริง <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="person_fname" id="person_fname" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">นามสกุล <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="person_lname" id="person_lname" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">ตำแหน่ง <span class="text-danger">*</span></label>
                        <select class="form-select" name="position_id" id="position_id" required></select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">พักอยู่ที่บ้าน (เลือกบ้าน) <span class="text-muted small">(ถ้ามี)</span></label>
                        <select class="form-select" name="house_id" id="house_id">
                            </select>
                    </div>

                    <div id="meter_selection_area" class="d-none bg-light p-3 rounded border mb-3">
                        <h6 class="text-primary" style="font-size: 0.9rem;"><i class="fas fa-tools"></i> กำหนดมิเตอร์ (อัปเดตข้อมูลบ้านอัตโนมัติ)</h6>
                        
                        <div class="row">
                            <div class="col-md-6 mb-2">
                                <label class="form-label small">มิเตอร์ไฟ</label>
                                <select class="form-select form-select-sm" name="elec_meter_id" id="elec_meter_id">
                                    <option value="">-- ไม่ระบุ --</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-2">
                                <label class="form-label small">มิเตอร์น้ำ</label>
                                <select class="form-select form-select-sm" name="water_meter_id" id="water_meter_id">
                                    <option value="">-- ไม่ระบุ --</option>
                                </select>
                            </div>
                        </div>
                        <small class="text-muted" style="font-size: 0.75rem;">* เลือกมิเตอร์ที่จะใช้สำหรับบ้านนี้ (ระบบจะผูกมิเตอร์นี้เข้ากับบ้านทันที)</small>
                    </div>

                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ปิด</button>
                <button type="button" class="btn btn-success" onclick="savePerson()">บันทึกข้อมูล</button>
            </div>
        </div>
    </div>
</div>

<?php include 'Layout/layout_footer.php'; ?>
<script src="script/person_handler.js"></script>