
<?php

require_once __DIR__ . "/../models/AdminModel.php";

class AdminController
{
    private $model;

    public function __construct()
    {
        $this->model = new AdminModel();
    }

    // ==============================
    // ĐĂNG NHẬP
    // ==============================
    public function login()
    {
        if (isset($_SESSION['admin'])) {
            $this->redirectByRole();
        }

        $error = "";

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $username = trim($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';

            if ($username === '' || $password === '') {
                $error = "Vui lòng nhập đầy đủ tài khoản và mật khẩu.";
            } else {
                $admin = $this->model->login($username);

                if (!$admin) {
                    $error = "Tên đăng nhập hoặc mật khẩu không chính xác.";

                } elseif ((int)$admin['TrangThai'] === 0) {
                    $error = "Tài khoản của bạn đã bị khóa. Vui lòng liên hệ quản lý.";

                } elseif (!password_verify($password, $admin['MatKhauHash'])) {
                    $error = "Tên đăng nhập hoặc mật khẩu không chính xác.";

                } else {
                    session_regenerate_id(true);

                    $_SESSION['admin'] = [
                        'id' => $admin['MaNhanVien'],
                        'name' => $admin['HoTen'],
                        'username' => $admin['TenDangNhap'],
                        'role' => $admin['ChucVu']
                    ];

                    $this->ensureCsrfToken();
                    $this->redirectByRole();
                }
            }
        }

        $this->render("admin/login", [
            'error' => $error
        ]);
    }

    // Chuyển trang theo chức vụ
    private function redirectByRole()
    {
        $role = $_SESSION['admin']['role'] ?? '';

        if ($role === 'Thợ sửa xe') {
            header("Location: index.php?url=admin/mechanicDashboard");
        } else {
            header("Location: index.php?url=admin/dashboard");
        }

        exit;
    }

