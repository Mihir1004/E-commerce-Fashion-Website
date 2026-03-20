<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = setting('seo_title');
$metaDescription = setting('seo_description');
$bodyClass = 'home-page';
$heroSlides = get_hero_slides();
$sections = get_home_sections();
$homeSeo = get_page_by_slug('home-seo');
$featuredProduct = get_featured_product();

include __DIR__ . '/includes/header.php';
?>
<?php if ($flashes = get_flashes()): ?>
    <div class="flash-stack">
        <?php foreach ($flashes as $flash): ?>
            <div class="flash <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if ($heroSlides): ?>
    <section class="hero-section">
        <div class="hero-slider" data-hero-slider>
            <div class="hero-track" data-hero-track>
                <?php foreach ($heroSlides as $slide): ?>
                    <?php
                    $heroLink = trim((string) ($slide['link_url'] ?? ''));
                    if ($heroLink === 'collections/all') {
                        $heroLink = 'collections/new-arrivals';
                    }
                    $heroLink = $heroLink !== '' && !str_starts_with($heroLink, 'http') ? url($heroLink) : $heroLink;
                    $heroTitle = trim((string) ($slide['title'] ?? ''));
                    $heroSubtitle = trim((string) ($slide['subtitle'] ?? ''));
                    $heroButton = trim((string) ($slide['button_text'] ?? ''));
                    ?>
                    <div class="hero-slide" data-hero-slide>
                        <div class="hero-slide__media">
                            <?php if ($heroLink !== ''): ?><a class="hero-slide__image-link" href="<?= e($heroLink) ?>" aria-label="<?= e($heroTitle !== '' ? $heroTitle : 'Open hero collection') ?>"><?php endif; ?>
                                <img class="hero-slide__desktop" src="<?= e($slide['desktop_image_url']) ?>" alt="<?= e($slide['title']) ?>" loading="lazy">
                                <img class="hero-slide__mobile" src="<?= e($slide['mobile_image_url'] ?: $slide['desktop_image_url']) ?>" alt="<?= e($slide['title']) ?>" loading="lazy">
                            <?php if ($heroLink !== ''): ?></a><?php endif; ?>
                            <div class="hero-slide__veil" aria-hidden="true"></div>
                            <?php if ($heroTitle !== '' || $heroSubtitle !== '' || $heroButton !== ''): ?>
                                <div class="hero-slide__content">
                                    <span class="hero-slide__eyebrow">Shesh Forever</span>
                                    <?php if ($heroTitle !== ''): ?><h2 class="hero-slide__title"><?= e($heroTitle) ?></h2><?php endif; ?>
                                    <?php if ($heroSubtitle !== ''): ?><p class="hero-slide__subtitle"><?= e($heroSubtitle) ?></p><?php endif; ?>
                                    <?php if ($heroLink !== '' && $heroButton !== ''): ?><a class="hero-slide__button" href="<?= e($heroLink) ?>"><?= e($heroButton) ?></a><?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php if (count($heroSlides) > 1): ?>
                <div class="hero-dots" data-hero-dots>
                    <?php foreach ($heroSlides as $slideIndex => $slide): ?>
                        <button
                            type="button"
                            class="hero-dot<?= $slideIndex === 0 ? ' is-active' : '' ?>"
                            data-hero-dot
                            data-slide-index="<?= e((string) $slideIndex) ?>"
                            aria-label="Go to slide <?= e((string) ($slideIndex + 1)) ?>"
                        ></button>
                    <?php endforeach; ?>
                </div>
                <div class="hero-nav">
                    <button type="button" data-hero-prev>&larr;</button>
                    <button type="button" data-hero-next>&rarr;</button>
                </div>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>

