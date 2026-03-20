<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'Contact | ' . setting('site_name');
$metaDescription = 'Reach SHESH FOREVER for support, exchanges, bulk orders, and store information.';
$bodyClass = 'contact-page';
$settings = site_settings();
$mapEmbedUrl = google_map_embed_url($settings['store_address']);
$instagramUrl = trim((string) ($settings['instagram_url'] ?? ''));
$instagramHandle = trim((string) ($settings['instagram_handle'] ?? ''));
include __DIR__ . '/includes/header.php';
?>
<section class="page-width contact-page-layout">
    <div class="contact-section">
        <div class="contact-card">
            <h1 class="page-title">Contact Us</h1>
            <p class="contact-copy">For exchange support, bulk orders, store visits and styling questions, send us a message and the SHESH FOREVER team will get back to you.</p>
            <div class="contact-details">
                <div><strong>Phone</strong><br><a href="tel:<?= e(phone_href($settings['primary_phone'])) ?>"><?= e($settings['primary_phone']) ?></a></div>
                <div><strong>WhatsApp</strong><br><a href="<?= e($settings['whatsapp_url']) ?>" target="_blank" rel="noreferrer"><?= e($settings['primary_phone']) ?></a></div>
                <div><strong>Email</strong><br><a href="mailto:<?= e($settings['primary_email']) ?>"><?= e($settings['primary_email']) ?></a></div>
                <div><strong>Address</strong><br><?= e($settings['store_address']) ?></div>
                <?php if ($instagramUrl !== ''): ?>
                    <div><strong>Instagram</strong><br><a href="<?= e($instagramUrl) ?>" target="_blank" rel="noreferrer"><?= e($instagramHandle !== '' ? $instagramHandle : 'Instagram') ?></a></div>
                <?php endif; ?>
                <div><strong>Store Locator</strong><br><a href="<?= e($settings['google_maps_url']) ?>" target="_blank" rel="noreferrer">Open in Google Maps</a></div>
            </div>
        </div>
        <div>
            <?php if ($flashes = get_flashes()): ?>
                <div class="flash-stack flash-stack--inline flash-stack--spaced">
                    <?php foreach ($flashes as $flash): ?><div class="flash <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endforeach; ?>
                </div>
            <?php endif; ?>
            <form class="contact-form" method="post">
                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="_action" value="contact_submit">
                <input type="hidden" name="return_url" value="<?= e(current_request_uri()) ?>">
                <input type="text" name="name" placeholder="Your name" autocomplete="name" required>
                <input type="email" name="email" placeholder="Email address" autocomplete="email" required>
                <input type="text" name="phone" placeholder="Phone number" autocomplete="tel" inputmode="tel">
                <input type="text" name="subject" placeholder="Subject" required>
                <textarea name="message" placeholder="Tell us how we can help" required></textarea>
                <button type="submit">Send message</button>
            </form>
        </div>
    </div>
    <?php if ($mapEmbedUrl !== ''): ?>
        <div class="contact-map-card">
            <div class="contact-map-card__copy">
                <span class="admin-page-kicker">Store Location</span>
                <h2 class="section-heading contact-map-card__title">Visit us in Ahmedabad</h2>
                <p class="page-copy"><?= e($settings['store_address']) ?></p>
            </div>
            <div class="contact-map-embed">
                <iframe
                    src="<?= e($mapEmbedUrl) ?>"
                    title="Google Map for <?= e($settings['store_address']) ?>"
                    loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade"
                    allowfullscreen
                ></iframe>
            </div>
        </div>
    <?php endif; ?>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