    // ==============================
    // DASHBOARD QUẢN LÝ / LỄ TÂN
    // ==============================
    public function dashboard()
    {
        $this->checkRoles(['Quản lý', 'Lễ tân']);
        $this->ensureCsrfToken();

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

    // ==============================
    // DASHBOARD THỢ SỬA XE
    // ==============================
    public function mechanicDashboard()
    {
        $this->checkRoles(['Thợ sửa xe']);
        $this->ensureCsrfToken();

        $staffId = $_SESSION['admin']['id'];

        $repairs = $this->model->getRepairsByMechanic($staffId);

        $this->render('admin/mechanic', [
            'repairs' => $repairs
        ]);
    }

    // ==============================
    // CẬP NHẬT TRẠNG THÁI PHIẾU
    // ==============================
    public function updateStatus()
    {
        $this->checkRoles(['Quản lý', 'Thợ sửa xe']);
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

        if (
            $repairId !== '' &&
            in_array($status, $allowedStatuses, true)
        ) {
            $role = $_SESSION['admin']['role'];

            if ($role === 'Thợ sửa xe') {
                // Thợ chỉ được cập nhật phiếu được giao cho mình
                $this->model->updateStatusByMechanic(
                    $repairId,
                    $status,
                    $_SESSION['admin']['id']
                );

                header("Location: index.php?url=admin/mechanicDashboard");
                exit;
            }

            // Quản lý được cập nhật mọi phiếu
            $this->model->updateStatus($repairId, $status);
        }

        header("Location: index.php?url=admin/dashboard#repair-list");
        exit;
    }

    // ==============================
    // XÁC NHẬN LỊCH HẸN
    // ==============================
    public function confirmBooking()
    {
        $this->checkRoles(['Quản lý', 'Lễ tân']);
        $this->checkPostAndCsrf();

        $bookingId = (int)($_POST['booking_id'] ?? 0);

        if (
            $bookingId > 0 &&
            $this->model->confirmBooking($bookingId)
        ) {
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

    // ==============================
    // TIẾP NHẬN XE
    // ==============================
    public function receiveBooking()
    {
        $this->checkRoles(['Quản lý', 'Lễ tân']);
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

    // ==============================
    // QUẢN LÝ NHÂN VIÊN
    // ==============================
    public function staff()
    {
        $this->checkManager();
        $this->ensureCsrfToken();

        $staff = $this->model->getAllStaff();

        $this->render('admin/staff', [
            'staff' => $staff
        ]);
    }

    // Thêm nhân viên
    public function createStaff()
    {
        $this->checkManager();
        $this->checkPostAndCsrf();

        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? '';

        $allowedRoles = [
            'Quản lý',
            'Lễ tân',
            'Thợ sửa xe'
        ];

        if (
            $name === '' ||
            $username === '' ||
            $password === '' ||
            !in_array($role, $allowedRoles, true)
        ) {
            $_SESSION['staff_message'] = 'Vui lòng nhập đầy đủ thông tin hợp lệ.';
        } elseif (strlen($password) < 8) {
            $_SESSION['staff_message'] = 'Mật khẩu phải có ít nhất 8 ký tự.';
        } elseif ($this->model->usernameExists($username)) {
            $_SESSION['staff_message'] = 'Tên đăng nhập đã tồn tại.';
        } else {
            try {
                $this->model->createStaff(
                    $name,
                    $phone,
                    $username,
                    $password,
                    $role
                );

                $_SESSION['staff_message'] = 'Thêm nhân viên thành công.';
            } catch (Throwable $e) {
                error_log($e->getMessage());
                $_SESSION['staff_message'] = 'Không thể thêm nhân viên.';
            }
        }

        header('Location: index.php?url=admin/staff');
        exit;
    }

    // Cập nhật chức vụ
    public function updateStaffRole()
    {
        $this->checkManager();
        $this->checkPostAndCsrf();

        $id = trim($_POST['staff_id'] ?? '');
        $role = $_POST['role'] ?? '';

        $allowedRoles = [
            'Quản lý',
            'Lễ tân',
            'Thợ sửa xe'
        ];

        if (
            $id !== '' &&
            $id !== $_SESSION['admin']['id'] &&
            in_array($role, $allowedRoles, true)
        ) {
            $this->model->updateStaffRole($id, $role);
        }

        header('Location: index.php?url=admin/staff');
        exit;
    }

    // Khóa / mở khóa nhân viên
    public function toggleStaffStatus()
    {
        $this->checkManager();
        $this->checkPostAndCsrf();

        $id = trim($_POST['staff_id'] ?? '');
        $status = (int)($_POST['status'] ?? -1);

        if (
            $id !== '' &&
            $id !== $_SESSION['admin']['id'] &&
            in_array($status, [0, 1], true)
        ) {
            $this->model->updateStaffStatus($id, $status);
        }

        header('Location: index.php?url=admin/staff');
        exit;
    }

    // ==============================
    // KIỂM TRA ĐĂNG NHẬP VÀ PHÂN QUYỀN
    // ==============================

    private function checkLogin()
    {
        if (!isset($_SESSION['admin'])) {
            header("Location: index.php?url=admin/login");
            exit;
        }
    }

    // Kiểm tra quyền theo chức vụ
    private function checkRoles(array $roles)
    {
        $this->checkLogin();

        $role = $_SESSION['admin']['role'] ?? '';

        if (!in_array($role, $roles, true)) {
            http_response_code(403);
            exit("Bạn không có quyền truy cập chức năng này.");
        }
    }

    // Chỉ quản lý mới được thực hiện
    private function checkManager()
    {
        $this->checkRoles(['Quản lý']);
    }

    // Tạo CSRF token nếu chưa có
    private function ensureCsrfToken()
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
    }

    // Kiểm tra POST và CSRF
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

    // ==============================
    // ĐĂNG XUẤT
    // ==============================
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

    // ==============================
    // NẠP GIAO DIỆN
    // ==============================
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
