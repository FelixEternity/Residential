function escapeHtml(text) {
    if (!text) return text;
    return String(text).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
}

let currentPage = 1;
const itemsPerPage = 10;

$(document).ready(function() {
    loadMeterTable(currentPage);
    loadHouses();
    $('#searchInput').on('input', function() { currentPage = 1; loadMeterTable(currentPage, $(this).val()); });
});

function loadMeterTable(page, search = '') {
    currentPage = page;
    if(search === '') search = $('#searchInput').val();
    $.ajax({
        url: 'backend/meter_handler.php', 
        method: 'POST', 
        data: { action: 'read', page: page, limit: itemsPerPage, search: search }, 
        dataType: 'json',
        success: function(res) {
            if (res.status === 'error') return;
            let rows = '';
            if (res.data && res.data.length > 0) {
                res.data.forEach(m => {
                    let typeBadge = m.meter_type == 'electric' 
                        ? '<span class="badge bg-warning text-dark"><i class="fas fa-bolt"></i> ไฟฟ้า</span>' 
                        : '<span class="badge bg-primary"><i class="fas fa-tint"></i> น้ำ</span>';
                    
                    // [SECURE]
                    let safeSerial = escapeHtml(m.meter_serial);
                    let safeHouse = m.house_name ? escapeHtml(m.house_name) : '';
                    let houseText = safeHouse 
                        ? `<span class="text-success fw-bold"><i class="fas fa-home"></i> ${safeHouse}</span>`
                        : '<span class="text-muted small">- ยังไม่ระบุ -</span>';

                    rows += `<tr>
                        <td>${safeSerial}</td>
                        <td>${typeBadge}</td>
                        <td>${houseText}</td>
                        <td class="text-center">
                            <button class="btn btn-sm btn-info" onclick="editMeter(${m.meter_id}, '${safeSerial}', '${m.meter_type}', '${m.house_id || ''}')"><i class="fas fa-edit"></i> แก้ไข</button>
                            <button class="btn btn-sm btn-danger" onclick="deleteMeter(${m.meter_id})"><i class="fas fa-trash"></i> ลบ</button>
                        </td>
                    </tr>`;
                });
            } else { rows = '<tr><td colspan="4" class="text-center text-muted">ไม่พบข้อมูล</td></tr>'; }
            $('#meterTable tbody').html(rows);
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

    html += `<li class="page-item ${current === 1 ? 'disabled' : ''}"><button class="page-link" onclick="loadMeterTable(${current - 1})">ก่อนหน้า</button></li>`;
    for (let i = 1; i <= total; i++) {
        if (i === 1 || i === total || (i >= current - 1 && i <= current + 1)) {
            let active = (i === current) ? 'active' : '';
            html += `<li class="page-item ${active}"><button class="page-link" onclick="loadMeterTable(${i})">${i}</button></li>`;
        } else if (i === current - 2 || i === current + 2) {
             html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
        }
    }
    html += `<li class="page-item ${current === total || total === 0 ? 'disabled' : ''}"><button class="page-link" onclick="loadMeterTable(${current + 1})">ถัดไป</button></li>`;
    $('#paginationControls').html(html);
}

function loadHouses() {
    $.ajax({
        url: 'backend/meter_handler.php', 
        method: 'POST', 
        data: { action: 'get_houses' }, 
        dataType: 'json',
        success: function(res) {
            let hOps = '<option value="">-- ไม่ระบุ (ยังไม่ติดตั้ง) --</option>';
            if(res.houses) {
                res.houses.forEach(h => hOps += `<option value="${h.house_id}">${h.house_name}</option>`);
            }
            $('#house_id').html(hOps);
        },
        error: function() {
            $('#house_id').html('<option value="">Error Loading</option>');
        }
    });
}

function openMeterModal() {
    $('#meterForm')[0].reset(); 
    $('#meter_action').val('create'); 
    $('#meterModal').modal('show');
}

function editMeter(id, serial, mType, houseId) {
    $('#meter_id').val(id); 
    $('#meter_serial').val(serial); 
    $('#meter_type').val(mType); 
    $('#house_id').val(houseId); 
    
    $('#meter_action').val('update'); 
    $('#meterModal').modal('show');
}

function saveMeter() {
    if(!$('#meterForm')[0].checkValidity()) {
        $('#meterForm')[0].reportValidity();
        return;
    }
    $.ajax({
        url: 'backend/meter_handler.php', method: 'POST', data: $('#meterForm').serialize(), dataType: 'json',
        success: function(res) {
            if(res.status == 'success') { 
                $('#meterModal').modal('hide'); 
                loadMeterTable(currentPage); 
                Swal.fire('สำเร็จ', 'บันทึกข้อมูลเรียบร้อย', 'success'); 
            } else { 
                Swal.fire('ผิดพลาด', res.message, 'error'); 
            }
        }
    });
}

function deleteMeter(id) {
    Swal.fire({ title: 'ยืนยันการลบ?', icon: 'warning', showCancelButton: true, confirmButtonText: 'ลบ', cancelButtonText: 'ยกเลิก' }).then((r) => {
        if(r.isConfirmed) {
            let token = $('input[name="csrf_token"]').val();
            $.post('backend/meter_handler.php', {action:'delete', meter_id:id, csrf_token:token}, (res) => {
                if (res.status === 'success') {
                    loadMeterTable(currentPage); 
                    Swal.fire('สำเร็จ','ลบข้อมูลเรียบร้อย','success'); 
                } else {
                    Swal.fire('ผิดพลาด', res.message || 'เกิดข้อผิดพลาดในการลบ', 'error');
                }
            }, 'json');
        }
    });
}