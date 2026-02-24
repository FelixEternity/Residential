<?php 
// include 'backend/auth_guard.php'; 
session_start();
if(file_exists('Database/config.php')){ include 'Database/config.php'; }
include 'Layout/layout_header.php'; 
include 'Layout/layout_sidebar.php'; 
?>

<div class="card shadow">
    <div class="card-header bg-secondary text-white">
        <h4 class="mb-0"><i class="fas fa-tags"></i> กำหนดอัตราค่าไฟฟ้า/น้ำประปา (แยกตามโซน)</h4>
    </div>
    <div class="card-body">
        
        <div class="card mb-4 bg-light border-0">
            <div class="card-body">
                <h6 class="fw-bold text-primary mb-3">ตั้งค่าราคาประจำเดือน</h6>
                <form id="rateForm" class="row g-3 align-items-end">
                    <input type="hidden" name="action" value="save">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    
                    <div class="col-md-3">
                        <label class="fw-bold">โซนที่พัก (Location)</label>
                        <select name="location_id" id="location_select" class="form-select" required>
                            <option value="">-- กำลังโหลด --</option>
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label>เดือน</label>
                        <select name="month" class="form-select" required>
                            <?php
                            $thMonth = [1=>"มกราคม",2=>"กุมภาพันธ์",3=>"มีนาคม",4=>"เมษายน",5=>"พฤษภาคม",6=>"มิถุนายน",7=>"กรกฎาคม",8=>"สิงหาคม",9=>"กันยายน",10=>"ตุลาคม",11=>"พฤศจิกายน",12=>"ธันวาคม"];
                            $curM = date('n');
                            foreach($thMonth as $k=>$v) echo "<option value='$k' ".($k==$curM?'selected':'').">$v</option>";
                            ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label>ปี (ค.ศ.)</label>
                        <select name="year" class="form-select" required>
                            <?php 
                            $curY = date('Y');
                            for($i=$curY+1; $i>=$curY-2; $i--) {
                                $sel = ($i == $curY) ? 'selected' : '';
                                echo "<option value='$i' $sel>$i</option>"; 
                            }
                            ?>
                        </select>
                    </div>
                    
                    <div class="col-md-2">
                        <label>ค่าไฟ (บาท/หน่วย)</label>
                        <input type="number" step="0.01" class="form-control" name="elec_rate" placeholder="0.00" required>
                    </div>
                    
                    <div class="col-md-2">
                        <label>ค่าน้ำ (บาท/หน่วย)</label>
                        <input type="number" step="0.01" class="form-control" name="water_rate" placeholder="0.00" required>
                    </div>
                    
                    <div class="col-md-1"> 
                        <button type="button" class="btn btn-primary w-100" onclick="saveRate()">
                            <i class="fas fa-save"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <h6 class="fw-bold">ประวัติอัตราค่าบริการ</h6>
        <div class="table-responsive">
            <table class="table table-bordered table-striped table-hover" id="rateTable">
                <thead class="table-dark">
                    <tr>
                        <th width="20%">โซนที่พัก</th> <th width="20%">เดือน/ปี</th>
                        <th width="15%" class="text-end">ค่าไฟ (บาท)</th>
                        <th width="15%" class="text-end">ค่าน้ำ (บาท)</th>
                        <th width="20%" class="text-center">อัปเดตล่าสุด</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'Layout/layout_footer.php'; ?>
<script src="script/rate_setting_handler.js"></script>