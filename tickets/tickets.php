<?php
require_once 'includes/header.php';
require_once 'config/db.php';

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    echo "<script>window.location.href = 'login.php';</script>";
    exit;
}

$userId = $_SESSION['user_id'];
$bookingId = isset($_GET['booking_id']) ? intval($_GET['booking_id']) : 0;

$bookingDetail = null;
$seatsBooked = [];

try {
    // 1. Nếu muốn xem chi tiết một vé cụ thể
    if ($bookingId > 0) {
        $stmt = $pdo->prepare("
            SELECT b.*, c.title as concert_title, c.location as concert_location, c.date_time as concert_time, u.fullname, u.email
            FROM bookings b
            JOIN concerts c ON b.concert_id = c.id
            JOIN users u ON b.user_id = u.id
            WHERE b.id = ? AND b.user_id = ?
        ");
        $stmt->execute([$bookingId, $userId]);
        $bookingDetail = $stmt->fetch();

        if ($bookingDetail) {
            // Lấy danh sách các ghế trong vé
            $stmtSeats = $pdo->prepare("
                SELECT s.row_num, s.col_num, z.name as zone_name
                FROM booking_details bd
                JOIN seats s ON bd.seat_id = s.id
                JOIN zones z ON s.zone_id = z.id
                WHERE bd.booking_id = ?
            ");
            $stmtSeats->execute([$bookingId]);
            $seatsBooked = $stmtSeats->fetchAll();
        }
    }

    // 2. Luôn lấy danh sách tất cả các vé của user này để hiển thị lịch sử
    $stmtHistory = $pdo->prepare("
        SELECT b.id, b.booking_code, c.title as concert_title, b.total_price, b.status, b.created_at
        FROM bookings b
        JOIN concerts c ON b.concert_id = c.id
        WHERE b.user_id = ?
        ORDER BY b.created_at DESC
    ");
    $stmtHistory->execute([$userId]);
    $historyBookings = $stmtHistory->fetchAll();

} catch (\PDOException $e) {
    die("Lỗi cơ sở dữ liệu: " . $e->getMessage());
}
?>

<div style="padding: 40px 5%; max-width: 1100px; margin: auto;">

    <!-- XEM CHI TIẾT VÉ ĐIỆN TỬ NẾU ĐƯỢC CHỌN -->
    <?php if ($bookingDetail): ?>
        <div style="margin-bottom: 50px;" class="no-print">
            <a href="tickets.php" style="color: var(--color-cyan); font-size: 0.9rem;"><i class="fa-solid fa-arrow-left"></i> Quay lại Lịch sử mua vé</a>
        </div>

        <h2 style="text-align: center; margin-bottom: 25px; font-family: var(--font-heading); font-size: 1.8rem;" class="no-print">
            Vé Điện Tử <span class="gradient-text">E-Ticket</span> Của Bạn
        </h2>

        <!-- TICKET VIEW CARD -->
        <div class="ticket-card-view glass-panel">
            <div class="ticket-header">
                <span style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 2px; color: var(--color-cyan); font-weight: 700;">Vé Vào Cổng Chính Thức</span>
                <h3 style="font-size: 1.4rem; color: #fff; margin: 8px 0;"><?php echo htmlspecialchars($bookingDetail['concert_title']); ?></h3>
                <p style="font-size: 0.85rem; color: #ccc;"><i class="fa-solid fa-location-dot"></i> <?php echo htmlspecialchars($bookingDetail['concert_location']); ?></p>
            </div>
            
            <div class="ticket-body">
                <!-- QR Code (Tạo trực tiếp thông qua API QR Server) -->
                <div style="text-align: center; width: 100%; margin-bottom: 15px;">
                    <div class="ticket-qr">
                        <img src="https://api.qrserver.com/v1/create-qr-code/?size=120x120&data=<?php echo urlencode($bookingDetail['booking_code']); ?>&color=090909" alt="Ticket QR Code">
                    </div>
                    <span style="display:block; font-size:1.1rem; font-weight:800; font-family:var(--font-heading); color:var(--color-pink); letter-spacing:1px; margin-top:8px;">
                        <?php echo $bookingDetail['booking_code']; ?>
                    </span>
                    <span style="font-size:0.75rem; color:var(--color-text-muted);">Trạng thái: 
                        <?php if ($bookingDetail['status'] === 'completed'): ?>
                            <strong style="color:var(--color-green);">ĐÃ KÍCH HOẠT</strong>
                        <?php else: ?>
                            <strong style="color:var(--color-yellow);">CHỜ THANH TOÁN</strong>
                        <?php endif; ?>
                    </span>
                </div>
                
                <div class="ticket-info-grid">
                    <div>
                        <span class="ticket-lbl">Khách hàng</span>
                        <div class="ticket-val"><?php echo htmlspecialchars($bookingDetail['fullname']); ?></div>
                    </div>
                    <div>
                        <span class="ticket-lbl">Email</span>
                        <div class="ticket-val" style="word-break: break-all; font-size:0.85rem;"><?php echo htmlspecialchars($bookingDetail['email']); ?></div>
                    </div>
                    <div>
                        <span class="ticket-lbl">Thời gian</span>
                        <div class="ticket-val"><?php echo date('H:i - d/m/Y', strtotime($bookingDetail['concert_time'])); ?></div>
                    </div>
                    <div>
                        <span class="ticket-lbl">Tổng thanh toán</span>
                        <div class="ticket-val" style="color: var(--color-cyan);"><?php echo formatPrice($bookingDetail['total_price']); ?></div>
                    </div>
                </div>
                
                <div style="width:100%; border-top:1px solid rgba(255,255,255,0.06); padding-top:15px; margin-top:10px;">
                    <span class="ticket-lbl">Vị trí ghế ngồi (<?php echo count($seatsBooked); ?> vé):</span>
                    <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-top: 8px;">
                        <?php foreach ($seatsBooked as $seat): ?>
                            <span style="background: rgba(0, 242, 254, 0.08); border: 1px solid rgba(0, 242, 254, 0.2); padding: 5px 12px; border-radius: 6px; font-size: 0.8rem; font-weight: 700; color: #fff;">
                                <?php echo htmlspecialchars($seat['zone_name']); ?>: <?php echo htmlspecialchars($seat['row_num']); ?>-<?php echo htmlspecialchars($seat['col_num']); ?>
                            </span>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <div style="text-align: center; margin-top: 30px;" class="no-print">
            <button onclick="window.print()" class="btn btn-primary" style="padding: 10px 24px;">
                <i class="fa-solid fa-print"></i> In vé E-Ticket
            </button>
            <a href="tickets.php" class="btn btn-secondary" style="padding: 10px 24px; margin-left: 10px;">
                <i class="fa-solid fa-clock-rotate-left"></i> Xem lịch sử mua vé
            </a>
        </div>

        <!-- Custom Print Styles -->
        <style>
        @media print {
            body * {
                visibility: hidden;
            }
            .ticket-card-view, .ticket-card-view * {
                visibility: visible;
            }
            .ticket-card-view {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
                border: none !important;
                box-shadow: none !important;
                background: white !important;
                color: black !important;
            }
            .ticket-header {
                background: #6200ea !important;
                color: white !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .ticket-body {
                background: white !important;
                color: black !important;
            }
            .ticket-val {
                color: black !important;
            }
            .ticket-lbl {
                color: #555 !important;
            }
            .no-print {
                display: none !important;
            }
        }
        </style>
    
    <!-- LỊCH SỬ MUA VÉ CỦA USER -->
    <?php else: ?>
        <h2 style="margin-bottom: 25px; font-family: var(--font-heading); font-size: 1.8rem;">
            Lịch Sử Đặt Vé <span class="gradient-text">My Tickets</span>
        </h2>
        
        <?php if (empty($historyBookings)): ?>
            <div class="glass-panel" style="padding: 50px; text-align: center; color: var(--color-text-muted);">
                <i class="fa-solid fa-ticket-simple" style="font-size: 45px; margin-bottom: 20px; color: var(--color-pink);"></i>
                <p>Bạn chưa thực hiện bất kỳ giao dịch đặt vé nào.</p>
                <a href="index.php" class="btn btn-primary" style="margin-top: 20px; font-size:0.85rem;">Mua vé ngay</a>
            </div>
        <?php else: ?>
            <div class="glass-panel" style="padding: 24px;">
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Mã đơn hàng</th>
                                <th>Chương trình</th>
                                <th>Tổng tiền</th>
                                <th>Trạng thái</th>
                                <th>Ngày đặt</th>
                                <th>Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($historyBookings as $bk): ?>
                                <tr>
                                    <td><strong style="color: var(--color-cyan);"><?php echo $bk['booking_code']; ?></strong></td>
                                    <td><strong><?php echo htmlspecialchars($bk['concert_title']); ?></strong></td>
                                    <td style="font-weight: 700; color: var(--color-pink);"><?php echo formatPrice($bk['total_price']); ?></td>
                                    <td>
                                        <?php if ($bk['status'] === 'completed'): ?>
                                            <span class="badge badge-success"><i class="fa-solid fa-circle-check"></i> Thành công</span>
                                        <?php elseif ($bk['status'] === 'pending'): ?>
                                            <span class="badge badge-pending"><i class="fa-solid fa-clock"></i> Chờ thanh toán</span>
                                        <?php else: ?>
                                            <span class="badge badge-danger"><i class="fa-solid fa-circle-xmark"></i> Đã hủy</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($bk['created_at'])); ?></td>
                                    <td>
                                        <?php if ($bk['status'] === 'completed'): ?>
                                            <a href="tickets.php?booking_id=<?php echo $bk['id']; ?>" class="btn btn-secondary" style="padding: 6px 14px; font-size: 0.75rem; border-radius: 6px;">
                                                <i class="fa-solid fa-eye"></i> Xem vé QR
                                            </a>
                                        <?php elseif ($bk['status'] === 'pending'): ?>
                                            <a href="payment.php?booking_id=<?php echo $bk['id']; ?>" class="btn btn-primary" style="padding: 6px 14px; font-size: 0.75rem; border-radius: 6px;">
                                                <i class="fa-solid fa-wallet"></i> Thanh toán
                                            </a>
                                        <?php else: ?>
                                            <span style="color:var(--color-text-muted); font-size:0.8rem;">Không khả dụng</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>

</div>

<?php require_once 'includes/footer.php'; ?>
