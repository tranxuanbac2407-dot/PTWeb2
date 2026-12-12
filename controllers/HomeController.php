<?php

class HomeController extends BaseController
{
    /**
     * Trang chủ website SPORTIX.
     * Tải dữ liệu Banner, Danh mục nổi bật, Sản phẩm mới và Sản phẩm bán chạy.
     */
    public function index()
    {
        $categoryModel = new CategoryModel();
        $productModel  = new ProductModel();

        // 1. Dữ liệu Banner trình chiếu
        $banners = [
            [
                'id'          => 1,
                'eyebrow'     => 'BỘ SƯU TẬP MỚI 2026',
                'title'       => 'Bứt Phá Giới Hạn <span class="accent">Nâng Tầm Phong Cách</span>',
                'subtitle'    => 'Trang phục & phụ kiện thể thao chính hãng, thiết kế khí động học giúp tối ưu hiệu suất thi đấu và tập luyện.',
                'link'        => BASE_URL . '?action=products',
                'btn_text'    => 'Khám phá ngay',
                'badge'       => 'HOT COLLECTION',
                'theme'       => 'banner-theme-dark',
                'image_bg'    => 'https://images.unsplash.com/photo-1517838277536-f5f99be501cd?w=1400&auto=format&fit=crop&q=80',
            ],
            [
                'id'          => 2,
                'eyebrow'     => 'ƯU ĐÃI ĐẶC BIỆT',
                'title'       => 'Đại Tiệc Thể Thao <span class="accent">Giảm Đến 50%</span>',
                'subtitle'    => 'Hàng trăm sản phẩm áo thun, quần jogger và giày chạy bộ đang có mức giá hấp dẫn nhất mùa giải.',
                'link'        => BASE_URL . '?action=products&amp;filter=sale',
                'btn_text'    => 'Săn sale liền tay',
                'badge'       => 'SALE 50%',
                'theme'       => 'banner-theme-fire',
                'image_bg'    => 'https://images.unsplash.com/photo-1517649763962-0c623266ddc0?w=1400&auto=format&fit=crop&q=80',
            ],
            [
                'id'          => 3,
                'eyebrow'     => 'GYM & RUNNING GEAR',
                'title'       => 'Chinh Phục Mọi <span class="accent">Đường Chạy</span>',
                'subtitle'    => 'Công nghệ vải Dry-Fit thấm hút mồ hôi siêu tốc, sợi co giãn 4 chiều cho chuyển động tự do không giới hạn.',
                'link'        => BASE_URL . '?action=products&amp;category=nam',
                'btn_text'    => 'Xem bộ sưu tập',
                'badge'       => 'PRO RUNNING',
                'theme'       => 'banner-theme-blue',
                'image_bg'    => 'https://images.unsplash.com/photo-1461896836934-ffe607ba8211?w=1400&auto=format&fit=crop&q=80',
            ],
        ];

        // 2. Danh mục nổi bật
        $featuredCategories = $categoryModel->getFeaturedCategories(6);

        // 3. Sản phẩm mới
        $newProducts = $productModel->getNewProducts(8);

        // 4. Sản phẩm bán chạy
        $bestSellingProducts = $productModel->getBestSellingProducts(8);

        $title = 'SPORTIX | Thời trang thể thao nam & nữ chính hãng';
        $view  = 'client/home';

        require_once PATH_VIEW_MAIN;
    }

    public function search()
    {
        $keyword = trim($_GET['keyword'] ?? '');
        $products = [];

        if ($keyword !== '') {
            $productModel = new ProductModel();
            $products = $productModel->searchByKeyword($keyword);
        }

        $title = 'Tìm kiếm "' . htmlspecialchars($keyword, ENT_QUOTES, 'UTF-8') . '" | SPORTIX';
        $view  = 'client/search';

        require_once PATH_VIEW_MAIN;
    }

    /**
     * Trang danh sách sản phẩm lọc theo danh mục động / giới tính / bộ lọc mới & bán chạy.
     */
    public function products()
    {
        $categoryId = (int) ($_GET['category_id'] ?? 0);
        $rawCat     = trim((string) ($_GET['category'] ?? ''));
        $gender     = trim((string) ($_GET['gender'] ?? ''));
        $filter     = trim((string) ($_GET['filter'] ?? ''));

        // Tương thích link cũ dùng ?category=<id> hoặc ?category=nam|nu|phu-kien
        if ($categoryId <= 0 && $rawCat !== '') {
            if (ctype_digit($rawCat)) {
                $categoryId = (int) $rawCat;
            } elseif (in_array($rawCat, ['nam', 'nu', 'phu-kien'], true) && $gender === '') {
                $gender = $rawCat;
            }
        }

        $categoryModel = new CategoryModel();
        $categories    = $categoryModel->getAll(true);
        $currentCat    = null;
        if ($categoryId > 0) {
            foreach ($categories as $cat) {
                if ((int) ($cat['categories_id'] ?? 0) === $categoryId) {
                    $currentCat = $cat;
                    break;
                }
            }
        }

        $productModel = new ProductModel();
        if ($filter === 'bestseller' && $categoryId <= 0 && $gender === '') {
            $products = $productModel->getBestSellingProducts(24);
        } else {
            $products = $productModel->getFilteredProducts($categoryId, $filter, $gender);
        }

        $pageHeading = 'Tất cả sản phẩm';
        if ($filter === 'new' && $currentCat) {
            $pageHeading = ($currentCat['categories_name'] ?? 'Sản phẩm') . ' mới';
        } elseif ($filter === 'new') {
            $pageHeading = 'Sản phẩm mới nhất';
        } elseif ($filter === 'bestseller') {
            $pageHeading = 'Top sản phẩm bán chạy';
        } elseif ($filter === 'sale') {
            $pageHeading = 'Sản phẩm khuyến mãi';
        } elseif ($currentCat) {
            $pageHeading = (string) ($currentCat['categories_name'] ?? 'Danh mục sản phẩm');
        } elseif ($gender === 'nam') {
            $pageHeading = 'Thời trang thể thao Nam';
        } elseif ($gender === 'nu') {
            $pageHeading = 'Thời trang thể thao Nữ';
        } elseif ($gender === 'phu-kien') {
            $pageHeading = 'Phụ kiện thể thao';
        }

        $title = $pageHeading . ' | SPORTIX';
        $view  = 'client/products';

        require_once PATH_VIEW_MAIN;
    }

