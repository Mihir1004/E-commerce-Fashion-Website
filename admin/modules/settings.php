<?php

declare(strict_types=1);

require_once __DIR__ . '/../_bootstrap.php';
require_admin();

$keys = [
    'site_name', 'site_tagline', 'primary_phone', 'primary_email', 'store_address',
    'announcement_primary', 'announcement_secondary', 'announcement_tertiary', 'seo_title', 'seo_description',
    'footer_about', 'instagram_url', 'instagram_handle', 'facebook_url', 'facebook_handle',
    'youtube_url', 'youtube_handle', 'whatsapp_url', 'google_maps_url', 'footer_background',
    'footer_whatsapp_icon', 'logo_url', 'mail_transport', 'mail_host', 'mail_port',
    'mail_encryption', 'mail_username', 'mail_password', 'mail_from_address',
    'mail_from_name', 'admin_order_email'
];

if (is_post()) {
    ensure_csrf();
    $payload = [];
    foreach ($keys as $key) {
        $payload[$key] = trim((string) ($_POST[$key] ?? ''));
    }

    $imageFields = [
        'logo_url' => 'logo_file',
        'footer_background' => 'footer_background_file',
        'footer_whatsapp_icon' => 'footer_whatsapp_icon_file',
    ];

    foreach ($imageFields as $key => $fileField) {
        $payload[$key] = (string) uploaded_media_or_existing($_FILES[$fileField] ?? [], 'branding', $payload[$key]);
        if (upload_attempted($_FILES[$fileField] ?? []) && $payload[$key] === '') {
            flash('error', 'Image upload failed. Please use JPG, PNG, WEBP, GIF or SVG files.');
            redirect('admin/modules/settings.php');
        }
    }

    save_settings($payload);
    flash('success', 'Settings updated successfully.');
    redirect('admin/modules/settings.php');
}

$adminTitle = 'Settings';
require_once __DIR__ . '/../_header.php';
$settings = site_settings();
?>
<div class="admin-page-header">
    <div>
        <span class="admin-page-kicker">Brand Setup</span>
        <h1 class="page-title admin-page-title">Settings</h1>
        <p class="page-copy">Global branding, contact details, announcements and SEO defaults.</p>
    </div>
