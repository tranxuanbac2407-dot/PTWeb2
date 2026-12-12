<?php

if (!function_exists('cart_session_owner_key')) {
    function cart_session_owner_key($owner)
    {
        if ($owner === 'guest') {
            return 'guest';
        }

        if (is_int($owner)) {
            $userId = $owner;
        } elseif (is_string($owner) && ctype_digit($owner)) {
            $userId = (int) $owner;
        } else {
            return null;
        }

        if ($userId <= 0) {
            return null;
        }

        return (string) $userId;
    }
}

if (!function_exists('cart_session_store_active')) {
    function cart_session_store_active($owner, array $cart)
    {
        if ($owner === 'guest') {
            $_SESSION['guest_cart'] = $cart;
            return;
        }

        if (!isset($_SESSION['user_carts']) || !is_array($_SESSION['user_carts'])) {
            $_SESSION['user_carts'] = [];
        }

        $_SESSION['user_carts'][$owner] = $cart;
    }
}

if (!function_exists('cart_session_switch_owner')) {
    function cart_session_switch_owner($userId = null, $mergeGuestCheckout = false)
    {
        $targetOwner = cart_session_owner_key($userId) ?? 'guest';
        $ownerMarker = cart_session_owner_key($_SESSION['cart_owner_id'] ?? null);
        $currentOwner = $ownerMarker;

        if ($currentOwner === null) {
            $currentUser = $_SESSION['user'] ?? null;
            $currentUserId = is_array($currentUser) && is_scalar($currentUser['id'] ?? null)
                ? (int) $currentUser['id']
                : 0;
            $currentOwner = $currentUserId > 0 ? (string) $currentUserId : 'guest';
        }

        $activeCart = isset($_SESSION['cart']) && is_array($_SESSION['cart'])
            ? $_SESSION['cart']
            : [];
        if ($ownerMarker !== null || !empty($activeCart)) {
            cart_session_store_active($currentOwner, $activeCart);
        }
        $guestCheckoutKeys = [];

        if ($mergeGuestCheckout && $currentOwner === 'guest' && $targetOwner !== 'guest') {
            $rawKeys = $_SESSION['checkout_items'] ?? [];
            if (is_array($rawKeys)) {
                foreach ($rawKeys as $rawKey) {
                    if (is_scalar($rawKey) && array_key_exists((string) $rawKey, $activeCart)) {
                        $guestCheckoutKeys[] = (string) $rawKey;
                    }
                }
            }
        }

        if ($targetOwner === 'guest') {
            $targetCart = $_SESSION['guest_cart'] ?? [];
        } else {
            if (!isset($_SESSION['user_carts']) || !is_array($_SESSION['user_carts'])) {
                $_SESSION['user_carts'] = [];
            }
            $targetCart = $_SESSION['user_carts'][$targetOwner] ?? [];
        }
        if (!is_array($targetCart)) {
            $targetCart = [];
        }

        $mergedKeys = [];
        foreach (array_unique($guestCheckoutKeys) as $key) {
            $guestItem = $activeCart[$key];
            if (!is_array($guestItem)) {
                continue;
            }

            $guestQuantity = (int) ($guestItem['quantity'] ?? 1);
            if ($guestQuantity <= 0) {
                continue;
            }

            if (isset($targetCart[$key]) && is_array($targetCart[$key])) {
                $targetCart[$key]['quantity'] = (int) ($targetCart[$key]['quantity'] ?? 0) + $guestQuantity;
            } else {
                $targetCart[$key] = $guestItem;
            }

            $mergedKeys[] = $key;
            unset($_SESSION['guest_cart'][$key]);
        }

        $_SESSION['cart'] = $targetCart;
        $_SESSION['cart_owner_id'] = $targetOwner;

        if ($currentOwner !== $targetOwner) {
            unset($_SESSION['checkout_items'], $_SESSION['checkout_form_data'], $_SESSION['address_manual_allowed']);

            if ($currentOwner !== 'guest' || $targetOwner === 'guest') {
                unset($_SESSION['buy_now_item']);
            }
        }

        if (!empty($mergedKeys)) {
            $_SESSION['checkout_items'] = $mergedKeys;
        }
    }
}

