<section class="section">
    <div class="wrap">
        <div class="form-card form-wide">
            <h1>Đặt lịch sửa xe</h1>
            <p class="form-sub">Gara mở cửa thứ Hai đến thứ Bảy. Mỗi khung giờ nhận tối đa vài xe để thợ làm kỹ.</p>

            <?php if (!empty($error)): ?>
                <div class="alert-error" role="alert"><?= e($error) ?></div>
            <?php endif; ?>

            <?php if (empty($services)): ?>
                <p class="empty">Chưa có dịch vụ nào để đặt. Vui lòng quay lại sau.</p>
            <?php else: ?>
                <form method="POST" action="index.php?url=user/booking">
                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">

                    <div class="field-row">
                        <div class="field">
                            <label for="plate">Biển số xe</label>
                            <input id="plate" type="text" name="plate" value="<?= e($old['plate']) ?>" required maxlength="15" placeholder="59-X1 123.45" autocapitalize="characters">
                        </div>
                        <div class="field">
                            <label for="bike">Loại xe</label>
                            <input id="bike" type="text" name="bike" value="<?= e($old['bike']) ?>" required maxlength="80" placeholder="Wave Alpha 110">
                        </div>
                    </div>

                    <div class="field">
                        <label for="service">Dịch vụ</label>
                        <select id="service" name="service" required>
                            <option value="">Chọn dịch vụ</option>
                            <?php foreach ($services as $s): ?>
                                <option value="<?= e($s['MaDichVu']) ?>" <?= (string)$old['service'] === (string)$s['MaDichVu'] ? 'selected' : '' ?>>
                                    <?= e($s['TenDichVu']) ?> (từ <?= number_format((int)$s['GiaTu'], 0, ',', '.') ?> đ)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field-row">
                        <div class="field">
                            <label for="date">Ngày hẹn</label>
                            <input id="date" type="date" name="date" value="<?= e($old['date']) ?>" min="<?= e($minDate) ?>" max="<?= e($maxDate) ?>" required>
                        </div>
                        <div class="field">
                            <label for="time">Giờ hẹn</label>
                            <select id="time" name="time" required>
                                <option value="">Chọn giờ</option>
                                <?php foreach ($slots as $t): ?>
                                    <option value="<?= e($t) ?>" <?= $old['time'] === $t ? 'selected' : '' ?>><?= e($t) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="field">
                        <label for="note">Tình trạng xe (không bắt buộc)</label>
                        <textarea id="note" name="note" rows="3" maxlength="255" placeholder="Ví dụ: xe khó nổ máy vào buổi sáng, phanh sau kêu"><?= e($old['note']) ?></textarea>
                    </div>

                    <button type="submit" class="btn btn-red">Gửi lịch hẹn</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</section>
