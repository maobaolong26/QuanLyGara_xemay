<?php

require_once __DIR__ . '/../models/UserModel.php';

if (!function_exists('e')) {
    function e($value): string
    {
        return htmlspecialchars(
            (string)$value,
            ENT_QUOTES,
            'UTF-8'
        );
    }
}

class UserController
{
    private UserModel $model;

    private const SLOTS = [
        '08:00',
        '09:00',
        '10:00',
        '11:00',
        '13:00',
        '14:00',
        '15:00',
        '16:00',
        '17:00'
    ];

    private const SLOT_CAPACITY = 4;

    public function __construct()
    {
        $this->model = new UserModel();
    }

    /* ========================= TRANG CÔNG KHAI ========================= */

    public function home(): void
    {
        $this->render('user/home', [
            'title' => 'Trang chủ',
            'page' => 'home',
            'services' => $this->model->getServices(4)
        ]);
    }

    public function services(): void
    {
        $this->render('user/services', [
            'title' => 'Bảng giá dịch vụ',
            'page' => 'services',
            'services' => $this->model->getServices()
        ]);
    }

    /* ========================= ĐĂNG KÝ ========================= */

    public function register(): void
    {
        if ($this->customer()) {
            $this->redirect('user/history');
        }

        $error = '';

        $old = [
            'name' => '',
            'phone' => ''
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->checkCsrf();

            $name = trim($_POST['name'] ?? '');
            $phone = $this->cleanPhone($_POST['phone'] ?? '');
            $password = (string)($_POST['password'] ?? '');
            $confirm = (string)($_POST['confirm'] ?? '');

            $old = [
                'name' => $name,
                'phone' => $phone
            ];

            if (
                $this->length($name) < 2 ||
                $this->length($name) > 100
            ) {
                $error = 'Họ tên cần từ 2 đến 100 ký tự.';
            } elseif (!preg_match('/^0\d{9}$/', $phone)) {
                $error = 'Số điện thoại cần gồm 10 chữ số và bắt đầu bằng 0.';
            } elseif (strlen($password) < 6) {
                $error = 'Mật khẩu cần ít nhất 6 ký tự.';
            } elseif ($password !== $confirm) {
                $error = 'Mật khẩu nhập lại không khớp.';
            } else {
                try {
                    $existing = $this->model->findCustomerByPhone($phone);

                    if ($existing && !empty($existing['MatKhauHash'])) {
                        $error = 'Số điện thoại này đã có tài khoản. Hãy đăng nhập.';
                    } elseif ($existing) {
                        $error = 'Số điện thoại đã tồn tại trong hồ sơ gara nhưng chưa có tài khoản. Vui lòng liên hệ gara để xác minh trước khi kích hoạt.';
                    } else {
                        $id = $this->model->createCustomer(
                            $name,
                            $phone,
                            password_hash($password, PASSWORD_DEFAULT)
                        );

                        $this->startSession($id, $name);

                        $this->flash(
                            'Đăng ký thành công. Bạn có thể đặt lịch ngay.'
                        );

                        $this->redirect('user/booking');
                    }
                } catch (Throwable $e) {
                    error_log('User register: ' . $e->getMessage());

                    $error = 'Không thể tạo tài khoản lúc này. Vui lòng thử lại sau.';
                }
            }
        }

        $this->render('user/register', [
            'title' => 'Đăng ký',
            'page' => 'register',
            'error' => $error,
            'old' => $old
        ]);
    }

    /* ========================= ĐĂNG NHẬP / ĐĂNG XUẤT ========================= */

    public function login(): void
    {
        if ($this->customer()) {
            $this->redirect('user/history');
        }

        $error = '';
        $phone = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->checkCsrf();

            $phone = $this->cleanPhone($_POST['phone'] ?? '');
            $password = (string)($_POST['password'] ?? '');

            if ($phone === '' || $password === '') {
                $error = 'Vui lòng nhập số điện thoại và mật khẩu.';
            } else {
                try {
                    $customer = $this->model->findCustomerByPhone($phone);
                    $hash = $customer['MatKhauHash'] ?? '';

                    if (
                        $customer &&
                        $hash !== '' &&
                        password_verify($password, $hash)
                    ) {
                        $this->startSession(
                            $customer['MaKhachHang'],
                            $customer['TenKhachHang']
                        );

                        $next = $_GET['next'] ?? '';

                        $allowed = [
                            'user/booking',
                            'user/history'
                        ];

                        $this->redirect(
                            in_array($next, $allowed, true)
                                ? $next
                                : 'user/history'
                        );
                    }

                    $error = 'Số điện thoại hoặc mật khẩu không chính xác.';
                } catch (Throwable $e) {
                    error_log('User login: ' . $e->getMessage());

                    $error = 'Không thể đăng nhập lúc này. Vui lòng thử lại sau.';
                }
            }
        }

