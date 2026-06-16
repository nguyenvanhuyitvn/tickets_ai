<?php
header("Content-Type: application/json; charset=UTF-8");
require_once '../config/db.php';

$data = json_decode(file_get_contents("php://input"), true);
if (!$data) {
    $data = $_POST;
}

$message = trim($data['message'] ?? '');

if (empty($message)) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Nội dung tin nhắn không được trống."]);
    exit;
}

// 1. Lấy dữ liệu concert và vé hiện tại để làm ngữ cảnh (context) cho AI
$contextData = [];
try {
    $stmt = $pdo->query("
        SELECT c.title, c.location, c.date_time, z.name as zone_name, z.price, z.available_tickets
        FROM concerts c 
        JOIN zones z ON c.id = z.concert_id
        ORDER BY c.id, z.price DESC
    ");
    $rawConcerts = $stmt->fetchAll();
    
    foreach ($rawConcerts as $row) {
        $title = $row['title'];
        if (!isset($contextData[$title])) {
            $contextData[$title] = [
                "title" => $title,
                "location" => $row['location'],
                "time" => $row['date_time'],
                "zones" => []
            ];
        }
        $contextData[$title]['zones'][] = [
            "name" => $row['zone_name'],
            "price" => formatPrice($row['price']),
            "available" => $row['available_tickets']
        ];
    }
} catch (\Exception $e) {
    // Nếu lỗi, vẫn tiếp tục để chat chạy
}

$contextJson = json_encode($contextData, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

$reply = "";

// 2. GỌI API GEMINI (AI THẬT) NẾU CÓ KEY
if (defined('GEMINI_API_KEY') && GEMINI_API_KEY !== '') {
    $prompt = "Bạn là Trợ lý ảo AI HarmonyTix hỗ trợ khách hàng mua vé các chương trình ca nhạc. Dưới đây là dữ liệu các show diễn hiện có trong cơ sở dữ liệu của chúng tôi:
{$contextJson}

Quy định chung của hệ thống:
- Hỗ trợ chọn ghế: Khách chọn khu vực rồi click trực tiếp trên sơ đồ ghế trực quan để giữ chỗ.
- Phương thức thanh toán: Chuyển khoản ngân hàng qua mã QR VietQR (giả lập), quét mã thanh toán tự động xác nhận sau 5 giây.
- Đổi/Hủy vé: Vé đã mua không thể hoàn tiền, nhưng có thể nhượng lại mã vé điện tử QR Code cho người khác.
- Nhận vé: Vé điện tử được lưu trong mục 'Vé của tôi' cùng QR Code riêng biệt. Khách hàng xuất trình QR này tại cửa soát vé để quét vào cổng.

Hãy trả lời câu hỏi của khách hàng sau đây bằng tiếng Việt. Hãy trả lời thật lịch sự, ngắn gọn, tự nhiên và chuyên nghiệp như nhân viên tổng đài. Hãy trích dẫn giá vé và địa điểm cụ thể của các show nếu khách hỏi:

Câu hỏi của khách hàng: \"{$message}\"";

    $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key=" . GEMINI_API_KEY;
    $postData = [
        "contents" => [
            ["parts" => [["text" => $prompt]]]
        ]
    ];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_TIMEOUT, 6);
    $response = curl_exec($ch);
    $curlErr = curl_errno($ch);
    curl_close($ch);

    if (!$curlErr) {
        $resObj = json_decode($response, true);
        if (isset($resObj['candidates'][0]['content']['parts'][0]['text'])) {
            $reply = trim($resObj['candidates'][0]['content']['parts'][0]['text']);
        }
    }
}

// 3. FALLBACK: BỘ XỬ LÝ QUY TẮC CỤC BỘ (MOCK/RULE-BASED AI)
if (empty($reply)) {
    $msgLower = mb_strtolower($message, 'UTF-8');
    
    if (strpos($msgLower, 'giá') !== false || strpos($msgLower, 'bao nhiêu') !== false || strpos($msgLower, 'tiền') !== false || strpos($msgLower, 'vé') !== false) {
        $reply = "Chào bạn! Hiện tại HarmonyTix đang mở bán vé cho các concert lớn:\n";
        foreach ($contextData as $title => $info) {
            $reply .= "\n🎤 *" . $title . "*\n📍 Địa điểm: " . $info['location'] . "\n⏰ Thời gian: " . date('d/m/Y H:i', strtotime($info['time'])) . "\n💵 Các hạng vé:\n";
            foreach ($info['zones'] as $z) {
                $reply .= " - " . $z['name'] . ": " . $z['price'] . " (Còn " . $z['available'] . " vé)\n";
            }
        }
        $reply .= "\nBạn có thể vào trang đặt vé, chọn show diễn và nhấn đặt ghế trực tiếp nhé!";
    } elseif (strpos($msgLower, 'thanh toán') !== false || strpos($msgLower, 'chuyển khoản') !== false || strpos($msgLower, 'ngân hàng') !== false || strpos($msgLower, 'qr') !== false) {
        $reply = "HarmonyTix hỗ trợ thanh toán qua quét mã QR chuyển khoản ngân hàng (VietQR). Quy trình như sau:\n1. Chọn show diễn và vị trí ghế mong muốn.\n2. Bấm đặt vé, hệ thống hiển thị mã QR kèm số tiền và nội dung chuyển khoản.\n3. Quét mã bằng ứng dụng ngân hàng bất kỳ để thanh toán.\n4. Hệ thống sẽ tự động xác thực và cấp vé QR điện tử ngay lập tức sau vài giây.";
    } elseif (strpos($msgLower, 'hủy') !== false || strpos($msgLower, 'đổi') !== false || strpos($msgLower, 'trả') !== false || strpos($msgLower, 'hoàn tiền') !== false) {
        $reply = "Theo quy định của ban tổ chức, vé đã thanh toán thành công sẽ không thể đổi hoặc hoàn trả tiền. Tuy nhiên, vé điện tử của bạn có kèm mã QR bảo mật, bạn hoàn toàn có thể nhượng lại mã vé này cho người khác quét tại cổng sự kiện.";
    } elseif (strpos($msgLower, 'vị trí') !== false || strpos($msgLower, 'ghế') !== false || strpos($msgLower, 'chỗ') !== false || strpos($msgLower, 'đề xuất') !== false || strpos($msgLower, 'tư vấn') !== false) {
        $reply = "HarmonyTix đề xuất bạn:\n- Chọn hạng vé *VVIP (Fanzone)* hoặc *VIP Premium* nếu muốn ở sát sân khấu, giao lưu trực tiếp với các Anh Trai/Anh Tài và ngắm idol rõ nhất.\n- Chọn các hạng *Standard* nếu muốn có góc nhìn bao quát toàn bộ sân khấu với chi phí hợp lý.\n- Hạng *Khán đài (Balcony)* là lựa chọn tiết kiệm nhất để tận hưởng không khí đại nhạc hội hoành tráng.";
    } else {
        $reply = "Xin chào! Tôi là Trợ lý AI của HarmonyTix. Tôi có thể hỗ trợ bạn giải đáp thông tin về các concert (Anh Trai Say Hi, Anh Trai Vượt Ngàn Chông Gai), giá các hạng vé, hướng dẫn chọn chỗ ngồi, cách thức thanh toán quét mã QR VietQR hoặc quy định đổi trả vé. Bạn cần tôi trợ giúp thông tin gì ạ?";
    }
}

echo json_encode([
    "status" => "success",
    "reply" => $reply
]);
?>
