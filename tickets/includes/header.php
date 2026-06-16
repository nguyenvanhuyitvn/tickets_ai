<?php
require_once __DIR__ . '/../config/config.php';
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?></title>
    <!-- CSS & Fonts -->
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/laptop_stats.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Chart.js (để dùng trong trang Admin) -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

<header>
    <a href="index.php" class="logo">
        <div class="logo-icon"></div>
        <span>Harmony<span style="color: var(--color-pink);">Tix</span></span>
    </a>
    
    <nav>
        <ul>
            <li><a href="index.php" class="<?php echo $current_page == 'index.php' ? 'nav-active' : ''; ?>">Trang chủ</a></li>
            <?php if (isset($_SESSION['user_id'])): ?>
                <li><a href="tickets.php" class="<?php echo $current_page == 'tickets.php' ? 'nav-active' : ''; ?>">Vé của tôi</a></li>
                <?php if ($_SESSION['role'] === 'admin'): ?>
                    <li><a href="admin.php" class="<?php echo $current_page == 'admin.php' ? 'nav-active' : ''; ?>"><i class="fa-solid fa-user-shield"></i> Trang Quản trị</a></li>
                <?php endif; ?>
            <?php endif; ?>
        </ul>
    </nav>
    
    <div class="auth-nav">
        <?php if (isset($_SESSION['user_id'])): ?>
            <span style="font-size: 0.9rem; color: #fff;">
                Xin chào, <strong style="color: var(--color-cyan);"><?php echo htmlspecialchars($_SESSION['fullname']); ?></strong>
            </span>
            <button onclick="handleLogout()" class="btn btn-secondary" style="padding: 8px 18px; font-size: 0.85rem;">
                <i class="fa-solid fa-right-from-bracket"></i> Đăng xuất
            </button>
        <?php else: ?>
            <a href="login.php" class="btn btn-primary" style="padding: 8px 22px; font-size: 0.85rem;">Đăng nhập</a>
        <?php endif; ?>
    </div>
</header>

<div class="toast-container" id="toastContainer"></div>

<script>
/**
 * Hàm đăng xuất
 */
function handleLogout() {
    fetch('api/auth/logout.php', { method: 'POST' })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'success') {
            showToast(data.message, 'success');
            setTimeout(() => {
                window.location.href = 'index.php';
            }, 1000);
        } else {
            showToast(data.message || 'Lỗi khi đăng xuất', 'error');
        }
    })
    .catch(err => {
        showToast('Lỗi kết nối server', 'error');
    });
}

/**
 * Hàm hiển thị thông báo Toast
 */
function showToast(message, type = 'info') {
    const container = document.getElementById('toastContainer');
    if (!container) return;
    
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    
    let icon = 'fa-info-circle';
    if (type === 'success') icon = 'fa-check-circle';
    if (type === 'error') icon = 'fa-exclamation-triangle';
    
    toast.innerHTML = `<i class="fa-solid ${icon}"></i> <span>${message}</span>`;
    container.appendChild(toast);
    
    // Tạo animation show
    setTimeout(() => {
        toast.classList.add('show');
    }, 10);
    
    // Tự hủy sau 3.5 giây
    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => {
            toast.remove();
        }, 350);
    }, 3500);
}
</script>
