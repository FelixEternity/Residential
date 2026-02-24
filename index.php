<?php
session_start();
// ตรวจสอบไฟล์ config ก่อน
if(file_exists('Database/config.php')){
    include 'Database/config.php'; 
}
header("Content-Security-Policy: default-src 'self' 'unsafe-inline' 'unsafe-eval' https: data:;");
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ตรวจสอบค่าสาธารณูปโภค - บ้านพักครู</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;600&display=swap" rel="stylesheet">
	<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

    <style>
        body { font-family: 'Kanit', sans-serif; background-color: #f0f2f5; min-height: 100vh; display: flex; flex-direction: column; }
        .container-search { max-width: 900px; margin: 40px auto; }
        .invoice-box { background: white; padding: 40px; border-radius: 8px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); display: none; width: 100%; max-width: 210mm; }
        .invoice-header { border-bottom: 2px solid #eee; padding-bottom: 20px; margin-bottom: 30px; }
        .table-invoice th { background-color: #f8f9fa; text-align: center; vertical-align: middle; }
        .table-invoice td { vertical-align: middle; }
        .invoice-wrapper { display: flex; justify-content: center; width: 100%; padding: 0 15px; }
        
        @media print {
            @page { size: A4 portrait; margin: 20mm 10mm 10mm 10mm; }
            .no-print { display: none !important; }
            body, html { background-color: white !important; height: auto !important; margin: 0 !important; padding: 0 !important; }
            .invoice-wrapper { position: absolute; top: 0; left: 0; width: 100% !important; margin: 0 !important; padding: 0 !important; display: flex !important; justify-content: center !important; align-items: flex-start !important; }
            .invoice-box { display: block !important; width: 100% !important; max-width: 210mm !important; margin: 0 auto !important; position: static !important; padding: 20px !important; box-shadow: none !important; border: 1px solid #ddd !important; }
        }
        /* --- Mobile Responsive Rules --- */
        @media (max-width: 768px) {
            .container-search { margin: 20px auto; padding: 0 15px; }
            .invoice-box { width: 100%; padding: 20px 15px; border-radius: 0; }
            .h3.fw-bold { font-size: 1.5rem; }
            .table-responsive { overflow-x: auto; -webkit-overflow-scrolling: touch; }
            .table-invoice th, .table-invoice td { white-space: nowrap; }
        }
    </style>
</head>
<body>

    <div class="position-absolute top-0 end-0 p-3 no-print">
        <a href="login.php" class="btn btn-outline-secondary btn-sm"><i class="fas fa-lock"></i> เจ้าหน้าที่</a>
    </div>

    <div class="container container-search no-print">
        <div class="text-center mb-5">
            <h2 class="fw-bold text-primary"><i class="fas fa-home"></i> ระบบตรวจสอบค่าใช้จ่ายบ้านพักครู</h2>
            <p class="text-muted">กรุณาเลือกบ้านเลขที่และเดือนที่ต้องการตรวจสอบ</p>
        </div>

        <div class="card shadow border-0">
            <div class="card-body p-4 bg-white rounded">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label fw-bold">บ้านพัก</label>
                        <select id="house_id" class="form-select">
                            <option value="">-- กำลังโหลดรายชื่อ --</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold">เดือน</label>
                        <select id="month" class="form-select">
                            <?php
                            $thMonth = [1=>"มกราคม",2=>"กุมภาพันธ์",3=>"มีนาคม",4=>"เมษายน",5=>"พฤษภาคม",6=>"มิถุนายน",7=>"กรกฎาคม",8=>"สิงหาคม",9=>"กันยายน",10=>"ตุลาคม",11=>"พฤศจิกายน",12=>"ธันวาคม"];
                            $curM = date('n');
                            foreach($thMonth as $k=>$v) echo "<option value='$k' ".($k==$curM?'selected':'').">$v</option>";
                            ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold">ปี (ค.ศ.)</label>
                        <select id="year" class="form-select">
                            <?php 
                            $curY = date('Y');
                            for($i=$curY;$i>=$curY-2;$i--) echo "<option value='$i'>$i</option>"; 
                            ?>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button class="btn btn-primary w-100 fw-bold" onclick="checkBill()">
                            <i class="fas fa-search"></i> ค้นหา
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="invoice-wrapper mb-5">
        <div id="invoiceArea" class="invoice-box"> 
            
            <div class="invoice-header d-flex flex-column flex-md-row justify-content-between align-items-start">
                <div class="d-flex align-items-center mb-3 mb-md-0">
                    <img src="img/logo.png" alt="Logo" style="width: 80px; height: 80px; margin-right: 20px; object-fit: contain;"> 
                    <div>
                        <h4 class="fw-bold text-dark mb-1">ใบแจ้งหนี้ / Invoice</h4>
                        <p class="mb-0 text-dark fw-bold">วิทยาลัยเทคนิคลพบุรี</p>
                        <small class="text-muted">งานบ้านพักครูและสวัสดิการ</small>
                    </div>
                </div>
                <div class="text-md-end mt-2 mt-md-0">
                    <h5 class="mb-1 text-primary fw-bold" id="disp_house">บ้านพัก: -</h5>
                    <span class="badge bg-light text-dark border">ประจำเดือน: <b id="disp_period">-</b></span>
                </div>
            </div>

            <div class="row mb-4">
                <div class="col-md-8 col-12 mb-2"> 
                    <strong>ผู้พักอาศัย:</strong> <span id="disp_name" class="ms-2 border-bottom pb-1 px-3 d-inline-block">-</span>
                </div>
                <div class="col-md-4 col-12 text-md-end">
                    <strong>วันที่ออกบิล:</strong> <?php echo date('d/m/Y'); ?>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-invoice">
                    <thead>
                        <tr>
                            <th width="40%">รายการ (Description)</th>
                            <th width="15%">เลขก่อน</th>
                            <th width="15%">เลขหลัง</th>
                            <th width="15%">หน่วยที่ใช้</th>
                            <th width="15%">รวมเงิน (บาท)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="bg-warning bg-opacity-10 p-2 rounded me-2"><i class="fas fa-bolt text-warning"></i></div>
                                    <div>
                                        <strong>ค่ากระแสไฟฟ้า</strong><br>
                                        <small class="text-muted">อัตรา <span id="rate_elec">0</span> บ./หน่วย</small>
                                    </div>
                                </div>
                            </td>
                            <td class="text-center" id="e_prev">-</td>
                            <td class="text-center" id="e_curr">-</td>
                            <td class="text-center fw-bold" id="e_unit">-</td>
                            <td class="text-end fw-bold" id="e_price">-</td>
                        </tr>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="bg-primary bg-opacity-10 p-2 rounded me-2"><i class="fas fa-tint text-primary"></i></div>
                                    <div>
                                        <strong>ค่าน้ำประปา</strong><br>
                                        <small class="text-muted">อัตรา <span id="rate_water">0</span> บ./หน่วย</small>
                                    </div>
                                </div>
                            </td>
                            <td class="text-center" id="w_prev">-</td>
                            <td class="text-center" id="w_curr">-</td>
                            <td class="text-center fw-bold" id="w_unit">-</td>
                            <td class="text-end fw-bold" id="w_price">-</td>
                        </tr>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="4" class="text-end border-0 pt-4 align-middle">ยอดรวมสุทธิ (Grand Total)</td>
                            <td class="text-end border-0 pt-4">
                                <div class="d-inline-flex align-items-baseline">
                                    <span class="h3 fw-bold text-success mb-0" id="grand_total">0.00</span>
                                    <span class="text-muted ms-2" style="font-size: 1.1rem;">บาท</span>
                                </div>
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            
            <div class="mt-5 p-3 bg-light border rounded text-center">
                <small class="text-muted">หากมีข้อสงสัยกรุณาติดต่อเจ้าหน้าที่ดูแลระบบ</small>
            </div>

            <div class="text-center mt-4 no-print">
                <button class="btn btn-secondary btn-lg me-2 shadow-sm" onclick="window.print()">
                    <i class="fas fa-print"></i> พิมพ์ใบแจ้งหนี้
                </button>
				<button class="btn btn-danger btn-lg me-2 shadow-sm" onclick="exportPDF()">
                    <i class="fas fa-file-pdf"></i> บันทึกเป็น PDF
                </button>
                <button class="btn btn-light text-danger btn-lg shadow-sm" onclick="$('#invoiceArea').slideUp()">
                    ปิดหน้าต่าง
                </button>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="script/my_bill.js"></script>
</body>
</html>