<?php
header("Content-Type: application/json; charset=UTF-8");
require_once '../../config/db.php';

// Chỉ nhận phương thức POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["status" => "error", "message" => "Phương thức không được hỗ trợ."]);
    exit;
}

// Lấy dữ liệu gửi lên (Hỗ trợ cả JSON và Form URL Encoded)
$data = json_decode(file_get_contents("php://input"), true);
if (!$data) {
    $data = $_POST;
}

$username = trim($data['username'] ?? '');
$password = $data['password'] ?? '';
$fullname = trim($data['fullname'] ?? '');
$email = trim($data['email'] ?? '');

// Kiểm tra tính hợp lệ của dữ liệu
if (empty($username) || empty($password) || empty($fullname) || empty($email)) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Vui lòng điền đầy đủ thông tin bắt buộc."]);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Email không đúng định dạng."]);
    exit;
}

if (strlen($password) < 6) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Mật khẩu phải chứa ít nhất 6 ký tự."]);
    exit;
}

try {
    // Kiểm tra trùng lặp username
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$username]);
    if ($stmt->rowCount() > 0) {
        http_response_code(409);
        echo json_encode(["status" => "error", "message" => "Tên đăng nhập đã tồn tại."]);
        exit;
    }

    // Kiểm tra trùng lặp email
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->rowCount() > 0) {
        http_response_code(409);
        echo json_encode(["status" => "error", "message" => "Email đã được đăng ký sử dụng."]);
        exit;
    }

    // Mã hóa mật khẩu và thêm tài khoản mới
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    
    $stmtInsert = $pdo->prepare("INSERT INTO users (username, password, fullname, email, role) VALUES (?, ?, ?, ?, 'user')");
    $stmtInsert->execute([$username, $hashedPassword, $fullname, $email]);

    echo json_encode([
        "status" => "success",
        "message" => "Đăng ký tài khoản thành công! Vui lòng đăng nhập."
    ]);

} catch (\PDOException $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Lỗi máy chủ: " . $e->getMessage()]);
}
?>
