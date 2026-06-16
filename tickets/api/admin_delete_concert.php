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

$concertId = isset($data['concert_id']) ? intval($data['concert_id']) : 0;

if ($concertId <= 0) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Thiếu mã show diễn (concert_id)."]);
    exit;
}

try {
    // Xóa concert (các bảng liên quan tự động CASCADE nhờ khoá ngoại FK ON DELETE CASCADE)
    $stmt = $pdo->prepare("DELETE FROM concerts WHERE id = ?");
    $stmt->execute([$concertId]);

    echo json_encode([
        "status" => "success",
        "message" => "Xóa show diễn thành công!"
    ]);

} catch (\PDOException $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Lỗi máy chủ khi xóa concert: " . $e->getMessage()]);
}
?>
