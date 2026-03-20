<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$page = get_page_by_slug('categories');
$collections = array_slice(get_collections(true), 0, 12);
$pageTitle = 'Categories | ' . setting('site_name');
$metaDescription = 'Explore SHESH FOREVER women wear collections including Kurti Sets, Sarees, Dresses, Jumpsuits, Co-ord Sets and wedding wear edits.';
$bodyClass = 'content-page-shell';
include __DIR__ . '/includes/header.php';
?>
<section class="content-page page-width">
    <h1 class="page-title">Categories</h1>
    <?php if ($page && !empty($page['body_html'])): ?><div class="rich-content service-intro"><?= $page['body_html'] ?></div><?php endif; ?>
    <div class="collection-grid">
        <?php foreach ($collections as $collection): ?>
            <article class="collection-card">
                <a class="collection-card__image" href="<?= url('collections/' . $collection['handle']) ?>"><img src="<?= e($collection['image_url']) ?>" alt="<?= e($collection['title']) ?>" loading="lazy"></a>
                <div class="collection-card__body">
                    <h2 class="collection-card__title"><?= e($collection['title']) ?></h2>
                    <p class="collection-card__caption"><?= e($collection['card_caption'] ?: truncate_text((string) $collection['description'], 80)) ?></p>
                    <a class="collection-card__link" href="<?= url('collections/' . $collection['handle']) ?>">Shop now &rarr;</a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
