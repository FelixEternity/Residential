function escapeHtml(text) {
    if (!text) return text;
    return String(text).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
}

$(document).ready(function() {
    loadDashboardData();
});

function loadDashboardData() {
    $.ajax({
        url: 'backend/dashboard_handler.php', type: 'POST', dataType: 'json', data: { action: 'get_stats' },
        success: function(response) {
            if (response.status === 'success') {
                $('#stat_total_houses').text(response.stats.total_houses);
                $('#stat_occupied').text(response.stats.occupied);
                $('#stat_vacant').text(response.stats.vacant);
                $('#stat_people').text(response.stats.people);

                if (response.chart) { renderChart(response.chart); }

                let recentHtml = '';
                if (response.recent_movein && response.recent_movein.length > 0) {
                    response.recent_movein.forEach(item => {
                        // [SECURE]
                        let safeHouse = escapeHtml(item.house_name);
                        let safeName = escapeHtml(item.person_fname) + ' ' + escapeHtml(item.person_lname);
                        
                        recentHtml += `
                            <li class="list-group-item">
                                <div class="d-flex justify-content-between">
                                    <span><strong>${safeHouse}</strong></span>
                                    <small class="text-muted">${item.move_in_date}</small>
                                </div>
                                <div class="text-secondary" style="font-size: 0.9rem;">${safeName}</div>
                            </li>`;
                    });
                } else { recentHtml = '<li class="list-group-item text-center text-muted">ไม่มีข้อมูลการย้ายเข้า</li>'; }
                $('#recent_list').html(recentHtml);
            } else { console.error("Server Error:", response.message); }
        },
        error: function(xhr, status, error) { console.error("AJAX Error:", status, error); }
    });
}function escapeHtml(text) {
    if (!text) return text;
    return String(text).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
}

$(document).ready(function() {
    loadDashboardData();
});

function loadDashboardData() {
    $.ajax({
        url: 'backend/dashboard_handler.php', type: 'POST', dataType: 'json', data: { action: 'get_stats' },
        success: function(response) {
            if (response.status === 'success') {
                $('#stat_total_houses').text(response.stats.total_houses);
                $('#stat_occupied').text(response.stats.occupied);
                $('#stat_vacant').text(response.stats.vacant);
                $('#stat_people').text(response.stats.people);

                if (response.chart) { renderChart(response.chart); }

                let recentHtml = '';
                if (response.recent_movein && response.recent_movein.length > 0) {
                    response.recent_movein.forEach(item => {
                        let safeHouse = escapeHtml(item.house_name);
                        let safeName = escapeHtml(item.person_fname) + ' ' + escapeHtml(item.person_lname);
                        
                        recentHtml += `
                            <li class="list-group-item">
                                <div class="d-flex justify-content-between">
                                    <span><strong>${safeHouse}</strong></span>
                                    <small class="text-muted">${item.move_in_date}</small>
                                </div>
                                <div class="text-secondary" style="font-size: 0.9rem;">${safeName}</div>
                            </li>`;
                    });
                } else { recentHtml = '<li class="list-group-item text-center text-muted">ไม่มีข้อมูลการย้ายเข้า</li>'; }
                $('#recent_list').html(recentHtml);
            } else { console.error("Server Error:", response.message); }
        },
        error: function(xhr, status, error) { console.error("AJAX Error:", status, error); }
    });
}

function renderChart(chartData) {
    const ctx = document.getElementById('usageChart').getContext('2d');
    
    // เตรียมข้อมูลแกน X (เดือน) - ดึงจาก Electric Chart เป็นหลัก (สมมติว่ามีข้อมูลเท่ากัน หรือใช้ Union ใน SQL จะดีสุด แต่เอาแบบง่ายก่อน)
    let labels = chartData.electric.map(item => item.month_label);
    let elecData = chartData.electric.map(item => item.total_usage);
    let waterData = chartData.water.map(item => item.total_usage);

    new Chart(ctx, {
        type: 'line', // หรือ 'bar'
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'ไฟฟ้า (หน่วย)',
                    data: elecData,
                    borderColor: '#f6c23e', // สีเหลือง
                    backgroundColor: 'rgba(246, 194, 62, 0.1)',
                    tension: 0.3,
                    fill: true
                },
                {
                    label: 'น้ำประปา (หน่วย)',
                    data: waterData,
                    borderColor: '#36b9cc', // สีฟ้า
                    backgroundColor: 'rgba(54, 185, 204, 0.1)',
                    tension: 0.3,
                    fill: true
                }
            ]
        },
        options: {
            responsive: true,
            scales: {
                y: {
                    beginAtZero: true
                }
            },
            plugins: {
                legend: {
                    position: 'top',
                }
            }
        }
    });
}