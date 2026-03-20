<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$page = get_page_by_slug('about-us');
$settings = site_settings();
$pageTitle = ($page['title'] ?? 'About Us') . ' | ' . setting('site_name');
$metaDescription = strip_tags((string) ($page['excerpt'] ?? setting('seo_description')));
$bodyClass = 'content-page-shell about-page';
$aboutTitle = $page['title'] ?? 'About Us';
$aboutExcerpt = trim((string) ($page['excerpt'] ?? ''));
$brandHighlights = [
    ['label' => 'Crafted For', 'value' => 'Modern women with a love for graceful statement dressing'],
    ['label' => 'Signature Mood', 'value' => 'Ethnic elegance, festive polish, and soft power silhouettes'],
    ['label' => 'Based In', 'value' => setting('store_address')],
];
include __DIR__ . '/includes/header.php';
?>
<section class="about-shell page-width">
    <div class="about-hero">
        <div class="about-hero__copy">
            <span class="about-hero__eyebrow">Our Story</span>
            <h1 class="page-title about-hero__title"><?= e($aboutTitle) ?></h1>
            <p class="about-hero__lead"><?= e($aboutExcerpt !== '' ? $aboutExcerpt : 'Discover the story, craftsmanship, and styling direction behind SHESH FOREVER.') ?></p>
            <div class="about-hero__highlights">
                <?php foreach ($brandHighlights as $highlight): ?>
                    <article class="about-highlight-card">
                        <span><?= e($highlight['label']) ?></span>
                        <strong><?= e($highlight['value']) ?></strong>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="about-hero__visual">
            <div class="about-hero__visual-card">
                <img src="<?= e(media_url($settings['logo_url'])) ?>" alt="<?= e($settings['site_name']) ?>">
                <div class="about-hero__quote">
                    <strong>Shesh Forever</strong>
                    <p>Beautifully balanced women wear designed for celebrations, confidence, and everyday elegance.</p>
                </div>
            </div>
        </div>
    </div>
    <div class="about-story-grid">
        <article class="about-story-card about-story-card--accent">
            <span class="about-story-card__kicker">Brand Philosophy</span>
            <h2>Designed to feel elevated, feminine, and memorable.</h2>
            <p>SHESH FOREVER brings together rooted craftsmanship, expressive color stories, and silhouettes that help women feel graceful and confident across everyday moments and big occasions.</p>
        </article>
        <article class="about-story-card">
            <span class="about-story-card__kicker">What We Value</span>
            <h2>Detail, comfort, and occasion-ready styling.</h2>
            <p>Every collection is shaped around wearable beauty, polished finishing, and a sense of modern Indian dressing that feels timeless rather than trend-driven.</p>
        </article>
    </div>
    <div class="rich-content page-rich-content about-rich-content"><?= $page['body_html'] ?? '<p>Discover the story, craftsmanship, and styling direction behind SHESH FOREVER.</p>' ?></div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
