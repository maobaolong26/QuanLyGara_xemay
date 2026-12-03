<?php

require_once __DIR__ . "/../config/database.php";

class UserModel
{
    private $conn;

    public function __construct()
    {
        $database = new Database();
        $this->conn = $database->connect();
    }

    // Dịch vụ: database mới dùng DANH_MUC_DICH_VU, MaDichVu dạng DV01...
    public function getServices($limit = null)
    {
        $sql = "SELECT MaDichVu, TenDichVu, MoTa,
                       DonGiaCong AS GiaTu, ThoiGian
                FROM danh_muc_dich_vu
                WHERE HienThi = 1
                ORDER BY DonGiaCong ASC";
        if ($limit !== null) {
            $sql .= " LIMIT " . (int)$limit;
        }
        try {
            return $this->conn->query($sql)->fetchAll();
        } catch (PDOException $e) {
            error_log("getServices: " . $e->getMessage());
            return [];
        }
    }

    public function serviceExists($id)
    {
        $stmt = $this->conn->prepare(
            "SELECT 1 FROM danh_muc_dich_vu
             WHERE MaDichVu = :id AND HienThi = 1 LIMIT 1"
        );
        $stmt->execute([':id' => $id]);
        return (bool)$stmt->fetchColumn();
    }

    // Khách hàng
    public function findCustomerByPhone($phone)
    {
        $stmt = $this->conn->prepare(
            "SELECT * FROM khach_hang WHERE SoDienThoai = :phone LIMIT 1"
        );
        $stmt->execute([':phone' => $phone]);
        return $stmt->fetch();
    }

    public function setPassword($customerId, $hash)
    {
        $stmt = $this->conn->prepare(
            "UPDATE khach_hang SET MatKhauHash = :hash WHERE MaKhachHang = :id"
        );
        return $stmt->execute([':hash' => $hash, ':id' => $customerId]);
    }

    // Mã khách hàng là chuỗi KH01/KH002..., tự sinh mã tiếp theo.
    public function createCustomer($name, $phone, $hash)
    {
        $this->conn->beginTransaction();
        try {
            $stmt = $this->conn->query(
                "SELECT MaKhachHang FROM khach_hang FOR UPDATE"
            );
            $ids = $stmt->fetchAll(PDO::FETCH_COLUMN);

            $prefix = 'KH';
            $width = 2;
            $max = 0;
            foreach ($ids as $value) {
                if (preg_match('/^([A-Za-z]*)(\d+)$/', (string)$value, $m)) {
                    $prefix = $m[1] !== '' ? $m[1] : $prefix;
                    $width = max($width, strlen($m[2]));
                    $max = max($max, (int)$m[2]);
                }
            }
            $id = $prefix . str_pad((string)($max + 1), $width, '0', STR_PAD_LEFT);

            $insert = $this->conn->prepare(
                "INSERT INTO khach_hang
                    (MaKhachHang, TenKhachHang, SoDienThoai, MatKhauHash)
                 VALUES (:id, :name, :phone, :hash)"
            );
            $insert->execute([
                ':id' => $id, ':name' => $name,
                ':phone' => $phone, ':hash' => $hash
            ]);
            $this->conn->commit();
            return $id;
        } catch (PDOException $e) {
            if ($this->conn->inTransaction()) $this->conn->rollBack();
            throw $e;
        }
    }

    // Lịch hẹn: MaDichVu là VARCHAR, ví dụ DV01.
    public function countBookingsAtSlot($date, $time)
    {
        $stmt = $this->conn->prepare(
            "SELECT COUNT(*) FROM lich_hen
             WHERE NgayHen = :d AND GioHen = :t
               AND TrangThai NOT IN ('Đã hủy', 'Da huy')"
        );
        $stmt->execute([':d' => $date, ':t' => $time]);
        return (int)$stmt->fetchColumn();
    }

    public function createBooking($customerId, $plate, $bikeType, $serviceId, $date, $time, $note)
    {
        $stmt = $this->conn->prepare(
            "INSERT INTO lich_hen
                (MaKhachHang, BienSoXe, LoaiXe, MaDichVu, NgayHen, GioHen, GhiChu)
             VALUES (:kh, :plate, :bike, :dv, :d, :t, :note)"
        );
        return $stmt->execute([
            ':kh' => $customerId, ':plate' => $plate, ':bike' => $bikeType,
            ':dv' => $serviceId, ':d' => $date, ':t' => $time, ':note' => $note
        ]);
    }

    public function getBookings($customerId)
    {
        $stmt = $this->conn->prepare(
            "SELECT
                l.MaLichHen,
                l.BienSoXe,
                l.LoaiXe,
                l.NgayHen,
                l.GioHen,
                l.TrangThai,
                l.GhiChu,
                d.TenDichVu,
                p.MaPhieuSC,
                p.NgayTiepNhan,
                p.TrangThai AS TrangThaiSuaChua
             FROM lich_hen l
             LEFT JOIN danh_muc_dich_vu d
                ON l.MaDichVu = d.MaDichVu
             LEFT JOIN phieu_sua_chua p
                ON p.MaLichHen = l.MaLichHen
             WHERE l.MaKhachHang = :id
             ORDER BY l.NgayHen DESC, l.GioHen DESC"
        );
        $stmt->execute([':id' => $customerId]);
        return $stmt->fetchAll();
    }

    public function getRepairs($customerId)
    {
        $stmt = $this->conn->prepare(
            "SELECT p.MaPhieuSC, p.BienSoXe, p.NgayTiepNhan,
                    CASE WHEN p.TrangThai = 'Đang sửa' THEN 'Đang sửa chữa'
                         ELSE p.TrangThai END AS TrangThai
             FROM phieu_sua_chua p
             INNER JOIN xe_may x ON p.BienSoXe = x.BienSoXe
             WHERE x.MaKhachHang = :id
             ORDER BY p.NgayTiepNhan DESC"
        );
        $stmt->execute([':id' => $customerId]);
        return $stmt->fetchAll();
    }
}
