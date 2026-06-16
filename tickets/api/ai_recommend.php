<?php
header("Content-Type: application/json; charset=UTF-8");
require_once '../config/db.php';

$data = json_decode(file_get_contents("php://input"), true);
if (!$data) {
    $data = $_POST;
}

$concertId = isset($data['concert_id']) ? intval($data['concert_id']) : 0;
$budget = isset($data['budget']) ? floatval($data['budget']) : 0.0;
$preference = isset($data['preference']) ? trim($data['preference']) : '';

if ($concertId <= 0 || $budget <= 0) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Vui lòng nhập đầy đủ mã show diễn và ngân sách mua vé."]);
    exit;
}

try {
    // Lấy thông tin các hạng vé hiện có của concert
    $stmt = $pdo->prepare("SELECT id, name, price, available_tickets FROM zones WHERE concert_id = ? ORDER BY price DESC");
    $stmt->execute([$concertId]);
    $zones = $stmt->fetchAll();

    if (empty($zones)) {
        http_response_code(404);
        echo json_encode(["status" => "error", "message" => "Không tìm thấy thông tin vé của show diễn này."]);
        exit;
    }

    $recommendedZoneId = null;
    $explanation = "";

    // 1. GỌI API GEMINI (AI THẬT) NẾU CÓ KEY
    if (defined('GEMINI_API_KEY') && GEMINI_API_KEY !== '') {
        $zonesJson = json_encode($zones, JSON_UNESCAPED_UNICODE);
        $prompt = "Bạn là chuyên gia tư vấn vé concert của HarmonyTix. Hãy phân tích ngân sách và sở thích ngồi của khách hàng để gợi ý hạng vé phù hợp nhất.
Danh sách các hạng vé khả dụng:
{$zonesJson}

Yêu cầu của khách hàng:
- Ngân sách: " . number_format($budget, 0, ',', '.') . " VNĐ
- Sở thích vị trí: {$preference}

Hãy trả về phản hồi dạng JSON chứa các trường sau (chỉ trả về JSON thuần, không bao quanh bằng markdown hay ký tự đặc biệt):
{
  \"recommended_zone_id\": 123, // ID hạng vé phù hợp nhất được gợi ý từ danh sách trên
  \"explanation\": \"Lời tư vấn chi tiết bằng tiếng Việt giải thích tại sao hạng vé này phù hợp nhất với ngân sách và sở thích ngồi của họ, và đưa ra gợi ý tiếp theo.\"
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
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        $response = curl_exec($ch);
        $curlErr = curl_errno($ch);
        curl_close($ch);

        if (!$curlErr) {
            $resObj = json_decode($response, true);
            if (isset($resObj['candidates'][0]['content']['parts'][0]['text'])) {
                $aiText = trim($resObj['candidates'][0]['content']['parts'][0]['text']);
                $aiJson = json_decode($aiText, true);
                if ($aiJson && isset($aiJson['recommended_zone_id'])) {
                    $recommendedZoneId = intval($aiJson['recommended_zone_id']);
                    $explanation = $aiJson['explanation'];
                }
            }
        }
    }

    // 2. FALLBACK LẬP TRÌNH TRUYỀN THỐNG (RULE-BASED RECOMMENDATION)
    if (empty($explanation) || is_null($recommendedZoneId)) {
        // Tìm các hạng vé nằm trong ngân sách
        $affordableZones = [];
        foreach ($zones as $z) {
            if ($z['price'] <= $budget && $z['available_tickets'] > 0) {
                $affordableZones[] = $z;
            }
        }

        if (empty($affordableZones)) {
            // Nếu không có hạng vé nào dưới ngân sách, đề xuất hạng vé rẻ nhất (và báo thiếu tiền)
            $cheapestZone = end($zones);
            $recommendedZoneId = $cheapestZone['id'];
            $diff = $cheapestZone['price'] - $budget;
            $explanation = "Ngân sách của bạn (" . number_format($budget, 0, ',', '.') . " VNĐ) hiện tại chưa đủ cho hạng vé thấp nhất là " . $cheapestZone['name'] . " (" . formatPrice($cheapestZone['price']) . "). Hệ thống gợi ý bạn có thể cân nhắc tăng thêm " . number_format($diff, 0, ',', '.') . " VNĐ để sở hữu hạng vé này.";
        } else {
            // Tìm hạng vé phù hợp nhất dựa trên sở thích
            $prefLower = mb_strtolower($preference, 'UTF-8');
            $selectedZone = null;

            if (strpos($prefLower, 'gần') !== false || strpos($prefLower, 'sát') !== false || strpos($prefLower, 'vip') !== false) {
                // Thích gần/vip: Chọn hạng vé đắt nhất trong những hạng vé mua được
                $selectedZone = $affordableZones[0]; // Vì đã sắp xếp giảm dần theo giá
            } elseif (strpos($prefLower, 'rẻ') !== false || strpos($prefLower, 'tiết kiệm') !== false || strpos($prefLower, 'khán đài') !== false) {
                // Thích rẻ: Chọn hạng vé rẻ nhất
                $selectedZone = end($affordableZones);
            } else {
                // Mặc định: Chọn hạng vé trung bình trong danh sách mua được
                $middleIndex = floor(count($affordableZones) / 2);
                $selectedZone = $affordableZones[$middleIndex];
            }

            $recommendedZoneId = $selectedZone['id'];
            $explanation = "Dựa trên ngân sách " . number_format($budget, 0, ',', '.') . " VNĐ và sở thích \"" . htmlspecialchars($preference) . "\", HarmonyTix gợi ý bạn chọn hạng vé *" . $selectedZone['name'] . "* với giá " . formatPrice($selectedZone['price']) . " (hiện còn " . $selectedZone['available_tickets'] . " vé khả dụng). Đây là khu vực tối ưu nhất cho bạn, mang lại trải nghiệm xem concert trọn vẹn mà vẫn kiểm soát tốt ngân sách.";
        }
    }

    echo json_encode([
        "status" => "success",
        "data" => [
            "recommended_zone_id" => $recommendedZoneId,
            "explanation" => $explanation
        ]
    ]);

} catch (\PDOException $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Lỗi máy chủ khi đề xuất: " . $e->getMessage()]);
}
?>
