function escapeHtml(text) {
    if (!text) return text;
    return String(text).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
}

let currentPage = 1;
const itemsPerPage = 10;

$(document).ready(function() {
    loadLocationTable(1);
    $('#searchInput').on('input', function() { currentPage = 1; loadLocationTable(1); });
    $('#locationForm').on('keypress', 'input', function(e) { if (e.which == 13) { e.preventDefault(); saveLocation(); } });
});

function loadLocationTable(page) {
    currentPage = page;
    let search = $('#searchInput').val();
    $.ajax({
        url: 'backend/location_handler.php', 
        method: 'POST', 
        data: { action: 'read', page: page, limit: itemsPerPage, search: search }, 
        dataType: 'json',
        success: function(res) {
            if (res.status === 'error') { console.error(res.message); return; }
            let rows = '';
            if (res.data && res.data.length > 0) {
                res.data.forEach(item => {
                    let safeName = escapeHtml(item.location_name);
                    rows += `<tr>
                        <td>${safeName}</td>
                        <td class="text-center"><span class="badge bg-secondary">${item.house_count} หลัง</span></td>
                        <td class="text-center">
                            <button class="btn btn-sm btn-warning" onclick="editLocation(${item.location_id}, '${safeName}')"><i class="fas fa-edit"></i> แก้ไข</button>
                            <button class="btn btn-sm btn-danger" onclick="deleteLocation(${item.location_id})"><i class="fas fa-trash"></i> ลบ</button>
                        </td>
                    </tr>`;
                });
            } else { rows = '<tr><td colspan="3" class="text-center text-muted">ไม่พบข้อมูล</td></tr>'; }
            $('#locationTable tbody').html(rows);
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

    html += `<li class="page-item ${current === 1 ? 'disabled' : ''}"><button class="page-link" onclick="loadLocationTable(${current - 1})">ก่อนหน้า</button></li>`;
    for (let i = 1; i <= total; i++) {
        html += `<li class="page-item ${i === current ? 'active' : ''}"><button class="page-link" onclick="loadLocationTable(${i})">${i}</button></li>`;
    }
    html += `<li class="page-item ${current === total || total === 0 ? 'disabled' : ''}"><button class="page-link" onclick="loadLocationTable(${current + 1})">ถัดไป</button></li>`;
    $('#paginationControls').html(html);
}

function openLocationModal() {
    $('#locationForm')[0].reset();
    $('#location_action').val('create');
    $('#location_id').val('');
    $('#modalTitle').text('เพิ่มโซนที่พัก');
    $('#locationModal').modal('show');
    setTimeout(() => $('#location_name').focus(), 500);
}

function editLocation(id, name) {
    $('#location_id').val(id);
    $('#location_name').val(name);
    $('#location_action').val('update');
    $('#modalTitle').text('แก้ไขโซนที่พัก');
    $('#locationModal').modal('show');
}

function saveLocation() {
    if(!$('#location_name').val()) {
        Swal.fire('แจ้งเตือน', 'กรุณากรอกชื่อโซน', 'warning');
        return;
    }

    $.ajax({
        url: 'backend/location_handler.php', 
        method: 'POST', 
        data: $('#locationForm').serialize(), 
        dataType: 'json',
        success: function(res) {
            if(res.status === 'success') {
                $('#locationModal').modal('hide');
                loadLocationTable(currentPage);
                Swal.fire('สำเร็จ', res.message, 'success');
            } else {
                Swal.fire('ผิดพลาด', res.message, 'error');
            }
        }
    });
}

function deleteLocation(id) {
    Swal.fire({
        title: 'ยืนยันการลบ?',
        text: "ข้อมูลนี้จะหายไปจากระบบ (ลบไม่ได้หากมีบ้านใช้งานอยู่)",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        confirmButtonText: 'ลบข้อมูล',
        cancelButtonText: 'ยกเลิก'
    }).then((result) => {
        if(result.isConfirmed) {
            let token = $('input[name="csrf_token"]').val();
            $.post('backend/location_handler.php', { action: 'delete', location_id: id, csrf_token: token }, function(res) {
                if(res.status === 'success') {
                    Swal.fire('ลบสำเร็จ', res.message, 'success');
                    loadLocationTable(currentPage);
                } else {
                    Swal.fire('ลบไม่ได้', res.message, 'error');
                }
            }, 'json');
        }
    });
}