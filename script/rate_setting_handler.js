const thMonthNames = ["", "มกราคม", "กุมภาพันธ์", "มีนาคม", "เมษายน", "พฤษภาคม", "มิถุนายน", "กรกฎาคม", "สิงหาคม", "กันยายน", "ตุลาคม", "พฤศจิกายน", "ธันวาคม"];

function escapeHtml(text) {
    if (!text) return text;
    return String(text).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
}

$(document).ready(function(){ 
    loadLocations(); 
    loadRates();     
});

function loadLocations() {
    $.ajax({
        url: 'backend/rate_setting_handler.php', 
        method: 'POST', 
        data: { action: 'get_locations' }, 
        dataType: 'json',
        success: function(data){
            let opts = '<option value="">-- เลือกโซน --</option>';
            data.forEach(item => {
                // [SECURE]
                let safeName = escapeHtml(item.location_name);
                opts += `<option value="${item.location_id}">${safeName}</option>`;
            });
            $('#location_select').html(opts);
        }
    });
}

function loadRates() {
    $.ajax({
        url: 'backend/rate_setting_handler.php', 
        method: 'POST', 
        data: { action: 'read' }, 
        dataType: 'json',
        success: function(data){
            let rows = '';
            if(data.length > 0){
                data.forEach(r => {
                    let mName = thMonthNames[r.bill_month] || r.bill_month;
                    
                    // [SECURE]
                    let safeLoc = escapeHtml(r.location_name);

                    rows += `<tr>
                        <td><span class="badge bg-info text-dark">${safeLoc}</span></td>
                        <td>${mName} ${r.bill_year}</td>
                        <td class="text-end text-danger fw-bold">${r.elec_rate}</td>
                        <td class="text-end text-primary fw-bold">${r.water_rate}</td>
                        <td class="text-center"><small>${r.updated_at || '-'}</small></td>
                    </tr>`;
                });
            } else {
                rows = '<tr><td colspan="5" class="text-center text-muted">ยังไม่มีการกำหนดราคา</td></tr>';
            }
            $('#rateTable tbody').html(rows);
        }
    });
}

function saveRate() {
    if(!$('#location_select').val()) {
        Swal.fire('แจ้งเตือน', 'กรุณาเลือกโซนที่พัก', 'warning');
        return;
    }
    if(!$('input[name="elec_rate"]').val() || !$('input[name="water_rate"]').val()) {
        Swal.fire('แจ้งเตือน', 'กรุณากรอกราคาให้ครบถ้วน', 'warning');
        return;
    }

    $.ajax({
        url: 'backend/rate_setting_handler.php', 
        method: 'POST', 
        data: $('#rateForm').serialize(), 
        dataType: 'json',
        success: function(res){
            if(res.status === 'success'){ 
                Swal.fire('สำเร็จ', res.message, 'success'); 
                loadRates(); 
            } else { 
                Swal.fire('Error', res.message, 'error'); 
            }
        },
        error: function() {
            Swal.fire('Error', 'ไม่สามารถเชื่อมต่อ Server ได้', 'error');
        }
    });
}