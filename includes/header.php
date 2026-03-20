<?php

declare(strict_types=1);

$settings = site_settings();
$pageTitle = $pageTitle ?? $settings['seo_title'];
$metaDescription = $metaDescription ?? $settings['seo_description'];
$bodyClass = $bodyClass ?? '';
$announcements = get_announcements();
$headerCollections = get_collections(true);
$searchIndex = array_map(
    static fn (array $product): array => [
        'title' => $product['title'],
        'price' => money($product['price']),
        'url' => url('product/' . $product['handle']),
    ],
    array_slice(get_products(['sort' => 'p.id DESC', 'limit' => 120]), 0, 120)
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($metaDescription) ?>">
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <meta property="og:description" content="<?= e($metaDescription) ?>">
    <meta property="og:type" content="website">
    <meta property="og:image" content="<?= e(media_url($settings['logo_url'])) ?>">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        cream: '#fff0ea',
                        blush: '#ffdce4',
                        olive: '#7f1d45',
                        burgundy: '#c9446c',
                        ink: '#24131b'
                    },
                    fontFamily: {
                        sans: ['Montserrat', 'sans-serif'],
                        serif: ['"Bodoni Moda"', 'serif']
                    },
                    boxShadow: {
                        soft: '0 18px 40px rgba(0,0,0,0.08)'
                    }
                }
            }
        };
        window.siteSearchIndex = <?= json_encode($searchIndex, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bodoni+Moda:wght@400;500;600;700&family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset_url('assets/css/main.css') ?>?v=<?= e(APP_VERSION) ?>">
</head>
<body class="site-shell <?= e($bodyClass) ?>">
<?php if ($announcements): ?>
    <div class="announcement-bar" data-announcement-bar>
        <div class="announcement-track" data-announcement-track>
            <div class="announcement-sequence">
                <?php foreach ($announcements as $message): ?>
                    <span class="announcement-item"><?= e($message) ?></span>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
<?php endif; ?>
<header class="site-header" data-site-header>
    <div class="site-header__inner">
        <button class="mobile-toggle" type="button" data-mobile-toggle aria-label="Open menu" aria-expanded="false" aria-controls="site-mobile-nav">
            <span></span><span></span><span></span>
        </button>
        <a class="site-logo" href="<?= url() ?>">
            <img src="<?= e(media_url($settings['logo_url'])) ?>" alt="<?= e($settings['site_name']) ?>">
        </a>
        <nav class="site-nav" id="site-mobile-nav" data-mobile-nav>
            <div class="site-nav__group has-dropdown">
                <button class="site-nav__link" type="button">All Collections</button>
                <div class="site-nav__dropdown">
                    <?php foreach ($headerCollections as $collection): ?>
                        <a href="<?= url('collections/' . $collection['handle']) ?>"><?= e($collection['title']) ?></a>
                    <?php endforeach; ?>
                </div>
            </div>
            <a class="site-nav__link" href="<?= url('shop.php') ?>">Shop</a>
            <a class="site-nav__link" href="<?= url('categories') ?>">Categories</a>
            <a class="site-nav__link" href="<?= url('blog') ?>">Blogs</a>
            <a class="site-nav__link" href="<?= url('order-history.php') ?>">Order History</a>
            <a class="site-nav__link" href="<?= url('about') ?>">About</a>
            <a class="site-nav__link" href="<?= url('contact') ?>">Contact</a>
        </nav>
        <div class="site-header__actions">
            <button class="header-icon" type="button" data-open-search aria-label="Search">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
            <a class="header-icon" href="<?= url('contact') ?>" aria-label="Contact us">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6.5A2.5 2.5 0 016.5 4h11A2.5 2.5 0 0120 6.5v11a2.5 2.5 0 01-2.5 2.5h-11A2.5 2.5 0 014 17.5zm2.4.5l5.08 4.24a.8.8 0 001.04 0L17.6 7" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </a>
            <a class="header-icon cart-link" href="<?= url('cart') ?>" aria-label="Cart">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6h15l-1.5 9h-11zM6 6L4.5 3H2m7 17a1 1 0 100 2 1 1 0 000-2zm8 0a1 1 0 100 2 1 1 0 000-2z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                <span><?= cart_count() ?></span>
            </a>
        </div>
    </div>
</header>
<div class="search-modal" data-search-modal hidden>
    <div class="search-modal__panel">
        <button class="search-close" type="button" data-close-search aria-label="Close search">&times;</button>
        <form class="search-form" action="<?= url('shop.php') ?>" method="get">
            <input type="search" name="search" placeholder="Search SHESH FOREVER styles" autocomplete="off" data-search-input>
            <button type="submit">Search</button>
        </form>
        <div class="search-results" data-search-results></div>
    </div>
</div>
<main>
