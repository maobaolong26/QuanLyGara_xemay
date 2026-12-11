<?php

require_once __DIR__ . '/../config/database.php';

class AdminModel
{
    private PDO $conn;

    public function __construct()
    {
        $database = new Database();
        $this->conn = $database->connect();
    }

    /* ========================= ĐĂNG NHẬP ========================= */

    public function login(string $username): array|false
    {
        $sql = "SELECT MaNhanVien, HoTen, ChucVu, SoDienThoai,
                       TenDangNhap, MatKhauHash, TrangThai
                FROM nhan_vien
                WHERE TenDangNhap = :username
                LIMIT 1";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':username' => $username]);

        return $stmt->fetch();
    }

    /* ========================= THỐNG KÊ ========================= */

    public function countAllRepairs(): int
    {
        return (int)$this->conn->query(
            "SELECT COUNT(*) FROM phieu_sua_chua"
        )->fetchColumn();
    }

    public function countWaiting(): int
    {
        $stmt = $this->conn->prepare(
            "SELECT COUNT(*) FROM phieu_sua_chua
             WHERE TrangThai = 'Chờ kiểm tra'"
        );

        $stmt->execute();

        return (int)$stmt->fetchColumn();
    }

    public function countInProgress(): int
    {
        return (int)$this->conn->query(
            "SELECT COUNT(*) FROM phieu_sua_chua
             WHERE TrangThai IN ('Đang sửa chữa', 'Đang sửa')"
        )->fetchColumn();
    }

    public function countCompleted(): int
    {
        return (int)$this->conn->query(
            "SELECT COUNT(*) FROM phieu_sua_chua
             WHERE TrangThai = 'Hoàn thành'"
        )->fetchColumn();
    }

    /* ========================= PHIẾU SỬA CHỮA ========================= */

    public function getAllRepairs(): array
    {
        $sql = "SELECT
                    p.MaPhieuSC,
                    p.MaLichHen,
                    p.BienSoXe,
                    p.NgayTiepNhan,
                    p.TrangThai,
                    p.MaNhanVienTiepNhan,
                    p.MaThoPhuTrach,
                    kh.TenKhachHang,
                    kh.SoDienThoai,
                    nvNhan.HoTen AS TenNhanVienTiepNhan,
                    nvTho.HoTen AS TenThoPhuTrach
                FROM phieu_sua_chua p
                INNER JOIN xe_may x
                    ON x.BienSoXe = p.BienSoXe
                INNER JOIN khach_hang kh
                    ON kh.MaKhachHang = x.MaKhachHang
                LEFT JOIN nhan_vien nvNhan
                    ON nvNhan.MaNhanVien = p.MaNhanVienTiepNhan
                LEFT JOIN nhan_vien nvTho
                    ON nvTho.MaNhanVien = p.MaThoPhuTrach
                ORDER BY p.NgayTiepNhan DESC, p.MaPhieuSC DESC";

        return $this->conn->query($sql)->fetchAll();
    }

    /* ========================= PHÂN CÔNG THỢ ========================= */

    // Chỉ lấy nhân viên có chức vụ Thợ sửa xe và tài khoản đang hoạt động.
    public function getMechanics(): array
    {
        $sql = "SELECT
                    MaNhanVien,
                    HoTen,
                    SoDienThoai
                FROM nhan_vien
                WHERE ChucVu = 'Thợ sửa xe'
                  AND TrangThai = 1
                ORDER BY HoTen ASC";

        return $this->conn->query($sql)->fetchAll();
    }