    /**
     * Xem chi tiết sản phẩm và các thuộc tính (size, color, tồn kho, sản phẩm liên quan).
     */
    public function productDetail()
    {
        $id = (int) ($_GET['id'] ?? 0);
        if ($id <= 0) {
            header('Location: ' . BASE_URL);
            exit;
        }

        $productModel  = new ProductModel();
        $variantModel  = new ProductVariantModel();
        $product = $productModel->getById($id);

        if (!$product) {
            $_SESSION['flash_error'] = 'Sản phẩm không tồn tại hoặc đã ngừng kinh doanh.';
            header('Location: ' . BASE_URL);
            exit;
        }

        $variants = array_values(array_filter(
            $variantModel->getByProduct($id),
            static function ($variant) {
                return (int) ($variant['is_active'] ?? 0) === 1;
            }
        ));
        $variantMap = [];
        $sizes      = [];
        $colors     = [];

        foreach ($variants as $variant) {
            $color = normalize_variant_value($variant['color'] ?? '');
            $size  = normalize_variant_value($variant['size'] ?? '');
            if ($color === '' || $size === '') {
                continue;
            }
            $variantMap[$color . '|' . $size] = $variant;
            if (!in_array($color, $colors, true)) {
                $colors[] = $color;
            }
            if (!in_array($size, $sizes, true)) {
                $sizes[] = $size;
            }
        }

        // Lấy sản phẩm liên quan cùng danh mục
        $categoryId = (int) ($product['category_id'] ?? 0);
        $relatedProducts = $productModel->getRelatedProducts($categoryId, $id, 4);

        $title = htmlspecialchars($product['product_name']) . ' | SPORTIX';
        $view  = 'client/product-detail';

        require_once PATH_VIEW_MAIN;
    }

    /**
     * Thêm sản phẩm vào giỏ hàng.
     */
    public function addToCart()
    {
        $productId = (int) ($_POST['product_id'] ?? $_GET['add'] ?? 0);
        $quantityInput = $_POST['quantity'] ?? 1;
        $validatedQuantity = is_scalar($quantityInput)
            ? filter_var((string) $quantityInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
            : false;
        $quantity = $validatedQuantity !== false ? (int) $validatedQuantity : 1;
        $variantId = (int) ($_POST['variant_id'] ?? 0);
        $buyNow    = !empty($_POST['buy_now']);
        unset($_SESSION['buy_now_item']);

        if ($buyNow && $validatedQuantity === false) {
            $_SESSION['flash_error'] = 'Số lượng mua ngay không hợp lệ.';
            header('Location: ' . BASE_URL . ($productId > 0
                ? '?action=product-detail&id=' . $productId
                : '?action=products'));
            exit;
        }

        if ($productId <= 0) {
            header('Location: ' . BASE_URL);
            exit;
        }

        $productModel = new ProductModel();
        $variantModel = new ProductVariantModel();
        $product = $productModel->getById($productId);

        if (!$product) {
            $_SESSION['flash_error'] = 'Sản phẩm không tồn tại.';
            header('Location: ' . BASE_URL);
            exit;
        }

        $backToDetail = 'Location: ' . BASE_URL . '?action=product-detail&id=' . $productId;

        if ($variantId <= 0) {
            $_SESSION['flash_error'] = 'Vui lòng chọn biến thể phù hợp trên trang chi tiết sản phẩm.';
            header($backToDetail);
            exit;
        }

        $variant = $variantModel->getById($variantId);
        if (!$variant || (int) ($variant['product_id'] ?? 0) !== $productId || (int) ($variant['is_active'] ?? 0) !== 1) {
            $_SESSION['flash_error'] = 'Biến thể sản phẩm không hợp lệ hoặc đã ngừng bán.';
            header($backToDetail);
            exit;
        }

        $size     = normalize_variant_value($variant['size'] ?? '');
        $color    = normalize_variant_value($variant['color'] ?? '');
        $available = (int) ($variant['stock_quantity'] ?? 0);

        $cartKey = $productId . '_v' . $variantId;
        $currentQty = 0;
        if (!$buyNow) {
            if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
                $_SESSION['cart'] = [];
            }
            $currentQty = (int) ($_SESSION['cart'][$cartKey]['quantity'] ?? 0);
        }

        if ($available < $currentQty + $quantity) {
            $_SESSION['flash_error'] = 'Biến thể ' . $color . ' - ' . $size . ' chỉ còn ' . $available . ' sản phẩm.';
            header($backToDetail);
            exit;
        }

        if ($buyNow) {
            $_SESSION['buy_now_item'] = [
                'product_id' => $productId,
                'variant_id' => $variantId,
                'quantity' => $quantity,
            ];
            $this->requireAuthenticatedUser('checkout');
            header('Location: ' . BASE_URL . '?action=checkout');
            exit;
        }

        if (isset($_SESSION['cart'][$cartKey])) {
            $_SESSION['cart'][$cartKey]['quantity'] += $quantity;
        } else {
            $_SESSION['cart'][$cartKey] = [
                'variant_id'    => $variantId,
                'product_id'    => $productId,
                'name'          => $product['product_name'],
                'price'         => (float) $product['price'],
                'image'         => $product['image'] ?? '',
                'size'          => $size,
                'color'         => $color,
                'quantity'      => $quantity,
                'category_name' => $product['categories_name'] ?? 'Thời trang thể thao',
            ];
        }

        $_SESSION['flash_success'] = 'Đã thêm "' . htmlspecialchars($product['product_name']) . '" (' . $size . ', ' . $color . ') vào giỏ hàng!';
        header($backToDetail);
        exit;
    }

    /**
     * Xem giỏ hàng của khách hàng.
     */
    public function cart()
    {
        unset($_SESSION['buy_now_item']);
        $cart = $_SESSION['cart'] ?? [];
        $variantModel = new ProductVariantModel();
        $cartStatus = [];
        $csrfToken = $this->csrfToken();
        $totalQuantity = 0;

        foreach ($cart as $key => $item) {
            $totalQuantity += (int) ($item['quantity'] ?? 1);
            $cartStatus[$key] = $this->getCartItemAvailability($item, $variantModel);
        }

        $title = 'Giỏ hàng của bạn (' . $totalQuantity . ' món) | SPORTIX';
        $view  = 'client/cart';

        require_once PATH_VIEW_MAIN;
    }

