<?php
header("Content-Type: application/json; charset=UTF-8");
require_once '../config/db.php';

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(["status" => "error", "message" => "Vui lòng đăng nhập để đặt vé."]);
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

$concertId = isset($data['concert_id']) ? intval($data['concert_id']) : 0;
$seatIds = isset($data['seat_ids']) ? $data['seat_ids'] : []; // Mảng ID ghế ngồi
$timeSpentMs = isset($data['time_spent_ms']) ? intval($data['time_spent_ms']) : 0; // Thời gian chọn vé (ms) gửi từ client

if ($concertId <= 0 || empty($seatIds)) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Thiếu thông tin đặt vé (concert_id hoặc danh sách ghế)."]);
    exit;
}

$userId = $_SESSION['user_id'];
$ipAddress = $_SERVER['REMOTE_ADDR'];
$userAgent = $_SERVER['HTTP_USER_AGENT'];

// 1. CHỨC NĂNG AI CHỐNG BOT/SPAM MUA VÉ (AI ANTI-BOT CHECK)
$botScore = 0.0;
$isBot = 0;
$reasons = [];

// Heuristic 1: Thời gian thực hiện quá nhanh (Thường bot tự động click & submit dưới 1.5 giây)
if ($timeSpentMs > 0 && $timeSpentMs < 2000) {
    $botScore += 0.50;
    $reasons[] = "Thời gian thao tác cực nhanh (" . ($timeSpentMs / 1000) . "s), nghi vấn tập lệnh tự động.";
} elseif ($timeSpentMs > 0 && $timeSpentMs < 4000) {
    $botScore += 0.20;
    $reasons[] = "Thời gian thao tác nhanh hơn bình thường.";
}

// Heuristic 2: Kiểm tra User-Agent nghi vấn (Không có trình duyệt thực tế, Python, curl, Postman...)
$botUserAgents = ['python', 'curl', 'wget', 'postman', 'selenium', 'puppeteer', 'headlesschrome', 'httpclient'];
$isSuspiciousUA = false;
foreach ($botUserAgents as $agent) {
    if (stripos($userAgent, $agent) !== false) {
        $isSuspiciousUA = true;
        break;
    }
}
if ($isSuspiciousUA) {
    $botScore += 0.80;
    $reasons[] = "User-Agent chứa chữ ký của công cụ tự động hoặc headless browser.";
}

// Heuristic 3: Tần suất đặt vé từ 1 IP (Hơn 3 đơn hàng trong vòng 1 phút)
try {
    $stmtRate = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE ip_address = ? AND created_at >= NOW() - INTERVAL 1 MINUTE");
    $stmtRate->execute([$ipAddress]);
    $recentBookingsCount = $stmtRate->fetchColumn();
    if ($recentBookingsCount >= 3) {
        $botScore += 0.60;
        $reasons[] = "Tần suất đặt vé từ IP quá cao ($recentBookingsCount đơn/phút).";
    }
} catch (\Exception $e) {
    // Bỏ qua nếu lỗi truy vấn rate limit
}

// Heuristic 4: Đặt quá nhiều ghế cùng một lúc
if (count($seatIds) > 6) {
    $botScore += 0.30;
    $reasons[] = "Số lượng ghế đặt cùng lúc lớn (" . count($seatIds) . " ghế).";
}

// KẾT HỢP AI THẬT (GEMINI API) ĐỂ PHÂN TÍCH HÀNH VI NẾU CÓ KEY
$aiExplanation = "";
if (defined('GEMINI_API_KEY') && GEMINI_API_KEY !== '') {
    $prompt = "Hãy phân tích dữ liệu yêu cầu mua vé concert sau đây xem có phải là BOT/SPAM mua vé tự động hay không:
- IP Address: {$ipAddress}
- User Agent: {$userAgent}
- Thời gian từ lúc mở sơ đồ đến lúc mua: " . ($timeSpentMs / 1000) . " giây
- Số lượng ghế đặt: " . count($seatIds) . "
- Số đơn đặt từ IP này trong 1 phút qua: {$recentBookingsCount}
- Các điểm nghi vấn tự động phát hiện bằng heuristic: " . implode("; ", $reasons) . "

Yêu cầu trả về kết quả dạng JSON thuần túy có định dạng như sau:
{
  \"bot_score\": 0.95, // điểm từ 0.00 đến 1.00
  \"is_bot\": true, // true hoặc false
  \"explanation\": \"Mô tả ngắn gọn tiếng Việt lý do đánh giá\"
}";

    $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key=" . GEMINI_API_KEY;
    $postData = [
        "contents" => [
            ["parts" => [["text" => $prompt]]]
        ],
        "generationConfig" => [
            "responseMimeType" => "application/json"
        ]
    ];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_TIMEOUT, 4); // Timeout nhanh 4s để tránh nghẽn luồng mua vé
    $response = curl_exec($ch);
    $curlErr = curl_errno($ch);
    curl_close($ch);

    if (!$curlErr) {
        $resObj = json_decode($response, true);
        if (isset($resObj['candidates'][0]['content']['parts'][0]['text'])) {
            $aiText = trim($resObj['candidates'][0]['content']['parts'][0]['text']);
            $aiJson = json_decode($aiText, true);
            if ($aiJson) {
                $botScore = floatval($aiJson['bot_score']);
                $isBot = $aiJson['is_bot'] ? 1 : 0;
                $aiExplanation = "AI Phân tích: " . $aiJson['explanation'];
            }
        }
    }
}