if (!function_exists('cart_session_activate_current_owner')) {
    function cart_session_activate_current_owner()
    {
        $user = $_SESSION['user'] ?? null;
        $userId = is_array($user) && is_scalar($user['id'] ?? null)
            ? (int) $user['id']
            : 0;

        cart_session_switch_owner($userId > 0 ? $userId : null);
    }
}

if (!function_exists('is_valid_phone')) {
    function is_valid_phone($phone)
    {
        return is_string($phone) && preg_match('/^[0-9]{10}$/', $phone) === 1;
    }
}

if (!function_exists('get_standard_shipping_fee')) {
    function get_standard_shipping_fee()
    {
        return 30000;
    }
}

if (!function_exists('get_free_shipping_threshold')) {
    function get_free_shipping_threshold()
    {
        return 500000;
    }
}

if (!function_exists('calculate_shipping_fee')) {
    function calculate_shipping_fee($subtotal)
    {
        $subtotal = (float) $subtotal;
        if ($subtotal <= 0 || $subtotal >= get_free_shipping_threshold()) {
            return 0;
        }

        return get_standard_shipping_fee();
    }
}

if (!function_exists('product_size_none_value')) {
    function product_size_none_value()
    {
        return 'Không áp dụng';
    }
}

if (!function_exists('normalize_variant_value')) {
    function normalize_variant_value($value)
    {
        $value = trim((string) $value);

        return preg_replace('/\s+/u', ' ', $value);
    }
}

if (!function_exists('parse_product_color_values')) {
    function parse_product_color_values($color)
    {
        $values = [];
        foreach (explode(',', (string) $color) as $item) {
            $item = normalize_variant_value($item);
            if ($item !== '' && !in_array($item, $values, true)) {
                $values[] = $item;
            }
        }

        return $values;
    }
}

if (!function_exists('product_size_config')) {
    function product_size_config($type = null)
    {
        $config = [
            'clothing' => [
                'label'  => 'Quần áo',
                'values' => ['S', 'M', 'L', 'XL', 'XXL'],
            ],
            'shoes' => [
                'label'  => 'Giày dép',
                'values' => array_map('strval', range(36, 45)),
            ],
            'freesize' => [
                'label'  => 'Freesize',
                'values' => ['Freesize'],
            ],
            'none' => [
                'label'  => 'Không áp dụng',
                'values' => [],
            ],
        ];

        if ($type === null) {
            return $config;
        }

        return $config[$type] ?? null;
    }
}

if (!function_exists('parse_product_size_values')) {
    function parse_product_size_values($size)
    {
        $values = [];
        foreach (explode(',', (string) $size) as $item) {
            $item = trim($item);
            if ($item !== '' && $item !== product_size_none_value()) {
                $values[] = $item;
            }
        }

        return $values;
    }
}

if (!function_exists('get_product_size_type')) {
    function get_product_size_type($size)
    {
        $raw = trim((string) $size);
        if ($raw === '' || $raw === product_size_none_value()) {
            return 'none';
        }

        if (strcasecmp($raw, 'Freesize') === 0) {
            return 'freesize';
        }

        $values = parse_product_size_values($raw);
        if (empty($values)) {
            return 'none';
        }

        $allNumeric  = true;
        $allClothing = true;
        foreach ($values as $value) {
            if (preg_match('/^\d{1,3}$/', $value) !== 1) {
                $allNumeric = false;
            }
            if (preg_match('/^(XS|S|M|L|XL|XXL|XXXL)$/i', $value) !== 1) {
                $allClothing = false;
            }
        }

        if ($allNumeric) {
            return 'shoes';
        }
        if ($allClothing) {
            return 'clothing';
        }

        return '';
    }
}

