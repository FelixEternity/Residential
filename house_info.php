<?php
session_start();
if (file_exists('Database/config.php')) {
    include 'Database/config.php';
}
include 'Layout/layout_header.php';
include 'Layout/layout_sidebar.php';
?>

<div class="card shadow">
    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
        <h4 class="mb-0"><i class="fas fa-home"></i> จัดการข้อมูลบ้านพัก</h4>
        <div>
            <a href="location_info.php" class="btn btn-outline-light me-2">
                <i class="fas fa-map-marker-alt"></i> จัดการโซน
            </a>
            <button class="btn btn-light text-primary" onclick="openHouseModal()">
                <i class="fas fa-plus"></i> เพิ่มบ้านพัก
            </button>
        </div>
    </div>
    <div class="card-body">

        <div class="row mb-3">
            <div class="col-md-4 ms-auto">
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="fas fa-search"></i></span>
                    <input type="text" id="searchInput" class="form-control" placeholder="ค้นหาชื่อบ้าน, โซน หรือ ผู้อาศัย...">
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle" id="houseTable">
                <thead class="table-light">
                    <tr>
                        <th style="width: 15%;">รูปภาพ</th>
                        <th style="width: 15%;">ชื่อบ้านพัก/เลขที่</th>
                        <th style="width: 15%;">โซนที่พัก</th>
                        <th style="width: 15%;">มิเตอร์ที่ติดตั้ง</th>
                        <th style="width: 20%;">ผู้อยู่อาศัยปัจจุบัน</th>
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

<div class="modal fade" id="houseModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">เพิ่มบ้านพัก</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="houseForm" onsubmit="return false;" enctype="multipart/form-data">
                    <input type="hidden" id="house_id" name="house_id">
                    <input type="hidden" name="action" id="form_action" value="create">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">

                    <div class="mb-3">
                        <label class="form-label">รูปภาพบ้านพัก (ถ้ามี)</label>
                        <input type="file" class="form-control" name="house_image" id="house_image" accept="image/*">
                        <small class="text-muted">รองรับไฟล์ JPG, PNG</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">ชื่อบ้านพัก / เลขที่บ้าน <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="house_name" id="house_name" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">โซนที่พัก <span class="text-danger">*</span></label>
                        <select class="form-select" name="location_id" id="location_id" required>
                            <option value="">-- เลือกโซน --</option>
                        </select>
                    </div>

                    <hr>
                    <h6 class="text-primary"><i class="fas fa-tools"></i> ติดตั้งมิเตอร์ (Option)</h6>

                    <div class="mb-3">
                        <label class="form-label">มิเตอร์ไฟฟ้า</label>
                        <select class="form-select" name="elec_meter_id" id="elec_meter_id">
                            <option value="">-- ไม่ระบุ --</option>
                        </select>
                        <small class="text-muted" style="font-size: 0.8em;">* แสดงเฉพาะมิเตอร์ว่าง หรือตัวเดิมของบ้านนี้</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">มิเตอร์น้ำประปา</label>
                        <select class="form-select" name="water_meter_id" id="water_meter_id">
                            <option value="">-- ไม่ระบุ --</option>
                        </select>
                    </div>

                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                <button type="button" class="btn btn-primary" onclick="saveHouse()">บันทึก</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="imageViewerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl" style="max-width: 85vw;">
        <div class="modal-content bg-transparent border-0">
            <div class="modal-header border-0 pb-0">
                <button type="button" class="btn-close btn-close-white ms-auto" data-bs-dismiss="modal" aria-label="Close" style="filter: invert(1) grayscale(100%) brightness(200%);"></button>
            </div>
            <div class="modal-body text-center pt-0">
                <img id="enlargedImage" src="" class="img-fluid rounded shadow-lg" style="max-height: 90vh; width: auto; object-fit: contain; border: 3px solid white;">
                <h3 id="enlargedImageTitle" class="text-white mt-3 fw-bold" style="text-shadow: 2px 2px 4px rgba(0,0,0,0.8);"></h3>
            </div>
        </div>
    </div>
</div>

<?php include 'Layout/layout_footer.php'; ?>
<script src="script/house_handler.js"></script>