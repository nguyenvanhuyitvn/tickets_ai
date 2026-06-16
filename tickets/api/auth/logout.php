<?php
header("Content-Type: application/json; charset=UTF-8");
require_once '../../config/config.php';

// Xóa tất cả các biến session
$_SESSION = array();

// Nếu muốn xóa sạch session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Hủy Session
session_destroy();

echo json_encode([
    "status" => "success",
    "message" => "Đăng xuất tài khoản thành công!"
]);
?>
