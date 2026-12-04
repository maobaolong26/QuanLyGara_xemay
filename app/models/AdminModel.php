
<?php

require_once __DIR__ . "/../config/database.php";

class AdminModel
{
    private $conn;

    public function __construct()
    {
        $database = new Database();
        $this->conn = $database->connect();
    }

    // Tìm tài khoản nhân viên theo tên đăng nhập
    
   
    public function login($username)
    {
        $sql = "SELECT * FROM nhan_vien
                WHERE TenDangNhap = :username
                
                LIMIT 1";

        $stmt = $this->conn->prepare($sql);

        $stmt->execute([
            ':username' => $username
        ]);

        return $stmt->fetch();
    }


    // Đếm tổng số phiếu sửa chữa
    public function countAllRepairs()
    {
        return (int)$this->conn->query(
            "SELECT COUNT(*) FROM phieu_sua_chua"
        )->fetchColumn();
    }

    // Đếm phiếu chờ kiểm tra
    public function countWaiting()
    {
        return (int)$this->conn->query(
            "SELECT COUNT(*) FROM phieu_sua_chua
             WHERE TrangThai = 'Chờ kiểm tra'"
        )->fetchColumn();
    }

    // Đếm phiếu đang sửa chữa
    public function countInProgress()
    {
        return (int)$this->conn->query(
            "SELECT COUNT(*) FROM phieu_sua_chua
             WHERE TrangThai IN ('Đang sửa chữa', 'Đang sửa')"
        )->fetchColumn();
    }

    // Đếm phiếu hoàn thành
    public function countCompleted()
    {
        return (int)$this->conn->query(
            "SELECT COUNT(*) FROM phieu_sua_chua
             WHERE TrangThai = 'Hoàn thành'"
        )->fetchColumn();
    }

