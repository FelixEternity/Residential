let currentPage = 1;
const itemsPerPage = 10;
let allMeters = [];

// [SECURITY] ฟังก์ชันป้องกัน XSS
function escapeHtml(text) {
  if (!text) return text;
  return String(text)
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;")
      .replace(/'/g, "&#039;");
}

$(document).ready(function() {
    loadTable(1);
    loadFormData();

    $('#searchInput').on('input', function() {
        currentPage = 1;
        loadTable(1);
    });

    $('#houseForm').on('keypress', 'input[type=text], select', function(e) {
        if (e.which == 13) {
            e.preventDefault();
            saveHouse();
        }
    });

    // Event Listener สำหรับเปิดดูรูปภาพขนาดใหญ่
    $(document).on('click', '.view-image', function() {
        let imgSrc = $(this).data('src');
        let imgTitle = $(this).data('title');
        
        $('#enlargedImage').attr('src', imgSrc);
        $('#enlargedImageTitle').text(imgTitle);
        $('#imageViewerModal').modal('show');
    });
});

function loadTable(page) {
    currentPage = page;
    let search = $('#searchInput').val();

    $.ajax({
        url: 'backend/house_handler.php',
        method: 'POST',
        data: { action: 'read', page: page, limit: itemsPerPage, search: search },
        dataType: 'json',
        success: function(res) {
            if (res.status === 'error') return;
            
            let rows = '';
            if (res.data && res.data.length > 0) {
                res.data.forEach(row => {
                    let residentHtml = '';
                    let actionHtml = '';

                    // [SECURITY] ใช้ escapeHtml กับข้อมูลที่มาจาก User
                    let houseNameSafe = escapeHtml(row.house_name);
                    let locNameSafe = escapeHtml(row.location_name || '-');
                    let residentsSafe = escapeHtml(row.residents);
                    
                    // จัดการแสดงผลรูปภาพ
                    let imgPath = row.house_image ? 'uploads/houses/' + escapeHtml(row.house_image) : 'https://via.placeholder.com/600x400?text=No+Image';
                    
                    let imgHtml = `<img src="${imgPath}" class="img-thumbnail view-image shadow-sm" 
                                   style="width: 100px; height: 70px; object-fit: cover; border-radius: 8px; cursor: pointer; transition: transform 0.2s;" 
                                   data-src="${imgPath}" data-title="${houseNameSafe}" title="คลิกเพื่อดูรูปขยาย"
                                   onmouseover="this.style.transform='scale(1.05)'" 
                                   onmouseout="this.style.transform='scale(1)'">`;

                    if (row.residents) {
                        residentHtml = `<span class="text-success fw-bold"><i class="fas fa-user-check"></i> ${residentsSafe}</span>`;
                    } else {
                        residentHtml = `<span class="badge bg-secondary">ว่าง</span>`;
                        actionHtml += `
                            <a href="residency_history.php?auto_house_id=${row.house_id}" class="btn btn-info btn-sm text-white me-1" title="แจ้งเข้าพัก">
                                <i class="fas fa-suitcase"></i> เข้าพัก
                            </a>`;
                    }
                    
                    let meterHtml = '';
                    if(row.elec_meter) meterHtml += `<span class="badge bg-warning text-dark me-1"><i class="fas fa-bolt"></i> ${escapeHtml(row.elec_meter)}</span>`;
                    if(row.water_meter) meterHtml += `<span class="badge bg-primary me-1"><i class="fas fa-tint"></i> ${escapeHtml(row.water_meter)}</span>`;
                    if(!meterHtml) meterHtml = '<small class="text-muted">- ยังไม่ติดตั้ง -</small>';

                    // ---> เพิ่มข้อความ "แก้ไข" และ "ลบ" ในปุ่ม <---
                    actionHtml += `
                        <button class="btn btn-warning btn-sm btn-edit me-1" 
                                data-id="${row.house_id}" 
                                data-name="${houseNameSafe}" 
                                data-loc="${row.location_id}" 
                                data-elec="${row.elec_id || ''}" 
                                data-water="${row.water_id || ''}">
                            <i class="fas fa-edit"></i> แก้ไข
                        </button>
                        <button class="btn btn-danger btn-sm" onclick="deleteHouse(${row.house_id})">
                            <i class="fas fa-trash"></i> ลบ
                        </button>
                    `;

                    rows += `<tr>
                        <td>${imgHtml}</td>
                        <td>${houseNameSafe}</td>
                        <td>${locNameSafe}</td>
                        <td>${meterHtml}</td>
                        <td>${residentHtml}</td>
                        <td class="text-center text-nowrap">${actionHtml}</td>
                    </tr>`;
                });
            } else {
                rows = '<tr><td colspan="6" class="text-center text-muted">ไม่พบข้อมูล</td></tr>';
            }
            $('#houseTable tbody').html(rows);
            
            $('.btn-edit').off('click').on('click', function() {
                editHouse(
                    $(this).data('id'), 
                    $(this).data('name'), 
                    $(this).data('loc'),
                    $(this).data('elec'),
                    $(this).data('water')
                );
            });

            if(res.pagination) renderPagination(res.pagination);
        }
    });
}

function renderPagination(paging) {
    let html = '';
    let total = paging.total_pages;
    let current = parseInt(paging.current_page);
    let totalRows = paging.total_rows;

    let start = totalRows === 0 ? 0 : ((current - 1) * itemsPerPage) + 1;
    let end = Math.min(current * itemsPerPage, totalRows);
    $('#pageInfo').text(`แสดง ${start} ถึง ${end} จาก ${totalRows} รายการ`);

    html += `<li class="page-item ${current === 1 ? 'disabled' : ''}"><button class="page-link" onclick="loadTable(${current - 1})">ก่อนหน้า</button></li>`;
    for (let i = 1; i <= total; i++) {
        if (i === 1 || i === total || (i >= current - 1 && i <= current + 1)) {
            html += `<li class="page-item ${i === current ? 'active' : ''}"><button class="page-link" onclick="loadTable(${i})">${i}</button></li>`;
        } else if (i === current - 2 || i === current + 2) {
             html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
        }
    }
    html += `<li class="page-item ${current === total || total === 0 ? 'disabled' : ''}"><button class="page-link" onclick="loadTable(${current + 1})">ถัดไป</button></li>`;
    $('#paginationControls').html(html);
}

function loadFormData() {
    $.post('backend/house_handler.php', {action:'get_form_data'}, function(res){
        let locOpts = '<option value="">-- เลือกโซน --</option>';
        res.locations.forEach(item => {
            locOpts += `<option value="${item.location_id}">${escapeHtml(item.location_name)}</option>`;
        });
        $('#location_id').html(locOpts);
        allMeters = res.meters;
    }, 'json');
}

function renderMeterOptions(currentHouseId, currentElecId, currentWaterId) {
    let elecOpts = '<option value="">-- ไม่ระบุ --</option>';
    let waterOpts = '<option value="">-- ไม่ระบุ --</option>';

    allMeters.forEach(m => {
        let isAvailable = (m.house_id == null) || (currentHouseId && m.house_id == currentHouseId);
        if (isAvailable) {
            let serialSafe = escapeHtml(m.meter_serial);
            if (m.meter_type === 'electric') {
                let sel = (m.meter_id == currentElecId) ? 'selected' : '';
                elecOpts += `<option value="${m.meter_id}" ${sel}>${serialSafe}</option>`;
            } else if (m.meter_type === 'water') {
                let sel = (m.meter_id == currentWaterId) ? 'selected' : '';
                waterOpts += `<option value="${m.meter_id}" ${sel}>${serialSafe}</option>`;
            }
        }
    });

    $('#elec_meter_id').html(elecOpts);
    $('#water_meter_id').html(waterOpts);
}

function openHouseModal() {
    $('#houseForm')[0].reset();
    $('#form_action').val('create');
    $('#house_id').val('');
    $('#modalTitle').text('เพิ่มบ้านพัก');
    renderMeterOptions(null, null, null);
    $('#houseModal').modal('show');
    setTimeout(() => $('#house_name').focus(), 500);
}

function editHouse(id, name, location_id, elecId, waterId) {
    $('#houseForm')[0].reset();
    $('#house_id').val(id);
    $('#house_name').val(name);
    $('#location_id').val(location_id);
    $('#form_action').val('update');
    $('#modalTitle').text('แก้ไขข้อมูลบ้านพัก');
    renderMeterOptions(id, elecId, waterId);
    $('#houseModal').modal('show');
}

function saveHouse() {
    if(!$('#house_name').val() || !$('#location_id').val()) {
        Swal.fire('แจ้งเตือน', 'กรุณากรอกข้อมูลให้ครบถ้วน', 'warning');
        return;
    }
    
    // ใช้ FormData เพื่อให้สามารถส่งไฟล์รูปภาพได้
    let formData = new FormData($('#houseForm')[0]);

    $.ajax({
        url: 'backend/house_handler.php',
        method: 'POST',
        data: formData,
        processData: false, 
        contentType: false, 
        dataType: 'json',
        success: function(res) {
            if(res.status === 'success'){
                $('#houseModal').modal('hide');
                Swal.fire('สำเร็จ', res.message, 'success');
                loadTable(currentPage);
                loadFormData(); 
            } else {
                Swal.fire('ผิดพลาด', res.message, 'error');
            }
        },
        error: function() {
            Swal.fire('Error', 'ไม่สามารถเชื่อมต่อฐานข้อมูลได้', 'error');
        }
    });
}

function deleteHouse(id) {
    Swal.fire({
        title: 'ยืนยันการลบ?',
        text: "ข้อมูลประวัติและบิลที่เกี่ยวข้องอาจได้รับผลกระทบ!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonText: 'ยกเลิก',
        confirmButtonText: 'ใช่, ลบเลย!'
    }).then((result) => {
        if (result.isConfirmed) {
            let token = $('input[name="csrf_token"]').val();
            $.post('backend/house_handler.php', {action:'delete', house_id:id, csrf_token:token}, function(res){
                if (res.status === 'success') {
                    Swal.fire('ลบสำเร็จ!', res.message, 'success');
                    loadTable(currentPage);
                    loadFormData(); 
                } else {
                    Swal.fire('ผิดพลาด', res.message, 'error');
                }
            }, 'json');
        }
    });
}