// Nếu không chạy được Gemini hoặc không có Key, dùng kết quả heuristic mặc định
if (empty($aiExplanation)) {
    $botScore = min(1.0, $botScore);
    $isBot = ($botScore >= 0.70) ? 1 : 0;
    $aiExplanation = "Heuristic Phân tích: " . (empty($reasons) ? "Hành vi người dùng bình thường." : implode(" ", $reasons));
}

// Lưu log vào bot_logs
try {
    $stmtLog = $pdo->prepare("INSERT INTO bot_logs (ip_address, user_agent, request_interval_ms, bot_score, is_blocked) VALUES (?, ?, ?, ?, ?)");
    $stmtLog->execute([$ipAddress, $userAgent, $timeSpentMs, $botScore, $isBot]);
} catch (\Exception $e) {
    // Bỏ qua lỗi ghi log để tiếp tục xử lý vé
}

// Nếu bị đánh giá là BOT (Bot score >= 0.70), từ chối giao dịch
if ($isBot) {
    http_response_code(403);
    echo json_encode([
        "status" => "error",
        "message" => "Yêu cầu bị chặn bởi hệ thống AI chống Spam/Bot mua vé.",
        "ai_analysis" => [
            "bot_score" => $botScore,
            "explanation" => $aiExplanation
        ]
    ]);
    exit;
}


// 2. TIẾN HÀNH XỬ LÝ ĐẶT VÉ TRUYỀN THỐNG
try {
    $pdo->beginTransaction();

    // Kiểm tra xem tất cả các ghế ngồi có sẵn sàng (status = 'available') không
    // Đồng thời lấy giá vé của các vùng
    $placeholders = implode(',', array_fill(0, count($seatIds), '?'));
    $stmtCheckSeats = $pdo->prepare("
        SELECT s.id, s.row_num, s.col_num, s.status, z.price, z.id as zone_id, z.name as zone_name
        FROM seats s 
        JOIN zones z ON s.zone_id = z.id
        WHERE s.id IN ($placeholders) AND z.concert_id = ?
    ");
    
    $params = array_merge($seatIds, [$concertId]);
    $stmtCheckSeats->execute($params);
    $seatsToBook = $stmtCheckSeats->fetchAll();

    if (count($seatsToBook) !== count($seatIds)) {
        $pdo->rollBack();
        http_response_code(400);
        echo json_encode(["status" => "error", "message" => "Một số ghế được chọn không tồn tại."]);
        exit;
    }

    $totalPrice = 0;
    $zoneCountsToUpdate = []; // Cập nhật số vé của từng zone

    foreach ($seatsToBook as $seat) {
        if ($seat['status'] !== 'available') {
            $pdo->rollBack();
            http_response_code(409);
            echo json_encode([
                "status" => "error", 
                "message" => "Ghế {$seat['row_num']}-{$seat['col_num']} của vùng {$seat['zone_name']} đã bị người khác đặt hoặc đang bị khóa. Vui lòng chọn ghế khác."
            ]);
            exit;
        }
        $totalPrice += $seat['price'];
        
        $zId = $seat['zone_id'];
        if (!isset($zoneCountsToUpdate[$zId])) {
            $zoneCountsToUpdate[$zId] = 0;
        }
        $zoneCountsToUpdate[$zId]++;
    }

    // Tạo mã vé điện tử độc nhất (Booking Code)
    $bookingCode = "HTX-" . strtoupper(bin2hex(random_bytes(4)));

    // Tạo đơn đặt vé
    $stmtCreateBooking = $pdo->prepare("
        INSERT INTO bookings (user_id, concert_id, booking_code, total_price, status, payment_method, ip_address, user_agent, is_bot, bot_score) 
        VALUES (?, ?, ?, ?, 'pending', 'Bank Transfer', ?, ?, ?, ?)
    ");
    $stmtCreateBooking->execute([$userId, $concertId, $bookingCode, $totalPrice, $ipAddress, $userAgent, $isBot, $botScore]);
    $bookingId = $pdo->lastInsertId();

    // Thêm chi tiết đơn đặt vé và cập nhật trạng thái ghế
    $stmtDetail = $pdo->prepare("INSERT INTO booking_details (booking_id, seat_id, price) VALUES (?, ?, ?)");
    $stmtUpdateSeat = $pdo->prepare("UPDATE seats SET status = 'booked' WHERE id = ?");

    foreach ($seatsToBook as $seat) {
        $stmtDetail->execute([$bookingId, $seat['id'], $seat['price']]);
        $stmtUpdateSeat->execute([$seat['id']]);
    }

    // Cập nhật số lượng vé còn lại trong bảng zones
    $stmtUpdateZone = $pdo->prepare("UPDATE zones SET available_tickets = available_tickets - ? WHERE id = ?");
    foreach ($zoneCountsToUpdate as $zId => $count) {
        $stmtUpdateZone->execute([$count, $zId]);
    }

    $pdo->commit();

    echo json_encode([
        "status" => "success",
        "message" => "Đặt vé thành công! Đơn hàng đang ở trạng thái chờ thanh toán.",
        "data" => [
            "booking_id" => $bookingId,
            "booking_code" => $bookingCode,
            "total_price" => $totalPrice,
            "ai_anti_bot" => [
                "bot_score" => $botScore,
                "explanation" => $aiExplanation
            ]
        ]
    ]);

} catch (\PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Lỗi máy chủ khi đặt vé: " . $e->getMessage()]);
}
?>
