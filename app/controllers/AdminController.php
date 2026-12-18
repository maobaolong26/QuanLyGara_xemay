<?php

require_once __DIR__ . '/../models/AdminModel.php';

class AdminController
{
    private AdminModel $model;

    private const ROLES = [
        'Quản lý',
        'Lễ tân',
        'Thợ sửa xe'
    ];

    private const REPAIR_STATUSES = [
        'Chờ kiểm tra',
        'Đang sửa chữa',
        'Chờ lấy xe',
        'Hoàn thành'
    ];

    public function __construct()
    {
        $this->model = new AdminModel();
    }

    /* ========================= ĐĂNG NHẬP ========================= */

    public function login(): void
    {
        if (!empty($_SESSION['admin'])) {
            $this->redirectByRole();
        }

        $error = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $username = trim($_POST['username'] ?? '');
            $password = (string)($_POST['password'] ?? '');

            if ($username === '' || $password === '') {
                $error = 'Vui lòng nhập đầy đủ tài khoản và mật khẩu.';
            } else {
                try {
                    $staff = $this->model->login($username);

                    if ($staff && (int)$staff['TrangThai'] !== 1) {
                        $error = 'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ quản lý.';
                    } elseif (
                        $staff &&
                        password_verify($password, $staff['MatKhauHash'])
                    ) {
                        session_regenerate_id(true);

                        $_SESSION['admin'] = [
                            'id' => $staff['MaNhanVien'],
                            'name' => $staff['HoTen'],
                            'username' => $staff['TenDangNhap'],
                            'role' => $staff['ChucVu']
                        ];

                        $this->ensureCsrfToken();
                        $this->redirectByRole();
                    } else {
                        $error = 'Tên đăng nhập hoặc mật khẩu không chính xác.';
                    }
                } catch (Throwable $e) {
                    error_log('Admin login: ' . $e->getMessage());
                    $error = 'Không thể đăng nhập lúc này. Vui lòng thử lại sau.';
                }
            }
        }

        $this->render('admin/login', [
            'error' => $error
        ]);
    }

    private function redirectByRole(): void
    {
        $role = $_SESSION['admin']['role'] ?? '';

        $url = $role === 'Thợ sửa xe'
            ? 'index.php?url=admin/mechanicDashboard'
            : 'index.php?url=admin/dashboard';

        header('Location: ' . $url);
        exit;
    }

    /* ========================= DASHBOARD ========================= */

    public function dashboard(): void
    {
        $this->checkRoles(['Quản lý', 'Lễ tân']);
        $this->ensureCsrfToken();

        $this->render('admin/dashboard', [
            'total' => $this->model->countAllRepairs(),
            'waiting' => $this->model->countWaiting(),
            'inProgress' => $this->model->countInProgress(),
            'completed' => $this->model->countCompleted(),
            'repairs' => $this->model->getAllRepairs(),

            // Danh sách thợ được truyền sang giao diện để phân công.
            'mechanics' => $this->model->getMechanics(),

            'bookings' => $this->model->getAllBookings(),
            'invoices' => $this->model->getAllInvoices()
        ]);
    }

    /* ========================= DASHBOARD THỢ ========================= */

    
public function mechanicDashboard(): void
{
    $this->checkRoles(['Thợ sửa xe']);
    $this->ensureCsrfToken();

    $this->render('admin/mechanic', [
        'repairs' => $this->model->getRepairsByMechanic(
            $_SESSION['admin']['id']
        )
    ]);
}


    /* ========================= CẬP NHẬT TRẠNG THÁI ========================= */

    

