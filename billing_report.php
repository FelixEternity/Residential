<?php 
// include 'backend/auth_guard.php'; // ตัดออกถ้ายังไม่มีระบบ Login
session_start();
if(file_exists('Database/config.php')){ include 'Database/config.php'; }
include 'Layout/layout_header.php'; 
include 'Layout/layout_sidebar.php'; 
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3 mt-3 d-print-none">
        <h4 class="mb-0"><i class="fas fa-file-invoice-dollar"></i> รายงานค่าใช้จ่ายรายเดือน</h4>
        <button onclick="window.print()" class="btn btn-outline-secondary">
            <i class="fas fa-print"></i> พิมพ์รายงาน
        </button>
    </div>

    <div class="d-none d-print-block text-center mb-4">
        <h3>รายงานสรุปค่าใช้จ่ายประจำเดือน</h3>
        <p>ประจำเดือน <span id="print_month_year" class="fw-bold">...</span></p>
    </div>

    <div class="card shadow-sm mb-4 d-print-none">
        <div class="card-body py-2">
            <div class="row g-2 align-items-center">
                <div class="col-md-auto"><label>ประจำเดือน:</label></div>
                <div class="col-md-3">
                    <select id="select_month" class="form-select form-select-sm">
                        <?php
                        $months = [1 => "มกราคม", 2 => "กุมภาพันธ์", 3 => "มีนาคม", 4 => "เมษายน", 5 => "พฤษภาคม", 6 => "มิถุนายน", 7 => "กรกฎาคม", 8 => "สิงหาคม", 9 => "กันยายน", 10 => "ตุลาคม", 11 => "พฤศจิกายน", 12 => "ธันวาคม"];
                        $curM = date('n');
                        foreach ($months as $k => $v) echo "<option value='$k' " . ($k == $curM ? 'selected' : '') . ">$v</option>";
                        ?>
                    </select>
                </div>
                <div class="col-md-auto"><label>ปี:</label></div>
                <div class="col-md-2">
                    <select id="select_year" class="form-select form-select-sm">
                        <?php
                        $curY = date('Y');
                        for ($i = $curY; $i >= $curY - 2; $i--) echo "<option value='$i'>$i</option>";
                        ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <button class="btn btn-primary btn-sm w-100" onclick="loadReport()">
                        <i class="fas fa-search"></i> ดูรายงาน
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="d-print-none mb-2 text-end">
        <small class="text-muted">สถานะราคา: <span id="lbl_elec_rate">ตรวจสอบ...</span></small>
    </div>

    <div class="card shadow mb-4">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped" id="reportTable" width="100%">
                    <thead class="table-light text-center">
                        <tr>
                            <th rowspan="2" class="align-middle">โซน</th>
                            <th rowspan="2" class="align-middle">บ้านพัก</th>
                            <th rowspan="2" class="align-middle">ผู้พักอาศัย</th>
                            <th colspan="2" class="bg-warning bg-opacity-10 text-warning-emphasis">ไฟฟ้า</th>
                            <th colspan="2" class="bg-info bg-opacity-10 text-info-emphasis">น้ำประปา</th>
                            <th rowspan="2" class="align-middle bg-success bg-opacity-10">รวมสุทธิ (บาท)</th>
                        </tr>
                        <tr>
                            <th class="text-warning-emphasis"><small>หน่วย</small></th>
                            <th class="text-warning-emphasis"><small>จำนวนเงิน</small></th>
                            <th class="text-info-emphasis"><small>หน่วย</small></th>
                            <th class="text-info-emphasis"><small>จำนวนเงิน</small></th>
                        </tr>
                    </thead>
                    
                    <tbody>
                        </tbody>

                    <tfoot class="table-light fw-bold" style="border-top: 2px solid #000;">
                        <tr>
                            <td colspan="4" class="text-end align-middle">รวมยอดทั้งสิ้น (Total):</td>
                            <td class="text-end text-warning-emphasis" id="sum_elec">0.00</td> <td class="text-end bg-light"></td> <td class="text-end text-info-emphasis" id="sum_water">0.00</td> <td class="text-end text-success bg-success bg-opacity-10" id="sum_total" style="text-decoration: underline double;">0.00</td> </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
    
    <div class="d-none d-print-block mt-5">
        <div class="row text-center" style="margin-top: 50px;">
            <div class="col-6">
                <p>ลงชื่อ ....................................................... ผู้จัดทำ</p>
                <p>วันที่ ........./........./.............</p>
            </div>
            <div class="col-6">
                <p>ลงชื่อ ....................................................... ผู้ตรวจสอบ</p>
                <p>วันที่ ........./........./.............</p>
            </div>
        </div>
    </div>
</div>

<style>
    @media print {
        /* บังคับพิมพ์แนวตั้ง */
        @page { size: A4 portrait; margin: 10mm; }
        
        #sidebar-wrapper, .navbar, #menu-toggle, .btn, footer, .d-print-none, ::-webkit-scrollbar { display: none !important; }
        body, html, #wrapper, #page-content-wrapper, .container-fluid { background-color: white !important; width: 100% !important; margin: 0 !important; padding: 0 !important; overflow: visible !important; }
        .card { border: none !important; box-shadow: none !important; }
        .table-responsive { overflow: visible !important; margin-bottom: 0 !important; }
        
        .table-bordered th, .table-bordered td { 
            border: 1px solid #000 !important; 
            padding: 4px !important; 
            font-size: 10pt; 
        }
        
        /* ไฮไลท์สีตอนปริ้น */
        .d-print-block { display: block !important; }
        * { print-color-adjust: exact !important; -webkit-print-color-adjust: exact !important; color: black !important; }
        .bg-warning, .bg-info, .bg-success, .bg-light { background-color: transparent !important; }
        
        /* ปรับ Footer ให้เด่นขึ้นตอนพิมพ์ */
        tfoot tr { border-top: 2px solid #000 !important; font-weight: bold; }
        
        title { display: none; }
    }
</style>

<?php include 'Layout/layout_footer.php'; ?>
<script src="script/billing_report.js"></script>