<?php

declare(strict_types=1);

$adminTitle = 'Dashboard';
require_once __DIR__ . '/_header.php';
$stats = dashboard_stats();
$heroSlideCount = count(get_hero_slides());
?>
<div class="admin-page-header admin-page-header--hero">
    <div>
        <span class="admin-page-kicker">Minimal Control Center</span>
        <h1 class="page-title admin-page-title">Dashboard</h1>
        <p class="page-copy">A focused admin built only around the core storefront workflow: hero, catalog, content, offers, and order follow-up.</p>
    </div>
    <div class="admin-page-actions">
        <a class="button-link" href="<?= url() ?>" target="_blank" rel="noreferrer">View site</a>
        <a class="button-link" href="<?= url('admin/modules/products.php') ?>">Manage products</a>
    </div>
</div>
<div class="stats-grid">
    <article class="stat-card"><h3>Pending Orders</h3><strong><?= e((string) $stats['pending_orders']) ?></strong></article>
    <article class="stat-card"><h3>Products</h3><strong><?= e((string) $stats['products']) ?></strong></article>
    <article class="stat-card"><h3>Collections</h3><strong><?= e((string) $stats['collections']) ?></strong></article>
    <article class="stat-card"><h3>Blogs</h3><strong><?= e((string) $stats['blog_posts']) ?></strong></article>
    <article class="stat-card"><h3>Testimonials</h3><strong><?= e((string) $stats['testimonials']) ?></strong></article>
    <article class="stat-card"><h3>Completed Orders</h3><strong><?= e((string) $stats['completed_orders']) ?></strong></article>
