<?php
header("Content-Type: application/json; charset=UTF-8");
require_once '../config/db.php';

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(["status" => "error", "message" => "Vui lòng đăng nhập."]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["status" => "error", "message" => "Phương thức không được hỗ trợ."]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);
if (!$data) {
    $data = $_POST;
}

$bookingId = isset($data['booking_id']) ? intval($data['booking_id']) : 0;

if ($bookingId <= 0) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Thiếu mã đơn đặt vé (booking_id)."]);
    exit;
}

$userId = $_SESSION['user_id'];

try {
    // Tìm đơn hàng và kiểm tra quyền sở hữu
    $stmt = $pdo->prepare("SELECT id, status FROM bookings WHERE id = ? AND user_id = ?");
    $stmt->execute([$bookingId, $userId]);
    $booking = $stmt->fetch();

    if (!$booking) {
        http_response_code(404);
        echo json_encode(["status" => "error", "message" => "Không tìm thấy đơn đặt vé."]);
        exit;
    }

    if ($booking['status'] === 'completed') {
        echo json_encode(["status" => "success", "message" => "Đơn hàng đã được thanh toán trước đó."]);
        exit;
    }

    // Cập nhật trạng thái sang hoàn thành
    $stmtUpdate = $pdo->prepare("UPDATE bookings SET status = 'completed' WHERE id = ?");
    $stmtUpdate->execute([$bookingId]);

    // Tạo file email xác nhận vé điện tử giả lập
    generateEmailFile($pdo, $bookingId);

    echo json_encode([
        "status" => "success",
        "message" => "Thanh toán thành công! Vé điện tử đã được kích hoạt."
    ]);

} catch (\PDOException $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Lỗi máy chủ khi xác nhận thanh toán: " . $e->getMessage()]);
}

/**
 * Hàm ghi file email xác nhận giả lập
 */
function generateEmailFile($pdo, $bookingId) {
    try {
        $stmt = $pdo->prepare("
            SELECT b.*, c.title as concert_title, u.fullname, u.email 
            FROM bookings b
            JOIN concerts c ON b.concert_id = c.id
            JOIN users u ON b.user_id = u.id
            WHERE b.id = ?
        ");
        $stmt->execute([$bookingId]);
        $bk = $stmt->fetch();

        if (!$bk) return;

        // Lấy chi tiết ghế
        $stmtSeats = $pdo->prepare("
            SELECT s.row_num, s.col_num, z.name as zone_name
            FROM booking_details bd
            JOIN seats s ON bd.seat_id = s.id
            JOIN zones z ON s.zone_id = z.id
            WHERE bd.booking_id = ?
        ");
        $stmtSeats->execute([$bookingId]);
        $seats = $stmtSeats->fetchAll();

        $seatsListStr = "";
        foreach ($seats as $seat) {
            $seatsListStr .= "<li>Hạng vé: {$seat['zone_name']} | Hàng: {$seat['row_num']} - Ghế số: {$seat['col_num']}</li>";
        }

        $mailDir = __DIR__ . '/../sent_emails';
        if (!file_exists($mailDir)) {
            mkdir($mailDir, 0777, true);
        }

        $priceFormatted = number_format($bk['total_price'], 0, ',', '.') . ' đ';

        $htmlContent = "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='utf-8'>
            <title>Vé điện tử của bạn - HarmonyTix</title>
        </head>
        <body style='font-family: Arial, sans-serif; background-color: #f4f4f9; padding: 20px;'>
            <div style='max-width: 600px; margin: auto; background: #fff; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); overflow: hidden; border: 1px solid #ddd;'>
                <div style='background: #6200ea; color: white; padding: 25px; text-align: center;'>
                    <h1 style='margin: 0; font-size: 24px;'>CẢM ƠN BẠN ĐÃ ĐẶT VÉ!</h1>
                    <p style='margin: 5px 0 0 0; font-size: 14px;'>Đơn hàng của bạn đã được thanh toán thành công</p>
                </div>
                <div style='padding: 25px;'>
                    <p>Chào <strong>{$bk['fullname']}</strong>,</p>
                    <p>HarmonyTix xin xác nhận bạn đã thanh toán thành công cho đơn đặt vé của sự kiện <strong>{$bk['concert_title']}</strong>.</p>
                    
                    <div style='background: #f9f9f9; padding: 15px; border-radius: 6px; border-left: 4px solid #6200ea; margin: 20px 0;'>
                        <p style='margin: 5px 0;'><strong>Mã đặt chỗ (Booking Code):</strong> <span style='color: #6200ea; font-weight: bold;'>{$bk['booking_code']}</span></p>
                        <p style='margin: 5px 0;'><strong>Tổng tiền:</strong> {$priceFormatted}</p>
                        <p style='margin: 5px 0;'><strong>Phương thức:</strong> Chuyển khoản VietQR</p>
                    </div>

                    <h3 style='border-bottom: 1px solid #eee; padding-bottom: 8px; margin-top: 25px;'>Danh sách vé của bạn:</h3>
                    <ul style='padding-left: 20px; line-height: 1.6;'>
                        {$seatsListStr}
                    </ul>

                    <div style='text-align: center; margin-top: 30px; padding: 20px; border-top: 1px dashed #ccc;'>
                        <p style='margin-bottom: 15px; font-size: 14px; color: #555;'>Hãy lưu lại mã QR Code kiểm soát dưới đây để xuất trình tại cửa ra vào sự kiện:</p>
                        <img src='https://api.qrserver.com/v1/create-qr-code/?size=150x150&data={$bk['booking_code']}' style='border: 1px solid #ddd; padding: 8px; border-radius: 4px;' alt='QR Code'>
                    </div>
                </div>
                <div style='background: #f1f1f1; text-align: center; padding: 15px; font-size: 11px; color: #777;'>
                    <p>Email này được gửi tự động từ hệ thống HarmonyTix.</p>
                    <p>&copy; 2026 HarmonyTix Group. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>";

        file_put_contents($mailDir . '/' . $bk['booking_code'] . '.html', $htmlContent);
    } catch (\Exception $e) {
        // Bỏ qua lỗi ghi file
    }
}
?>
