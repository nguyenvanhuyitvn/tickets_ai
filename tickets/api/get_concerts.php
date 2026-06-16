<?php
header("Content-Type: application/json; charset=UTF-8");
require_once '../config/db.php';

$concertId = isset($_GET['id']) ? intval($_GET['id']) : 0;

try {
    if ($concertId > 0) {
        // Fetch detailed concert info with its ticket zones
        $stmt = $pdo->prepare("SELECT * FROM concerts WHERE id = ?");
        $stmt->execute([$concertId]);
        $concert = $stmt->fetch();

        if (!$concert) {
            http_response_code(404);
            echo json_encode(["status" => "error", "message" => "Không tìm thấy chương trình ca nhạc yêu cầu."]);
            exit;
        }

        // Fetch zones for this concert
        $stmtZones = $pdo->prepare("SELECT * FROM zones WHERE concert_id = ? ORDER BY price DESC");
        $stmtZones->execute([$concertId]);
        $zones = $stmtZones->fetchAll();

        echo json_encode([
            "status" => "success",
            "data" => [
                "concert" => $concert,
                "zones" => $zones
            ]
        ]);
    } else {
        // Fetch all concerts
        $stmt = $pdo->query("SELECT * FROM concerts ORDER BY date_time ASC");
        $concerts = $stmt->fetchAll();

        echo json_encode([
            "status" => "success",
            "data" => $concerts
        ]);
    }
} catch (\PDOException $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Lỗi máy chủ: " . $e->getMessage()]);
}
?>
