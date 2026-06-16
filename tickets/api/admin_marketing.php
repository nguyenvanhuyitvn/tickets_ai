<?php
header("Content-Type: application/json; charset=UTF-8");
require_once '../config/db.php';

// Kiểm tra quyền Admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(["status" => "error", "message" => "Truy cập bị từ chối. Chỉ dành cho quản trị viên."]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);
if (!$data) {
    $data = $_POST;
}

$promptInput = isset($data['prompt']) ? trim($data['prompt']) : '';
$concertId = isset($data['concert_id']) ? intval($data['concert_id']) : 0;

if (empty($promptInput) || $concertId <= 0) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Vui lòng nhập chủ đề email và chọn concert liên quan."]);
    exit;
}

try {
    // Lấy thông tin concert
    $stmt = $pdo->prepare("SELECT title, date_time, location FROM concerts WHERE id = ?");
    $stmt->execute([$concertId]);
    $concert = $stmt->fetch();

    if (!$concert) {
        http_response_code(404);
        echo json_encode(["status" => "error", "message" => "Không tìm thấy chương trình ca nhạc được chọn."]);
        exit;
    }

    $subject = "";
    $body = "";

    // 1. GỌI API GEMINI (AI THẬT) NẾU CÓ KEY
    if (defined('GEMINI_API_KEY') && GEMINI_API_KEY !== '') {
        $prompt = "Bạn là chuyên gia Email Marketing của HarmonyTix. Hãy viết một mẫu email marketing gửi khách hàng cho concert: \"{$concert['title']}\" (Diễn ra lúc: {$concert['date_time']} tại {$concert['location']}).
        
Yêu cầu cụ thể từ Admin:
\"{$promptInput}\"

Hãy trả về phản hồi dạng JSON chứa tiêu đề email (subject) và nội dung email dạng HTML (body) có định dạng chuyên nghiệp, đẹp mắt, có chèn CSS inline cơ bản để hiển thị lung linh trong hộp thư. Định dạng JSON trả về như sau (chỉ trả về JSON thuần, không bao quanh bằng markdown hay ký tự đặc biệt):
{
  \"subject\": \"Tiêu đề email cực kỳ thu hút, giật gân hoặc ấm áp tùy thuộc yêu cầu\",
  \"body\": \"Nội dung email viết bằng ngôn ngữ HTML cực kỳ chuyên nghiệp, có chứa lời chào, thông tin concert, nội dung yêu cầu, lời cảm ơn và chân trang của HarmonyTix\"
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
        curl_setopt($ch, CURLOPT_TIMEOUT, 6);
        $response = curl_exec($ch);
        $curlErr = curl_errno($ch);
        curl_close($ch);

        if (!$curlErr) {
            $resObj = json_decode($response, true);
            if (isset($resObj['candidates'][0]['content']['parts'][0]['text'])) {
                $aiText = trim($resObj['candidates'][0]['content']['parts'][0]['text']);
                $aiJson = json_decode($aiText, true);
                if ($aiJson && isset($aiJson['subject']) && isset($aiJson['body'])) {
                    $subject = $aiJson['subject'];
                    $body = $aiJson['body'];
                }
            }
        }
    }

    // 2. FALLBACK LẬP TRÌNH TRUYỀN THỐNG (MOCK EMAIL GENERATION)
    if (empty($subject) || empty($body)) {
        $subject = "Thư gửi từ HarmonyTix: " . $concert['title'];
        $body = "
        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: auto; padding: 20px; border: 1px solid #ddd; border-radius: 10px; background-color: #0f0c1b; color: #fff;'>
            <div style='text-align: center; border-bottom: 2px solid #00f2fe; padding-bottom: 15px;'>
                <h2 style='color: #00f2fe; margin: 0;'>HarmonyTix</h2>
                <span style='font-size: 12px; color: #aaa;'>Hệ thống bán vé ca nhạc thông minh</span>
            </div>
            <div style='padding: 20px 0;'>
                <p>Chào bạn,</p>
                <p>Chúng tôi xin gửi đến bạn thông tin mới nhất về chương trình <strong>" . htmlspecialchars($concert['title']) . "</strong> diễn ra tại <strong>" . htmlspecialchars($concert['location']) . "</strong> vào lúc <strong>" . date('d/m/Y H:i', strtotime($concert['date_time'])) . "</strong>.</p>
                <div style='background: rgba(255,255,255,0.05); padding: 15px; border-left: 4px solid #ff007f; border-radius: 4px; margin: 15px 0;'>
                    <h4 style='margin-top: 0; color: #ff007f;'>Thông tin chi tiết:</h4>
                    <p style='margin: 5px 0;'>" . htmlspecialchars($promptInput) . "</p>
                </div>
                <p>Cảm ơn bạn đã luôn đồng hành cùng HarmonyTix. Hãy chuẩn bị sẵn sàng để bùng cháy cùng show diễn nhé!</p>
            </div>
            <div style='text-align: center; font-size: 11px; color: #777; border-top: 1px solid #333; padding-top: 15px; margin-top: 15px;'>
                <p>Email này được tạo tự động bởi hệ thống AI HarmonyTix theo yêu cầu của Quản trị viên.</p>
                <p>&copy; 2026 HarmonyTix. All rights reserved.</p>
            </div>
        </div>";
    }

    echo json_encode([
        "status" => "success",
        "data" => [
            "subject" => $subject,
            "body" => $body
        ]
    ]);

} catch (\PDOException $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Lỗi máy chủ khi sinh email: " . $e->getMessage()]);
}
?>
