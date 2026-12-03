<section class="section">
    <div class="wrap">
        <div class="page-title">
            <h1>Xe của tôi</h1>
            <p>Xin chào <?= e($customer['name']) ?>. Dưới đây là lịch hẹn và các lần sửa xe của bạn.</p>
        </div>

        <h2 class="block-title">Đang và đã sửa chữa</h2>

        <?php if (empty($repairs)): ?>
            <p class="empty">
                Chưa có phiếu sửa chữa nào gắn với tài khoản này.
                <a href="index.php?url=user/booking">Đặt lịch sửa xe</a>
            </p>
        <?php else: ?>
            <div class="repair-list">
                <?php foreach ($repairs as $r): ?>
                    <?php $current = array_search($r['TrangThai'], $steps, true); ?>
                    <article class="repair" id="repair-<?= e($r['MaPhieuSC']) ?>">
                        <div class="repair-top">
                            <div class="plate plate-sm"><?= e($r['BienSoXe']) ?></div>
                            <div class="repair-meta">
                                <span>Phiếu <?= e($r['MaPhieuSC']) ?></span>
                                <span>Tiếp nhận <?= e(date('d/m/Y', strtotime($r['NgayTiepNhan']))) ?></span>
                            </div>
                        </div>

                        <ol class="track track-row">
                            <?php foreach ($steps as $i => $label): ?>
                                <?php
                                $cls = '';
                                if ($current !== false) {
                                    if ($i < $current) $cls = 'done';
                                    if ($i === $current) $cls = ($i === count($steps) - 1) ? 'done' : 'now';
                                }
                                ?>
                                <li class="<?= $cls ?>"><span class="dot"></span><?= e($label) ?></li>
                            <?php endforeach; ?>
                        </ol>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <h2 class="block-title">Lịch hẹn của tôi</h2>

        <?php if (empty($bookings)): ?>
            <p class="empty">Bạn chưa đặt lịch nào.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="price-table">
                    <thead>
                        <tr>
                            <th>Ngày giờ</th>
                            <th>Xe</th>
                            <th>Dịch vụ</th>
                            <th>Trạng thái</th>
                            <th>Phiếu sửa chữa</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bookings as $b): ?>
                            <tr>
                                <td class="cell-name"><?= e(date('d/m/Y', strtotime($b['NgayHen']))) ?>, <?= e($b['GioHen']) ?></td>
                                <td><?= e($b['BienSoXe']) ?> <span class="muted"><?= e($b['LoaiXe']) ?></span></td>
                                <td><?= e($b['TenDichVu'] ?? 'Đã ngừng cung cấp') ?></td>
                                <?php
                                $bookingStatus = $b['TrangThai'];
                                if ($bookingStatus === 'Cho xac nhan') {
                                    $bookingStatus = 'Chờ xác nhận';
                                } elseif ($bookingStatus === 'Da xac nhan') {
                                    $bookingStatus = 'Đã xác nhận';
                                } elseif ($bookingStatus === 'Da tiep nhan') {
                                    $bookingStatus = 'Đã tiếp nhận';
                                }

                                $bookingTagClass = 'tag';
                                if ($bookingStatus === 'Đã tiếp nhận') {
                                    $bookingTagClass .= ' completed';
                                } elseif ($bookingStatus === 'Đã xác nhận') {
                                    $bookingTagClass .= ' confirmed';
                                } elseif ($bookingStatus === 'Đã hủy') {
                                    $bookingTagClass .= ' cancelled';
                                }
                                ?>
                                <td><span class="<?= e($bookingTagClass) ?>"><?= e($bookingStatus) ?></span></td>
                                <td>
                                    <?php if (!empty($b['MaPhieuSC'])): ?>
                                        <a class="btn btn-red"
                                           style="padding:8px 12px;font-size:13px;"
                                           href="index.php?url=user/history#repair-<?= rawurlencode($b['MaPhieuSC']) ?>">
                                            <?= e($b['MaPhieuSC']) ?> - Theo dõi
                                        </a>
                                    <?php else: ?>
                                        <span class="muted">Chưa có phiếu</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <p class="cta-line">
            <a class="btn btn-red" href="index.php?url=user/booking">Đặt lịch mới</a>
        </p>
    </div>
</section>
