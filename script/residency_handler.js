function escapeHtml(text) {
    if (!text) return text;
    return String(text).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
}

let currentPage = 1;
const itemsPerPage = 10;

$(document).ready(function() {
    loadHistory(currentPage);
    loadFormData();
    const urlParams = new URLSearchParams(window.location.search);
    const autoHouseId = urlParams.get('auto_house_id');
    if (autoHouseId) { setTimeout(() => { openMoveInModal(); $('#house_select').val(autoHouseId).trigger('change'); }, 800); }
    $('#searchInput').on('input', function() { currentPage = 1; loadHistory(currentPage, $(this).val()); });
    $('#house_select').change(function() {
        let houseId = $(this).val();
        if (houseId) {
            $.ajax({
                url: 'backend/residency_handler.php', method: 'POST', data: { action: 'get_house_details', house_id: houseId }, dataType: 'json',
                success: function(res) {
                    $('#start_elec').val(res.last_elec); $('#start_water').val(res.last_water);
                    if(res.elec_meter_id) $('#elec_select').val(res.elec_meter_id);
                    if(res.water_meter_id) $('#water_select').val(res.water_meter_id);
                }
            });
        } else { $('#start_elec').val(0); $('#start_water').val(0); $('#elec_select').val(""); $('#water_select').val(""); }
    });
});

