<?php
header("Content-Type: application/json; charset=UTF-8");
require_once '../config/db.php';

$zoneId = isset($_GET['zone_id']) ? intval($_GET['zone_id']) : 0;

if ($zoneId <= 0) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Thiếu mã khu vực vé (zone_id)."]);
    exit;
}

try {
    // Lấy thông tin chi tiết khu vực vé
    $stmtZone = $pdo->prepare("SELECT * FROM zones WHERE id = ?");
    $stmtZone->execute([$zoneId]);
    $zone = $stmtZone->fetch();

    if (!$zone) {
        http_response_code(404);
        echo json_encode(["status" => "error", "message" => "Không tìm thấy khu vực vé yêu cầu."]);
        exit;
    }

    // Lấy danh sách ghế ngồi trong khu vực đó
    $stmtSeats = $pdo->prepare("SELECT id, row_num, col_num, status FROM seats WHERE zone_id = ? ORDER BY row_num ASC, col_num ASC");
    $stmtSeats->execute([$zoneId]);
    $seats = $stmtSeats->fetchAll();

    echo json_encode([
        "status" => "success",
        "data" => [
            "zone" => $zone,
            "seats" => $seats
        ]
    ]);
} catch (\PDOException $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Lỗi máy chủ: " . $e->getMessage()]);
}
?>
