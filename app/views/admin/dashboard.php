<?php

$total = $total ?? 0;
$waiting = $waiting ?? 0;
$inProgress = $inProgress ?? 0;
$completed = $completed ?? 0;
$repairs = $repairs ?? [];
$bookings = $bookings ?? [];
$adminMessage = $_SESSION['admin_message'] ?? null;
unset($_SESSION['admin_message']);

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

?>
<?php
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>

<div class="admin-container">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <div class="sidebar-logo">
            <div class="logo-icon">G</div>
            <div>
                <h2>GARAGE</h2>
                <span>RACING</span>
            </div>
        </div>

    
        <div class="sidebar-menu">

            <p class="menu-title">QUẢN LÝ HỆ THỐNG</p>

            <a href="index.php?url=admin/dashboard" class="menu-item active">
                <span>▦</span>
                Tổng quan
            </a>

            <a href="#booking-list" class="menu-item">
                <span>▣</span>
                Quản lý lịch hẹn
            </a>

            <a href="#repair-list" class="menu-item">
                <span>🔧</span>
                Phiếu sửa chữa
            </a>

            <?php if (($_SESSION['admin']['role'] ?? '') === 'Quản lý'): ?>

                <a href="index.php?url=admin/staff" class="menu-item">
                    <span>👥</span>
                    Quản lý nhân viên
                </a>

            <?php endif; ?>

        </div>


        <div class="sidebar-bottom">
            <a href="index.php?url=admin/logout" class="logout-link">
                <span>↪</span>
                Đăng xuất
            </a>
        </div>

    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">

        <header class="topbar">
            <div>
                <h1>Dashboard</h1>
                <p>Quản lý hoạt động gara sửa chữa xe máy</p>
            </div>

            <div class="admin-profile">
                <div class="avatar">
                    <?= strtoupper(substr($_SESSION['admin']['name'], 0, 1)) ?>
                </div>

                <div>
                    <strong>
                        <?= htmlspecialchars($_SESSION['admin']['name']) ?>
                    </strong>
                    <small>Administrator</small>
                </div>
            </div>
        </header>

        <!-- STATISTICS -->
        <section class="statistics">

            <div class="stat-card">
                <div class="stat-icon red">▣</div>
                <div>
                    <p>TỔNG PHIẾU SỬA CHỮA</p>
                    <h2><?= (int)$total ?></h2>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon orange">◷</div>
                <div>
                    <p>CHỜ KIỂM TRA</p>
                    <h2><?= (int)$waiting ?></h2>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon blue">⚙</div>
                <div>
                    <p>ĐANG SỬA CHỮA</p>
                    <h2><?= (int)$inProgress ?></h2>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon green">✓</div>
                <div>
                    <p>ĐÃ HOÀN THÀNH</p>
                    <h2><?= (int)$completed ?></h2>
                </div>
            </div>

        </section>


        <?php if (!empty($adminMessage)): ?>
            <div style="padding:14px 18px;margin:18px 0;border-radius:6px;
                background:<?= $adminMessage['type'] === 'success' ? '#e8f7ed' : '#fdeaea' ?>;
                color:<?= $adminMessage['type'] === 'success' ? '#16743b' : '#a51d2d' ?>;">
                <?= htmlspecialchars($adminMessage['text'], ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <!-- BOOKING LIST -->
        <section class="table-section" id="booking-list" style="margin-bottom:25px;">

            <div class="section-heading">
                <div>
                    <h2>QUẢN LÝ LỊCH HẸN</h2>
                    <p>Xác nhận lịch hẹn và tiếp nhận xe của khách hàng</p>
                </div>

                <span class="record-count">
                    <?= count($bookings) ?> lịch hẹn
                </span>
            </div>

            <div class="table-responsive">
                <table class="repair-table">
                    <thead>
                        <tr>
                            <th>MÃ LỊCH</th>
                            <th>KHÁCH HÀNG</th>
                            <th>SỐ ĐIỆN THOẠI</th>
                            <th>BIỂN SỐ XE</th>
                            <th>NGÀY GIỜ</th>
                            <th>DỊCH VỤ</th>
                            <th>TRẠNG THÁI</th>
                            <th>THAO TÁC</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($bookings)): ?>
                        <tr>
                            <td colspan="8" class="empty-data">
                                Chưa có lịch hẹn nào.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($bookings as $booking): ?>
                            <?php
                            $bookingStatus = $booking['TrangThai'];
                            if ($bookingStatus === 'Cho xac nhan') {
                                $bookingStatus = 'Chờ xác nhận';
                            } elseif ($bookingStatus === 'Da xac nhan') {
                                $bookingStatus = 'Đã xác nhận';
                            } elseif ($bookingStatus === 'Da tiep nhan') {
                                $bookingStatus = 'Đã tiếp nhận';
                            }

                            $bookingStatusClass = 'waiting';
                            if ($bookingStatus === 'Đã xác nhận') {
                                $bookingStatusClass = 'progress';
                            } elseif ($bookingStatus === 'Đã tiếp nhận') {
                                $bookingStatusClass = 'completed';
                            } elseif ($bookingStatus === 'Đã hủy') {
                                $bookingStatusClass = 'pickup';
                            }
                            ?>
                            <tr>
                                <td>#<?= (int)$booking['MaLichHen'] ?></td>
                                <td><?= htmlspecialchars($booking['TenKhachHang'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($booking['SoDienThoai'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td>
                                    <span class="license-plate">
                                        <?= htmlspecialchars($booking['BienSoXe'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                    <br>
                                    <small><?= htmlspecialchars($booking['LoaiXe'], ENT_QUOTES, 'UTF-8') ?></small>
                                </td>
                                <td>
                                    <?= htmlspecialchars(date('d/m/Y', strtotime($booking['NgayHen'])), ENT_QUOTES, 'UTF-8') ?>
                                    <br>
                                    <?= htmlspecialchars($booking['GioHen'], ENT_QUOTES, 'UTF-8') ?>
                                </td>
                                <td><?= htmlspecialchars($booking['TenDichVu'] ?? 'Không có dịch vụ', ENT_QUOTES, 'UTF-8') ?></td>
                                <td>
                                    <span class="status <?= $bookingStatusClass ?>">
                                        <?= htmlspecialchars($bookingStatus, ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                    <?php if (!empty($booking['MaPhieuSC'])): ?>
                                        <br><small>Phiếu: <?= htmlspecialchars($booking['MaPhieuSC'], ENT_QUOTES, 'UTF-8') ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($bookingStatus === 'Chờ xác nhận'): ?>
                                        <form method="POST" action="index.php?url=admin/confirmBooking">
                                            <input type="hidden" name="csrf_token"
                                                value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="booking_id"
                                                value="<?= (int)$booking['MaLichHen'] ?>">
                                            <button type="submit" class="btn-update">Xác nhận</button>
                                        </form>
                                    <?php elseif ($bookingStatus === 'Đã xác nhận'): ?>
                                        <form method="POST" action="index.php?url=admin/receiveBooking"
                                            onsubmit="return confirm('Xác nhận khách đã mang xe đến gara? Hệ thống sẽ tạo phiếu sửa chữa.');">
                                            <input type="hidden" name="csrf_token"
                                                value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="booking_id"
                                                value="<?= (int)$booking['MaLichHen'] ?>">
                                            <button type="submit" class="btn-update">Tiếp nhận xe</button>
                                        </form>
                                    <?php elseif (!empty($booking['MaPhieuSC'])): ?>
                                        <span class="status completed">Đã tạo phiếu</span>
                                    <?php else: ?>
                                        <span class="muted">Không có thao tác</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- REPAIR LIST -->
        <section class="table-section" id="repair-list">

            <div class="section-heading">
                <div>
                    <h2>QUẢN LÝ PHIẾU SỬA CHỮA</h2>
                    <p>Theo dõi và cập nhật tiến độ sửa chữa xe</p>
                </div>

                <span class="record-count">
                    <?= count($repairs) ?> phiếu
                </span>
            </div>

            <div class="table-responsive">

                <table class="repair-table">

                    <thead>
                        <tr>
                            <th>MÃ PHIẾU</th>
                            <th>KHÁCH HÀNG</th>
                            <th>SỐ ĐIỆN THOẠI</th>
                            <th>BIỂN SỐ XE</th>
                            <th>NGÀY TIẾP NHẬN</th>
                            <th>NHÂN VIÊN</th>
                            <th>TRẠNG THÁI</th>
                            <th>CẬP NHẬT</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (empty($repairs)): ?>

                        <tr>
                            <td colspan="8" class="empty-data">
                                Chưa có phiếu sửa chữa nào.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($repairs as $repair): ?>

                            <tr>
                                <td>
                                    <strong>
                                        <?= htmlspecialchars($repair['MaPhieuSC']) ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= htmlspecialchars($repair['TenKhachHang']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($repair['SoDienThoai']) ?>
                                </td>

                                <td>
                                    <span class="license-plate">
                                        <?= htmlspecialchars($repair['BienSoXe']) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= htmlspecialchars($repair['NgayTiepNhan']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($repair['TenNhanVien'] ?? 'Chưa phân công') ?>
                                </td>

                                <td>
                                    <?php
                                    $statusClass = 'waiting';

                                    if ($repair['TrangThai'] === 'Đang sửa chữa') {
                                        $statusClass = 'progress';
                                    } elseif ($repair['TrangThai'] === 'Chờ lấy xe') {
                                        $statusClass = 'pickup';
                                    } elseif ($repair['TrangThai'] === 'Hoàn thành') {
                                        $statusClass = 'completed';
                                    }
                                    ?>

                                    <span class="status <?= $statusClass ?>">
                                        <?= htmlspecialchars($repair['TrangThai']) ?>
                                    </span>
                                </td>

                                <td>
                                    <form
                                        method="POST"
                                        action="index.php?url=admin/updateStatus"
                                        class="status-form"
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="repair_id"
                                            value="<?= htmlspecialchars($repair['MaPhieuSC']) ?>"
                                        >

                                        <select name="status" required>
                                            <?php
                                            $statuses = [
                                                'Chờ kiểm tra',
                                                'Đang sửa chữa',
                                                'Chờ lấy xe',
                                                'Hoàn thành'
                                            ];
                                            ?>

                                            <?php foreach ($statuses as $status): ?>
                                                <option
                                                    value="<?= htmlspecialchars($status) ?>"
                                                    <?= $repair['TrangThai'] === $status ? 'selected' : '' ?>
                                                >
                                                    <?= htmlspecialchars($status) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>

                                        <button type="submit" class="btn-update">
                                            Lưu
                                        </button>

                                    </form>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <footer class="admin-footer">
            © 2026 GARAGE RACING - HỆ THỐNG QUẢN LÝ GARA XE MÁY
        </footer>

    </main>

</div>