    // Lấy danh sách phiếu sửa chữa
    public function getAllRepairs()
    {
        $sql = "SELECT
                    p.MaPhieuSC,
                    p.BienSoXe,
                    p.NgayTiepNhan,
                    p.TrangThai,
                    kh.TenKhachHang,
                    kh.SoDienThoai,
                    nv.HoTen AS TenNhanVien
                FROM phieu_sua_chua p
                INNER JOIN xe_may x
                    ON p.BienSoXe = x.BienSoXe
                INNER JOIN khach_hang kh
                    ON x.MaKhachHang = kh.MaKhachHang
                LEFT JOIN nhan_vien nv
                    ON p.MaNhanVienTiepNhan = nv.MaNhanVien
                ORDER BY p.NgayTiepNhan DESC";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    // Lấy danh sách lịch hẹn và mã phiếu
    public function getAllBookings()
    {
        $sql = "SELECT
                    l.MaLichHen,
                    l.MaKhachHang,
                    l.BienSoXe,
                    l.LoaiXe,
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

        $stmt = $this->conn->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    // Admin xác nhận lịch hẹn
    public function confirmBooking($bookingId)
    {
        $sql = "UPDATE lich_hen
                SET TrangThai = 'Đã xác nhận'
                WHERE MaLichHen = :id
                  AND TrangThai IN ('Cho xac nhan', 'Chờ xác nhận')";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':id' => $bookingId]);

        return $stmt->rowCount() === 1;
    }

    // Tiếp nhận xe: tạo phiếu sửa chữa và liên kết với lịch hẹn
    public function receiveBooking($bookingId, $staffId)
    {
        try {
            $this->conn->beginTransaction();

            // Khóa lịch hẹn
            $stmt = $this->conn->prepare(
                "SELECT *
                 FROM lich_hen
                 WHERE MaLichHen = :id
                 FOR UPDATE"
            );

            $stmt->execute([':id' => $bookingId]);
            $booking = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$booking) {
                throw new RuntimeException("Không tìm thấy lịch hẹn.");
            }

            if (!in_array(
                $booking['TrangThai'],
                ['Đã xác nhận', 'Da xac nhan'],
                true
            )) {
                throw new RuntimeException(
                    "Lịch hẹn phải được xác nhận trước khi tiếp nhận xe."
                );
            }

            // Kiểm tra lịch đã có phiếu sửa chữa chưa
            $stmt = $this->conn->prepare(
                "SELECT MaPhieuSC
                 FROM phieu_sua_chua
                 WHERE MaLichHen = :id
                 LIMIT 1"
            );

            $stmt->execute([':id' => $bookingId]);

            if ($stmt->fetchColumn()) {
                throw new RuntimeException(
                    "Lịch hẹn này đã có phiếu sửa chữa."
                );
            }

            // Kiểm tra xe đã tồn tại
            $stmt = $this->conn->prepare(
                "SELECT MaKhachHang
                 FROM xe_may
                 WHERE BienSoXe = :plate
                 FOR UPDATE"
            );

            $stmt->execute([':plate' => $booking['BienSoXe']]);
            $bike = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($bike && $bike['MaKhachHang'] != $booking['MaKhachHang']) {
                throw new RuntimeException(
                    "Biển số xe đang thuộc hồ sơ khách hàng khác."
                );
            }

            // Nếu xe chưa tồn tại thì thêm mới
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

            // Tạo mã phiếu sửa chữa tiếp theo
            $stmt = $this->conn->query(
                "SELECT MaPhieuSC
                 FROM phieu_sua_chua
                 WHERE MaPhieuSC REGEXP '^PSC[0-9]+$'
                 ORDER BY CAST(SUBSTRING(MaPhieuSC, 4) AS UNSIGNED) DESC
                 LIMIT 1
                 FOR UPDATE"
            );

            $lastId = $stmt->fetchColumn();

            $nextNumber = $lastId
                ? ((int)substr($lastId, 3) + 1)
                : 1;

            $repairId = 'PSC' . str_pad(
                (string)$nextNumber,
                2,
                '0',
                STR_PAD_LEFT
            );

            // Thêm phiếu sửa chữa
            $stmt = $this->conn->prepare(
                "INSERT INTO phieu_sua_chua
                    (MaPhieuSC, MaLichHen, BienSoXe,
                     MaNhanVienTiepNhan, NgayTiepNhan, TrangThai)
                 VALUES
                    (:repair, :booking, :plate, :staff, NOW(), 'Chờ kiểm tra')"
            );

            $stmt->execute([
                ':repair' => $repairId,
                ':booking' => $bookingId,
                ':plate' => $booking['BienSoXe'],
                ':staff' => $staffId
            ]);

            // Cập nhật trạng thái lịch hẹn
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

    // Cập nhật trạng thái phiếu sửa chữa
    public function updateStatus($repairId, $status)
    {
        $sql = "UPDATE phieu_sua_chua
                SET TrangThai = :status
                WHERE MaPhieuSC = :id";

        $stmt = $this->conn->prepare($sql);

        return $stmt->execute([
            ':status' => $status,
            ':id' => $repairId
        ]);
    }

    // Lấy danh sách nhân viên
    public function getAllStaff()
    {
        $sql = "SELECT MaNhanVien, HoTen, ChucVu,
                       SoDienThoai, TenDangNhap, TrangThai
                FROM nhan_vien
                ORDER BY MaNhanVien ASC";

        return $this->conn->query($sql)->fetchAll();
    }

    // Tạo mã nhân viên tự động
    private function generateStaffId()
    {
        $stmt = $this->conn->query(
            "SELECT MaNhanVien
             FROM nhan_vien
             WHERE MaNhanVien REGEXP '^NV[0-9]+$'
             ORDER BY CAST(SUBSTRING(MaNhanVien, 3) AS UNSIGNED) DESC
             LIMIT 1"
        );

        $lastId = $stmt->fetchColumn();

        $next = $lastId
            ? ((int)substr($lastId, 2) + 1)
            : 1;

        return 'NV' . str_pad($next, 2, '0', STR_PAD_LEFT);
    }

    // Kiểm tra tên đăng nhập đã tồn tại
    public function usernameExists($username)
    {
        $stmt = $this->conn->prepare(
            "SELECT COUNT(*)
             FROM nhan_vien
             WHERE TenDangNhap = :username"
        );

        $stmt->execute([':username' => $username]);

        return (int)$stmt->fetchColumn() > 0;
    }

    // Thêm nhân viên
    public function createStaff($name, $phone, $username, $password, $role)
    {
        $id = $this->generateStaffId();

        $sql = "INSERT INTO nhan_vien
                (MaNhanVien, HoTen, ChucVu, SoDienThoai,
                 TenDangNhap, MatKhauHash, TrangThai)
                VALUES
                (:id, :name, :role, :phone,
                 :username, :password, 1)";

        $stmt = $this->conn->prepare($sql);

        return $stmt->execute([
            ':id' => $id,
            ':name' => $name,
            ':role' => $role,
            ':phone' => $phone,
            ':username' => $username,
            ':password' => password_hash($password, PASSWORD_DEFAULT)
        ]);
    }

    // Đổi chức vụ nhân viên
    public function updateStaffRole($id, $role)
    {
        $sql = "UPDATE nhan_vien
                SET ChucVu = :role
                WHERE MaNhanVien = :id";

        $stmt = $this->conn->prepare($sql);

        return $stmt->execute([
            ':role' => $role,
            ':id' => $id
        ]);
    }

    // Khóa hoặc mở khóa tài khoản
    public function updateStaffStatus($id, $status)
    {
        $sql = "UPDATE nhan_vien
                SET TrangThai = :status
                WHERE MaNhanVien = :id";

        $stmt = $this->conn->prepare($sql);

        return $stmt->execute([
            ':status' => $status,
            ':id' => $id
        ]);
    }

    // Lấy danh sách phiếu sửa chữa được giao cho thợ
    public function getRepairsByMechanic($staffId)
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
                    ON p.BienSoXe = x.BienSoXe
                INNER JOIN khach_hang kh
                    ON x.MaKhachHang = kh.MaKhachHang
                WHERE p.MaThoPhuTrach = :staff
                ORDER BY p.NgayTiepNhan DESC";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':staff' => $staffId]);

        return $stmt->fetchAll();
    }

    // Thợ chỉ được cập nhật phiếu được giao cho mình
    public function updateStatusByMechanic($repairId, $status, $staffId)
    {
        $sql = "UPDATE phieu_sua_chua
                SET TrangThai = :status
                WHERE MaPhieuSC = :id
                AND MaThoPhuTrach = :staff";

        $stmt = $this->conn->prepare($sql);

        return $stmt->execute([
            ':status' => $status,
            ':id' => $repairId,
            ':staff' => $staffId
        ]);
    }


}
