document.addEventListener("DOMContentLoaded", function () {

    // Xác nhận trước khi đăng xuất
    const logoutLink = document.querySelector(".logout-link");

    if (logoutLink) {
        logoutLink.addEventListener("click", function (event) {
            const confirmed = confirm("Bạn có chắc chắn muốn đăng xuất?");

            if (!confirmed) {
                event.preventDefault();
            }
        });
    }

    // Xác nhận trước khi cập nhật trạng thái
    const statusForms = document.querySelectorAll(".status-form");

    statusForms.forEach(function (form) {
        form.addEventListener("submit", function (event) {
            const confirmed = confirm(
                "Bạn có chắc chắn muốn cập nhật trạng thái phiếu sửa chữa?"
            );

            if (!confirmed) {
                event.preventDefault();
            }
        });
    });

});