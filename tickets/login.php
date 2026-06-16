<?php
require_once 'includes/header.php';

// Nếu đã đăng nhập, chuyển hướng về trang chủ
if (isset($_SESSION['user_id'])) {
    echo "<script>window.location.href = 'index.php';</script>";
    exit;
}
?>

<div style="padding: 40px 5%; min-height: calc(100vh - 200px); display: flex; align-items: center; justify-content: center;">
    <div class="glass-panel form-container">
        
        <!-- Tab Headers -->
        <div style="display: flex; border-bottom: 1px solid rgba(255, 255, 255, 0.1); margin-bottom: 30px;">
            <button id="tabLoginBtn" class="gradient-text" style="flex: 1; padding: 15px; background: transparent; border: none; font-family: var(--font-heading); font-size: 1.1rem; font-weight: 700; cursor: pointer; border-bottom: 2px solid var(--color-cyan); outline: none;">
                Đăng nhập
            </button>
            <button id="tabRegisterBtn" style="flex: 1; padding: 15px; background: transparent; border: none; font-family: var(--font-heading); font-size: 1.1rem; font-weight: 600; color: var(--color-text-muted); cursor: pointer; border-bottom: 2px solid transparent; outline: none;">
                Đăng ký tài khoản
            </button>
        </div>
        
        <!-- LOGIN FORM -->
        <form id="loginForm">
            <h2 class="form-title">Chào mừng trở lại</h2>
            <p class="form-subtitle">Đăng nhập tài khoản để tiếp tục mua vé</p>
            
            <div class="form-group">
                <label class="form-label" for="login_username">Tên đăng nhập</label>
                <input class="form-input" type="text" id="login_username" name="username" placeholder="Nhập username (ví dụ: huynguyen hoặc admin)" required>
            </div>
            
            <div class="form-group" style="margin-bottom: 25px;">
                <label class="form-label" for="login_password">Mật khẩu</label>
                <input class="form-input" type="password" id="login_password" name="password" placeholder="Nhập mật khẩu" required>
            </div>
            
            <button type="submit" class="btn btn-primary" style="width: 100%;">
                <i class="fa-solid fa-right-to-bracket"></i> Đăng nhập
            </button>
            
            <div style="margin-top: 20px; font-size: 0.85rem; color: var(--color-text-muted); text-align: center;">
                <p>Tài khoản dùng thử:<br>Admin: <strong style="color: var(--color-cyan);">admin</strong> / mật khẩu <strong style="color: var(--color-cyan);">admin123</strong><br>User: <strong style="color: var(--color-pink);">huynguyen</strong> / mật khẩu <strong style="color: var(--color-pink);">user123</strong></p>
            </div>
        </form>
        
        <!-- REGISTER FORM (Hidden by default) -->
        <form id="registerForm" style="display: none;">
            <h2 class="form-title">Tạo tài khoản mới</h2>
            <p class="form-subtitle">Nhập thông tin cá nhân để nhận vé điện tử</p>
            
            <div class="form-group">
                <label class="form-label" for="reg_fullname">Họ và tên</label>
                <input class="form-input" type="text" id="reg_fullname" name="fullname" placeholder="Nhập họ và tên đầy đủ" required>
            </div>
            
            <div class="form-group">
                <label class="form-label" for="reg_email">Địa chỉ Email</label>
                <input class="form-input" type="email" id="reg_email" name="email" placeholder="Nhập email để nhận vé" required>
            </div>
            
            <div class="form-group">
                <label class="form-label" for="reg_username">Tên đăng nhập</label>
                <input class="form-input" type="text" id="reg_username" name="username" placeholder="Viết liền không dấu" required>
            </div>
            
            <div class="form-group" style="margin-bottom: 25px;">
                <label class="form-label" for="reg_password">Mật khẩu</label>
                <input class="form-input" type="password" id="reg_password" name="password" placeholder="Tối thiểu 6 ký tự" required>
            </div>
            
            <button type="submit" class="btn btn-primary" style="width: 100%; background: linear-gradient(135deg, var(--color-pink), var(--color-violet)); box-shadow: var(--shadow-neon-pink);">
                <i class="fa-solid fa-user-plus"></i> Đăng ký ngay
            </button>
        </form>
        
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const tabLoginBtn = document.getElementById('tabLoginBtn');
    const tabRegisterBtn = document.getElementById('tabRegisterBtn');
    const loginForm = document.getElementById('loginForm');
    const registerForm = document.getElementById('registerForm');

    // Chuyển tab Đăng nhập / Đăng ký
    tabLoginBtn.addEventListener('click', () => {
        tabLoginBtn.className = "gradient-text";
        tabLoginBtn.style.borderBottomColor = "var(--color-cyan)";
        tabLoginBtn.style.fontWeight = "700";
        
        tabRegisterBtn.className = "";
        tabRegisterBtn.style.color = "var(--color-text-muted)";
        tabRegisterBtn.style.borderBottomColor = "transparent";
        tabRegisterBtn.style.fontWeight = "600";
        
        loginForm.style.display = "block";
        registerForm.style.display = "none";
    });

    tabRegisterBtn.addEventListener('click', () => {
        tabRegisterBtn.className = "gradient-text";
        tabRegisterBtn.style.borderBottomColor = "var(--color-pink)";
        tabRegisterBtn.style.fontWeight = "700";
        
        tabLoginBtn.className = "";
        tabLoginBtn.style.color = "var(--color-text-muted)";
        tabLoginBtn.style.borderBottomColor = "transparent";
        tabLoginBtn.style.fontWeight = "600";
        
        loginForm.style.display = "none";
        registerForm.style.display = "block";
    });

    // Submit Đăng nhập
    loginForm.addEventListener('submit', (e) => {
        e.preventDefault();
        const formData = new FormData(loginForm);
        const data = Object.fromEntries(formData.entries());

        fetch('api/auth/login.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        })
        .then(res => res.json())
        .then(resData => {
            if (resData.status === 'success') {
                showToast(resData.message, 'success');
                setTimeout(() => {
                    if (resData.data.role === 'admin') {
                        window.location.href = 'admin.php';
                    } else {
                        window.location.href = 'index.php';
                    }
                }, 1000);
            } else {
                showToast(resData.message, 'error');
            }
        })
        .catch(err => {
            showToast('Lỗi hệ thống đăng nhập.', 'error');
        });
    });

    // Submit Đăng ký
    registerForm.addEventListener('submit', (e) => {
        e.preventDefault();
        const formData = new FormData(registerForm);
        const data = Object.fromEntries(formData.entries());

        fetch('api/auth/register.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        })
        .then(res => res.json())
        .then(resData => {
            if (resData.status === 'success') {
                showToast(resData.message, 'success');
                // Tự động chuyển tab sau đăng ký
                setTimeout(() => {
                    tabLoginBtn.click();
                    document.getElementById('login_username').value = data.username;
                    document.getElementById('login_password').value = '';
                }, 1500);
            } else {
                showToast(resData.message, 'error');
            }
        })
        .catch(err => {
            showToast('Lỗi hệ thống đăng ký.', 'error');
        });
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>
