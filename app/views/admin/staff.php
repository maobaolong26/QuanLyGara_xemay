
<?php
$message = $_SESSION['staff_message'] ?? '';
unset($_SESSION['staff_message']);

$csrf = htmlspecialchars(
    $_SESSION['csrf_token'] ?? '',
    ENT_QUOTES,
    'UTF-8'
);
?>

<div class="staff-page">

    <div class="staff-header">
        <div>
            <h1>QUẢN LÝ NHÂN VIÊN</h1>
            <p>Quản lý tài khoản và phân quyền nhân viên gara</p>
        </div>

        <a href="index.php?url=admin/dashboard" class="back-btn">
            ← Quay lại Dashboard
        </a>
    </div>

    <?php if ($message): ?>
        <div class="staff-message">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <div class="staff-card">

        <h2>THÊM NHÂN VIÊN</h2>

        <form method="POST"
              action="index.php?url=admin/createStaff"
              class="staff-form">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= $csrf ?>">

            <div>
                <label>Họ và tên</label>
                <input type="text" name="name"
                       placeholder="Nhập họ tên" required>
            </div>

            <div>
                <label>Số điện thoại</label>
                <input type="tel" name="phone"
                       placeholder="Nhập số điện thoại">
            </div>

            <div>
                <label>Tên đăng nhập</label>
                <input type="text" name="username"
                       placeholder="Tạo tài khoản" required>
            </div>

            <div>
                <label>Mật khẩu</label>
                <input type="password" name="password"
                       placeholder="Tối thiểu 8 ký tự"
                       minlength="8" required>
            </div>

            <div>
                <label>Chức vụ</label>
                <select name="role" required>
                    <option value="Lễ tân">Lễ tân</option>
                    <option value="Thợ sửa xe">Thợ sửa xe</option>
                    <option value="Quản lý">Quản lý</option>
                </select>
            </div>

            <button type="submit" class="staff-add-btn">
                + Thêm nhân viên
            </button>

        </form>

    </div>

    <div class="staff-card">

        <h2>DANH SÁCH NHÂN VIÊN</h2>

        <div class="table-responsive">
            <table class="staff-table">

                <thead>
                    <tr>
                        <th>MÃ NV</th>
                        <th>HỌ TÊN</th>
                        <th>SỐ ĐIỆN THOẠI</th>
                        <th>TÀI KHOẢN</th>
                        <th>CHỨC VỤ</th>
                        <th>TRẠNG THÁI</th>
                        <th>PHÂN QUYỀN</th>
                    </tr>
                </thead>

                <tbody>

                <?php foreach ($staff as $item): ?>

                    <tr>
                        <td>
                            <?= htmlspecialchars($item['MaNhanVien']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($item['HoTen']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($item['SoDienThoai'] ?? '') ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($item['TenDangNhap']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($item['ChucVu']) ?>
                        </td>

                        <td>
                            <?php if ((int)$item['TrangThai'] === 1): ?>
                                <span class="staff-active">Đang hoạt động</span>
                            <?php else: ?>
                                <span class="staff-locked">Đã khóa</span>
                            <?php endif; ?>
                        </td>

                        <td>
                            <?php if (
                                $item['MaNhanVien'] !== $_SESSION['admin']['id']
                            ): ?>

                                <form method="POST"
                                      action="index.php?url=admin/updateStaffRole">

                                    <input type="hidden" name="csrf_token"
                                           value="<?= $csrf ?>">

                                    <input type="hidden" name="staff_id"
                                           value="<?= htmlspecialchars($item['MaNhanVien']) ?>">

                                    <select name="role" onchange="this.form.submit()">

                                        <option value="Quản lý"
                                            <?= $item['ChucVu'] === 'Quản lý' ? 'selected' : '' ?>>
                                            Quản lý
                                        </option>

                                        <option value="Lễ tân"
                                            <?= $item['ChucVu'] === 'Lễ tân' ? 'selected' : '' ?>>
                                            Lễ tân
                                        </option>

                                        <option value="Thợ sửa xe"
                                            <?= $item['ChucVu'] === 'Thợ sửa xe' ? 'selected' : '' ?>>
                                            Thợ sửa xe
                                        </option>

                                    </select>

                                </form>

                                <form method="POST"
                                      action="index.php?url=admin/toggleStaffStatus"
                                      onsubmit="return confirm('Bạn có chắc muốn thay đổi trạng thái tài khoản này?');">

                                    <input type="hidden" name="csrf_token"
                                           value="<?= $csrf ?>">

                                    <input type="hidden" name="staff_id"
                                           value="<?= htmlspecialchars($item['MaNhanVien']) ?>">

                                    <input type="hidden" name="status"
                                           value="<?= (int)$item['TrangThai'] === 1 ? 0 : 1 ?>">

                                    <button type="submit" class="staff-lock-btn">
                                        <?= (int)$item['TrangThai'] === 1
                                            ? 'Khóa tài khoản'
                                            : 'Mở khóa' ?>
                                    </button>

                                </form>

                            <?php else: ?>

                                <span>Quản lý hiện tại</span>

                            <?php endif; ?>
                        </td>
                    </tr>

                <?php endforeach; ?>

                <?php if (empty($staff)): ?>
                    <tr>
                        <td colspan="7">Chưa có nhân viên.</td>
                    </tr>
                <?php endif; ?>

                </tbody>

            </table>
        </div>

    </div>

</div>