        $this->render('user/login', [
            'title' => 'Đăng nhập',
            'page' => 'login',
            'error' => $error,
            'phone' => $phone
        ]);
    }

    public function logout(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('user/home');
        }

        $this->checkCsrf();

        unset($_SESSION['customer']);

        session_regenerate_id(true);

        $this->flash('Bạn đã đăng xuất.');

        $this->redirect('user/home');
    }

    /* ========================= ĐẶT LỊCH SỬA XE ========================= */

    
public function booking(): void
{
    $customer = $this->requireCustomer('user/booking');

    $error = '';

    $old = [
        'plate' => '',
        'bike' => '',
        'services' => [],
        'date' => '',
        'time' => '',
        'note' => ''
    ];

    $services = $this->model->getServices();

    $timezone = new DateTimeZone('Asia/Ho_Chi_Minh');
    $today = new DateTime('today', $timezone);
    $maxDate = (clone $today)->modify('+30 days');

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        $this->checkCsrf();

        $selectedServices = $_POST['services'] ?? [];

        if (!is_array($selectedServices)) {
            $selectedServices = [];
        }

        $selectedServices = array_values(
            array_unique(
                array_filter(
                    array_map(
                        'trim',
                        $selectedServices
                    ),
                    fn($id) => $id !== ''
                )
            )
        );

        $old = [
            'plate' => strtoupper(trim($_POST['plate'] ?? '')),
            'bike' => trim($_POST['bike'] ?? ''),
            'services' => $selectedServices,
            'date' => trim($_POST['date'] ?? ''),
            'time' => trim($_POST['time'] ?? ''),
            'note' => trim($_POST['note'] ?? '')
        ];

        $date = DateTime::createFromFormat(
            '!Y-m-d',
            $old['date'],
            $timezone
        );

        $dateValid = $date &&
            $date->format('Y-m-d') === $old['date'];

        if (!preg_match(
            '/^[0-9]{2}[A-Z0-9][ \-]?[A-Z0-9 .\-]{3,10}$/',
            $old['plate']
        )) {
            $error = 'Biển số xe chưa đúng định dạng.';

        } elseif (
            $this->length($old['bike']) < 2 ||
            $this->length($old['bike']) > 80
        ) {
            $error = 'Vui lòng nhập loại xe hợp lệ.';

        } elseif (empty($selectedServices)) {
            $error = 'Vui lòng chọn ít nhất một dịch vụ.';

        } elseif (
            !$this->model->servicesExist($selectedServices)
        ) {
            $error = 'Có dịch vụ không hợp lệ hoặc đã ngừng cung cấp.';

        } elseif (!$dateValid) {
            $error = 'Vui lòng chọn ngày hẹn.';

        } elseif ($date < $today || $date > $maxDate) {
            $error = 'Chỉ nhận đặt lịch từ hôm nay đến 30 ngày tới.';

        } elseif ($date->format('w') === '0') {
            $error = 'Gara nghỉ Chủ nhật.';

        } elseif (!in_array($old['time'], self::SLOTS, true)) {
            $error = 'Vui lòng chọn giờ hẹn.';

        } elseif ($this->length($old['note']) > 255) {
            $error = 'Ghi chú tối đa 255 ký tự.';

        } elseif (
            $old['date'] === $today->format('Y-m-d') &&
            $old['time'] <= (new DateTime('now', $timezone))->format('H:i')
        ) {
            $error = 'Khung giờ này đã qua.';

        } elseif (
            $this->model->countBookingsAtSlot(
                $old['date'],
                $old['time']
            ) >= self::SLOT_CAPACITY
        ) {
            $error = 'Khung giờ này đã đủ chỗ.';

        } else {

            try {

                $this->model->createBooking(
                    $customer['id'],
                    $old['plate'],
                    $old['bike'],
                    $selectedServices,
                    $old['date'],
                    $old['time'],
                    $old['note']
                );

                $this->flash(
                    'Đã gửi lịch hẹn với ' .
                    count($selectedServices) .
                    ' dịch vụ. Gara sẽ xác nhận với bạn.'
                );

                $this->redirect('user/history');

            } catch (Throwable $e) {

                error_log('Create booking: ' . $e->getMessage());

                $error = 'Không thể lưu lịch hẹn. Vui lòng thử lại.';
            }
        }
    }

    $this->render('user/booking', [
        'title' => 'Đặt lịch sửa xe',
        'page' => 'booking',
        'error' => $error,
        'old' => $old,
        'services' => $services,
        'slots' => self::SLOTS,
        'minDate' => $today->format('Y-m-d'),
        'maxDate' => $maxDate->format('Y-m-d')
    ]);
}


    /* ========================= LỊCH SỬ / THEO DÕI / THANH TOÁN ========================= */

    public function history(): void
    {
        $customer = $this->requireCustomer('user/history');

        $this->render('user/history', [
            'title' => 'Xe của tôi',
            'page' => 'history',
            'repairs' => $this->model->getRepairs($customer['id']),
            'bookings' => $this->model->getBookings($customer['id']),
            'invoices' => $this->model->getInvoices($customer['id']),
            'steps' => [
                'Chờ kiểm tra',
                'Đang sửa chữa',
                'Chờ lấy xe',
                'Hoàn thành'
            ]
        ]);
    }

    public function requestPayment(): void
    {
        $customer = $this->requireCustomer('user/history');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Phương thức không được hỗ trợ.');
        }

        $this->checkCsrf();

        $invoiceId = trim($_POST['invoice_id'] ?? '');
        $method = trim($_POST['method'] ?? '');

        $allowedMethods = [
            'Chuyển khoản',
            'Tiền mặt tại gara'
        ];

        if (
            $invoiceId === '' ||
            !in_array($method, $allowedMethods, true)
        ) {
            $this->flash('Thông tin thanh toán không hợp lệ.');
        } else {
            try {
                $ok = $this->model->requestInvoicePayment(
                    $invoiceId,
                    $customer['id'],
                    $method
                );

                $this->flash(
                    $ok
                        ? 'Đã gửi yêu cầu thanh toán. Nhân viên sẽ xác nhận sau khi nhận được tiền.'
                        : 'Không thể gửi yêu cầu. Hóa đơn có thể đã được thanh toán hoặc đang chờ xác nhận.'
                );
            } catch (Throwable $e) {
                error_log('Request payment: ' . $e->getMessage());

                $this->flash(
                    'Có lỗi xảy ra khi gửi yêu cầu thanh toán. Vui lòng thử lại.'
                );
            }
        }

        $this->redirect('user/history#invoice-list');
    }

    /* ========================= HÀM DÙNG CHUNG ========================= */

    private function customer(): ?array
    {
        return $_SESSION['customer'] ?? null;
    }

    private function requireCustomer(string $next): array
    {
        $customer = $this->customer();

        if (!$customer) {
            $this->flash('Vui lòng đăng nhập để tiếp tục.');

            $this->redirect(
                'user/login&next=' . rawurlencode($next)
            );
        }

        return $customer;
    }

    private function startSession(
        string $id,
        string $name
    ): void {
        session_regenerate_id(true);

        $_SESSION['customer'] = [
            'id' => $id,
            'name' => $name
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

    private function cleanPhone(string $value): string
    {
        return preg_replace(
            '/[\s.\-]/',
            '',
            trim($value)
        );
    }

    private function ensureCsrfToken(): void
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
    }

    private function checkCsrf(): void
    {
        $token = $_POST['csrf_token'] ?? '';

        if (
            empty($_SESSION['csrf_token']) ||
            !hash_equals($_SESSION['csrf_token'], $token)
        ) {
            http_response_code(419);

            exit(
                'Phiên làm việc đã hết hạn hoặc yêu cầu không hợp lệ. Vui lòng tải lại trang rồi thử lại.'
            );
        }
    }

    private function flash(string $message): void
    {
        $_SESSION['flash'] = $message;
    }

    private function redirect(string $url): void
    {
        header('Location: index.php?url=' . $url);
        exit;
    }

    private function render(
        string $view,
        array $data = []
    ): void {
        $viewFile = __DIR__ . '/../views/' . $view . '.php';
        $layoutFile = __DIR__ . '/../views/layouts/user.php';

        if (
            !is_file($viewFile) ||
            !is_file($layoutFile)
        ) {
            http_response_code(500);
            exit('Không tìm thấy giao diện người dùng.');
        }

        $this->ensureCsrfToken();

        $data['customer'] = $this->customer();
        $data['csrf'] = $_SESSION['csrf_token'];
        $data['flash'] = $_SESSION['flash'] ?? '';

        unset($_SESSION['flash']);

        extract($data, EXTR_SKIP);

        ob_start();
        require $viewFile;
        $content = ob_get_clean();

        require $layoutFile;
    }
}