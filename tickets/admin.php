<?php
require_once 'includes/header.php';

// Kiểm tra quyền truy cập Admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo "<script>window.location.href = 'index.php';</script>";
    exit;
}

require_once 'config/db.php';

// Lấy danh sách concert để làm email marketing
try {
    $stmtC = $pdo->query("SELECT id, title FROM concerts");
    $concertsOpt = $stmtC->fetchAll();
} catch (\Exception $e) {
    $concertsOpt = [];
}
?>

<div class="admin-layout">
    <!-- Sidebar -->
    <div class="admin-sidebar glass-panel" style="border-radius: 0 16px 16px 0; margin-top: -1px;">
        <div style="text-align: center; margin-bottom: 20px;">
            <div style="font-size: 32px; color: var(--color-cyan); margin-bottom: 10px;"><i class="fa-solid fa-user-shield"></i></div>
            <h4 style="font-family: var(--font-heading); color: #fff;">Hệ Thống Admin</h4>
            <span style="font-size: 0.75rem; color: var(--color-text-muted);"> HarmonyTix AI Control </span>
        </div>
        
        <ul class="admin-menu-list">
            <li class="admin-menu-item active" data-target="dashboardSection">
                <a href="javascript:void(0)"><i class="fa-solid fa-chart-pie"></i> Thống kê tổng hợp</a>
            </li>
            <li class="admin-menu-item" data-target="laptopStatsSection">
                <a href="javascript:void(0)"><i class="fa-solid fa-laptop"></i> Thống kê Laptop</a>
            </li>
            <li class="admin-menu-item" data-target="revenueReportSection">
                <a href="javascript:void(0)"><i class="fa-solid fa-file-invoice-dollar"></i> Báo cáo Doanh thu</a>
            </li>
            <li class="admin-menu-item" data-target="concertsSection">
                <a href="javascript:void(0)"><i class="fa-solid fa-guitar"></i> Quản lý Show diễn</a>
            </li>
            <li class="admin-menu-item" data-target="ordersSection">
                <a href="javascript:void(0)"><i class="fa-solid fa-receipt"></i> Quản lý đơn hàng</a>
            </li>
            <li class="admin-menu-item" data-target="botLogsSection">
                <a href="javascript:void(0)"><i class="fa-solid fa-shield-cat"></i> AI Spam/Bot Logs</a>
            </li>
            <li class="admin-menu-item" data-target="marketingSection">
                <a href="javascript:void(0)"><i class="fa-solid fa-envelope-open-text"></i> AI Email Marketing</a>
            </li>
        </ul>
        
        <div style="margin-top: auto; padding-top: 20px; border-top: 1px solid rgba(255,255,255,0.06); text-align: center;">
            <a href="index.php" class="btn btn-secondary" style="font-size:0.8rem; padding: 8px 15px; width: 100%;">
                <i class="fa-solid fa-circle-left"></i> Về trang chủ
            </a>
        </div>
    </div>

    <!-- Main Content Area -->
    <div class="admin-content">
        
        <!-- SECTION 1: DASHBOARD THỐNG KÊ -->
        <div id="dashboardSection" class="admin-section-content">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 30px;">
                <h2 style="font-size: 1.8rem; font-family: var(--font-heading);">Bảng Điều Khiển <span class="gradient-text">Dashboard</span></h2>
                <button id="btnRefreshStats" class="btn btn-secondary" style="padding: 8px 16px; font-size: 0.8rem;">
                    <i class="fa-solid fa-rotate"></i> Làm mới dữ liệu
                </button>
            </div>
            
            <!-- Cards summary -->
            <div class="admin-stats-grid">
                <div class="glass-panel admin-stat-card" style="border-left: 4px solid var(--color-cyan);">
                    <span class="admin-stat-lbl">Tổng doanh thu</span>
                    <div class="admin-stat-val" id="statRevenue" style="color: var(--color-cyan);">0 đ</div>
                </div>
                <div class="glass-panel admin-stat-card" style="border-left: 4px solid var(--color-pink);">
                    <span class="admin-stat-lbl">Số vé bán ra</span>
                    <div class="admin-stat-val" id="statTickets" style="color: var(--color-pink);">0</div>
                </div>
                <div class="glass-panel admin-stat-card" style="border-left: 4px solid var(--color-yellow);">
                    <span class="admin-stat-lbl">Tổng thành viên</span>
                    <div class="admin-stat-val" id="statUsers" style="color: var(--color-yellow);">0</div>
                </div>
                <div class="glass-panel admin-stat-card" style="border-left: 4px solid var(--color-red);">
                    <span class="admin-stat-lbl">Spam/Bot bị chặn</span>
                    <div class="admin-stat-val" id="statBots" style="color: var(--color-red);">0%</div>
                </div>
            </div>

            <!-- Charts grid -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 30px; flex-wrap: wrap;" class="responsive-grid">
                <div class="glass-panel chart-container">
                    <h4 style="margin-bottom:15px; color: var(--color-cyan);">Phân bố vé bán ra theo khu vực</h4>
                    <div style="height: 250px; display: flex; align-items: center; justify-content: center;">
                        <canvas id="zoneChart"></canvas>
                    </div>
                </div>
                <div class="glass-panel chart-container">
                    <h4 style="margin-bottom:15px; color: var(--color-pink);">Dự báo khung giờ đặt vé cao điểm</h4>
                    <div style="height: 250px; display: flex; align-items: center; justify-content: center;">
                        <canvas id="hourChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- AI Customer Behavior Report -->
            <div class="glass-panel" style="padding: 24px; margin-bottom: 30px; border: 1px solid rgba(138, 43, 226, 0.25); background: linear-gradient(135deg, rgba(22,18,41,0.7), rgba(15,12,27,0.9));">
                <h4 style="color: var(--color-yellow); margin-bottom: 12px; font-family: var(--font-heading); display:flex; align-items:center; gap: 10px;">
                    <i class="fa-solid fa-brain-circuit"></i> AI Phân Tích Hành Vi & Xu Hướng Khách Hàng (Tự động)
                </h4>
                <div id="aiStatsReport" style="font-size: 0.9rem; line-height: 1.6; color: var(--color-text-main); white-space: pre-line;">
                    <i class="fa-solid fa-spinner fa-spin"></i> Đang tải dữ liệu phân tích từ AI...
                </div>
            </div>
        </div>

        <!-- SECTION 5: QUẢN LÝ SHOW DIỄN -->
        <div id="concertsSection" class="admin-section-content" style="display: none;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 30px;">
                <h2 style="font-size: 1.8rem; font-family: var(--font-heading);">Quản lý <span class="gradient-text">Show Diễn Ca Nhạc</span></h2>
                <button id="btnOpenAddConcertForm" class="btn btn-primary" style="padding: 10px 20px; font-size: 0.85rem; border-radius: 8px;">
                    <i class="fa-solid fa-plus"></i> Thêm Show Diễn Mới
                </button>
            </div>
            
            <!-- Form thêm show diễn mới (Ẩn mặc định) -->
            <div id="addConcertFormContainer" class="glass-panel" style="padding: 24px; margin-bottom: 30px; display: none;">
                <h3 style="margin-bottom: 20px; color: var(--color-cyan);"><i class="fa-solid fa-circle-plus"></i> Tạo Show Diễn & Khởi Tạo Sơ Đồ Ghế</h3>
                <form id="addConcertForm">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;" class="responsive-grid">
                        <div class="form-group">
                            <label class="form-label">Tên chương trình ca nhạc</label>
                            <input class="form-input" type="text" id="addConcertTitle" name="title" placeholder="Ví dụ: Anh Trai Vượt Ngàn Chông Gai - Concert 3" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Đường dẫn ảnh đại diện (Image URL)</label>
                            <input class="form-input" type="url" name="image_url" placeholder="https://..." value="https://images.unsplash.com/photo-1540039155733-5bb30b53aa14?auto=format&fit=crop&w=800&q=80">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Thời gian diễn ra</label>
                            <input class="form-input" type="datetime-local" name="date_time" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Địa điểm tổ chức</label>
                            <input class="form-input" type="text" name="location" placeholder="Ví dụ: Sân vận động Quân khu 7, TP.HCM" required>
                        </div>
                    </div>
                    
                    <div class="form-group" style="margin-bottom: 20px;">
                        <label class="form-label">Mô tả chi tiết chương trình</label>
                        <textarea class="form-input" name="description" rows="3" placeholder="Nhập tóm tắt nội dung concert..." style="resize:none;"></textarea>
                    </div>

                    <h4 style="margin-bottom: 15px; color: var(--color-pink); border-bottom: 1px solid rgba(255,255,255,0.06); padding-bottom: 8px;">Cài đặt giá vé cho các khu vực (Khởi tạo sơ đồ tự động)</h4>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 15px; margin-bottom: 25px;">
                        <div class="form-group">
                            <label class="form-label" style="font-size:0.75rem;">Hạng VVIP (40 ghế)</label>
                            <input class="form-input" type="number" name="price_vvip" value="5000000" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" style="font-size:0.75rem;">Hạng VIP (60 ghế)</label>
                            <input class="form-input" type="number" name="price_vip" value="3500000" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" style="font-size:0.75rem;">Hạng Standard (80 ghế)</label>
                            <input class="form-input" type="number" name="price_standard" value="1800000" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" style="font-size:0.75rem;">Hạng Balcony (100 ghế)</label>
                            <input class="form-input" type="number" name="price_balcony" value="900000" required>
                        </div>
                    </div>

                    <div style="display: flex; gap: 10px; justify-content: flex-end;">
                        <button type="button" id="btnCancelAddConcert" class="btn btn-secondary" style="padding: 10px 20px; font-size: 0.85rem; border-radius: 6px;">Hủy bỏ</button>
                        <button type="submit" class="btn btn-primary" style="padding: 10px 24px; font-size: 0.85rem; border-radius: 6px;">
                            <i class="fa-solid fa-circle-check"></i> Lưu và Khởi tạo sơ đồ
                        </button>
                    </div>
                </form>
            </div>

            <!-- Bảng danh sách show diễn -->
            <div class="glass-panel" style="padding: 24px;">
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Ảnh</th>
                                <th>Tên chương trình</th>
                                <th>Thời gian</th>
                                <th>Địa điểm</th>
                                <th>Thao tác</th>
                            </tr>
                        </thead>
                        <tbody id="concertsTableBody">
                            <tr>
                                <td colspan="5" style="text-align: center; color: var(--color-text-muted);">Đang tải danh sách show diễn...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- SECTION 2: QUẢN LÝ ĐƠN HÀNG -->
        <div id="ordersSection" class="admin-section-content" style="display: none;">
            <h2 style="font-size: 1.8rem; font-family: var(--font-heading); margin-bottom: 30px;">Quản lý <span class="gradient-text">Đơn Hàng Đặt Vé</span></h2>
            
            <div class="glass-panel" style="padding: 24px;">
                <div class="table-responsive">
                    <table id="tblOrders">
                        <thead>
                            <tr>
                                <th>Mã đơn hàng</th>
                                <th>Khách hàng</th>
                                <th>Show diễn</th>
                                <th>Tổng tiền</th>
                                <th>Trạng thái</th>
                                <th>Đánh giá Bot</th>
                                <th>Thời gian</th>
                                <th>Thao tác</th>
                            </tr>
                        </thead>
                        <tbody id="ordersTableBody">
                            <tr>
                                <td colspan="7" style="text-align: center; color: var(--color-text-muted);">Đang tải dữ liệu đơn hàng...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- SECTION 3: AI BOT/SPAM LOGS -->
        <div id="botLogsSection" class="admin-section-content" style="display: none;">
            <h2 style="font-size: 1.8rem; font-family: var(--font-heading); margin-bottom: 30px;">Nhật Ký Bảo Mật <span class="gradient-text">AI Anti-Bot Logs</span></h2>
            <p style="color: var(--color-text-muted); margin-bottom: 20px;">Hệ thống AI tự động phân tích thời gian thao tác chọn vé, User Agent và tần suất để ngăn chặn spam bot.</p>
            
            <div class="glass-panel" style="padding: 24px;">
                <div class="table-responsive">
                    <table id="tblBotLogs">
                        <thead>
                            <tr>
                                <th>IP Truy Cập</th>
                                <th>User Agent</th>
                                <th>Tốc độ mua vé</th>
                                <th>Điểm số Bot</th>
                                <th>Trạng thái</th>
                                <th>Thời gian</th>
                            </tr>
                        </thead>
                        <tbody id="botLogsTableBody">
                            <tr>
                                <td colspan="6" style="text-align: center; color: var(--color-text-muted);">Đang tải nhật ký bảo mật...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- SECTION 4: AI EMAIL MARKETING -->
        <div id="marketingSection" class="admin-section-content" style="display: none;">
            <h2 style="font-size: 1.8rem; font-family: var(--font-heading); margin-bottom: 30px;">Tự Sinh <span class="gradient-text">AI Email Marketing</span></h2>
            
            <div style="display: flex; gap: 30px; flex-wrap: wrap;" class="responsive-grid">
                
                <!-- Left box: Config prompt -->
                <div class="glass-panel" style="flex: 1; min-width: 320px; padding: 24px; height: fit-content;">
                    <h4 style="margin-bottom:15px; color: var(--color-cyan);">Cấu hình Email tự sinh bằng AI</h4>
                    
                    <div class="form-group">
                        <label class="form-label">Chọn chương trình liên quan</label>
                        <select class="form-input" id="mktConcertId" style="background:#0f0c1b;">
                            <?php foreach ($concertsOpt as $cOpt): ?>
                                <option value="<?php echo $cOpt['id']; ?>"><?php echo htmlspecialchars($cOpt['title']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Mô tả chủ đề email mong muốn</label>
                        <textarea class="form-input" id="mktPrompt" rows="6" placeholder="Ví dụ: Viết một thư tri ân khách hàng đã mua hạng vé VIP của Concert Anh Trai. Nội dung chúc mừng, nhắc nhở thời gian soát vé sớm trước 1 tiếng và gửi mã quà tặng nước uống miễn phí tại quầy buffet." required style="resize: none; font-size: 0.85rem; line-height:1.4;"></textarea>
                    </div>
                    
                    <button type="button" id="btnGenerateEmail" class="btn btn-primary" style="width:100%; border-radius: 8px;">
                        <i class="fa-solid fa-sparkles"></i> Tạo Email Bằng AI
                    </button>
                </div>
                
                <!-- Right box: Preview email -->
                <div class="glass-panel" style="flex: 1.3; min-width: 320px; padding: 24px; display: flex; flex-direction: column; min-height: 480px;">
                    <h4 style="margin-bottom:15px; color: var(--color-pink);">Xem trước Email (HTML Preview)</h4>
                    
                    <div id="emailPreviewBox" style="flex:1; background: rgba(0,0,0,0.25); border: 1px solid rgba(255,255,255,0.05); border-radius: 8px; padding: 15px; overflow-y: auto; font-size:0.85rem; min-height: 300px;">
                        <div style="text-align: center; color: var(--color-text-muted); margin-top: 100px;">
                            <i class="fa-regular fa-envelope" style="font-size: 40px; margin-bottom: 10px;"></i>
                            <p>Email mẫu sau khi tạo sẽ hiển thị tại đây.</p>
                        </div>
                    </div>
                    
                    <div id="emailActionButtons" style="display:none; margin-top: 20px; gap: 10px; justify-content: flex-end;">
                        <button type="button" id="btnSendMktEmail" class="btn btn-primary" style="padding: 10px 20px; font-size: 0.85rem; border-radius: 6px;">
                            <i class="fa-solid fa-paper-plane"></i> Gửi đến danh sách khách hàng
                        </button>
                    </div>
                </div>

            </div>
        </div>

        <!-- SECTION 6: LAPTOP E-COMMERCE STATS -->
        <div id="laptopStatsSection" class="admin-section-content" style="display: none;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 30px;">
                <h2 style="font-size: 1.8rem; font-family: var(--font-heading);">Thống kê Doanh số <span class="gradient-text">Laptop E-commerce</span></h2>
                <button id="btnRefreshLaptopStats" class="btn btn-secondary" style="padding: 8px 16px; font-size: 0.8rem;">
                    <i class="fa-solid fa-rotate"></i> Làm mới dữ liệu
                </button>
            </div>

            <!-- Smart Filter Bar -->
            <div class="filter-bar">
                <div class="filter-left">
                    <div class="quick-picker-group">
                        <button class="btn-quick-pick" data-value="today">Hôm nay</button>
                        <button class="btn-quick-pick" data-value="7days">7 ngày qua</button>
                        <button class="btn-quick-pick active" data-value="month">Tháng này</button>
                        <button class="btn-quick-pick" data-value="quarter">Quý này</button>
                        <button class="btn-quick-pick" data-value="custom">Tùy chỉnh</button>
                    </div>
                    
                    <div class="custom-date-picker">
                        <input type="date" id="lapStartDate" class="date-input" value="2026-06-01">
                        <span style="color:var(--color-text-muted); font-size:0.8rem;">đến</span>
                        <input type="date" id="lapEndDate" class="date-input" value="2026-06-16">
                    </div>
                </div>

                <div class="filter-right">
                    <!-- Event marketing campaign -->
                    <select class="dropdown-filter" id="lapFilterCampaign">
                        <option value="all">-- Sự kiện / Chiến dịch --</option>
                        <option value="google">Google Ads Campaign</option>
                        <option value="flashsale">Flash Sale Tháng 6</option>
                        <option value="facebook">Facebook Ads Review</option>
                        <option value="backtoschool">Back to School Promo</option>
                        <option value="blackfriday">Black Friday Clearance</option>
                    </select>

                    <!-- Compare Mode -->
                    <select class="dropdown-filter" id="lapFilterCompare">
                        <option value="mom">So sánh MoM (Tháng trước)</option>
                        <option value="yoy">So sánh YoY (Cùng kỳ năm ngoái)</option>
                        <option value="none">Không so sánh</option>
                    </select>

                    <!-- Customer Segment -->
                    <select class="dropdown-filter" id="lapFilterSegment">
                        <option value="all">-- Phân khúc khách hàng --</option>
                        <option value="new">Khách hàng mới</option>
                        <option value="loyal">Khách hàng thân thiết</option>
                        <option value="enterprise">Khách hàng Doanh nghiệp</option>
                    </select>

                    <button id="btnApplyLaptopFilters" class="btn btn-primary btn-apply-filter">
                        <i class="fa-solid fa-filter"></i> Áp dụng bộ lọc
                    </button>
                </div>
            </div>

            <!-- KPI Overview Cards Grid -->
            <div class="kpi-grid" style="margin-top: 25px; margin-bottom: 25px;">
                <!-- Card 1: Net Revenue -->
                <div class="glass-panel kpi-card cyan">
                    <div class="kpi-header">
                        <span>Doanh thu ròng</span>
                        <div class="kpi-icon-box"><i class="fa-solid fa-coins"></i></div>
                    </div>
                    <div class="kpi-val" id="kpiRevenue">0 đ</div>
                    <div class="kpi-trend" id="kpiRevenueTrend">
                        <i class="fa-solid fa-spinner fa-spin"></i>
                    </div>
                    <div class="kpi-note" id="kpiRevenueNote">Đang tính toán...</div>
                </div>

                <!-- Card 2: Orders Count -->
                <div class="glass-panel kpi-card pink">
                    <div class="kpi-header">
                        <span>Đơn thành công</span>
                        <div class="kpi-icon-box"><i class="fa-solid fa-shopping-cart"></i></div>
                    </div>
                    <div class="kpi-val" id="kpiOrders">0</div>
                    <div class="kpi-trend" id="kpiOrdersTrend">
                        <i class="fa-solid fa-spinner fa-spin"></i>
                    </div>
                    <div class="kpi-note" id="kpiOrdersNote">Đang tính toán...</div>
                </div>

                <!-- Card 3: AOV -->
                <div class="glass-panel kpi-card yellow">
                    <div class="kpi-header">
                        <span>Giá trị đơn TB (AOV)</span>
                        <div class="kpi-icon-box"><i class="fa-solid fa-hand-holding-dollar"></i></div>
                    </div>
                    <div class="kpi-val" id="kpiAov">0 đ</div>
                    <div class="kpi-trend" id="kpiAovTrend">
                        <i class="fa-solid fa-spinner fa-spin"></i>
                    </div>
                    <div class="kpi-note" id="kpiAovNote">Đang tính toán...</div>
                </div>

                <!-- Card 4: Conversion Rate -->
                <div class="glass-panel kpi-card blue">
                    <div class="kpi-header">
                        <span>Tỷ lệ chuyển đổi</span>
                        <div class="kpi-icon-box"><i class="fa-solid fa-chart-line"></i></div>
                    </div>
                    <div class="kpi-val" id="kpiConv">0%</div>
                    <div class="kpi-trend" id="kpiConvTrend">
                        <i class="fa-solid fa-spinner fa-spin"></i>
                    </div>
                    <div class="kpi-note" id="kpiConvNote">Đang tính toán...</div>
                </div>

                <!-- Card 5: Best Brand -->
                <div class="glass-panel kpi-card violet">
                    <div class="kpi-header">
                        <span>Brand bán chạy nhất</span>
                        <div class="kpi-icon-box"><i class="fa-solid fa-laptop"></i></div>
                    </div>
                    <div class="kpi-val" id="kpiBrandName" style="font-size: 1.5rem;">Đang quét...</div>
                    <div class="kpi-trend" style="color:var(--color-violet)">
                        <i class="fa-solid fa-fire"></i> Đóng góp lớn nhất
                    </div>
                    <div class="kpi-note" id="kpiBrandShare">Đang tính toán...</div>
                </div>
            </div>

            <!-- Chart Box -->
            <div class="glass-panel chart-container" style="margin-bottom: 25px;">
                <div class="chart-header-row">
                    <div style="display:flex; align-items:center; gap: 15px;">
                        <h3 style="color: var(--color-cyan); margin: 0; font-size: 1.15rem; display:flex; align-items:center; gap:8px;">
                            <i class="fa-solid fa-chart-column"></i> Biểu đồ Phân tích & Tương tác
                        </h3>
                        <span id="drilldownInfo" style="display:none; font-size:0.8rem; padding: 4px 10px; border-radius: 12px; background: rgba(0, 242, 254, 0.1); border:1px solid rgba(0, 242, 254, 0.2); color: var(--color-cyan);"></span>
                        <button id="btnDrillUp" class="btn-drill-up"><i class="fa-solid fa-arrow-turn-up"></i> Quay lại biểu đồ ngày</button>
                    </div>
                    
                    <div class="chart-modes">
                        <button class="btn-chart-mode active" data-mode="trend">Xu hướng (Line)</button>
                        <button class="btn-chart-mode" data-mode="cumulative">Tích lũy (Area)</button>
                        <button class="btn-chart-mode" data-mode="distribution">Phân bổ (Stacked Bar)</button>
                    </div>
                </div>

                <div class="chart-wrapper">
                    <canvas id="laptopChart"></canvas>
                </div>

                <div class="chart-export-row">
                    <button id="btnExportPNG" class="btn-export">
                        <i class="fa-solid fa-file-image"></i> Xuất ảnh (PNG)
                    </button>
                    <button id="btnExportCSV" class="btn-export">
                        <i class="fa-solid fa-file-csv"></i> Xuất Excel (CSV)
                    </button>
                </div>
            </div>

            <!-- Smart Forecast Block -->
            <div class="ai-forecast-panel" style="margin-bottom: 30px;">
                <h4 class="ai-forecast-title">
                    <i class="fa-solid fa-brain-circuit"></i> AI Dự Báo Doanh Thu Cuối Kỳ & Gợi Ý Hành Động
                </h4>
                <div class="ai-forecast-content">
                    <div>
                        <p class="ai-forecast-text" id="aiForecastText">
                            <i class="fa-solid fa-spinner fa-spin"></i> AI đang tính toán tốc độ bán hàng và dự toán cuối kỳ...
                        </p>
                        <div class="ai-forecast-alert" id="aiForecastAlert">
                            <i class="fa-solid fa-spinner fa-spin"></i> Đang phân tích bất thường...
                        </div>
                    </div>
                    <div class="ai-forecast-progress">
                        <div class="ai-progress-label">
                            <span>Tiến độ KPI tháng</span>
                            <span id="aiProgressPercent">0%</span>
                        </div>
                        <div class="ai-progress-bar-container">
                            <div class="ai-progress-bar" id="aiProgressBar" style="width: 0%;"></div>
                        </div>
                        <span style="font-size: 0.7rem; color: var(--color-text-muted); text-align: center;">Mục tiêu doanh số: 2.0 tỷ VNĐ</span>
                    </div>
                </div>
            </div>

            <!-- Leaderboard & Fluctuation Row -->
            <div class="data-detail-grid">
                <!-- Top 5 products -->
                <div class="glass-panel" style="padding: 24px;">
                    <h4 style="color: var(--color-pink); margin-bottom: 15px; font-family: var(--font-heading); display:flex; align-items:center; gap: 8px;">
                        <i class="fa-solid fa-trophy"></i> Bảng Xếp Hạng Laptop Bán Chạy (Leaderboard)
                    </h4>
                    <div class="table-responsive">
                        <table class="leaderboard-table">
                            <thead>
                                <tr>
                                    <th style="width: 40px; text-align:center;">Hạng</th>
                                    <th>Sản phẩm</th>
                                    <th style="text-align:center;">Số lượng bán</th>
                                    <th>Đơn giá</th>
                                    <th style="width: 120px;">% Doanh thu</th>
                                </tr>
                            </thead>
                            <tbody id="laptopLeaderboardBody">
                                <tr>
                                    <td colspan="5" style="text-align: center; color: var(--color-text-muted);">Đang tải bảng xếp hạng...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Daily Fluctuation table -->
                <div class="glass-panel" style="padding: 24px;">
                    <h4 style="color: var(--color-yellow); margin-bottom: 15px; font-family: var(--font-heading); display:flex; align-items:center; gap: 8px;">
                        <i class="fa-solid fa-bell-exclamation"></i> Danh Sách Biến Động Doanh Thu Đột Biến (>30%)
                    </h4>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Ngày</th>
                                    <th>Biến động</th>
                                    <th>Doanh số ngày</th>
                                    <th>Giải thích (Note)</th>
                                    <th>Thao tác</th>
                                </tr>
                            </thead>
                            <tbody id="laptopFluctuationsBody">
                                <tr>
                                    <td colspan="5" style="text-align: center; color: var(--color-text-muted);">Đang phân tích biến động...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Notes Modal Overlay -->
        <div class="modal-overlay" id="explainModal">
            <div class="explain-modal glass-panel">
                <div class="modal-header">
                    <h3 class="modal-title"><i class="fa-solid fa-pen-to-square"></i> Giải Trình Biến Động Doanh Số</h3>
                    <button class="btn-close-modal" id="modalClose">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="modal-day-info">
                        <strong>Ngày báo cáo:</strong> <span id="modalDayTitle">15/06</span>
                    </div>
                    <div class="form-group" style="margin: 0;">
                        <label class="form-label">Ghi chú lý do biến động doanh số (Khuyến mại, Sự cố kĩ thuật, KOL, v.v.):</label>
                        <textarea class="form-input" id="noteTextarea" rows="5" placeholder="Nhập lý do chi tiết ngày hôm đó tăng/giảm doanh số..." style="resize:none; font-size:0.85rem; line-height:1.5;"></textarea>
                    </div>
                    <div style="display:flex; justify-content:flex-end; gap:10px; margin-top:10px;">
                        <button class="btn btn-secondary" id="btnCancelModal" style="padding:8px 16px; font-size:0.8rem; border-radius:6px;">Hủy bỏ</button>
                        <button class="btn btn-primary" id="btnSaveModal" style="padding:8px 20px; font-size:0.8rem; border-radius:6px;">Lưu ghi chú</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- SECTION 7: ERP DETAILED REVENUE REPORT -->
        <div id="revenueReportSection" class="admin-section-content" style="display: none;">
            <!-- Breadcrumbs -->
            <div class="erp-breadcrumbs">
                <a href="index.php"><i class="fa-solid fa-house"></i> Trang chủ</a>
                <i class="fa-solid fa-chevron-right"></i>
                <span>Báo cáo</span>
                <i class="fa-solid fa-chevron-right"></i>
                <span>Doanh thu</span>
                <i class="fa-solid fa-chevron-right"></i>
                <span style="color: var(--color-cyan);">Theo thời gian</span>
            </div>

            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 25px;">
                <h2 style="font-size: 1.8rem; font-family: var(--font-heading);">Báo cáo Doanh thu <span class="gradient-text">Theo thời gian</span></h2>
            </div>

            <!-- ERP Filters Bar -->
            <div class="filter-bar" style="margin-bottom: 25px;">
                <div class="filter-left" style="gap:10px;">
                    <select class="dropdown-filter" id="repGroupBy" style="background:#0f0c1b; font-weight:600;">
                        <option value="day">Theo ngày</option>
                        <option value="week">Theo tuần</option>
                        <option value="month">Theo tháng</option>
                    </select>
                    
                    <div class="custom-date-picker active" style="background:rgba(8, 6, 18, 0.6); padding: 7px 12px; border-radius:10px;">
                        <input type="date" id="repStartDate" class="date-input" value="2026-06-01">
                        <span style="color:var(--color-text-muted); font-size:0.85rem;">đến</span>
                        <input type="date" id="repEndDate" class="date-input" value="2026-06-16">
                    </div>
                </div>

                <div class="filter-right" style="gap:10px;">
                    <select class="dropdown-filter" id="repFilterBrand">
                        <option value="all">Thương hiệu (Tất cả)</option>
                        <option value="asus">ASUS ROG</option>
                        <option value="apple">Apple MacBook</option>
                        <option value="dell">Dell XPS</option>
                        <option value="msi">MSI Gaming</option>
                        <option value="hp">HP Spectre</option>
                    </select>

                    <select class="dropdown-filter" id="repFilterCategory">
                        <option value="all">Danh mục (Tất cả)</option>
                        <option value="gaming">Laptop Gaming</option>
                        <option value="office">Laptop Văn phòng</option>
                        <option value="premium">Ultrabook Cao cấp</option>
                    </select>

                    <button id="btnApplyReportFilters" class="btn-filter-green">
                        <i class="fa-solid fa-circle-check"></i> Lọc số liệu
                    </button>
                </div>
            </div>

            <!-- Chart Box -->
            <div class="glass-panel chart-container" style="margin-bottom: 25px; padding: 24px;">
                <h4 style="color: var(--color-cyan); margin-bottom: 20px; font-family: var(--font-heading); display:flex; align-items:center; gap:8px;">
                    <i class="fa-solid fa-chart-line"></i> Biểu đồ liên kết (Stacked Bar & Lợi nhuận)
                </h4>
                <div class="chart-wrapper" style="height: 320px;">
                    <canvas id="revenueReportChart"></canvas>
                </div>
            </div>

            <!-- ERP Accounting Grid -->
            <div class="glass-panel" style="padding: 24px; margin-bottom: 30px;">
                <!-- Action menu bar -->
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 15px; flex-wrap:wrap; gap:10px;">
                    <div class="action-dropdown-container">
                        <button class="btn btn-secondary" id="btnReportActions" style="padding:8px 18px; font-size:0.8rem; border-radius:6px; display:inline-flex; align-items:center; gap:8px;">
                            Thao tác <i class="fa-solid fa-chevron-down" style="font-size:0.7rem;"></i>
                        </button>
                        <div class="dropdown-menu-list" id="reportActionsMenu">
                            <button class="dropdown-menu-item-btn" id="btnExportRepExcel"><i class="fa-solid fa-file-excel" style="color:#00a852; margin-right:8px;"></i> Xuất file Excel (CSV)</button>
                            <button class="dropdown-menu-item-btn" id="btnExportRepChart"><i class="fa-solid fa-image" style="color:var(--color-pink); margin-right:8px;"></i> Tải ảnh biểu đồ (PNG)</button>
                        </div>
                    </div>
                    
                    <span style="font-size:0.8rem; color:var(--color-text-muted);"><i class="fa-solid fa-circle-info"></i> Nhập vào các con số liên kết màu xanh dưới đây để mở xem danh sách hóa đơn chi tiết.</span>
                </div>

                <!-- Table -->
                <div class="table-responsive">
                    <table class="erp-table">
                        <thead>
                           <tr>
                               <th style="width: 50px; text-align:center;">#</th>
                               <th>Thời gian</th>
                               <th>Đơn thành công</th>
                               <th>Bán lẻ (đ)</th>
                               <th>Bán sỉ (đ)</th>
                               <th>Phí trả hàng (đ)</th>
                               <th>Chiết khấu (đ)</th>
                               <th>Tiêu điểm (đ)</th>
                               <th>Doanh thu (đ)</th>
                               <th>Giá vốn (đ)</th>
                               <th>Lợi nhuận (đ)</th>
                           </tr>
                       </thead>
                       <tbody id="erpReportTableBody">
                           <!-- Hàng Tổng cộng (Total) -->
                           <tr class="erp-row-total" id="rowRepTotal">
                               <td style="text-align:center;">[1]</td>
                               <td><strong>Tổng</strong></td>
                               <td id="repTotalOrders" class="clickable-cell-val">0</td>
                               <td id="repTotalRetail" class="clickable-cell-val">0</td>
                               <td id="repTotalWholesale" class="clickable-cell-val">0</td>
                               <td id="repTotalReturn">0</td>
                               <td id="repTotalDiscount">0</td>
                               <td id="repTotalPoints">0</td>
                               <td id="repTotalRevenue" style="color: #00e676; font-weight:700;">0</td>
                               <td id="repTotalCogs">0</td>
                               <td id="repTotalProfit" style="color: var(--color-cyan); font-weight:700;">0</td>
                           </tr>
                           <!-- Hàng Trung bình (Average) -->
                           <tr class="erp-row-avg" id="rowRepAvg">
                               <td style="text-align:center;">[2]</td>
                               <td><strong>Trung bình</strong></td>
                               <td id="repAvgOrders">0</td>
                               <td id="repAvgRetail">0</td>
                               <td id="repAvgWholesale">0</td>
                               <td id="repAvgReturn">0</td>
                               <td id="repAvgDiscount">0</td>
                               <td id="repAvgPoints">0</td>
                               <td id="repAvgRevenue" style="color: #00e676;">0</td>
                               <td id="repAvgCogs">0</td>
                               <td id="repAvgProfit" style="color: var(--color-cyan);">0</td>
                           </tr>
                           <!-- Hàng Tỷ lệ / Tổng (%) -->
                           <tr class="erp-row-ratio" id="rowRepRatio">
                               <td style="text-align:center;">[3]</td>
                               <td><strong>Tỷ lệ / Tổng</strong></td>
                               <td id="repRatioOrders">-</td>
                               <td id="repRatioRetail">0%</td>
                               <td id="repRatioWholesale">0%</td>
                               <td id="repRatioReturn">0%</td>
                               <td id="repRatioDiscount">0%</td>
                               <td id="repRatioPoints">0%</td>
                               <td id="repRatioRevenue">0%</td>
                               <td id="repRatioCogs">0%</td>
                               <td id="repRatioProfit">0%</td>
                           </tr>
                           <!-- Dữ liệu chi tiết từng ngày sẽ được render động -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Modal Chi Tiết Đơn Hàng Từng Ngày (Drilldown) -->
        <div class="modal-overlay" id="repDetailModal">
            <div class="explain-modal modal-large glass-panel">
                <div class="modal-header">
                    <h3 class="modal-title" style="color: var(--color-cyan);"><i class="fa-solid fa-list-check"></i> Danh sách đơn hàng chi tiết - Ngày <span id="repDetailModalDay">01/10</span></h3>
                    <button class="btn-close-modal" id="repDetailModalClose">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                        <table class="detail-transaction-table">
                            <thead>
                                <tr>
                                    <th>STT</th>
                                    <th>Mã đơn</th>
                                    <th>Khách hàng</th>
                                    <th>Loại mua</th>
                                    <th>Sản phẩm & SL</th>
                                    <th>Chiết khấu (đ)</th>
                                    <th>Điểm dùng (đ)</th>
                                    <th>Thực thu (đ)</th>
                                    <th>Trạng thái</th>
                                </tr>
                            </thead>
                            <tbody id="repDetailModalTableBody">
                                <tr>
                                    <td colspan="9" style="text-align: center; color: var(--color-text-muted);">Đang truy vấn hóa đơn chi tiết...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div style="display:flex; justify-content:flex-end; margin-top: 15px;">
                        <button class="btn btn-secondary" id="btnRepDetailModalCloseBtn" style="padding: 8px 20px; font-size: 0.8rem; border-radius: 6px;">Đóng hộp thoại</button>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- explainModal remains here -->
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    // Menu tab switching
    const menuItems = document.querySelectorAll('.admin-menu-item');
    const sections = document.querySelectorAll('.admin-section-content');

    menuItems.forEach(item => {
        item.addEventListener('click', () => {
            const targetId = item.getAttribute('data-target');
            
            // Active menu UI
            menuItems.forEach(mi => mi.classList.remove('active'));
            item.classList.add('active');
            
            // Show target section
            sections.forEach(sec => {
                if (sec.id === targetId) {
                    sec.style.display = 'block';
                } else {
                    sec.style.display = 'none';
                }
            });
        });
    });

    // Charts objects storage for update/destruction
    let zoneChart = null;
    let hourChart = null;

    // Load Stats and data
    function loadAdminData() {
        fetch('api/admin_stats.php')
        .then(res => res.json())
        .then(resData => {
            if (resData.status === 'success') {
                const data = resData.data;
                
                // 1. Cập nhật các thẻ thống kê tổng quan
                document.getElementById('statRevenue').textContent = formatVnd(data.summary.revenue);
                document.getElementById('statTickets').textContent = data.summary.tickets_sold;
                document.getElementById('statUsers').textContent = data.summary.users_count;
                document.getElementById('statBots').textContent = data.summary.bot_ratio + '%';
                
                // 2. Cập nhật báo cáo AI
                document.getElementById('aiStatsReport').innerHTML = formatMarkdown(data.ai_report);
                
                // 3. Render biểu đồ phân bố Zone (Chart.js Doughnut)
                renderZoneChart(data.zone_sales);
                
                // 4. Render biểu đồ giờ cao điểm (Chart.js Line)
                renderHourChart(data.hourly_sales);
                
                // 5. Render bảng danh sách đơn hàng
                renderOrdersTable(data.recent_bookings);
                
                // 6. Render bảng log bot
                renderBotLogsTable(data.bot_logs);
                
            } else {
                showToast(resData.message, 'error');
            }
        })
        .catch(err => {
            showToast('Lỗi khi tải thông tin quản trị.', 'error');
        });
    }

    // Tự động tải khi mở trang
    loadAdminData();

    // Sự kiện nút Refresh
    document.getElementById('btnRefreshStats').addEventListener('click', () => {
        showToast('Đang làm mới số liệu thống kê...', 'info');
        loadAdminData();
    });

    // Vẽ biểu đồ Zone Chart
    function renderZoneChart(zoneSales) {
        const ctx = document.getElementById('zoneChart').getContext('2d');
        
        if (zoneChart) zoneChart.destroy();
        
        const labels = zoneSales.map(z => z.name);
        const ticketCounts = zoneSales.map(z => z.sold_count);
        
        zoneChart = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: labels,
                datasets: [{
                    data: ticketCounts,
                    backgroundColor: [
                        '#ffaa00', // VVIP
                        '#8a2be2', // VIP
                        '#1e69ff', // Standard
                        '#00e676'  // Balcony
                    ],
                    borderWidth: 1,
                    borderColor: 'rgba(255,255,255,0.1)'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'right',
                        labels: { color: '#ccc', font: { family: 'Plus Jakarta Sans', size: 11 } }
                    }
                }
            }
        });
    }

    // Vẽ biểu đồ Giờ Cao Điểm
    function renderHourChart(hourlySales) {
        const ctx = document.getElementById('hourChart').getContext('2d');
        
        if (hourChart) hourChart.destroy();

        // Chuẩn bị 24 giờ mặc định
        const hours = Array.from({length: 24}, (_, i) => i + 'h');
        const ordersData = Array(24).fill(0);
        
        hourlySales.forEach(s => {
            ordersData[s.hour_num] = s.orders_count;
        });

        hourChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: hours,
                datasets: [{
                    label: 'Số lượng đơn mua',
                    data: ordersData,
                    borderColor: '#ff007f',
                    backgroundColor: 'rgba(255, 0, 127, 0.1)',
                    tension: 0.4,
                    fill: true,
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    x: { grid: { color: 'rgba(255,255,255,0.03)' }, ticks: { color: '#888' } },
                    y: { grid: { color: 'rgba(255,255,255,0.03)' }, ticks: { color: '#888', stepSize: 1 } }
                }
            }
        });
    }

    // Render danh sách Đơn đặt vé
    function renderOrdersTable(bookings) {
        const tbody = document.getElementById('ordersTableBody');
        tbody.innerHTML = '';

        if (bookings.length === 0) {
            tbody.innerHTML = '<tr><td colspan="8" style="text-align:center; color:var(--color-text-muted);">Không có đơn đặt vé nào gần đây.</td></tr>';
            return;
        }

        bookings.forEach(b => {
            const tr = document.createElement('tr');
            
            // Badge Status
            let statusBadge = '';
            if (b.status === 'completed') statusBadge = '<span class="badge badge-success">Thành công</span>';
            else if (b.status === 'pending') statusBadge = '<span class="badge badge-pending">Chờ quét QR</span>';
            else statusBadge = '<span class="badge badge-danger">Đã hủy</span>';
            
            // Badge Bot Score
            let botBadge = '';
            const score = parseFloat(b.bot_score);
            if (b.is_bot == 1) {
                botBadge = `<span class="badge badge-danger" title="Phát hiện bot! (Score: ${score})">BOT BLOCK (Score: ${score})</span>`;
            } else if (score >= 0.4) {
                botBadge = `<span class="badge badge-pending" title="Nghi vấn hành vi nhanh (Score: ${score})">Nghi vấn (${score})</span>`;
            } else {
                botBadge = `<span class="badge badge-success" title="Người thật an toàn (Score: ${score})">Human (${score})</span>`;
            }

            // Nút thao tác nhanh cho Admin
            let actionButtons = '';
            if (b.status === 'pending') {
                actionButtons = `
                    <button class="btn btn-primary btn-confirm-order" data-id="${b.id}" style="padding:4px 8px; font-size:0.75rem; border-radius:4px;" title="Xác nhận thanh toán">
                        <i class="fa-solid fa-check"></i>
                    </button>
                    <button class="btn btn-danger btn-cancel-order" data-id="${b.id}" style="padding:4px 8px; font-size:0.75rem; border-radius:4px;" title="Hủy đơn & nhả ghế">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                `;
            } else {
                actionButtons = '<span style="color:var(--color-text-muted); font-size:0.75rem;">Không cần xử lý</span>';
            }

            tr.innerHTML = `
                <td><strong style="color:var(--color-cyan);">${b.booking_code}</strong></td>
                <td><strong>${escapeHtml(b.fullname)}</strong></td>
                <td>${escapeHtml(b.concert_title)}</td>
                <td style="font-weight:700; color:var(--color-pink);">${formatVnd(b.total_price)}</td>
                <td>${statusBadge}</td>
                <td>${botBadge}</td>
                <td>${formatDate(b.created_at)}</td>
                <td><div style="display:flex; gap:6px;">${actionButtons}</div></td>
            `;

            // Đăng ký sự kiện nút bấm xác nhận
            const confirmBtn = tr.querySelector('.btn-confirm-order');
            if (confirmBtn) {
                confirmBtn.addEventListener('click', () => {
                    if (confirm(`Xác nhận khách hàng đã chuyển khoản thành công cho đơn vé ${b.booking_code}?`)) {
                        updateBookingStatus(b.id, 'confirm');
                    }
                });
            }

            // Đăng ký sự kiện nút bấm hủy đơn
            const cancelBtn = tr.querySelector('.btn-cancel-order');
            if (cancelBtn) {
                cancelBtn.addEventListener('click', () => {
                    if (confirm(`Bạn có chắc chắn muốn hủy đơn hàng ${b.booking_code}? Tất cả các ghế trong đơn sẽ được chuyển về trạng thái trống (available).`)) {
                        updateBookingStatus(b.id, 'cancel');
                    }
                });
            }

            tbody.appendChild(tr);
        });
    }

    // Hàm gọi API cập nhật trạng thái đơn đặt vé
    function updateBookingStatus(id, action) {
        fetch('api/admin_update_booking.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ booking_id: id, action: action })
        })
        .then(res => res.json())
        .then(resData => {
            if (resData.status === 'success') {
                showToast(resData.message, 'success');
                loadAdminData(); // Tải lại toàn bộ dữ liệu thống kê & đơn hàng
            } else {
                showToast(resData.message, 'error');
            }
        })
        .catch(err => {
            showToast('Lỗi khi cập nhật trạng thái đơn hàng.', 'error');
        });
    }

    // Render danh sách AI Bot log
    function renderBotLogsTable(logs) {
        const tbody = document.getElementById('botLogsTableBody');
        tbody.innerHTML = '';

        if (logs.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" style="text-align:center; color:var(--color-text-muted);">Không có hoạt động bot nào được ghi nhận.</td></tr>';
            return;
        }

        logs.forEach(l => {
            const tr = document.createElement('tr');
            
            // Nếu bị chặn, tô đỏ hàng
            if (l.is_blocked == 1) {
                tr.style.background = 'rgba(255, 51, 51, 0.05)';
            }

            const speedSeconds = parseInt(l.request_interval_ms) / 1000;
            const speedText = speedSeconds > 0 ? `${speedSeconds} giây` : 'N/A';
            const botScore = parseFloat(l.bot_score);

            let statusAction = '';
            if (l.is_blocked == 1) {
                statusAction = '<span class="badge badge-danger"><i class="fa-solid fa-ban"></i> ĐÃ CHẶN</span>';
            } else {
                statusAction = '<span class="badge badge-success"><i class="fa-solid fa-check"></i> CHO QUA</span>';
            }

            tr.innerHTML = `
                <td><code style="color:var(--color-cyan);">${l.ip_address}</code></td>
                <td><span style="font-size:0.75rem; color:var(--color-text-muted);" title="${escapeHtml(l.user_agent)}">${truncateString(l.user_agent, 45)}</span></td>
                <td style="font-weight:600; color:${speedSeconds < 3 ? 'var(--color-pink)' : 'inherit'}">${speedText}</td>
                <td><strong style="color:${botScore >= 0.7 ? 'var(--color-red)' : (botScore >= 0.4 ? 'var(--color-yellow)' : 'var(--color-green)')}">${botScore.toFixed(2)}</strong></td>
                <td>${statusAction}</td>
                <td>${formatDate(l.created_at)}</td>
            `;
            tbody.appendChild(tr);
        });
    }

    // AI sinh Email Marketing
    const btnGenerateEmail = document.getElementById('btnGenerateEmail');
    const mktConcertId = document.getElementById('mktConcertId');
    const mktPrompt = document.getElementById('mktPrompt');
    const emailPreviewBox = document.getElementById('emailPreviewBox');
    const emailActionButtons = document.getElementById('emailActionButtons');
    
    // Lưu tạm email tạo ra
    let generatedSubject = '';
    let generatedBody = '';

    btnGenerateEmail.addEventListener('click', () => {
        const prompt = mktPrompt.value.trim();
        const concertId = mktConcertId.value;

        if (!prompt) {
            showToast('Vui lòng điền nội dung yêu cầu chủ đề email.', 'info');
            return;
        }

        btnGenerateEmail.disabled = true;
        btnGenerateEmail.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> AI đang thiết kế email marketing...';
        emailPreviewBox.innerHTML = '<div style="text-align: center; color: var(--color-text-muted); margin-top: 100px;"><i class="fa-solid fa-brain-circuit fa-spin" style="font-size:40px; color:var(--color-cyan); margin-bottom:15px;"></i><p>AI đang phân tích thông tin concert và thiết kế mẫu email HTML tương ứng...</p></div>';
        emailActionButtons.style.display = 'none';

        fetch('api/admin_marketing.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                concert_id: concertId,
                prompt: prompt
            })
        })
        .then(res => res.json())
        .then(resData => {
            btnGenerateEmail.disabled = false;
            btnGenerateEmail.innerHTML = '<i class="fa-solid fa-sparkles"></i> Tạo Email Bằng AI';
            
            if (resData.status === 'success') {
                const email = resData.data;
                generatedSubject = email.subject;
                generatedBody = email.body;

                // Hiển thị nội dung
                emailPreviewBox.innerHTML = `
                    <div style="background:#1a1535; padding:12px; border-radius:6px; margin-bottom:15px; border:1px solid rgba(255,255,255,0.06);">
                        <strong style="color:var(--color-cyan);">Tiêu đề:</strong> ${escapeHtml(email.subject)}
                    </div>
                    <div style="background:white; border-radius:6px; padding:10px; border:1px solid #ddd; max-height:450px; overflow-y:auto;">
                        <iframe id="previewIframe" style="width:100%; border:none; min-height:400px;"></iframe>
                    </div>
                `;

                // Nhúng mã HTML email vào iframe để xem preview thực tế độc lập CSS
                const iframe = document.getElementById('previewIframe');
                const doc = iframe.contentDocument || iframe.contentWindow.document;
                doc.open();
                doc.write(email.body);
                doc.close();

                emailActionButtons.style.display = 'flex';
                showToast('AI đã khởi tạo mẫu email marketing HTML thành công!', 'success');
            } else {
                showToast(resData.message, 'error');
                emailPreviewBox.innerHTML = '<p style="color:var(--color-red); text-align:center; margin-top:50px;">Có lỗi xảy ra khi tạo email.</p>';
            }
        })
        .catch(err => {
            btnGenerateEmail.disabled = false;
            btnGenerateEmail.innerHTML = '<i class="fa-solid fa-sparkles"></i> Tạo Email Bằng AI';
            showToast('Lỗi kết nối server tạo email.', 'error');
        });
    });

    // Giả lập gửi email hàng loạt
    document.getElementById('btnSendMktEmail').addEventListener('click', () => {
        const btn = document.getElementById('btnSendMktEmail');
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> Đang phân phối email...';
        
        setTimeout(() => {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa-solid fa-paper-plane"></i> Gửi đến danh sách khách hàng';
            showToast(`Gửi Email thành công! Đã gửi mail tới tất cả thành viên đăng ký.`, 'success');
        }, 2000);
    });

    // QUẢN LÝ SHOW DIỄN (CRUD CONCERTS)
    const btnOpenAddConcertForm = document.getElementById('btnOpenAddConcertForm');
    const btnCancelAddConcert = document.getElementById('btnCancelAddConcert');
    const addConcertFormContainer = document.getElementById('addConcertFormContainer');
    const addConcertForm = document.getElementById('addConcertForm');
    const concertsTableBody = document.getElementById('concertsTableBody');

    // Toggle Form thêm concert
    btnOpenAddConcertForm.addEventListener('click', () => {
        addConcertFormContainer.style.display = 'block';
        btnOpenAddConcertForm.style.display = 'none';
        document.getElementById('addConcertTitle').focus();
    });

    btnCancelAddConcert.addEventListener('click', () => {
        addConcertFormContainer.style.display = 'none';
        btnOpenAddConcertForm.style.display = 'block';
        addConcertForm.reset();
    });

    // Hàm load danh sách Concerts
    function loadConcertsList() {
        fetch('api/get_concerts.php')
        .then(res => res.json())
        .then(resData => {
            if (resData.status === 'success') {
                renderConcertsTable(resData.data);
            }
        });
    }

    function renderConcertsTable(concerts) {
        concertsTableBody.innerHTML = '';
        if (concerts.length === 0) {
            concertsTableBody.innerHTML = '<tr><td colspan="5" style="text-align:center; color:var(--color-text-muted);">Không có show diễn nào.</td></tr>';
            return;
        }

        concerts.forEach(c => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td><img src="${escapeHtml(c.image_url)}" style="width:60px; height:45px; object-fit:cover; border-radius:4px; border:1px solid rgba(255,255,255,0.1);"></td>
                <td><strong>${escapeHtml(c.title)}</strong></td>
                <td>${formatDate(c.date_time)}</td>
                <td>${escapeHtml(c.location)}</td>
                <td>
                    <button class="btn btn-danger btn-delete-concert" data-id="${c.id}" style="padding:6px 12px; font-size:0.75rem; border-radius:4px;">
                        <i class="fa-solid fa-trash"></i> Xóa
                    </button>
                </td>
            `;
            
            // Xử lý nút xóa
            tr.querySelector('.btn-delete-concert').addEventListener('click', () => {
                if (confirm(`Bạn có chắc chắn muốn xóa show diễn "${c.title}"? Tất cả thông tin vé, ghế và đơn đặt vé liên quan cũng sẽ bị xóa vễn viễn.`)) {
                    deleteConcert(c.id);
                }
            });

            concertsTableBody.appendChild(tr);
        });
    }

    function deleteConcert(id) {
        fetch('api/admin_delete_concert.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ concert_id: id })
        })
        .then(res => res.json())
        .then(resData => {
            if (resData.status === 'success') {
                showToast(resData.message, 'success');
                loadConcertsList();
                loadAdminData(); // Cập nhật lại dropdown và thống kê
            } else {
                showToast(resData.message, 'error');
            }
        })
        .catch(err => {
            showToast('Lỗi khi xóa show diễn.', 'error');
        });
    }

    // Submit thêm show diễn mới
    addConcertForm.addEventListener('submit', (e) => {
        e.preventDefault();
        const formData = new FormData(addConcertForm);
        const data = Object.fromEntries(formData.entries());

        fetch('api/admin_create_concert.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        })
        .then(res => res.json())
        .then(resData => {
            if (resData.status === 'success') {
                showToast(resData.message, 'success');
                btnCancelAddConcert.click(); // Đóng form & reset
                loadConcertsList();
                loadAdminData(); // Cập nhật lại dropdown và thống kê
            } else {
                showToast(resData.message, 'error');
            }
        })
        .catch(err => {
            showToast('Lỗi khi lưu show diễn.', 'error');
        });
    });

    // Tải danh sách concert ban đầu
    loadConcertsList();

    // Các hàm phụ trợ
    function formatVnd(amount) {
        return parseInt(amount).toLocaleString('vi-VN') + ' đ';
    }

    function truncateString(str, num) {
        if (!str) return '';
        if (str.length <= num) return str;
        return str.slice(0, num) + '...';
    }

    function formatDate(dateStr) {
        const d = new Date(dateStr);
        return (d.getDate() < 10 ? '0' + d.getDate() : d.getDate()) + '/' + 
               ((d.getMonth()+1) < 10 ? '0' + (d.getMonth()+1) : (d.getMonth()+1)) + '/' + 
               d.getFullYear() + ' ' + 
               (d.getHours() < 10 ? '0' + d.getHours() : d.getHours()) + ':' + 
               (d.getMinutes() < 10 ? '0' + d.getMinutes() : d.getMinutes());
    }

    function escapeHtml(text) {
        if (!text) return '';
        const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return text.replace(/[&<>"']/g, m => map[m]);
    }

    function formatMarkdown(text) {
        if (!text) return '';
        // Parse markdown headers
        let formatted = text.replace(/### (.*?)$/gm, '<strong style="color:var(--color-cyan); font-size:1.1rem; display:block; margin-top:10px;">$1</strong>');
        // Parse markdown list *
        formatted = formatted.replace(/^\s*-\s\*\*(.*?)\*\*:(.*?)$/gm, '&bull; <strong style="color:var(--color-pink);">$1:</strong>$2');
        formatted = formatted.replace(/^\s*-\s(.*?)$/gm, '&bull; $1');
        // Parse inline strong **
        formatted = formatted.replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>');
        return formatted;
    }
});
</script>
<script src="js/laptop_stats.js"></script>
<script src="js/revenue_report.js"></script>

<?php require_once 'includes/footer.php'; ?>
