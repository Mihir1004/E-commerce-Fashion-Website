<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$posts = get_blog_posts(24);
$featuredPost = $posts[0] ?? null;
$latestPosts = array_slice($posts, 1);
$totalPosts = count($posts);
$pageTitle = 'Blog posts | ' . setting('site_name');
$metaDescription = 'Read SHESH FOREVER styling notes, festive outfit guides and editorial stories.';
$bodyClass = 'blog-index-page';
include __DIR__ . '/includes/header.php';
?>
<section class="content-page page-width blog-landing">
    <div class="blog-hero">
        <div class="blog-hero__copy">
            <span class="blog-hero__eyebrow">SHESH FOREVER Journal</span>
            <h1 class="page-title">Style stories with a richer editorial feel.</h1>
            <p class="page-copy">Explore styling notes, celebration dressing ideas, and brand-led fashion stories shaped to feel polished, immersive, and worth spending time with.</p>
            <div class="blog-hero__stats">
                <div class="blog-hero__stat">
                    <strong><?= e((string) $totalPosts) ?></strong>
                    <span>Published stories</span>
                </div>
                <div class="blog-hero__stat">
                    <strong>Editorial</strong>
                    <span>Occasion wear edits, festive notes, and outfit inspiration</span>
                </div>
                <div class="blog-hero__stat">
                    <strong>Shesh Forever</strong>
                    <span>Brand-rooted fashion perspective with a softer luxury mood</span>
                </div>
            </div>
            <div class="blog-hero__curation">
                <article class="blog-curation-card">
                    <span>Trending Reads</span>
                    <strong>Wedding wear guides, festive edits, and women wear styling ideas.</strong>
                </article>
                <article class="blog-curation-card">
                    <span>Editorial Tone</span>
                    <strong>Designed to feel warm, fashion-led, and easier to explore at a glance.</strong>
                </article>
            </div>
        </div>
        <?php if ($featuredPost): ?>
            <article class="blog-featured-card">
                <a class="blog-featured-card__media" href="<?= url('blogs/' . $featuredPost['slug']) ?>">
                    <img src="<?= e(media_url($featuredPost['image_url'])) ?>" alt="<?= e($featuredPost['title']) ?>" loading="lazy">
                    <div class="blog-featured-card__overlay"></div>
                </a>
                <div class="blog-featured-card__body">
                    <div class="blog-featured-card__meta">
                        <span>Featured article</span>
                        <span><?= e(date('F d, Y', strtotime((string) $featuredPost['published_at']))) ?></span>
                    </div>
                    <h2 class="blog-featured-card__title">
                        <a href="<?= url('blogs/' . $featuredPost['slug']) ?>"><?= e($featuredPost['title']) ?></a>
                    </h2>
                    <p class="blog-featured-card__excerpt"><?= e($featuredPost['excerpt']) ?></p>
                    <div class="blog-featured-card__footer">
                        <span class="blog-featured-card__pill">Editor’s pick</span>
                        <a class="blog-card__link" href="<?= url('blogs/' . $featuredPost['slug']) ?>">Read featured story &rarr;</a>
                    </div>
                </div>
            </article>
        <?php endif; ?>
    </div>

    <?php if ($latestPosts): ?>
        <div class="blog-section-header">
            <div>
                <span class="blog-hero__eyebrow">Latest Articles</span>
                <h2 class="section-heading blog-section-header__title">Fresh reads from the SHESH FOREVER editorial desk</h2>
            </div>
        </div>
        <div class="blog-page-grid">
            <?php foreach ($latestPosts as $post): ?>
                <article class="blog-card blog-card--editorial">
                    <a class="blog-card__image" href="<?= url('blogs/' . $post['slug']) ?>"><img src="<?= e(media_url($post['image_url'])) ?>" alt="<?= e($post['title']) ?>" loading="lazy"></a>
                    <div class="blog-card__body">
                        <div class="blog-card__meta blog-card__meta--split">
                            <span><?= e(date('F d, Y', strtotime((string) $post['published_at']))) ?></span>
                            <span>Journal</span>
                        </div>
                        <h2 class="blog-card__title"><a href="<?= url('blogs/' . $post['slug']) ?>"><?= e($post['title']) ?></a></h2>
                        <p class="blog-card__meta"><?= e($post['excerpt']) ?></p>
                        <div class="blog-card__footer">
                            <span class="blog-card__tag">Journal</span>
                            <a class="blog-card__link" href="<?= url('blogs/' . $post['slug']) ?>">Read article &rarr;</a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
