<?php

// Dữ liệu session do các chức năng đăng nhập/giỏ hàng thiết lập.
// $_SESSION['user']: mảng ['id'=>..., 'username'=>..., 'role'=>...] (ưu tiên).
// $_SESSION['cart']: giỏ đang hoạt động; user_carts và guest_cart lưu giỏ theo chủ sở hữu.

$currentUserName = null;
$currentUserRole = null;

$sessionUser = $_SESSION['user'] ?? null;

if ($sessionUser instanceof __PHP_Incomplete_Class || is_object($sessionUser)) {
    // Session cũ/không hợp lệ (ví dụ object không còn class) -> coi như chưa đăng nhập.
    unset($_SESSION['user']);
    $sessionUser = null;
}

if (is_array($sessionUser)) {
    $currentUserName = isset($sessionUser['username']) && is_scalar($sessionUser['username'])
        ? (string) $sessionUser['username']
        : null;
    $currentUserRole = isset($sessionUser['role']) && is_scalar($sessionUser['role'])
        ? (string) $sessionUser['role']
        : null;
} elseif (is_string($sessionUser) && $sessionUser !== '') {
    // Tương thích dữ liệu cũ dạng chuỗi username.
    $currentUserName = $sessionUser;
}

$isAdmin = $currentUserRole === 'admin';

$cartCount = 0;
$sessionCart = $_SESSION['cart'] ?? null;
if (is_array($sessionCart)) {
    $cartCount = count($sessionCart);
}

// Tải danh mục động từ CSDL cho menu chính (Nam, Nữ, Phụ kiện, Sản phẩm mới)
$menuCategories = [
    'all'      => [],
    'nam'      => [],
    'nu'       => [],
    'phu_kien' => [],
];
if (class_exists('CategoryModel')) {
    try {
        $menuCategoryModel = new CategoryModel();
        $menuCategories = $menuCategoryModel->getMenuCategories();
    } catch (Throwable $e) {
        // Giữ mảng rỗng nếu chưa có kết nối DB
    }
}
?>

<div class="promo-bar">
    <div class="container">
        <span class="promo-bar-text">
            <strong>GIẢM ĐẾN 50%</strong> CHO BỘ SƯU TẬP THỂ THAO MỚI &mdash; <a href="<?= BASE_URL ?>?action=products&amp;filter=sale">Xem ngay</a>
        </span>
    </div>
</div>

