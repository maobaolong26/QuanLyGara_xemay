<section class="section">
    <div class="wrap">
        <div class="form-card">
            <h1>Đăng ký tài khoản</h1>
            <p class="form-sub">Dùng số điện thoại để đăng nhập. Nếu bạn từng sửa xe tại gara, hãy dùng đúng số đó để xem lại lịch sử.</p>

            <?php if (!empty($error)): ?>
                <div class="alert-error" role="alert"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="index.php?url=user/register">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">

                <div class="field">
                    <label for="name">Họ và tên</label>
                    <input id="name" type="text" name="name" value="<?= e($old['name']) ?>" required maxlength="100" autocomplete="name">
                </div>

                <div class="field">
                    <label for="phone">Số điện thoại</label>
                    <input id="phone" type="tel" name="phone" value="<?= e($old['phone']) ?>" required inputmode="numeric" placeholder="0901234567" autocomplete="tel">
                </div>

                <div class="field">
                    <label for="password">Mật khẩu</label>
                    <input id="password" type="password" name="password" required minlength="6" autocomplete="new-password">
                    <small>Ít nhất 6 ký tự.</small>
                </div>

                <div class="field">
                    <label for="confirm">Nhập lại mật khẩu</label>
                    <input id="confirm" type="password" name="confirm" required autocomplete="new-password">
                </div>

                <button type="submit" class="btn btn-red btn-block">Tạo tài khoản</button>
            </form>

            <p class="form-foot">Đã có tài khoản? <a href="index.php?url=user/login">Đăng nhập</a></p>
        </div>
    </div>
</section>
