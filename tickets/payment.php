<?php
require_once 'includes/header.php';
require_once 'config/db.php';

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    echo "<script>window.location.href = 'login.php';</script>";
    exit;
}

$bookingId = isset($_GET['booking_id']) ? intval($_GET['booking_id']) : 0;

if ($bookingId <= 0) {
    echo "<script>window.location.href = 'index.php';</script>";
    exit;
}

$userId = $_SESSION['user_id'];

try {
    // Lấy thông tin đơn hàng và concert
    $stmt = $pdo->prepare("
        SELECT b.*, c.title as concert_title, c.location as concert_location, c.date_time as concert_time
        FROM bookings b
        JOIN concerts c ON b.concert_id = c.id
        WHERE b.id = ? AND b.user_id = ?
    ");
    $stmt->execute([$bookingId, $userId]);
    $booking = $stmt->fetch();

    if (!$booking) {
        echo "<script>window.location.href = 'index.php';</script>";
        exit;
    }

    // Nếu đơn hàng đã hoàn thành, chuyển hướng luôn sang trang xem vé
    if ($booking['status'] === 'completed') {
        echo "<script>window.location.href = 'tickets.php?booking_id=" . $bookingId . "';</script>";
        exit;
    }

    // Lấy chi tiết các ghế đặt
    $stmtDetails = $pdo->prepare("
        SELECT s.row_num, s.col_num, z.name as zone_name
        FROM booking_details bd
        JOIN seats s ON bd.seat_id = s.id
        JOIN zones z ON s.zone_id = z.id
        WHERE bd.booking_id = ?
    ");
    $stmtDetails->execute([$bookingId]);
    $details = $stmtDetails->fetchAll();

} catch (\PDOException $e) {
    die("Lỗi cơ sở dữ liệu: " . $e->getMessage());
}
?>

<div style="padding: 40px 5%; max-width: 900px; margin: auto;">
    <div class="glass-panel" style="padding: 40px; display: flex; gap: 40px; flex-wrap: wrap;">
        
        <!-- CỘT TRÁI: THÔNG TIN THANH TOÁN QR -->
        <div style="flex: 1.2; min-width: 320px; text-align: center; border-right: 1px solid rgba(255,255,255,0.06); padding-right: 20px;">
            <h2 style="font-family: var(--font-heading); margin-bottom: 5px;">Quét Mã <span class="gradient-text">VietQR</span></h2>
            <p style="font-size: 0.85rem; color: var(--color-text-muted); margin-bottom: 20px;">Sử dụng ứng dụng ngân hàng (Mobile Banking) để quét thanh toán</p>
            
            <div class="bank-qr-box">
                <!-- Đường quét hiệu ứng scan di chuyển -->
                <div class="qr-scanner-line"></div>
                <!-- Sử dụng API VietQR chuẩn (hoặc ảnh QR giả lập chất lượng cao) -->
                <!-- QR này chứa thông tin chuyển khoản giả lập để nhìn rất thực tế -->
                <img src="https://api.qrserver.com/v1/create-qr-code/?size=200x200&color=090909&data=STK:1903120688899|Bank:Techcombank|Name:HARMONYTIX%20GROUP|Amount:<?php echo intval($booking['total_price']); ?>|Info:<?php echo $booking['booking_code']; ?>" alt="VietQR Vietcombank">
            </div>
            
            <div style="margin-top: 15px; font-size: 0.85rem; color: var(--color-text-muted);">
                <p>Mã chuyển khoản: <strong style="color: var(--color-cyan);"><?php echo $booking['booking_code']; ?></strong></p>
                <p>Số tiền: <strong style="color: var(--color-pink);"><?php echo formatPrice($booking['total_price']); ?></strong></p>
            </div>
            
            <div class="glass-panel" style="margin-top: 25px; padding: 15px; background: rgba(0, 242, 254, 0.03); border-color: rgba(0, 242, 254, 0.15);">
                <div id="paymentStatusBox" style="font-weight: 600; font-size: 0.9rem; display: flex; align-items: center; justify-content: center; gap: 10px;">
                    <i class="fa-solid fa-spinner fa-spin" style="color: var(--color-cyan);"></i>
                    <span id="paymentStatusText">Đang chờ quét mã chuyển khoản...</span>
                </div>
            </div>
        </div>

        <!-- CỘT PHẢI: THÔNG TIN ĐƠN HÀNG & COUNTDOWN -->
        <div style="flex: 1; min-width: 280px; display: flex; flex-direction: column; justify-content: space-between;">
            <div>
                <span style="font-size: 0.8rem; color: var(--color-text-muted); text-transform: uppercase; letter-spacing: 1px;">Thanh toán hết hạn sau:</span>
                <div class="countdown-timer" id="countdownTimer">05:00</div>
                
                <div style="border-top: 1px solid rgba(255,255,255,0.06); padding-top: 20px; margin-top: 20px; display: flex; flex-direction: column; gap: 12px;">
                    <div>
                        <span style="font-size: 0.75rem; color: var(--color-text-muted); display: block;">Mã đặt chỗ:</span>
                        <strong style="font-size: 1.1rem; color: var(--color-cyan);"><?php echo $booking['booking_code']; ?></strong>
                    </div>
                    <div>
                        <span style="font-size: 0.75rem; color: var(--color-text-muted); display: block;">Tên concert:</span>
                        <span style="font-size: 0.9rem; font-weight: 600;"><?php echo htmlspecialchars($booking['concert_title']); ?></span>
                    </div>
                    <div>
                        <span style="font-size: 0.75rem; color: var(--color-text-muted); display: block;">Địa điểm:</span>
                        <span style="font-size: 0.85rem; color: var(--color-text-muted);"><?php echo htmlspecialchars($booking['concert_location']); ?></span>
                    </div>
                    <div>
                        <span style="font-size: 0.75rem; color: var(--color-text-muted); display: block;">Thời gian diễn:</span>
                        <span style="font-size: 0.85rem;"><?php echo date('H:i - d/m/Y', strtotime($booking['concert_time'])); ?></span>
                    </div>
                    
                    <div style="border-top: 1px dashed rgba(255,255,255,0.06); padding-top: 12px; margin-top: 8px;">
                        <span style="font-size: 0.75rem; color: var(--color-text-muted); display: block; margin-bottom: 5px;">Danh sách ghế giữ chỗ:</span>
                        <div style="display: flex; flex-wrap: wrap; gap: 6px;">
                            <?php foreach ($details as $seat): ?>
                                <span style="background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255,255,255,0.1); padding: 4px 10px; border-radius: 6px; font-size: 0.8rem; font-weight: 600;">
                                    <?php echo htmlspecialchars($seat['zone_name']); ?>: <?php echo htmlspecialchars($seat['row_num']); ?>-<?php echo htmlspecialchars($seat['col_num']); ?>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <div style="margin-top: 30px; font-size: 0.8rem; color: var(--color-text-muted); line-height: 1.4; display: flex; gap: 8px; align-items: flex-start; background: rgba(255, 255, 255, 0.02); padding: 12px; border-radius: 8px;">
                <i class="fa-solid fa-circle-question" style="color: var(--color-pink); margin-top: 2px;"></i>
                <span>Hệ thống đang chạy chế độ giả lập thanh toán. Vui lòng giữ nguyên màn hình, hệ thống sẽ tự động xác minh giao dịch thành công trong khoảng 5-7 giây!</span>
            </div>
        </div>

    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const bookingId = <?php echo $bookingId; ?>;
    
    // Countdown Timer 5:00
    let timeRemaining = 300; // 5 phút bằng giây
    const timerElement = document.getElementById('countdownTimer');
    
    const countdownInterval = setInterval(() => {
        timeRemaining--;
        if (timeRemaining <= 0) {
            clearInterval(countdownInterval);
            timerElement.textContent = "Hết hạn";
            showToast('Đơn đặt vé đã hết hạn thanh toán, ghế đã được giải phóng.', 'error');
            setTimeout(() => { window.location.href = 'index.php'; }, 2000);
            return;
        }
        
        const minutes = Math.floor(timeRemaining / 60);
        const seconds = timeRemaining % 60;
        timerElement.textContent = 
            (minutes < 10 ? '0' + minutes : minutes) + ':' + 
            (seconds < 10 ? '0' + seconds : seconds);
    }, 1000);

    // GIẢ LẬP TỰ ĐỘNG KHỚP LỆNH THANH TOÁN SAU KHI QUÉT MÃ QR (AUTOMATED CHECKOUT FLOW)
    const statusBox = document.getElementById('paymentStatusBox');
    const statusText = document.getElementById('paymentStatusText');

    // Bước 1: Chờ 4 giây, thông báo phát hiện giao dịch
    setTimeout(() => {
        statusBox.style.borderColor = 'var(--color-yellow)';
        statusBox.querySelector('i').className = 'fa-solid fa-spinner fa-spin';
        statusBox.querySelector('i').style.color = 'var(--color-yellow)';
        statusText.innerHTML = '<span style="color:var(--color-yellow);">Phát hiện giao dịch chuyển khoản! Đang đối soát thông tin đơn hàng...</span>';
        
        // Bước 2: Thêm 3 giây, gửi API xác nhận thanh toán lên DB
        setTimeout(() => {
            statusBox.style.borderColor = 'var(--color-green)';
            statusBox.querySelector('i').className = 'fa-solid fa-circle-notch fa-spin';
            statusBox.querySelector('i').style.color = 'var(--color-green)';
            statusText.innerHTML = '<span style="color:var(--color-green);">Khớp lệnh thành công! Đang kích hoạt vé điện tử...</span>';
            
            // Gọi API lưu trạng thái completed
            fetch('api/confirm_payment.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ booking_id: bookingId })
            })
            .then(res => res.json())
            .then(resData => {
                if (resData.status === 'success') {
                    clearInterval(countdownInterval);
                    
                    // Phát âm thanh bíp thành công giả lập (nếu trình duyệt cho phép)
                    try {
                        const audioCtx = new (window.AudioContext || window.webkitAudioContext)();
                        const osc = audioCtx.createOscillator();
                        const gain = audioCtx.createGain();
                        osc.connect(gain);
                        gain.connect(audioCtx.destination);
                        osc.type = 'sine';
                        osc.frequency.setValueAtTime(880, audioCtx.currentTime); // A5 note
                        gain.gain.setValueAtTime(0.1, audioCtx.currentTime);
                        osc.start();
                        osc.stop(audioCtx.currentTime + 0.15);
                    } catch(e) {}

                    showToast('Thanh toán thành công! Chúc bạn xem concert vui vẻ.', 'success');
                    
                    // Chuyển sang xem vé
                    setTimeout(() => {
                        window.location.href = `tickets.php?booking_id=${bookingId}`;
                    }, 1200);
                } else {
                    showToast(resData.message, 'error');
                }
            })
            .catch(err => {
                showToast('Lỗi kết nối server xác thực thanh toán.', 'error');
            });
            
        }, 3000);
        
    }, 4000);
});
</script>

<?php require_once 'includes/footer.php'; ?>
