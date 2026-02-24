
function escapeHtml(text) {
    if (!text) return text;
    return String(text).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
}

$(document).ready(function() {
    loadReport();
    $('#select_month, #select_year').change(function() {
        loadReport();
    });
});

function loadReport() {
    let m = $('#select_month').val();
    let y = $('#select_year').val();
    let mText = $('#select_month option:selected').text();
    $('#print_month_year').text(mText + ' ' + y);

    $('#reportTable tbody').html('<tr><td colspan="8" class="text-center py-4 text-muted"><i class="fas fa-spinner fa-spin"></i> กำลังประมวลผล...</td></tr>');

    $.ajax({
        url: 'backend/billing_report_handler.php',
        method: 'POST',
        data: { action: 'get_report', month: m, year: y },
        dataType: 'json',
        success: function(res) {
            if (res.status === 'success') {
                if (res.missing_rates) {
                    $('#lbl_elec_rate, #lbl_water_rate').html('<span class="text-danger">ใช้ราคา Default (7/15)</span>');
                } else {
                    $('#lbl_elec_rate, #lbl_water_rate').html('<span class="text-success">ราคาตามโซน</span>');
                }

                $('#sum_elec').text(res.summary.total_elec);
                $('#sum_water').text(res.summary.total_water);
                $('#sum_total').text(res.summary.grand_total);

                let rows = '';
                if (res.data.length > 0) {
                    res.data.forEach(row => {
                        let e_price = parseFloat(row.elec_price).toLocaleString('th-TH', {minimumFractionDigits: 2});
                        let w_price = parseFloat(row.water_price).toLocaleString('th-TH', {minimumFractionDigits: 2});
                        let total = parseFloat(row.total_price).toLocaleString('th-TH', {minimumFractionDigits: 2});

                        // [SECURE] กรองข้อมูลก่อนแสดงผล
                        let safeLoc = escapeHtml(row.location_name);
                        let safeHouse = escapeHtml(row.house_name);
                        let safeName = escapeHtml(row.fullname);

                        rows += `
                            <tr>
                                <td><span class="badge bg-light text-dark border">${safeLoc}</span></td>
                                <td class="fw-bold">${safeHouse}</td>
                                <td>${safeName}</td>
                                <td class="text-end">${row.elec_units} <br> <small class="text-muted" style="font-size:0.8em">(@${row.elec_rate})</small></td>
                                <td class="text-end text-warning-emphasis fw-bold">${e_price}</td>
                                <td class="text-end">${row.water_units} <br> <small class="text-muted" style="font-size:0.8em">(@${row.water_rate})</small></td>
                                <td class="text-end text-info-emphasis fw-bold">${w_price}</td>
                                <td class="text-end text-success fw-bold bg-success bg-opacity-10">${total}</td>
                            </tr>
                        `;
                    });
                } else {
                    rows = '<tr><td colspan="8" class="text-center text-muted py-4">ไม่พบข้อมูลในเดือนนี้</td></tr>';
                }
                $('#reportTable tbody').html(rows);
            } else {
                Swal.fire('Error', res.message, 'error');
            }
        },
        error: function() {
            Swal.fire('Error', 'ไม่สามารถเชื่อมต่อฐานข้อมูลได้', 'error');
        }
    });
}