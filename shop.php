<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$collectionHandle = (string) request('collection', '');
$search = (string) request('search', '');
$collection = $collectionHandle ? get_collection_by_handle($collectionHandle) : null;
$allCollections = get_collections(true);
$products = get_products([
    'collection_handle' => $collectionHandle ?: null,
    'search' => $search ?: null,
]);
$resultLabel = count($products) === 1 ? '1 style' : count($products) . ' styles';
$pageTitle = $collection ? $collection['title'] . ' | ' . setting('site_name') : (($search ? 'Search results' : 'Shop') . ' | ' . setting('site_name'));
$metaDescription = $collection['description'] ?? setting('seo_description');
$bodyClass = 'shop-page';

include __DIR__ . '/includes/header.php';
?>
<section class="shop-shell page-width">
    <?php if ($flashes = get_flashes()): ?>
        <div class="flash-stack flash-stack--inline flash-stack--spaced">
            <?php foreach ($flashes as $flash): ?><div class="flash <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endforeach; ?>
        </div>
    <?php endif; ?>
    <div class="shop-hero">
        <div class="shop-hero__content">
            <span class="shop-hero__eyebrow"><?= $collection ? 'Collection Edit' : ($search ? 'Filtered Search' : 'Women Wear Collections') ?></span>
            <h1 class="page-title"><?= e($collection['title'] ?? ($search ? 'Search results' : 'Shop Women Wear')) ?></h1>
            <p class="page-copy"><?= e($collection['description'] ?? 'Explore premium SHESH FOREVER styles across curated women wear collections, from everyday dressing to wedding-ready statement pieces.') ?></p>
            <div class="shop-hero__meta">
                <span class="shop-meta-pill"><?= e($resultLabel) ?></span>
                <?php if ($collection): ?><span class="shop-meta-pill shop-meta-pill--soft">Handle: <?= e($collection['handle']) ?></span><?php endif; ?>
                <?php if ($search !== ''): ?><span class="shop-meta-pill shop-meta-pill--soft">Search: <?= e($search) ?></span><?php endif; ?>
            </div>
        </div>
        <div class="shop-hero__panel">
            <?php if (!empty($collection['banner_image_url']) || !empty($collection['image_url'])): ?>
                <img src="<?= e(media_url($collection['banner_image_url'] ?: $collection['image_url'])) ?>" alt="<?= e($collection['title'] ?? 'Collection feature') ?>" loading="lazy">
            <?php else: ?>
                <div class="shop-hero__placeholder">
                    <strong>Shesh Forever</strong>
                    <span><?= e($collection['title'] ?? 'Collection View') ?></span>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="shop-collection-chips">
        <a class="shop-chip<?= $collectionHandle === '' ? ' is-active' : '' ?>" href="<?= url('shop.php') ?>">All</a>
        <?php foreach ($allCollections as $collectionItem): ?>
            <a class="shop-chip<?= $collectionHandle === $collectionItem['handle'] ? ' is-active' : '' ?>" href="<?= url('collections/' . $collectionItem['handle']) ?>"><?= e($collectionItem['title']) ?></a>
        <?php endforeach; ?>
    </div>
    <div class="shop-toolbar shop-toolbar--panel">
        <form action="<?= url('shop.php') ?>" method="get" class="shop-filter-form">
            <div class="shop-filter-group">
                <label for="shop-collection">Collection</label>
                <select id="shop-collection" name="collection">
                    <option value="">All collections</option>
                    <?php foreach ($allCollections as $collectionItem): ?>
                        <option value="<?= e($collectionItem['handle']) ?>" <?= $collectionHandle === $collectionItem['handle'] ? 'selected' : '' ?>><?= e($collectionItem['title']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="shop-filter-group shop-filter-group--search">
                <label for="shop-search">Search</label>
                <input id="shop-search" type="search" name="search" value="<?= e($search) ?>" placeholder="Search products">
            </div>
            <div class="shop-filter-actions">
                <button type="submit">Apply filters</button>
                <?php if ($collectionHandle !== '' || $search !== ''): ?><a class="shop-clear-link" href="<?= $collection ? url('collections/' . $collection['handle']) : url('shop.php') ?>">Clear</a><?php endif; ?>
            </div>
        </form>
        <div class="shop-toolbar__summary">
            <strong><?= e($resultLabel) ?></strong>
            <span><?= $collection ? 'Inside ' . e($collection['title']) : 'Across all women wear collections' ?></span>
        </div>
    </div>
    <?php if ($products): ?>
        <div class="product-grid shop-product-grid">
            <?php foreach ($products as $product): ?>
                <?php
                $productGallery = normalize_product_gallery($product['gallery_json'] ?? '[]');
                $productImages = gallery_images_from_gallery($productGallery, $product['image_url'], 2);
                $primaryCardImage = $productImages[0] ?? $product['image_url'];
                $secondaryCardImage = $productImages[1] ?? null;
                ?>
                <article class="product-card shop-product-card">
                    <a class="product-card__image shop-product-card__image" href="<?= url('product/' . $product['handle']) ?>">
                        <?php if (!empty($primaryCardImage)): ?>
                            <img class="shop-product-card__primary" src="<?= e(media_url($primaryCardImage)) ?>" alt="<?= e($product['title']) ?>" loading="lazy">
                            <?php if ($secondaryCardImage): ?><img class="shop-product-card__secondary" src="<?= e(media_url($secondaryCardImage)) ?>" alt="<?= e($product['title']) ?>" loading="lazy"><?php endif; ?>
                        <?php else: ?>
                            <span class="shop-product-card__fallback">No image yet</span>
                        <?php endif; ?>
                    </a>
                    <div class="product-card__body">
                        <?php if (!empty($product['compare_at_price']) && (float) $product['compare_at_price'] > (float) $product['price']): ?>
                            <div class="shop-product-card__sale">Sale</div>
                        <?php endif; ?>
                        <?php if ($collection): ?><div class="shop-product-card__tag"><?= e($collection['title']) ?></div><?php endif; ?>
                        <h2 class="product-card__title"><a href="<?= url('product/' . $product['handle']) ?>"><?= e($product['title']) ?></a></h2>
                        <p class="product-card__meta"><?= e($product['product_type']) ?></p>
                        <div class="product-card__price">
                            <span><?= e(money($product['price'])) ?></span>
                            <?php if (!empty($product['compare_at_price']) && (float) $product['compare_at_price'] > (float) $product['price']): ?><s><?= e(money($product['compare_at_price'])) ?></s><?php endif; ?>
                        </div>
                        <div class="shop-card-actions">
                            <a class="button-link" href="<?= url('product/' . $product['handle']) ?>">View</a>
                            <form method="post" class="inline-form">
                                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="_action" value="add_to_cart">
                                <input type="hidden" name="product_id" value="<?= e((string) $product['id']) ?>">
                                <input type="hidden" name="quantity" value="1">
                                <input type="hidden" name="return_url" value="<?= e(current_request_uri()) ?>">
                                <button class="primary-button" type="submit">Add to cart</button>
                            </form>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state shop-empty-state">
            <strong>No products matched this view.</strong>
            <p>Try another collection or remove the search term to explore more styles.</p>
            <a class="button-link" href="<?= url('shop.php') ?>">Browse all collections</a>
        </div>
    <?php endif; ?>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
