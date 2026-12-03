<?php

require_once __DIR__ . "/../models/AdminModel.php";

class AdminController
{
    private $model;

    public function __construct()
    {
        $this->model = new AdminModel();
    }

    // Hiển thị trang đăng nhập
    public function login()
    {
        if (isset($_SESSION['admin'])) {
            header("Location: index.php?url=admin/dashboard");
            exit;
        }

        $error = "";

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $username = trim($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';

            if ($username === '' || $password === '') {
                $error = "Vui lòng nhập đầy đủ tài khoản và mật khẩu.";
            } else {
                $admin = $this->model->login($username);

                if ($admin && password_verify($password, $admin['MatKhauHash'])) {
                    session_regenerate_id(true);

                    $_SESSION['admin'] = [
                        'id' => $admin['MaNhanVien'],
                        'name' => $admin['HoTen'],
                        'username' => $admin['TenDangNhap'],
                        'role' => $admin['ChucVu']
                    ];

                    header("Location: index.php?url=admin/dashboard");
                    exit;
                }

                $error = "Tên đăng nhập hoặc mật khẩu không chính xác.";
            }
        }

        $this->render("admin/login", ['error' => $error]);
    }

    // Dashboard Admin
    public function dashboard()
    {
        $this->checkLogin();

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        $data = [
            'total' => $this->model->countAllRepairs(),
            'waiting' => $this->model->countWaiting(),
            'inProgress' => $this->model->countInProgress(),
            'completed' => $this->model->countCompleted(),
            'repairs' => $this->model->getAllRepairs(),
            'bookings' => $this->model->getAllBookings()
        ];

        $this->render("admin/dashboard", $data);
    }

    // Cập nhật trạng thái sửa chữa
    public function updateStatus()
    {
        $this->checkLogin();
        $this->checkPostAndCsrf();

        $repairId = trim($_POST['repair_id'] ?? '');
        $status = $_POST['status'] ?? '';

        $allowedStatuses = [
            'Chờ kiểm tra',
            'Đang sửa chữa',
            'Đang sửa',
            'Chờ lấy xe',
            'Hoàn thành'
        ];

        if ($repairId !== '' && in_array($status, $allowedStatuses, true)) {
            $this->model->updateStatus($repairId, $status);
        }

        header("Location: index.php?url=admin/dashboard#repair-list");
        exit;
    }

    // Xác nhận lịch hẹn
    public function confirmBooking()
    {
        $this->checkLogin();
        $this->checkPostAndCsrf();

        $bookingId = (int)($_POST['booking_id'] ?? 0);

        if ($bookingId > 0 && $this->model->confirmBooking($bookingId)) {
            $_SESSION['admin_message'] = [
                'type' => 'success',
                'text' => 'Đã xác nhận lịch hẹn thành công.'
            ];
        } else {
            $_SESSION['admin_message'] = [
                'type' => 'error',
                'text' => 'Không thể xác nhận lịch hẹn. Có thể lịch đã được xử lý.'
            ];
        }

        header("Location: index.php?url=admin/dashboard#booking-list");
        exit;
    }

    // Tiếp nhận xe và tự động tạo phiếu sửa chữa
    public function receiveBooking()
    {
        $this->checkLogin();
        $this->checkPostAndCsrf();

        $bookingId = (int)($_POST['booking_id'] ?? 0);

        try {
            if ($bookingId <= 0) {
                throw new RuntimeException("Mã lịch hẹn không hợp lệ.");
            }

            $repairId = $this->model->receiveBooking(
                $bookingId,
                $_SESSION['admin']['id']
            );

            $_SESSION['admin_message'] = [
                'type' => 'success',
                'text' => "Tiếp nhận xe thành công. Đã tạo phiếu {$repairId}."
            ];
        } catch (Throwable $e) {
            error_log("receiveBooking: " . $e->getMessage());

            $_SESSION['admin_message'] = [
                'type' => 'error',
                'text' => $e->getMessage()
            ];
        }

        header("Location: index.php?url=admin/dashboard#booking-list");
        exit;
    }

    // Kiểm tra POST và CSRF cho các thao tác thay đổi dữ liệu
    private function checkPostAndCsrf()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit("Phương thức không được hỗ trợ.");
        }

        $token = $_POST['csrf_token'] ?? '';

        if (
            empty($_SESSION['csrf_token']) ||
            !hash_equals($_SESSION['csrf_token'], $token)
        ) {
            http_response_code(419);
            exit("Yêu cầu không hợp lệ. Vui lòng tải lại trang.");
        }
    }

    // Đăng xuất
    public function logout()
    {
        $_SESSION = [];

        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();

            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();

        header("Location: index.php?url=admin/login");
        exit;
    }

    // Kiểm tra đăng nhập
    private function checkLogin()
    {
        if (!isset($_SESSION['admin'])) {
            header("Location: index.php?url=admin/login");
            exit;
        }
    }

    // Nạp giao diện
    private function render($view, $data = [])
    {
        $viewFile = __DIR__ . "/../views/" . $view . ".php";
        $layoutFile = __DIR__ . "/../views/layouts/admin.php";

        if (!file_exists($viewFile)) {
            die("Không tìm thấy giao diện: " . $viewFile);
        }

        extract($data, EXTR_SKIP);

        ob_start();
        require $viewFile;
        $content = ob_get_clean();

        require $layoutFile;
    }
}