<header class="site-header">
    <input type="checkbox" id="nav-toggle" class="nav-toggle-input">

    <div class="container">
        <div class="header-main">

            <label class="nav-toggle-label" for="nav-toggle" aria-label="Mở menu chính">
                <span class="hamburger-bar"></span>
                <span class="hamburger-bar"></span>
                <span class="hamburger-bar"></span>
            </label>

            <a class="brand" href="<?= BASE_URL ?>">SPORTIX<span class="brand-dot">.</span></a>

            <nav class="main-nav" aria-label="Menu chính">
                <ul class="nav-menu">
                    <li>
                        <a href="<?= BASE_URL ?>">Trang chủ</a>
                    </li>

                    <li class="has-submenu">
                        <a href="<?= BASE_URL ?>?action=products&amp;gender=nam">Nam <span class="caret">&#9662;</span></a>
                        <ul class="submenu">
                            <li><a href="<?= BASE_URL ?>?action=products&amp;gender=nam">Tất cả đồ Nam</a></li>
                            <?php foreach ($menuCategories['nam'] as $cat): ?>
                                <?php
                                    $catId   = (int) ($cat['categories_id'] ?? 0);
                                    $catName = trim((string) ($cat['categories_name'] ?? ''));
                                    if ($catId <= 0 || $catName === '') continue;
                                ?>
                                <li>
                                    <a href="<?= BASE_URL ?>?action=products&amp;category_id=<?= $catId ?>&amp;gender=nam">
                                        <?= htmlspecialchars($catName, ENT_QUOTES, 'UTF-8') ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </li>

                    <li class="has-submenu">
                        <a href="<?= BASE_URL ?>?action=products&amp;gender=nu">Nữ <span class="caret">&#9662;</span></a>
                        <ul class="submenu">
                            <li><a href="<?= BASE_URL ?>?action=products&amp;gender=nu">Tất cả đồ Nữ</a></li>
                            <?php foreach ($menuCategories['nu'] as $cat): ?>
                                <?php
                                    $catId   = (int) ($cat['categories_id'] ?? 0);
                                    $catName = trim((string) ($cat['categories_name'] ?? ''));
                                    if ($catId <= 0 || $catName === '') continue;
                                ?>
                                <li>
                                    <a href="<?= BASE_URL ?>?action=products&amp;category_id=<?= $catId ?>&amp;gender=nu">
                                        <?= htmlspecialchars($catName, ENT_QUOTES, 'UTF-8') ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </li>

                    <li class="has-submenu">
                        <a href="<?= BASE_URL ?>?action=products&amp;gender=phu-kien">Phụ kiện <span class="caret">&#9662;</span></a>
                        <ul class="submenu">
                            <?php foreach ($menuCategories['phu_kien'] as $cat): ?>
                                <?php
                                    $catId   = (int) ($cat['categories_id'] ?? 0);
                                    $catName = trim((string) ($cat['categories_name'] ?? ''));
                                    if ($catId <= 0 || $catName === '') continue;
                                ?>
                                <li>
                                    <a href="<?= BASE_URL ?>?action=products&amp;category_id=<?= $catId ?>">
                                        <?= htmlspecialchars($catName, ENT_QUOTES, 'UTF-8') ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </li>

                    <li class="has-submenu">
                        <a href="<?= BASE_URL ?>?action=products&amp;filter=new">Sản phẩm mới <span class="caret">&#9662;</span></a>
                        <ul class="submenu">
                            <li><a href="<?= BASE_URL ?>?action=products&amp;filter=new">Tất cả sản phẩm mới</a></li>
                            <?php foreach ($menuCategories['all'] as $cat): ?>
                                <?php
                                    $catId   = (int) ($cat['categories_id'] ?? 0);
                                    $catName = trim((string) ($cat['categories_name'] ?? ''));
                                    if ($catId <= 0 || $catName === '') continue;
                                ?>
                                <li>
                                    <a href="<?= BASE_URL ?>?action=products&amp;filter=new&amp;category_id=<?= $catId ?>">
                                        <?= htmlspecialchars($catName, ENT_QUOTES, 'UTF-8') ?> mới
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </li>

                    <li>
                        <a class="nav-sale" href="<?= BASE_URL ?>?action=products&amp;filter=sale">Khuyến mãi</a>
                    </li>
                </ul>
            </nav>

            <form class="search-form" action="<?= BASE_URL ?>" method="get" role="search">
                <input type="hidden" name="action" value="search">
                <input class="search-input" type="text" name="keyword"
                       placeholder="Tìm kiếm sản phẩm..."
                       value="<?= htmlspecialchars($_GET['keyword'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <button class="search-btn" type="submit" aria-label="Tìm kiếm">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 16 16" fill="currentColor">
                        <path d="M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001q.044.06.098.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1 1 0 0 0-.115-.1zM12 6.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0"/>
                    </svg>
                </button>
            </form>

            <div class="header-actions">

                <?php if ($isAdmin): ?>
                    <a class="admin-link" href="<?= BASE_URL ?>?action=admin"
                       aria-label="Trang quản trị" title="Trang quản trị">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 16 16" fill="currentColor">
                            <path d="M11.5 2a1.5 1.5 0 1 0 0 3 1.5 1.5 0 0 0 0-3M9.05 3a2.5 2.5 0 0 1 4.9 0H16v1h-2.05a2.5 2.5 0 0 1-4.9 0H0V3zM4.5 7a1.5 1.5 0 1 0 0 3 1.5 1.5 0 0 0 0-3M2.05 8a2.5 2.5 0 0 1 4.9 0H16v1H6.95a2.5 2.5 0 0 1-4.9 0H0V8zm9.45 4a1.5 1.5 0 1 0 0 3 1.5 1.5 0 0 0 0-3m-2.45 1a2.5 2.5 0 0 1 4.9 0H16v1h-2.05a2.5 2.5 0 0 1-4.9 0H0v-1z"/>
                        </svg>
                        <span>Quản trị</span>
                    </a>
                <?php endif; ?>

                <div class="account-menu">
                    <?php if ($currentUserName): ?>
                        <a class="account-toggle" href="<?= BASE_URL ?>?action=order-history">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 16 16" fill="currentColor">
                                <path d="M8 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6m2-3a2 2 0 1 1-4 0 2 2 0 0 1 4 0m4 8c0 1-1 1-1 1H3s-1 0-1-1 1-4 6-4 6 3 6 4"/>
                            </svg>
                            <span class="account-name"><?= htmlspecialchars($currentUserName, ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="caret">&#9662;</span>
                        </a>
                        <ul class="account-submenu">
                            <?php if ($isAdmin): ?>
                                <li><a href="<?= BASE_URL ?>?action=admin">Trang quản trị</a></li>
                            <?php endif; ?>
                            <li><a href="<?= BASE_URL ?>?action=order-history">Lịch sử đơn hàng</a></li>
                            <li><a href="<?= BASE_URL ?>?action=logout">Đăng xuất</a></li>
                        </ul>
                    <?php else: ?>
                        <a class="account-toggle" href="<?= BASE_URL ?>?action=login">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 16 16" fill="currentColor">
                                <path d="M8 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6m2-3a2 2 0 1 1-4 0 2 2 0 0 1 4 0m4 8c0 1-1 1-1 1H3s-1 0-1-1 1-4 6-4 6 3 6 4"/>
                            </svg>
                            <span class="account-name">Tài khoản</span>
                            <span class="caret">&#9662;</span>
                        </a>
                        <ul class="account-submenu">
                            <li><a href="<?= BASE_URL ?>?action=login">Đăng nhập</a></li>
                            <li><a href="<?= BASE_URL ?>?action=register">Đăng ký</a></li>
                            <li><a href="<?= BASE_URL ?>?action=login">Đăng nhập để xem đơn hàng</a></li>
                        </ul>
                    <?php endif; ?>
                </div>

                <a class="cart-link" href="<?= BASE_URL ?>?action=cart" aria-label="Giỏ hàng">
                    <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 16 16" fill="currentColor">
                        <path d="M0 1.5A.5.5 0 0 1 .5 1H2a.5.5 0 0 1 .485.379L2.89 3H14.5a.5.5 0 0 1 .49.598l-1 5a.5.5 0 0 1-.465.401l-9.397.472L4.415 11H13a.5.5 0 0 1 0 1H4a.5.5 0 0 1-.491-.408L2.01 3.607 1.61 2H.5a.5.5 0 0 1-.5-.5M3.102 4l.84 4.479 9.144-.459L13.89 4zM5 12a2 2 0 1 0 0 4 2 2 0 0 0 0-4m7 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4"/>
                    </svg>
                    <span class="cart-count"><?= (int) $cartCount ?></span>
                </a>

            </div>
        </div>
    </div>
</header>