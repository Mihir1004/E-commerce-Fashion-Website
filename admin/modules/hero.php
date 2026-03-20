<?php

declare(strict_types=1);

require_once __DIR__ . '/../_bootstrap.php';
require_admin();

if (is_post()) {
    ensure_csrf();
    if (isset($_POST['delete_id'])) {
        execute_query('DELETE FROM hero_slides WHERE id = :id', ['id' => (int) $_POST['delete_id']]);
        flash('success', 'Hero slide deleted.');
        redirect('admin/modules/hero.php');
    }

    $id = (int) ($_POST['id'] ?? 0);
    $data = [
        'title' => trim((string) ($_POST['title'] ?? '')),
        'subtitle' => trim((string) ($_POST['subtitle'] ?? '')),
        'desktop_image_url' => trim((string) ($_POST['desktop_image_url'] ?? '')),
        'mobile_image_url' => trim((string) ($_POST['mobile_image_url'] ?? '')),
        'link_url' => trim((string) ($_POST['link_url'] ?? '')),
        'button_text' => trim((string) ($_POST['button_text'] ?? '')),
        'sort_order' => (int) ($_POST['sort_order'] ?? 0),
        'is_enabled' => isset($_POST['is_enabled']) ? 1 : 0,
    ];

    $data['desktop_image_url'] = (string) uploaded_media_or_existing($_FILES['desktop_image_file'] ?? [], 'hero', $data['desktop_image_url']);
    $data['mobile_image_url'] = (string) uploaded_media_or_existing($_FILES['mobile_image_file'] ?? [], 'hero', $data['mobile_image_url']);
    if ((upload_attempted($_FILES['desktop_image_file'] ?? []) && $data['desktop_image_url'] === '') || (upload_attempted($_FILES['mobile_image_file'] ?? []) && $data['mobile_image_url'] === '')) {
        flash('error', 'Hero image upload failed. Please use JPG, PNG, WEBP, GIF or SVG files.');
        redirect('admin/modules/hero.php' . ($id > 0 ? '?id=' . $id : ''));
    }

    if ($id > 0) {
        execute_query('UPDATE hero_slides SET title = :title, subtitle = :subtitle, desktop_image_url = :desktop_image_url, mobile_image_url = :mobile_image_url, link_url = :link_url, button_text = :button_text, sort_order = :sort_order, is_enabled = :is_enabled WHERE id = :id', $data + ['id' => $id]);
        flash('success', 'Hero slide updated.');
    } else {
        execute_query('INSERT INTO hero_slides (title, subtitle, desktop_image_url, mobile_image_url, link_url, button_text, sort_order, is_enabled) VALUES (:title, :subtitle, :desktop_image_url, :mobile_image_url, :link_url, :button_text, :sort_order, :is_enabled)', $data);
        flash('success', 'Hero slide created.');
    }
    redirect('admin/modules/hero.php');
}

$slides = fetch_all('SELECT * FROM hero_slides ORDER BY sort_order ASC, id ASC');
$blankSlide = ['id' => 0, 'title' => '', 'subtitle' => '', 'desktop_image_url' => '', 'mobile_image_url' => '', 'link_url' => '', 'button_text' => '', 'sort_order' => count($slides) + 1, 'is_enabled' => 1];
$adminTitle = 'Hero Slides';
require_once __DIR__ . '/../_header.php';
?>
<div class="admin-page-header">
    <div>
        <span class="admin-page-kicker">Homepage Media</span>
        <h1 class="page-title admin-page-title">Hero Slides</h1>
        <p class="page-copy">Manage every homepage hero image, mobile variant, link and sort order from one screen.</p>
    </div>
</div>
<?php if ($flashes = get_flashes()): ?>
    <div class="admin-flash-stack">
        <?php foreach ($flashes as $flash): ?>
            <div class="flash <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<div class="admin-card admin-card--compact">
    <p class="admin-card__copy">Each slide below has its own form. Upload desktop and mobile images, then save that slide only. Reorder the homepage by changing the sort order values.</p>
