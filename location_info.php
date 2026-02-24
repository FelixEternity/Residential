<?php
session_start();
if (file_exists('Database/config.php')) {
    include 'Database/config.php';
}
include 'Layout/layout_header.php';
include 'Layout/layout_sidebar.php';
?>

<div class="card shadow">
    <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
        <h4 class="mb-0"><i class="fas fa-map-marker-alt"></i> จัดการโซนที่พัก (Zone Location)</h4>
        <div>
            <a href="house_info.php" class="btn btn-outline-light me-2">
                <i class="fas fa-arrow-left"></i> กลับหน้าบ้านพัก
            </a>
            <button class="btn btn-light text-success" onclick="openLocationModal()">
                <i class="fas fa-plus"></i> เพิ่มโซน
            </button>
        </div>
    </div>
    <div class="card-body">

        <div class="row mb-3">
            <div class="col-md-4 ms-auto">
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="fas fa-search"></i></span>
                    <input type="text" id="searchInput" class="form-control" placeholder="ค้นหาชื่อโซน...">
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle" id="locationTable">
                <thead class="table-light">
                    <tr>
                        <th style="width: 50%;">ชื่อโซนที่พัก</th>
                        <th style="width: 25%;" class="text-center">จำนวนบ้าน (หลัง)</th>
                        <th style="width: 25%;" class="text-center">จัดการ</th>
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

<div class="modal fade" id="locationModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">จัดการโซน</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="locationForm" onsubmit="return false;">
                    <input type="hidden" name="action" id="location_action">
                    <input type="hidden" name="location_id" id="location_id">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">

                    <div class="mb-3">
                        <label class="form-label">ชื่อโซนที่พัก <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="location_name" id="location_name" required placeholder="เช่น โซน A (บ้านเดี่ยว), แฟลต 1">
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                <button type="button" class="btn btn-success" onclick="saveLocation()">บันทึก</button>
            </div>
        </div>
    </div>
</div>

<?php include 'Layout/layout_footer.php'; ?>
<script src="script/location_handler.js"></script>