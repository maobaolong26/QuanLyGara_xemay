
<section class="section booking-section">
    <div class="wrap">

        <div class="form-card form-wide booking-card">

            <div class="booking-heading">
                <span class="booking-label">GARAGE RACING</span>
                <h1>Đặt lịch sửa xe</h1>
                <p class="form-sub">
                    Chọn dịch vụ bạn cần. Bạn có thể chọn nhiều dịch vụ
                    trong cùng một lịch hẹn.
                </p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert-error" role="alert">
                    <?= e($error) ?>
                </div>
            <?php endif; ?>

            <?php if (empty($services)): ?>

                <p class="empty">
                    Chưa có dịch vụ nào để đặt. Vui lòng quay lại sau.
                </p>

            <?php else: ?>

                <?php
                $selectedServices = $old['services'] ?? [];

                if (!is_array($selectedServices)) {
                    $selectedServices = [];
                }

                $selectedServices = array_map(
                    'strval',
                    $selectedServices
                );
                ?>

                <form
                    method="POST"
                    action="index.php?url=user/booking"
                    id="bookingForm"
                >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e($csrf) ?>"
                    >

                    <!-- THÔNG TIN XE -->
                    <div class="booking-group">

                        <div class="booking-group-title">
                            <span class="booking-step">01</span>
                            <div>
                                <h3>Thông tin xe</h3>
                                <p>Nhập thông tin xe cần sửa chữa.</p>
                            </div>
                        </div>

                        <div class="field-row">

                            <div class="field">
                                <label for="plate">
                                    Biển số xe
                                </label>

                                <input
                                    id="plate"
                                    type="text"
                                    name="plate"
                                    value="<?= e($old['plate']) ?>"
                                    required
                                    maxlength="15"
                                    placeholder="59-X1 123.45"
                                    autocapitalize="characters"
                                >
                            </div>

                            <div class="field">
                                <label for="bike">
                                    Loại xe
                                </label>

                                <input
                                    id="bike"
                                    type="text"
                                    name="bike"
                                    value="<?= e($old['bike']) ?>"
                                    required
                                    maxlength="80"
                                    placeholder="Wave Alpha 110"
                                >
                            </div>

                        </div>

                    </div>

                    <!-- CHỌN DỊCH VỤ -->
                    <div class="booking-group">

                        <div class="booking-group-title">
                            <span class="booking-step">02</span>

                            <div>
                                <h3>Chọn dịch vụ</h3>
                                <p>
                                    Có thể chọn nhiều dịch vụ trong một lần đặt lịch.
                                </p>
                            </div>
                        </div>

                        <div class="service-selection">

                            <div class="service-selection-header">
                                <span>DANH SÁCH DỊCH VỤ</span>

                                <span class="service-selected-count">
                                    Đã chọn:
                                    <strong id="selectedCount">0</strong>
                                </span>
                            </div>

                            <div class="service-checkbox-grid">

                                <?php foreach ($services as $s): ?>

                                    <?php
                                    $serviceId = (string)$s['MaDichVu'];

                                    $isSelected = in_array(
                                        $serviceId,
                                        $selectedServices,
                                        true
                                    );
                                    ?>

                                    <label class="service-option">

                                        <input
                                            type="checkbox"
                                            name="services[]"
                                            value="<?= e($serviceId) ?>"
                                            <?= $isSelected ? 'checked' : '' ?>
                                        >

                                        <span class="service-checkmark">
                                            <span>✓</span>
                                        </span>

                                        <span class="service-option-content">

                                            <span class="service-option-name">
                                                <?= e($s['TenDichVu']) ?>
                                            </span>

                                            <span class="service-option-price">
                                                Từ
                                                <?= number_format(
                                                    (int)$s['GiaTu'],
                                                    0,
                                                    ',',
                                                    '.'
                                                ) ?> đ
                                            </span>

                                        </span>

                                    </label>

                                <?php endforeach; ?>

                            </div>

                            <div class="service-selection-note">
                                <span class="service-note-icon">i</span>
                                Bạn có thể chọn một hoặc nhiều dịch vụ.
                            </div>

                        </div>

                    </div>

                    <!-- THỜI GIAN ĐẶT LỊCH -->
                    <div class="booking-group">

                        <div class="booking-group-title">
                            <span class="booking-step">03</span>

                            <div>
                                <h3>Thời gian hẹn</h3>
                                <p>Chọn ngày và khung giờ phù hợp.</p>
                            </div>
                        </div>

                        <div class="field-row">

                            <div class="field">
                                <label for="date">
                                    Ngày hẹn
                                </label>

                                <input
                                    id="date"
                                    type="date"
                                    name="date"
                                    value="<?= e($old['date']) ?>"
                                    min="<?= e($minDate) ?>"
                                    max="<?= e($maxDate) ?>"
                                    required
                                >
                            </div>

                            <div class="field">
                                <label for="time">
                                    Giờ hẹn
                                </label>

                                <select
                                    id="time"
                                    name="time"
                                    required
                                >

                                    <option value="">
                                        Chọn giờ
                                    </option>

                                    <?php foreach ($slots as $t): ?>

                                        <option
                                            value="<?= e($t) ?>"
                                            <?= $old['time'] === $t
                                                ? 'selected' : '' ?>
                                        >
                                            <?= e($t) ?>
                                        </option>

                                    <?php endforeach; ?>

                                </select>
                            </div>

                        </div>

                    </div>

                    <!-- GHI CHÚ -->
                    <div class="booking-group">

                        <div class="booking-group-title">
                            <span class="booking-step">04</span>

                            <div>
                                <h3>Tình trạng xe</h3>
                                <p>Mô tả vấn đề xe đang gặp phải.</p>
                            </div>
                        </div>

                        <div class="field">

                            <label for="note">
                                Ghi chú (không bắt buộc)
                            </label>

                            <textarea
                                id="note"
                                name="note"
                                rows="3"
                                maxlength="255"
                                placeholder="Ví dụ: xe khó nổ máy, phanh sau phát ra tiếng kêu..."
                            ><?= e($old['note']) ?></textarea>

                        </div>

                    </div>

                    <!-- NÚT ĐẶT LỊCH -->
                    <div class="booking-submit">

                        <p>
                            Vui lòng kiểm tra thông tin trước khi gửi lịch hẹn.
                        </p>

                        <button
                            type="submit"
                            class="btn btn-red booking-submit-btn"
                        >
                            GỬI LỊCH HẸN
                        </button>

                    </div>

                </form>

            <?php endif; ?>

        </div>

    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const checkboxes = document.querySelectorAll(
        '.service-option input[type="checkbox"]'
    );

    const countElement = document.getElementById('selectedCount');

    const form = document.getElementById('bookingForm');

    function updateSelectedCount() {

        let count = 0;

        checkboxes.forEach(function (checkbox) {

            const option = checkbox.closest('.service-option');

            if (checkbox.checked) {
                count++;
                option.classList.add('selected');
            } else {
                option.classList.remove('selected');
            }

        });

        if (countElement) {
            countElement.textContent = count;
        }
    }

    checkboxes.forEach(function (checkbox) {
        checkbox.addEventListener('change', updateSelectedCount);
    });

    updateSelectedCount();

    if (form) {

        form.addEventListener('submit', function (event) {

            const selected = document.querySelectorAll(
                '.service-option input[type="checkbox"]:checked'
            );

            if (selected.length === 0) {

                event.preventDefault();

                alert('Vui lòng chọn ít nhất một dịch vụ.');

                document.querySelector('.service-selection')
                    .scrollIntoView({
                        behavior: 'smooth',
                        block: 'center'
                    });
            }

        });

    }

});
</script>
