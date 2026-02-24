function escapeHtml(text) {
    if (!text) return text;
    return String(text).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
}

let currentPage = 1;
const itemsPerPage = 10;

$(document).ready(function() {
    loadPositionTable(1);
    $('#searchInput').on('input', function() { currentPage = 1; loadPositionTable(1); });
    $('#positionForm').on('keypress', 'input', function(e) { if (e.which == 13) { e.preventDefault(); savePosition(); } });
});

function loadPositionTable(page) {
    currentPage = page;
    let search = $('#searchInput').val();
    $.ajax({
        url: 'backend/position_handler.php', 
        method: 'POST', 
        data: { action: 'read', page: page, limit: itemsPerPage, search: search }, 
        dataType: 'json',
        success: function(res) {
            if (res.status === 'error') return;
            let rows = '';
            if (res.data && res.data.length > 0) {
                res.data.forEach(item => {
                    // [SECURE]
                    let safeName = escapeHtml(item.position_name);
                    let countBadge = item.person_count > 0 ? `<span class="badge bg-info text-dark">${item.person_count} คน</span>` : `<span class="badge bg-secondary">0 คน</span>`;
                    rows += `<tr>
                        <td class="text-center text-muted small">${item.position_id}</td>
                        <td class="fw-bold">${safeName}</td>
                        <td class="text-center">${countBadge}</td>
                        <td class="text-center">
                            <button class="btn btn-warning btn-sm" onclick="editPosition(${item.position_id}, '${safeName}')"><i class="fas fa-edit"></i></button>
                            <button class="btn btn-danger btn-sm" onclick="deletePosition(${item.position_id})"><i class="fas fa-trash"></i></button>
                        </td>
                    </tr>`;
                });
            } else { rows = '<tr><td colspan="4" class="text-center text-muted">ไม่พบข้อมูล</td></tr>'; }
            $('#positionTable tbody').html(rows);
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

    html += `<li class="page-item ${current === 1 ? 'disabled' : ''}"><button class="page-link" onclick="loadPositionTable(${current - 1})">ก่อนหน้า</button></li>`;
    for (let i = 1; i <= total; i++) {
        html += `<li class="page-item ${i === current ? 'active' : ''}"><button class="page-link" onclick="loadPositionTable(${i})">${i}</button></li>`;
    }
    html += `<li class="page-item ${current === total || total === 0 ? 'disabled' : ''}"><button class="page-link" onclick="loadPositionTable(${current + 1})">ถัดไป</button></li>`;
    $('#paginationControls').html(html);
}

function openPositionModal() {
    $('#positionForm')[0].reset();
    $('#form_action').val('create');
    $('#position_id').val('');
    $('#modalTitle').text('เพิ่มตำแหน่งใหม่');
    $('#positionModal').modal('show');
    setTimeout(() => $('#position_name').focus(), 500);
}

function editPosition(id, name) {
    $('#position_id').val(id);
    $('#position_name').val(name);
    $('#form_action').val('update');
    $('#modalTitle').text('แก้ไขตำแหน่ง');
    $('#positionModal').modal('show');
}

function savePosition() {
    if(!$('#position_name').val()) {
        Swal.fire('แจ้งเตือน', 'กรุณากรอกชื่อตำแหน่ง', 'warning');
        return;
    }

    $.ajax({
        url: 'backend/position_handler.php', 
        method: 'POST', 
        data: $('#positionForm').serialize(), 
        dataType: 'json',
        success: function(res) {
            if(res.status === 'success') {
                Swal.fire('สำเร็จ', res.message, 'success');
                $('#positionModal').modal('hide');
                loadPositionTable(currentPage);
            } else {
                Swal.fire('ผิดพลาด', res.message, 'error');
            }
        }
    });
}

function deletePosition(id) {
    Swal.fire({
        title: 'ยืนยันการลบ?',
        text: "หากมีบุคลากรใช้ตำแหน่งนี้อยู่ จะไม่สามารถลบได้",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        confirmButtonText: 'ลบข้อมูล',
        cancelButtonText: 'ยกเลิก'
    }).then((result) => {
        if(result.isConfirmed) {
            // [FIXED] เพิ่ม csrf_token
            let token = $('input[name="csrf_token"]').val();
            $.post('backend/position_handler.php', { action: 'delete', position_id: id, csrf_token: token }, function(res) {
                if(res.status === 'success') {
                    Swal.fire('ลบสำเร็จ', res.message, 'success');
                    loadPositionTable(currentPage);
                } else {
                    Swal.fire('แจ้งเตือน', res.message, 'warning');
                }
            }, 'json');
        }
    });
}