    /**
     * Cập nhật số lượng sản phẩm trong giỏ hàng.
     */
    public function updateCart()
    {
        $cartKey  = trim($_POST['cart_key'] ?? '');
        $quantity = (int) ($_POST['quantity'] ?? 1);

        if ($cartKey !== '' && isset($_SESSION['cart'][$cartKey])) {
            if ($quantity > 0) {
                $availability = $this->getCartItemAvailability($_SESSION['cart'][$cartKey]);
                if (!$availability['variant_valid']) {
                    $_SESSION['flash_error'] = $availability['message'];
                } elseif ($availability['stock'] <= 0) {
                    $_SESSION['flash_error'] = $availability['message'];
                } else {
                    $wasAdjusted = false;
                    if ($quantity > $availability['stock']) {
                        $quantity = $availability['stock'];
                        $wasAdjusted = true;
                    }
                    $_SESSION['cart'][$cartKey]['quantity'] = min(99, $quantity);
                    if ($wasAdjusted) {
                        $_SESSION['flash_error'] = 'Số lượng đã được điều chỉnh theo tồn kho hiện có của biến thể.';
                    } else {
                        $_SESSION['flash_success'] = 'Đã cập nhật số lượng giỏ hàng!';
                    }
                }
            } else {
                unset($_SESSION['cart'][$cartKey]);
                $this->forgetCheckoutKey($cartKey);
                $_SESSION['flash_success'] = 'Đã xóa sản phẩm khỏi giỏ hàng!';
            }
        }

        header('Location: ' . BASE_URL . '?action=cart');
        exit;
    }

    /**
     * Tăng hoặc giảm nhanh số lượng sản phẩm (+1 / -1) trong giỏ hàng.
     */
    public function changeCartQty()
    {
        $cartKey = trim($_GET['key'] ?? $_POST['cart_key'] ?? '');
        $delta   = (int) ($_GET['delta'] ?? $_POST['delta'] ?? 1);

        if ($cartKey !== '' && isset($_SESSION['cart'][$cartKey])) {
            $currentQty = (int) ($_SESSION['cart'][$cartKey]['quantity'] ?? 1);
            $newQty     = $currentQty + $delta;

            if ($newQty <= 0) {
                unset($_SESSION['cart'][$cartKey]);
                $this->forgetCheckoutKey($cartKey);
                $_SESSION['flash_success'] = 'Đã xóa sản phẩm khỏi giỏ hàng!';
            } else {
                $availability = $this->getCartItemAvailability($_SESSION['cart'][$cartKey]);
                if (!$availability['variant_valid'] || $availability['stock'] <= 0) {
                    $_SESSION['flash_error'] = $availability['message'];
                } else {
                    $wasAdjusted = false;
                    if ($newQty > $availability['stock']) {
                        $newQty = $availability['stock'];
                        $wasAdjusted = true;
                    }
                    $_SESSION['cart'][$cartKey]['quantity'] = min(99, $newQty);
                    if ($wasAdjusted) {
                        $_SESSION['flash_error'] = 'Số lượng đã được điều chỉnh theo tồn kho hiện có của biến thể.';
                    } else {
                        $_SESSION['flash_success'] = 'Đã cập nhật số lượng sản phẩm!';
                    }
                }
            }
        }

        header('Location: ' . BASE_URL . '?action=cart');
        exit;
    }

    /**
     * Xóa sản phẩm khỏi giỏ hàng.
     */
    public function removeFromCart()
    {
        $cartKey = trim($_GET['key'] ?? '');
        if ($cartKey !== '' && isset($_SESSION['cart'][$cartKey])) {
            unset($_SESSION['cart'][$cartKey]);
            $this->forgetCheckoutKey($cartKey);
            $_SESSION['flash_success'] = 'Đã xóa sản phẩm khỏi giỏ hàng!';
        }

        header('Location: ' . BASE_URL . '?action=cart');
        exit;
    }

    /**
     * Xóa toàn bộ sản phẩm khỏi giỏ hàng.
     */
    public function clearCart()
    {
        if (!empty($_SESSION['cart'])) {
            unset($_SESSION['cart'], $_SESSION['checkout_items']);
            $_SESSION['flash_success'] = 'Đã xóa toàn bộ sản phẩm khỏi giỏ hàng!';
        }

        header('Location: ' . BASE_URL . '?action=cart');
        exit;
    }

