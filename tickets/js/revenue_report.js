/**
 * JavaScript for ERP-Style Revenue Report Dashboard
 * HarmonyTix Admin Control Panel
 */

document.addEventListener('DOMContentLoaded', () => {
    // 1. DOM Elements
    const tabRevenueReport = document.querySelector('[data-target="revenueReportSection"]');
    const revenueReportSection = document.getElementById('revenueReportSection');
    
    // Nếu không tìm thấy tab, dừng chạy
    if (!revenueReportSection) return;

    // Filters
    const repGroupBy = document.getElementById('repGroupBy');
    const repStartDate = document.getElementById('repStartDate');
    const repEndDate = document.getElementById('repEndDate');
    const repFilterBrand = document.getElementById('repFilterBrand');
    const repFilterCategory = document.getElementById('repFilterCategory');
    const btnApplyReportFilters = document.getElementById('btnApplyReportFilters');

    // Chart
    let repChart = null;

    // Tables
    const erpReportTableBody = document.getElementById('erpReportTableBody');
    
    // Summaries cells (Row Total)
    const repTotalOrders = document.getElementById('repTotalOrders');
    const repTotalRetail = document.getElementById('repTotalRetail');
    const repTotalWholesale = document.getElementById('repTotalWholesale');
    const repTotalReturn = document.getElementById('repTotalReturn');
    const repTotalDiscount = document.getElementById('repTotalDiscount');
    const repTotalPoints = document.getElementById('repTotalPoints');
    const repTotalRevenue = document.getElementById('repTotalRevenue');
    const repTotalCogs = document.getElementById('repTotalCogs');
    const repTotalProfit = document.getElementById('repTotalProfit');

    // Summaries cells (Row Average)
    const repAvgOrders = document.getElementById('repAvgOrders');
    const repAvgRetail = document.getElementById('repAvgRetail');
    const repAvgWholesale = document.getElementById('repAvgWholesale');
    const repAvgReturn = document.getElementById('repAvgReturn');
    const repAvgDiscount = document.getElementById('repAvgDiscount');
    const repAvgPoints = document.getElementById('repAvgPoints');
    const repAvgRevenue = document.getElementById('repAvgRevenue');
    const repAvgCogs = document.getElementById('repAvgCogs');
    const repAvgProfit = document.getElementById('repAvgProfit');

    // Summaries cells (Row Ratio)
    const repRatioRetail = document.getElementById('repRatioRetail');
    const repRatioWholesale = document.getElementById('repRatioWholesale');
    const repRatioReturn = document.getElementById('repRatioReturn');
    const repRatioDiscount = document.getElementById('repRatioDiscount');
    const repRatioPoints = document.getElementById('repRatioPoints');
    const repRatioRevenue = document.getElementById('repRatioRevenue');
    const repRatioCogs = document.getElementById('repRatioCogs');
    const repRatioProfit = document.getElementById('repRatioProfit');

    // Action Dropdown
    const btnReportActions = document.getElementById('btnReportActions');
    const reportActionsMenu = document.getElementById('reportActionsMenu');
    const btnExportRepExcel = document.getElementById('btnExportRepExcel');
    const btnExportRepChart = document.getElementById('btnExportRepChart');

    // Transaction Details Modal
    const repDetailModal = document.getElementById('repDetailModal');
    const repDetailModalClose = document.getElementById('repDetailModalClose');
    const btnRepDetailModalCloseBtn = document.getElementById('btnRepDetailModalCloseBtn');
    const repDetailModalDay = document.getElementById('repDetailModalDay');
    const repDetailModalTableBody = document.getElementById('repDetailModalTableBody');

    // State Variables
    let reportData = null;

    // 2. Formatting Helpers
    function formatCurrency(amount) {
        if (amount === "") return "-";
        return parseInt(amount).toLocaleString('vi-VN');
    }

    function parseFormattedNumber(val) {
        return parseInt(val.replace(/\./g, '')) || 0;
    }

    // Tự động thiết lập mốc ngày hợp lý: từ 1 tháng trước tới hôm nay
    const today = new Date();
    const lastMonth = new Date();
    lastMonth.setMonth(today.getMonth() - 1);
    
    repEndDate.value = today.toISOString().split('T')[0];
    repStartDate.value = lastMonth.toISOString().split('T')[0];

    // 3. Tab Switching & Dropdown Interaction
    
    // Toggle Thao tác menu
    btnReportActions.addEventListener('click', (e) => {
        e.stopPropagation();
        reportActionsMenu.classList.toggle('active');
    });

    document.addEventListener('click', () => {
        reportActionsMenu.classList.remove('active');
    });

    // 4. Loading Report Data
    
    function loadRevenueReport() {
        btnApplyReportFilters.disabled = true;
        btnApplyReportFilters.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Đang lọc...';

        let url = `api/revenue_report.php?group_by=${repGroupBy.value}`;
        url += `&start_date=${repStartDate.value}`;
        url += `&end_date=${repEndDate.value}`;
        url += `&brand=${repFilterBrand.value}`;
        url += `&category=${repFilterCategory.value}`;

        fetch(url)
        .then(res => res.json())
        .then(resData => {
            btnApplyReportFilters.disabled = false;
            btnApplyReportFilters.innerHTML = '<i class="fa-solid fa-circle-check"></i> Lọc số liệu';
            
            if (resData.status === 'success') {
                reportData = resData.data;
                renderReportTable(reportData);
                renderReportChart(reportData.chart_data);
            } else {
                if (typeof showToast === 'function') showToast(resData.message, 'error');
            }
        })
        .catch(err => {
            btnApplyReportFilters.disabled = false;
            btnApplyReportFilters.innerHTML = '<i class="fa-solid fa-circle-check"></i> Lọc số liệu';
            console.error('Lỗi khi lấy báo cáo doanh thu:', err);
            if (typeof showToast === 'function') showToast('Lỗi tải dữ liệu báo cáo!', 'error');
        });
    }

    // 5. Render Report Table
    function renderReportTable(data) {
        const summaries = data.summaries;
        const tableData = data.table_data;

        // 1. Cập nhật các hàng Tổng/Trung bình/Tỷ lệ cố định trên đầu bảng
        
        // Hàng Tổng
        repTotalOrders.textContent = formatCurrency(summaries.total.success_orders);
        repTotalRetail.textContent = formatCurrency(summaries.total.retail);
        repTotalWholesale.textContent = formatCurrency(summaries.total.wholesale);
        repTotalReturn.textContent = formatCurrency(summaries.total.return_fee);
        repTotalDiscount.textContent = formatCurrency(summaries.total.discount);
        repTotalPoints.textContent = formatCurrency(summaries.total.points);
        repTotalRevenue.textContent = formatCurrency(summaries.total.revenue);
        repTotalCogs.textContent = formatCurrency(summaries.total.cogs);
        repTotalProfit.textContent = formatCurrency(summaries.total.profit);

        // Hàng Trung bình
        repAvgOrders.textContent = summaries.average.success_orders.toLocaleString('vi-VN');
        repAvgRetail.textContent = formatCurrency(summaries.average.retail);
        repAvgWholesale.textContent = formatCurrency(summaries.average.wholesale);
        repAvgReturn.textContent = formatCurrency(summaries.average.return_fee);
        repAvgDiscount.textContent = formatCurrency(summaries.average.discount);
        repAvgPoints.textContent = formatCurrency(summaries.average.points);
        repAvgRevenue.textContent = formatCurrency(summaries.average.revenue);
        repAvgCogs.textContent = formatCurrency(summaries.average.cogs);
        repAvgProfit.textContent = formatCurrency(summaries.average.profit);

        // Hàng Tỷ lệ / Tổng
        repRatioRetail.textContent = summaries.ratio.retail;
        repRatioWholesale.textContent = summaries.ratio.wholesale;
        repRatioReturn.textContent = summaries.ratio.return_fee || '-';
        repRatioDiscount.textContent = summaries.ratio.discount;
        repRatioPoints.textContent = summaries.ratio.points || '-';
        repRatioRevenue.textContent = summaries.ratio.revenue;
        repRatioCogs.textContent = summaries.ratio.cogs;
        repRatioProfit.textContent = summaries.ratio.profit;

        // 2. Render các hàng chi tiết ngày/tuần/tháng bên dưới
        
        // Xóa các hàng cũ (chỉ giữ lại 3 hàng header tổng đầu tiên)
        const oldDetailRows = erpReportTableBody.querySelectorAll('.erp-detail-row');
        oldDetailRows.forEach(row => row.remove());

        tableData.forEach((row, idx) => {
            const tr = document.createElement('tr');
            tr.className = 'erp-detail-row';
            
            // Highlight hàng lẻ/chẵn
            if (idx % 2 === 1) {
                tr.style.background = 'rgba(255, 255, 255, 0.01)';
            }

            tr.innerHTML = `
                <td style="text-align:center; color: var(--color-text-muted);">${idx + 1}</td>
                <td><strong class="clickable-cell-val" data-day="${row.db_date}" data-label="${row.time_label}">${row.time_label}</strong></td>
                <td><span class="clickable-cell-val text-orders" data-day="${row.db_date}" data-label="${row.time_label}">${row.success_orders}</span></td>
                <td><span class="clickable-cell-val text-retail" data-day="${row.db_date}" data-label="${row.time_label}">${formatCurrency(row.retail)}</span></td>
                <td><span class="clickable-cell-val text-wholesale" data-day="${row.db_date}" data-label="${row.time_label}">${formatCurrency(row.wholesale)}</span></td>
                <td style="color:${row.return_fee > 0 ? 'var(--color-red)' : 'inherit'}">${row.return_fee > 0 ? '-' : ''}${formatCurrency(row.return_fee)}</td>
                <td>${formatCurrency(row.discount)}</td>
                <td>${formatCurrency(row.points)}</td>
                <td style="font-weight:600; color: #00e676;">${formatCurrency(row.revenue)}</td>
                <td>${formatCurrency(row.cogs)}</td>
                <td style="font-weight:600; color: var(--color-cyan);">${formatCurrency(row.profit)}</td>
            `;

            // Bắt sự kiện click vào cột ngày hoặc các liên kết số liệu kế toán để xem hóa đơn
            const clickableCells = tr.querySelectorAll('.clickable-cell-val');
            clickableCells.forEach(cell => {
                cell.addEventListener('click', () => {
                    const day = cell.getAttribute('data-day');
                    const label = cell.getAttribute('data-label');
                    openTransactionDetails(day, label);
                });
            });

            erpReportTableBody.appendChild(tr);
        });

        // Bắt sự kiện click drill-down xem chi tiết cho cả 3 hàng tổng hợp trên đầu (nếu muốn)
        const summaryClickables = [repTotalOrders, repTotalRetail, repTotalWholesale];
        summaryClickables.forEach(cell => {
            cell.classList.add('clickable-cell-val');
            // Gán click xem tổng toàn bộ đợt
            cell.onclick = () => {
                openTransactionDetails(repStartDate.value, `Khoảng thời gian lọc`);
            };
        });
    }

    // 6. Render Chart (Stacked Bar + Profit Line + Orders Line)
    function renderReportChart(chartData) {
        const ctx = document.getElementById('revenueReportChart').getContext('2d');
        
        if (repChart) {
            repChart.destroy();
        }

        repChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: chartData.labels,
                datasets: [
                    {
                        label: 'Bán lẻ (đ)',
                        data: chartData.retail,
                        backgroundColor: '#ffa751', // Orange/Yellow
                        borderColor: '#ffa751',
                        stack: 'revenue',
                        borderRadius: 2,
                        yAxisID: 'y1'
                    },
                    {
                        label: 'Bán sỉ (đ)',
                        data: chartData.wholesale,
                        backgroundColor: '#00a852', // Green
                        borderColor: '#00a852',
                        stack: 'revenue',
                        borderRadius: 2,
                        yAxisID: 'y1'
                    },
                    {
                        label: 'Lợi nhuận (đ)',
                        data: chartData.profit,
                        type: 'line',
                        borderColor: '#00f2fe', // Cyan Line
                        backgroundColor: 'transparent',
                        borderWidth: 3,
                        pointBackgroundColor: '#00f2fe',
                        pointBorderColor: '#fff',
                        pointRadius: 4,
                        tension: 0.3,
                        yAxisID: 'y1'
                    },
                    {
                        label: 'Đơn thành công',
                        data: chartData.success_orders,
                        type: 'line',
                        borderColor: '#cc0000', // Red Line
                        backgroundColor: 'transparent',
                        borderWidth: 2,
                        borderDash: [5, 5],
                        pointRadius: 0,
                        yAxisID: 'y2'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: { color: '#ccc', font: { family: 'Plus Jakarta Sans', size: 11 } }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let label = context.dataset.label || '';
                                if (label) label += ': ';
                                if (context.datasetIndex === 3) {
                                    label += context.parsed.y + ' đơn';
                                } else {
                                    label += formatCurrency(context.parsed.y) + ' đ';
                                }
                                return label;
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        stacked: true,
                        grid: { color: 'rgba(255,255,255,0.03)' },
                        ticks: { color: '#888' }
                    },
                    y1: {
                        stacked: true,
                        position: 'left',
                        grid: { color: 'rgba(255,255,255,0.03)' },
                        ticks: {
                            color: '#888',
                            callback: function(value) { return (value / 1000000) + 'tr'; }
                        }
                    },
                    y2: {
                        position: 'right',
                        grid: { drawOnChartArea: false },
                        ticks: { color: '#888', stepSize: 5 }
                    }
                }
            }
        });
    }

    // 7. Transaction Details Modal
    
    function openTransactionDetails(day, label) {
        repDetailModalDay.textContent = label;
        repDetailModalTableBody.innerHTML = '<tr><td colspan="9" style="text-align: center; color: var(--color-text-muted);"><i class="fa-solid fa-spinner fa-spin"></i> Đang truy vấn hóa đơn chi tiết...</td></tr>';
        repDetailModal.classList.add('active');

        fetch(`api/revenue_report.php?action=get_day_details&day=${day}`)
        .then(res => res.json())
        .then(resData => {
            if (resData.status === 'success') {
                renderTransactionDetailTable(resData.data);
            } else {
                repDetailModalTableBody.innerHTML = '<tr><td colspan="9" style="text-align: center; color: var(--color-red);">Không thể tải chi tiết hóa đơn.</td></tr>';
            }
        })
        .catch(err => {
            console.error('Lỗi khi lấy hóa đơn chi tiết:', err);
            repDetailModalTableBody.innerHTML = '<tr><td colspan="9" style="text-align: center; color: var(--color-red);">Lỗi kết nối máy chủ.</td></tr>';
        });
    }

    function renderTransactionDetailTable(orders) {
        repDetailModalTableBody.innerHTML = '';
        
        if (orders.length === 0) {
            repDetailModalTableBody.innerHTML = '<tr><td colspan="9" style="text-align: center; color: var(--color-text-muted);">Không ghi nhận đơn hàng nào trong thời gian này.</td></tr>';
            return;
        }

        orders.forEach(o => {
            const tr = document.createElement('tr');
            
            const typeBadgeClass = o.type === 'Bán sỉ' ? 'badge-success' : 'badge-pending';
            
            tr.innerHTML = `
                <td style="color:var(--color-text-muted); text-align:center;">${o.index}</td>
                <td><strong style="color:var(--color-cyan);">${o.code}</strong></td>
                <td><strong>${o.customer}</strong></td>
                <td><span class="badge ${typeBadgeClass}">${o.type}</span></td>
                <td style="max-width:240px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;" title="${o.items}">${o.items}</td>
                <td style="text-align:right;">${o.discount > 0 ? '-' : ''}${formatCurrency(o.discount)}</td>
                <td style="text-align:right;">${o.points > 0 ? '-' : ''}${formatCurrency(o.points)}</td>
                <td style="font-weight:700; color:var(--color-pink); text-align:right;">${formatCurrency(o.total)}</td>
                <td><span class="badge badge-success"><i class="fa-solid fa-circle-check"></i> ${o.status}</span></td>
            `;
            
            repDetailModalTableBody.appendChild(tr);
        });
    }

    function closeDetailModal() {
        repDetailModal.classList.remove('active');
    }

    repDetailModalClose.addEventListener('click', closeDetailModal);
    btnRepDetailModalCloseBtn.addEventListener('click', closeDetailModal);
    repDetailModal.addEventListener('click', (e) => {
        if (e.target === repDetailModal) {
            closeDetailModal();
        }
    });

    // 8. EXPORTS FUNCTIONALITY
    
    // Xuất Excel CSV
    btnExportRepExcel.addEventListener('click', () => {
        if (!reportData) return;
        
        let csv = "data:text/csv;charset=utf-8,";
        csv += "\uFEFF"; // BOM để đọc tiếng Việt trong Excel
        
        // Headers
        csv += "STT,Thời gian,Đơn thành công,Bán lẻ (VND),Bán sỉ (VND),Phí trả hàng (VND),Chiết khấu (VND),Tiêu điểm (VND),Doanh thu Net (VND),Giá vốn (VND),Lợi nhuận (VND)\n";
        
        // Thêm hàng Tổng đầu tiên
        const sum = reportData.summaries.total;
        csv += "1,TỔNG CỘNG,${sum.success_orders},${sum.retail},${sum.wholesale},${sum.return_fee},${sum.discount},${sum.points},${sum.revenue},${sum.cogs},${sum.profit}\n";
        
        // Thêm hàng chi tiết
        reportData.table_data.forEach((row, idx) => {
            csv += `${idx + 1},${row.time_label},${row.success_orders},${row.retail},${row.wholesale},${row.return_fee},${row.discount},${row.points},${row.revenue},${row.cogs},${row.profit}\n`;
        });
        
        const encodedUri = encodeURI(csv);
        const link = document.createElement("a");
        link.setAttribute("href", encodedUri);
        link.setAttribute("download", `Bao_cao_ERP_doanh_thu_${repGroupBy.value}_${new Date().toISOString().slice(0,10)}.csv`);
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        
        if (typeof showToast === 'function') showToast('Đã xuất file báo cáo ERP CSV thành công!', 'success');
    });

    // Xuất biểu đồ PNG
    btnExportRepChart.addEventListener('click', () => {
        if (!repChart) return;
        
        const imageURI = repChart.toBase64Image();
        const link = document.createElement("a");
        link.href = imageURI;
        link.download = `Bieu_do_ERP_doanh_thu_${repGroupBy.value}.png`;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        
        if (typeof showToast === 'function') showToast('Đã tải hình ảnh biểu đồ ERP về máy!', 'success');
    });

    // 9. EVENTS TRIGGER
    btnApplyReportFilters.addEventListener('click', loadRevenueReport);

    // Kích hoạt load số liệu khi nhấp vào tab menu sidebar
    tabRevenueReport.addEventListener('click', () => {
        setTimeout(() => {
            if (!reportData) {
                loadRevenueReport();
            }
        }, 100);
    });
});
