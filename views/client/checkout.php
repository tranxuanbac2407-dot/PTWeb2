<?php
/**
 * views/checkout.php
 * Giao diện đặt hàng và thanh toán SPORTIX.
 */

$cart = $cart ?? [];
$currentUser = $_SESSION['user'] ?? null;

$subtotal = 0;
foreach ($cart as $item) {
    $subtotal += ((float) ($item['price'] ?? 0)) * ((int) ($item['quantity'] ?? 1));
}

$freeShippingThreshold = get_free_shipping_threshold();
$shippingFee = calculate_shipping_fee($subtotal);
$totalAmount = $subtotal + $shippingFee;

$flashError = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_error']);

$checkoutFormData = $_SESSION['checkout_form_data'] ?? [];
unset($_SESSION['checkout_form_data']);
if (!is_array($checkoutFormData)) {
    $checkoutFormData = [];
}

$addressSnapshot     = $addressSnapshot ?? null;
$addressDataAvailable = is_array($addressSnapshot) && !empty($addressSnapshot['provinces']);
$addressStale         = $addressDataAvailable && !empty($addressSnapshot['stale']);

// Tự động điền dữ liệu nếu khách hàng đã đăng nhập
$defaultName    = $currentUser['fullname'] ?? $currentUser['username'] ?? '';
$defaultPhone   = $currentUser['phone'] ?? '';
$defaultAddress = $currentUser['address'] ?? '';

$oldValue = function ($key, $fallback = '') use ($checkoutFormData) {
    if (array_key_exists($key, $checkoutFormData)) {
        return (string) $checkoutFormData[$key];
    }
    if (isset($_POST[$key])) {
        return (string) $_POST[$key];
    }

    return (string) $fallback;
};

$receiverValue = $oldValue('receiver_name', $defaultName);
$phoneValue    = $oldValue('phone', $defaultPhone);
$detailValue   = $oldValue('address_detail', $defaultAddress);
$provinceValue = $oldValue('province_code');
$wardValue     = $oldValue('ward_code');
$provinceLabel = $oldValue('province_label');
$wardLabel     = $oldValue('ward_label');
$manualValue   = $oldValue('manual_address');
$noteValue     = $oldValue('note');
$paymentValue  = $oldValue('payment_method', 'cod');

$addressManualAllowed = !empty($addressManualAllowed);
$showManualBlock = $addressManualAllowed || !$addressDataAvailable;
$showStructuredBlock = !$showManualBlock;
$addressMode = $oldValue('address_mode', $showManualBlock ? 'manual' : 'structured');
?>

