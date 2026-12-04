<?php
declare(strict_types=1);

$pageTitle = 'Full Menu (70 Dishes) | Zayvora Multi-Cuisine Restaurant';
require_once __DIR__ . '/includes/header.php';

$categories = getAllCategories($pdo);
$allMenuItems = getAllMenuItems($pdo);

// Group menu items by category_id
$itemsByCategory = [];
foreach ($allMenuItems as $item) {
    $catId = (int) $item['category_id'];
    if (!isset($itemsByCategory[$catId])) {
        $itemsByCategory[$catId] = [];
    }
    $itemsByCategory[$catId][] = $item;
}

// Optional pre-selected category slug from query string (?category=pakistani-food)
$requestedCategory = trim((string) ($_GET['category'] ?? 'all'));
$validSlugs = array_column($categories, 'slug');
if ($requestedCategory !== 'all' && !in_array($requestedCategory, $validSlugs, true)) {
    $requestedCategory = 'all';
}
?>

<style>
    .menu-toolbar {
        background-color: var(--ivory);
        border: 1px solid var(--border-soft);
        border-radius: var(--radius-lg);
        padding: 24px;
        box-shadow: var(--shadow-md);
        margin-top: -36px;
        position: relative;
        z-index: 10;
    }

    .menu-toolbar-top {
        display: grid;
        grid-template-columns: 1fr auto;
        gap: 16px;
        align-items: center;
        margin-bottom: 18px;
    }

    .menu-search-wrap {
        position: relative;
    }

    .menu-search-input {
        width: 100%;
        padding: 13px 18px 13px 44px;
        border-radius: var(--radius-pill);
        border: 1.5px solid var(--champagne-dark);
        background-color: var(--cream);
        font-size: 0.96rem;
        color: var(--ink-dark);
    }

    .menu-search-input:focus {
        outline: none;
        border-color: var(--emerald-deep);
        background-color: var(--ivory);
    }

    .menu-search-icon {
        position: absolute;
        left: 16px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--olive-dark);
        font-weight: 700;
        pointer-events: none;
    }

    .category-filter-bar {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
    }

    .filter-pill-btn {
        padding: 9px 18px;
        border-radius: var(--radius-pill);
        border: 1px solid var(--champagne-dark);
        background-color: var(--cream);
        color: var(--emerald-deep);
        font-size: 0.86rem;
        font-weight: 600;
        cursor: pointer;
        transition: var(--transition);
    }

    .filter-pill-btn:hover,
    .filter-pill-btn.active {
        background-color: var(--emerald-deep);
        color: var(--ivory);
        border-color: var(--emerald-deep);
    }

    .menu-category-section {
        padding: 54px 0 18px;
    }

    .category-banner-header {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        justify-content: space-between;
        gap: 14px;
        padding-bottom: 16px;
        margin-bottom: 28px;
        border-bottom: 2px solid var(--champagne-dark);
    }

    .category-count-tag {
        background-color: var(--champagne);
        color: var(--emerald-deep);
        padding: 6px 14px;
        border-radius: var(--radius-pill);
        font-size: 0.82rem;
        font-weight: 700;
    }

    .menu-items-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 24px;
    }

    .unavailable-pill {
        background-color: var(--champagne-dark);
        color: var(--ink-dark);
        padding: 6px 14px;
        border-radius: var(--radius-pill);
        font-size: 0.82rem;
        font-weight: 600;
    }

    @media (max-width: 1024px) {
        .menu-items-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media (max-width: 680px) {
        .menu-toolbar-top,
        .menu-items-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<script>
    window.INITIAL_MENU_CATEGORY = <?= json_encode($requestedCategory, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
</script>

<section class="page-banner" style="padding-bottom: 84px;">
    <div class="container">
        <span class="section-eyebrow" style="color: var(--champagne);">Seven Culinary Categories • <?= count($allMenuItems) ?> Dishes</span>
        <h1>Our Multi-Cuisine Menu</h1>
        <p>
            Explore ten freshly prepared specialties across each of our seven kitchens—Pakistani, Chinese, Italian, Desserts, Drinks, Coffee, and Tea.
        </p>
        <div class="breadcrumb-trail">
            <a href="index.php">Home</a>
            <span>/</span>
            <span>Full Menu</span>
        </div>
    </div>
</section>

<div class="container">
    <div class="menu-toolbar">
        <div class="menu-toolbar-top">
            <div class="menu-search-wrap">
                <span class="menu-search-icon" aria-hidden="true">&#128269;</span>
                <input
                    type="search"
                    id="menuSearchInput"
                    class="menu-search-input"
                    placeholder="Search dishes by name or ingredient (e.g., Biryani, Alfredo, Manchurian, Kashmiri Chai)..."
                    aria-label="Search menu dishes"
                >
            </div>
            <a href="order.php" class="btn btn-primary">
                Proceed to Order Cart (<span data-cart-count><?= getSessionCartCount() ?></span>)
            </a>
        </div>

        <div class="category-filter-bar" role="tablist" aria-label="Filter menu by category">
            <button
                type="button"
                class="filter-pill-btn js-category-filter <?= $requestedCategory === 'all' ? 'active' : '' ?>"
                data-category="all"
            >
                All Categories (<?= count($allMenuItems) ?>)
            </button>
            <?php foreach ($categories as $cat): ?>
                <?php $catItemsCount = count($itemsByCategory[(int) $cat['id']] ?? []); ?>
                <button
                    type="button"
                    class="filter-pill-btn js-category-filter <?= $requestedCategory === $cat['slug'] ? 'active' : '' ?>"
                    data-category="<?= e($cat['slug']) ?>"
                >
                    <?= e($cat['name']) ?> (<?= $catItemsCount ?>)
                </button>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<section class="section-padding bg-cream" style="padding-top: 24px;">
    <div class="container">
        <div id="menuNoResults" class="form-panel" style="display: none; text-align: center; margin-top: 32px; padding: 42px;">
            <h3 style="font-size: 1.65rem; margin-bottom: 8px;">No Matching Dishes Found</h3>
            <p style="color: var(--ink-muted); margin-bottom: 18px;">
                Try searching with another dish name or reset the category filter to view all 70 items.
            </p>
            <button
                type="button"
                class="btn btn-emerald btn-sm"
                onclick="document.getElementById('menuSearchInput').value=''; document.querySelector('.js-category-filter[data-category=&quot;all&quot;]').click();"
            >
                Reset Search &amp; Filters
            </button>
        </div>

        <?php foreach ($categories as $index => $cat): ?>
            <?php
            $catId = (int) $cat['id'];
            $catItems = $itemsByCategory[$catId] ?? [];
            ?>
            <section id="<?= e($cat['slug']) ?>" class="menu-category-section">
                <div class="category-banner-header">
                    <div>
                        <span class="section-eyebrow">Category 0<?= $index + 1 ?></span>
                        <h2 style="font-size: 2.2rem; margin: 0 0 6px;"><?= e($cat['name']) ?></h2>
                        <p style="color: var(--ink-muted); font-size: 0.94rem; margin: 0;">
                            <?= e($cat['description']) ?>
                        </p>
                    </div>
                    <span class="category-count-tag"><?= count($catItems) ?> Signature Items</span>
                </div>

                <div class="menu-items-grid">
                    <?php foreach ($catItems as $item): ?>
                        <article
                            class="luxury-card js-menu-card"
                            data-category-slug="<?= e($cat['slug']) ?>"
                            data-name="<?= e($item['name']) ?>"
                            data-desc="<?= e($item['description']) ?>"
                        >
                            <div class="card-img-box">
                                <img src="<?= e($item['image_url']) ?>" alt="<?= e($item['name']) ?>" loading="lazy">
                                <?php if (!empty($item['special_badge'])): ?>
                                    <span class="card-badge"><?= e($item['special_badge']) ?></span>
                                <?php elseif ((int) $item['is_popular'] === 1): ?>
                                    <span class="card-badge card-badge-olive">Popular</span>
                                <?php endif; ?>
                            </div>

                            <div class="card-body">
                                <div class="card-title-row">
                                    <h3 class="card-title"><?= e($item['name']) ?></h3>
                                    <span class="card-price"><?= formatPKR($item['price_pkr']) ?></span>
                                </div>

                                <p class="card-desc"><?= e($item['description']) ?></p>

                                <div class="card-footer-actions">
                                    <span style="font-size: 0.8rem; color: var(--olive-dark); font-weight: 600;">
                                        <?= e($cat['name']) ?>
                                    </span>

                                    <?php if ((int) $item['is_available'] === 1): ?>
                                        <button
                                            type="button"
                                            class="btn btn-primary btn-sm js-add-to-cart"
                                            data-id="<?= (int) $item['id'] ?>"
                                            data-name="<?= e($item['name']) ?>"
                                            data-price="<?= e((string) $item['price_pkr']) ?>"
                                            data-image="<?= e($item['image_url']) ?>"
                                            data-category="<?= e($cat['name']) ?>"
                                        >
                                            + Add to Cart
                                        </button>
                                    <?php else: ?>
                                        <span class="unavailable-pill">Currently Unavailable</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endforeach; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>