</div>
<?php if ($flashes = get_flashes()): ?>
    <div class="admin-flash-stack">
        <?php foreach ($flashes as $flash): ?>
            <div class="flash <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<div class="admin-card">
    <p class="admin-card__copy">These settings power the header, footer, SEO defaults, announcement bar and contact areas across the website.</p>
    <form class="admin-form" method="post" enctype="multipart/form-data">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <div class="admin-form__row">
            <input type="text" name="site_name" value="<?= e($settings['site_name']) ?>" placeholder="Site name">
            <input type="text" name="site_tagline" value="<?= e($settings['site_tagline']) ?>" placeholder="Tagline">
        </div>
        <div class="admin-form__row">
            <input type="text" name="primary_phone" value="<?= e($settings['primary_phone']) ?>" placeholder="Phone">
            <input type="email" name="primary_email" value="<?= e($settings['primary_email']) ?>" placeholder="Email">
        </div>
        <input type="text" name="store_address" value="<?= e($settings['store_address']) ?>" placeholder="Store address">
        <div class="admin-card" style="margin-top: 10px;">
            <p class="admin-card__copy">Website notice bar offers. Add up to 3 short messages for the moving top notice bar. Leave any field empty to hide it.</p>
            <div class="admin-form__row">
                <input type="text" name="announcement_primary" value="<?= e($settings['announcement_primary']) ?>" placeholder="Notice 1">
                <input type="text" name="announcement_secondary" value="<?= e($settings['announcement_secondary']) ?>" placeholder="Notice 2">
            </div>
            <input type="text" name="announcement_tertiary" value="<?= e($settings['announcement_tertiary']) ?>" placeholder="Notice 3">
        </div>
        <input type="text" name="seo_title" value="<?= e($settings['seo_title']) ?>" placeholder="SEO title">
        <textarea name="seo_description" placeholder="SEO description"><?= e($settings['seo_description']) ?></textarea>
        <textarea name="footer_about" placeholder="Footer about"><?= e($settings['footer_about']) ?></textarea>
        <div class="admin-form__row">
            <input type="url" name="instagram_url" value="<?= e($settings['instagram_url']) ?>" placeholder="Instagram URL">
            <input type="text" name="instagram_handle" value="<?= e($settings['instagram_handle']) ?>" placeholder="Instagram username">
        </div>
        <div class="admin-form__row">
            <input type="url" name="facebook_url" value="<?= e($settings['facebook_url']) ?>" placeholder="Facebook URL">
            <input type="text" name="facebook_handle" value="<?= e($settings['facebook_handle']) ?>" placeholder="Facebook username">
        </div>
        <div class="admin-form__row">
            <input type="url" name="youtube_url" value="<?= e($settings['youtube_url']) ?>" placeholder="YouTube URL">
            <input type="text" name="youtube_handle" value="<?= e($settings['youtube_handle']) ?>" placeholder="YouTube username">
        </div>
        <div class="admin-form__row">
            <input type="url" name="whatsapp_url" value="<?= e($settings['whatsapp_url']) ?>" placeholder="WhatsApp URL">
            <input type="url" name="google_maps_url" value="<?= e($settings['google_maps_url']) ?>" placeholder="Maps URL">
        </div>
        <div class="admin-card" style="margin-top: 10px;">
            <p class="admin-card__copy">SMTP mailer settings for order notifications and contact messages. Use your mail provider's SMTP host, port, encryption mode, and app password if required.</p>
            <div class="admin-form__row">
                <input type="text" name="mail_transport" value="<?= e($settings['mail_transport']) ?>" placeholder="Mail transport (smtp)">
                <input type="email" name="admin_order_email" value="<?= e($settings['admin_order_email']) ?>" placeholder="Admin order notification email">
            </div>
            <div class="admin-form__row">
                <input type="text" name="mail_host" value="<?= e($settings['mail_host']) ?>" placeholder="SMTP host">
                <input type="number" name="mail_port" value="<?= e((string) $settings['mail_port']) ?>" placeholder="SMTP port">
            </div>
            <div class="admin-form__row">
                <input type="text" name="mail_encryption" value="<?= e($settings['mail_encryption']) ?>" placeholder="Encryption: tls, ssl, or none">
                <input type="text" name="mail_username" value="<?= e($settings['mail_username']) ?>" placeholder="SMTP username">
            </div>
            <div class="admin-form__row">
                <input type="password" name="mail_password" value="<?= e($settings['mail_password']) ?>" placeholder="SMTP password or app password">
                <input type="email" name="mail_from_address" value="<?= e($settings['mail_from_address']) ?>" placeholder="From email address">
            </div>
            <input type="text" name="mail_from_name" value="<?= e($settings['mail_from_name']) ?>" placeholder="From name">
        </div>
        <div class="admin-form__row">
            <div>
                <label>Logo Upload</label>
                <input type="hidden" name="logo_url" value="<?= e($settings['logo_url']) ?>">
                <?php if ($settings['logo_url'] !== ''): ?><img src="<?= e(media_url($settings['logo_url'])) ?>" alt="Current logo" style="max-width:120px;max-height:72px;object-fit:contain;margin:0 0 12px;"><?php endif; ?>
                <input type="file" name="logo_file" accept="image/*">
            </div>
            <div>
                <label>Footer Background Upload</label>
                <input type="hidden" name="footer_background" value="<?= e($settings['footer_background']) ?>">
                <?php if ($settings['footer_background'] !== ''): ?><img src="<?= e(media_url($settings['footer_background'])) ?>" alt="Current footer background" style="max-width:120px;max-height:72px;object-fit:cover;margin:0 0 12px;"><?php endif; ?>
                <input type="file" name="footer_background_file" accept="image/*">
            </div>
        </div>
        <div>
            <label>WhatsApp Icon Upload</label>
            <input type="hidden" name="footer_whatsapp_icon" value="<?= e($settings['footer_whatsapp_icon']) ?>">
            <?php if ($settings['footer_whatsapp_icon'] !== ''): ?><img src="<?= e(media_url($settings['footer_whatsapp_icon'])) ?>" alt="Current WhatsApp icon" style="max-width:72px;max-height:72px;object-fit:contain;margin:0 0 12px;"><?php endif; ?>
            <input type="file" name="footer_whatsapp_icon_file" accept="image/*">
        </div>
        <div class="admin-form-actions">
            <button type="submit">Save settings</button>
        </div>
    </form>
</div>
<?php require_once __DIR__ . '/../_footer.php'; ?>