    // Gán hoặc thay đổi thợ phụ trách cho một phiếu sửa chữa.
    public function assignMechanic(
        string $repairId,
        string $mechanicId
    ): bool {
        // Kiểm tra thợ có tồn tại, đúng chức vụ và đang hoạt động.
        $stmt = $this->conn->prepare(
            "SELECT COUNT(*)
             FROM nhan_vien
             WHERE MaNhanVien = :mechanic
               AND ChucVu = 'Thợ sửa xe'
               AND TrangThai = 1"
        );

        $stmt->execute([':mechanic' => $mechanicId]);

        if ((int)$stmt->fetchColumn() !== 1) {
            throw new RuntimeException(
                'Nhân viên được chọn không phải thợ đang hoạt động.'
            );
        }

        // Kiểm tra phiếu sửa chữa.
        $stmt = $this->conn->prepare(
            "SELECT COUNT(*)
             FROM phieu_sua_chua
             WHERE MaPhieuSC = :repair"
        );

        $stmt->execute([':repair' => $repairId]);

        if ((int)$stmt->fetchColumn() !== 1) {
            throw new RuntimeException(
                'Không tìm thấy phiếu sửa chữa.'
            );
        }

        // Cập nhật mã thợ phụ trách.
        $stmt = $this->conn->prepare(
            "UPDATE phieu_sua_chua
             SET MaThoPhuTrach = :mechanic
             WHERE MaPhieuSC = :repair"
        );

        $stmt->execute([
            ':mechanic' => $mechanicId,
            ':repair' => $repairId
        ]);

        // Kiểm tra lại vì rowCount có thể bằng 0 nếu chọn đúng thợ cũ.
        $stmt = $this->conn->prepare(
            "SELECT COUNT(*)
             FROM phieu_sua_chua
             WHERE MaPhieuSC = :repair
               AND MaThoPhuTrach = :mechanic"
        );

        $stmt->execute([
            ':repair' => $repairId,
            ':mechanic' => $mechanicId
        ]);

        return (int)$stmt->fetchColumn() === 1;
    }

    /* ========================= LỊCH HẸN ========================= */

    public function getAllBookings(): array
    {
        $sql = "SELECT
                    l.MaLichHen,
                    l.MaKhachHang,
                    l.BienSoXe,
                    l.LoaiXe,
                    l.MaDichVu,
                    l.NgayHen,
                    l.GioHen,
                    l.GhiChu,
                    l.TrangThai,
                    kh.TenKhachHang,
                    kh.SoDienThoai,
                    d.TenDichVu,
                    p.MaPhieuSC
                FROM lich_hen l
                INNER JOIN khach_hang kh
                    ON kh.MaKhachHang = l.MaKhachHang
                LEFT JOIN danh_muc_dich_vu d
                    ON d.MaDichVu = l.MaDichVu
                LEFT JOIN phieu_sua_chua p
                    ON p.MaLichHen = l.MaLichHen
                ORDER BY l.NgayHen DESC, l.GioHen DESC";

        return $this->conn->query($sql)->fetchAll();
    }

    public function confirmBooking(int $bookingId): bool
    {
        $stmt = $this->conn->prepare(
            "UPDATE lich_hen
             SET TrangThai = 'Đã xác nhận'
             WHERE MaLichHen = :id
               AND TrangThai IN ('Cho xac nhan', 'Chờ xác nhận')"
        );

        $stmt->execute([':id' => $bookingId]);

        return $stmt->rowCount() === 1;
    }

