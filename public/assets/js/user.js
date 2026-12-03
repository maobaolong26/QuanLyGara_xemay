document.addEventListener("DOMContentLoaded", function () {

    // Xác nhận trước khi đăng xuất
    const logoutLink = document.querySelector(".logout-link");

    if (logoutLink) {
        logoutLink.addEventListener("click", function (event) {
            if (!confirm("Bạn có chắc chắn muốn đăng xuất?")) {
                event.preventDefault();
            }
        });
    }

    // Chống bấm gửi form nhiều lần
    document.querySelectorAll("main form").forEach(function (form) {
        form.addEventListener("submit", function () {
            const button = form.querySelector("button[type=submit]");

            if (button) {
                button.disabled = true;
            }
        });
    });

});
