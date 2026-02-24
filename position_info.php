<?php
session_start();
if (file_exists('Database/config.php')) {
    include 'Database/config.php';
}
include 'Layout/layout_header.php';
include 'Layout/layout_sidebar.php';
?>

<div class="card shadow mb-4">
    <div class="card-header bg-secondary text-white d-flex justify-content-between align-items-center">
        <h4 class="mb-0"><i class="fas fa-id-badge"></i> จัดการข้อมูลตำแหน่ง (Positions)</h4>
        <div>
            <a href="person_info.php" class="btn btn-outline-light me-2">
                <i class="fas fa-arrow-left"></i> กลับหน้าบุคลากร
            </a>
            <button class="btn btn-light text-secondary" onclick="openPositionModal()">
                <i class="fas fa-plus"></i> เพิ่มตำแหน่ง
            </button>
        </div>
    </div>
    <div class="card-body">

        <div class="row mb-3">
            <div class="col-md-4 ms-auto">
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="fas fa-search"></i></span>
                    <input type="text" id="searchInput" class="form-control" placeholder="ค้นหาชื่อตำแหน่ง...">
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle" id="positionTable">
                <thead class="table-light">
                    <tr>
                        <th style="width: 10%; text-align: center;">ID</th>
                        <th style="width: 60%;">ชื่อตำแหน่ง</th>
                        <th style="width: 15%; text-align: center;">จำนวนคน</th>
                        <th style="width: 15%; text-align: center;">จัดการ</th>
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

<div class="modal fade" id="positionModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">จัดการตำแหน่ง</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="positionForm" onsubmit="return false;">
                    <input type="hidden" name="action" id="form_action">
                    <input type="hidden" name="position_id" id="position_id">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">

                    <div class="mb-3">
                        <label class="form-label">ชื่อตำแหน่ง <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="position_name" id="position_name" required placeholder="เช่น ครูผู้ช่วย, ธุรการ">
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ปิด</button>
                <button type="button" class="btn btn-primary" onclick="savePosition()">บันทึก</button>
            </div>
        </div>
    </div>
</div>

<?php include 'Layout/layout_footer.php'; ?>
<script src="script/position_handler.js"></script>