if (!function_exists('normalize_product_size_selection')) {
    function normalize_product_size_selection($type, array $selected, $fallback = '')
    {
        $type = (string) $type;
        if ($type === 'legacy') {
            $raw = trim((string) $fallback);

            return ['value' => $raw !== '' ? $raw : null, 'error' => null];
        }

        $config = product_size_config($type);
        if ($config === null) {
            return ['value' => null, 'error' => 'Loại kích thước không hợp lệ.'];
        }

        if ($type === 'none') {
            return ['value' => product_size_none_value(), 'error' => null];
        }

        if ($type === 'freesize') {
            return ['value' => 'Freesize', 'error' => null];
        }

        $allowed = array_values($config['values']);
        $values  = [];
        foreach ($selected as $item) {
            $item = trim((string) $item);
            if ($item === '') {
                continue;
            }
            if (!in_array($item, $allowed, true)) {
                return ['value' => null, 'error' => 'Kích thước không hợp lệ cho loại đã chọn.'];
            }
            if (!in_array($item, $values, true)) {
                $values[] = $item;
            }
        }

        if (empty($values)) {
            return ['value' => null, 'error' => 'Vui lòng chọn ít nhất một kích thước hợp lệ.'];
        }

        return ['value' => implode(',', $values), 'error' => null];
    }
}

if (!function_exists('debug')) {
    function debug($data)
    {
        echo '<pre>';
        print_r($data);
        die;
    }
}

if (!function_exists('upload_file')) {
    /**
     * Tải tệp lên thư mục uploads của hệ thống.
     * Tự động tạo thư mục con nếu chưa tồn tại và tạo tên file ngẫu nhiên an toàn.
     *
     * @param string $folder Thư mục con trong assets/uploads/ (ví dụ: 'products')
     * @param array  $file   Phần tử từ $_FILES (ví dụ: $_FILES['image'])
     * @return string Đường dẫn tương đối lưu vào CSDL (ví dụ: 'products/171234_ab12.jpg')
     * @throws Exception
     */
    function upload_file($folder, $file)
    {
        if (empty($file) || !isset($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('Tệp tải lên không hợp lệ hoặc đã xảy ra lỗi trong quá trình tải.');
        }

        $folderClean = trim(str_replace(['..', '\\'], '', $folder), '/');
        $targetDir   = PATH_ASSETS_UPLOADS . ($folderClean !== '' ? $folderClean . '/' : '');

        if (!is_dir($targetDir)) {
            if (!mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
                throw new Exception('Không thể tạo thư mục lưu trữ ảnh tải lên.');
            }
        }

        $origName = $file['name'] ?? 'image.jpg';
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

        // Tên file an toàn: timestamp + chuỗi ngẫu nhiên + extension
        $safeName = time() . '_' . bin2hex(random_bytes(4)) . ($ext !== '' ? '.' . $ext : '');
        $targetPath = $targetDir . $safeName;

        if (move_uploaded_file($file['tmp_name'], $targetPath)) {
            return ($folderClean !== '' ? $folderClean . '/' : '') . $safeName;
        }

        throw new Exception('Lưu tệp tải lên vào máy chủ thất bại.');
    }
}

if (!function_exists('delete_upload_file')) {
    /**
     * Xóa an toàn tệp tải lên khỏi thư mục uploads (tránh xóa nhầm file hệ thống).
     * Bỏ qua nếu là URL bên ngoài (http/https) hoặc chuỗi rỗng.
     *
     * @param string|null $relativePath Đường dẫn tương đối lưu trong CSDL
     * @return bool
     */
    function delete_upload_file($relativePath)
    {
        if (empty($relativePath)) {
            return false;
        }

        // Bỏ qua nếu là đường dẫn URL bên ngoài
        if (str_starts_with($relativePath, 'http://') || str_starts_with($relativePath, 'https://')) {
            return false;
        }

        // Ngăn chặn tấn công Path Traversal
        $cleaned = str_replace(['..', '\\'], '', $relativePath);
        $fullPath = PATH_ASSETS_UPLOADS . ltrim($cleaned, '/');

        if (is_file($fullPath) && file_exists($fullPath)) {
            return @unlink($fullPath);
        }

        return false;
    }
}

if (!function_exists('is_valid_image_upload')) {
    /**
     * Kiểm tra tính hợp lệ của tệp hình ảnh tải lên.
     *
     * @param array $file Phần tử trong $_FILES
     * @param string|null &$errorMessage Biến nhận thông báo lỗi nếu không hợp lệ
     * @param int $maxSizeMax Kích thước tối đa theo byte (mặc định 5MB)
     * @return bool
     */
    function is_valid_image_upload($file, &$errorMessage = null, $maxSizeMax = 5242880)
    {
        if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
            return true; // Không chọn file là hợp lệ (form không bắt buộc upload)
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errorMessage = 'Quá trình tải ảnh lên gặp sự cố (mã lỗi: ' . $file['error'] . ').';
            return false;
        }

        if ($file['size'] > $maxSizeMax) {
            $errorMessage = 'Dung lượng ảnh vượt quá giới hạn cho phép (tối đa 5MB).';
            return false;
        }

        $allowedExts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $ext = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));

        if (!in_array($ext, $allowedExts, true)) {
            $errorMessage = 'Định dạng tệp không được hỗ trợ. Vui lòng chọn ảnh JPG, PNG, WEBP hoặc GIF.';
            return false;
        }

        // Kiểm tra loại MIME thực tế của tệp
        if (!empty($file['tmp_name']) && is_file($file['tmp_name'])) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
                $mime = finfo_file($finfo, $file['tmp_name']);
                finfo_close($finfo);

                $allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                if (!in_array($mime, $allowedMimes, true)) {
                    $errorMessage = 'Nội dung tệp không phải là hình ảnh hợp lệ.';
                    return false;
                }
            }
        }

        return true;
    }
}

