<?php
require_once __DIR__ . '/config.php';

try {
    // 1. Kết nối đến MySQL Server (không chọn database trước)
    $dsn = "mysql:host=" . DB_HOST . ";charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);

    // 2. Tạo Cơ sở dữ liệu nếu chưa tồn tại
    $pdo->exec("CREATE DATABASE IF NOT EXISTS " . DB_NAME . " CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    
    // 3. Kết nối trực tiếp vào database vừa tạo
    $pdo->exec("USE " . DB_NAME);

    // 4. Kiểm tra xem bảng `users` đã tồn tại chưa, nếu chưa thì tạo cấu trúc database
    $tableCheck = $pdo->query("SHOW TABLES LIKE 'users'");
    if ($tableCheck->rowCount() == 0) {
        initDatabase($pdo);
    }

} catch (\PDOException $e) {
    die("Lỗi kết nối Cơ sở dữ liệu: " . $e->getMessage());
}

/**
 * Hàm khởi tạo cấu trúc bảng và seeding dữ liệu mẫu
 */
function initDatabase($pdo) {
    // Tạo bảng Users
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        fullname VARCHAR(100) NOT NULL,
        email VARCHAR(100) NOT NULL UNIQUE,
        role ENUM('user', 'admin') DEFAULT 'user',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // Tạo bảng Concerts
    $pdo->exec("CREATE TABLE IF NOT EXISTS concerts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        description TEXT,
        image_url VARCHAR(255),
        date_time DATETIME NOT NULL,
        location VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // Tạo bảng Zones (Khu vực vé)
    $pdo->exec("CREATE TABLE IF NOT EXISTS zones (
        id INT AUTO_INCREMENT PRIMARY KEY,
        concert_id INT NOT NULL,
        name VARCHAR(50) NOT NULL,
        price DECIMAL(10,2) NOT NULL,
        total_tickets INT NOT NULL,
        available_tickets INT NOT NULL,
        rows_count INT NOT NULL,
        cols_count INT NOT NULL,
        FOREIGN KEY (concert_id) REFERENCES concerts(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // Tạo bảng Seats (Ghế ngồi)
    $pdo->exec("CREATE TABLE IF NOT EXISTS seats (
        id INT AUTO_INCREMENT PRIMARY KEY,
        zone_id INT NOT NULL,
        row_num VARCHAR(5) NOT NULL,
        col_num INT NOT NULL,
        status ENUM('available', 'locked', 'booked') DEFAULT 'available',
        locked_by INT NULL,
        locked_time TIMESTAMP NULL,
        FOREIGN KEY (zone_id) REFERENCES zones(id) ON DELETE CASCADE,
        FOREIGN KEY (locked_by) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // Tạo bảng Bookings
    $pdo->exec("CREATE TABLE IF NOT EXISTS bookings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        concert_id INT NOT NULL,
        booking_code VARCHAR(50) NOT NULL UNIQUE,
        total_price DECIMAL(10,2) NOT NULL,
        status ENUM('pending', 'completed', 'cancelled') DEFAULT 'pending',
        payment_method VARCHAR(50) DEFAULT 'Bank Transfer',
        ip_address VARCHAR(45) NOT NULL,
        user_agent VARCHAR(255) NOT NULL,
        is_bot TINYINT DEFAULT 0,
        bot_score DECIMAL(3,2) DEFAULT 0.00,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (concert_id) REFERENCES concerts(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // Tạo bảng Booking Details (Chi tiết ghế đặt)
    $pdo->exec("CREATE TABLE IF NOT EXISTS booking_details (
        id INT AUTO_INCREMENT PRIMARY KEY,
        booking_id INT NOT NULL,
        seat_id INT NOT NULL,
        price DECIMAL(10,2) NOT NULL,
        FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
        FOREIGN KEY (seat_id) REFERENCES seats(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // Tạo bảng Bot Logs
    $pdo->exec("CREATE TABLE IF NOT EXISTS bot_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        ip_address VARCHAR(45) NOT NULL,
        user_agent VARCHAR(255) NOT NULL,
        request_interval_ms INT NOT NULL,
        bot_score DECIMAL(3,2) NOT NULL,
        is_blocked TINYINT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // 5. SEED DỮ LIỆU MẪU
    // Seed Users
    $adminPassword = password_hash('admin123', PASSWORD_DEFAULT);
    $userPassword = password_hash('user123', PASSWORD_DEFAULT);
    
    $stmt = $pdo->prepare("INSERT INTO users (username, password, fullname, email, role) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute(['admin', $adminPassword, 'Quản trị viên', 'admin@harmonytix.vn', 'admin']);
    $stmt->execute(['huynguyen', $userPassword, 'Nguyễn Đức Huy', 'huy@gmail.com', 'user']);

    // Seed Concerts
    $stmtConcert = $pdo->prepare("INSERT INTO concerts (title, description, image_url, date_time, location) VALUES (?, ?, ?, ?, ?)");
    $stmtConcert->execute([
        'Anh Trai Say Hi - Live Concert 2026',
        'Đại nhạc hội quy mô nhất năm với sự góp mặt của các Anh Trai đình đám cùng những bản hit hàng trăm triệu views. Sân khấu 360 độ hoành tráng, công nghệ âm thanh ánh sáng chuẩn quốc tế, hứa hẹn mang đến một đêm nhạc bùng nổ mọi giác quan.',
        'https://images.unsplash.com/photo-1540039155733-5bb30b53aa14?auto=format&fit=crop&w=800&q=80',
        '2026-10-15 19:30:00',
        'Sân vận động Quốc gia Mỹ Đình, Hà Nội'
    ]);
    $concertId1 = $pdo->lastInsertId();

    $stmtConcert->execute([
        'Anh Trai Vượt Ngàn Chông Gai - Concert 2',
        'Cuộc hội ngộ đỉnh cao của các Anh Tài vượt mọi giới hạn. Đêm nhạc đầy cảm xúc, hào hùng, kết hợp giữa truyền thống và hiện đại, mang lại những sân khấu trình diễn nghệ thuật tinh hoa chưa từng có.',
        'https://images.unsplash.com/photo-1506157786151-b8491531f063?auto=format&fit=crop&w=800&q=80',
        '2026-11-20 19:00:00',
        'Công viên Lịch sử Văn hóa Dân tộc, TP. Hồ Chí Minh'
    ]);
    $concertId2 = $pdo->lastInsertId();

    // Seed Zones cho Concert 1
    $stmtZone = $pdo->prepare("INSERT INTO zones (concert_id, name, price, total_tickets, available_tickets, rows_count, cols_count) VALUES (?, ?, ?, ?, ?, ?, ?)");
    
    // Concert 1 Zones
    $zonesConcert1 = [
        ['VVIP Say Hi (Fanzone)', 5000000, 40, 40, 4, 10], // Rows A-D, Cols 1-10
        ['VIP Gần Sân Khấu', 3500000, 60, 60, 6, 10],      // Rows E-J, Cols 1-10
        ['Standard A', 1800000, 80, 80, 8, 10],            // Rows K-R, Cols 1-10
        ['Balcony Khán Đài', 900000, 100, 100, 10, 10]     // Rows S-Z2, Cols 1-10
    ];

    foreach ($zonesConcert1 as $z) {
        $stmtZone->execute([$concertId1, $z[0], $z[1], $z[2], $z[3], $z[4], $z[5]]);
        $zoneId = $pdo->lastInsertId();
        seedSeatsForZone($pdo, $zoneId, $z[4], $z[5], 'A');
    }

    // Concert 2 Zones
    $zonesConcert2 = [
        ['VVIP Anh Tài', 5500000, 40, 40, 4, 10],
        ['VIP Premium', 3800000, 60, 60, 6, 10],
        ['Standard B', 1600000, 80, 80, 8, 10],
        ['Balcony Khán Đài B', 800000, 100, 100, 10, 10]
    ];

    foreach ($zonesConcert2 as $z) {
        $stmtZone->execute([$concertId2, $z[0], $z[1], $z[2], $z[3], $z[4], $z[5]]);
        $zoneId = $pdo->lastInsertId();
        seedSeatsForZone($pdo, $zoneId, $z[4], $z[5], 'A');
    }
}

/**
 * Tạo tự động ghế ngồi theo hàng và cột
 */
function seedSeatsForZone($pdo, $zoneId, $rowsCount, $colsCount, $startChar) {
    $stmtSeat = $pdo->prepare("INSERT INTO seats (zone_id, row_num, col_num, status) VALUES (?, ?, ?, 'available')");
    
    // Xác định ký tự hàng đầu tiên dựa trên zone_id để phân biệt các khu vực
    // Để đơn giản, mỗi khu vực sẽ bắt đầu từ A, B, C, D... tùy thuộc vào số hàng
    for ($r = 0; $r < $rowsCount; $r++) {
        // Tạo nhãn hàng (A, B, C... Z, AA, AB...)
        $rowLabel = getRowLabel($r);
        for ($c = 1; $c <= $colsCount; $c++) {
            // Tỷ lệ ngẫu nhiên đặt một số ghế đã bán sẵn (khoảng 15%) để sơ đồ trông chân thực hơn
            $status = (rand(1, 100) <= 15) ? 'booked' : 'available';
            
            // Viết trực tiếp query insert hoặc gọi hàm execute
            $pdo->prepare("INSERT INTO seats (zone_id, row_num, col_num, status) VALUES (?, ?, ?, ?)")
                ->execute([$zoneId, $rowLabel, $c, $status]);
        }
    }
    
    // Cập nhật lại số vé còn lại khả dụng sau khi ngẫu nhiên đặt trước ghế
    $pdo->prepare("UPDATE zones SET available_tickets = (SELECT COUNT(*) FROM seats WHERE zone_id = ? AND status = 'available') WHERE id = ?")
        ->execute([$zoneId, $zoneId]);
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
