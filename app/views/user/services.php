<section class="section">
    <div class="wrap">
        <div class="page-title">
            <h1>Bảng giá dịch vụ</h1>
            <p>Giá chỉ mang tính tham khảo, tính theo tình trạng xe thực tế sau khi thợ kiểm tra.</p>
        </div>

        <?php if (empty($services)): ?>
            <p class="empty">Bảng giá đang được cập nhật. Vui lòng quay lại sau.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="price-table">
                    <thead>
                        <tr>
                            <th>Dịch vụ</th>
                            <th>Nội dung</th>
                            <th>Thời gian</th>
                            <th class="num">Giá từ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($services as $s): ?>
                            <tr>
                                <td class="cell-name"><?= e($s['TenDichVu']) ?></td>
                                <td><?= e($s['MoTa']) ?></td>
                                <td><?= e($s['ThoiGian']) ?></td>
                                <td class="num"><?= number_format((int)$s['GiaTu'], 0, ',', '.') ?> đ</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <p class="cta-line">
                <a class="btn btn-red" href="index.php?url=user/booking">Đặt lịch sửa xe</a>
            </p>
        <?php endif; ?>
    </div>
</section>
