<?php

declare(strict_types=1);

$settings = site_settings();
$footerPages = footer_policy_pages();
$socialLinks = footer_social_links();
?>
</main>
<footer class="site-footer" style="background-image:url('<?= e($settings['footer_background']) ?>')">
    <div class="site-footer__grid">
        <div class="site-footer__brand">
            <h3>SHESH FOREVER</h3>
            <p><?= e($settings['footer_about']) ?></p>
            <?php if ($socialLinks): ?>
                <div class="site-footer__socials">
                    <?php foreach ($socialLinks as $link): ?>
                        <a class="site-footer__social-card" href="<?= e($link['url']) ?>" target="_blank" rel="noreferrer" aria-label="<?= e($link['label']) ?>">
                            <span class="site-footer__social-icon" aria-hidden="true">
                                <?php if ($link['platform'] === 'instagram'): ?>
                                    <svg viewBox="0 0 24 24"><rect x="3.5" y="3.5" width="17" height="17" rx="5" ry="5" fill="none" stroke="currentColor" stroke-width="1.8"/><circle cx="12" cy="12" r="4.2" fill="none" stroke="currentColor" stroke-width="1.8"/><circle cx="17.4" cy="6.6" r="1.1" fill="currentColor"/></svg>
                                <?php elseif ($link['platform'] === 'facebook'): ?>
                                    <svg viewBox="0 0 24 24"><path d="M13.2 20v-6.6h2.5l.4-2.9h-2.9V8.7c0-.9.3-1.5 1.6-1.5H16V4.6c-.5-.1-1.2-.2-2.2-.2-2.2 0-3.7 1.3-3.7 3.9v2.2H7.7v2.9h2.4V20z" fill="currentColor"/></svg>
                                <?php else: ?>
                                    <svg viewBox="0 0 24 24"><path d="M21 7.2a2.6 2.6 0 0 0-1.8-1.8C17.6 5 12 5 12 5s-5.6 0-7.2.4A2.6 2.6 0 0 0 3 7.2 27.8 27.8 0 0 0 2.6 12c0 1.7.1 3.3.4 4.8a2.6 2.6 0 0 0 1.8 1.8C6.4 19 12 19 12 19s5.6 0 7.2-.4a2.6 2.6 0 0 0 1.8-1.8c.3-1.5.4-3.1.4-4.8s-.1-3.3-.4-4.8z" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M10 15.4V8.6l5.4 3.4z" fill="currentColor"/></svg>
                                <?php endif; ?>
                            </span>
                            <span class="site-footer__social-copy">
                                <strong><?= e($link['label']) ?></strong>
                                <small><?= e($link['handle']) ?></small>
                            </span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <div class="site-footer__column">
            <h3>Explore</h3>
            <ul>
                <li><a href="<?= url('about') ?>">About Us</a></li>
                <li><a href="<?= url('contact') ?>">Contact Us</a></li>
                <li><a href="<?= url('blog') ?>">Blogs</a></li>
                <li><a href="<?= url('categories') ?>">Categories</a></li>
            </ul>
        </div>
        <div class="site-footer__column">
            <h3>Policies</h3>
            <ul>
                <?php foreach ($footerPages as $page): ?>
                    <li><a href="<?= url('page/' . $page['slug']) ?>"><?= e($page['title']) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <div class="site-footer__column">
            <h3>Support</h3>
            <ul>
                <li><a href="tel:<?= e(phone_href($settings['primary_phone'])) ?>"><?= e($settings['primary_phone']) ?></a></li>
                <li><a href="mailto:<?= e($settings['primary_email']) ?>"><?= e($settings['primary_email']) ?></a></li>
                <li><a href="<?= e($settings['google_maps_url']) ?>" target="_blank" rel="noreferrer">Store Locator</a></li>
                <li><?= e($settings['store_address']) ?></li>
            </ul>
        </div>
    </div>
    <div class="site-footer__bottom">
        <small>&copy; <?= date('Y') ?> <?= e($settings['site_name']) ?></small>
        <small>Built in Core PHP, MySQL, Tailwind CSS and JavaScript</small>
    </div>
    <a class="floating-whatsapp" href="<?= e($settings['whatsapp_url']) ?>" target="_blank" rel="noreferrer">
        <img src="<?= e(media_url($settings['footer_whatsapp_icon'])) ?>" alt="WhatsApp support">
    </a>
    <button class="back-to-top" type="button" data-back-top aria-label="Back to top">Top</button>
</footer>
<script src="<?= asset_url('assets/js/app.js') ?>?v=<?= e(APP_VERSION) ?>"></script>
</body>
</html>