if (!function_exists('get_product_image_url')) {
    /**
     * Chuẩn hóa đường dẫn hiển thị ảnh sản phẩm.
     * Hỗ trợ cả URL ngoài (Unsplash, CDN) và tệp upload nội bộ.
     *
     * @param string|null $image
     * @return string
     */
    function get_product_image_url($image)
    {
        if (empty($image)) {
            return '';
        }

        if (str_starts_with($image, 'http://') || str_starts_with($image, 'https://')) {
            return $image;
        }

        return BASE_ASSETS_UPLOADS . ltrim($image, '/');
    }
}

if (!function_exists('get_vietqr_url')) {
    /**
     * Tạo đường dẫn ảnh mã VietQR tự động theo chuẩn Napas 24/7.
     * Sử dụng dịch vụ VietQR API mở giúp khách hàng quét mã chuyển tiền chính xác.
     *
     * @param int|float   $amount  Số tiền cần thanh toán
     * @param string      $memo    Nội dung chuyển khoản (VD: SPORTIX DH12)
     * @param string|null $bank    Mã ngân hàng (VD: MB, VCB)
     * @param string|null $account Số tài khoản thụ hưởng
     * @param string|null $name    Tên chủ tài khoản
     * @param string      $template Giao diện QR (compact2, compact, qr_only, print)
     * @return string
     */
    function get_vietqr_url($amount, $memo = '', $bank = null, $account = null, $name = null, $template = 'compact2')
    {
        $bankId   = $bank ?? (defined('BANK_ID') ? BANK_ID : 'MB');
        $accNo    = $account ?? (defined('BANK_ACCOUNT_NO') ? BANK_ACCOUNT_NO : '0987654321');
        $accName  = $name ?? (defined('BANK_ACCOUNT_NAME') ? BANK_ACCOUNT_NAME : 'SPORTIX STORE');

        $cleanAmount = (int) round($amount);
        $cleanMemo   = urlencode(trim((string) $memo));
        $cleanName   = urlencode(trim((string) $accName));

        return "https://img.vietqr.io/image/{$bankId}-{$accNo}-{$template}.png?amount={$cleanAmount}&addInfo={$cleanMemo}&accountName={$cleanName}";
    }
}
