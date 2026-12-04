<?php

session_start();

define('BASE_PATH', __DIR__);

$url = $_GET['url'] ?? 'user/home';

$url = trim($url, '/');

$area = explode('/', $url)[0];

// ===== KHU VỰC ADMIN (Long) =====
if ($area === 'admin') {

    require_once BASE_PATH . "/app/controllers/AdminController.php";

    $adminController = new AdminController();

    switch ($url) {

        case 'admin/login':
            $adminController->login();
            break;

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

        // Trang làm việc của thợ
        case 'admin/mechanicDashboard':
            $adminController->mechanicDashboard();
            break;

        case 'admin/updateStatus':
            $adminController->updateStatus();
            break;

        case 'admin/confirmBooking':
            $adminController->confirmBooking();
            break;

        case 'admin/receiveBooking':
            $adminController->receiveBooking();
            break;

        case 'admin/logout':
            $adminController->logout();
            break;
        

        default:
            http_response_code(404);
            echo "404 - Không tìm thấy trang.";
            break;
    }

    exit;
}

// ===== KHU VỰC KHÁCH HÀNG (User) =====
if ($area === 'user') {

    require_once BASE_PATH . "/app/controllers/UserController.php";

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

        case 'user/booking':
            $userController->booking();
            break;

        case 'user/history':
            $userController->history();
            break;

        default:
            http_response_code(404);
            echo "404 - Không tìm thấy trang.";
            break;
    }

    exit;
}

http_response_code(404);
echo "404 - Không tìm thấy trang.";
