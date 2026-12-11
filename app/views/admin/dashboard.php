
<?php

$total = $total ?? 0;
$waiting = $waiting ?? 0;
$inProgress = $inProgress ?? 0;
$completed = $completed ?? 0;

$repairs = $repairs ?? [];
$mechanics = $mechanics ?? [];
$bookings = $bookings ?? [];
$invoices = $invoices ?? [];

$adminMessage = $_SESSION['admin_message'] ?? null;
unset($_SESSION['admin_message']);

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrf = $_SESSION['csrf_token'];
$role = $_SESSION['admin']['role'] ?? '';
$adminName = $_SESSION['admin']['name'] ?? 'Nhân viên';

function dashboardEscape($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function dashboardMoney($value): string
{
    return number_format((float)$value, 0, ',', '.') . ' đ';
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

            <a href="#invoice-list" class="menu-item">
                <span>▤</span>
                Hóa đơn & thanh toán
            </a>

            <?php if ($role === 'Quản lý'): ?>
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

        <!-- TOPBAR -->
        <header class="topbar">
            <div>
                <h1>Dashboard</h1>
                <p>Quản lý hoạt động gara sửa chữa xe máy</p>
            </div>

            <div class="admin-profile">
                <div class="avatar">
                    <?= dashboardEscape(mb_strtoupper(mb_substr($adminName, 0, 1, 'UTF-8'), 'UTF-8')) ?>
                </div>

                <div>
                    <strong><?= dashboardEscape($adminName) ?></strong>
                    <small><?= dashboardEscape($role) ?></small>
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

        <!-- THÔNG BÁO -->
        <?php if (!empty($adminMessage)): ?>
            <div style="
                padding:14px 18px;
                margin:18px 0;
                border-radius:6px;
                background:<?= ($adminMessage['type'] ?? '') === 'success' ? '#e8f7ed' : '#fdeaea' ?>;
                color:<?= ($adminMessage['type'] ?? '') === 'success' ? '#16743b' : '#a51d2d' ?>;
            ">
                <?= dashboardEscape($adminMessage['text'] ?? '') ?>
            </div>
        <?php endif; ?>


        <!-- ===================================================== -->
        <!-- QUẢN LÝ LỊCH HẸN -->
        <!-- ===================================================== -->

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
                            $bookingStatus = $booking['TrangThai'] ?? '';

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

                                <td>
                                    #<?= (int)$booking['MaLichHen'] ?>
                                </td>

                                <td>
                                    <?= dashboardEscape($booking['TenKhachHang']) ?>
                                </td>

                                <td>
                                    <?= dashboardEscape($booking['SoDienThoai']) ?>
                                </td>

                                <td>
                                    <span class="license-plate">
                                        <?= dashboardEscape($booking['BienSoXe']) ?>
                                    </span>
                                    <br>
                                    <small>
                                        <?= dashboardEscape($booking['LoaiXe'] ?? '') ?>
                                    </small>
                                </td>

                                <td>
                                    <?= !empty($booking['NgayHen'])
                                        ? dashboardEscape(date('d/m/Y', strtotime($booking['NgayHen'])))
                                        : '' ?>
                                    <br>
                                    <?= dashboardEscape($booking['GioHen'] ?? '') ?>
                                </td>

                                <td>
                                    <?= dashboardEscape($booking['TenDichVu'] ?? 'Không có dịch vụ') ?>
                                </td>

                                <td>
                                    <span class="status <?= $bookingStatusClass ?>">
                                        <?= dashboardEscape($bookingStatus) ?>
                                    </span>

                                    <?php if (!empty($booking['MaPhieuSC'])): ?>
                                        <br>
                                        <small>
                                            Phiếu:
                                            <?= dashboardEscape($booking['MaPhieuSC']) ?>
                                        </small>
                                    <?php endif; ?>
                                </td>

                                <td>

                                    <?php if ($bookingStatus === 'Chờ xác nhận' && in_array($role, ['Quản lý', 'Lễ tân'], true)): ?>

                                        <form method="POST" action="index.php?url=admin/confirmBooking">

                                            <input type="hidden" name="csrf_token"
                                                value="<?= dashboardEscape($csrf) ?>">

                                            <input type="hidden" name="booking_id"
                                                value="<?= (int)$booking['MaLichHen'] ?>">

                                            <button type="submit" class="btn-update">
                                                Xác nhận
                                            </button>

                                        </form>

                                    <?php elseif ($bookingStatus === 'Đã xác nhận' && in_array($role, ['Quản lý', 'Lễ tân'], true)): ?>

                                        <form method="POST"
                                              action="index.php?url=admin/receiveBooking"
                                              onsubmit="return confirm('Xác nhận khách đã mang xe đến gara? Hệ thống sẽ tạo phiếu sửa chữa.');">

                                            <input type="hidden" name="csrf_token"
                                                value="<?= dashboardEscape($csrf) ?>">

                                            <input type="hidden" name="booking_id"
                                                value="<?= (int)$booking['MaLichHen'] ?>">

                                            <button type="submit" class="btn-update">
                                                Tiếp nhận xe
                                            </button>

                                        </form>

                                    <?php elseif (!empty($booking['MaPhieuSC'])): ?>

                                        <span class="status completed">
                                            Đã tạo phiếu
                                        </span>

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


        <!-- ===================================================== -->
        <!-- QUẢN LÝ PHIẾU SỬA CHỮA VÀ PHÂN CÔNG THỢ -->
        <!-- ===================================================== -->

        <section class="table-section" id="repair-list">

            <div class="section-heading">
                <div>
                    <h2>QUẢN LÝ PHIẾU SỬA CHỮA</h2>
                    <p>Theo dõi tiến độ và phân công thợ sửa chữa xe</p>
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
                            <th>NGƯỜI TIẾP NHẬN</th>
                            <th>THỢ PHỤ TRÁCH</th>
                            <th>TRẠNG THÁI</th>
                            <th>CẬP NHẬT</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (empty($repairs)): ?>

                        <tr>
                            <td colspan="9" class="empty-data">
                                Chưa có phiếu sửa chữa nào.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($repairs as $repair): ?>

                            <?php
                            $repairStatus = $repair['TrangThai'] ?? '';
                            $statusClass = 'waiting';

                            if ($repairStatus === 'Đang sửa chữa') {
                                $statusClass = 'progress';
                            } elseif ($repairStatus === 'Chờ lấy xe') {
                                $statusClass = 'pickup';
                            } elseif ($repairStatus === 'Hoàn thành') {
                                $statusClass = 'completed';
                            }
                            ?>

                            <tr>

                                <td>
                                    <strong>
                                        <?= dashboardEscape($repair['MaPhieuSC']) ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= dashboardEscape($repair['TenKhachHang']) ?>
                                </td>

                                <td>
                                    <?= dashboardEscape($repair['SoDienThoai']) ?>
                                </td>

                                <td>
                                    <span class="license-plate">
                                        <?= dashboardEscape($repair['BienSoXe']) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= dashboardEscape($repair['NgayTiepNhan'] ?? '') ?>
                                </td>

                                <td>
                                    <?= dashboardEscape($repair['TenNhanVienTiepNhan'] ?? 'Chưa rõ') ?>
                                </td>

                                <!-- THỢ PHỤ TRÁCH -->
                                <td>

                                    <?php if (!empty($repair['TenThoPhuTrach'])): ?>

                                        <strong>
                                            <?= dashboardEscape($repair['TenThoPhuTrach']) ?>
                                        </strong>

                                        <br>

                                        <small>
                                            <?= dashboardEscape($repair['MaThoPhuTrach']) ?>
                                        </small>

                                    <?php else: ?>

                                        <span class="status waiting">
                                            Chưa phân công
                                        </span>

                                    <?php endif; ?>


                                    <!-- Chỉ quản lý được phân công hoặc đổi thợ -->
                                    <?php if (in_array($role, ['Quản lý', 'Lễ tân'], true)): ?>

                                        <form
                                            method="POST"
                                            action="index.php?url=admin/assignMechanic"
                                            class="status-form"
                                            style="margin-top:8px;"
                                            onsubmit="return confirm('Bạn có chắc muốn phân công thợ cho phiếu này?');"
                                        >

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= dashboardEscape($csrf) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="repair_id"
                                                value="<?= dashboardEscape($repair['MaPhieuSC']) ?>"
                                            >

                                            <select name="mechanic_id" required>

                                                <option value="">
                                                    -- Chọn thợ sửa xe --
                                                </option>

                                                <?php foreach ($mechanics as $mechanic): ?>

                                                    <option
                                                        value="<?= dashboardEscape($mechanic['MaNhanVien']) ?>"
                                                        <?= ($repair['MaThoPhuTrach'] ?? '') === $mechanic['MaNhanVien']
                                                            ? 'selected'
                                                            : '' ?>
                                                    >
                                                        <?= dashboardEscape(
                                                            $mechanic['MaNhanVien'] . ' - ' . $mechanic['HoTen']
                                                        ) ?>
                                                    </option>

                                                <?php endforeach; ?>

                                            </select>

                                            <button
                                                type="submit"
                                                class="btn-update"
                                                <?= empty($mechanics) ? 'disabled' : '' ?>
                                            >
                                                <?= empty($repair['MaThoPhuTrach'])
                                                    ? 'Phân công'
                                                    : 'Đổi thợ' ?>
                                            </button>

                                        </form>

                                        <?php if (empty($mechanics)): ?>
                                            <small class="muted">
                                                Không có thợ đang hoạt động.
                                            </small>
                                        <?php endif; ?>

                                    <?php endif; ?>

                                </td>

                                <!-- TRẠNG THÁI -->
                                <td>
                                    <span class="status <?= $statusClass ?>">
                                        <?= dashboardEscape($repairStatus) ?>
                                    </span>
                                </td>

                                <!-- CẬP NHẬT TRẠNG THÁI -->
                                <td>

                                    <?php if (in_array($role, ['Quản lý', 'Thợ sửa xe'], true)): ?>

                                        <?php
                                        $canMechanicUpdate =
                                            $role !== 'Thợ sửa xe' ||
                                            ($repair['MaThoPhuTrach'] ?? '') === ($_SESSION['admin']['id'] ?? '');
                                        ?>

                                        <?php if ($canMechanicUpdate): ?>

                                            <form
                                                method="POST"
                                                action="index.php?url=admin/updateStatus"
                                                class="status-form"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= dashboardEscape($csrf) ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="repair_id"
                                                    value="<?= dashboardEscape($repair['MaPhieuSC']) ?>"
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
                                                            value="<?= dashboardEscape($status) ?>"
                                                            <?= $repairStatus === $status ? 'selected' : '' ?>
                                                        >
                                                            <?= dashboardEscape($status) ?>
                                                        </option>

                                                    <?php endforeach; ?>

                                                </select>

                                                <button type="submit" class="btn-update">
                                                    Lưu
                                                </button>

                                            </form>

                                        <?php else: ?>

                                            <span class="muted">
                                                Không phải phiếu được giao
                                            </span>

                                        <?php endif; ?>

                                    <?php else: ?>

                                        <span class="muted">
                                            Chỉ quản lý và thợ được cập nhật
                                        </span>

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>


        <!-- ===================================================== -->
        <!-- HÓA ĐƠN VÀ THANH TOÁN -->
        <!-- ===================================================== -->

        <section class="table-section" id="invoice-list" style="margin-top:25px;">

            <div class="section-heading">
                <div>
                    <h2>HÓA ĐƠN SỬA CHỮA & THANH TOÁN</h2>
                    <p>Tạo hóa đơn cho xe đã sửa xong và xác nhận khi khách đã thanh toán</p>
                </div>

                <span class="record-count">
                    <?= count($invoices) ?> hóa đơn
                </span>
            </div>

            <!-- DANH SÁCH HÓA ĐƠN -->
            <div class="table-responsive">

                <table class="repair-table">

                    <thead>
                        <tr>
                            <th>MÃ HÓA ĐƠN</th>
                            <th>PHIẾU / BIỂN SỐ</th>
                            <th>KHÁCH HÀNG</th>
                            <th>TIỀN CÔNG</th>
                            <th>PHỤ TÙNG</th>
                            <th>TỔNG TIỀN</th>
                            <th>THANH TOÁN</th>
                            <th>THAO TÁC</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (empty($invoices)): ?>

                        <tr>
                            <td colspan="8" class="empty-data">
                                Chưa có hóa đơn nào.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($invoices as $invoice): ?>

                            <tr>

                                <td>
                                    <strong>
                                        <?= dashboardEscape($invoice['MaHoaDon']) ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= dashboardEscape($invoice['MaPhieuSC']) ?>
                                    <br>
                                    <small>
                                        <?= dashboardEscape($invoice['BienSoXe']) ?>
                                    </small>
                                </td>

                                <td>
                                    <?= dashboardEscape($invoice['TenKhachHang']) ?>
                                    <br>
                                    <small>
                                        <?= dashboardEscape($invoice['SoDienThoai']) ?>
                                    </small>
                                </td>

                                <td>
                                    <?= dashboardMoney($invoice['TienCong']) ?>
                                </td>

                                <td>
                                    <?= dashboardMoney($invoice['TienPhuTung']) ?>
                                </td>

                                <td>
                                    <strong>
                                        <?= dashboardMoney($invoice['TongTien']) ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= dashboardEscape($invoice['TrangThaiThanhToan']) ?>

                                    <?php if (!empty($invoice['PhuongThucThanhToan'])): ?>
                                        <br>
                                        <small>
                                            <?= dashboardEscape($invoice['PhuongThucThanhToan']) ?>
                                        </small>
                                    <?php endif; ?>
                                </td>

                                <td>

                                    <?php if (
                                        $invoice['TrangThaiThanhToan'] === 'Chờ xác nhận'
                                        && in_array($role, ['Quản lý', 'Lễ tân'], true)
                                    ): ?>

                                        <form
                                            method="POST"
                                            action="index.php?url=admin/confirmInvoicePayment"
                                            onsubmit="return confirm('Xác nhận gara đã nhận đủ tiền cho hóa đơn này?');"
                                        >

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= dashboardEscape($csrf) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="invoice_id"
                                                value="<?= dashboardEscape($invoice['MaHoaDon']) ?>"
                                            >

                                            <button type="submit" class="btn-update">
                                                Xác nhận đã thu
                                            </button>

                                        </form>

                                    <?php else: ?>

                                        <span class="muted">
                                            <?= $invoice['TrangThaiThanhToan'] === 'Đã thanh toán'
                                                ? 'Đã hoàn tất'
                                                : 'Chưa có yêu cầu' ?>
                                        </span>

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>


            <!-- TẠO HÓA ĐƠN -->
            <?php if (in_array($role, ['Quản lý', 'Lễ tân'], true)): ?>

                <h3 style="margin:24px 0 12px;">
                    TẠO HÓA ĐƠN CHO PHIẾU ĐÃ SỬA XONG
                </h3>

                <p style="color:#777;margin-bottom:15px;">
                    Chỉ những xe ở trạng thái Chờ lấy xe hoặc Hoàn thành mới được tạo hóa đơn.
                </p>

                <div class="table-responsive">

                    <table class="repair-table">

                        <thead>
                            <tr>
                                <th>MÃ PHIẾU</th>
                                <th>KHÁCH HÀNG</th>
                                <th>BIỂN SỐ</th>
                                <th>TRẠNG THÁI XE</th>
                                <th>CHI PHÍ HÓA ĐƠN</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php
                        $invoiceRepairIds = array_map(
                            'strval',
                            array_column($invoices, 'MaPhieuSC')
                        );

                        $eligibleRepairs = array_filter(
                            $repairs,
                            function ($repair) use ($invoiceRepairIds) {
                                return in_array(
                                    $repair['TrangThai'],
                                    ['Chờ lấy xe', 'Hoàn thành'],
                                    true
                                ) && !in_array(
                                    (string)$repair['MaPhieuSC'],
                                    $invoiceRepairIds,
                                    true
                                );
                            }
                        );
                        ?>

                        <?php if (empty($eligibleRepairs)): ?>

                            <tr>
                                <td colspan="5" class="empty-data">
                                    Không có phiếu đủ điều kiện tạo hóa đơn.
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($eligibleRepairs as $repair): ?>

                                <tr>

                                    <td>
                                        <?= dashboardEscape($repair['MaPhieuSC']) ?>
                                    </td>

                                    <td>
                                        <?= dashboardEscape($repair['TenKhachHang']) ?>
                                    </td>

                                    <td>
                                        <?= dashboardEscape($repair['BienSoXe']) ?>
                                    </td>

                                    <td>
                                        <?= dashboardEscape($repair['TrangThai']) ?>
                                    </td>

                                    <td>

                                        <form
                                            method="POST"
                                            action="index.php?url=admin/createInvoice"
                                            class="status-form invoice-form"
                                            onsubmit="return confirm('Tạo hóa đơn cho phiếu <?= dashboardEscape($repair['MaPhieuSC']) ?>?');"
                                        >

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= dashboardEscape($csrf) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="repair_id"
                                                value="<?= dashboardEscape($repair['MaPhieuSC']) ?>"
                                            >

                                            <label>
                                                Tiền công (VNĐ)
                                                <input
                                                    type="number"
                                                    name="labor"
                                                    class="invoice-cost"
                                                    min="0"
                                                    max="1000000000"
                                                    step="1000"
                                                    value="0"
                                                    required
                                                >
                                            </label>

                                            <label>
                                                Tiền phụ tùng (VNĐ)
                                                <input
                                                    type="number"
                                                    name="parts"
                                                    class="invoice-cost"
                                                    min="0"
                                                    max="1000000000"
                                                    step="1000"
                                                    value="0"
                                                    required
                                                >
                                            </label>

                                            <label>
                                                Ghi chú
                                                <input
                                                    type="text"
                                                    name="note"
                                                    maxlength="500"
                                                    placeholder="Nội dung sửa chữa / phụ tùng"
                                                >
                                            </label>

                                            <!-- HIỂN THỊ TỔNG TIỀN TỰ ĐỘNG -->
                                            <div style="
                                                margin:12px 0;
                                                padding:12px;
                                                background:#f3f4f6;
                                                border-radius:6px;
                                            ">
                                                <strong>Tổng thanh toán:</strong>

                                                <span
                                                    class="invoice-total"
                                                    style="
                                                        display:block;
                                                        margin-top:5px;
                                                        font-size:20px;
                                                        font-weight:bold;
                                                        color:#dc2626;
                                                    "
                                                >
                                                    0 đ
                                                </span>
                                            </div>

                                            <button
                                                type="submit"
                                                class="btn-update"
                                            >
                                                Tạo hóa đơn
                                            </button>

                                        </form>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        </section>


        <!-- FOOTER -->
        <footer class="admin-footer">
            © 2026 GARAGE RACING - HỆ THỐNG QUẢN LÝ GARA XE MÁY
        </footer>

    </main>

</div>


<!-- TÍNH TỔNG TIỀN TỰ ĐỘNG TRÊN FORM -->
<script>
document.querySelectorAll('.invoice-form').forEach(function (form) {

    const laborInput = form.querySelector('[name="labor"]');
    const partsInput = form.querySelector('[name="parts"]');
    const totalElement = form.querySelector('.invoice-total');

    function updateTotal() {
        const labor = Number(laborInput.value) || 0;
        const parts = Number(partsInput.value) || 0;
        const total = labor + parts;

        totalElement.textContent =
            new Intl.NumberFormat('vi-VN').format(total) + ' đ';
    }

    laborInput.addEventListener('input', updateTotal);
    partsInput.addEventListener('input', updateTotal);

    updateTotal();
});
</script>
