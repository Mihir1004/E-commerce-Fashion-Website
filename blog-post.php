<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$slug = (string) request('slug', '');
$post = get_blog_post_by_slug($slug);
if (!$post) {
    http_response_code(404);
    $pageTitle = 'Blog post not found';
    include __DIR__ . '/includes/header.php';
    echo '<section class="content-page page-width"><div class="empty-state">Blog post not found.</div></section>';
    include __DIR__ . '/includes/footer.php';
    return;
}
$pageTitle = $post['title'] . ' | ' . setting('site_name');
$metaDescription = $post['excerpt'];
$bodyClass = 'blog-article-page';
$relatedPosts = array_values(array_filter(
    get_blog_posts(4),
    static fn (array $item): bool => (int) ($item['id'] ?? 0) !== (int) ($post['id'] ?? 0)
));
include __DIR__ . '/includes/header.php';
?>
<section class="content-page page-width blog-article">
    <div class="blog-article__hero">
        <div class="blog-article__meta">
            <span class="blog-article__chip">SHESH FOREVER Journal</span>
            <span><?= e(date('F d, Y', strtotime((string) $post['published_at']))) ?></span>
            <span>Editorial</span>
        </div>
        <h1 class="page-title"><?= e($post['title']) ?></h1>
        <?php if (!empty($post['excerpt'])): ?><p class="page-copy blog-article__excerpt"><?= e($post['excerpt']) ?></p><?php endif; ?>
        <div class="blog-article__summary-cards">
            <article class="blog-article__summary-card">
                <span>Category</span>
                <strong>Editorial story</strong>
            </article>
            <article class="blog-article__summary-card">
                <span>Mood</span>
                <strong>Occasion wear, styling, and brand inspiration</strong>
            </article>
            <article class="blog-article__summary-card">
                <span>Reading mood</span>
                <strong>Easy editorial read</strong>
            </article>
        </div>
    </div>
    <?php if (!empty($post['image_url'])): ?>
        <div class="blog-article__media">
            <img src="<?= e(media_url($post['image_url'])) ?>" alt="<?= e($post['title']) ?>" loading="lazy">
        </div>
    <?php endif; ?>
    <div class="rich-content blog-article__content">
        <?= $post['content_html'] ?>
    </div>
    <?php if ($relatedPosts): ?>
        <div class="blog-related">
            <div class="blog-section-header">
                <div>
                    <span class="blog-hero__eyebrow">Continue Reading</span>
                    <h2 class="section-heading blog-section-header__title">More fashion notes and SHESH FOREVER stories</h2>
                </div>
            </div>
            <div class="blog-page-grid">
                <?php foreach (array_slice($relatedPosts, 0, 3) as $relatedPost): ?>
                    <article class="blog-card blog-card--editorial">
                        <a class="blog-card__image" href="<?= url('blogs/' . $relatedPost['slug']) ?>"><img src="<?= e(media_url($relatedPost['image_url'])) ?>" alt="<?= e($relatedPost['title']) ?>" loading="lazy"></a>
                        <div class="blog-card__body">
                            <div class="blog-card__meta blog-card__meta--split">
                                <span><?= e(date('F d, Y', strtotime((string) $relatedPost['published_at']))) ?></span>
                                <span>Journal</span>
                            </div>
                            <h2 class="blog-card__title"><a href="<?= url('blogs/' . $relatedPost['slug']) ?>"><?= e($relatedPost['title']) ?></a></h2>
                            <p class="blog-card__meta"><?= e($relatedPost['excerpt']) ?></p>
                            <div class="blog-card__footer">
                                <span class="blog-card__tag">Related story</span>
                                <a class="blog-card__link" href="<?= url('blogs/' . $relatedPost['slug']) ?>">Open story &rarr;</a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
