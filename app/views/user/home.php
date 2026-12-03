<section class="hero">
    <div class="wrap hero-grid">
        <div class="hero-text">
            <h1>Xe khỏe, ra đường yên tâm.</h1>
            <p class="lead">
                Đặt lịch sửa xe trước, đến là có người làm ngay.
                Theo dõi xe của bạn đang ở bước nào mà không cần gọi điện hỏi.
            </p>
            <div class="hero-actions">
                <a class="btn btn-red" href="index.php?url=user/booking">Đặt lịch sửa xe</a>
                <a class="btn btn-ghost-light" href="index.php?url=user/services">Xem bảng giá</a>
            </div>
        </div>

        <div class="board" aria-label="Ví dụ bảng theo dõi xe">
            <div class="board-head">
                <span>Bảng theo dõi xe</span>
                <span class="board-sample">Ví dụ</span>
            </div>
            <div class="plate">59-X1 123.45</div>
            <ol class="track">
                <li class="done"><span class="dot"></span>Chờ kiểm tra</li>
                <li class="done"><span class="dot"></span>Đang sửa chữa</li>
                <li class="now"><span class="dot"></span>Chờ lấy xe</li>
                <li><span class="dot"></span>Hoàn thành</li>
            </ol>
            <p class="board-note">Sau khi đăng nhập, bạn thấy đúng các bước này cho xe của mình.</p>
        </div>
    </div>
</section>

<section class="section">
    <div class="wrap">
        <div class="section-head">
            <h2>Dịch vụ thường làm</h2>
            <a class="link-more" href="index.php?url=user/services">Xem toàn bộ bảng giá</a>
        </div>

        <?php if (empty($services)): ?>
            <p class="empty">Bảng giá đang được cập nhật. Vui lòng quay lại sau.</p>
        <?php else: ?>
            <div class="service-grid">
                <?php foreach ($services as $s): ?>
                    <article class="service-card">
                        <h3><?= e($s['TenDichVu']) ?></h3>
                        <p><?= e($s['MoTa']) ?></p>
                        <div class="service-price">
                            <span>từ</span>
                            <strong><?= number_format((int)$s['GiaTu'], 0, ',', '.') ?> đ</strong>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="section section-dark">
    <div class="wrap">
        <h2>Từ lúc đặt lịch đến lúc nhận xe</h2>
        <ol class="steps">
            <li>
                <h3>Đặt lịch</h3>
                <p>Chọn dịch vụ, ngày và giờ. Mất chưa đến một phút.</p>
            </li>
            <li>
                <h3>Gara tiếp nhận</h3>
                <p>Mang xe đến đúng giờ hẹn, thợ kiểm tra và báo tình trạng.</p>
            </li>
            <li>
                <h3>Sửa chữa</h3>
                <p>Bạn xem trạng thái trên trang Xe của tôi, không cần chờ tại gara.</p>
            </li>
            <li>
                <h3>Nhận xe</h3>
                <p>Khi trạng thái chuyển sang Chờ lấy xe, bạn đến lấy xe.</p>
            </li>
        </ol>
    </div>
</section>