    public function receiveBooking(
        int $bookingId,
        string $staffId
    ): string {
        try {
            $this->conn->beginTransaction();

            $stmt = $this->conn->prepare(
                "SELECT *
                 FROM lich_hen
                 WHERE MaLichHen = :id
                 FOR UPDATE"
            );

            $stmt->execute([':id' => $bookingId]);
            $booking = $stmt->fetch();

            if (!$booking) {
                throw new RuntimeException('Không tìm thấy lịch hẹn.');
            }

            if (!in_array(
                $booking['TrangThai'],
                ['Đã xác nhận', 'Da xac nhan'],
                true
            )) {
                throw new RuntimeException(
                    'Lịch hẹn phải được xác nhận trước khi tiếp nhận.'
                );
            }

            $stmt = $this->conn->prepare(
                "SELECT MaPhieuSC
                 FROM phieu_sua_chua
                 WHERE MaLichHen = :id
                 LIMIT 1"
            );

            $stmt->execute([':id' => $bookingId]);

            if ($stmt->fetchColumn()) {
                throw new RuntimeException(
                    'Lịch hẹn này đã có phiếu sửa chữa.'
                );
            }

            $stmt = $this->conn->prepare(
                "SELECT MaKhachHang
                 FROM xe_may
                 WHERE BienSoXe = :plate
                 FOR UPDATE"
            );

            $stmt->execute([':plate' => $booking['BienSoXe']]);
            $bike = $stmt->fetch();

            if (
                $bike &&
                $bike['MaKhachHang'] !== $booking['MaKhachHang']
            ) {
                throw new RuntimeException(
                    'Biển số xe thuộc hồ sơ khách hàng khác.'
                );
            }

            if (!$bike) {
                $stmt = $this->conn->prepare(
                    "INSERT INTO xe_may
                        (BienSoXe, MaKhachHang, DongXe)
                     VALUES
                        (:plate, :customer, :model)"
                );

                $stmt->execute([
                    ':plate' => $booking['BienSoXe'],
                    ':customer' => $booking['MaKhachHang'],
                    ':model' => $booking['LoaiXe']
                ]);
            }

            $repairId = $this->generateRepairId();

            $stmt = $this->conn->prepare(
                "INSERT INTO phieu_sua_chua
                    (
                        MaPhieuSC,
                        MaLichHen,
                        BienSoXe,
                        MaNhanVienTiepNhan,
                        NgayTiepNhan,
                        TrangThai
                    )
                 VALUES
                    (
                        :repair,
                        :booking,
                        :plate,
                        :staff,
                        NOW(),
                        'Chờ kiểm tra'
                    )"
            );

            $stmt->execute([
                ':repair' => $repairId,
                ':booking' => $bookingId,
                ':plate' => $booking['BienSoXe'],
                ':staff' => $staffId
            ]);

            $stmt = $this->conn->prepare(
                "UPDATE lich_hen
                 SET TrangThai = 'Đã tiếp nhận'
                 WHERE MaLichHen = :id"
            );

            $stmt->execute([':id' => $bookingId]);

            $this->conn->commit();

            return $repairId;
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }

            throw $e;
        }
    }

    private function generateRepairId(): string
    {
        $stmt = $this->conn->query(
            "SELECT MaPhieuSC
             FROM phieu_sua_chua
             WHERE MaPhieuSC REGEXP '^PSC[0-9]+$'
             ORDER BY CAST(SUBSTRING(MaPhieuSC, 4) AS UNSIGNED) DESC
             LIMIT 1
             FOR UPDATE"
        );

        $lastId = $stmt->fetchColumn();
        $next = $lastId
            ? ((int)substr((string)$lastId, 3) + 1)
            : 1;

        return 'PSC' . str_pad(
            (string)$next,
            2,
            '0',
            STR_PAD_LEFT
        );
    }

    public function updateStatus(
        string $repairId,
        string $status
    ): bool {
        $stmt = $this->conn->prepare(
            "UPDATE phieu_sua_chua
             SET TrangThai = :status
             WHERE MaPhieuSC = :id"
        );

        $stmt->execute([
            ':status' => $status,
            ':id' => $repairId
        ]);

        return $stmt->rowCount() > 0;
    }

    /* ========================= HÓA ĐƠN ========================= */

    public function createRepairInvoice(
        string $repairId,
        string $staffId,
        float $labor,
        float $parts,
        string $note
    ): string {
        try {
            $this->conn->beginTransaction();

            $stmt = $this->conn->prepare(
                "SELECT MaPhieuSC, TrangThai
                 FROM phieu_sua_chua
                 WHERE MaPhieuSC = :id
                 FOR UPDATE"
            );

            $stmt->execute([':id' => $repairId]);
            $repair = $stmt->fetch();

            if (!$repair) {
                throw new RuntimeException(
                    'Không tìm thấy phiếu sửa chữa.'
                );
            }

            if (!in_array(
                $repair['TrangThai'],
                ['Chờ lấy xe', 'Hoàn thành'],
                true
            )) {
                throw new RuntimeException(
                    'Phiếu chưa đủ điều kiện tạo hóa đơn.'
                );
            }

            $stmt = $this->conn->prepare(
                "SELECT MaHoaDon
                 FROM hoa_don
                 WHERE MaPhieuSC = :repair
                 LIMIT 1"
            );

            $stmt->execute([':repair' => $repairId]);

            if ($stmt->fetchColumn()) {
                throw new RuntimeException(
                    'Phiếu sửa chữa này đã có hóa đơn.'
                );
            }

            $invoiceId = $this->generateInvoiceId();
            $total = round($labor + $parts, 2);

            $stmt = $this->conn->prepare(
                "INSERT INTO hoa_don
                    (
                        MaHoaDon,
                        MaPhieuSC,
                        NgayLap,
                        TienCong,
                        TienPhuTung,
                        TongThanhToan,
                        GhiChu,
                        TrangThaiThanhToan
                    )
                 VALUES
                    (
                        :invoice,
                        :repair,
                        NOW(),
                        :labor,
                        :parts,
                        :total,
                        :note,
                        'Chưa thanh toán'
                    )"
            );

            $stmt->execute([
                ':invoice' => $invoiceId,
                ':repair' => $repairId,
                ':labor' => $labor,
                ':parts' => $parts,
                ':total' => $total,
                ':note' => $note !== '' ? $note : null
            ]);

            $this->conn->commit();

            return $invoiceId;
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }

            throw $e;
        }
    }

    private function generateInvoiceId(): string
    {
        $stmt = $this->conn->query(
            "SELECT MaHoaDon
             FROM hoa_don
             WHERE MaHoaDon REGEXP '^HD[0-9]+$'
             ORDER BY CAST(SUBSTRING(MaHoaDon, 3) AS UNSIGNED) DESC
             LIMIT 1
             FOR UPDATE"
        );

        $lastId = $stmt->fetchColumn();
        $next = $lastId
            ? ((int)substr((string)$lastId, 2) + 1)
            : 1;

        return 'HD' . str_pad(
            (string)$next,
            3,
            '0',
            STR_PAD_LEFT
        );
    }

    public function getAllInvoices(): array
    {
        $sql = "SELECT
                    h.MaHoaDon,
                    h.MaPhieuSC,
                    h.NgayLap,
                    h.TienCong,
                    h.TienPhuTung,
                    h.TongThanhToan AS TongTien,
                    h.GhiChu,
                    h.TrangThaiThanhToan,
                    h.HinhThucThanhToan AS PhuongThucThanhToan,
                    h.NgayYeuCauThanhToan,
                    h.NgayThanhToan,
                    kh.MaKhachHang,
                    kh.TenKhachHang,
                    kh.SoDienThoai,
                    p.BienSoXe
                FROM hoa_don h
                INNER JOIN phieu_sua_chua p
                    ON p.MaPhieuSC = h.MaPhieuSC
                INNER JOIN xe_may x
                    ON x.BienSoXe = p.BienSoXe
                INNER JOIN khach_hang kh
                    ON kh.MaKhachHang = x.MaKhachHang
                ORDER BY h.NgayLap DESC";

        return $this->conn->query($sql)->fetchAll();
    }

    public function confirmInvoicePayment(string $invoiceId): bool
    {
        $stmt = $this->conn->prepare(
            "UPDATE hoa_don
             SET TrangThaiThanhToan = 'Đã thanh toán',
                 NgayThanhToan = NOW()
             WHERE MaHoaDon = :id
               AND TrangThaiThanhToan = 'Chờ xác nhận'"
        );

        $stmt->execute([':id' => $invoiceId]);

        return $stmt->rowCount() === 1;
    }

    /* ========================= QUẢN LÝ NHÂN VIÊN ========================= */

    public function getAllStaff(): array
    {
        $sql = "SELECT
                    MaNhanVien,
                    HoTen,
                    ChucVu,
                    SoDienThoai,
                    TenDangNhap,
                    TrangThai
                FROM nhan_vien
                ORDER BY MaNhanVien ASC";

        return $this->conn->query($sql)->fetchAll();
    }

    private function generateStaffId(): string
    {
        $stmt = $this->conn->query(
            "SELECT MaNhanVien
             FROM nhan_vien
             WHERE MaNhanVien REGEXP '^NV[0-9]+$'
             ORDER BY CAST(SUBSTRING(MaNhanVien, 3) AS UNSIGNED) DESC
             LIMIT 1
             FOR UPDATE"
        );

        $lastId = $stmt->fetchColumn();
        $next = $lastId
            ? ((int)substr((string)$lastId, 2) + 1)
            : 1;

        return 'NV' . str_pad(
            (string)$next,
            2,
            '0',
            STR_PAD_LEFT
        );
    }

    public function usernameExists(string $username): bool
    {
        $stmt = $this->conn->prepare(
            "SELECT COUNT(*)
             FROM nhan_vien
             WHERE TenDangNhap = :username"
        );

        $stmt->execute([':username' => $username]);

        return (int)$stmt->fetchColumn() > 0;
    }

    public function createStaff(
        string $name,
        string $phone,
        string $username,
        string $password,
        string $role
    ): string {
        try {
            $this->conn->beginTransaction();

            $id = $this->generateStaffId();

            $stmt = $this->conn->prepare(
                "INSERT INTO nhan_vien
                    (
                        MaNhanVien,
                        HoTen,
                        ChucVu,
                        SoDienThoai,
                        TenDangNhap,
                        MatKhauHash,
                        TrangThai
                    )
                 VALUES
                    (:id, :name, :role, :phone, :username, :hash, 1)"
            );

            $stmt->execute([
                ':id' => $id,
                ':name' => $name,
                ':role' => $role,
                ':phone' => $phone !== '' ? $phone : null,
                ':username' => $username,
                ':hash' => password_hash($password, PASSWORD_DEFAULT)
            ]);

            $this->conn->commit();

            return $id;
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }

            throw $e;
        }
    }

    public function updateStaffRole(string $id, string $role): bool
    {
        $stmt = $this->conn->prepare(
            "UPDATE nhan_vien
             SET ChucVu = :role
             WHERE MaNhanVien = :id"
        );

        $stmt->execute([
            ':role' => $role,
            ':id' => $id
        ]);

        return $stmt->rowCount() > 0;
    }

    public function updateStaffStatus(string $id, int $status): bool
    {
        $stmt = $this->conn->prepare(
            "UPDATE nhan_vien
             SET TrangThai = :status
             WHERE MaNhanVien = :id"
        );

        $stmt->execute([
            ':status' => $status,
            ':id' => $id
        ]);

        return $stmt->rowCount() > 0;
    }

    /* ========================= KHU VỰC THỢ ========================= */

    public function getRepairsByMechanic(string $staffId): array
    {
        $sql = "SELECT
                    p.MaPhieuSC,
                    p.BienSoXe,
                    p.NgayTiepNhan,
                    p.TrangThai,
                    kh.TenKhachHang,
                    kh.SoDienThoai
                FROM phieu_sua_chua p
                INNER JOIN xe_may x
                    ON x.BienSoXe = p.BienSoXe
                INNER JOIN khach_hang kh
                    ON kh.MaKhachHang = x.MaKhachHang
                WHERE p.MaThoPhuTrach = :staff
                ORDER BY p.NgayTiepNhan DESC";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':staff' => $staffId]);

        return $stmt->fetchAll();
    }

    public function updateStatusByMechanic(
        string $repairId,
        string $status,
        string $staffId
    ): bool {
        $stmt = $this->conn->prepare(
            "UPDATE phieu_sua_chua
             SET TrangThai = :status
             WHERE MaPhieuSC = :id
               AND MaThoPhuTrach = :staff"
        );  

        $stmt->execute([
            ':status' => $status,
            ':id' => $repairId,
            ':staff' => $staffId
        ]);

        return $stmt->rowCount() > 0;
    }
}