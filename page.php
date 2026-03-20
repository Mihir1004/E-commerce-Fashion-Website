<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$slug = (string) request('slug', '');
$legacyRedirects = [
    'home-seo' => '',
    'about-us' => 'about',
    'categories' => 'categories',
    'store-locator' => 'contact',
    'faqs' => '#faqs',
];

if (isset($legacyRedirects[$slug])) {
    redirect($legacyRedirects[$slug], 301);
}

$page = get_page_by_slug($slug);
if (!$page) {
    http_response_code(404);
    $pageTitle = 'Page not found';
    include __DIR__ . '/includes/header.php';
    echo '<section class="content-page page-width"><div class="empty-state">Page not found.</div></section>';
    include __DIR__ . '/includes/footer.php';
    return;
}
$pageTitle = $page['meta_title'] ?: ($page['title'] . ' | ' . setting('site_name'));
$metaDescription = $page['meta_description'] ?: setting('seo_description');
$bodyClass = 'content-page-shell';
include __DIR__ . '/includes/header.php';
?>
<section class="content-page page-width">
    <h1 class="page-title"><?= e($page['title']) ?></h1>
    <div class="rich-content page-rich-content"><?= $page['body_html'] ?></div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