<div class="checkout-page py-4">
    <div class="container">

        <!-- Breadcrumbs -->
        <nav class="sx-breadcrumb mb-4" aria-label="Đường dẫn trang">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>">Trang chủ</a></li>
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>?action=cart">Giỏ hàng</a></li>
                <li class="breadcrumb-item active" aria-current="page">Thanh toán &amp; Đặt hàng</li>
            </ol>
        </nav>

        <?php if (!empty($flashError)): ?>
            <div class="alert alert-danger d-flex align-items-center mb-4" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i>
                <div><?= htmlspecialchars($flashError, ENT_QUOTES, 'UTF-8') ?></div>
            </div>
        <?php endif; ?>

        <div class="checkout-header mb-4">
            <h1 class="fs-2 fw-bold mb-1">
                <i class="bi bi-credit-card-2-front text-accent me-2"></i>Thanh toán &amp; Đặt hàng
            </h1>
            <p class="text-muted mb-0 small">Vui lòng kiểm tra kỹ thông tin nhận hàng trước khi xác nhận đơn</p>
        </div>

        <form action="<?= BASE_URL ?>?action=place-order" method="post" id="checkout-form">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? '', ENT_QUOTES, 'UTF-8') ?>">

            <div class="row g-4">

                <!-- Cột trái: Thông tin nhận hàng & Phương thức thanh toán -->
                <div class="col-12 col-lg-7">
                    <!-- Khối thông tin người nhận -->
                    <div class="sx-card p-4 mb-4">
                        <h2 class="fs-5 fw-bold mb-3 pb-2 border-bottom d-flex align-items-center">
                            <i class="bi bi-geo-alt-fill text-accent me-2"></i>1. Thông tin giao hàng
                        </h2>

                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label for="receiver_name" class="form-label fw-semibold">Họ và tên người nhận <span class="text-danger">*</span></label>
                                <input type="text"
                                       class="form-control"
                                       id="receiver_name"
                                       name="receiver_name"
                                       placeholder="Ví dụ: Nguyễn Văn An"
                                        value="<?= htmlspecialchars($receiverValue, ENT_QUOTES, 'UTF-8') ?>"
                                       required>
                            </div>

                            <div class="col-12 col-md-6">
                                <label for="phone" class="form-label fw-semibold">Số điện thoại nhận hàng <span class="text-danger">*</span></label>
                                <input type="tel"
                                       class="form-control"
                                       id="phone"
                                       name="phone"
                                       placeholder="Ví dụ: 0912345678"
                                       pattern="[0-9]{10}"
                                       minlength="10"
                                       maxlength="10"
                                       inputmode="numeric"
                                       title="Số điện thoại phải có đúng 10 chữ số, không chứa chữ cái, khoảng trắng hoặc ký tự đặc biệt."
                                        value="<?= htmlspecialchars($phoneValue, ENT_QUOTES, 'UTF-8') ?>"
                                       required>
                                <div class="form-text">Nhập đúng 10 chữ số (có thể bắt đầu bằng 0) để shipper liên hệ giao hàng.</div>
                            </div>

                            <input type="hidden" name="address_mode" id="address_mode" value="<?= htmlspecialchars($addressMode, ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="province_label" id="province_label" value="<?= htmlspecialchars($provinceLabel, ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="ward_label" id="ward_label" value="<?= htmlspecialchars($wardLabel, ENT_QUOTES, 'UTF-8') ?>">

                            <div id="address-structured-block" class="col-12 <?= $showStructuredBlock ? '' : 'd-none' ?>">
                                <div class="row g-3">
                                    <div class="col-12">
                                        <label for="address_detail" class="form-label fw-semibold">Số nhà, tên đường, ngõ... <span class="text-danger">*</span></label>
                                        <input type="text"
                                               class="form-control"
                                               id="address_detail"
                                               name="address_detail"
                                               placeholder="Ví dụ: 12 Nguyễn Du, ngõ 5"
                                               value="<?= htmlspecialchars($detailValue, ENT_QUOTES, 'UTF-8') ?>">
                                        <div class="form-text">Nhập số nhà, tên đường hoặc mô tả cụ thể để shipper dễ tìm.</div>
                                    </div>

                                    <div class="col-12 col-md-6">
                                        <label for="province_code" class="form-label fw-semibold">Tỉnh/Thành phố <span class="text-danger">*</span></label>
                                        <select class="form-select" id="province_code" name="province_code">
                                            <option value="">-- Chọn Tỉnh/Thành phố --</option>
                                            <?php if ($addressDataAvailable): ?>
                                                <?php foreach ($addressSnapshot['provinces'] as $province): ?>
                                                    <?php $code = (string) ($province['code'] ?? ''); ?>
                                                    <option value="<?= htmlspecialchars($code, ENT_QUOTES, 'UTF-8') ?>" <?= $code === $provinceValue ? 'selected' : '' ?>><?= htmlspecialchars((string) ($province['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></option>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </select>
                                    </div>

                                    <div class="col-12 col-md-6">
                                        <label for="ward_code" class="form-label fw-semibold">Xã/Phường <span class="text-danger">*</span></label>
                                        <select class="form-select" id="ward_code" name="ward_code" disabled>
                                            <option value="">-- Chọn Xã/Phường --</option>
                                            <?php if ($addressDataAvailable && $wardValue !== ''): ?>
                                                <?php foreach ($addressSnapshot['wards_by_province'][$provinceValue] ?? [] as $ward): ?>
                                                    <?php $code = (string) ($ward['code'] ?? ''); ?>
                                                    <option value="<?= htmlspecialchars($code, ENT_QUOTES, 'UTF-8') ?>" <?= $code === $wardValue ? 'selected' : '' ?>><?= htmlspecialchars((string) ($ward['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></option>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </select>
                                        <div id="address-loading" class="form-text d-none">Đang tải danh sách Xã/Phường...</div>
                                    </div>
                                </div>

                                <?php if ($addressStale): ?>
                                    <div class="alert alert-warning small mt-3 mb-0">Dữ liệu hành chính đang dùng bản lưu trước đó do API tạm thời không truy cập được.</div>
                                <?php endif; ?>
                            </div>

                            <div id="address-manual-block" class="col-12 <?= $showManualBlock ? '' : 'd-none' ?>">
                                <?php if ($showManualBlock): ?>
                                    <div class="alert alert-warning small mb-2 address-fallback-message" role="alert">
                                        <?php if ($addressDataAvailable): ?>
                                            Thông tin địa chỉ đã nhập ở chế độ thủ công vẫn được giữ lại. Vui lòng kiểm tra và gửi lại đơn hàng.
                                        <?php else: ?>
                                            Không tải được danh sách Tỉnh/Thành phố và Xã/Phường. Vui lòng nhập đầy đủ địa chỉ giao hàng bên dưới để tiếp tục đặt hàng.
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                                <label for="manual_address" class="form-label fw-semibold">Địa chỉ giao hàng đầy đủ <span class="text-danger">*</span></label>
                                <textarea class="form-control"
                                          id="manual_address"
                                          name="manual_address"
                                          rows="3"
                                          placeholder="Ví dụ: 12 Nguyễn Du, Phường Bàn Cờ, Thành phố Hồ Chí Minh"><?= htmlspecialchars($manualValue, ENT_QUOTES, 'UTF-8') ?></textarea>
                                <div class="form-text">Nhập số nhà/tên đường, Xã/Phường và Tỉnh/Thành phố. Đơn hàng vẫn được ghi nhận bình thường.</div>
                            </div>

                            <div class="col-12">
                                <label for="note" class="form-label fw-semibold">Ghi chú đơn hàng (tùy chọn)</label>
                                <input type="text"
                                       class="form-control"
                                       id="note"
                                       name="note"
                                       placeholder="Ví dụ: Giao vào giờ hành chính, gọi trước khi đến..."
                                        value="<?= htmlspecialchars($noteValue, ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                        </div>
                    </div>

                    <!-- Khối phương thức thanh toán -->
                    <div class="sx-card p-4">
                        <h2 class="fs-5 fw-bold mb-3 pb-2 border-bottom d-flex align-items-center">
                            <i class="bi bi-wallet2 text-accent me-2"></i>2. Phương thức thanh toán
                        </h2>

                        <div class="payment-methods-list d-flex flex-column gap-3">
                            <!-- COD -->
                            <label class="payment-method-item d-flex align-items-center p-3 border rounded-3 cursor-pointer">
                                <input type="radio" name="payment_method" value="cod" class="form-check-input me-3" <?= $paymentValue === 'cod' ? 'checked' : '' ?>>
                                <div class="flex-grow-1">
                                    <div class="fw-bold d-flex align-items-center gap-2">
                                        <i class="bi bi-cash-coin text-success fs-5"></i>
                                        Thanh toán khi nhận hàng (COD)
                                    </div>
                                    <div class="small text-muted mt-1">Quý khách nhận hàng, kiểm tra sản phẩm rồi thanh toán tiền mặt cho nhân viên giao hàng.</div>
                                </div>
                            </label>

                            <!-- Chuyển khoản ngân hàng -->
                            <label class="payment-method-item d-flex align-items-start p-3 border rounded-3 cursor-pointer">
                                <input type="radio" name="payment_method" value="banking" class="form-check-input me-3 mt-1" <?= $paymentValue === 'banking' ? 'checked' : '' ?>>
                                <div class="flex-grow-1">
                                    <div class="fw-bold d-flex align-items-center justify-content-between flex-wrap gap-1">
                                        <span class="d-flex align-items-center gap-2">
                                            <i class="bi bi-qr-code-scan text-primary fs-5"></i>
                                            Chuyển khoản ngân hàng (Mã VietQR 24/7)
                                        </span>
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Khuyên dùng</span>
                                    </div>
                                    <div class="small text-muted mt-1">Quét mã VietQR trên App Ngân hàng (MB, VCB, Techcombank,...) tự động điền chính xác số tiền và mã đơn hàng.</div>
                                </div>
                            </label>

                            <!-- MoMo -->
                            <label class="payment-method-item d-flex align-items-center p-3 border rounded-3 cursor-pointer">
                                <input type="radio" name="payment_method" value="momo" class="form-check-input me-3" <?= $paymentValue === 'momo' ? 'checked' : '' ?>>
                                <div class="flex-grow-1">
                                    <div class="fw-bold d-flex align-items-center gap-2">
                                        <i class="bi bi-phone text-danger fs-5"></i>
                                        Ví điện tử MoMo
                                    </div>
                                    <div class="small text-muted mt-1">Thanh toán an toàn, tức thì qua ứng dụng ví MoMo.</div>
                                </div>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Cột phải: Tóm tắt đơn hàng & Nút đặt hàng -->
                <div class="col-12 col-lg-5">
                    <div class="order-summary-card sx-card p-4 position-sticky" style="top: 20px;">
                        <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                            <h2 class="fs-5 fw-bold mb-0">Đơn hàng của bạn</h2>
                            <a href="<?= BASE_URL ?>?action=cart" class="small text-decoration-none text-primary">
                                <i class="bi bi-pencil-square me-1"></i>Sửa giỏ hàng
                            </a>
                        </div>

                        <!-- Danh sách món hàng thu gọn -->
                        <div class="checkout-items-list mb-3" style="max-height: 280px; overflow-y: auto;">
                            <?php foreach ($cart as $item): ?>
                                <?php
                                    $itemPrice    = (float) ($item['price'] ?? 0);
                                    $itemQty      = (int) ($item['quantity'] ?? 1);
                                    $itemSubtotal = $itemPrice * $itemQty;
                                    $itemImage    = (string) ($item['image'] ?? '');
                                    $itemImgSrc   = get_product_image_url($itemImage);
                                ?>
                                <div class="checkout-item d-flex align-items-center gap-3 py-2 border-bottom">
                                    <div style="width: 54px; height: 54px; flex-shrink: 0; border-radius: 8px; overflow: hidden; background: #f8fafc; border: 1px solid #e2e8f0;">
                                        <?php if (!empty($itemImgSrc)): ?>
                                            <img src="<?= htmlspecialchars($itemImgSrc, ENT_QUOTES, 'UTF-8') ?>"
                                                 alt="<?= htmlspecialchars($item['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                 style="width: 100%; height: 100%; object-fit: cover;">
                                        <?php else: ?>
                                            <div class="w-100 h-100 d-flex align-items-center justify-content-center text-muted">
                                                <i class="bi bi-image"></i>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="flex-grow-1 min-w-0">
                                        <div class="text-truncate fw-semibold small text-dark" title="<?= htmlspecialchars($item['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                            <?= htmlspecialchars($item['name'] ?? 'Sản phẩm', ENT_QUOTES, 'UTF-8') ?>
                                        </div>
                                        <div class="d-flex flex-wrap gap-1 mt-1 small text-muted">
                                            <?php if (!empty($item['size'])): ?>
                                                <span class="badge bg-light text-dark border py-0 px-1" style="font-size: 0.72rem;">Size: <?= htmlspecialchars($item['size'], ENT_QUOTES, 'UTF-8') ?></span>
                                            <?php endif; ?>
                                            <?php if (!empty($item['color'])): ?>
                                                <span class="badge bg-light text-dark border py-0 px-1" style="font-size: 0.72rem;">Màu: <?= htmlspecialchars($item['color'], ENT_QUOTES, 'UTF-8') ?></span>
                                            <?php endif; ?>
                                            <span class="text-secondary ms-1" style="font-size: 0.75rem;">x<?= $itemQty ?></span>
                                        </div>
                                    </div>
                                    <div class="text-end fw-bold small text-accent text-nowrap">
                                        <?= number_format($itemSubtotal, 0, ',', '.') ?> đ
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Tính toán chi phí -->
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Tạm tính:</span>
                            <span class="fw-bold"><?= number_format($subtotal, 0, ',', '.') ?> đ</span>
                        </div>

                        <div class="d-flex justify-content-between mb-3 pb-3 border-bottom">
                            <span class="text-muted">Phí giao hàng:</span>
                            <span class="<?= $shippingFee === 0 ? 'text-success fw-bold' : 'fw-semibold' ?>">
                                <?= $shippingFee === 0 ? 'Miễn phí' : number_format($shippingFee, 0, ',', '.') . ' đ' ?>
                            </span>
                        </div>

                        <div class="d-flex justify-content-between align-items-baseline mb-4">
                            <span class="fs-5 fw-bold">Tổng thanh toán:</span>
                            <span class="fs-3 fw-bold text-accent">
                                <?= number_format($totalAmount, 0, ',', '.') ?> đ
                            </span>
                        </div>

                        <button type="submit" id="btn-place-order" class="btn btn-primary btn-lg w-100 py-3 fw-bold shadow-sm d-flex align-items-center justify-content-center">
                            <i class="bi bi-check2-circle me-2 fs-5"></i>
                            <span id="btn-place-order-text">Xác nhận đặt hàng</span>
                        </button>

                        <div class="mt-3 text-center text-muted small">
                            <i class="bi bi-shield-check text-success me-1"></i> Thông tin của bạn được bảo mật tuyệt đối
                        </div>
                    </div>
                </div>

            </div>
        </form>

    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const checkoutForm = document.getElementById('checkout-form');
    const submitBtn = document.getElementById('btn-place-order');
    const btnText = document.getElementById('btn-place-order-text');
    const provinceSelect = document.getElementById('province_code');
    const wardSelect = document.getElementById('ward_code');
    const detailInput = document.getElementById('address_detail');
    const manualInput = document.getElementById('manual_address');
    const modeInput = document.getElementById('address_mode');
    const provinceLabelInput = document.getElementById('province_label');
    const wardLabelInput = document.getElementById('ward_label');
    const structuredBlock = document.getElementById('address-structured-block');
    const manualBlock = document.getElementById('address-manual-block');
    const loadingEl = document.getElementById('address-loading');
    const wardEndpoint = '<?= BASE_URL ?>?action=address-wards';

    function selectedText(select) {
        if (!select || !select.options || select.selectedIndex < 0) {
            return '';
        }

        const text = (select.options[select.selectedIndex].text || '').trim();

        return text.indexOf('--') === 0 ? '' : text;
    }

    function syncLabels() {
        if (provinceLabelInput) {
            provinceLabelInput.value = selectedText(provinceSelect);
        }
        if (wardLabelInput) {
            wardLabelInput.value = selectedText(wardSelect);
        }
    }

    function buildManualAddress() {
        const parts = [];
        const detail = detailInput ? detailInput.value.trim() : '';
        const wardText = selectedText(wardSelect);
        const provinceText = selectedText(provinceSelect);

        if (detail !== '') {
            parts.push(detail);
        }
        if (wardText !== '') {
            parts.push(wardText);
        }
        if (provinceText !== '') {
            parts.push(provinceText);
        }

        return parts.join(', ');
    }

    function showManualMode(message) {
        if (structuredBlock) {
            structuredBlock.classList.add('d-none');
        }
        if (manualBlock) {
            manualBlock.classList.remove('d-none');
            let notice = manualBlock.querySelector('.address-fallback-message');
            if (!notice) {
                notice = document.createElement('div');
                notice.className = 'alert alert-warning small mb-2 address-fallback-message';
                notice.setAttribute('role', 'alert');
                manualBlock.insertBefore(notice, manualBlock.firstChild);
            }
            if (message) {
                notice.textContent = message;
            }
        }
        if (modeInput) {
            modeInput.value = 'manual';
        }
        if (manualInput && manualInput.value.trim() === '') {
            manualInput.value = buildManualAddress();
        }
    }

    function showStructuredMode() {
        if (structuredBlock) {
            structuredBlock.classList.remove('d-none');
        }
        if (manualBlock) {
            manualBlock.classList.add('d-none');
        }
        if (modeInput) {
            modeInput.value = 'structured';
        }
    }

    function resetWardSelect() {
        if (!wardSelect) {
            return;
        }

        wardSelect.innerHTML = '<option value="">-- Chọn Xã/Phường --</option>';
        wardSelect.value = '';
        wardSelect.disabled = true;
        if (wardLabelInput) {
            wardLabelInput.value = '';
        }
    }

    function populateWards(wards) {
        if (!wardSelect) {
            return;
        }

        wardSelect.innerHTML = '<option value="">-- Chọn Xã/Phường --</option>';
        if (Array.isArray(wards)) {
            wards.forEach(function(ward) {
                const option = document.createElement('option');
                option.value = String(ward.code || '');
                option.textContent = String(ward.name || '');
                if (option.value !== '') {
                    wardSelect.appendChild(option);
                }
            });
        }
        wardSelect.disabled = false;
    }

    if (provinceSelect) {
        if (provinceSelect.value !== '' && wardSelect) {
            wardSelect.disabled = false;
        }

        provinceSelect.addEventListener('change', function() {
            syncLabels();
            resetWardSelect();

            const code = provinceSelect.value;
            if (code === '') {
                return;
            }

            if (loadingEl) {
                loadingEl.classList.remove('d-none');
            }

            fetch(wardEndpoint + '&province_code=' + encodeURIComponent(code), {
                method: 'GET',
                credentials: 'same-origin',
                headers: {'Accept': 'application/json'},
                cache: 'no-store'
            })
                .then(function(response) {
                    if (!response.ok) {
                        throw new Error('HTTP ' + response.status);
                    }

                    return response.json();
                })
                .then(function(result) {
                    if (!result || !result.success || !Array.isArray(result.wards)) {
                        throw new Error('invalid payload');
                    }

                    populateWards(result.wards);
                    showStructuredMode();
                })
                .catch(function() {
                    showManualMode('Không tải được danh sách Xã/Phường. Vui lòng nhập địa chỉ giao hàng đầy đủ bên dưới.');
                })
                .finally(function() {
                    if (loadingEl) {
                        loadingEl.classList.add('d-none');
                    }
                });
        });

        syncLabels();
    }

    if (wardSelect) {
        wardSelect.addEventListener('change', syncLabels);
    }

    if (checkoutForm && submitBtn) {
        checkoutForm.addEventListener('submit', function(e) {
            syncLabels();
            if (!checkoutForm.checkValidity()) {
                return;
            }

            submitBtn.disabled = true;
            submitBtn.classList.add('disabled');
            if (btnText) {
                btnText.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Đang tự động tạo đơn hàng...';
            }
        });
    }
});
</script>