    public function prepareCheckout()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '?action=cart');
            exit;
        }

        if (!$this->csrfValid()) {
            $_SESSION['flash_error'] = 'Phiên làm việc đã hết hạn, vui lòng quay lại giỏ hàng và chọn lại sản phẩm.';
            header('Location: ' . BASE_URL . '?action=cart');
            exit;
        }

        unset($_SESSION['buy_now_item']);
        $cart = $_SESSION['cart'] ?? [];
        $rawKeys = $_POST['cart_item_ids'] ?? $_POST['selected_keys'] ?? [];
        if (!is_array($rawKeys)) {
            $rawKeys = [$rawKeys];
        }

        $selectedKeys = $this->normalizeCheckoutKeys($rawKeys, $cart);
        if (empty($selectedKeys)) {
            $_SESSION['flash_error'] = 'Vui lòng chọn ít nhất một sản phẩm để tiến hành thanh toán.';
            header('Location: ' . BASE_URL . '?action=cart');
            exit;
        }

        $_SESSION['checkout_items'] = $selectedKeys;
        [$selectedItems, $errors] = $this->resolveSelectedCartItems();

        if (!empty($errors) || empty($selectedItems)) {
            unset($_SESSION['checkout_items']);
            $_SESSION['flash_error'] = $errors[0] ?? 'Sản phẩm đã chọn không còn hợp lệ. Vui lòng kiểm tra lại giỏ hàng.';
            header('Location: ' . BASE_URL . '?action=cart');
            exit;
        }

        header('Location: ' . BASE_URL . '?action=checkout');
        exit;
    }

    /**
     * Giao diện thanh toán & đặt hàng (Checkout).
     * Kiểm tra giỏ hàng không được để trống khi đặt hàng.
     */
    public function checkout()
    {
        $this->requireAuthenticatedUser('checkout');

        if (array_key_exists('buy_now_item', $_SESSION)) {
            $buyNowItem = $_SESSION['buy_now_item'];
            [$cart, $errors] = $this->resolveBuyNowItem();
            if (!empty($errors) || empty($cart)) {
                unset($_SESSION['buy_now_item']);
                $_SESSION['flash_error'] = $errors[0] ?? 'Sản phẩm mua ngay không còn hợp lệ.';
                $productId = is_array($buyNowItem) ? (int) ($buyNowItem['product_id'] ?? 0) : 0;
                header('Location: ' . BASE_URL . ($productId > 0
                    ? '?action=product-detail&id=' . $productId
                    : '?action=products'));
                exit;
            }
        } else {
            $selectedKeys = $_SESSION['checkout_items'] ?? [];
            if (!is_array($selectedKeys) || empty($selectedKeys)) {
                $_SESSION['flash_error'] = 'Vui lòng chọn sản phẩm trong giỏ hàng trước khi tiến hành thanh toán.';
                header('Location: ' . BASE_URL . '?action=cart');
                exit;
            }

            [$cart, $errors] = $this->resolveSelectedCartItems();
            if (!empty($errors) || empty($cart)) {
                unset($_SESSION['checkout_items']);
                $_SESSION['flash_error'] = $errors[0] ?? 'Sản phẩm đã chọn không còn hợp lệ. Vui lòng kiểm tra lại giỏ hàng.';
                header('Location: ' . BASE_URL . '?action=cart');
                exit;
            }
        }

        $addressModel = new AddressModel();
        $addressSnapshot = $addressModel->getSnapshot();

        $checkoutFormData = $_SESSION['checkout_form_data'] ?? [];
        unset($_SESSION['checkout_form_data']);
        if (!is_array($checkoutFormData)) {
            $checkoutFormData = [];
        }

        $addressManualAllowed = array_key_exists('manual_allowed', $checkoutFormData)
            ? !empty($checkoutFormData['manual_allowed'])
            : ($addressSnapshot === null);
        $_SESSION['address_manual_allowed'] = $addressManualAllowed;

        $csrfToken = $this->csrfToken();

        $title = 'Thanh toán & Đặt hàng | SPORTIX';
        $view  = 'client/checkout';

        require_once PATH_VIEW_MAIN;
    }

    public function addressWards()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            $this->sendJson(['success' => false, 'message' => 'Yêu cầu không hợp lệ.'], 405);
        }

        $provinceCode = trim((string) ($_GET['province_code'] ?? ''));
        if ($provinceCode === '') {
            $this->sendJson(['success' => false, 'message' => 'Vui lòng chọn Tỉnh/Thành phố.'], 400);
        }

        $addressModel = new AddressModel();
        $snapshot = $addressModel->getSnapshot();
        if ($snapshot === null) {
            $_SESSION['address_manual_allowed'] = true;
            $this->sendJson(['success' => false, 'message' => 'Không tải được dữ liệu hành chính. Vui lòng nhập địa chỉ thủ công.'], 503);
        }

        $wards = $addressModel->getWards($snapshot, $provinceCode);
        if ($wards === null) {
            $this->sendJson(['success' => false, 'message' => 'Tỉnh/Thành phố không hợp lệ.'], 404);
        }

        $_SESSION['address_manual_allowed'] = false;

        $this->sendJson([
            'success' => true,
            'province_code' => $provinceCode,
            'wards' => $wards,
            'source' => $snapshot['source'] ?? '',
            'stale' => !empty($snapshot['stale']),
        ]);
    }

    private function sendJson($payload, $statusCode = 200)
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * Xử lý xác nhận đặt hàng.
     * Kiểm tra giỏ hàng không được để trống và lưu đơn hàng vào CSDL.
     */
    public function placeOrder()
    {
        $authenticatedUser = $this->requireAuthenticatedUser('checkout');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '?action=cart');
            exit;
        }

        if (!$this->csrfValid()) {
            $_SESSION['flash_error'] = 'Phiên làm việc đã hết hạn, vui lòng quay lại trang thanh toán và gửi lại đơn hàng.';
            header('Location: ' . BASE_URL . '?action=checkout');
            exit;
        }

        $isBuyNowOrder = array_key_exists('buy_now_item', $_SESSION);
        if ($isBuyNowOrder) {
            $buyNowItem = $_SESSION['buy_now_item'];
            [$cart, $errors] = $this->resolveBuyNowItem();
            if (!empty($errors) || empty($cart)) {
                unset($_SESSION['buy_now_item']);
                $_SESSION['flash_error'] = $errors[0] ?? 'Sản phẩm mua ngay không còn hợp lệ.';
                $productId = is_array($buyNowItem) ? (int) ($buyNowItem['product_id'] ?? 0) : 0;
                header('Location: ' . BASE_URL . ($productId > 0
                    ? '?action=product-detail&id=' . $productId
                    : '?action=products'));
                exit;
            }
        } else {
            $selectedKeys = $_SESSION['checkout_items'] ?? [];
            if (!is_array($selectedKeys) || empty($selectedKeys)) {
                $_SESSION['flash_error'] = 'Vui lòng chọn sản phẩm trong giỏ hàng trước khi tiến hành đặt hàng.';
                header('Location: ' . BASE_URL . '?action=cart');
                exit;
            }

            [$cart, $errors] = $this->resolveSelectedCartItems();
            if (!empty($errors) || empty($cart)) {
                unset($_SESSION['checkout_items']);
                $_SESSION['flash_error'] = $errors[0] ?? 'Sản phẩm đã chọn không còn hợp lệ. Vui lòng kiểm tra lại giỏ hàng.';
                header('Location: ' . BASE_URL . '?action=cart');
                exit;
            }
        }

        $phoneInput    = $_POST['phone'] ?? '';
        $receiverName  = trim((string) ($_POST['receiver_name'] ?? ''));
        $phone         = is_string($phoneInput) ? $phoneInput : '';
        $paymentMethodInput = $_POST['payment_method'] ?? 'cod';
        $paymentMethod = is_string($paymentMethodInput) ? trim($paymentMethodInput) : '';
        $note          = trim((string) ($_POST['note'] ?? ''));

        $addressDetail  = trim((string) ($_POST['address_detail'] ?? ''));
        $provinceCode   = trim((string) ($_POST['province_code'] ?? ''));
        $wardCode       = trim((string) ($_POST['ward_code'] ?? ''));
        $provinceLabel  = trim((string) ($_POST['province_label'] ?? ''));
        $wardLabel      = trim((string) ($_POST['ward_label'] ?? ''));
        $manualAddress  = trim((string) ($_POST['manual_address'] ?? ''));

        $addressModel = new AddressModel();
        $addressSnapshot = $addressModel->getSnapshot();
        $manualAllowed = !empty($_SESSION['address_manual_allowed']);
        $shippingAddress = '';

        // Validation thông tin người nhận
        $errors = [];
        if (!in_array($paymentMethod, ['cod', 'banking'], true)) {
            $errors[] = 'Phương thức thanh toán không hợp lệ. Vui lòng chọn COD hoặc chuyển khoản ngân hàng.';
        }

        if ($receiverName === '') {
            $errors[] = 'Vui lòng nhập họ và tên người nhận hàng.';
        }

        if (!is_valid_phone($phoneInput)) {
            $errors[] = 'Số điện thoại phải có đúng 10 chữ số, không chứa chữ cái, khoảng trắng hoặc ký tự đặc biệt.';
        }

        if ($addressSnapshot !== null && !$manualAllowed) {
            $selectedProvince = $addressModel->findProvince($addressSnapshot, $provinceCode);
            $selectedWard = $addressModel->findWard($addressSnapshot, $provinceCode, $wardCode);

            if ($addressDetail === '') {
                $errors[] = 'Vui lòng nhập số nhà, tên đường, ngõ hoặc thông tin địa chỉ cụ thể.';
            }
            if ($selectedProvince === null) {
                $errors[] = 'Vui lòng chọn Tỉnh/Thành phố hợp lệ.';
            }
            if ($selectedWard === null) {
                $errors[] = 'Vui lòng chọn Xã/Phường hợp lệ.';
            }
            if ($selectedProvince !== null && $selectedWard !== null && $selectedWard['province_code'] !== $selectedProvince['code']) {
                $errors[] = 'Xã/Phường được chọn không thuộc Tỉnh/Thành phố đã chọn.';
            }
            if ($addressDetail !== '' && $selectedProvince !== null && $selectedWard !== null && $selectedWard['province_code'] === $selectedProvince['code']) {
                $shippingAddress = $addressDetail . ', ' . $selectedWard['name'] . ', ' . $selectedProvince['name'];
            }
        } else {
            if ($manualAddress === '') {
                $manualParts = array_filter([$addressDetail, $wardLabel, $provinceLabel], function ($part) {
                    return trim((string) $part) !== '';
                });
                $manualAddress = implode(', ', $manualParts);
            }

            if ($manualAddress === '' || mb_strlen($manualAddress) < 6) {
                $errors[] = 'Địa chỉ nhận hàng quá ngắn. Vui lòng nhập đầy đủ số nhà, tên đường, xã/phường và tỉnh/thành phố.';
            } else {
                $shippingAddress = $manualAddress;
            }
        }

        if (!empty($errors)) {
            $_SESSION['flash_error'] = implode('<br>', $errors);
            $_SESSION['checkout_form_data'] = [
                'receiver_name' => $receiverName,
                'phone' => $phone,
                'address_detail' => $addressDetail,
                'province_code' => $provinceCode,
                'ward_code' => $wardCode,
                'province_label' => $provinceLabel,
                'ward_label' => $wardLabel,
                'manual_address' => $manualAddress,
                'note' => $note,
                'payment_method' => $paymentMethod,
                'manual_allowed' => $manualAllowed,
            ];
            header('Location: ' . BASE_URL . '?action=checkout');
            exit;
        }

        // Tính toán tổng tiền
        $subtotal = 0;
        foreach ($cart as $item) {
            $subtotal += ((float) ($item['price'] ?? 0)) * ((int) ($item['quantity'] ?? 1));
        }

        $shippingFee = calculate_shipping_fee($subtotal);
        $totalAmount = $subtotal + $shippingFee;

        // Chuẩn bị địa chỉ kèm ghi chú nếu có
        $fullAddress = $shippingAddress;
        if ($note !== '') {
            $fullAddress .= ' [Ghi chú: ' . $note . ']';
        }

        $userId = (int) $authenticatedUser['id'];

        $orderData = [
            'user_id'          => $userId,
            'receiver_name'    => $receiverName,
            'phone'            => $phone,
            'shipping_address' => $fullAddress,
            'total_amount'     => $totalAmount,
            'payment_method'   => $paymentMethod,
        ];

        $orderModel = new OrderModel();
        $orderId = $orderModel->createOrder($orderData, $cart);

        if ($orderId > 0) {
            if ($isBuyNowOrder) {
                unset($_SESSION['buy_now_item']);
            } else {
                foreach (array_keys($cart) as $cartKey) {
                    unset($_SESSION['cart'][$cartKey]);
                }
                unset($_SESSION['checkout_items']);
            }
            unset($_SESSION['address_manual_allowed']);

            header('Location: ' . BASE_URL . '?action=order-success&id=' . $orderId);
            exit;
        }

        $_SESSION['flash_error'] = 'Có lỗi xảy ra khi tự động tạo đơn hàng, vui lòng thử lại sau ít phút.';
        header('Location: ' . BASE_URL . '?action=checkout');
        exit;
    }

    /**
     * Trang thông báo xác nhận đặt hàng thành công (Order Success).
     * Hiển thị biên nhận chi tiết ngay sau khi hệ thống tự động tạo đơn.
     */
    public function orderSuccess()
    {
        $authenticatedUser = $this->requireAuthenticatedUser('', 'Vui lòng đăng nhập để xem thông tin đơn hàng.');

        $orderId = (int) ($_GET['id'] ?? 0);
        if ($orderId <= 0) {
            header('Location: ' . BASE_URL . '?action=order-history');
            exit;
        }

        $orderModel = new OrderModel();
        $order = $orderModel->getById($orderId, (int) $authenticatedUser['id']);

        if (!$order) {
            $_SESSION['flash_error'] = 'Không tìm thấy đơn hàng hợp lệ cho tài khoản của bạn.';
            header('Location: ' . BASE_URL . '?action=order-history');
            exit;
        }

        $items = $orderModel->getOrderItems($orderId);
        $csrfToken = $this->csrfToken();

        $title = 'Đặt hàng thành công #' . $orderId . ' | SPORTIX';
        $view  = 'client/order-success';

        require_once PATH_VIEW_MAIN;
    }

    /**
     * Khách hàng xác nhận đã chuyển khoản thanh toán qua mã QR.
     */
    public function confirmPayment()
    {
        $authenticatedUser = $this->requireAuthenticatedUser('', 'Vui lòng đăng nhập để thực hiện chức năng này.');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '?action=order-history');
            exit;
        }

        if (!$this->csrfValid()) {
            $_SESSION['flash_error'] = 'Phiên làm việc đã hết hạn. Vui lòng thử lại.';
            header('Location: ' . BASE_URL . '?action=order-history');
            exit;
        }

        $orderId = (int) ($_POST['order_id'] ?? 0);
        if ($orderId <= 0) {
            $_SESSION['flash_error'] = 'Mã đơn hàng không hợp lệ.';
            header('Location: ' . BASE_URL . '?action=order-history');
            exit;
        }

        $orderModel = new OrderModel();
        $order = $orderModel->getById($orderId, (int) $authenticatedUser['id']);
        if (!$order) {
            if (($_POST['ajax'] ?? '') === '1') {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => false, 'message' => 'Không tìm thấy đơn hàng.']);
                exit;
            }
            $_SESSION['flash_error'] = 'Không tìm thấy đơn hàng.';
            header('Location: ' . BASE_URL . '?action=order-history');
            exit;
        }

        if (($order['payment_method'] ?? '') !== 'banking') {
            $message = 'Chỉ đơn hàng chuyển khoản ngân hàng mới hỗ trợ xác nhận thanh toán QR.';
            if (($_POST['ajax'] ?? '') === '1') {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => false, 'message' => $message]);
                exit;
            }
            $_SESSION['flash_error'] = $message;
            header('Location: ' . BASE_URL . '?action=order-detail&id=' . $orderId);
            exit;
        }

        $currentPayStatus = (string) ($order['payment_status'] ?? 'unpaid');
        if ($currentPayStatus !== 'paid' && $currentPayStatus !== 'refunded') {
            $orderModel->updatePaymentStatus($orderId, 'pending_confirm');
        }

        $successMessage = 'Đã xác nhận thanh toán qua mã QR cho đơn hàng #' . $orderId . '! Hệ thống đang chờ Admin đối soát xác nhận tiền về tài khoản trước khi giao hàng.';

        if (($_POST['ajax'] ?? '') === '1') {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => true,
                'payment_status' => $currentPayStatus === 'paid' ? 'paid' : 'pending_confirm',
                'message' => $successMessage,
            ]);
            exit;
        }

        $_SESSION['flash_success'] = $successMessage;

        $returnTo = trim($_POST['return_to'] ?? '');
        if ($returnTo === 'success') {
            header('Location: ' . BASE_URL . '?action=order-success&id=' . $orderId);
        } else {
            header('Location: ' . BASE_URL . '?action=order-detail&id=' . $orderId);
        }
        exit;
    }

    /**
     * Xem lịch sử đơn hàng của khách hàng.
     */
    public function orderHistory()
    {
        $currentUser = $this->requireAuthenticatedUser('', 'Vui lòng đăng nhập để xem lịch sử đơn hàng.');

        $orderModel = new OrderModel();
        $orders = $orderModel->getOrdersByUserId((int) $currentUser['id']);

        // Bổ sung danh sách sản phẩm tóm tắt cho từng đơn hàng
        foreach ($orders as &$ord) {
            $ordId = (int) ($ord['order_id'] ?? 0);
            $ord['items'] = $orderModel->getOrderItems($ordId);
        }
        unset($ord);

        $title = 'Lịch sử đơn hàng | SPORTIX';
        $view  = 'client/order-history';

        require_once PATH_VIEW_MAIN;
    }

    /**
     * Xem chi tiết đơn hàng của khách hàng.
     */
    public function orderDetailCustomer()
    {
        $authenticatedUser = $this->requireAuthenticatedUser('', 'Vui lòng đăng nhập để xem chi tiết đơn hàng.');

        $orderId = (int) ($_GET['id'] ?? 0);
        if ($orderId <= 0) {
            header('Location: ' . BASE_URL . '?action=order-history');
            exit;
        }

        $orderModel = new OrderModel();
        $order = $orderModel->getById($orderId, (int) $authenticatedUser['id']);

        if (!$order) {
            $_SESSION['flash_error'] = 'Không tìm thấy đơn hàng #' . $orderId;
            header('Location: ' . BASE_URL . '?action=order-history');
            exit;
        }

        $items = $orderModel->getOrderItems($orderId);
        $csrfToken = $this->csrfToken();
        $returnFormOld = $_SESSION['return_form_old'] ?? [];
        if (!is_array($returnFormOld) || (int) ($returnFormOld['order_id'] ?? 0) !== $orderId) {
            $returnFormOld = [];
        }
        unset($_SESSION['return_form_old']);

        $title = 'Chi tiết đơn hàng #' . $orderId . ' | SPORTIX';
        $view  = 'client/order-detail-customer';

        require_once PATH_VIEW_MAIN;
    }

    /**
     * Khách hàng gửi yêu cầu hoàn hàng.
     */
    public function requestReturn()
    {
        $authenticatedUser = $this->requireAuthenticatedUser('', 'Vui lòng đăng nhập để thực hiện chức năng này.');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '?action=order-history');
            exit;
        }

        if (!$this->csrfValid()) {
            $_SESSION['flash_error'] = 'Phiên làm việc đã hết hạn. Vui lòng gửi lại yêu cầu.';
            header('Location: ' . BASE_URL . '?action=order-history');
            exit;
        }

        $orderId = (int) ($_POST['order_id'] ?? 0);
        $presetReason = isset($_POST['preset_reason']) && is_string($_POST['preset_reason']) ? trim($_POST['preset_reason']) : '';
        $detailReason = isset($_POST['detail_reason']) && is_string($_POST['detail_reason']) ? trim($_POST['detail_reason']) : '';
        $accountNumber = isset($_POST['refund_account_number']) && is_string($_POST['refund_account_number'])
            ? $_POST['refund_account_number']
            : '';
        $bankName = isset($_POST['refund_bank_name']) && is_string($_POST['refund_bank_name'])
            ? trim($_POST['refund_bank_name'])
            : '';
        $accountHolder = isset($_POST['refund_account_holder']) && is_string($_POST['refund_account_holder'])
            ? trim($_POST['refund_account_holder'])
            : '';

        if ($orderId <= 0) {
            $_SESSION['flash_error'] = 'Mã đơn hàng không hợp lệ.';
            header('Location: ' . BASE_URL . '?action=order-history');
            exit;
        }

        $rememberForm = function () use ($orderId, $presetReason, $detailReason, $accountNumber, $bankName, $accountHolder) {
            $_SESSION['return_form_old'] = [
                'order_id' => $orderId,
                'preset_reason' => $presetReason,
                'detail_reason' => $detailReason,
                'refund_account_number' => strlen($accountNumber) <= 30 ? $accountNumber : '',
                'refund_bank_name' => mb_strlen($bankName) <= 100 ? $bankName : '',
                'refund_account_holder' => mb_strlen($accountHolder) <= 100 ? $accountHolder : '',
            ];
        };
        $returnDetailUrl = BASE_URL . '?action=order-detail&id=' . $orderId . '#return-modal';

        if (!preg_match('/\A[0-9]{6,30}\z/', $accountNumber)) {
            $rememberForm();
            $_SESSION['flash_error'] = 'Số tài khoản phải có từ 6 đến 30 chữ số, không chứa khoảng trắng hoặc ký tự khác.';
            header('Location: ' . $returnDetailUrl);
            exit;
        }
        if ($bankName === '' || mb_strlen($bankName) > 100) {
            $rememberForm();
            $_SESSION['flash_error'] = 'Vui lòng nhập tên ngân hàng không quá 100 ký tự.';
            header('Location: ' . $returnDetailUrl);
            exit;
        }
        if ($accountHolder === '' || mb_strlen($accountHolder) > 100) {
            $rememberForm();
            $_SESSION['flash_error'] = 'Vui lòng nhập tên chủ tài khoản không quá 100 ký tự.';
            header('Location: ' . $returnDetailUrl);
            exit;
        }

        $fullReason = $presetReason;
        if ($detailReason !== '') {
            $fullReason .= ($fullReason !== '' ? ' - ' : '') . $detailReason;
        }

        if (trim($fullReason) === '') {
            $rememberForm();
            $_SESSION['flash_error'] = 'Vui lòng chọn hoặc điền lý do hoàn hàng.';
            header('Location: ' . $returnDetailUrl);
            exit;
        }

        // Bắt buộc khách hàng phải tải ảnh sản phẩm còn nguyên vẹn, còn tem mác
        $returnImage = $_FILES['return_image'] ?? null;
        if (empty($returnImage) || !isset($returnImage['error']) || $returnImage['error'] === UPLOAD_ERR_NO_FILE) {
            $rememberForm();
            $_SESSION['flash_error'] = 'Vui lòng chụp và tải lên ảnh sản phẩm còn nguyên vẹn, còn nguyên tem mác để SPORTIX xác nhận hoàn tiền và đến lấy lại hàng.';
            header('Location: ' . $returnDetailUrl);
            exit;
        }

        $imageError = null;
        if (!is_valid_image_upload($returnImage, $imageError)) {
            $rememberForm();
            $_SESSION['flash_error'] = $imageError ?: 'Tệp ảnh tải lên không hợp lệ.';
            header('Location: ' . $returnDetailUrl);
            exit;
        }

        $savedImagePath = null;
        try {
            $savedImagePath = upload_file('returns', $returnImage);
        } catch (Throwable $e) {
            $rememberForm();
            $_SESSION['flash_error'] = 'Không thể lưu ảnh tải lên: ' . $e->getMessage();
            header('Location: ' . $returnDetailUrl);
            exit;
        }

        $orderModel = new OrderModel();
        $success = $orderModel->requestReturn(
            $orderId,
            (int) $authenticatedUser['id'],
            $fullReason,
            $savedImagePath,
            $accountNumber,
            $bankName,
            $accountHolder
        );

        if ($success) {
            unset($_SESSION['return_form_old']);
            $_SESSION['flash_success'] = 'Đã gửi yêu cầu hoàn hàng cho đơn #' . $orderId . '! SPORTIX đã tiếp nhận ảnh xác nhận còn tem mác và sẽ liên hệ xác nhận hoàn tiền, hẹn lịch đến lấy lại hàng tận nơi.';
        } else {
            $rememberForm();
            if ($savedImagePath) {
                delete_upload_file($savedImagePath);
            }
            $_SESSION['flash_error'] = 'Không thể gửi yêu cầu hoàn hàng. Đơn hàng không ở trạng thái giao thành công hoặc đã được yêu cầu trước đó.';
        }

        header('Location: ' . ($success
            ? BASE_URL . '?action=order-detail&id=' . $orderId
            : $returnDetailUrl));
        exit;
    }

    private function getCartItemAvailability(array $item, ?ProductVariantModel $variantModel = null)
    {
        $variantId = (int) ($item['variant_id'] ?? 0);
        if ($variantId <= 0) {
            return [
                'variant_valid' => false,
                'valid' => false,
                'stock' => 0,
                'message' => 'Không xác định được biến thể của sản phẩm trong giỏ. Vui lòng xóa sản phẩm hoặc chọn lại biến thể.',
            ];
        }

        $variantModel = $variantModel ?? new ProductVariantModel();
        $variant = $variantModel->getById($variantId);
        if (
            !$variant
            || (int) ($variant['product_id'] ?? 0) !== (int) ($item['product_id'] ?? 0)
            || (int) ($variant['is_active'] ?? 0) !== 1
        ) {
            return [
                'variant_valid' => false,
                'valid' => false,
                'stock' => 0,
                'message' => 'Biến thể đã ngừng bán hoặc không còn tồn tại. Vui lòng xóa sản phẩm khỏi giỏ.',
            ];
        }

        $stock = max(0, (int) ($variant['stock_quantity'] ?? 0));
        if ($stock <= 0) {
            return [
                'variant_valid' => true,
                'valid' => false,
                'stock' => 0,
                'message' => 'Biến thể này hiện đã hết hàng. Vui lòng xóa sản phẩm hoặc chọn biến thể khác.',
            ];
        }

        $quantity = (int) ($item['quantity'] ?? 1);
        if ($quantity > $stock) {
            return [
                'variant_valid' => true,
                'valid' => false,
                'stock' => $stock,
                'message' => 'Hiện chỉ còn ' . $stock . ' sản phẩm của biến thể này; giỏ hàng đang có ' . $quantity . '. Vui lòng giảm số lượng.',
            ];
        }

        return [
            'variant_valid' => true,
            'valid' => true,
            'stock' => $stock,
            'message' => '',
        ];
    }

    private function normalizeCheckoutKeys(array $rawKeys, array $cart)
    {
        $keys = [];
        foreach ($rawKeys as $rawKey) {
            if (!is_scalar($rawKey)) {
                continue;
            }

            $key = (string) $rawKey;
            if (isset($cart[$key])) {
                $keys[$key] = $key;
            }
        }

        return array_values($keys);
    }

    private function resolveSelectedCartItems(?array $cart = null, ?array $rawKeys = null)
    {
        $cart = $cart ?? ($_SESSION['cart'] ?? []);
        $rawKeys = $rawKeys ?? ($_SESSION['checkout_items'] ?? []);

        if (!is_array($rawKeys) || empty($rawKeys) || empty($cart)) {
            return [[], []];
        }

        $productModel = new ProductModel();
        $variantModel = new ProductVariantModel();
        $products = [];
        $variants = [];
        $requiredVariantStock = [];
        $items = [];
        $errors = [];

        foreach ($this->normalizeCheckoutKeys($rawKeys, $cart) as $key) {
            $sessionItem = $cart[$key];
            $productId = (int) ($sessionItem['product_id'] ?? 0);
            $variantId = (int) ($sessionItem['variant_id'] ?? 0);
            $quantity = (int) ($sessionItem['quantity'] ?? 1);

            if ($productId <= 0 || $variantId <= 0 || $quantity <= 0) {
                $errors[] = 'Giỏ hàng có sản phẩm cũ chưa xác định biến thể. Vui lòng xóa và thêm lại sản phẩm.';
                continue;
            }

            if (!array_key_exists($productId, $products)) {
                $products[$productId] = $productModel->getById($productId);
            }

            $product = $products[$productId];
            if (!$product) {
                $errors[] = 'Sản phẩm "' . (string) ($sessionItem['name'] ?? 'Sản phẩm') . '" không còn tồn tại. Vui lòng cập nhật giỏ hàng.';
                continue;
            }

            if (!array_key_exists($variantId, $variants)) {
                $variants[$variantId] = $variantModel->getById($variantId);
            }

            $variant = $variants[$variantId];
            if (!$variant || (int) ($variant['product_id'] ?? 0) !== $productId || (int) ($variant['is_active'] ?? 0) !== 1) {
                $errors[] = 'Biến thể đã chọn của "' . (string) ($product['product_name'] ?? 'Sản phẩm') . '" không còn hợp lệ. Vui lòng cập nhật giỏ hàng.';
                continue;
            }

            $requiredVariantStock[$variantId] = ($requiredVariantStock[$variantId] ?? 0) + $quantity;

            $item = $sessionItem;
            $item['cart_key'] = $key;
            $item['cart_item_id'] = $key;
            $item['variant_id'] = $variantId;
            $item['product_id'] = $productId;
            $item['quantity'] = $quantity;
            $item['price'] = (float) ($product['price'] ?? 0);
            $item['name'] = (string) ($product['product_name'] ?? ($sessionItem['name'] ?? 'Sản phẩm'));
            $item['image'] = (string) ($product['image'] ?? '');
            $item['category_name'] = (string) ($product['categories_name'] ?? '');
            $item['size'] = normalize_variant_value($variant['size'] ?? '');
            $item['color'] = normalize_variant_value($variant['color'] ?? '');
            $items[$key] = $item;
        }

        foreach ($requiredVariantStock as $variantId => $neededQuantity) {
            $variant = $variants[$variantId];
            $availableQuantity = (int) ($variant['stock_quantity'] ?? 0);
            if ($neededQuantity > $availableQuantity) {
                $label = normalize_variant_value($variant['color'] ?? '') . ' - ' . normalize_variant_value($variant['size'] ?? '');
                $errors[] = 'Biến thể ' . $label . ' chỉ còn ' . $availableQuantity . ' cái, không đủ cho số lượng ' . $neededQuantity . ' đã chọn.';
            }
        }

        $orderedItems = [];
        foreach ($cart as $key => $sessionItem) {
            if (isset($items[$key])) {
                $orderedItems[$key] = $items[$key];
            }
        }

        return [$orderedItems, array_values(array_unique($errors))];
    }

    private function resolveBuyNowItem()
    {
        $item = $_SESSION['buy_now_item'] ?? null;
        if (!is_array($item)) {
            return [[], ['Sản phẩm mua ngay không còn hợp lệ.']];
        }

        $productId = (int) ($item['product_id'] ?? 0);
        $variantId = (int) ($item['variant_id'] ?? 0);
        $cartKey = $productId . '_v' . $variantId;

        return $this->resolveSelectedCartItems(
            [$cartKey => $item],
            [$cartKey]
        );
    }

    private function forgetCheckoutKey($cartKey)
    {
        if (!isset($_SESSION['checkout_items']) || !is_array($_SESSION['checkout_items'])) {
            unset($_SESSION['checkout_items']);
            return;
        }

        $cartKey = (string) $cartKey;
        $remainingKeys = [];
        foreach ($_SESSION['checkout_items'] as $key) {
            if (is_scalar($key) && (string) $key !== $cartKey) {
                $remainingKeys[] = (string) $key;
            }
        }

        if (empty($remainingKeys)) {
            unset($_SESSION['checkout_items']);
            return;
        }

        $_SESSION['checkout_items'] = $remainingKeys;
    }

    public function notFound()
    {
        header("Location: " . BASE_URL);
        exit;
    }
}
