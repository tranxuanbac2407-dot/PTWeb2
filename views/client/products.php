<?php
$products    = $products ?? [];
$categories  = $categories ?? [];
$categoryId  = (int) ($categoryId ?? 0);
$gender      = (string) ($gender ?? '');
$filter      = (string) ($filter ?? '');
$pageHeading = (string) ($pageHeading ?? 'Tất cả sản phẩm');
$currentCat  = $currentCat ?? null;
?>

<div class="products-page py-3">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb small mb-0">
            <li class="breadcrumb-item"><a href="<?= BASE_URL ?>" class="text-decoration-none">Trang chủ</a></li>
            <li class="breadcrumb-item active" aria-current="page"><?= htmlspecialchars($pageHeading, ENT_QUOTES, 'UTF-8') ?></li>
        </ol>
    </nav>

    <!-- Tiêu đề trang -->
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3 pb-2 border-bottom">
        <div>
            <h1 class="fs-3 fw-bold mb-1"><?= htmlspecialchars($pageHeading, ENT_QUOTES, 'UTF-8') ?></h1>
            <?php if (!empty($currentCat['description'])): ?>
                <p class="text-muted small mb-0"><?= htmlspecialchars((string) $currentCat['description'], ENT_QUOTES, 'UTF-8') ?></p>
            <?php else: ?>
                <p class="text-muted small mb-0">Hiển thị <?= count($products) ?> sản phẩm phù hợp tại SPORTIX</p>
            <?php endif; ?>
        </div>
        <span class="badge bg-light text-dark border px-3 py-2"><?= count($products) ?> sản phẩm</span>
    </div>

    <!-- Thanh lọc nhanh theo danh mục động từ CSDL -->
    <?php if (!empty($categories)): ?>
        <div class="d-flex flex-wrap gap-2 mb-4">
            <?php
                $allBaseUrl = BASE_URL . '?action=products'
                    . ($filter !== '' ? '&filter=' . urlencode($filter) : '')
                    . ($gender !== '' ? '&gender=' . urlencode($gender) : '');
            ?>
            <a href="<?= htmlspecialchars($allBaseUrl, ENT_QUOTES, 'UTF-8') ?>"
               class="btn btn-sm <?= $categoryId === 0 ? 'btn-dark fw-semibold' : 'btn-outline-secondary' ?>">
                Tất cả danh mục
            </a>

            <?php foreach ($categories as $cat): ?>
                <?php
                    $cId   = (int) ($cat['categories_id'] ?? 0);
                    $cName = (string) ($cat['categories_name'] ?? '');
                    if ($cId <= 0 || $cName === '') continue;
                    $catUrl = BASE_URL . '?action=products&category_id=' . $cId
                        . ($filter !== '' ? '&filter=' . urlencode($filter) : '')
                        . ($gender !== '' ? '&gender=' . urlencode($gender) : '');
                ?>
                <a href="<?= htmlspecialchars($catUrl, ENT_QUOTES, 'UTF-8') ?>"
                   class="btn btn-sm <?= $categoryId === $cId ? 'btn-dark fw-semibold' : 'btn-outline-secondary' ?>">
                    <?= htmlspecialchars($cName, ENT_QUOTES, 'UTF-8') ?>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Lưới sản phẩm -->
    <div class="row g-3 g-lg-4">
        <?php if (!empty($products)): ?>
            <?php foreach ($products as $product): ?>
                <div class="col-6 col-md-4 col-lg-3">
                    <?php
                        $cardBadge = ($filter === 'new') ? 'new' : (($filter === 'bestseller') ? 'hot' : '');
                        require PATH_VIEW . 'partials/product-card.php';
                    ?>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="col-12">
                <div class="sx-card p-5 text-center shadow-sm">
                    <i class="bi bi-box-seam fs-1 text-muted d-block mb-2"></i>
                    <h2 class="fs-5 fw-bold mb-1">Chưa có sản phẩm nào trong mục này</h2>
                    <p class="text-muted small mb-3">Bạn hãy thử chọn danh mục khác hoặc quay lại xem toàn bộ sản phẩm của SPORTIX.</p>
                    <a href="<?= BASE_URL ?>?action=products" class="btn btn-primary btn-sm px-4">Xem tất cả sản phẩm</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