public function updateStatus(): void
{
    $this->checkRoles(['Quản lý', 'Thợ sửa xe']);
    $this->checkPostAndCsrf();

    $repairId = trim($_POST['repair_id'] ?? '');
    $status = trim($_POST['status'] ?? '');

    try {
        if ($repairId === '') {
            throw new RuntimeException('Mã phiếu không hợp lệ.');
        }

        // THỢ LƯU CHI TIẾT SỬA CHỮA VÀ PHỤ TÙNG
        if (
            ($_SESSION['admin']['role'] ?? '') === 'Thợ sửa xe'
            && ($_POST['action'] ?? '') === 'save_details'
        ) {
            $services = $_POST['services'] ?? [];
            $parts = $_POST['parts'] ?? [];

            if (!is_array($services) || !is_array($parts)) {
                throw new RuntimeException('Dữ liệu sửa chữa không hợp lệ.');
            }

            $ok = $this->model->updateStatusByMechanic(
                $repairId,
                $status,
                $_SESSION['admin']['id'],
                $services,
                $parts
            );

            if (!$ok) {
                throw new RuntimeException(
                    'Không thể lưu chi tiết sửa chữa.'
                );
            }

            $this->setAdminMessage(
                'success',
                'Đã lưu dịch vụ sửa chữa và phụ tùng xuất thành công.'
            );

            $this->redirect('admin/mechanicDashboard');
        }

        $expectedRaw = trim($_POST['expected_finish'] ?? '');
        $expectedFinish = null;

        if (!in_array($status, self::REPAIR_STATUSES, true)) {
            throw new RuntimeException('Trạng thái sửa chữa không hợp lệ.');
        }

        if ($expectedRaw !== '') {
            $date = DateTime::createFromFormat(
                '!Y-m-d\TH:i',
                $expectedRaw
            );

            if (
                !$date ||
                $date->format('Y-m-d\TH:i') !== $expectedRaw
            ) {
                throw new RuntimeException(
                    'Thời gian dự kiến không hợp lệ.'
                );
            }

            $expectedFinish = $date->format('Y-m-d H:i:s');
        }

        if (($_SESSION['admin']['role'] ?? '') === 'Quản lý') {
            $ok = $this->model->updateStatus(
                $repairId,
                $status,
                $expectedFinish
            );
        } else {
            $ok = $this->model->updateStatusByMechanic(
                $repairId,
                $status,
                $_SESSION['admin']['id']
            );
        }

        if (!$ok) {
            throw new RuntimeException(
                'Không thể cập nhật phiếu sửa chữa.'
            );
        }

        $this->setAdminMessage(
            'success',
            'Đã cập nhật trạng thái sửa chữa.'
        );

    } catch (Throwable $e) {
        error_log('updateStatus: ' . $e->getMessage());

        $this->setAdminMessage('error', $e->getMessage());
    }

    $target = (
        ($_SESSION['admin']['role'] ?? '') === 'Thợ sửa xe'
    )
        ? 'admin/mechanicDashboard'
        : 'admin/dashboard#repair-list';

    $this->redirect($target);
}



    /* ========================= PHÂN CÔNG THỢ ========================= */

public function assignMechanic(): void
{
    // Quản lý và Lễ tân đều được quyền phân công thợ.
    $this->checkRoles(['Quản lý', 'Lễ tân']);
    $this->checkPostAndCsrf();

    $repairId = trim($_POST['repair_id'] ?? '');
    $mechanicId = trim($_POST['mechanic_id'] ?? '');

    try {
        if ($repairId === '' || $mechanicId === '') {
            throw new RuntimeException(
                'Vui lòng chọn phiếu sửa chữa và thợ phụ trách.'
            );
        }

        $ok = $this->model->assignMechanic(
            $repairId,
            $mechanicId
        );

        if (!$ok) {
            throw new RuntimeException(
                'Không thể phân công thợ cho phiếu này.'
            );
        }

        $this->setAdminMessage(
            'success',
            "Đã phân công thợ cho phiếu {$repairId} thành công."
        );

    } catch (Throwable $e) {
        error_log('assignMechanic: ' . $e->getMessage());

        $this->setAdminMessage(
            'error',
            $e->getMessage()
        );
    }

    $this->redirect('admin/dashboard#repair-list');
}

    /* ========================= LỊCH HẸN ========================= */

    public function confirmBooking(): void
    {
        $this->checkRoles(['Quản lý', 'Lễ tân']);
        $this->checkPostAndCsrf();

        $bookingId = (int)($_POST['booking_id'] ?? 0);

        $ok = $bookingId > 0 &&
            $this->model->confirmBooking($bookingId);

        $this->setAdminMessage(
            $ok ? 'success' : 'error',
            $ok
                ? 'Đã xác nhận lịch hẹn thành công.'
                : 'Không thể xác nhận lịch hẹn.'
        );

        $this->redirect('admin/dashboard#booking-list');
    }

    public function receiveBooking(): void
    {
        $this->checkRoles(['Quản lý', 'Lễ tân']);
        $this->checkPostAndCsrf();

        $bookingId = (int)($_POST['booking_id'] ?? 0);

        try {
            if ($bookingId <= 0) {
                throw new RuntimeException('Mã lịch hẹn không hợp lệ.');
            }

            $repairId = $this->model->receiveBooking(
                $bookingId,
                $_SESSION['admin']['id']
            );

            $this->setAdminMessage(
                'success',
                "Tiếp nhận xe thành công. Đã tạo phiếu {$repairId}."
            );
        } catch (Throwable $e) {
            error_log('receiveBooking: ' . $e->getMessage());

            $this->setAdminMessage(
                'error',
                $e->getMessage()
            );
        }

        $this->redirect('admin/dashboard#booking-list');
    }

    /* ========================= HÓA ĐƠN ========================= */

   