<?php foreach ($sections as $section): ?>
    <?php $config = $section['content']; ?>
    <?php if ($section['section_type'] === 'featured_collection'): ?>
        <?php
        $collection = !empty($config['collection_handle']) ? get_collection_by_handle($config['collection_handle']) : null;
        $products = !empty($config['collection_handle']) ? get_featured_collection_products($config['collection_handle'], (int) ($config['limit'] ?? 8)) : [];
        ?>
        <?php if ($collection && $products): ?>
            <section class="section-block page-width" id="faqs">
                <?php if (!empty($config['banner_image'])): ?>
                    <div class="collection-banner"><a href="<?= url('collections/' . $collection['handle']) ?>"><img src="<?= e($config['banner_image']) ?>" alt="<?= e($collection['title']) ?>" loading="lazy"></a></div>
                <?php else: ?>
                    <h2 class="section-heading"><?= e($collection['title']) ?></h2>
                    <?php if (!empty($collection['description'])): ?><p class="section-subheading"><?= e($collection['description']) ?></p><?php endif; ?>
                <?php endif; ?>
                <div class="product-grid section-grid-spacing">
                    <?php foreach ($products as $product): ?>
                        <article class="product-card">
                            <a class="product-card__image" href="<?= url('product/' . $product['handle']) ?>"><img src="<?= e($product['image_url']) ?>" alt="<?= e($product['title']) ?>" loading="lazy"></a>
                            <div class="product-card__body">
                                <h3 class="product-card__title"><a href="<?= url('product/' . $product['handle']) ?>"><?= e($product['title']) ?></a></h3>
                                <p class="product-card__meta"><?= e($product['product_type']) ?></p>
                                <div class="product-card__price">
                                    <span><?= e(money($product['price'])) ?></span>
                                    <?php if (!empty($product['compare_at_price']) && (float) $product['compare_at_price'] > (float) $product['price']): ?>
                                        <s><?= e(money($product['compare_at_price'])) ?></s>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
                <div class="section-actions section-actions--center">
                    <a class="section-button" href="<?= url('collections/' . $collection['handle']) ?>"><?= e($config['button_label'] ?? 'View all') ?></a>
                </div>
            </section>
        <?php endif; ?>
    <?php elseif ($section['section_type'] === 'collection_grid'): ?>
        <?php
        $gridCollections = [];
        if (!empty($config['handles']) && is_array($config['handles'])) {
            foreach ($config['handles'] as $handle) {
                $collection = get_collection_by_handle((string) $handle);
                if ($collection) {
                    $gridCollections[] = $collection;
                }
            }
        } else {
            $gridCollections = array_slice(get_collections(true), 0, 8);
        }
        ?>
        <?php if ($gridCollections): ?>
            <section class="section-block page-width">
                <div class="collection-grid">
                    <?php foreach ($gridCollections as $collection): ?>
                        <article class="collection-card">
                            <a class="collection-card__image" href="<?= url('collections/' . $collection['handle']) ?>"><img src="<?= e($collection['image_url']) ?>" alt="<?= e($collection['title']) ?>" loading="lazy"></a>
                            <div class="collection-card__body">
                                <h3 class="collection-card__title"><?= e($collection['title']) ?></h3>
                                <?php if (!empty($collection['card_caption'])): ?><p class="collection-card__caption"><?= e($collection['card_caption']) ?></p><?php endif; ?>
                                <a class="collection-card__link" href="<?= url('collections/' . $collection['handle']) ?>">Explore &rarr;</a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
    <?php elseif ($section['section_type'] === 'testimonials'): ?>
        <?php $testimonials = get_testimonials(); ?>
        <?php if ($testimonials): ?>
            <section class="section-block page-width">
                <h2 class="section-heading"><?= e($section['title'] ?: 'Customer Reviews?') ?></h2>
                <div class="testimonial-grid">
                    <?php foreach ($testimonials as $testimonial): ?>
                        <article class="testimonial-card">
                            <div class="testimonial-card__body">
                                <div class="testimonial-card__head">
                                    <div>
                                        <div class="testimonial-card__name"><?= e($testimonial['customer_name']) ?></div>
                                        <div class="testimonial-stars" aria-label="<?= e((string) $testimonial['rating']) ?> out of 5 stars"><?= rating_stars((int) $testimonial['rating']) ?></div>
                                    </div>
                                    <?php if (!empty($testimonial['product_handle'])): ?><a class="testimonial-link" href="<?= url('product/' . $testimonial['product_handle']) ?>" aria-label="View reviewed product">&rarr;</a><?php endif; ?>
                                </div>
                                <p class="testimonial-card__copy"><?= e($testimonial['quote']) ?></p>
                            </div>
                            <?php if (!empty($testimonial['image_url'])): ?><div class="testimonial-card__image"><img src="<?= e($testimonial['image_url']) ?>" alt="<?= e($testimonial['customer_name']) ?>" loading="lazy"></div><?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
    <?php elseif ($section['section_type'] === 'featured_product' && $featuredProduct): ?>
        <section class="section-block page-width">
            <div class="feature-product">
                <div><img src="<?= e($featuredProduct['image_url']) ?>" alt="<?= e($featuredProduct['title']) ?>" loading="lazy"></div>
                <div>
                    <div class="feature-product__eyebrow"><?= e($section['title'] ?: 'Highlight of the week') ?></div>
                    <h2 class="feature-product__title"><?= e($featuredProduct['title']) ?></h2>
                    <div class="product-card__price">
                        <span><?= e(money($featuredProduct['price'])) ?></span>
                        <?php if (!empty($featuredProduct['compare_at_price']) && (float) $featuredProduct['compare_at_price'] > (float) $featuredProduct['price']): ?>
                            <s><?= e(money($featuredProduct['compare_at_price'])) ?></s>
                        <?php endif; ?>
                    </div>
                    <div class="feature-product__meta"><?= $featuredProduct['excerpt'] ?></div>
                    <?php $gallery = $featuredProduct['gallery']; ?>
                    <?php if (!empty($gallery['spec_groups']) && is_array($gallery['spec_groups'])): ?>
                        <?php foreach ($gallery['spec_groups'] as $group): ?>
                            <div class="product-specs__card product-specs__card--stacked">
                                <h3><?= e($group['title'] ?? '') ?></h3>
                                <ul>
                                    <?php foreach (($group['items'] ?? []) as $item): ?>
                                        <li><?= e($item) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    <div class="section-actions"><a class="section-button" href="<?= url('product/' . $featuredProduct['handle']) ?>">View Product</a></div>
                </div>
            </div>
        </section>
    <?php elseif ($section['section_type'] === 'blog_posts'): ?>
        <?php $posts = get_blog_posts((int) ($config['limit'] ?? 3)); ?>
        <?php if ($posts): ?>
            <section class="section-block page-width">
                <h2 class="section-heading"><?= e($section['title'] ?: 'Blog posts') ?></h2>
                <div class="blog-grid">
                    <?php foreach ($posts as $post): ?>
                        <article class="blog-card">
                            <a class="blog-card__image" href="<?= url('blogs/' . $post['slug']) ?>"><img src="<?= e($post['image_url']) ?>" alt="<?= e($post['title']) ?>" loading="lazy"></a>
                            <div class="blog-card__body">
                                <div class="blog-card__meta"><?= e(date('F d, Y', strtotime((string) $post['published_at']))) ?></div>
                                <h3 class="blog-card__title"><a href="<?= url('blogs/' . $post['slug']) ?>"><?= e($post['title']) ?></a></h3>
                                <p class="blog-card__meta"><?= e($post['excerpt']) ?></p>
                                <a class="blog-card__link" href="<?= url('blogs/' . $post['slug']) ?>">Read more &rarr;</a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
                <div class="section-actions section-actions--center"><a class="section-button" href="<?= url('blog') ?>">View all</a></div>
            </section>
        <?php endif; ?>
    <?php elseif ($section['section_type'] === 'store_banner'): ?>
        <section class="section-block page-width">
            <div class="store-banner">
                <a href="<?= e($config['link_url'] ?? setting('google_maps_url')) ?>" target="_blank" rel="noreferrer">
                    <picture>
                        <?php if (!empty($config['mobile_image'])): ?><source media="(max-width: 768px)" srcset="<?= e($config['mobile_image']) ?>"><?php endif; ?>
                        <img src="<?= e($config['desktop_image'] ?? '') ?>" alt="Store banner" loading="lazy">
                    </picture>
                </a>
            </div>
        </section>
    <?php elseif ($section['section_type'] === 'seo_content' && $homeSeo): ?>
        <section class="section-block page-width">
            <div class="rich-content rich-content--home"><?= $homeSeo['body_html'] ?></div>
        </section>
    <?php elseif ($section['section_type'] === 'faq'): ?>
        <?php $faqs = get_faqs(); ?>
        <?php if ($faqs): ?>
            <section class="section-block page-width home-faq-section">
                <div class="home-faq-shell">
                    <div class="home-faq-head">
                        <span class="home-faq-kicker">Customer Help</span>
                        <h2 class="section-heading home-faq-title"><?= e($section['title'] ?: 'Frequently Asked Questions') ?></h2>
                        <p class="section-subheading home-faq-subtitle">Browse the most common questions about orders, brand trust, product types, and shopping with SHESH FOREVER.</p>
                    </div>
                    <div class="faq-list">
                        <?php foreach ($faqs as $faq): ?>
                            <article class="faq-item" data-faq-item>
                                <button class="faq-trigger" type="button" data-faq-trigger>
                                    <span><?= e($faq['question']) ?></span>
                                    <span>+</span>
                                </button>
                                <div class="faq-content"><?= $faq['answer_html'] ?></div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>
        <?php endif; ?>
    <?php endif; ?>
<?php endforeach; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
