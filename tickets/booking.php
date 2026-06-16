<?php
require_once 'includes/header.php';
require_once 'config/db.php';

$concertId = isset($_GET['concert_id']) ? intval($_GET['concert_id']) : 0;

if ($concertId <= 0) {
    echo "<script>window.location.href = 'index.php';</script>";
    exit;
}

try {
    // Lấy thông tin concert
    $stmt = $pdo->prepare("SELECT * FROM concerts WHERE id = ?");
    $stmt->execute([$concertId]);
    $concert = $stmt->fetch();

    if (!$concert) {
        echo "<script>window.location.href = 'index.php';</script>";
        exit;
    }

    // Lấy các khu vực vé (zones)
    $stmtZones = $pdo->prepare("SELECT * FROM zones WHERE concert_id = ? ORDER BY price DESC");
    $stmtZones->execute([$concertId]);
    $zones = $stmtZones->fetchAll();

} catch (\PDOException $e) {
    die("Lỗi kết nối cơ sở dữ liệu: " . $e->getMessage());
}
?>

<!-- Concert Banner -->
<div style="background: linear-gradient(rgba(8, 6, 18, 0.7), rgba(8, 6, 18, 0.95)), url('<?php echo htmlspecialchars($concert['image_url']); ?>') no-repeat center center/cover; padding: 50px 5% 30px 5%; border-bottom: 1px solid rgba(255,255,255,0.05);">
    <div style="max-width: 1200px; margin: auto; display: flex; gap: 30px; align-items: center; flex-wrap: wrap;">
        <div style="flex: 1; min-width: 300px;">
            <span style="color: var(--color-cyan); font-weight: 700; text-transform: uppercase; font-size: 0.8rem; letter-spacing: 2px;">Trang đặt vé chính thức</span>
            <h1 style="font-size: 2.2rem; margin: 10px 0 15px 0;"><?php echo htmlspecialchars($concert['title']); ?></h1>
            <p style="color: var(--color-text-muted); font-size: 0.95rem; margin-bottom: 15px;"><?php echo htmlspecialchars($concert['description']); ?></p>
            <div style="display: flex; gap: 20px; font-size: 0.85rem; flex-wrap: wrap;">
                <span><i class="fa-solid fa-calendar-days" style="color: var(--color-pink);"></i> <?php echo date('H:i - d/m/Y', strtotime($concert['date_time'])); ?></span>
                <span><i class="fa-solid fa-location-dot" style="color: var(--color-cyan);"></i> <?php echo htmlspecialchars($concert['location']); ?></span>
            </div>
        </div>
    </div>
</div>

