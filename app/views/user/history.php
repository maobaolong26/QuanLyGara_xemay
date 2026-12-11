
<section class="section">

    <div class="wrap">

        <div class="page-title">

            <h1>Xe của tôi</h1>

            <p>
                Xin chào <?= e($customer['name']) ?>.
                Dưới đây là lịch hẹn và các lần sửa xe của bạn.
            </p>

        </div>

        <!-- ================================= -->
        <!-- LỊCH SỬ SỬA CHỮA -->
        <!-- ================================= -->

        <h2 class="block-title">
            Đang và đã sửa chữa
        </h2>

        <?php if (empty($repairs)): ?>

            <p class="empty">
                Chưa có phiếu sửa chữa nào gắn với tài khoản này.

                <a href="index.php?url=user/booking">
                    Đặt lịch sửa xe
                </a>
            </p>

        <?php else: ?>

            <div class="repair-list">

                <?php foreach ($repairs as $r): ?>

                    <?php
                    $current = array_search(
                        $r['TrangThai'],
                        $steps,
                        true
                    );
                    ?>

                    <article
                        class="repair"
                        id="repair-<?= e($r['MaPhieuSC']) ?>"
                    >

                        <div class="repair-top">

                            <div class="plate plate-sm">
                                <?= e($r['BienSoXe']) ?>
                            </div>

                            <div class="repair-meta">

                                <span>
                                    Phiếu <?= e($r['MaPhieuSC']) ?>
                                </span>

                                <span>
                                    Tiếp nhận
                                    <?= e(date(
                                        'd/m/Y',
                                        strtotime($r['NgayTiepNhan'])
                                    )) ?>
                                </span>

                            </div>

                        </div>

                        <ol class="track track-row">

                            <?php foreach ($steps as $i => $label): ?>

                                <?php

                                $cls = '';

                                if ($current !== false) {

                                    if ($i < $current) {
                                        $cls = 'done';
                                    }

                                    if ($i === $current) {
                                        $cls = ($i === count($steps) - 1)
                                            ? 'done'
                                            : 'now';
                                    }
                                }

                                ?>

                                <li class="<?= $cls ?>">
                                    <span class="dot"></span>
                                    <?= e($label) ?>
                                </li>

                            <?php endforeach; ?>

                        </ol>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>


        <!-- ================================= -->
        <!-- HÓA ĐƠN VÀ THANH TOÁN -->
        <!-- ================================= -->

        <h2 class="block-title" id="invoice-list">
            Hóa đơn sửa chữa & thanh toán
        </h2>

        <?php if (empty($invoices)): ?>

            <p class="empty">
                Chưa có hóa đơn sửa chữa nào được tạo cho tài khoản của bạn.
            </p>

        <?php else: ?>

            <div class="table-wrap">

                <table class="price-table">

                    <thead>

                        <tr>
                            <th>Mã hóa đơn</th>
                            <th>Phiếu / Biển số</th>
                            <th>Ngày lập</th>
                            <th>Tiền công</th>
                            <th>Phụ tùng</th>
                            <th>Tổng tiền</th>
                            <th>Trạng thái</th>
                            <th>Thanh toán</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php foreach ($invoices as $invoice): ?>

                        <?php

                        $paymentStatus = $invoice['TrangThaiThanhToan'];

                        $paymentClass = 'tag';

                        if ($paymentStatus === 'Đã thanh toán') {
                            $paymentClass .= ' completed';
                        } elseif ($paymentStatus === 'Chờ xác nhận') {
                            $paymentClass .= ' confirmed';
                        }

                        ?>

                        <tr>

                            <td class="cell-name">
                                <?= e($invoice['MaHoaDon']) ?>
                            </td>

                            <td>

                                <?= e($invoice['MaPhieuSC']) ?>

                                <br>

                                <span class="muted">
                                    <?= e($invoice['BienSoXe']) ?>
                                </span>

                            </td>

                            <td>
                                <?= e(date(
                                    'd/m/Y',
                                    strtotime($invoice['NgayLap'])
                                )) ?>
                            </td>

                            <td>
                                <?= number_format(
                                    (float)$invoice['TienCong'],
                                    0,
                                    ',',
                                    '.'
                                ) ?> đ
                            </td>

                            <td>
                                <?= number_format(
                                    (float)$invoice['TienPhuTung'],
                                    0,
                                    ',',
                                    '.'
                                ) ?> đ
                            </td>

                            <td>

                                <strong>
                                    <?= number_format(
                                        (float)$invoice['TongTien'],
                                        0,
                                        ',',
                                        '.'
                                    ) ?> đ
                                </strong>

                            </td>

                            <td>

                                <span class="<?= e($paymentClass) ?>">
                                    <?= e($paymentStatus) ?>
                                </span>

                                <?php if (!empty($invoice['PhuongThucThanhToan'])): ?>

                                    <br>

                                    <small>
                                        <?= e($invoice['PhuongThucThanhToan']) ?>
                                    </small>

                                <?php endif; ?>

                            </td>

                            <td>

                                <?php if ($paymentStatus === 'Chưa thanh toán'): ?>

                                    <form
                                        method="POST"
                                        action="index.php?url=user/requestPayment"
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= e($csrf) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="invoice_id"
                                            value="<?= e($invoice['MaHoaDon']) ?>"
                                        >

                                        <select name="method" required>

                                            <option value="">
                                                Chọn cách thanh toán
                                            </option>

                                            <option value="Chuyển khoản">
                                                Chuyển khoản
                                            </option>

                                            <option value="Tiền mặt tại gara">
                                                Tiền mặt tại gara
                                            </option>

                                        </select>

                                        <button
                                            type="submit"
                                            class="btn btn-red"
                                            style="padding:8px 12px;font-size:13px;margin-top:6px;"
                                            onclick="return confirm('Gửi yêu cầu thanh toán hóa đơn này?');"
                                        >
                                            Gửi yêu cầu
                                        </button>

                                    </form>

                                <?php elseif ($paymentStatus === 'Chờ xác nhận'): ?>

                                    <span class="muted">
                                        Đang chờ gara xác nhận
                                    </span>

                                <?php elseif ($paymentStatus === 'Đã thanh toán'): ?>

                                    <span class="muted">
                                        Đã hoàn tất
                                    </span>

                                <?php else: ?>

                                    <span class="muted">
                                        <?= e($paymentStatus) ?>
                                    </span>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>


        <!-- ================================= -->
        <!-- LỊCH HẸN -->
        <!-- ================================= -->

        <h2 class="block-title">
            Lịch hẹn của tôi
        </h2>

        <?php if (empty($bookings)): ?>

            <p class="empty">
                Bạn chưa đặt lịch nào.
            </p>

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

                        <tr>

                            <td class="cell-name">

                                <?= e(date(
                                    'd/m/Y',
                                    strtotime($b['NgayHen'])
                                )) ?>,

                                <?= e($b['GioHen']) ?>

                            </td>

                            <td>

                                <?= e($b['BienSoXe']) ?>

                                <span class="muted">
                                    <?= e($b['LoaiXe']) ?>
                                </span>

                            </td>

                            <td>
                                <?= e(
                                    $b['TenDichVu'] ?? 'Đã ngừng cung cấp'
                                ) ?>
                            </td>

                            <td>

                                <span class="<?= e($bookingTagClass) ?>">
                                    <?= e($bookingStatus) ?>
                                </span>

                            </td>

                            <td>

                                <?php if (!empty($b['MaPhieuSC'])): ?>

                                    <a
                                        class="btn btn-red"
                                        style="padding:8px 12px;font-size:13px;"
                                        href="index.php?url=user/history#repair-<?= rawurlencode($b['MaPhieuSC']) ?>"
                                    >
                                        <?= e($b['MaPhieuSC']) ?> - Theo dõi
                                    </a>

                                <?php else: ?>

                                    <span class="muted">
                                        Chưa có phiếu
                                    </span>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>


        <!-- ĐẶT LỊCH MỚI -->

        <p class="cta-line">

            <a class="btn btn-red"
               href="index.php?url=user/booking">

                Đặt lịch mới

            </a>

        </p>

    </div>

</section>
