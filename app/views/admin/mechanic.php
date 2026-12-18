
<?php
$repairs = $repairs ?? [];

function mechanicEscape($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function mechanicMoney($value): string
{
    return number_format((float)$value, 0, ',', '.') . ' đ';
}
?>

<div class="admin-container">

    <aside class="sidebar">
        <div class="sidebar-logo">
            <div class="logo-icon">G</div>
            <div>
                <h2>GARAGE</h2>
                <span>RACING</span>
            </div>
        </div>

        <div class="sidebar-menu">
            <p class="menu-title">KHU VỰC THỢ SỬA XE</p>

            <a href="index.php?url=admin/mechanicDashboard"
               class="menu-item active">
                <span>🔧</span>
                Công việc được giao
            </a>
        </div>

        <div class="sidebar-bottom">
            <a href="index.php?url=admin/logout" class="logout-link">
                Đăng xuất
            </a>
        </div>
    </aside>

    <main class="main-content">

        <header class="topbar">
            <div>
                <h1>CÔNG VIỆC CỦA TÔI</h1>
                <p>Ghi nhận dịch vụ sửa chữa và phụ tùng sử dụng</p>
            </div>

            <div class="admin-profile">
                <div class="avatar">
                    <?= mechanicEscape(
                        strtoupper(substr($_SESSION['admin']['name'], 0, 1))
                    ) ?>
                </div>

                <div>
                    <strong>
                        <?= mechanicEscape($_SESSION['admin']['name']) ?>
                    </strong>
                    <small>Thợ sửa xe</small>
                </div>
            </div>
        </header>

        <?php if (!empty($_SESSION['admin_message'])): ?>
            <div style="
                padding:14px;
                margin:15px 0;
                border-radius:8px;
                background:#ecfdf5;
                color:#047857;
            ">
                <?= mechanicEscape($_SESSION['admin_message']['text']) ?>
            </div>
            <?php unset($_SESSION['admin_message']); ?>
        <?php endif; ?>

        <section class="table-section">

            <div class="section-heading">
                <div>
                    <h2>DANH SÁCH PHIẾU ĐƯỢC GIAO</h2>
                    <p>Chọn dịch vụ thực tế và phụ tùng đã sử dụng</p>
                </div>

                <span class="record-count">
                    <?= count($repairs) ?> phiếu
                </span>
            </div>

            <?php if (empty($repairs)): ?>

                <p class="empty-data">
                    Hiện chưa có phiếu sửa chữa được giao.
                </p>

            <?php else: ?>

                <?php foreach ($repairs as $repair): ?>

                    <?php
                    $selectedServices = $repair['SelectedServices'] ?? [];
                    $requestedServices = $repair['RequestedServices'] ?? [];
                    $selectedParts = $repair['SelectedParts'] ?? [];

                    $laborTotal = 0;
                    $partsTotal = 0;

                    foreach ($repair['ServiceCatalog'] as $service) {
                        if (in_array(
                            $service['MaDichVu'],
                            $selectedServices,
                            true
                        )) {
                            $laborTotal += (float)$service['DonGiaCong'];
                        }
                    }

                    foreach ($repair['PartCatalog'] as $part) {
                        $qty = (int)($selectedParts[$part['MaPhuTung']] ?? 0);
                        $partsTotal += $qty * (float)$part['DonGiaBan'];
                    }
                    ?>

                    <div style="
                        background:#fff;
                        padding:22px;
                        margin-bottom:25px;
                        border-radius:10px;
                        border:1px solid #e5e7eb;
                    ">

                        <div style="
                            display:flex;
                            justify-content:space-between;
                            flex-wrap:wrap;
                            gap:12px;
                            margin-bottom:18px;
                        ">
                            <div>
                                <h3 style="margin:0 0 8px;">
                                    PHIẾU <?= mechanicEscape($repair['MaPhieuSC']) ?>
                                </h3>

                                <p style="margin:5px 0;">
                                    Biển số:
                                    <strong><?= mechanicEscape($repair['BienSoXe']) ?></strong>
                                </p>

                                <p style="margin:5px 0;">
                                    Ngày tiếp nhận:
                                    <?= mechanicEscape($repair['NgayTiepNhan']) ?>
                                </p>

                                <p style="margin:5px 0;">
                                    Trạng thái:
                                    <strong><?= mechanicEscape($repair['TrangThai']) ?></strong>
                                </p>

                                <?php if (!empty($repair['DuKienHoanThanh'])): ?>
                                    <p style="margin:5px 0;">
                                        Dự kiến hoàn thành:
                                        <?= mechanicEscape($repair['DuKienHoanThanh']) ?>
                                    </p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <form method="POST"
                              action="index.php?url=admin/updateStatus">

                            <input type="hidden"
                                   name="csrf_token"
                                   value="<?= mechanicEscape($_SESSION['csrf_token']) ?>">

                            <input type="hidden"
                                   name="repair_id"
                                   value="<?= mechanicEscape($repair['MaPhieuSC']) ?>">

                            <input type="hidden"
                                   name="action"
                                   value="save_details">

                            <h4 style="margin-bottom:12px;">
                                1. DỊCH VỤ SỬA CHỮA
                            </h4>

                            <p style="color:#777;font-size:13px;">
                                Dịch vụ khách đã đặt được đánh dấu gợi ý.
                                Hãy kiểm tra và chọn đúng dịch vụ thực tế đã làm.
                            </p>

                            <div style="
                                border:1px solid #eee;
                                border-radius:8px;
                                padding:12px;
                                margin-bottom:20px;
                            ">

                                <?php foreach ($repair['ServiceCatalog'] as $service): ?>

                                    <?php
                                    $serviceId = $service['MaDichVu'];

                                    $checked = in_array(
                                        $serviceId,
                                        $selectedServices,
                                        true
                                    ) || (
                                        empty($selectedServices) &&
                                        in_array($serviceId, $requestedServices, true)
                                    );
                                    ?>

                                    <label style="
                                        display:flex;
                                        align-items:center;
                                        justify-content:space-between;
                                        gap:12px;
                                        padding:10px 5px;
                                        border-bottom:1px solid #eee;
                                        cursor:pointer;
                                    ">

                                        <span>
                                            <input
                                                type="checkbox"
                                                name="services[]"
                                                value="<?= mechanicEscape($serviceId) ?>"
                                                <?= $checked ? 'checked' : '' ?>
                                                class="service-check"
                                                data-price="<?= (float)$service['DonGiaCong'] ?>"
                                            >

                                            <?= mechanicEscape($service['TenDichVu']) ?>
                                        </span>

                                        <strong>
                                            <?= mechanicMoney($service['DonGiaCong']) ?>
                                        </strong>

                                    </label>

                                <?php endforeach; ?>

                            </div>

                            <h4 style="margin-bottom:12px;">
                                2. PHỤ TÙNG ĐÃ SỬ DỤNG
                            </h4>

                            <div style="overflow-x:auto;">

                                <table class="repair-table">

                                    <thead>
                                        <tr>
                                            <th>PHỤ TÙNG</th>
                                            <th>ĐƠN GIÁ</th>
                                            <th>TỒN KHO</th>
                                            <th>SỐ LƯỢNG SỬ DỤNG</th>
                                        </tr>
                                    </thead>

                                    <tbody>

                                    <?php foreach ($repair['PartCatalog'] as $part): ?>

                                        <?php
                                        $partId = $part['MaPhuTung'];
                                        $oldQty = (int)($selectedParts[$partId] ?? 0);
                                        ?>

                                        <tr>

                                            <td>
                                                <?= mechanicEscape($part['TenPhuTung']) ?>
                                            </td>

                                            <td>
                                                <?= mechanicMoney($part['DonGiaBan']) ?>
                                            </td>

                                            <td>
                                                <?= (int)$part['SoLuongTon'] + $oldQty ?>
                                            </td>

                                            <td>
                                                <input
                                                    type="number"
                                                    name="parts[<?= mechanicEscape($partId) ?>]"
                                                    class="part-quantity"
                                                    data-price="<?= (float)$part['DonGiaBan'] ?>"
                                                    data-old="<?= $oldQty ?>"
                                                    min="0"
                                                    max="<?= (int)$part['SoLuongTon'] + $oldQty ?>"
                                                    value="<?= $oldQty ?>"
                                                    style="width:100px;padding:8px;"
                                                >
                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                    </tbody>

                                </table>

                            </div>

                            <h4 style="margin:22px 0 12px;">
                                3. TRẠNG THÁI SỬA CHỮA
                            </h4>

                            <select name="status"
                                    required
                                    style="padding:10px;width:100%;max-width:300px;">

                                <?php
                                $statuses = [
                                    'Chờ kiểm tra',
                                    'Đang sửa chữa',
                                    'Chờ lấy xe',
                                    'Hoàn thành'
                                ];
                                ?>

                                <?php foreach ($statuses as $status): ?>
                                    <option value="<?= mechanicEscape($status) ?>"
                                        <?= $repair['TrangThai'] === $status ? 'selected' : '' ?>>
                                        <?= mechanicEscape($status) ?>
                                    </option>
                                <?php endforeach; ?>

                            </select>

                            <div style="
                                margin-top:20px;
                                padding:18px;
                                background:#f3f4f6;
                                border-radius:8px;
                            ">

                                <div style="display:flex;justify-content:space-between;margin:8px 0;">
                                    <span>Tiền công:</span>
                                    <strong class="labor-total">
                                        <?= mechanicMoney($laborTotal) ?>
                                    </strong>
                                </div>

                                <div style="display:flex;justify-content:space-between;margin:8px 0;">
                                    <span>Tiền phụ tùng:</span>
                                    <strong class="parts-total">
                                        <?= mechanicMoney($partsTotal) ?>
                                    </strong>
                                </div>

                                <hr>

                                <div style="display:flex;justify-content:space-between;font-size:18px;">
                                    <strong>TỔNG CHI PHÍ:</strong>
                                    <strong class="grand-total" style="color:#dc2626;">
                                        <?= mechanicMoney($laborTotal + $partsTotal) ?>
                                    </strong>
                                </div>

                            </div>

                            <button type="submit"
                                    class="btn-update"
                                    style="margin-top:18px;padding:12px 22px;"
                                    onclick="return confirm('Bạn có chắc muốn lưu dịch vụ và phụ tùng cho phiếu này?');">
                                LƯU CHI TIẾT SỬA CHỮA
                            </button>

                        </form>

                    </div>

                <?php endforeach; ?>

            <?php endif; ?>

        </section>

    </main>

</div>

<script>
document.querySelectorAll('form[action="index.php?url=admin/updateStatus"]').forEach(function(form) {

    function updateTotal() {

        let labor = 0;
        let parts = 0;

        form.querySelectorAll('.service-check:checked').forEach(function(item) {
            labor += Number(item.dataset.price) || 0;
        });

        form.querySelectorAll('.part-quantity').forEach(function(item) {
            let quantity = Number(item.value) || 0;
            let price = Number(item.dataset.price) || 0;

            parts += quantity * price;
        });

        const money = function(value) {
            return new Intl.NumberFormat('vi-VN').format(value) + ' đ';
        };

        form.querySelector('.labor-total').textContent = money(labor);
        form.querySelector('.parts-total').textContent = money(parts);
        form.querySelector('.grand-total').textContent = money(labor + parts);
    }

    form.querySelectorAll('.service-check, .part-quantity').forEach(function(input) {
        input.addEventListener('change', updateTotal);
        input.addEventListener('input', updateTotal);
    });

    updateTotal();
});
</script>