public function createInvoice(): void
{
    $this->checkRoles(['Quản lý', 'Lễ tân']);
    $this->checkPostAndCsrf();

    $repairId = trim($_POST['repair_id'] ?? '');
    $note = trim($_POST['note'] ?? '');

    try {
        if ($repairId === '') {
            throw new RuntimeException(
                'Mã phiếu sửa chữa không hợp lệ.'
            );
        }

        if ($this->length($note) > 500) {
            throw new RuntimeException(
                'Ghi chú không được vượt quá 500 ký tự.'
            );
        }

        $invoiceId = $this->model->createRepairInvoice(
            $repairId,
            $_SESSION['admin']['id'],
            $note
        );

        $this->setAdminMessage(
            'success',
            "Đã tạo hóa đơn {$invoiceId} thành công."
        );

    } catch (Throwable $e) {
        error_log('createInvoice: ' . $e->getMessage());

        $this->setAdminMessage(
            'error',
            $e->getMessage()
        );
    }

    $this->redirect('admin/dashboard#invoice-list');
}


    public function confirmInvoicePayment(): void
    {
        $this->checkRoles(['Quản lý', 'Lễ tân']);
        $this->checkPostAndCsrf();

        $invoiceId = trim($_POST['invoice_id'] ?? '');

        $ok = $invoiceId !== '' &&
            $this->model->confirmInvoicePayment($invoiceId);

        $this->setAdminMessage(
            $ok ? 'success' : 'error',
            $ok
                ? "Đã xác nhận thanh toán hóa đơn {$invoiceId}."
                : 'Không thể xác nhận thanh toán hóa đơn.'
        );

        $this->redirect('admin/dashboard#invoice-list');
    }

    /* ========================= QUẢN LÝ NHÂN VIÊN ========================= */

    public function staff(): void
    {
        $this->checkManager();
        $this->ensureCsrfToken();

        $this->render('admin/staff', [
            'staff' => $this->model->getAllStaff()
        ]);
    }

    public function createStaff(): void
    {
        $this->checkManager();
        $this->checkPostAndCsrf();

        $name = trim($_POST['name'] ?? '');
        $phone = preg_replace(
            '/[\s.\-]/',
            '',
            trim($_POST['phone'] ?? '')
        );

        $username = trim($_POST['username'] ?? '');
        $password = (string)($_POST['password'] ?? '');
        $role = trim($_POST['role'] ?? '');

        if (
            $this->length($name) < 2 ||
            $this->length($name) > 100 ||
            $username === '' ||
            $this->length($username) > 50 ||
            strlen($password) < 8 ||
            !in_array($role, self::ROLES, true)
        ) {
            $_SESSION['staff_message'] =
                'Vui lòng nhập thông tin hợp lệ. Mật khẩu phải có ít nhất 8 ký tự.';
        } elseif (
            $phone !== '' &&
            !preg_match('/^0\d{9}$/', $phone)
        ) {
            $_SESSION['staff_message'] =
                'Số điện thoại phải gồm 10 chữ số và bắt đầu bằng 0.';
        } else {
            try {
                if ($this->model->usernameExists($username)) {
                    $_SESSION['staff_message'] =
                        'Tên đăng nhập đã tồn tại.';
                } else {
                    $this->model->createStaff(
                        $name,
                        $phone,
                        $username,
                        $password,
                        $role
                    );

                    $_SESSION['staff_message'] =
                        'Thêm nhân viên thành công.';
                }
            } catch (Throwable $e) {
                error_log('createStaff: ' . $e->getMessage());

                $_SESSION['staff_message'] =
                    'Không thể thêm nhân viên.';
            }
        }

        $this->redirect('admin/staff');
    }

    public function updateStaffRole(): void
    {
        $this->checkManager();
        $this->checkPostAndCsrf();

        $id = trim($_POST['staff_id'] ?? '');
        $role = trim($_POST['role'] ?? '');

        if (
            $id !== '' &&
            $id !== $_SESSION['admin']['id'] &&
            in_array($role, self::ROLES, true)
        ) {
            $ok = $this->model->updateStaffRole($id, $role);

            $_SESSION['staff_message'] = $ok
                ? 'Đã cập nhật chức vụ nhân viên.'
                : 'Không có thay đổi hoặc không tìm thấy nhân viên.';
        } else {
            $_SESSION['staff_message'] =
                'Thông tin phân quyền không hợp lệ.';
        }

        $this->redirect('admin/staff');
    }

    public function toggleStaffStatus(): void
    {
        $this->checkManager();
        $this->checkPostAndCsrf();

        $id = trim($_POST['staff_id'] ?? '');
        $status = filter_var(
            $_POST['status'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (
            $id !== '' &&
            $id !== $_SESSION['admin']['id'] &&
            in_array($status, [0, 1], true)
        ) {
            $ok = $this->model->updateStaffStatus($id, $status);

            $_SESSION['staff_message'] = $ok
                ? 'Đã cập nhật trạng thái tài khoản.'
                : 'Không có thay đổi hoặc không tìm thấy nhân viên.';
        } else {
            $_SESSION['staff_message'] =
                'Không thể khóa hoặc mở khóa tài khoản hiện tại.';
        }

        $this->redirect('admin/staff');
    }

    /* ========================= BẢO MẬT ========================= */

    private function checkLogin(): void
    {
        if (empty($_SESSION['admin']['id'])) {
            $this->redirect('admin/login');
        }
    }

    private function checkRoles(array $roles): void
    {
        $this->checkLogin();

        if (!in_array(
            $_SESSION['admin']['role'] ?? '',
            $roles,
            true
        )) {
            http_response_code(403);
            exit('Bạn không có quyền truy cập chức năng này.');
        }
    }

    private function checkManager(): void
    {
        $this->checkRoles(['Quản lý']);
    }

    private function ensureCsrfToken(): void
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
    }

    private function checkPostAndCsrf(): void
    {
        $this->checkLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Phương thức không được hỗ trợ.');
        }

        $token = $_POST['csrf_token'] ?? '';

        if (
            empty($_SESSION['csrf_token']) ||
            !hash_equals($_SESSION['csrf_token'], $token)
        ) {
            http_response_code(419);
            exit('Yêu cầu không hợp lệ. Vui lòng tải lại trang.');
        }
    }

    private function setAdminMessage(
        string $type,
        string $text
    ): void {
        $_SESSION['admin_message'] = [
            'type' => $type,
            'text' => $text
        ];
    }

    private function length(string $value): int
    {
        if (function_exists('mb_strlen')) {
            return mb_strlen($value, 'UTF-8');
        }

        preg_match_all('/./us', $value, $matches);

        return count($matches[0]);
    }

    private function redirect(string $url): void
    {
        header('Location: index.php?url=' . $url);
        exit;
    }

    public function logout(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();

            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax'
            ]);
        }

        session_destroy();

        header('Location: index.php?url=admin/login');
        exit;
    }

    private function render(
        string $view,
        array $data = []
    ): void {
        $viewFile = __DIR__ . '/../views/' . $view . '.php';
        $layoutFile = __DIR__ . '/../views/layouts/admin.php';

        if (
            !is_file($viewFile) ||
            !is_file($layoutFile)
        ) {
            http_response_code(500);
            exit('Không tìm thấy giao diện quản trị.');
        }

        $this->ensureCsrfToken();

        extract($data, EXTR_SKIP);

        ob_start();
        require $viewFile;
        $content = ob_get_clean();

        require $layoutFile;
    }
}