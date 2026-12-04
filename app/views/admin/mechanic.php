
<?php
$repairs = $repairs ?? [];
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
                <p>Theo dõi các phiếu sửa chữa được phân công</p>
            </div>

            <div class="admin-profile">
                <div class="avatar">
                    <?= htmlspecialchars(
                        strtoupper(substr($_SESSION['admin']['name'], 0, 1))
                    ) ?>
                </div>

                <div>
                    <strong>
                        <?= htmlspecialchars($_SESSION['admin']['name']) ?>
                    </strong>
                    <small>Thợ sửa xe</small>
                </div>
            </div>
        </header>

        <section class="table-section">

            <div class="section-heading">
                <div>
                    <h2>DANH SÁCH PHIẾU ĐƯỢC GIAO</h2>
                    <p>Cập nhật trạng thái sửa chữa xe</p>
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
                            <th>TRẠNG THÁI</th>
                            <th>CẬP NHẬT</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (empty($repairs)): ?>

                        <tr>
                            <td colspan="7" class="empty-data">
                                Hiện chưa có phiếu sửa chữa được giao.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($repairs as $repair): ?>

                            <tr>

                                <td>
                                    <?= htmlspecialchars($repair['MaPhieuSC']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($repair['TenKhachHang']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($repair['SoDienThoai']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($repair['BienSoXe']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($repair['NgayTiepNhan']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($repair['TrangThai']) ?>
                                </td>

                                <td>

                                    <form method="POST"
                                          action="index.php?url=admin/updateStatus"
                                          class="status-form">

                                        <input type="hidden"
                                               name="csrf_token"
                                               value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                                        <input type="hidden"
                                               name="repair_id"
                                               value="<?= htmlspecialchars($repair['MaPhieuSC']) ?>">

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
                                                <option value="<?= htmlspecialchars($status) ?>"
                                                    <?= $repair['TrangThai'] === $status ? 'selected' : '' ?>>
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

    </main>

</div>
