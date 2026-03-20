<?php

declare(strict_types=1);

require_once __DIR__ . '/../_bootstrap.php';
require_admin();

$entity = (string) request('entity', 'pages');
$configs = admin_entity_configs();
if (!isset($configs[$entity])) {
    http_response_code(404);
    exit('Unknown content entity.');
}
$config = $configs[$entity];
$table = $config['table'];
$fields = $config['fields'];
$defaults = $config['defaults'];

if (is_post()) {
    ensure_csrf();
    if (isset($_POST['delete_id'])) {
        execute_query("DELETE FROM {$table} WHERE id = :id", ['id' => (int) $_POST['delete_id']]);
        flash('success', $config['title'] . ' entry deleted.');
        redirect('admin/modules/content.php?entity=' . $entity);
    }

    $id = (int) ($_POST['id'] ?? 0);
    $data = [];
    foreach ($fields as $field) {
        if (in_array($field, ['is_published', 'is_enabled'], true)) {
            $data[$field] = isset($_POST[$field]) ? 1 : 0;
        } elseif (in_array($field, ['sort_order', 'rating'], true)) {
            $data[$field] = (int) ($_POST[$field] ?? 0);
        } else {
            $data[$field] = trim((string) ($_POST[$field] ?? ''));
        }
    }

    if (in_array('image_url', $fields, true)) {
        $data['image_url'] = (string) uploaded_media_or_existing($_FILES['image_url_file'] ?? [], $entity, $data['image_url'] ?? '');
        if (upload_attempted($_FILES['image_url_file'] ?? []) && $data['image_url'] === '') {
            flash('error', 'Image upload failed. Please use JPG, PNG, WEBP, GIF or SVG files.');
            redirect('admin/modules/content.php?entity=' . $entity . ($id > 0 ? '&id=' . $id : ''));
        }
    }

    if (in_array('slug', $fields, true) && $data['slug'] === '' && !empty($data['title'])) {
        $data['slug'] = slugify($data['title']);
    }

    if ($id > 0) {
        $assignments = implode(', ', array_map(static fn (string $field): string => "{$field} = :{$field}", $fields));
        execute_query("UPDATE {$table} SET {$assignments} WHERE id = :id", $data + ['id' => $id]);
        flash('success', $config['title'] . ' entry updated.');
    } else {
        $columns = implode(', ', $fields);
        $placeholders = implode(', ', array_map(static fn (string $field): string => ':' . $field, $fields));
        execute_query("INSERT INTO {$table} ({$columns}) VALUES ({$placeholders})", array_merge($defaults, $data));
        flash('success', $config['title'] . ' entry created.');
    }

    redirect('admin/modules/content.php?entity=' . $entity);
}

$items = fetch_all("SELECT * FROM {$table} ORDER BY sort_order ASC, id DESC");
$selected = null;
$selectedId = (int) request('id', 0);
if ($selectedId > 0) {
    $selected = fetch_one("SELECT * FROM {$table} WHERE id = :id LIMIT 1", ['id' => $selectedId]);
}
if (!$selected) {
    $selected = ['id' => 0] + $defaults;
    foreach ($fields as $field) {
        $selected[$field] ??= '';
    }
}

$adminTitle = $config['title'];
require_once __DIR__ . '/../_header.php';
?>
<div class="admin-page-header">
    <div>
        <span class="admin-page-kicker">Content Module</span>
        <h1 class="page-title admin-page-title"><?= e($config['title']) ?></h1>
        <p class="page-copy">Manage <?= e(strtolower($config['title'])) ?> records used by the storefront and admin CMS.</p>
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
        <h3>Entries</h3>
        <table class="admin-table">
            <thead><tr><th>ID</th><th>Title</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($items as $item): ?>
                <?php $title = $item['title'] ?? $item['name'] ?? $item['customer_name'] ?? $item['question'] ?? 'Item'; ?>
                <?php $status = $item['is_published'] ?? $item['is_enabled'] ?? 1; ?>
                <tr>
                    <td><?= e((string) $item['id']) ?></td>
                    <td><?= e($title) ?></td>
                    <td><?= (int) $status === 1 ? 'Active' : 'Hidden' ?></td>
                    <td class="admin-actions"><a href="<?= url('admin/modules/content.php?entity=' . $entity . '&id=' . $item['id']) ?>">Edit</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="admin-card">
        <h3><?= $selected['id'] ? 'Edit Entry' : 'New Entry' ?></h3>
        <p class="admin-card__copy">Use the rich text editor for HTML fields and publish only when the storefront content is ready.</p>
        <form class="admin-form" method="post" enctype="multipart/form-data">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="id" value="<?= e((string) $selected['id']) ?>">
            <?php foreach ($fields as $field): ?>
                <?php if (in_array($field, ['is_published', 'is_enabled'], true)): ?>
                    <label><input type="checkbox" name="<?= e($field) ?>" value="1" <?= (int) ($selected[$field] ?? 0) === 1 ? 'checked' : '' ?>> <?= e(ucwords(str_replace('_', ' ', $field))) ?></label>
                <?php elseif (in_array($field, ['body_html', 'content_html', 'answer_html', 'bio_html'], true)): ?>
                    <div data-wysiwyg>
                        <label><?= e(ucwords(str_replace('_', ' ', $field))) ?></label>
                        <div class="wysiwyg-editor" contenteditable="true"></div>
                        <textarea name="<?= e($field) ?>" hidden><?= e((string) ($selected[$field] ?? '')) ?></textarea>
                    </div>
                <?php elseif ($field === 'excerpt'): ?>
                    <textarea name="excerpt" placeholder="Excerpt"><?= e((string) ($selected[$field] ?? '')) ?></textarea>
                <?php elseif ($field === 'image_url'): ?>
                    <div>
                        <label>Image Upload</label>
                        <input type="hidden" name="image_url" value="<?= e((string) ($selected[$field] ?? '')) ?>">
                        <?php if (!empty($selected[$field])): ?><img src="<?= e(media_url((string) $selected[$field])) ?>" alt="Current image" style="max-width:140px;max-height:140px;object-fit:cover;margin:0 0 12px;"><?php endif; ?>
                        <input type="file" name="image_url_file" accept="image/*">
                    </div>
                <?php elseif (in_array($field, ['sort_order', 'rating'], true)): ?>
                    <input type="number" name="<?= e($field) ?>" value="<?= e((string) ($selected[$field] ?? 0)) ?>" placeholder="<?= e(ucwords(str_replace('_', ' ', $field))) ?>">
                <?php elseif ($field === 'published_at'): ?>
                    <input type="text" name="published_at" value="<?= e((string) ($selected[$field] ?? '')) ?>" placeholder="YYYY-MM-DD HH:MM:SS">
                <?php else: ?>
                    <input type="text" name="<?= e($field) ?>" value="<?= e((string) ($selected[$field] ?? '')) ?>" placeholder="<?= e(ucwords(str_replace('_', ' ', $field))) ?>">
                <?php endif; ?>
            <?php endforeach; ?>
            <div class="admin-form-actions">
                <button type="submit">Save entry</button>
                <?php if ($selected['id']): ?><button type="submit" name="delete_id" value="<?= e((string) $selected['id']) ?>" onclick="return confirm('Delete this entry?')">Delete</button><?php endif; ?>
            </div>
        </form>
    </div>
</div>
<?php require_once __DIR__ . '/../_footer.php'; ?>
