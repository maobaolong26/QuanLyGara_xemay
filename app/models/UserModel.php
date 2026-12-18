<?php

require_once __DIR__ . '/../config/database.php';

class UserModel
{
    private PDO $conn;

    public function __construct()
    {
        $database = new Database();
        $this->conn = $database->connect();
    }

    /* ========================= DỊCH VỤ ========================= */

    public function getServices(?int $limit = null): array
    {
        $sql = "SELECT
                    MaDichVu,
                    TenDichVu,
                    MoTa,
                    DonGiaCong AS GiaTu,
                    ThoiGian
                FROM danh_muc_dich_vu
                WHERE HienThi = 1
                ORDER BY DonGiaCong ASC";

        if ($limit !== null && $limit > 0) {
            $sql .= ' LIMIT ' . (int)$limit;
        }

        return $this->conn->query($sql)->fetchAll();
    }

    public function serviceExists(string $id): bool
    {
        $stmt = $this->conn->prepare(
            "SELECT 1
             FROM danh_muc_dich_vu
             WHERE MaDichVu = :id
               AND HienThi = 1
             LIMIT 1"
        );

        $stmt->execute([':id' => $id]);

        return (bool)$stmt->fetchColumn();
    }

public function servicesExist(array $ids): bool
{
    if (empty($ids)) {
        return false;
    }

    $placeholders = implode(
        ',',
        array_fill(0, count($ids), '?')
    );

    $stmt = $this->conn->prepare(
        "SELECT COUNT(DISTINCT MaDichVu)
         FROM danh_muc_dich_vu
         WHERE HienThi = 1
           AND MaDichVu IN ($placeholders)"
    );

    $stmt->execute($ids);

    return (int)$stmt->fetchColumn() === count($ids);
}


    /* ========================= KHÁCH HÀNG ========================= */

    public function findCustomerByPhone(string $phone): array|false
    {
        $stmt = $this->conn->prepare(
            "SELECT
                MaKhachHang,
                TenKhachHang,
                SoDienThoai,
                DiaChi,
                MatKhauHash
             FROM khach_hang
             WHERE SoDienThoai = :phone
             LIMIT 1"
        );

        $stmt->execute([':phone' => $phone]);

        return $stmt->fetch();
    }

    public function setPassword(string $customerId, string $hash): bool
    {
        $stmt = $this->conn->prepare(
            "UPDATE khach_hang
             SET MatKhauHash = :hash
             WHERE MaKhachHang = :id"
        );

        return $stmt->execute([
            ':hash' => $hash,
            ':id' => $customerId
        ]);
    }

