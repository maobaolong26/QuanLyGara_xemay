
<?php

session_start();

define('BASE_PATH', __DIR__);

$url = $_GET['url'] ?? 'user/home';
$url = trim($url, '/');

$area = explode('/', $url)[0];

// =====================================================
// KHU VỰC ADMIN
// =====================================================

if ($area === 'admin') {

    require_once BASE_PATH . '/app/controllers/AdminController.php';

    $adminController = new AdminController();

    switch ($url) {

        // Đăng nhập
        case 'admin/login':
            $adminController->login();
            
            break;

        // Dashboard quản lý / lễ tân
        case 'admin/dashboard':
            $adminController->dashboard();
            break;

        // Quản lý nhân viên
        case 'admin/staff':
            $adminController->staff();
            break;

        // Thêm nhân viên
        case 'admin/createStaff':
            $adminController->createStaff();
            break;

        // Thay đổi chức vụ
        case 'admin/updateStaffRole':
            $adminController->updateStaffRole();
            break;

        // Khóa / mở khóa tài khoản
        case 'admin/toggleStaffStatus':
            $adminController->toggleStaffStatus();
            break;

        // Dashboard thợ sửa xe
        case 'admin/mechanicDashboard':
            $adminController->mechanicDashboard();
            break;

        // Cập nhật trạng thái sửa chữa
        case 'admin/updateStatus':
            $adminController->updateStatus();
            break;

        // PHÂN CÔNG / ĐỔI THỢ SỬA XE
        case 'admin/assignMechanic':
            $adminController->assignMechanic();
            break;

        // Xác nhận lịch hẹn
        case 'admin/confirmBooking':
            $adminController->confirmBooking();
            break;

        // Tiếp nhận xe
        case 'admin/receiveBooking':
            $adminController->receiveBooking();
            break;

        // Tạo hóa đơn sửa chữa
        case 'admin/createInvoice':
            $adminController->createInvoice();
            break;

        // Xác nhận thanh toán
        case 'admin/confirmInvoicePayment':
            $adminController->confirmInvoicePayment();
            break;

        // Đăng xuất
        case 'admin/logout':
            $adminController->logout();
            break;

        default:
            http_response_code(404);
            echo '404 - Không tìm thấy trang.';
            break;
    }

    exit;
}

// =====================================================
// KHU VỰC KHÁCH HÀNG
// =====================================================

if ($area === 'user') {

    require_once BASE_PATH . '/app/controllers/UserController.php';

    $userController = new UserController();

    switch ($url) {

        case 'user/home':
            $userController->home();
            break;

        case 'user/services':
            $userController->services();
            break;

        case 'user/register':
            $userController->register();
            break;

        case 'user/login':
            $userController->login();
            break;

        case 'user/logout':
            $userController->logout();
            break;

        // Đặt lịch sửa chữa
        case 'user/booking':
            $userController->booking();
            break;

        // Lịch sử sửa chữa và hóa đơn
        case 'user/history':
            $userController->history();
            break;

        // Gửi yêu cầu thanh toán
        case 'user/requestPayment':
            $userController->requestPayment();
            break;

        default:
            http_response_code(404);
            echo '404 - Không tìm thấy trang.';
            break;
    }

    exit;
}

// =====================================================
// KHÔNG TÌM THẤY KHU VỰC
// =====================================================

http_response_code(404);
echo '404 - Không tìm thấy trang.';
