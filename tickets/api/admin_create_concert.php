<?php
header("Content-Type: application/json; charset=UTF-8");
require_once '../config/db.php';

// Kiểm tra quyền Admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(["status" => "error", "message" => "Truy cập bị từ chối."]);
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

$title = trim($data['title'] ?? '');
$description = trim($data['description'] ?? '');
$imageUrl = trim($data['image_url'] ?? '');
$dateTime = trim($data['date_time'] ?? '');
$location = trim($data['location'] ?? '');

// Lấy giá cho 4 hạng vé mặc định
$priceVvip = isset($data['price_vvip']) ? floatval($data['price_vvip']) : 0.0;
$priceVip = isset($data['price_vip']) ? floatval($data['price_vip']) : 0.0;
$priceStandard = isset($data['price_standard']) ? floatval($data['price_standard']) : 0.0;
$priceBalcony = isset($data['price_balcony']) ? floatval($data['price_balcony']) : 0.0;

if (empty($title) || empty($dateTime) || empty($location) || $priceVvip <= 0 || $priceVip <= 0 || $priceStandard <= 0 || $priceBalcony <= 0) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Vui lòng nhập đầy đủ thông tin show diễn và giá cho các hạng vé."]);
    exit;
}

if (empty($imageUrl)) {
    $imageUrl = 'https://images.unsplash.com/photo-1540039155733-5bb30b53aa14?auto=format&fit=crop&w=800&q=80'; // Ảnh mặc định
}

try {
    $pdo->beginTransaction();

    // 1. Thêm concert mới
    $stmtConcert = $pdo->prepare("INSERT INTO concerts (title, description, image_url, date_time, location) VALUES (?, ?, ?, ?, ?)");
    $stmtConcert->execute([$title, $description, $imageUrl, $dateTime, $location]);
    $concertId = $pdo->lastInsertId();

    // 2. Định nghĩa cấu hình các zone và số ghế mặc định để khởi tạo sơ đồ
    // [Tên zone, Giá, Tổng số vé/ghế, Số hàng, Số cột]
    $defaultZones = [
        ['VVIP Say Hi (Fanzone)', $priceVvip, 40, 4, 10],
        ['VIP Gần Sân Khấu', $priceVip, 60, 6, 10],
        ['Standard A', $priceStandard, 80, 8, 10],
        ['Balcony Khán Đài', $priceBalcony, 100, 10, 10]
    ];

    $stmtZone = $pdo->prepare("INSERT INTO zones (concert_id, name, price, total_tickets, available_tickets, rows_count, cols_count) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmtSeat = $pdo->prepare("INSERT INTO seats (zone_id, row_num, col_num, status) VALUES (?, ?, ?, 'available')");

    foreach ($defaultZones as $z) {
        $stmtZone->execute([$concertId, $z[0], $z[1], $z[2], $z[2], $z[3], $z[4]]);
        $zoneId = $pdo->lastInsertId();

        // 3. Khởi tạo ghế ngồi cho zone vừa tạo
        for ($r = 0; $r < $z[3]; $r++) {
            $rowLabel = getRowLabel($r);
            for ($c = 1; $c <= $z[4]; $c++) {
                $stmtSeat->execute([$zoneId, $rowLabel, $c]);
            }
        }
    }

    $pdo->commit();

    echo json_encode([
        "status" => "success",
        "message" => "Tạo show diễn mới và khởi tạo sơ đồ ghế thành công!"
    ]);

} catch (\PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Lỗi máy chủ khi tạo concert: " . $e->getMessage()]);
}

/**
 * Trả về ký tự nhãn cho hàng (A, B, C...)
 */
function getRowLabel($index) {
    $letters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    if ($index < 26) {
        return $letters[$index];
    } else {
        $first = floor($index / 26) - 1;
        $second = $index % 26;
        return $letters[$first] . $letters[$second];
    }
}
?>
