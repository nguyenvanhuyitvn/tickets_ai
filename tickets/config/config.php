<?php
// Bật hiển thị lỗi để dễ debug khi phát triển
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Cấu hình Session
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Định nghĩa các hằng số cấu hình Cơ sở dữ liệu
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'music_tickets_ai');

// Khóa API Gemini (Dùng để chạy AI thật)
// Bạn có thể đăng ký khóa miễn phí tại: https://aistudio.google.com/
// Nếu để trống, hệ thống sẽ tự động sử dụng AI giả lập (Fallback Rule-based)
define('GEMINI_API_KEY', getenv('GEMINI_API_KEY') ?: '');

// Cấu hình Email gửi vé giả lập (hoặc thật qua PHPMailer nếu muốn)
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'your_email@gmail.com');
define('SMTP_PASS', 'your_app_password');

// Tên hệ thống
define('APP_NAME', 'HarmonyTix - Smart Concert Booking');
define('CURRENCY_UNIT', 'đ');

/**
 * Hàm định dạng tiền tệ (VND)
 */
function formatPrice($price) {
    return number_format($price, 0, ',', '.') . ' ' . CURRENCY_UNIT;
}
?>
