-- SQL Database Dump for HarmonyTix
-- Hệ thống bán vé ca nhạc thông minh có ứng dụng AI
-- Tương thích: MySQL / phpMyAdmin

CREATE DATABASE IF NOT EXISTS `music_tickets_ai` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `music_tickets_ai`;

-- --------------------------------------------------------
-- 1. Cấu trúc bảng `users`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `fullname` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `role` ENUM('user', 'admin') DEFAULT 'user',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 2. Cấu trúc bảng `concerts`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `concerts` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(255) NOT NULL,
  `description` TEXT,
  `image_url` VARCHAR(255),
  `date_time` DATETIME NOT NULL,
  `location` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 3. Cấu trúc bảng `zones`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `zones` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `concert_id` INT NOT NULL,
  `name` VARCHAR(50) NOT NULL,
  `price` DECIMAL(10,2) NOT NULL,
  `total_tickets` INT NOT NULL,
  `available_tickets` INT NOT NULL,
  `rows_count` INT NOT NULL,
  `cols_count` INT NOT NULL,
  FOREIGN KEY (`concert_id`) REFERENCES `concerts`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 4. Cấu trúc bảng `seats`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `seats` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `zone_id` INT NOT NULL,
  `row_num` VARCHAR(5) NOT NULL,
  `col_num` INT NOT NULL,
  `status` ENUM('available', 'locked', 'booked') DEFAULT 'available',
  `locked_by` INT NULL,
  `locked_time` TIMESTAMP NULL,
  FOREIGN KEY (`zone_id`) REFERENCES `zones`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`locked_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 5. Cấu trúc bảng `bookings`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `bookings` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `concert_id` INT NOT NULL,
  `booking_code` VARCHAR(50) NOT NULL UNIQUE,
  `total_price` DECIMAL(10,2) NOT NULL,
  `status` ENUM('pending', 'completed', 'cancelled') DEFAULT 'pending',
  `payment_method` VARCHAR(50) DEFAULT 'Bank Transfer',
  `ip_address` VARCHAR(45) NOT NULL,
  `user_agent` VARCHAR(255) NOT NULL,
  `is_bot` TINYINT DEFAULT 0,
  `bot_score` DECIMAL(3,2) DEFAULT 0.00,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`concert_id`) REFERENCES `concerts`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 6. Cấu trúc bảng `booking_details`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `booking_details` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `booking_id` INT NOT NULL,
  `seat_id` INT NOT NULL,
  `price` DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (`booking_id`) REFERENCES `bookings`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`seat_id`) REFERENCES `seats`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 7. Cấu trúc bảng `bot_logs`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `bot_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `ip_address` VARCHAR(45) NOT NULL,
  `user_agent` VARCHAR(255) NOT NULL,
  `request_interval_ms` INT NOT NULL,
  `bot_score` DECIMAL(3,2) NOT NULL,
  `is_blocked` TINYINT DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- --------------------------------------------------------
-- SEED DATA MẪU BAN ĐẦU
-- --------------------------------------------------------

-- Thêm Users mẫu (Mật khẩu đã được mã hóa: admin123 và user123)
INSERT INTO `users` (`username`, `password`, `fullname`, `email`, `role`) VALUES
('admin', '$2y$10$eE9e.tP7/K88bN9ZgZ6GfOiN69HskR/j2yvLd6W5/fF6g8K88k9K.', 'Quản trị viên', 'admin@harmonytix.vn', 'admin'),
('huynguyen', '$2y$10$U4sV009.6W/gB5z3V.L8GuB.nE6HkK/m7xvF4W5/vF6g8K88k9U.', 'Nguyễn Đức Huy', 'huy@gmail.com', 'user');

-- Thêm Concerts mẫu
INSERT INTO `concerts` (`id`, `title`, `description`, `image_url`, `date_time`, `location`) VALUES
(1, 'Anh Trai Say Hi - Live Concert 2026', 'Đại nhạc hội quy mô nhất năm với sự góp mặt của các Anh Trai đình đám cùng những bản hit hàng trăm triệu views. Sân khấu 360 độ hoành tráng, công nghệ âm thanh ánh sáng chuẩn quốc tế, hứa hẹn mang đến một đêm nhạc bùng nổ mọi giác quan.', 'https://images.unsplash.com/photo-1540039155733-5bb30b53aa14?auto=format&fit=crop&w=800&q=80', '2026-10-15 19:30:00', 'Sân vận động Quốc gia Mỹ Đình, Hà Nội'),
(2, 'Anh Trai Vượt Ngàn Chông Gai - Concert 2', 'Cuộc hội ngộ đỉnh cao của các Anh Tài vượt mọi giới hạn. Đêm nhạc đầy cảm xúc, hào hùng, kết hợp giữa truyền thống và hiện đại, mang lại những sân khấu trình diễn nghệ thuật tinh hoa chưa từng có.', 'https://images.unsplash.com/photo-1506157786151-b8491531f063?auto=format&fit=crop&w=800&q=80', '2026-11-20 19:00:00', 'Công viên Lịch sử Văn hóa Dân tộc, TP. Hồ Chí Minh');

-- Thêm Zones mẫu cho Concert 1
INSERT INTO `zones` (`id`, `concert_id`, `name`, `price`, `total_tickets`, `available_tickets`, `rows_count`, `cols_count`) VALUES
(1, 1, 'VVIP Say Hi (Fanzone)', 5000000.00, 40, 40, 4, 10),
(2, 1, 'VIP Gần Sân Khấu', 3500000.00, 60, 60, 6, 10),
(3, 1, 'Standard A', 1800000.00, 80, 80, 8, 10),
(4, 1, 'Balcony Khán Đài', 900000.00, 100, 100, 10, 10);

-- Thêm Zones mẫu cho Concert 2
INSERT INTO `zones` (`id`, `concert_id`, `name`, `price`, `total_tickets`, `available_tickets`, `rows_count`, `cols_count`) VALUES
(5, 2, 'VVIP Anh Tài', 5500000.00, 40, 40, 4, 10),
(6, 2, 'VIP Premium', 3800000.00, 60, 60, 6, 10),
(7, 2, 'Standard B', 1600000.00, 80, 80, 8, 10),
(8, 2, 'Balcony Khán Đài B', 800000.00, 100, 100, 10, 10);

-- Ghi chú: Chi tiết danh sách ghế sẽ được mã nguồn PHP tự động tạo vòng lặp chèn 
-- khi chạy web lần đầu để tránh file SQL quá nặng do chứa hàng trăm câu lệnh INSERT ghế đơn lẻ.
