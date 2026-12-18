
<?php
// Khởi tạo giá trị mặc định để Intelephense nhận diện biến
$customer = $customer ?? null;
$csrf = $csrf ?? '';
$flash = $flash ?? '';
$page = $page ?? '';
$title = $title ?? 'Garage Racing';
$content = $content ?? '';
?>
<?php
$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME']);
$baseUrl = rtrim(dirname($scriptName), '/');

if ($baseUrl === '/' || $baseUrl === '.') {
    $baseUrl = '';
}
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= e($title ?? 'Garage Racing') ?> - Garage Racing</title>

  <link rel="stylesheet" href="<?= $baseUrl ?>/public/assets/css/user.css?v=1">
</head>

<body>

    <a class="skip-link" href="#main">Bỏ qua điều hướng</a>

    <header class="site-header">
        <div class="wrap header-row">
            <a class="brand" href="index.php?url=user/home">
                <span class="brand-mark">G</span>
                <span class="brand-name">Garage Racing</span>
            </a>

            <nav class="main-nav" aria-label="Điều hướng chính">
                <a href="index.php?url=user/home" <?= ($page ?? '') === 'home' ? 'aria-current="page"' : '' ?>>Trang chủ</a>
                <a href="index.php?url=user/services" <?= ($page ?? '') === 'services' ? 'aria-current="page"' : '' ?>>Bảng giá</a>
                <a href="index.php?url=user/booking" <?= ($page ?? '') === 'booking' ? 'aria-current="page"' : '' ?>>Đặt lịch</a>
                <?php if (!empty($customer)): ?>
                    <a href="index.php?url=user/history" <?= ($page ?? '') === 'history' ? 'aria-current="page"' : '' ?>>Xe của tôi</a>
                <?php endif; ?>
            </nav>

            <div class="account">
                <?php if (!empty($customer)): ?>
                    <span class="account-name"><?= e($customer['name']) ?></span>
                    <form method="POST" action="index.php?url=user/logout" class="logout-form">
                        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                        <button type="submit" class="btn btn-ghost btn-sm logout-link">Đăng xuất</button>
                    </form>
                <?php else: ?>
                    <a class="link-plain" href="index.php?url=user/login">Đăng nhập</a>
                    <a class="btn btn-red btn-sm" href="index.php?url=user/register">Đăng ký</a>
                <?php endif; ?>
            </div>
        </div>
        <div class="hazard" aria-hidden="true"></div>
    </header>

    <main id="main">
        <?php if (!empty($flash)): ?>
            <div class="wrap">
                <div class="notice" role="status"><?= e($flash) ?></div>
            </div>
        <?php endif; ?>

        <?= $content ?? '' ?>
    </main>

    <footer class="site-footer">
        <div class="wrap footer-row">
            <div>
                <strong>Garage Racing</strong>
                <p>Sửa chữa và bảo dưỡng xe máy.</p>
            </div>
            <div>
                <p>Giờ mở cửa: 8:00 đến 18:00, thứ Hai đến thứ Bảy</p>
                <p>Hotline: 0900 000 000</p>
                <p>Địa chỉ: (cập nhật địa chỉ gara)</p>
            </div>
        </div>
    </footer>

    <script src="<?= $baseUrl ?>/public/assets/js/user.js?v=1"></script>

</body>
</html>
