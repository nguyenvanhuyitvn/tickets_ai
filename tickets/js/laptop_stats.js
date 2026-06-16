/**
 * JavaScript for Laptop E-commerce Statistics Dashboard
 * HarmonyTix Admin Control Panel
 */

document.addEventListener('DOMContentLoaded', () => {
    // 1. DOM Elements
    const tabLaptopStats = document.querySelector('[data-target="laptopStatsSection"]');
    const laptopStatsSection = document.getElementById('laptopStatsSection');
    
    // Nếu không tìm thấy tab laptopStatsSection (ví dụ tài khoản không phải admin hoặc file html chưa update), dừng chạy
    if (!laptopStatsSection) return;

    // Filters
    const quickPickBtns = document.querySelectorAll('.btn-quick-pick');
    const customDatePicker = document.querySelector('.custom-date-picker');
    const startDateInput = document.getElementById('lapStartDate');
    const endDateInput = document.getElementById('lapEndDate');
    const filterCampaign = document.getElementById('lapFilterCampaign');
    const filterSegment = document.getElementById('lapFilterSegment');
    const filterCompare = document.getElementById('lapFilterCompare');
    const btnApplyFilters = document.getElementById('btnApplyLaptopFilters');
    const btnRefreshLaptopStats = document.getElementById('btnRefreshLaptopStats');

    // KPI Summary elements
    const kpiRevenue = document.getElementById('kpiRevenue');
    const kpiRevenueTrend = document.getElementById('kpiRevenueTrend');
    const kpiRevenueNote = document.getElementById('kpiRevenueNote');
    
    const kpiOrders = document.getElementById('kpiOrders');
    const kpiOrdersTrend = document.getElementById('kpiOrdersTrend');
    const kpiOrdersNote = document.getElementById('kpiOrdersNote');
    
    const kpiAov = document.getElementById('kpiAov');
    const kpiAovTrend = document.getElementById('kpiAovTrend');
    const kpiAovNote = document.getElementById('kpiAovNote');
    
    const kpiConv = document.getElementById('kpiConv');
    const kpiConvTrend = document.getElementById('kpiConvTrend');
    const kpiConvNote = document.getElementById('kpiConvNote');
    
    const kpiBrandName = document.getElementById('kpiBrandName');
    const kpiBrandShare = document.getElementById('kpiBrandShare');

    // Chart controls
    const chartModeBtns = document.querySelectorAll('.btn-chart-mode');
    const btnDrillUp = document.getElementById('btnDrillUp');
    const drilldownInfo = document.getElementById('drilldownInfo');
    const btnExportPNG = document.getElementById('btnExportPNG');
    const btnExportCSV = document.getElementById('btnExportCSV');

    // AI Forecast elements
    const aiForecastText = document.getElementById('aiForecastText');
    const aiForecastAlert = document.getElementById('aiForecastAlert');
    const aiProgressBar = document.getElementById('aiProgressBar');
    const aiProgressPercent = document.getElementById('aiProgressPercent');

    // Tables
    const laptopLeaderboardBody = document.getElementById('laptopLeaderboardBody');
    const laptopFluctuationsBody = document.getElementById('laptopFluctuationsBody');

    // Modal
    const explainModal = document.getElementById('explainModal');
    const modalClose = document.getElementById('modalClose');
    const btnCancelModal = document.getElementById('btnCancelModal');
    const btnSaveModal = document.getElementById('btnSaveModal');
    const noteTextarea = document.getElementById('noteTextarea');
    const modalDayTitle = document.getElementById('modalDayTitle');

    // 2. State Variables
    let activeFilterDate = 'month'; // default
    let activeChartViewMode = 'trend'; // trend, cumulative, distribution
    let laptopChart = null;
    let fetchedData = null; // Cất dữ liệu thô lấy từ API
    
    // Drilldown state
    let isDrillDown = false;
    let drillDownDayLabel = "";
    
    // Modal state
    let activeModalDay = ""; // Ngày đang edit note

    // 3. Functions

    /**
     * Định dạng tiền tệ VND
     */
    function formatVnd(amount) {
        return parseInt(amount).toLocaleString('vi-VN') + ' đ';
    }

    /**
     * Khởi tạo giao diện bộ lọc ngày
     */
    quickPickBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            quickPickBtns.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            
            const value = btn.getAttribute('data-value');
            activeFilterDate = value;
            
            if (value === 'custom') {
                customDatePicker.classList.add('active');
            } else {
                customDatePicker.classList.remove('active');
            }
        });
    });

    /**
     * Đổi chế độ biểu đồ
     */
    chartModeBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            chartModeBtns.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            
            activeChartViewMode = btn.getAttribute('data-mode');
            
            if (fetchedData) {
                renderChart(fetchedData);
            }
        });
    });

    /**
     * Lấy dữ liệu từ API
     */
    function loadLaptopStats() {
        // Build query string
        let url = `api/laptop_stats.php?filter_date=${activeFilterDate}`;
        url += `&campaign=${filterCampaign.value}`;
        url += `&segment=${filterSegment.value}`;
        url += `&compare=${filterCompare.value}`;
        
        if (activeFilterDate === 'custom') {
            url += `&start_date=${startDateInput.value}`;
            url += `&end_date=${endDateInput.value}`;
        }

        // Hiện trạng thái Loading
        btnApplyFilters.disabled = true;
        btnApplyFilters.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Đang tải...';

        fetch(url)
        .then(res => res.json())
        .then(resData => {
            btnApplyFilters.disabled = false;
            btnApplyFilters.innerHTML = '<i class="fa-solid fa-filter"></i> Áp dụng bộ lọc';
            
            if (resData.status === 'success') {
                fetchedData = resData.data;
                isDrillDown = false; // Reset drilldown khi tải bộ lọc mới
                btnDrillUp.classList.remove('active');
                drilldownInfo.style.display = 'none';
                
                updateKPIs(fetchedData.summary);
                updateAIForecast(fetchedData.ai_forecast);
                renderChart(fetchedData);
                renderLeaderboard(fetchedData.leaderboard);
                renderFluctuations(fetchedData.fluctuations);
            } else {
                if (typeof showToast === 'function') showToast(resData.message, 'error');
            }
        })
        .catch(err => {
            btnApplyFilters.disabled = false;
            btnApplyFilters.innerHTML = '<i class="fa-solid fa-filter"></i> Áp dụng bộ lọc';
            console.error('Lỗi khi tải dữ liệu thống kê laptop:', err);
            if (typeof showToast === 'function') showToast('Lỗi tải dữ liệu. Vui lòng kiểm tra lại kết nối.', 'error');
        });
    }

    /**
     * Cập nhật khối thẻ KPI Tổng quan
     */
    function updateKPIs(summary) {
        // Doanh thu
        kpiRevenue.textContent = formatVnd(summary.revenue);
        updateTrendBadge(kpiRevenueTrend, summary.revenue_change);
        kpiRevenueNote.textContent = summary.revenue_change !== 0 ? `so với kỳ trước` : `Không có so sánh`;

        // Đơn hàng
        kpiOrders.textContent = summary.orders_count.toLocaleString('vi-VN');
        updateTrendBadge(kpiOrdersTrend, summary.orders_change);
        kpiOrdersNote.textContent = summary.orders_change !== 0 ? `so với kỳ trước` : `Không có so sánh`;

        // AOV
        kpiAov.textContent = formatVnd(summary.aov);
        updateTrendBadge(kpiAovTrend, summary.aov_change);
        kpiAovNote.textContent = `AOV bình quân các máy`;

        // Conversion Rate
        kpiConv.textContent = summary.conv_rate.toFixed(2) + '%';
        updateTrendBadge(kpiConvTrend, summary.conv_change);
        kpiConvNote.textContent = `Lượng click mua thành công`;

        // Top Brand
        kpiBrandName.innerHTML = `${summary.top_brand.icon} ${summary.top_brand.name}`;
        kpiBrandShare.textContent = `${summary.top_brand.percent}% thị phần doanh thu`;
    }

    /**
     * Cập nhật badge mũi tên tăng giảm %
     */
    function updateTrendBadge(element, changeVal) {
        element.className = 'kpi-trend';
        if (changeVal > 0) {
            element.classList.add('up');
            element.innerHTML = `<i class="fa-solid fa-arrow-trend-up"></i> +${changeVal}%`;
        } else if (changeVal < 0) {
            element.classList.add('down');
            element.innerHTML = `<i class="fa-solid fa-arrow-trend-down"></i> ${changeVal}%`;
        } else {
            element.innerHTML = `<i class="fa-solid fa-minus"></i> 0%`;
        }
    }

    /**
     * Cập nhật thông tin AI Prediction
     */
    function updateAIForecast(forecast) {
        aiForecastText.innerHTML = forecast.text;
        aiForecastAlert.innerHTML = `<i class="fa-solid fa-circle-exclamation"></i> <span>${forecast.alert}</span>`;
        
        // Cập nhật thanh tiến độ mục tiêu
        aiProgressBar.style.width = `${forecast.progress}%`;
        aiProgressPercent.textContent = `${forecast.progress}%`;
    }

    /**
     * Render Biểu đồ Chart.js
     */
    function renderChart(data) {
        const ctx = document.getElementById('laptopChart').getContext('2d');
        
        // Hủy chart cũ nếu tồn tại
        if (laptopChart) {
            laptopChart.destroy();
        }

        const chartData = data.chart_data;

        // 1. Chế độ DRILLDOWN (Đang xem chi tiết giờ của 1 ngày)
        if (isDrillDown) {
            const drillData = data.drilldown_mock;
            const labels = drillData.map(d => d.hour);
            const revenues = drillData.map(d => d.revenue);
            const orders = drillData.map(d => d.orders);

            laptopChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [
                        {
                            label: 'Doanh thu giờ (đ)',
                            data: revenues,
                            backgroundColor: 'rgba(0, 242, 254, 0.4)',
                            borderColor: 'var(--color-cyan)',
                            borderWidth: 2,
                            borderRadius: 4,
                            yAxisID: 'y1'
                        },
                        {
                            label: 'Số đơn hàng',
                            data: orders,
                            type: 'line',
                            borderColor: 'var(--color-pink)',
                            backgroundColor: 'rgba(255, 0, 127, 0.1)',
                            borderWidth: 2.5,
                            tension: 0.3,
                            yAxisID: 'y2'
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { labels: { color: '#ccc', font: { family: 'Plus Jakarta Sans', size: 11 } } },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    let label = context.dataset.label || '';
                                    if (label) label += ': ';
                                    if (context.datasetIndex === 0) {
                                        label += formatVnd(context.parsed.y);
                                    } else {
                                        label += context.parsed.y + ' đơn';
                                    }
                                    return label;
                                }
                            }
                        }
                    },
                    scales: {
                        x: { grid: { color: 'rgba(255,255,255,0.03)' }, ticks: { color: '#888' } },
                        y1: {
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
                            ticks: { color: '#888', stepSize: 1 }
                        }
                    }
                }
            });
            return;
        }

        // 2. Chế độ biểu đồ bình thường (XU HƯỚNG / TÍCH LŨY / PHÂN BỔ)
        if (activeChartViewMode === 'trend') {
            // Biểu đồ kết hợp (Combo Chart)
            const anomalies = chartData.anomalies || [];
            
            // Xử lý điểm đặc biệt trên biểu đồ (Anomaly Exclamation marker)
            const pointBackgroundColors = [];
            const pointRadii = [];
            const pointHoverRadii = [];
            
            chartData.labels.forEach(lbl => {
                const anomaly = anomalies.find(a => a.label === lbl);
                if (anomaly) {
                    if (anomaly.type === 'up') {
                        pointBackgroundColors.push('#00e676'); // xanh lá tăng vọt
                        pointRadii.push(7);
                        pointHoverRadii.push(9);
                    } else {
                        pointBackgroundColors.push('#ff3333'); // đỏ rực sụt giảm
                        pointRadii.push(7);
                        pointHoverRadii.push(9);
                    }
                } else {
                    pointBackgroundColors.push('var(--color-pink)');
                    pointRadii.push(4);
                    pointHoverRadii.push(6);
                }
            });

            laptopChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: chartData.labels,
                    datasets: [
                        {
                            label: 'Doanh thu ròng (đ)',
                            data: chartData.revenue,
                            backgroundColor: 'rgba(0, 242, 254, 0.25)',
                            borderColor: 'var(--color-cyan)',
                            borderWidth: 1.5,
                            borderRadius: 6,
                            yAxisID: 'y1'
                        },
                        {
                            label: 'Tăng trưởng (%) / Số đơn',
                            data: chartData.orders,
                            type: 'line',
                            borderColor: 'var(--color-pink)',
                            backgroundColor: 'rgba(255, 0, 127, 0.05)',
                            borderWidth: 3,
                            tension: 0.35,
                            fill: false,
                            pointBackgroundColor: pointBackgroundColors,
                            pointBorderColor: '#fff',
                            pointRadius: pointRadii,
                            pointHoverRadius: pointHoverRadii,
                            yAxisID: 'y2'
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    onClick: (e, activeElements) => {
                        // Click Drill-down vào ngày cụ thể
                        if (activeElements.length > 0) {
                            const index = activeElements[0].index;
                            const label = laptopChart.data.labels[index];
                            
                            // Chỉ drill-down nếu mốc thời gian không phải là Today
                            if (activeFilterDate !== 'today') {
                                isDrillDown = true;
                                drillDownDayLabel = label;
                                
                                // Cập nhật UI
                                btnDrillUp.classList.add('active');
                                drilldownInfo.style.display = 'inline-block';
                                drilldownInfo.textContent = `Đang xem giờ vàng của ngày: ${label}`;
                                
                                renderChart(data); // Vẽ lại biểu đồ theo dạng Drill-down
                            }
                        }
                    },
                    plugins: {
                        legend: { labels: { color: '#ccc', font: { family: 'Plus Jakarta Sans', size: 11 } } },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    let label = context.dataset.label || '';
                                    if (label) label += ': ';
                                    
                                    if (context.datasetIndex === 0) {
                                        label += formatVnd(context.parsed.y);
                                    } else {
                                        label += context.parsed.y + ' đơn';
                                    }

                                    // Hiển thị thêm thông báo tooltip nếu có dị thường
                                    const index = context.dataIndex;
                                    const lbl = laptopChart.data.labels[index];
                                    const anomaly = anomalies.find(a => a.label === lbl);
                                    if (anomaly && context.datasetIndex === 0) {
                                        label += ` (Dị thường: ${anomaly.change} - ${anomaly.reason})`;
                                    }
                                    
                                    return label;
                                }
                            }
                        }
                    },
                    scales: {
                        x: { grid: { color: 'rgba(255,255,255,0.03)' }, ticks: { color: '#888' } },
                        y1: {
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
                            ticks: { color: '#888', stepSize: 2 }
                        }
                    }
                }
            });
        }
        else if (activeChartViewMode === 'cumulative') {
            // Biểu đồ tích lũy (Area Chart)
            let cumulativeSum = 0;
            const cumulativeRevenue = chartData.revenue.map(r => {
                cumulativeSum += r;
                return cumulativeSum;
            });

            laptopChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: chartData.labels,
                    datasets: [{
                        label: 'Tổng doanh thu gom dần (đ)',
                        data: cumulativeRevenue,
                        borderColor: 'var(--color-yellow)',
                        backgroundColor: 'rgba(255, 170, 0, 0.1)',
                        fill: true,
                        tension: 0.4,
                        borderWidth: 3,
                        pointBackgroundColor: 'var(--color-yellow)',
                        pointRadius: 3
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { labels: { color: '#ccc', font: { family: 'Plus Jakarta Sans', size: 11 } } },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return 'Tổng tích lũy: ' + formatVnd(context.parsed.y);
                                }
                            }
                        }
                    },
                    scales: {
                        x: { grid: { color: 'rgba(255,255,255,0.03)' }, ticks: { color: '#888' } },
                        y: {
                            grid: { color: 'rgba(255,255,255,0.03)' },
                            ticks: {
                                color: '#888',
                                callback: function(value) { return (value / 1000000) + 'tr'; }
                            }
                        }
                    }
                }
            });
        }
        else if (activeChartViewMode === 'distribution') {
            // Biểu đồ phân bổ phân khúc giá (Bar Stacked)
            laptopChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: chartData.labels,
                    datasets: [
                        {
                            label: 'Dưới 15tr',
                            data: chartData.segments.under15,
                            backgroundColor: 'rgba(30, 105, 255, 0.75)', // Blue
                            borderColor: 'rgba(30, 105, 255, 1)'
                        },
                        {
                            label: '15tr - 25tr',
                            data: chartData.segments.from15to25,
                            backgroundColor: 'rgba(138, 43, 226, 0.75)', // Violet
                            borderColor: 'rgba(138, 43, 226, 1)'
                        },
                        {
                            label: 'Trên 25tr',
                            data: chartData.segments.over25,
                            backgroundColor: 'rgba(255, 0, 127, 0.75)', // Pink
                            borderColor: 'rgba(255, 0, 127, 1)'
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { labels: { color: '#ccc', font: { family: 'Plus Jakarta Sans', size: 11 } } },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return context.dataset.label + ': ' + formatVnd(context.parsed.y);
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
                        y: {
                            stacked: true,
                            grid: { color: 'rgba(255,255,255,0.03)' },
                            ticks: {
                                color: '#888',
                                callback: function(value) { return (value / 1000000) + 'tr'; }
                            }
                        }
                    }
                }
            });
        }
    }

    /**
     * Drill-up quay lại biểu đồ ngày
     */
    btnDrillUp.addEventListener('click', () => {
        isDrillDown = false;
        btnDrillUp.classList.remove('active');
        drilldownInfo.style.display = 'none';
        if (fetchedData) {
            renderChart(fetchedData);
        }
    });

    /**
     * Render bảng Leaderboard Top 5 sản phẩm
     */
    function renderLeaderboard(products) {
        laptopLeaderboardBody.innerHTML = '';
        
        products.forEach((p, idx) => {
            const tr = document.createElement('tr');
            
            tr.innerHTML = `
                <td style="text-align: center; font-weight:700; color: ${idx === 0 ? 'var(--color-yellow)' : 'inherit'}">#${idx+1}</td>
                <td>
                    <div class="product-cell">
                        <img src="${p.image}" class="product-img" alt="${p.name}">
                        <div class="product-details">
                            <span class="product-name">${p.name}</span>
                            <span class="product-brand">${p.brand}</span>
                        </div>
                    </div>
                </td>
                <td style="text-align:center; font-weight: 600;">${p.sold}</td>
                <td style="font-weight: 700; color: var(--color-cyan);">${formatVnd(p.price)}</td>
                <td>
                    <div class="progress-cell">
                        <div class="mini-bar">
                            <div class="mini-bar-fill" style="width: ${p.contribution}%;"></div>
                        </div>
                        <span style="font-size: 0.75rem; font-weight: 700;">${p.contribution}%</span>
                    </div>
                </td>
            `;
            laptopLeaderboardBody.appendChild(tr);
        });
    }

    /**
     * Render bảng biến động theo ngày (Fluctuations)
     */
    function renderFluctuations(fluctuations) {
        laptopFluctuationsBody.innerHTML = '';
        
        if (fluctuations.length === 0) {
            laptopFluctuationsBody.innerHTML = '<tr><td colspan="5" style="text-align:center; color:var(--color-text-muted);">Không phát hiện ngày biến động bất thường nào trong kỳ.</td></tr>';
            return;
        }

        fluctuations.forEach(f => {
            const tr = document.createElement('tr');
            tr.className = 'anomaly-row';
            
            const badgeClass = f.type === 'up' ? 'badge-success' : 'badge-danger';
            const flagColor = f.type === 'up' ? 'var(--color-green)' : 'var(--color-red)';
            const formattedVal = formatVnd(f.value);
            
            tr.innerHTML = `
                <td>
                    <span class="anomaly-alert-dot" style="background-color: ${flagColor}; box-shadow: 0 0 8px ${flagColor}"></span>
                    <strong style="padding-left:12px;">${f.label}</strong>
                </td>
                <td><span class="badge ${badgeClass}">${f.change}</span></td>
                <td style="font-weight:600;">${formattedVal}</td>
                <td>
                    <div class="note-text-preview" id="previewNote-${f.date}">
                        ${f.note ? f.note : '<span style="color:#555;">Chưa có giải trình</span>'}
                    </div>
                </td>
                <td>
                    <button class="btn-explain ${f.note ? 'has-note' : ''}" data-day="${f.date}" data-label="${f.label}" data-note="${f.note}">
                        <i class="fa-solid ${f.note ? 'fa-comment-medical' : 'fa-pen-to-square'}"></i> Giải thích
                    </button>
                </td>
            `;

            // Bắt sự kiện Click nút Giải thích để mở Modal
            const btnExplain = tr.querySelector('.btn-explain');
            btnExplain.addEventListener('click', () => {
                openExplainModal(f.date, f.label, btnExplain.getAttribute('data-note'));
            });

            laptopFluctuationsBody.appendChild(tr);
        });
    }

    /**
     * Mở modal giải thích
     */
    function openExplainModal(day, label, currentNote) {
        activeModalDay = day;
        modalDayTitle.textContent = label;
        noteTextarea.value = currentNote || "";
        explainModal.classList.add('active');
        noteTextarea.focus();
    }

    /**
     * Đóng modal
     */
    function closeModal() {
        explainModal.classList.remove('active');
        activeModalDay = "";
    }

    modalClose.addEventListener('click', closeModal);
    btnCancelModal.addEventListener('click', closeModal);
    
    // Đóng khi click ngoài hộp modal
    explainModal.addEventListener('click', (e) => {
        if (e.target === explainModal) {
            closeModal();
        }
    });

    /**
     * Lưu Ghi chú giải thích biến động
     */
    btnSaveModal.addEventListener('click', () => {
        const noteText = noteTextarea.value.trim();
        
        btnSaveModal.disabled = true;
        btnSaveModal.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Đang lưu...';

        fetch('api/laptop_stats.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'save_note',
                day: activeModalDay,
                note: noteText
            })
        })
        .then(res => res.json())
        .then(resData => {
            btnSaveModal.disabled = false;
            btnSaveModal.innerHTML = 'Lưu ghi chú';
            
            if (resData.status === 'success') {
                closeModal();
                if (typeof showToast === 'function') showToast(resData.message, 'success');
                // Tải lại số liệu để cập nhật bảng biến động ngày
                loadLaptopStats();
            } else {
                if (typeof showToast === 'function') showToast(resData.message, 'error');
            }
        })
        .catch(err => {
            btnSaveModal.disabled = false;
            btnSaveModal.innerHTML = 'Lưu ghi chú';
            console.error('Lỗi khi lưu note giải trình:', err);
            if (typeof showToast === 'function') showToast('Lỗi lưu ghi chú.', 'error');
        });
    });

    // 4. EXPORT REPORTS EXCEL (CSV) & IMAGES (PNG)
    
    /**
     * Xuất dữ liệu CSV
     */
    btnExportCSV.addEventListener('click', () => {
        if (!fetchedData) return;
        
        let csvContent = "data:text/csv;charset=utf-8,";
        
        // Tiêu đề CSV
        csvContent += "\uFEFF"; // Byte Order Mark (BOM) để hiển thị đúng dấu tiếng Việt
        csvContent += "Mốc thời gian,Doanh thu (VND),Số lượng đơn hàng,Tăng trưởng (%)\n";
        
        const chartData = fetchedData.chart_data;
        for (let i = 0; i < chartData.labels.length; i++) {
            csvContent += `${chartData.labels[i]},${chartData.revenue[i]},${chartData.orders[i]},${chartData.growth[i]}%\n`;
        }
        
        // Tạo file tải xuống
        const encodedUri = encodeURI(csvContent);
        const link = document.createElement("a");
        link.setAttribute("href", encodedUri);
        link.setAttribute("download", `Bao_cao_doanh_thu_laptop_${activeFilterDate}_${new Date().toISOString().slice(0,10)}.csv`);
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        
        if (typeof showToast === 'function') showToast('Đã tải xuống file CSV báo cáo doanh thu thô!', 'success');
    });

    /**
     * Xuất ảnh PNG biểu đồ
     */
    btnExportPNG.addEventListener('click', () => {
        if (!laptopChart) return;
        
        const imageURI = laptopChart.toBase64Image();
        const link = document.createElement("a");
        link.href = imageURI;
        link.download = `Bieu_do_thong_ke_laptop_${activeFilterDate}.png`;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        
        if (typeof showToast === 'function') showToast('Đã tải xuống hình ảnh biểu đồ PNG!', 'success');
    });

    // 5. TRIGGER EVENTS
    btnApplyFilters.addEventListener('click', loadLaptopStats);
    btnRefreshLaptopStats.addEventListener('click', () => {
        if (typeof showToast === 'function') showToast('Đang cập nhật số liệu mới nhất...', 'info');
        loadLaptopStats();
    });

    // Tự động load khi click chuyển sang tab Laptop Stats
    tabLaptopStats.addEventListener('click', () => {
        // Delay 100ms để đảm bảo tab đã hiển thị và kích thước Canvas chuẩn
        setTimeout(() => {
            if (!fetchedData) {
                loadLaptopStats();
            }
        }, 100);
    });
});