</div>
<div class="admin-grid admin-grid--dashboard">
    <article class="admin-card admin-dashboard-card admin-card--feature">
        <div class="admin-dashboard-card__top">
            <span class="admin-dashboard-card__eyebrow">Priority queue</span>
            <span class="admin-dashboard-card__badge">First</span>
        </div>
        <div class="admin-dashboard-card__metric-wrap">
            <strong class="admin-dashboard-card__metric"><?= e((string) $stats['pending_orders']) ?></strong>
            <span class="admin-dashboard-card__metric-label">paid orders to review</span>
        </div>
        <h3>Pending Orders</h3>
        <p>Handle fresh paid Razorpay orders first so fulfilment starts quickly and the active queue stays clean.</p>
        <div class="admin-dashboard-card__tags">
            <span>Razorpay</span>
            <span>Fulfilment</span>
            <span>Daily queue</span>
        </div>
        <div class="admin-dashboard-card__footer">
            <a class="button-link" href="<?= url('admin/modules/orders.php?status=pending') ?>">Review orders</a>
            <span class="admin-dashboard-card__note">Most urgent area</span>
        </div>
    </article>
    <article class="admin-card admin-dashboard-card">
        <div class="admin-dashboard-card__top">
            <span class="admin-dashboard-card__eyebrow">Catalog</span>
            <span class="admin-dashboard-card__badge">Live</span>
        </div>
        <div class="admin-dashboard-card__metric-wrap">
            <strong class="admin-dashboard-card__metric"><?= e((string) $stats['products']) ?></strong>
            <span class="admin-dashboard-card__metric-label">products live</span>
        </div>
        <h3>Products</h3>
        <p>Update pricing, upload fresh photos, and place each product in the right collection right after order review.</p>
        <div class="admin-dashboard-card__tags">
            <span>Pricing</span>
            <span>Gallery</span>
            <span>Collections</span>
        </div>
        <div class="admin-dashboard-card__footer">
            <a class="button-link" href="<?= url('admin/modules/products.php') ?>">Manage products</a>
            <span class="admin-dashboard-card__note">Core selling area</span>
        </div>
    </article>
    <article class="admin-card admin-dashboard-card">
        <div class="admin-dashboard-card__top">
            <span class="admin-dashboard-card__eyebrow">Homepage</span>
            <span class="admin-dashboard-card__badge">Front page</span>
        </div>
        <div class="admin-dashboard-card__metric-wrap">
            <strong class="admin-dashboard-card__metric"><?= e((string) $heroSlideCount) ?></strong>
            <span class="admin-dashboard-card__metric-label">active slides</span>
        </div>
        <h3>Hero Slider</h3>
        <p>Refresh the first visual shoppers see with clear promotional slides, links, and collection-focused calls to action.</p>
        <div class="admin-dashboard-card__tags">
            <span>Banners</span>
            <span>Offers</span>
            <span>Collection links</span>
        </div>
        <div class="admin-dashboard-card__footer">
            <a class="button-link" href="<?= url('admin/modules/hero.php') ?>">Manage hero</a>
            <span class="admin-dashboard-card__note">Homepage spotlight</span>
        </div>
    </article>
    <article class="admin-card admin-dashboard-card">
        <div class="admin-dashboard-card__top">
            <span class="admin-dashboard-card__eyebrow">Content</span>
            <span class="admin-dashboard-card__badge">Story</span>
        </div>
        <div class="admin-dashboard-card__metric-wrap">
            <strong class="admin-dashboard-card__metric"><?= e((string) $stats['blog_posts']) ?></strong>
            <span class="admin-dashboard-card__metric-label">blogs published</span>
        </div>
        <h3>Editorial</h3>
        <p>Keep blogs, testimonials, and FAQs fresh so the storefront feels active and customers find answers faster.</p>
        <div class="admin-dashboard-card__tags">
            <span>Blogs</span>
            <span>Testimonials</span>
            <span>FAQs</span>
        </div>
        <div class="admin-dashboard-card__footer">
            <a class="button-link" href="<?= url('admin/modules/content.php?entity=blog_posts') ?>">Open blogs</a>
            <span class="admin-dashboard-card__note">Trust and discovery</span>
        </div>
    </article>
    <article class="admin-card admin-dashboard-card">
        <div class="admin-dashboard-card__top">
            <span class="admin-dashboard-card__eyebrow">Offers</span>
            <span class="admin-dashboard-card__badge">Promo</span>
        </div>
        <div class="admin-dashboard-card__metric-wrap">
            <strong class="admin-dashboard-card__metric">Top</strong>
            <span class="admin-dashboard-card__metric-label">notice-bar code</span>
        </div>
        <h3>Coupon Codes</h3>
        <p>Create and manage the live promo code shown in the top notice bar and applied during secure checkout.</p>
        <div class="admin-dashboard-card__tags">
            <span>Top bar</span>
            <span>Cart apply</span>
            <span>Discounts</span>
        </div>
        <div class="admin-dashboard-card__footer">
            <a class="button-link" href="<?= url('admin/modules/coupons.php') ?>">Manage coupons</a>
            <span class="admin-dashboard-card__note">Supports campaigns</span>
        </div>
    </article>
    <article class="admin-card admin-dashboard-card admin-card--muted">
        <div class="admin-dashboard-card__top">
            <span class="admin-dashboard-card__eyebrow">Archive</span>
            <span class="admin-dashboard-card__badge">Done</span>
        </div>
        <div class="admin-dashboard-card__metric-wrap">
            <strong class="admin-dashboard-card__metric"><?= e((string) $stats['completed_orders']) ?></strong>
            <span class="admin-dashboard-card__metric-label">completed orders</span>
        </div>
        <h3>Completed Orders</h3>
        <p>Move finished enquiries here so the active pending queue stays clean, focused, and easy to process each day.</p>
        <div class="admin-dashboard-card__tags">
            <span>Archive</span>
            <span>History</span>
            <span>Cleanup</span>
        </div>
        <div class="admin-dashboard-card__footer">
            <a class="button-link" href="<?= url('admin/modules/orders.php?status=completed') ?>">View completed</a>
            <span class="admin-dashboard-card__note">Past fulfilment</span>
        </div>
    </article>
</div>
<?php require_once __DIR__ . '/_footer.php'; ?>
