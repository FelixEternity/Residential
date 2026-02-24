function escapeHtml(text) {
    if (!text) return text;
    return String(text).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
}

let currentPage = 1;
const itemsPerPage = 10;
let allMeters = []; 

$(document).ready(function() {
    loadPersonTable(1);
    loadPositions();
    loadHouses();
    loadMeterData(); 
    $('#searchInput').on('input', function() { currentPage = 1; loadPersonTable(1); });
    $('#personForm').on('keypress', 'input, select', function(e) { if (e.which == 13) { e.preventDefault(); savePerson(); } });
    $('#house_id').change(function() { let hid = $(this).val(); renderMeterOptions(hid); });
});

function loadPersonTable(page) {
    currentPage = page;
    let search = $('#searchInput').val();
    $.ajax({
        url: 'backend/person_handler.php', 
        method: 'POST', 
        data: { action: 'read', page: page, limit: itemsPerPage, search: search }, 
        dataType: 'json',
        success: function(res) {
            if (res.status === 'error') return;
            let rows = '';
            if (res.data && res.data.length > 0) {
                res.data.forEach(item => {
                    // [SECURE]
                    let safeName = escapeHtml(item.person_fname) + ' ' + escapeHtml(item.person_lname);
                    let safePos = escapeHtml(item.position_name || '-');
                    let safeHouse = item.house_name ? escapeHtml(item.house_name) : '';
                    let houseInfo = safeHouse ? `<span class="text-success"><i class="fas fa-home"></i> ${safeHouse}</span>` : `<span class="text-muted small">- ยังไม่มีบ้าน -</span>`;

                    rows += `<tr>
                        <td>${safeName}</td>
                        <td><span class="badge bg-info text-dark">${safePos}</span></td>
                        <td>${houseInfo}</td>
                        <td class="text-center">
                            <button class="btn btn-warning btn-sm btn-edit-person" data-id="${item.person_id}" data-fname="${escapeHtml(item.person_fname)}" data-lname="${escapeHtml(item.person_lname)}" data-pos="${item.position_id}" data-house="${item.house_id || ''}"> <i class="fas fa-edit"></i> แก้ไข</button>
                            <button class="btn btn-danger btn-sm" onclick="deletePerson(${item.person_id})"><i class="fas fa-trash"></i> ลบ</button>
                        </td>
                    </tr>`;
                });
            } else { rows = '<tr><td colspan="4" class="text-center text-muted">ไม่พบข้อมูล</td></tr>'; }
            $('#personTable tbody').html(rows);
            // Handle Edit Click
            $('.btn-edit-person').off('click').on('click', function() {
                editPerson($(this).data('id'), $(this).data('fname'), $(this).data('lname'), $(this).data('pos'), $(this).data('house'));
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

    html += `<li class="page-item ${current === 1 ? 'disabled' : ''}"><button class="page-link" onclick="loadPersonTable(${current - 1})">ก่อนหน้า</button></li>`;
    for (let i = 1; i <= total; i++) {
        if (i === 1 || i === total || (i >= current - 1 && i <= current + 1)) {
            html += `<li class="page-item ${i === current ? 'active' : ''}"><button class="page-link" onclick="loadPersonTable(${i})">${i}</button></li>`;
        } else if (i === current - 2 || i === current + 2) {
             html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
        }
    }
    html += `<li class="page-item ${current === total || total === 0 ? 'disabled' : ''}"><button class="page-link" onclick="loadPersonTable(${current + 1})">ถัดไป</button></li>`;
    $('#paginationControls').html(html);
}

function loadPositions() {
    $.ajax({
        url: 'backend/person_handler.php', 
        method: 'POST', 
        data: { action: 'get_positions' }, 
        dataType: 'json',
        success: function(data) {
            let opts = '<option value="">-- เลือกตำแหน่ง --</option>';
            data.forEach(p => {
                opts += `<option value="${p.position_id}">${p.position_name}</option>`;
            });
            $('#position_id').html(opts);
        }
    });
}

function loadHouses() {
    $.ajax({
        url: 'backend/person_handler.php', 
        method: 'POST', 
        data: { action: 'get_houses' }, 
        dataType: 'json',
        success: function(data) {
            let opts = '<option value="">-- ไม่ระบุ / ย้ายออก --</option>';
            data.forEach(h => {
                opts += `<option value="${h.house_id}">${h.house_name}</option>`;
            });
            $('#house_id').html(opts);
        }
    });
}

function loadMeterData() {
    $.post('backend/house_handler.php', {action:'get_form_data'}, function(res){
        if(res.meters) {
            allMeters = res.meters;
        }
    }, 'json');
}

function renderMeterOptions(houseId) {
    if (!houseId) {
        $('#meter_selection_area').addClass('d-none');
        return;
    }
    $('#meter_selection_area').removeClass('d-none');

    let elecOpts = '<option value="">-- ไม่ระบุ --</option>';
    let waterOpts = '<option value="">-- ไม่ระบุ --</option>';

    allMeters.forEach(m => {
        let isAvailable = (m.house_id == null) || (m.house_id == houseId);
        let isBelongToHouse = (m.house_id == houseId);

        if (isAvailable) {
            let selected = isBelongToHouse ? 'selected' : '';
            if (m.meter_type === 'electric') {
                elecOpts += `<option value="${m.meter_id}" ${selected}>${m.meter_serial}</option>`;
            } else if (m.meter_type === 'water') {
                waterOpts += `<option value="${m.meter_id}" ${selected}>${m.meter_serial}</option>`;
            }
        }
    });

    $('#elec_meter_id').html(elecOpts);
    $('#water_meter_id').html(waterOpts);
}

function openPersonModal() {
    $('#personForm')[0].reset();
    $('#form_action').val('create');
    $('#person_id').val('');
    $('#modalTitle').text('เพิ่มข้อมูลผู้อยู่อาศัย');
    $('#meter_selection_area').addClass('d-none');
    $('#personModal').modal('show');
    setTimeout(() => $('#person_fname').focus(), 500);
}

function editPerson(id, fname, lname, posId, houseId) {
    $('#person_id').val(id);
    $('#person_fname').val(fname);
    $('#person_lname').val(lname);
    $('#position_id').val(posId);
    $('#house_id').val(houseId); 
    $('#form_action').val('update');
    $('#modalTitle').text('แก้ไขข้อมูลผู้อยู่อาศัย');
    renderMeterOptions(houseId);
    $('#personModal').modal('show');
}

function savePerson() {
    if(!$('#person_fname').val() || !$('#person_lname').val() || !$('#position_id').val()) {
        Swal.fire('แจ้งเตือน', 'กรุณากรอกข้อมูลให้ครบถ้วน', 'warning');
        return;
    }

    $.ajax({
        url: 'backend/person_handler.php', 
        method: 'POST', 
        data: $('#personForm').serialize(), 
        dataType: 'json',
        success: function(res) {
            if(res.status === 'success') {
                Swal.fire('สำเร็จ', res.message, 'success');
                $('#personModal').modal('hide');
                loadPersonTable(currentPage);
                loadMeterData(); 
            } else {
                Swal.fire('ผิดพลาด', res.message, 'error');
            }
        }
    });
}

function deletePerson(id) {
    Swal.fire({
        title: 'ยืนยันการลบ?',
        text: "สถานะจะถูกเปลี่ยนเป็น 'ไม่ใช้งาน' ในระบบ",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        confirmButtonText: 'ใช่, ลบเลย!',
        cancelButtonText: 'ยกเลิก'
    }).then((result) => {
        if(result.isConfirmed) {
            // [FIXED] เพิ่ม csrf_token
            let token = $('input[name="csrf_token"]').val();
            $.post('backend/person_handler.php', { action: 'delete', person_id: id, csrf_token: token }, function(res) {
                if(res.status === 'success') {
                    Swal.fire('ลบสำเร็จ', res.message, 'success');
                    loadPersonTable(currentPage);
                } else {
                    Swal.fire('ผิดพลาด', res.message, 'error');
                }
            }, 'json');
        }
    });
}