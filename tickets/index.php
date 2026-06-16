<?php
require_once 'includes/header.php';
require_once 'config/db.php';

// Lấy danh sách concert từ database
try {
    $stmt = $pdo->query("SELECT * FROM concerts ORDER BY date_time ASC");
    $concerts = $stmt->fetchAll();
} catch (\PDOException $e) {
    $concerts = [];
}
?>

<!-- Hero Banner Section -->
<section style="background: linear-gradient(rgba(8, 6, 18, 0.4) 0%, rgba(8, 6, 18, 0.95) 100%), url('https://images.unsplash.com/photo-1470225620780-dba8ba36b745?auto=format&fit=crop&w=1600&q=80') no-repeat center center/cover; padding: 120px 5% 80px 5%; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.05); position: relative; overflow: hidden;">
    <div style="max-width: 800px; margin: auto; position: relative; z-index: 2;">
        <span style="background: rgba(0, 242, 254, 0.15); color: var(--color-cyan); padding: 6px 16px; border-radius: 20px; font-weight: 700; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 2px; border: 1px solid rgba(0, 242, 254, 0.3); display: inline-block; margin-bottom: 20px;">
            Hệ thống bán vé ứng dụng AI
        </span>
        <h1 style="font-size: clamp(2.5rem, 6vw, 4rem); line-height: 1.1; margin-bottom: 20px;" class="gradient-text">
            Bùng Cháy Cùng Đam Mê Âm Nhạc
        </h1>
        <p style="font-size: 1.1rem; color: var(--color-text-muted); margin-bottom: 35px; max-width: 600px; margin-inline: auto;">
            Đặt vé concert Anh Trai Say Hi, Anh Trai Vượt Ngàn Chông Gai dễ dàng hơn bao giờ hết với trợ lý AI gợi ý ghế ngồi và bảo mật chống spam bot hàng đầu.
        </p>
        <div style="display: flex; gap: 15px; justify-content: center; flex-wrap: wrap;">
            <a href="#concerts" class="btn btn-primary">
                <i class="fa-solid fa-ticket"></i> Mua vé ngay
            </a>
            <button onclick="document.getElementById('chatbotTrigger').click()" class="btn btn-secondary">
                <i class="fa-solid fa-comments"></i> Trò chuyện với AI
            </button>
        </div>
    </div>
    
    <!-- Neon grid decoration -->
    <div style="position: absolute; bottom: 0; left: 0; right: 0; height: 120px; background: linear-gradient(to top, var(--bg-primary), transparent); pointer-events: none; z-index: 1;"></div>
</section>

