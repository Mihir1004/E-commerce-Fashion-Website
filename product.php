<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$slug = (string) request('slug', '');
$product = get_product_by_slug($slug);
if (!$product) {
    http_response_code(404);
    $pageTitle = 'Product not found';
    include __DIR__ . '/includes/header.php';
    echo '<section class="page-width product-shell"><div class="empty-state">Product not found.</div></section>';
    include __DIR__ . '/includes/footer.php';
    return;
}
$pageTitle = $product['title'] . ' | ' . setting('site_name');
$metaDescription = strip_tags((string) ($product['excerpt'] ?: setting('seo_description')));
$relatedProducts = get_related_products((int) $product['id']);
$galleryImages = $product['gallery_images'] ?? gallery_images_from_gallery($product['gallery'] ?? [], $product['image_url']);
$bodyClass = 'product-page';
include __DIR__ . '/includes/header.php';
?>
<section class="product-shell page-width">
    <?php if ($flashes = get_flashes()): ?>
        <div class="flash-stack flash-stack--inline flash-stack--spaced">
            <?php foreach ($flashes as $flash): ?><div class="flash <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endforeach; ?>
        </div>
    <?php endif; ?>
    <div class="product-shell__grid">
        <div class="product-gallery" data-product-gallery>
            <div class="product-gallery__main">
                <img src="<?= e(media_url($galleryImages[0] ?? $product['image_url'])) ?>" alt="<?= e($product['title']) ?>" data-product-main-image>
            </div>
            <?php if ($galleryImages !== []): ?>
                <div class="product-gallery__thumbs">
                    <?php foreach (array_slice($galleryImages, 0, 4) as $imageIndex => $image): ?>
                        <button
                            class="product-gallery__thumb<?= $imageIndex === 0 ? ' is-active' : '' ?>"
                            type="button"
                            data-product-thumb
                            data-image-src="<?= e(media_url($image)) ?>"
                            aria-label="View image <?= e((string) ($imageIndex + 1)) ?>"
                        >
                            <img src="<?= e(media_url($image)) ?>" alt="<?= e($product['title']) ?>" loading="lazy">
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <div class="product-summary">
            <div class="product-summary__eyebrow"><?= e($product['product_type']) ?></div>
            <h1><?= e($product['title']) ?></h1>
            <div class="product-summary__price">
                <span><?= e(money($product['price'])) ?></span>
                <?php if (!empty($product['compare_at_price']) && (float) $product['compare_at_price'] > (float) $product['price']): ?><s><?= e(money($product['compare_at_price'])) ?></s><?php endif; ?>
            </div>
            <?php if (!empty($product['excerpt'])): ?><div class="product-summary__excerpt"><?= $product['excerpt'] ?></div><?php endif; ?>
            <?php if (!empty($product['gallery']['spec_groups']) && is_array($product['gallery']['spec_groups'])): ?>
                <div class="product-specs">
                    <?php foreach ($product['gallery']['spec_groups'] as $group): ?>
                        <div class="product-specs__card">
                            <h3><?= e($group['title'] ?? '') ?></h3>
                            <ul>
                                <?php foreach (($group['items'] ?? []) as $item): ?><li><?= e($item) ?></li><?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <?php if (!empty($product['description_html'])): ?><div class="product-summary__description"><?= $product['description_html'] ?></div><?php endif; ?>
            <div class="product-summary__actions">
                <form method="post" class="inline-form">
                    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="_action" value="add_to_cart">
                    <input type="hidden" name="product_id" value="<?= e((string) $product['id']) ?>">
                    <input type="hidden" name="quantity" value="1">
                    <input type="hidden" name="return_url" value="<?= e(current_request_uri()) ?>">
                    <button class="primary-button" type="submit">Add to cart</button>
                </form>
                <a class="button-link" href="<?= url('cart') ?>">View cart</a>
            </div>
        </div>
    </div>
    <?php if ($relatedProducts): ?>
        <div class="related-products">
            <h2 class="section-heading">You May Also Like</h2>
            <div class="product-grid">
                <?php foreach ($relatedProducts as $related): ?>
                    <article class="product-card">
                        <a class="product-card__image" href="<?= url('product/' . $related['handle']) ?>"><img src="<?= e($related['image_url']) ?>" alt="<?= e($related['title']) ?>" loading="lazy"></a>
                        <div class="product-card__body">
                            <h3 class="product-card__title"><a href="<?= url('product/' . $related['handle']) ?>"><?= e($related['title']) ?></a></h3>
                            <div class="product-card__price"><span><?= e(money($related['price'])) ?></span></div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
