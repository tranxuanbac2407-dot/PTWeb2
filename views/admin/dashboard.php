<?php
require_once __DIR__ . '/partials/guard.php';

$adminName = $adminUser['username'] ?? 'Admin';
?>

<div class="admin-page-heading">
    <div>
        <h2>Xin chào, <?= htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8') ?>!</h2>
        <p>Chào mừng bạn đến với khu vực quản trị website SPORTIX.</p>
    </div>
    <a class="admin-page-heading-link" href="<?= BASE_URL ?>">
        <i class="bi bi-globe2" aria-hidden="true"></i>
        Xem website
    </a>
</div>

<!-- ============ Thẻ thống kê tổng quan ============ -->
<section class="admin-section admin-section--dashboard-stats">
    <div class="admin-section-heading">
        <h3>Thống kê tổng quan</h3>
    </div>

    <div class="row g-3 g-xl-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <article class="admin-stat-card">
                <span class="admin-stat-icon admin-stat-icon--categories">
                    <i class="bi bi-tags" aria-hidden="true"></i>
                </span>
                <p class="admin-stat-label">Tổng số danh mục</p>
                <p class="admin-stat-value"><?= isset($totalCategories) ? (int) $totalCategories : '&mdash;' ?></p>
                <p class="admin-stat-note"><?= isset($totalCategories) ? 'Danh mục đang hoạt động' : 'Chưa có dữ liệu thống kê' ?></p>
            </article>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <article class="admin-stat-card">
                <span class="admin-stat-icon admin-stat-icon--products">
                    <i class="bi bi-box-seam" aria-hidden="true"></i>
                </span>
                <p class="admin-stat-label">Tổng số sản phẩm</p>
                <p class="admin-stat-value"><?= isset($totalProducts) ? (int) $totalProducts : '&mdash;' ?></p>
                <p class="admin-stat-note"><?= isset($totalProducts) ? 'Sản phẩm trong kho' : 'Chưa có dữ liệu thống kê' ?></p>
            </article>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <article class="admin-stat-card">
                <span class="admin-stat-icon admin-stat-icon--users">
                    <i class="bi bi-people" aria-hidden="true"></i>
                </span>
                <p class="admin-stat-label">Tổng số tài khoản</p>
                <p class="admin-stat-value"><?= isset($totalUser) ? (int) $totalUser : '&mdash;' ?></p>
                <p class="admin-stat-note"><?= isset($totalUser) ? 'Số tài khoản truy cập' : 'Chưa có dữ liệu thống kê' ?></p>
            </article>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <article class="admin-stat-card">
                <span class="admin-stat-icon admin-stat-icon--orders">
                    <i class="bi bi-receipt" aria-hidden="true"></i>
                </span>
                <p class="admin-stat-label">Tổng số đơn hàng</p>
                <p class="admin-stat-value"><?= isset($totalOrders) ? (int) $totalOrders : '&mdash;' ?></p>
                <p class="admin-stat-note"><?= isset($totalOrders) ? 'Đơn hàng trên hệ thống' : 'Chưa có dữ liệu thống kê' ?></p>
            </article>
        </div>
    </div>
</section>