<!-- Main Seating and Checkout section -->
<div class="seating-section">
    
    <!-- LEFT PANEL: Seat grid & Zone Selector & AI recommendation widget -->
    <div class="booking-panel glass-panel">
        
        <!-- AI RECOMMENDATION WIDGET -->
        <div class="ai-recommendation-widget">
            <h3 class="ai-widget-title">
                <i class="fa-solid fa-wand-magic-sparkles"></i> AI Tư Vấn & Gợi Ý Ghế Ngồi Tự Động
            </h3>
            <p style="font-size: 0.85rem; color: var(--color-text-muted); margin-bottom: 15px;">
                Nhập ngân sách và sở thích của bạn, AI sẽ đề xuất hạng vé và ghế ngồi phù hợp nhất trong thời gian thực.
            </p>
            <div class="ai-widget-form">
                <div class="ai-widget-input">
                    <label class="form-label" style="font-size: 0.75rem; color: var(--color-cyan);">Ngân sách hiện có (VNĐ)</label>
                    <input class="form-input" type="number" id="aiBudget" placeholder="Ví dụ: 2000000" style="padding: 8px 12px; font-size: 0.85rem;">
                </div>
                <div class="ai-widget-input" style="flex: 1.5;">
                    <label class="form-label" style="font-size: 0.75rem; color: var(--color-cyan);">Sở thích vị trí ngồi</label>
                    <select class="form-input" id="aiPreference" style="padding: 8px 12px; font-size: 0.85rem; background: #0f0c1b;">
                        <option value="gần sân khấu">Gần sân khấu (VIP, giao lưu tốt)</option>
                        <option value="tiết kiệm">Tiết kiệm chi phí nhất</option>
                        <option value="khán đài cao">Góc nhìn bao quát (Khán đài)</option>
                        <option value="tiêu chuẩn">Cân bằng chi phí và góc nhìn (Standard)</option>
                    </select>
                </div>
                <button type="button" id="btnRecommendAI" class="btn btn-primary" style="padding: 8px 20px; font-size: 0.85rem; border-radius: 8px; margin-top: auto; height: 38px;">
                    <i class="fa-solid fa-sparkles"></i> Phân tích
                </button>
            </div>
            
            <!-- AI Response Box (Hidden by default) -->
            <div id="aiResponseBox" style="margin-top: 15px; padding: 12px; background: rgba(0, 242, 254, 0.06); border: 1px dashed rgba(0, 242, 254, 0.3); border-radius: 8px; font-size: 0.85rem; line-height: 1.4; color: var(--color-text-main); display: none;">
                <div style="font-weight: 700; color: var(--color-cyan); margin-bottom: 5px;"><i class="fa-solid fa-brain-circuit"></i> AI Đề xuất:</div>
                <p id="aiResponseText"></p>
            </div>
        </div>

        <!-- ZONE SELECTOR -->
        <h3 style="margin-bottom: 15px; font-size: 1.2rem;"><i class="fa-solid fa-layer-group"></i> Chọn khu vực vé</h3>
        <div style="display: flex; gap: 10px; margin-bottom: 25px; overflow-x: auto; padding-bottom: 8px;">
            <?php foreach ($zones as $index => $zone): ?>
                <?php
                // Xác định class màu cho zone
                $zoneClass = 'standard-a';
                $nameLower = mb_strtolower($zone['name']);
                if (strpos($nameLower, 'vvip') !== false) $zoneClass = 'vvip';
                elseif (strpos($nameLower, 'vip') !== false) $zoneClass = 'vip';
                elseif (strpos($nameLower, 'balcony') !== false || strpos($nameLower, 'khán đài') !== false) $zoneClass = 'balcony';
                ?>
                <button class="btn btn-secondary zone-tab-btn" 
                        data-zone-id="<?php echo $zone['id']; ?>"
                        data-zone-class="<?php echo $zoneClass; ?>"
                        style="padding: 10px 18px; border-radius: 10px; font-size: 0.85rem; white-space: nowrap; display: flex; flex-direction: column; align-items: center; border-bottom: 3px solid transparent;">
                    <span style="font-weight: 700;"><?php echo htmlspecialchars($zone['name']); ?></span>
                    <span style="font-size: 0.75rem; color: var(--color-text-muted); margin-top: 4px;"><?php echo formatPrice($zone['price']); ?> (Còn <?php echo $zone['available_tickets']; ?>)</span>
                </button>
            <?php endforeach; ?>
        </div>

        <!-- SEAT GRID CONTAINER -->
        <div id="seatMapSection" style="display: none;">
            
            <!-- Legend indicators -->
            <div class="legend-container">
                <div class="legend-item"><span class="legend-color vvip"></span> <span>VVIP</span></div>
                <div class="legend-item"><span class="legend-color vip"></span> <span>VIP</span></div>
                <div class="legend-item"><span class="legend-color standard-a"></span> <span>Standard</span></div>
                <div class="legend-item"><span class="legend-color balcony"></span> <span>Balcony</span></div>
                <div class="legend-item"><span class="legend-color" style="background-color: #2a263d;"></span> <span>Đã bán</span></div>
                <div class="legend-item"><span class="legend-color" style="background: var(--color-pink);"></span> <span>Đang chọn</span></div>
                <div class="legend-item"><span class="legend-color" style="border: 2px solid var(--color-cyan);"></span> <span>AI khuyên dùng</span></div>
            </div>

            <!-- Stage -->
            <div class="stage-container">SÂN KHẤU / STAGE</div>

            <!-- Grid -->
            <div style="overflow-x: auto; background: rgba(0,0,0,0.15); border-radius: 12px; padding: 20px; border: 1px solid rgba(255,255,255,0.03);">
                <div class="seat-grid" id="seatGridElement"></div>
            </div>
            
        </div>

        <div id="selectZoneReminder" style="padding: 50px 0; text-align: center; color: var(--color-text-muted);">
            <i class="fa-solid fa-circle-info" style="font-size: 40px; margin-bottom: 15px; color: var(--color-cyan);"></i>
            <p>Vui lòng chọn một khu vực vé phía trên hoặc dùng AI tư vấn để bắt đầu chọn chỗ ngồi.</p>
        </div>

    </div>

    <!-- RIGHT PANEL: Booking summary & Checkout -->
    <div class="checkout-panel glass-panel">
        <h3 style="border-bottom: 1px solid rgba(255,255,255,0.08); padding-bottom: 15px; margin-bottom: 20px; font-size: 1.2rem;"><i class="fa-solid fa-cart-shopping"></i> Thông tin đặt vé</h3>
        
        <div style="margin-bottom: 20px; display: flex; flex-direction: column; gap: 10px;">
            <div>
                <span style="font-size: 0.8rem; color: var(--color-text-muted); display: block;">Sự kiện:</span>
                <strong style="font-size: 0.95rem; color: #fff;"><?php echo htmlspecialchars($concert['title']); ?></strong>
            </div>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                <div>
                    <span style="font-size: 0.8rem; color: var(--color-text-muted); display: block;">Ngày diễn:</span>
                    <span style="font-size: 0.85rem; font-weight: 600;"><?php echo date('d/m/Y', strtotime($concert['date_time'])); ?></span>
                </div>
                <div>
                    <span style="font-size: 0.8rem; color: var(--color-text-muted); display: block;">Thời gian:</span>
                    <span style="font-size: 0.85rem; font-weight: 600;"><?php echo date('H:i', strtotime($concert['date_time'])); ?></span>
                </div>
            </div>
        </div>

        <div style="border-top: 1px solid rgba(255,255,255,0.06); padding-top: 15px; margin-bottom: 25px;">
            <span style="font-size: 0.8rem; color: var(--color-text-muted); display: block; margin-bottom: 10px;">Các ghế đã chọn:</span>
            <div id="selectedSeatsList" style="display: flex; flex-direction: column; gap: 8px; max-height: 150px; overflow-y: auto;">
                <p style="font-size: 0.85rem; color: var(--color-text-muted); font-style: italic;">Chưa chọn ghế nào</p>
            </div>
        </div>

        <div style="border-top: 1px dashed rgba(255,255,255,0.1); padding-top: 20px; margin-bottom: 30px; display: flex; justify-content: space-between; align-items: baseline;">
            <span style="font-weight: 600; font-size: 0.9rem;">Tổng số tiền:</span>
            <span id="totalPriceText" style="font-size: 1.5rem; font-weight: 800; color: var(--color-cyan); font-family: var(--font-heading); text-shadow: var(--shadow-neon-cyan);">0 đ</span>
        </div>

        <?php if (isset($_SESSION['user_id'])): ?>
            <button id="btnCheckout" class="btn btn-primary" style="width: 100%; border-radius: 10px;" disabled>
                <i class="fa-solid fa-credit-card"></i> Tiến hành Đặt vé
            </button>
        <?php else: ?>
            <a href="login.php" class="btn btn-secondary" style="width: 100%; border-radius: 10px; text-align: center; color: var(--color-pink); border-color: var(--color-pink);">
                <i class="fa-solid fa-lock"></i> Đăng nhập để đặt vé
            </a>
        <?php endif; ?>
        
        <div style="margin-top: 15px; font-size: 0.75rem; color: var(--color-text-muted); text-align: center; line-height: 1.4;">
            <i class="fa-solid fa-shield-halved" style="color: var(--color-green);"></i> Hệ thống bảo vệ bởi AI Anti-Bot. Hành vi spam click tự động sẽ bị chặn truy cập.
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const startTime = Date.now(); // Thời gian tải trang (để đo thời gian chọn vé chống bot)
    const concertId = <?php echo $concertId; ?>;
    let selectedSeats = []; // Mảng đối tượng { id, row, col, price, zone_name }
    let currentZoneId = null;
    let currentZoneClass = '';

    const zoneButtons = document.querySelectorAll('.zone-tab-btn');
    const selectReminder = document.getElementById('selectZoneReminder');
    const seatMapSection = document.getElementById('seatMapSection');
    const seatGridElement = document.getElementById('seatGridElement');
    
    const selectedSeatsList = document.getElementById('selectedSeatsList');
    const totalPriceText = document.getElementById('totalPriceText');
    const btnCheckout = document.getElementById('btnCheckout');
    
    // AI Elements
    const btnRecommendAI = document.getElementById('btnRecommendAI');
    const aiBudget = document.getElementById('aiBudget');
    const aiPreference = document.getElementById('aiPreference');
    const aiResponseBox = document.getElementById('aiResponseBox');
    const aiResponseText = document.getElementById('aiResponseText');

    // Sự kiện click Tab Zone
    zoneButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            const zoneId = btn.getAttribute('data-zone-id');
            const zoneClass = btn.getAttribute('data-zone-class');
            switchZone(zoneId, zoneClass);
        });
    });

    function switchZone(zoneId, zoneClass) {
        currentZoneId = zoneId;
        currentZoneClass = zoneClass;
        
        // Cập nhật UI Active tab
        zoneButtons.forEach(b => {
            if (b.getAttribute('data-zone-id') == zoneId) {
                b.style.borderBottomColor = 'var(--color-cyan)';
                b.style.background = 'rgba(0, 242, 254, 0.05)';
            } else {
                b.style.borderBottomColor = 'transparent';
                b.style.background = 'rgba(255, 255, 255, 0.05)';
            }
        });

        // Tải sơ đồ ghế
        fetch(`api/get_seats.php?zone_id=${zoneId}`)
        .then(res => res.json())
        .then(resData => {
            if (resData.status === 'success') {
                selectReminder.style.display = 'none';
                seatMapSection.style.display = 'block';
                renderSeats(resData.data.zone, resData.data.seats, zoneClass);
            } else {
                showToast(resData.message, 'error');
            }
        })
        .catch(err => {
            showToast('Không thể tải sơ đồ ghế ngồi.', 'error');
        });
    }

    // Render lưới ghế
    function renderSeats(zone, seats, zoneClass) {
        seatGridElement.innerHTML = '';
        
        // Nhóm ghế theo hàng
        const rows = {};
        seats.forEach(seat => {
            if (!rows[seat.row_num]) {
                rows[seat.row_num] = [];
            }
            rows[seat.row_num].push(seat);
        });

        // Vẽ từng hàng ghế
        for (const rowLabel in rows) {
            const rowDiv = document.createElement('div');
            rowDiv.className = 'seat-row';
            
            // Tên hàng bên trái
            const labelSpan = document.createElement('span');
            labelSpan.className = 'row-name';
            labelSpan.textContent = rowLabel;
            rowDiv.appendChild(labelSpan);
            
            // Vẽ các ghế trong hàng
            rows[rowLabel].forEach(seat => {
                const seatDiv = document.createElement('div');
                
                // Class cơ bản
                let seatClasses = `seat ${zoneClass} ${seat.status}`;
                
                // Nếu ghế đã chọn trước đó, giữ nguyên trạng thái selected
                const isAlreadySelected = selectedSeats.some(s => s.id == seat.id);
                if (isAlreadySelected) {
                    seatClasses += ' selected';
                }

                // Nếu có glow gợi ý AI
                if (window.aiRecommendedZoneId && window.aiRecommendedZoneId == zone.id && seat.status === 'available') {
                    seatClasses += ' recommended-glow';
                }

                seatDiv.className = seatClasses;
                seatDiv.textContent = seat.col_num;
                seatDiv.setAttribute('data-seat-id', seat.id);
                seatDiv.setAttribute('data-price', zone.price);
                seatDiv.setAttribute('data-row', seat.row_num);
                seatDiv.setAttribute('data-col', seat.col_num);
                seatDiv.setAttribute('data-zone-name', zone.name);
                
                if (seat.status === 'available') {
                    seatDiv.addEventListener('click', () => {
                        toggleSeatSelection(seatDiv, seat.id, seat.row_num, seat.col_num, zone.price, zone.name);
                    });
                }
                
                rowDiv.appendChild(seatDiv);
            });
            
            seatGridElement.appendChild(rowDiv);
        }
    }

    // Toggle chọn ghế
    function toggleSeatSelection(element, id, row, col, price, zoneName) {
        const index = selectedSeats.findIndex(s => s.id == id);
        
        if (index > -1) {
            // Hủy chọn
            selectedSeats.splice(index, 1);
            element.classList.remove('selected');
        } else {
            // Chọn thêm (giới hạn tối đa 6 vé)
            if (selectedSeats.length >= 6) {
                showToast('Bạn chỉ được chọn tối đa 6 ghế trong một giao dịch.', 'info');
                return;
            }
            selectedSeats.push({ id, row, col, price, zone_name: zoneName });
            element.classList.add('selected');
        }

        updateCheckoutSummary();
    }

    // Cập nhật khung thanh toán
    function updateCheckoutSummary() {
        selectedSeatsList.innerHTML = '';
        let total = 0;

        if (selectedSeats.length === 0) {
            selectedSeatsList.innerHTML = '<p style="font-size: 0.85rem; color: var(--color-text-muted); font-style: italic;">Chưa chọn ghế nào</p>';
            totalPriceText.textContent = '0 đ';
            if (btnCheckout) btnCheckout.disabled = true;
            return;
        }

        selectedSeats.forEach(s => {
            total += parseFloat(s.price);
            
            const item = document.createElement('div');
            item.style.display = 'flex';
            item.style.justify = 'space-between';
            item.style.alignItems = 'center';
            item.style.background = 'rgba(255,255,255,0.03)';
            item.style.padding = '8px 12px';
            item.style.borderRadius = '8px';
            item.style.fontSize = '0.85rem';
            
            item.innerHTML = `
                <div>
                    <span style="font-weight:700;">Hàng ${s.row} - Ghế ${s.col}</span>
                    <span style="display:block; font-size:0.75rem; color:var(--color-text-muted);">${s.zone_name}</span>
                </div>
                <strong style="color:var(--color-pink);">${formatVnd(s.price)}</strong>
            `;
            
            selectedSeatsList.appendChild(item);
        });

        totalPriceText.textContent = formatVnd(total);
        if (btnCheckout) btnCheckout.disabled = false;
    }

    // Trợ lý gợi ý vé AI
    btnRecommendAI.addEventListener('click', () => {
        const budget = aiBudget.value.trim();
        const preference = aiPreference.value;

        if (!budget || budget <= 0) {
            showToast('Vui lòng nhập ngân sách hợp lệ.', 'info');
            return;
        }

        // Hiện hiệu ứng chờ
        aiResponseBox.style.display = 'block';
        aiResponseText.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Trợ lý AI đang phân tích dữ liệu sơ đồ ghế...';
        
        fetch('api/ai_recommend.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                concert_id: concertId,
                budget: parseFloat(budget),
                preference: preference
            })
        })
        .then(res => res.json())
        .then(resData => {
            if (resData.status === 'success') {
                const rec = resData.data;
                aiResponseText.textContent = rec.explanation;
                
                // Đánh dấu zone được AI đề xuất để highlight
                window.aiRecommendedZoneId = rec.recommended_zone_id;
                
                // Tự động nhảy sang tab của Zone được đề xuất
                const targetBtn = document.querySelector(`.zone-tab-btn[data-zone-id="${rec.recommended_zone_id}"]`);
                if (targetBtn) {
                    targetBtn.click();
                    showToast('AI đã tự động chọn khu vực tối ưu nhất cho bạn!', 'success');
                } else {
                    // Nếu zone khuyên dùng nằm ngoài budget nhưng được gợi ý, ta vẫn load sơ đồ nếu có
                    switchZone(rec.recommended_zone_id, 'standard-a');
                }
            } else {
                aiResponseText.textContent = 'Rất tiếc, AI gặp lỗi khi phân tích đề xuất.';
            }
        })
        .catch(err => {
            aiResponseText.textContent = 'Lỗi kết nối máy chủ tư vấn.';
        });
    });

    // Xử lý checkout thanh toán (Có đo tốc độ thao tác chống Bot)
    if (btnCheckout) {
        btnCheckout.addEventListener('click', () => {
            const timeSpentMs = Date.now() - startTime; // Tính milliseconds người dùng chọn vé từ khi load trang

            btnCheckout.disabled = true;
            btnCheckout.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Đang phân tích bảo mật & đặt chỗ...';

            const seatIds = selectedSeats.map(s => s.id);

            fetch('api/book_tickets.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    concert_id: concertId,
                    seat_ids: seatIds,
                    time_spent_ms: timeSpentMs
                })
            })
            .then(res => {
                // Kiểm tra nếu lỗi 403 (Chặn bởi Bot Protection)
                if (res.status === 403) {
                    return res.json().then(errData => {
                        throw new Error(JSON.stringify(errData));
                    });
                }
                return res.json();
            })
            .then(resData => {
                if (resData.status === 'success') {
                    showToast('Đã giữ ghế thành công! Chuyển hướng thanh toán...', 'success');
                    setTimeout(() => {
                        window.location.href = `payment.php?booking_id=${resData.data.booking_id}`;
                    }, 1200);
                } else {
                    showToast(resData.message, 'error');
                    btnCheckout.disabled = false;
                    btnCheckout.innerHTML = '<i class="fa-solid fa-credit-card"></i> Tiến hành Đặt vé';
                }
            })
            .catch(err => {
                btnCheckout.disabled = false;
                btnCheckout.innerHTML = '<i class="fa-solid fa-credit-card"></i> Tiến hành Đặt vé';
                
                try {
                    // Thử parse thông tin chặn bot từ AI
                    const errObj = JSON.parse(err.message);
                    if (errObj.ai_analysis) {
                        showToast(errObj.message, 'error');
                        aiResponseBox.style.display = 'block';
                        aiResponseBox.style.borderColor = 'var(--color-pink)';
                        aiResponseBox.style.background = 'rgba(255, 0, 127, 0.05)';
                        document.getElementById('aiBudget').scrollIntoView({ behavior: 'smooth' });
                        
                        aiResponseText.innerHTML = `
                            <strong style="color:var(--color-pink);"><i class="fa-solid fa-user-ninja"></i> Báo động Hệ thống bảo mật (AI Bot Blocker):</strong><br>
                            Điểm Bot: <strong style="color:var(--color-pink);">${errObj.ai_analysis.bot_score}</strong><br>
                            Lý do: ${errObj.ai_analysis.explanation}<br><br>
                            <span style="color:#aaa;">Vui lòng tải lại trang và thao tác đặt vé bình thường để tránh bị hiểu nhầm là tập lệnh tự động.</span>
                        `;
                    } else {
                        showToast(errObj.message || 'Lỗi đặt vé', 'error');
                    }
                } catch(e) {
                    showToast('Ghế đã bị người khác giữ hoặc hệ thống bị quá tải.', 'error');
                }
            });
        });
    }

    // Các hàm phụ trợ format
    function formatVnd(amount) {
        return parseInt(amount).toLocaleString('vi-VN') + ' đ';
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>
