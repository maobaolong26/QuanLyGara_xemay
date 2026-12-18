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
                p.DuKienHoanThanh,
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

                COALESCE(
                    (
                        SELECT GROUP_CONCAT(
                            d2.TenDichVu
                            ORDER BY d2.TenDichVu
                            SEPARATOR ', '
                        )
                        FROM lich_hen_dich_vu ld
                        INNER JOIN danh_muc_dich_vu d2
                            ON d2.MaDichVu = ld.MaDichVu
                        WHERE ld.MaLichHen = l.MaLichHen
                    ),
                    d.TenDichVu
                ) AS TenDichVu,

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
    string $status,
    ?string $expectedFinish = null
): bool {

    $stmt = $this->conn->prepare(
        "UPDATE phieu_sua_chua
         SET
            TrangThai = :status,
            DuKienHoanThanh = :expected
         WHERE MaPhieuSC = :id"
    );

    $stmt->execute([
        ':status' => $status,
        ':expected' => $expectedFinish,
        ':id' => $repairId
    ]);

    return $stmt->rowCount() > 0;
}


public function updateStatusByMechanic(
    string $repairId,
    string $status,
    string $staffId,
    ?array $services = null,
    ?array $parts = null
): bool {
    try {
        $this->conn->beginTransaction();

        // Kiểm tra phiếu có thuộc thợ này không.
        $stmt = $this->conn->prepare(
            "SELECT TrangThai
             FROM phieu_sua_chua
             WHERE MaPhieuSC = :repair
               AND MaThoPhuTrach = :staff
             FOR UPDATE"
        );

        $stmt->execute([
            ':repair' => $repairId,
            ':staff' => $staffId
        ]);

        $repair = $stmt->fetch();

        if (!$repair) {
            throw new RuntimeException(
                'Phiếu không tồn tại hoặc không thuộc thợ này.'
            );
        }

        // Không cho sửa chi tiết nếu hóa đơn đã được tạo.
        $stmt = $this->conn->prepare(
            "SELECT COUNT(*)
             FROM hoa_don
             WHERE MaPhieuSC = :repair"
        );

        $stmt->execute([':repair' => $repairId]);

        if ((int)$stmt->fetchColumn() > 0) {
            throw new RuntimeException(
                'Phiếu đã có hóa đơn, không thể thay đổi chi tiết.'
            );
        }

        // Chỉ cập nhật trạng thái.
        if ($services === null && $parts === null) {
            $stmt = $this->conn->prepare(
                "UPDATE phieu_sua_chua
                 SET TrangThai = :status
                 WHERE MaPhieuSC = :repair
                   AND MaThoPhuTrach = :staff"
            );

            $stmt->execute([
                ':status' => $status,
                ':repair' => $repairId,
                ':staff' => $staffId
            ]);

            $this->conn->commit();
            return true;
        }

        // Chỉ nhận các trạng thái hợp lệ.
        $allowedStatuses = [
            'Chờ kiểm tra',
            'Đang sửa chữa',
            'Chờ lấy xe',
            'Hoàn thành'
        ];

        if (!in_array($status, $allowedStatuses, true)) {
            throw new RuntimeException(
                'Trạng thái sửa chữa không hợp lệ.'
            );
        }

        if (!is_array($services) || !is_array($parts)) {
            throw new RuntimeException(
                'Dữ liệu dịch vụ hoặc phụ tùng không hợp lệ.'
            );
        }

        // Lọc dịch vụ được chọn.
        $serviceIds = array_values(array_unique(
            array_filter(
                array_map('strval', $services),
                fn($id) => $id !== ''
            )
        ));

        // Kiểm tra dịch vụ.
        if (!empty($serviceIds)) {
            $placeholders = implode(
                ',',
                array_fill(0, count($serviceIds), '?')
            );

            $check = $this->conn->prepare(
                "SELECT MaDichVu
                 FROM danh_muc_dich_vu
                 WHERE HienThi = 1
                   AND MaDichVu IN ($placeholders)"
            );

            $check->execute($serviceIds);

            if (count($check->fetchAll(PDO::FETCH_COLUMN))
                !== count($serviceIds)) {
                throw new RuntimeException(
                    'Có dịch vụ không hợp lệ.'
                );
            }
        }

        // Xử lý số lượng phụ tùng.
        $partQuantities = [];

        foreach ($parts as $partId => $quantity) {
            $partId = trim((string)$partId);

            if (
                $partId === '' ||
                filter_var($quantity, FILTER_VALIDATE_INT) === false
            ) {
                throw new RuntimeException(
                    'Số lượng phụ tùng không hợp lệ.'
                );
            }

            $quantity = (int)$quantity;

            if ($quantity < 0) {
                throw new RuntimeException(
                    'Số lượng phụ tùng không được âm.'
                );
            }

            if ($quantity > 0) {
                $partQuantities[$partId] = $quantity;
            }
        }

        if (empty($serviceIds) && empty($partQuantities)) {
            throw new RuntimeException(
                'Vui lòng chọn ít nhất một dịch vụ hoặc phụ tùng.'
            );
        }

        // Khóa và lấy dữ liệu phụ tùng cũ.
        $oldStmt = $this->conn->prepare(
            "SELECT MaPhuTung, SoLuong
             FROM chi_tiet_phu_tung_xuat
             WHERE MaPhieuSC = :repair
             FOR UPDATE"
        );

        $oldStmt->execute([':repair' => $repairId]);
        $oldParts = $oldStmt->fetchAll();

        // Hoàn lại kho số phụ tùng đã xuất trước đó.
        foreach ($oldParts as $old) {
            $restore = $this->conn->prepare(
                "UPDATE phu_tung
                 SET SoLuongTon = SoLuongTon + :qty
                 WHERE MaPhuTung = :id"
            );

            $restore->execute([
                ':qty' => $old['SoLuong'],
                ':id' => $old['MaPhuTung']
            ]);
        }

        // Xóa chi tiết cũ để thay bằng dữ liệu mới.
        $stmt = $this->conn->prepare(
            "DELETE FROM chi_tiet_sua_chua
             WHERE MaPhieuSC = :repair"
        );
        $stmt->execute([':repair' => $repairId]);

        $stmt = $this->conn->prepare(
            "DELETE FROM chi_tiet_phu_tung_xuat
             WHERE MaPhieuSC = :repair"
        );
        $stmt->execute([':repair' => $repairId]);

        // Lưu dịch vụ và tiền công theo giá trong danh mục.
        $serviceInsert = $this->conn->prepare(
            "INSERT INTO chi_tiet_sua_chua
                (MaPhieuSC, MaDichVu, TienCong)
             SELECT
                :repair,
                MaDichVu,
                DonGiaCong
             FROM danh_muc_dich_vu
             WHERE MaDichVu = :service
               AND HienThi = 1"
        );

        foreach ($serviceIds as $serviceId) {
            $serviceInsert->execute([
                ':repair' => $repairId,
                ':service' => $serviceId
            ]);
        }

        // Xuất phụ tùng và trừ tồn kho.
        foreach ($partQuantities as $partId => $quantity) {
            $partStmt = $this->conn->prepare(
                "SELECT DonGiaBan, SoLuongTon
                 FROM phu_tung
                 WHERE MaPhuTung = :id
                 FOR UPDATE"
            );

            $partStmt->execute([':id' => $partId]);
            $part = $partStmt->fetch();

            if (!$part) {
                throw new RuntimeException(
                    "Không tìm thấy phụ tùng {$partId}."
                );
            }

            if ((int)$part['SoLuongTon'] < $quantity) {
                throw new RuntimeException(
                    "Phụ tùng {$partId} không đủ số lượng tồn kho."
                );
            }

            $price = (float)$part['DonGiaBan'];
            $amount = $price * $quantity;

            $insert = $this->conn->prepare(
                "INSERT INTO chi_tiet_phu_tung_xuat
                    (MaPhieuSC, MaPhuTung, SoLuong, ThanhTien)
                 VALUES
                    (:repair, :part, :qty, :amount)"
            );

            $insert->execute([
                ':repair' => $repairId,
                ':part' => $partId,
                ':qty' => $quantity,
                ':amount' => $amount
            ]);

                    $updateStock = $this->conn->prepare(
                "UPDATE phu_tung
                SET SoLuongTon = SoLuongTon - :qty1
                WHERE MaPhuTung = :id
                AND SoLuongTon >= :qty2"
            );

            $updateStock->execute([
                ':qty1' => $quantity,
                ':qty2' => $quantity,
                ':id' => $partId
            ]);
            if ($updateStock->rowCount() !== 1) {
                throw new RuntimeException(
                    'Không thể cập nhật tồn kho phụ tùng.'
                );
            }
        }

        // Cập nhật trạng thái.
        $stmt = $this->conn->prepare(
            "UPDATE phieu_sua_chua
             SET TrangThai = :status
             WHERE MaPhieuSC = :repair"
        );

        $stmt->execute([
            ':status' => $status,
            ':repair' => $repairId
        ]);

        $this->conn->commit();

        return true;

    } catch (Throwable $e) {
        if ($this->conn->inTransaction()) {
            $this->conn->rollBack();
        }

        throw $e;
    }
}





    /* ========================= HÓA ĐƠN ========================= */

    