</div>
<div class="admin-columns">
    <?php foreach ($slides as $slide): ?>
        <div class="admin-card">
            <h3>Slide <?= e((string) $slide['sort_order']) ?></h3>
            <p class="admin-card__copy">Update this hero slide without leaving the page.</p>
            <form class="admin-form" method="post" enctype="multipart/form-data">
                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="id" value="<?= e((string) $slide['id']) ?>">
                <input type="text" name="title" value="<?= e($slide['title']) ?>" placeholder="Title">
                <input type="text" name="subtitle" value="<?= e($slide['subtitle']) ?>" placeholder="Subtitle">
                <div>
                    <label>Desktop Image Upload</label>
                    <input type="hidden" name="desktop_image_url" value="<?= e($slide['desktop_image_url']) ?>">
                    <?php if ($slide['desktop_image_url'] !== ''): ?><img src="<?= e(media_url($slide['desktop_image_url'])) ?>" alt="Current desktop hero image" style="max-width:180px;max-height:96px;object-fit:cover;margin:0 0 12px;"><?php endif; ?>
                    <input type="file" name="desktop_image_file" accept="image/*">
                </div>
                <div>
                    <label>Mobile Image Upload</label>
                    <input type="hidden" name="mobile_image_url" value="<?= e($slide['mobile_image_url']) ?>">
                    <?php if ($slide['mobile_image_url'] !== ''): ?><img src="<?= e(media_url($slide['mobile_image_url'])) ?>" alt="Current mobile hero image" style="max-width:120px;max-height:120px;object-fit:cover;margin:0 0 12px;"><?php endif; ?>
                    <input type="file" name="mobile_image_file" accept="image/*">
                </div>
                <input type="url" name="link_url" value="<?= e($slide['link_url']) ?>" placeholder="Link URL">
                <div class="admin-form__row">
                    <input type="text" name="button_text" value="<?= e($slide['button_text']) ?>" placeholder="Button text">
                    <input type="number" name="sort_order" value="<?= e((string) $slide['sort_order']) ?>" placeholder="Sort order">
                </div>
                <label><input type="checkbox" name="is_enabled" value="1" <?= (int) $slide['is_enabled'] === 1 ? 'checked' : '' ?>> Enabled</label>
                <div class="admin-form-actions">
                    <button type="submit">Save slide</button>
                    <button type="submit" name="delete_id" value="<?= e((string) $slide['id']) ?>" onclick="return confirm('Delete this slide?')">Delete</button>
                </div>
            </form>
        </div>
    <?php endforeach; ?>
    <div class="admin-card">
        <h3>Add New Slide</h3>
        <p class="admin-card__copy">Create another hero image card for the homepage slider.</p>
        <form class="admin-form" method="post" enctype="multipart/form-data">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="id" value="0">
            <input type="text" name="title" value="<?= e($blankSlide['title']) ?>" placeholder="Title">
            <input type="text" name="subtitle" value="<?= e($blankSlide['subtitle']) ?>" placeholder="Subtitle">
            <div>
                <label>Desktop Image Upload</label>
                <input type="hidden" name="desktop_image_url" value="">
                <input type="file" name="desktop_image_file" accept="image/*">
            </div>
            <div>
                <label>Mobile Image Upload</label>
                <input type="hidden" name="mobile_image_url" value="">
                <input type="file" name="mobile_image_file" accept="image/*">
            </div>
            <input type="url" name="link_url" value="<?= e($blankSlide['link_url']) ?>" placeholder="Link URL">
            <div class="admin-form__row">
                <input type="text" name="button_text" value="<?= e($blankSlide['button_text']) ?>" placeholder="Button text">
                <input type="number" name="sort_order" value="<?= e((string) $blankSlide['sort_order']) ?>" placeholder="Sort order">
            </div>
            <label><input type="checkbox" name="is_enabled" value="1" checked> Enabled</label>
            <div class="admin-form-actions">
                <button type="submit">Add slide</button>
            </div>
        </form>
    </div>
</div>
<?php require_once __DIR__ . '/../_footer.php'; ?>
