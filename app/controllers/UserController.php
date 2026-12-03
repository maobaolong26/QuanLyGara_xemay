<?php

require_once __DIR__ . "/../models/UserModel.php";

if (!function_exists('e')) {
    function e($value)
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

class UserController
{
    private $model;

    // Khung giờ nhận xe
    private const SLOTS = ['08:00', '09:00', '10:00', '11:00', '13:00', '14:00', '15:00', '16:00', '17:00'];
    // Số xe tối đa mỗi khung giờ
    private const SLOT_CAPACITY = 4;

    public function __construct()
    {
        $this->model = new UserModel();
    }

    // ===== TRANG CÔNG KHAI =====

    public function home()
    {
        $this->render("user/home", [
            'title' => 'Trang chủ',
            'page' => 'home',
            'services' => $this->model->getServices(4)
        ]);
    }

    public function services()
    {
        $this->render("user/services", [
            'title' => 'Bảng giá dịch vụ',
            'page' => 'services',
            'services' => $this->model->getServices()
        ]);
    }

    // ===== TÀI KHOẢN =====

    public function register()
    {
        if ($this->customer()) {
            $this->redirect("user/history");
        }

        $error = "";
        $old = ['name' => '', 'phone' => ''];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->checkCsrf();

            $name = trim($_POST['name'] ?? '');
            $phone = $this->cleanPhone($_POST['phone'] ?? '');
            $password = $_POST['password'] ?? '';
            $confirm = $_POST['confirm'] ?? '';

            $old = ['name' => $name, 'phone' => $phone];

            if ($this->length($name) < 2 || $this->length($name) > 100) {
                $error = "Họ tên cần từ 2 đến 100 ký tự.";
            } elseif (!preg_match('/^0\d{9}$/', $phone)) {
                $error = "Số điện thoại cần gồm 10 chữ số và bắt đầu bằng 0.";
            } elseif (strlen($password) < 6) {
                $error = "Mật khẩu cần ít nhất 6 ký tự.";
            } elseif ($password !== $confirm) {
                $error = "Mật khẩu nhập lại không khớp.";
            } else {
                try {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $existing = $this->model->findCustomerByPhone($phone);

                    if ($existing && !empty($existing['MatKhauHash'])) {
                        $error = "Số điện thoại này đã có tài khoản. Hãy đăng nhập.";
                    } elseif ($existing) {
                        // Không tự gắn mật khẩu vào hồ sơ cũ chỉ dựa trên số điện thoại,
                        // vì người khác có thể đăng ký chiếm lịch sử sửa chữa của khách.
                        $error = "Số điện thoại đã tồn tại trong hồ sơ gara nhưng chưa có tài khoản. Vui lòng liên hệ gara để xác minh chủ xe trước khi kích hoạt.";
                    } else {
                        $id = $this->model->createCustomer($name, $phone, $hash);
                        $this->startSession($id, $name);
                        $this->flash("Đăng ký thành công. Bạn có thể đặt lịch ngay.");
                        $this->redirect("user/booking");
                    }
                } catch (PDOException $e) {
                    error_log("register: " . $e->getMessage());
                    $error = "Không thể tạo tài khoản lúc này. Vui lòng thử lại sau.";
                }
            }
        }

        $this->render("user/register", [
            'title' => 'Đăng ký',
            'page' => 'register',
            'error' => $error,
            'old' => $old
        ]);
    }

    public function login()
    {
        if ($this->customer()) {
            $this->redirect("user/history");
        }

        $error = "";
        $phone = "";

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->checkCsrf();

            $phone = $this->cleanPhone($_POST['phone'] ?? '');
            $password = $_POST['password'] ?? '';

            if ($phone === '' || $password === '') {
                $error = "Vui lòng nhập số điện thoại và mật khẩu.";
            } else {
                try {
                    $customer = $this->model->findCustomerByPhone($phone);
                    $hash = $customer['MatKhauHash'] ?? '';

                    if ($customer && $hash && password_verify($password, $hash)) {
                        $this->startSession($customer['MaKhachHang'], $customer['TenKhachHang']);

                        $next = $_GET['next'] ?? '';
                        $allowed = ['user/booking', 'user/history'];
                        $this->redirect(in_array($next, $allowed, true) ? $next : "user/history");
                    } else {
                        $error = "Số điện thoại hoặc mật khẩu không chính xác.";
                    }
                } catch (PDOException $e) {
                    error_log("login: " . $e->getMessage());
                    $error = "Không thể đăng nhập lúc này. Vui lòng thử lại sau.";
                }
            }
        }

        $this->render("user/login", [
            'title' => 'Đăng nhập',
            'page' => 'login',
            'error' => $error,
            'phone' => $phone
        ]);
    }

    public function logout()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect("user/home");
        }
        $this->checkCsrf();
        unset($_SESSION['customer']);
        session_regenerate_id(true);
        $this->flash("Bạn đã đăng xuất.");
        $this->redirect("user/home");
    }

    // ===== ĐẶT LỊCH =====

    public function booking()
    {
        $customer = $this->requireCustomer("user/booking");

        $error = "";
        $old = ['plate' => '', 'bike' => '', 'service' => '', 'date' => '', 'time' => '', 'note' => ''];
        $services = $this->model->getServices();

        $tz = new DateTimeZone('Asia/Ho_Chi_Minh');
        $today = new DateTime('today', $tz);
        $maxDate = (clone $today)->modify('+30 days');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->checkCsrf();

            $old = [
                'plate' => strtoupper(trim($_POST['plate'] ?? '')),
                'bike' => trim($_POST['bike'] ?? ''),
                'service' => $_POST['service'] ?? '',
                'date' => $_POST['date'] ?? '',
                'time' => $_POST['time'] ?? '',
                'note' => trim($_POST['note'] ?? '')
            ];

            $date = DateTime::createFromFormat('Y-m-d', $old['date'], $tz);
            $dateValid = $date && $date->format('Y-m-d') === $old['date'];

            if (!preg_match('/^[0-9]{2}[A-Z0-9][ \-]?[A-Z0-9 .\-]{3,10}$/', $old['plate'])) {
                $error = "Biển số xe chưa đúng định dạng (ví dụ 59-X1 123.45).";
            } elseif ($this->length($old['bike']) < 2 || $this->length($old['bike']) > 80) {
                $error = "Vui lòng nhập loại xe (ví dụ Wave Alpha 110).";
            } elseif (trim((string)$old['service']) === '' || !$this->model->serviceExists($old['service'])) {
                $error = "Vui lòng chọn một dịch vụ.";
            } elseif (!$dateValid) {
                $error = "Vui lòng chọn ngày hẹn.";
            } elseif ($date < $today || $date > $maxDate) {
                $error = "Chỉ nhận đặt lịch từ hôm nay đến 30 ngày tới.";
            } elseif ($date->format('w') === '0') {
                $error = "Gara nghỉ Chủ nhật. Vui lòng chọn ngày khác.";
            } elseif (!in_array($old['time'], self::SLOTS, true)) {
                $error = "Vui lòng chọn giờ hẹn.";
            } elseif ($this->length($old['note']) > 255) {
                $error = "Ghi chú tối đa 255 ký tự.";
            } elseif ($old['date'] === $today->format('Y-m-d') && $old['time'] <= (new DateTime('now', $tz))->format('H:i')) {
                $error = "Khung giờ này đã qua. Vui lòng chọn giờ muộn hơn.";
            } elseif ($this->model->countBookingsAtSlot($old['date'], $old['time']) >= self::SLOT_CAPACITY) {
                $error = "Khung giờ này đã đủ chỗ. Vui lòng chọn giờ khác.";
            } else {
                try {
                    $this->model->createBooking(
                        $customer['id'],
                        $old['plate'],
                        $old['bike'],
                        $old['service'],
                        $old['date'],
                        $old['time'],
                        $old['note']
                    );

                    $this->flash("Đã gửi lịch hẹn. Gara sẽ xác nhận với bạn qua số điện thoại.");
                    $this->redirect("user/history");
                } catch (PDOException $e) {
                    error_log("booking: " . $e->getMessage());
                    $error = "Không thể lưu lịch hẹn lúc này. Vui lòng thử lại sau.";
                }
            }
        }

        $this->render("user/booking", [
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

    // ===== LỊCH SỬ =====

    public function history()
    {
        $customer = $this->requireCustomer("user/history");

        $this->render("user/history", [
            'title' => 'Xe của tôi',
            'page' => 'history',
            'repairs' => $this->model->getRepairs($customer['id']),
            'bookings' => $this->model->getBookings($customer['id']),
            'steps' => ['Chờ kiểm tra', 'Đang sửa chữa', 'Chờ lấy xe', 'Hoàn thành']
        ]);
    }

    // ===== HÀM DÙNG CHUNG =====

    private function customer()
    {
        return $_SESSION['customer'] ?? null;
    }

    private function requireCustomer($next)
    {
        $customer = $this->customer();

        if (!$customer) {
            $this->flash("Vui lòng đăng nhập để tiếp tục.");
            $this->redirect("user/login&next=" . $next);
        }

        return $customer;
    }

    private function startSession($id, $name)
    {
        session_regenerate_id(true);

        $_SESSION['customer'] = [
            'id' => (string)$id,
            'name' => $name
        ];
    }

    private function length($value)
    {
        // Không phụ thuộc extension mbstring để tránh lỗi trên một số bản PHP/XAMPP.
        if (function_exists('mb_strlen')) return mb_strlen($value, 'UTF-8');
        preg_match_all('/./us', (string)$value, $matches);
        return count($matches[0]);
    }

    private function cleanPhone($value)
    {
        return preg_replace('/[\s.\-]/', '', trim($value));
    }

    private function checkCsrf()
    {
        $token = $_POST['csrf_token'] ?? '';

        if (
            empty($_SESSION['csrf_token']) ||
            !hash_equals($_SESSION['csrf_token'], $token)
        ) {
            http_response_code(419);
            die("Phiên làm việc đã hết hạn hoặc yêu cầu không hợp lệ. Vui lòng tải lại trang rồi thử lại.");
        }
    }

    private function flash($message)
    {
        $_SESSION['flash'] = $message;
    }

    private function redirect($url)
    {
        header("Location: index.php?url=" . $url);
        exit;
    }

    private function render($view, $data = [])
    {
        $viewFile = __DIR__ . "/../views/" . $view . ".php";
        $layoutFile = __DIR__ . "/../views/layouts/user.php";

        if (!file_exists($viewFile)) {
            die("Không tìm thấy giao diện: " . $viewFile);
        }

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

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