    public function createCustomer(
        string $name,
        string $phone,
        string $hash
    ): string {
        try {
            $this->conn->beginTransaction();

            $ids = $this->conn->query(
                "SELECT MaKhachHang
                 FROM khach_hang
                 FOR UPDATE"
            )->fetchAll(PDO::FETCH_COLUMN);

            $max = 0;
            $width = 2;

            foreach ($ids as $existingId) {
                if (preg_match('/^KH(\d+)$/i', (string)$existingId, $match)) {
                    $max = max($max, (int)$match[1]);
                    $width = max($width, strlen($match[1]));
                }
            }

            $id = 'KH' . str_pad(
                (string)($max + 1),
                $width,
                '0',
                STR_PAD_LEFT
            );

            $stmt = $this->conn->prepare(
                "INSERT INTO khach_hang
                    (
                        MaKhachHang,
                        TenKhachHang,
                        SoDienThoai,
                        MatKhauHash
                    )
                 VALUES
                    (:id, :name, :phone, :hash)"
            );

            $stmt->execute([
                ':id' => $id,
                ':name' => $name,
                ':phone' => $phone,
                ':hash' => $hash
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

    /* ========================= LỊCH HẸN ========================= */

    public function countBookingsAtSlot(string $date, string $time): int
    {
        $stmt = $this->conn->prepare(
            "SELECT COUNT(*)
             FROM lich_hen
             WHERE NgayHen = :date
               AND GioHen = :time
               AND TrangThai NOT IN ('Đã hủy', 'Da huy')"
        );

        $stmt->execute([
            ':date' => $date,
            ':time' => $time
        ]);

        return (int)$stmt->fetchColumn();
    }

    
public function createBooking(
    string $customerId,
    string $plate,
    string $bikeType,
    array $serviceIds,
    string $date,
    string $time,
    string $note
): bool {

    if (empty($serviceIds)) {
        throw new RuntimeException('Chưa chọn dịch vụ.');
    }

    try {

        $this->conn->beginTransaction();

        // Kiểm tra lại dịch vụ trong transaction.
        if (!$this->servicesExist($serviceIds)) {
            throw new RuntimeException('Dịch vụ không hợp lệ.');
        }

        // Lấy dịch vụ đầu tiên lưu vào cột cũ
        // để tương thích với dữ liệu cũ.
        $firstService = $serviceIds[0];

        $stmt = $this->conn->prepare(
            "INSERT INTO lich_hen
                (
                    MaKhachHang,
                    BienSoXe,
                    LoaiXe,
                    MaDichVu,
                    NgayHen,
                    GioHen,
                    GhiChu
                )
             VALUES
                (
                    :customer,
                    :plate,
                    :bike,
                    :service,
                    :date,
                    :time,
                    :note
                )"
        );

        $stmt->execute([
            ':customer' => $customerId,
            ':plate' => $plate,
            ':bike' => $bikeType,
            ':service' => $firstService,
            ':date' => $date,
            ':time' => $time,
            ':note' => $note !== '' ? $note : null
        ]);

        $bookingId = (int)$this->conn->lastInsertId();

        // Lưu toàn bộ dịch vụ đã chọn.
        $detail = $this->conn->prepare(
            "INSERT INTO lich_hen_dich_vu
                (MaLichHen, MaDichVu)
             VALUES
                (:booking, :service)"
        );

        foreach ($serviceIds as $serviceId) {

            $detail->execute([
                ':booking' => $bookingId,
                ':service' => $serviceId
            ]);
        }

        $this->conn->commit();

        return true;

    } catch (Throwable $e) {

        if ($this->conn->inTransaction()) {
            $this->conn->rollBack();
        }

        throw $e;
    }
}


   

public function getBookings(string $customerId): array
{
    $sql = "SELECT
                l.MaLichHen,
                l.BienSoXe,
                l.LoaiXe,
                l.NgayHen,
                l.GioHen,
                l.TrangThai,
                l.GhiChu,

                COALESCE(
                    (
                        SELECT GROUP_CONCAT(
                            dv2.TenDichVu
                            ORDER BY dv2.TenDichVu
                            SEPARATOR ', '
                        )
                        FROM lich_hen_dich_vu ld
                        INNER JOIN danh_muc_dich_vu dv2
                            ON dv2.MaDichVu = ld.MaDichVu
                        WHERE ld.MaLichHen = l.MaLichHen
                    ),
                    d.TenDichVu
                ) AS TenDichVu,

                p.MaPhieuSC,
                p.NgayTiepNhan,
                p.TrangThai AS TrangThaiSuaChua,
                p.DuKienHoanThanh

            FROM lich_hen l

            LEFT JOIN danh_muc_dich_vu d
                ON d.MaDichVu = l.MaDichVu

            LEFT JOIN phieu_sua_chua p
                ON p.MaLichHen = l.MaLichHen

            WHERE l.MaKhachHang = :customer

            ORDER BY
                l.NgayHen DESC,
                l.GioHen DESC,
                l.MaLichHen DESC";

    $stmt = $this->conn->prepare($sql);

    $stmt->execute([
        ':customer' => $customerId
    ]);

    return $stmt->fetchAll();
}



    /* ========================= PHIẾU SỬA CHỮA ========================= */

    
public function getRepairs(string $customerId): array
{
    $sql = "SELECT
                p.MaPhieuSC,
                p.BienSoXe,
                p.NgayTiepNhan,
                p.DuKienHoanThanh,

                CASE
                    WHEN p.TrangThai = 'Đang sửa'
                    THEN 'Đang sửa chữa'
                    ELSE p.TrangThai
                END AS TrangThai

            FROM phieu_sua_chua p

            INNER JOIN xe_may x
                ON x.BienSoXe = p.BienSoXe

            WHERE x.MaKhachHang = :customer

            ORDER BY p.NgayTiepNhan DESC";

    $stmt = $this->conn->prepare($sql);

    $stmt->execute([
        ':customer' => $customerId
    ]);

    return $stmt->fetchAll();
}


    /* ========================= HÓA ĐƠN / THANH TOÁN =========================
       Hóa đơn nằm trong bảng hoa_don.
       Không có MaKhachHang trực tiếp trong hoa_don.
       Khách hàng được xác định qua:
       hoa_don -> phieu_sua_chua -> xe_may.
    */

   
public function getInvoices(string $customerId): array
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

            WHERE x.MaKhachHang = :customer

            ORDER BY h.NgayLap DESC, h.MaHoaDon DESC";

    $stmt = $this->conn->prepare($sql);

    $stmt->execute([
        ':customer' => $customerId
    ]);

    return $stmt->fetchAll();
}


    public function requestInvoicePayment(
        string $invoiceId,
        string $customerId,
        string $method
    ): bool {
        $stmt = $this->conn->prepare(
            "UPDATE hoa_don h
             INNER JOIN phieu_sua_chua p
                ON p.MaPhieuSC = h.MaPhieuSC
             INNER JOIN xe_may x
                ON x.BienSoXe = p.BienSoXe
             SET
                h.TrangThaiThanhToan = 'Chờ xác nhận',
                h.HinhThucThanhToan = :method,
                h.NgayYeuCauThanhToan = NOW()
             WHERE h.MaHoaDon = :invoice
               AND x.MaKhachHang = :customer
               AND h.TrangThaiThanhToan = 'Chưa thanh toán'"
        );

        $stmt->execute([
            ':method' => $method,
            ':invoice' => $invoiceId,
            ':customer' => $customerId
        ]);

        return $stmt->rowCount() === 1;
    }
}