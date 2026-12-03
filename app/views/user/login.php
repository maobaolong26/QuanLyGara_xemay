<?php
$next = $_GET['next'] ?? '';
$action = "index.php?url=user/login" . ($next !== '' ? "&next=" . urlencode($next) : "");
?>
<section class="section">
    <div class="wrap">
        <div class="form-card">
            <h1>Đăng nhập</h1>
            <p class="form-sub">Xem trạng thái xe và đặt lịch sửa.</p>

            <?php if (!empty($error)): ?>
                <div class="alert-error" role="alert"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="<?= e($action) ?>">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">

                <div class="field">
                    <label for="phone">Số điện thoại</label>
                    <input id="phone" type="tel" name="phone" value="<?= e($phone) ?>" required inputmode="numeric" autocomplete="username">
                </div>

                <div class="field">
                    <label for="password">Mật khẩu</label>
                    <input id="password" type="password" name="password" required autocomplete="current-password">
                </div>

                <button type="submit" class="btn btn-red btn-block">Đăng nhập</button>
            </form>

            <p class="form-foot">Chưa có tài khoản? <a href="index.php?url=user/register">Đăng ký</a></p>
        </div>
    </div>
</section>
