function escapeHtml(text) {
    if (!text) return text;
    return String(text).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
}

$(document).ready(function() {
    loadAdminTable();
    $('#searchInput').on('input', function() { loadAdminTable(); });
});

function loadAdminTable() {
    let search = $('#searchInput').val();
    $.ajax({
        url: 'backend/admin_handler.php', 
        method: 'POST', 
        data: { action: 'read', search: search }, 
        dataType: 'json',
        success: function(res) {
            if (res.status === 'error') return;
            let rows = '';
            if (res.data.length > 0) {
                res.data.forEach(u => {
                    let roleBadge = u.role === 'admin' 
                        ? '<span class="badge bg-danger">Admin</span>' 
                        : '<span class="badge bg-info text-dark">Staff</span>';
                    
                    let safeUser = escapeHtml(u.username);

                    rows += `<tr>
                        <td><span class="fw-bold text-primary">${safeUser}</span></td>
                        <td>${roleBadge}</td>
                        <td>${u.created_at}</td>
                        <td class="text-center">
                            <button class="btn btn-warning btn-sm" onclick="editAdmin(${u.admin_id}, '${safeUser}', '${u.role}')"><i class="fas fa-edit"></i></button>
                            <button class="btn btn-danger btn-sm" onclick="deleteAdmin(${u.admin_id})"><i class="fas fa-trash"></i></button>
                        </td>
                    </tr>`;
                });
            } else {
                rows = '<tr><td colspan="4" class="text-center text-muted">ไม่พบข้อมูล</td></tr>';
            }
            $('#adminTable tbody').html(rows);
        }
    });
}

function openAdminModal() {
    $('#adminForm')[0].reset();
    $('#form_action').val('create');
    $('#admin_id').val('');
    $('#modalTitle').text('เพิ่มเจ้าหน้าที่ใหม่');
    
    $('#password').attr('required', true);
    $('#req_pass').show();
    $('#pass_hint').addClass('d-none');
    
    $('#adminModal').modal('show');
}

function editAdmin(id, user, role) {
    $('#admin_id').val(id);
    $('#username').val(user);
    $('#role').val(role);
    $('#password').val(''); 
    
    $('#form_action').val('update');
    $('#modalTitle').text('แก้ไขข้อมูลเจ้าหน้าที่');

    $('#password').removeAttr('required');
    $('#req_pass').hide();
    $('#pass_hint').removeClass('d-none');
    
    $('#adminModal').modal('show');
}

function saveAdmin() {
    if(!$('#username').val()) {
        Swal.fire('เตือน', 'กรุณากรอก Username', 'warning');
        return;
    }
    if($('#form_action').val() === 'create' && !$('#password').val()) {
        Swal.fire('เตือน', 'กรุณากำหนดรหัสผ่าน', 'warning');
        return;
    }

    $.ajax({
        url: 'backend/admin_handler.php', 
        method: 'POST', 
        data: $('#adminForm').serialize(), 
        dataType: 'json',
        success: function(res) {
            if(res.status === 'success') {
                Swal.fire('สำเร็จ', res.message, 'success');
                $('#adminModal').modal('hide');
                loadAdminTable();
            } else {
                Swal.fire('ผิดพลาด', res.message, 'error');
            }
        }
    });
}

function deleteAdmin(id) {
    Swal.fire({
        title: 'ยืนยันการลบ?',
        text: "ผู้ใช้งานนี้จะไม่สามารถเข้าสู่ระบบได้อีก",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        confirmButtonText: 'ลบเลย'
    }).then((result) => {
        if(result.isConfirmed) {
            let token = $('input[name="csrf_token"]').val();
            $.post('backend/admin_handler.php', { action: 'delete', admin_id: id, csrf_token: token }, function(res) {
                if(res.status === 'success') {
                    Swal.fire('เรียบร้อย', res.message, 'success');
                    loadAdminTable();
                } else {
                    Swal.fire('ผิดพลาด', res.message, 'error');
                }
            }, 'json');
        }
    });
}

function togglePass() {
    let field = $('#password');
    let icon = $('#icon_eye');
    if (field.attr('type') === 'password') {
        field.attr('type', 'text');
        icon.removeClass('fa-eye').addClass('fa-eye-slash');
    } else {
        field.attr('type', 'password');
        icon.removeClass('fa-eye-slash').addClass('fa-eye');
    }
}