function loadHistory(page, search = '') {
    currentPage = page;
    if(search === '') search = $('#searchInput').val();
    $.ajax({
        url: 'backend/residency_handler.php', 
        method: 'POST', 
        data: { action: 'read', page: page, limit: itemsPerPage, search: search }, 
        dataType: 'json',
        success: function(res) {
            if(res.status === 'error') { console.error(res.message); return; }
            let rows = '';
            if (res.data.length > 0) {
                res.data.forEach(r => {
                    let safeName = escapeHtml(r.fullname);
                    let safeHouse = escapeHtml(r.house_name);
                    let safeElec = escapeHtml(r.elec_serial || '-');
                    let safeWater = escapeHtml(r.water_serial || '-');

                    let status = r.move_out_date ? 
                        `<span class="badge bg-secondary">ย้ายออกแล้ว (${r.move_out_date})</span>` : 
                        `<span class="badge bg-success">กำลังพักอาศัย</span>`;
                    
                    let moveOutBtn = r.move_out_date ? '' : `<button class="btn btn-warning btn-sm me-1" onclick="openMoveOutModal(${r.history_id})" title="แจ้งย้ายออก"><i class="fas fa-sign-out-alt"></i></button>`;
                    let deleteBtn = `<button class="btn btn-danger btn-sm" onclick="deleteHistory(${r.history_id})" title="ลบข้อมูล"><i class="fas fa-trash"></i></button>`;
                    
                    rows += `<tr>
                        <td>${safeName}</td>
                        <td>${safeHouse}</td>
                        <td><small class="text-muted"><i class="fas fa-bolt"></i> ไฟ:</small> ${safeElec}<br><small class="text-muted"><i class="fas fa-tint"></i> น้ำ:</small> ${safeWater}</td>
                        <td>${r.move_in_date}</td>
                        <td>${status}</td>
                        <td class="text-center">${moveOutBtn} ${deleteBtn}</td>
                    </tr>`;
                });
            } else { rows = '<tr><td colspan="6" class="text-center text-muted">ไม่พบข้อมูล</td></tr>'; }
            $('#historyTable tbody').html(rows);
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

    html += `<li class="page-item ${current === 1 ? 'disabled' : ''}"><button class="page-link" onclick="loadHistory(${current - 1})">ก่อนหน้า</button></li>`;
    for (let i = 1; i <= total; i++) {
        if (i === 1 || i === total || (i >= current - 1 && i <= current + 1)) {
            let active = (i === current) ? 'active' : '';
            html += `<li class="page-item ${active}"><button class="page-link" onclick="loadHistory(${i})">${i}</button></li>`;
        } else if (i === current - 2 || i === current + 2) {
             html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
        }
    }
    html += `<li class="page-item ${current === total || total === 0 ? 'disabled' : ''}"><button class="page-link" onclick="loadHistory(${current + 1})">ถัดไป</button></li>`;
    $('#paginationControls').html(html);
}

function loadFormData() {
    $.ajax({
        url: 'backend/residency_handler.php', method: 'POST', data: { action: 'get_form_data' }, dataType: 'json',
        success: function(res) {
            let pOpt = '<option value="">-- เลือกผู้พัก --</option>';
            res.people.forEach(p => pOpt += `<option value="${p.person_id}">${p.name}</option>`);
            $('#person_select').html(pOpt);

            let hOpt = '<option value="">-- เลือกบ้าน --</option>';
            res.houses.forEach(h => hOpt += `<option value="${h.house_id}">${h.house_name}</option>`);
            $('#house_select').html(hOpt);

            let eOpt = '<option value="">-- ไม่ระบุ --</option>';
            res.elecMeters.forEach(e => eOpt += `<option value="${e.meter_id}">${e.meter_serial}</option>`);
            $('#elec_select').html(eOpt);

            let wOpt = '<option value="">-- ไม่ระบุ --</option>';
            res.waterMeters.forEach(w => wOpt += `<option value="${w.meter_id}">${w.meter_serial}</option>`);
            $('#water_select').html(wOpt);
        }
    });
}

function openMoveInModal() {
    $('#moveInForm')[0].reset();
    let today = new Date().toISOString().split('T')[0];
    $('input[name="move_in_date"]').val(today);
    $('#moveInModal').modal('show');
}

function openMoveOutModal(historyId) {
    $('#out_history_id').val(historyId);
    $('#moveOutForm')[0].reset();
    let today = new Date().toISOString().split('T')[0];
    $('#move_out_date').val(today);
    
    $('#hint_elec').html('<span class="text-muted">กำลังโหลด...</span>');
    $('#hint_water').html('<span class="text-muted">กำลังโหลด...</span>');
    
    $.ajax({
        url: 'backend/residency_handler.php',
        method: 'POST',
        data: { action: 'get_latest_reading_for_moveout', history_id: historyId },
        dataType: 'json',
        success: function(res) {
            if(res.status === 'success') {
                $('#chk_start_elec').val(res.latest_elec);
                $('#chk_start_water').val(res.latest_water);
                $('#hint_elec').html(`เลขล่าสุด: ${res.latest_elec}`);
                $('#hint_water').html(`เลขล่าสุด: ${res.latest_water}`);
            }
        }
    });
    $('#moveOutModal').modal('show');
}

function saveMoveIn() {
    if(!$('#house_select').val() || !$('#person_select').val()) {
        Swal.fire('แจ้งเตือน', 'กรุณาเลือกบ้านและคน', 'warning');
        return;
    }
    $.ajax({
        url: 'backend/residency_handler.php', method: 'POST', data: $('#moveInForm').serialize(), dataType: 'json',
        success: function(res) {
            if(res.status == 'success') {
                $('#moveInModal').modal('hide');
                loadHistory(currentPage);
                
                const url = new URL(window.location);
                if (url.searchParams.has('auto_house_id')) {
                    url.searchParams.delete('auto_house_id');
                    window.history.replaceState({}, document.title, url);
                }

                Swal.fire('สำเร็จ', res.message, 'success');
            } else { Swal.fire('ผิดพลาด', res.message, 'error'); }
        }
    });
}

function saveMoveOut() {
    let finalElec = parseFloat($('#final_elec').val()) || 0;
    let minElec = parseFloat($('#chk_start_elec').val()) || 0;
    if(finalElec < minElec) { Swal.fire('เตือน', 'เลขมิเตอร์ไฟต้องไม่ต่ำกว่าเดิม', 'warning'); return; }

    $.ajax({
        url: 'backend/residency_handler.php', method: 'POST', data: $('#moveOutForm').serialize(), dataType: 'json',
        success: function(res) {
            if(res.status == 'success') {
                $('#moveOutModal').modal('hide');
                loadHistory(currentPage);
                Swal.fire('สำเร็จ', res.message, 'success');
            } else { Swal.fire('ผิดพลาด', res.message, 'error'); }
        }
    });
}

function deleteHistory(id) {
    Swal.fire({
        title: 'ยืนยันการลบ?',
        text: "หากลบแล้วข้อมูลจะหายไป (ลบได้เฉพาะรายการที่ยังไม่มีการจดมิเตอร์)",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        confirmButtonText: 'ลบเลย',
        cancelButtonText: 'ยกเลิก'
    }).then((result) => {
        if (result.isConfirmed) {
            // [FIXED] เพิ่ม csrf_token
            let token = $('input[name="csrf_token"]').val();
            $.post('backend/residency_handler.php', { 
                action: 'delete', 
                history_id: id,
                csrf_token: token 
            }, function(res) {
                if (res.status === 'success') {
                    Swal.fire('เรียบร้อย', res.message, 'success');
                    loadHistory(currentPage);
                } else {
                    Swal.fire('ไม่ได้', res.message, 'error');
                }
            }, 'json');
        }
    });
}