<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';
ensure_admin_management_schema();

function admin_entity_configs(): array
{
    return [
        'blog_posts' => [
            'title' => 'Blog Posts',
            'table' => 'blog_posts',
            'fields' => ['title', 'slug', 'excerpt', 'content_html', 'image_url', 'published_at', 'sort_order', 'is_published'],
            'defaults' => ['published_at' => date('Y-m-d H:i:s'), 'sort_order' => 0, 'is_published' => 1],
        ],
        'testimonials' => [
            'title' => 'Testimonials',
            'table' => 'testimonials',
            'fields' => ['customer_name', 'quote', 'rating', 'image_url', 'product_handle', 'sort_order', 'is_enabled'],
            'defaults' => ['rating' => 5, 'sort_order' => 0, 'is_enabled' => 1],
        ],
        'faqs' => [
            'title' => 'FAQs',
            'table' => 'faqs',
            'fields' => ['question', 'answer_html', 'sort_order', 'is_enabled'],
            'defaults' => ['sort_order' => 0, 'is_enabled' => 1],
        ],
    ];
}

function admin_nav_items(): array
{
    return [
        'dashboard.php' => 'Dashboard',
        'modules/hero.php' => 'Hero Slider',
        'modules/collections.php' => 'Collections',
        'modules/products.php' => 'Products',
        'modules/content.php?entity=blog_posts' => 'Blogs',
        'modules/content.php?entity=testimonials' => 'Testimonials',
        'modules/content.php?entity=faqs' => 'FAQs',
        'modules/coupons.php' => 'Coupon Codes',
        'modules/orders.php?status=pending' => 'Pending Orders',
        'modules/orders.php?status=completed' => 'Completed Orders',
    ];
}

function admin_is_active(string $path): bool
{
    $current = ($_SERVER['PHP_SELF'] ?? '') . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '');

    return str_contains($current, $path);
}
