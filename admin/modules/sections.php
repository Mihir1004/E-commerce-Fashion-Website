<?php

declare(strict_types=1);

require_once __DIR__ . '/../_bootstrap.php';
require_admin();

if (is_post()) {
    ensure_csrf();

    if (isset($_POST['save_order'])) {
        $ids = array_filter(array_map('intval', explode(',', (string) ($_POST['order_payload'] ?? ''))));
        foreach (array_values($ids) as $index => $id) {
            execute_query('UPDATE sections SET sort_order = :sort_order WHERE id = :id', [
                'sort_order' => $index + 1,
                'id' => $id,
            ]);
        }
        flash('success', 'Section order updated successfully.');
        redirect('admin/modules/sections.php');
    }

    $sectionId = (int) ($_POST['section_id'] ?? 0);
    execute_query(
        'UPDATE sections SET title = :title, subtitle = :subtitle, content_json = :content_json, is_enabled = :is_enabled WHERE id = :id',
        [
            'title' => trim((string) ($_POST['title'] ?? '')),
            'subtitle' => trim((string) ($_POST['subtitle'] ?? '')),
            'content_json' => trim((string) ($_POST['content_json'] ?? '{}')),
            'is_enabled' => isset($_POST['is_enabled']) ? 1 : 0,
            'id' => $sectionId,
        ]
    );
    flash('success', 'Section updated successfully.');
    redirect('admin/modules/sections.php?id=' . $sectionId);
}

$sections = fetch_all('SELECT * FROM sections WHERE page_slug = :page_slug ORDER BY sort_order ASC, id ASC', ['page_slug' => 'home']);
$selected = null;
$selectedId = (int) request('id', 0);
if ($selectedId) {
    $selected = fetch_one('SELECT * FROM sections WHERE id = :id LIMIT 1', ['id' => $selectedId]);
}
if (!$selected && $sections) {
    $selected = $sections[0];
}
$adminTitle = 'Sections';
require_once __DIR__ . '/../_header.php';
?>
<div class="admin-page-header">
    <div>
        <span class="admin-page-kicker">Homepage Builder</span>
        <h1 class="page-title admin-page-title">Homepage Sections</h1>
        <p class="page-copy">Drag to reorder sections, then save the order with a normal PHP form submission.</p>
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
        <h3>Section Order</h3>
        <p class="admin-card__copy">Reorder the live homepage sequence by dragging cards into position.</p>
        <form method="post">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="save_order" value="1">
            <input type="hidden" name="order_payload" data-section-order-input>
            <div class="sortable-list" data-sortable-sections>
                <?php foreach ($sections as $section): ?>
                    <div class="sortable-item" data-id="<?= e((string) $section['id']) ?>">
                        <div>
                            <strong><?= e(section_label($section['section_type'])) ?></strong><br>
                            <span><?= e($section['title'] ?: $section['section_type']) ?></span>
                        </div>
                        <a href="<?= url('admin/modules/sections.php?id=' . $section['id']) ?>">Edit</a>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="admin-form-actions admin-form-actions--top"><button type="submit">Save order</button></div>
        </form>
    </div>
    <div class="admin-card">
        <h3>Edit Section</h3>
        <?php if ($selected): ?>
            <form class="admin-form" method="post">
                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="section_id" value="<?= e((string) $selected['id']) ?>">
                <input type="text" name="title" value="<?= e($selected['title']) ?>" placeholder="Title">
                <input type="text" name="subtitle" value="<?= e($selected['subtitle']) ?>" placeholder="Subtitle">
                <label><input type="checkbox" name="is_enabled" value="1" <?= (int) $selected['is_enabled'] === 1 ? 'checked' : '' ?>> Enabled</label>
                <textarea class="admin-textarea admin-textarea--tall" name="content_json"><?= e($selected['content_json']) ?></textarea>
                <div class="admin-form-actions">
                    <button type="submit">Save section</button>
                </div>
            </form>
        <?php else: ?>
            <p>No sections found.</p>
        <?php endif; ?>
    </div>
</div>
<?php require_once __DIR__ . '/../_footer.php'; ?>