<!-- Concerts Listing Section -->
<section id="concerts" class="concerts-section">
    <div style="max-width: 1200px; margin: auto;">
        <h2 class="section-title">Các Sự Kiện <span class="gradient-text">Nổi Bật</span></h2>
        
        <?php if (empty($concerts)): ?>
            <div class="glass-panel" style="padding: 40px; text-align: center; color: var(--color-text-muted);">
                <i class="fa-regular fa-calendar-times" style="font-size: 40px; margin-bottom: 15px; color: var(--color-pink);"></i>
                <p>Hiện tại chưa có sự kiện nào được đăng ký trên hệ thống.</p>
            </div>
        <?php else: ?>
            <div class="concert-grid">
                <?php foreach ($concerts as $concert): ?>
                    <?php
                    // Lấy khoảng giá vé của concert
                    $priceStmt = $pdo->prepare("SELECT MIN(price) as min_p, MAX(price) as max_p FROM zones WHERE concert_id = ?");
                    $priceStmt->execute([$concert['id']]);
                    $prices = $priceStmt->fetch();
                    $priceStr = "";
                    if ($prices && $prices['min_p'] !== null) {
                        $priceStr = formatPrice($prices['min_p']) . ' - ' . formatPrice($prices['max_p']);
                    } else {
                        $priceStr = "Đang cập nhật";
                    }
                    ?>
                    <div class="concert-card glass-panel">
                        <div class="concert-img-container">
                            <img src="<?php echo htmlspecialchars($concert['image_url']); ?>" alt="<?php echo htmlspecialchars($concert['title']); ?>" class="concert-img">
                            <span class="concert-badge">Hot ticket</span>
                        </div>
                        <div class="concert-info">
                            <h3 class="concert-title"><?php echo htmlspecialchars($concert['title']); ?></h3>
                            <p class="concert-desc"><?php echo htmlspecialchars($concert['description']); ?></p>
                            
                            <div class="concert-meta">
                                <span><i class="fa-solid fa-calendar-days" style="color: var(--color-cyan);"></i> <?php echo date('H:i - d/m/Y', strtotime($concert['date_time'])); ?></span>
                                <span><i class="fa-solid fa-location-dot" style="color: var(--color-pink);"></i> <?php echo htmlspecialchars($concert['location']); ?></span>
                                <span><i class="fa-solid fa-tags" style="color: var(--color-yellow);"></i> <?php echo $priceStr; ?></span>
                            </div>
                            
                            <a href="booking.php?concert_id=<?php echo $concert['id']; ?>" class="btn btn-primary" style="width: 100%; border-radius: 10px;">
                                <i class="fa-solid fa-check"></i> Đặt vé ngay
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Features Info Section -->
<section style="padding: 60px 5%; background: var(--bg-secondary);">
    <div style="max-width: 1200px; margin: auto;">
        <h2 style="text-align: center; margin-bottom: 50px; font-size: 2.2rem;">Tính năng nổi bật ứng dụng <span class="gradient-text">Trí Tuệ Nhân Tạo (AI)</span></h2>
        
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 30px;">
            <div class="glass-panel" style="padding: 30px; text-align: center; border-top: 3px solid var(--color-cyan);">
                <div style="font-size: 40px; color: var(--color-cyan); margin-bottom: 20px;"><i class="fa-solid fa-robot"></i></div>
                <h3 style="margin-bottom: 12px;">Trợ Lý AI Chatbot</h3>
                <p style="color: var(--color-text-muted); font-size: 0.9rem;">Hỗ trợ 24/7 giải đáp mọi thắc mắc về giá vé, sơ đồ ghế, quy định sự kiện và hướng dẫn đặt chỗ tức thì.</p>
            </div>
            
            <div class="glass-panel" style="padding: 30px; text-align: center; border-top: 3px solid var(--color-pink);">
                <div style="font-size: 40px; color: var(--color-pink); margin-bottom: 20px;"><i class="fa-solid fa-sack-dollar"></i></div>
                <h3 style="margin-bottom: 12px;">Gợi Ý Ngân Sách AI</h3>
                <p style="color: var(--color-text-muted); font-size: 0.9rem;">Nhập số tiền bạn đang có và vị trí mong muốn, AI sẽ tự động phân tích và đề xuất hạng vé và ghế ngồi tối ưu nhất.</p>
            </div>
            
            <div class="glass-panel" style="padding: 30px; text-align: center; border-top: 3px solid var(--color-violet);">
                <div style="font-size: 40px; color: var(--color-violet); margin-bottom: 20px;"><i class="fa-solid fa-shield-halved"></i></div>
                <h3 style="margin-bottom: 12px;">AI Chống Spam & Bot</h3>
                <p style="color: var(--color-text-muted); font-size: 0.9rem;">Tự động phân tích hành vi người mua, phát hiện các script/bot đặt vé tự động, bảo đảm công bằng cho người hâm mộ.</p>
            </div>
            
            <div class="glass-panel" style="padding: 30px; text-align: center; border-top: 3px solid var(--color-yellow);">
                <div style="font-size: 40px; color: var(--color-yellow); margin-bottom: 20px;"><i class="fa-solid fa-chart-line"></i></div>
                <h3 style="margin-bottom: 12px;">AI Phân Tích Marketing</h3>
                <p style="color: var(--color-text-muted); font-size: 0.9rem;">Hỗ trợ ban tổ chức thống kê doanh thu, phân tích xu hướng mua vé, và tự sinh các chiến dịch email chăm sóc khách hàng tự động.</p>
            </div>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
