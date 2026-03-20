<?php

declare(strict_types=1);

require_once __DIR__ . '/../_bootstrap.php';
require_admin();

if (is_post()) {
    ensure_csrf();
    $path = upload_media($_FILES['file'] ?? [], 'admin');
    if ($path) {
        flash('success', 'Media uploaded successfully.');
    } else {
        flash('error', 'Upload failed. Please use JPG, PNG, WEBP, GIF or SVG files.');
    }
    redirect('admin/modules/media.php');
}

$items = fetch_all('SELECT * FROM media ORDER BY id DESC LIMIT 200');
$adminTitle = 'Media';
require_once __DIR__ . '/../_header.php';
?>
<div class="admin-page-header">
    <div>
        <span class="admin-page-kicker">Asset Library</span>
        <h1 class="page-title admin-page-title">Media Manager</h1>
        <p class="page-copy">Upload local assets and reuse them across products, pages, and site settings.</p>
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
    <form class="admin-form" method="post" enctype="multipart/form-data">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <input type="file" name="file" accept="image/*" required>
        <div class="admin-form-actions">
            <button type="submit">Upload file</button>
        </div>
    </form>
</div>
<div class="admin-card">
    <h3>Uploaded Files</h3>
    <table class="admin-table"><thead><tr><th>Preview</th><th>Path</th><th>Type</th><th>Created</th></tr></thead><tbody>
    <?php foreach ($items as $item): ?>
        <tr>
            <td><?php if (str_starts_with((string) $item['file_type'], 'image/')): ?><img src="<?= asset_url($item['file_path']) ?>" alt=""><?php endif; ?></td>
            <td><?= e($item['file_path']) ?></td>
            <td><?= e($item['file_type']) ?></td>
            <td><?= e((string) $item['created_at']) ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody></table>
</div>
<?php require_once __DIR__ . '/../_footer.php'; ?>
