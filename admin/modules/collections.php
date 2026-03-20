<?php

declare(strict_types=1);

require_once __DIR__ . '/../_bootstrap.php';
require_admin();

if (is_post()) {
    ensure_csrf();
    if (isset($_POST['delete_id'])) {
        execute_query('DELETE FROM collections WHERE id = :id', ['id' => (int) $_POST['delete_id']]);
        flash('success', 'Collection deleted.');
        redirect('admin/modules/collections.php');
    }

    $id = (int) ($_POST['id'] ?? 0);
    $payload = [
        'title' => trim((string) $_POST['title']),
        'handle' => trim((string) $_POST['handle']) ?: slugify((string) $_POST['title']),
        'description' => trim((string) ($_POST['description'] ?? '')),
        'image_url' => trim((string) ($_POST['image_url'] ?? '')),
        'banner_image_url' => trim((string) ($_POST['banner_image_url'] ?? '')),
        'card_caption' => trim((string) ($_POST['card_caption'] ?? '')),
        'sort_order' => (int) ($_POST['sort_order'] ?? 0),
        'is_featured' => isset($_POST['is_featured']) ? 1 : 0,
    ];

    $payload['image_url'] = (string) uploaded_media_or_existing($_FILES['image_file'] ?? [], 'collections', $payload['image_url']);
    $payload['banner_image_url'] = (string) uploaded_media_or_existing($_FILES['banner_image_file'] ?? [], 'collections', $payload['banner_image_url']);
    if ((upload_attempted($_FILES['image_file'] ?? []) && $payload['image_url'] === '') || (upload_attempted($_FILES['banner_image_file'] ?? []) && $payload['banner_image_url'] === '')) {
        flash('error', 'Collection image upload failed. Please use JPG, PNG, WEBP, GIF or SVG files.');
        redirect('admin/modules/collections.php' . ($id > 0 ? '?id=' . $id : ''));
    }

    if ($id > 0) {
        execute_query('UPDATE collections SET title = :title, handle = :handle, description = :description, image_url = :image_url, banner_image_url = :banner_image_url, card_caption = :card_caption, sort_order = :sort_order, is_featured = :is_featured WHERE id = :id', $payload + ['id' => $id]);
        flash('success', 'Collection updated.');
    } else {
        execute_query('INSERT INTO collections (title, handle, description, image_url, banner_image_url, card_caption, sort_order, is_featured) VALUES (:title, :handle, :description, :image_url, :banner_image_url, :card_caption, :sort_order, :is_featured)', $payload);
        flash('success', 'Collection created.');
    }

    redirect('admin/modules/collections.php');
}

$items = fetch_all('SELECT * FROM collections ORDER BY sort_order ASC, id DESC');
$selected = null;
$selectedId = (int) request('id', 0);
if ($selectedId > 0) {
    $selected = fetch_one('SELECT * FROM collections WHERE id = :id LIMIT 1', ['id' => $selectedId]);
}
$selected ??= ['id' => 0, 'title' => '', 'handle' => '', 'description' => '', 'image_url' => '', 'banner_image_url' => '', 'card_caption' => '', 'sort_order' => 0, 'is_featured' => 1];
$adminTitle = 'Collections';
require_once __DIR__ . '/../_header.php';
?>
<div class="admin-page-header">
    <div>
        <span class="admin-page-kicker">Collection Curation</span>
        <h1 class="page-title admin-page-title">Collections</h1>
        <p class="page-copy">Manage category cards, collection handles, banner imagery and featured status.</p>
    </div>
</div>
<?php if ($flashes = get_flashes()): ?>
    <div class="admin-flash-stack">
        <?php foreach ($flashes as $flash): ?>
            <div class="flash <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<div class="admin-columns">
    <div class="admin-card">
        <h3>Collections</h3>
        <table class="admin-table"><thead><tr><th>Image</th><th>Title</th><th>Handle</th><th>Actions</th></tr></thead><tbody>
        <?php foreach ($items as $item): ?>
            <tr>
                <td><?php if ($item['image_url']): ?><img src="<?= e(media_url($item['image_url'])) ?>" alt=""><?php endif; ?></td>
                <td><?= e($item['title']) ?></td>
                <td><?= e($item['handle']) ?></td>
                <td class="admin-actions"><a href="<?= url('admin/modules/collections.php?id=' . $item['id']) ?>">Edit</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody></table>
    </div>
    <div class="admin-card">
        <h3><?= $selected['id'] ? 'Edit Collection' : 'New Collection' ?></h3>
        <p class="admin-card__copy">Featured collections feed the navigation, homepage collection grid and promotional sections.</p>
        <form class="admin-form" method="post" enctype="multipart/form-data">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="id" value="<?= e((string) $selected['id']) ?>">
            <input type="text" name="title" value="<?= e($selected['title']) ?>" placeholder="Title">
            <input type="text" name="handle" value="<?= e($selected['handle']) ?>" placeholder="Handle">
            <textarea name="description" placeholder="Description"><?= e($selected['description']) ?></textarea>
            <div>
                <label>Card Image Upload</label>
                <input type="hidden" name="image_url" value="<?= e($selected['image_url']) ?>">
                <?php if ($selected['image_url'] !== ''): ?><img src="<?= e(media_url($selected['image_url'])) ?>" alt="Current collection card image" style="max-width:120px;max-height:120px;object-fit:cover;margin:0 0 12px;"><?php endif; ?>
                <input type="file" name="image_file" accept="image/*">
            </div>
            <div>
                <label>Banner Image Upload</label>
                <input type="hidden" name="banner_image_url" value="<?= e($selected['banner_image_url']) ?>">
                <?php if ($selected['banner_image_url'] !== ''): ?><img src="<?= e(media_url($selected['banner_image_url'])) ?>" alt="Current collection banner image" style="max-width:160px;max-height:96px;object-fit:cover;margin:0 0 12px;"><?php endif; ?>
                <input type="file" name="banner_image_file" accept="image/*">
            </div>
            <textarea name="card_caption" placeholder="Card caption"><?= e($selected['card_caption']) ?></textarea>
            <div class="admin-form__row">
                <input type="number" name="sort_order" value="<?= e((string) $selected['sort_order']) ?>" placeholder="Sort order">
                <label><input type="checkbox" name="is_featured" value="1" <?= (int) $selected['is_featured'] === 1 ? 'checked' : '' ?>> Featured</label>
            </div>
            <div class="admin-form-actions">
                <button type="submit">Save collection</button>
                <?php if ($selected['id']): ?><button type="submit" name="delete_id" value="<?= e((string) $selected['id']) ?>" onclick="return confirm('Delete this collection?')">Delete</button><?php endif; ?>
            </div>
        </form>
    </div>
</div>
<?php require_once __DIR__ . '/../_footer.php'; ?>
