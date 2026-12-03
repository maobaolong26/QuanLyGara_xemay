<div class="login-container">
    <div class="login-card">

        <div class="login-logo">
            <div class="logo-icon">G</div>
            <h1>GARAGE <span>RACING</span></h1>
            <p>HỆ THỐNG QUẢN LÝ GARA XE MÁY</p>
        </div>

        <div class="login-heading">
            <h2>ADMIN LOGIN</h2>
            <p>Đăng nhập để quản lý hệ thống</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert-error">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="index.php?url=admin/login">

            <div class="form-group">
                <label>TÊN ĐĂNG NHẬP</label>
                <input
                    type="text"
                    name="username"
                    placeholder="Nhập tên đăng nhập"
                    required
                    autocomplete="username"
                >
            </div>

            <div class="form-group">
                <label>MẬT KHẨU</label>
                <input
                    type="password"
                    name="password"
                    placeholder="Nhập mật khẩu"
                    required
                    autocomplete="current-password"
                >
            </div>

            <button type="submit" class="btn-login">
                ĐĂNG NHẬP HỆ THỐNG
            </button>

        </form>

        <div class="login-footer">
            GARAGE RACING MANAGEMENT SYSTEM
        </div>

    </div>
</div>