public function createRepairInvoice(
    string $repairId,
    string $staffId,
    string $note
): string {
    try {
        $this->conn->beginTransaction();

        // 1. Kiểm tra phiếu sửa chữa.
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

        // 2. Kiểm tra hóa đơn đã tồn tại.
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

        // 3. Lấy dịch vụ sửa chữa.
        $stmt = $this->conn->prepare(
            "SELECT
                dv.TenDichVu,
                ct.TienCong
             FROM chi_tiet_sua_chua ct
             INNER JOIN danh_muc_dich_vu dv
                ON dv.MaDichVu = ct.MaDichVu
             WHERE ct.MaPhieuSC = :repair"
        );

        $stmt->execute([':repair' => $repairId]);
        $laborDetails = $stmt->fetchAll();

        // 4. Lấy phụ tùng xuất.
        $stmt = $this->conn->prepare(
            "SELECT
                pt.TenPhuTung,
                ct.SoLuong,
                ct.ThanhTien
             FROM chi_tiet_phu_tung_xuat ct
             INNER JOIN phu_tung pt
                ON pt.MaPhuTung = ct.MaPhuTung
             WHERE ct.MaPhieuSC = :repair"
        );

        $stmt->execute([':repair' => $repairId]);
        $partsDetails = $stmt->fetchAll();

        if (empty($laborDetails) && empty($partsDetails)) {
            throw new RuntimeException(
                'Phiếu chưa có dịch vụ sửa chữa hoặc phụ tùng xuất.'
            );
        }

        // 5. Tính tiền tự động.
        $labor = 0;
        $parts = 0;

        foreach ($laborDetails as $item) {
            $labor += (float)$item['TienCong'];
        }

        foreach ($partsDetails as $item) {
            $parts += (float)$item['ThanhTien'];
        }

        $total = $labor + $parts;

        // 6. Sinh mã hóa đơn.
        $invoiceId = $this->generateInvoiceId();

        // 7. Lưu hóa đơn.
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

        // 8. Lưu chi tiết hóa đơn.
        $detailStmt = $this->conn->prepare(
            "INSERT INTO chi_tiet_hoa_don
                (
                    MaHoaDon,
                    LoaiChiTiet,
                    TenChiTiet,
                    SoLuong,
                    DonGia,
                    ThanhTien
                )
             VALUES
                (
                    :invoice,
                    :type,
                    :name,
                    :qty,
                    :price,
                    :amount
                )"
        );

        // Dịch vụ sửa chữa.
        foreach ($laborDetails as $item) {
            $price = (float)$item['TienCong'];

            $detailStmt->execute([
                ':invoice' => $invoiceId,
                ':type' => 'Sửa chữa',
                ':name' => $item['TenDichVu'],
                ':qty' => 1,
                ':price' => $price,
                ':amount' => $price
            ]);
        }

        // Phụ tùng.
        foreach ($partsDetails as $item) {
            $qty = (int)$item['SoLuong'];
            $amount = (float)$item['ThanhTien'];

            $detailStmt->execute([
                ':invoice' => $invoiceId,
                ':type' => 'Phụ tùng',
                ':name' => $item['TenPhuTung'],
                ':qty' => $qty,
                ':price' => $qty > 0 ? $amount / $qty : 0,
                ':amount' => $amount
            ]);
        }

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

                p.BienSoXe,

                (
                    SELECT GROUP_CONCAT(
                        CONCAT(
                            ct.LoaiChiTiet,
                            ': ',
                            ct.TenChiTiet,
                            ' | SL: ',
                            ct.SoLuong,
                            ' | Đơn giá: ',
                            FORMAT(ct.DonGia, 0),
                            ' đ',
                            ' | Thành tiền: ',
                            FORMAT(ct.ThanhTien, 0),
                            ' đ'
                        )
                        SEPARATOR '\\n'
                    )
                    FROM chi_tiet_hoa_don ct
                    WHERE ct.MaHoaDon = h.MaHoaDon
                ) AS ChiTietHoaDon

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
                    p.DuKienHoanThanh,
                    p.TrangThai,
                    l.MaLichHen,
                    l.MaDichVu
                FROM phieu_sua_chua p
                LEFT JOIN lich_hen l
                    ON l.MaLichHen = p.MaLichHen
                WHERE p.MaThoPhuTrach = :staff
                ORDER BY p.NgayTiepNhan DESC";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':staff' => $staffId]);

        $repairs = $stmt->fetchAll();

        // Danh sách dịch vụ đang hoạt động.
        $services = $this->conn->query(
            "SELECT MaDichVu, TenDichVu, DonGiaCong
            FROM danh_muc_dich_vu
            WHERE HienThi = 1
            ORDER BY TenDichVu"
        )->fetchAll();

        // Danh sách phụ tùng.
        $parts = $this->conn->query(
            "SELECT MaPhuTung, TenPhuTung, DonGiaBan, SoLuongTon
            FROM phu_tung
            ORDER BY TenPhuTung"
        )->fetchAll();

        foreach ($repairs as &$repair) {
            $repairId = $repair['MaPhieuSC'];

            // Dịch vụ đã ghi nhận.
            $detailStmt = $this->conn->prepare(
                "SELECT MaDichVu
                FROM chi_tiet_sua_chua
                WHERE MaPhieuSC = :repair"
            );

            $detailStmt->execute([':repair' => $repairId]);

            $repair['SelectedServices'] = $detailStmt->fetchAll(
                PDO::FETCH_COLUMN
            );

            // Dịch vụ khách đã đặt.
            $requested = [];

            if (!empty($repair['MaLichHen'])) {
                $requestStmt = $this->conn->prepare(
                    "SELECT MaDichVu
                    FROM lich_hen_dich_vu
                    WHERE MaLichHen = :booking"
                );

                $requestStmt->execute([
                    ':booking' => $repair['MaLichHen']
                ]);

                $requested = $requestStmt->fetchAll(
                    PDO::FETCH_COLUMN
                );
            }

            // Tương thích lịch hẹn cũ chỉ có một dịch vụ.
            if (empty($requested) && !empty($repair['MaDichVu'])) {
                $requested[] = $repair['MaDichVu'];
            }

            $repair['RequestedServices'] = $requested;

            // Phụ tùng đã xuất.
            $partStmt = $this->conn->prepare(
                "SELECT MaPhuTung, SoLuong
                FROM chi_tiet_phu_tung_xuat
                WHERE MaPhieuSC = :repair"
            );

            $partStmt->execute([':repair' => $repairId]);

            $selectedParts = [];

            foreach ($partStmt->fetchAll() as $item) {
                $selectedParts[$item['MaPhuTung']] =
                    (int)$item['SoLuong'];
            }

            $repair['SelectedParts'] = $selectedParts;

            $repair['ServiceCatalog'] = $services;
            $repair['PartCatalog'] = $parts;
        }

        unset($repair);

        return $repairs;
    }


}