<?php

declare(strict_types=1);

require_once __DIR__ . '/../_bootstrap.php';
require_admin();

$nextSortOrderRow = fetch_one('SELECT COALESCE(MAX(sort_order), 0) + 1 AS next_sort_order FROM coupon_codes');
$nextSortOrder = (int) ($nextSortOrderRow['next_sort_order'] ?? 1);

if (is_post()) {
    ensure_csrf();

    if (isset($_POST['delete_id'])) {
        execute_query('DELETE FROM coupon_codes WHERE id = :id', ['id' => (int) $_POST['delete_id']]);
        flash('success', 'Coupon deleted.');
        redirect('admin/modules/coupons.php');
    }

    $id = (int) ($_POST['id'] ?? 0);
    $payload = [
        'title' => trim((string) ($_POST['title'] ?? '')),
        'code' => strtoupper(trim((string) ($_POST['code'] ?? ''))),
        'discount_type' => in_array((string) ($_POST['discount_type'] ?? 'percent'), ['percent', 'flat'], true)
            ? (string) $_POST['discount_type']
            : 'percent',
        'discount_value' => (float) ($_POST['discount_value'] ?? 0),
        'min_order_amount' => (float) ($_POST['min_order_amount'] ?? 0),
        'description' => trim((string) ($_POST['description'] ?? '')),
        'sort_order' => max(1, (int) ($_POST['sort_order'] ?? $nextSortOrder)),
        'is_active' => isset($_POST['is_active']) ? 1 : 0,
    ];

    if ($payload['title'] === '' || $payload['code'] === '' || $payload['discount_value'] <= 0) {
        flash('error', 'Please provide a coupon title, code, and discount value.');
        redirect('admin/modules/coupons.php' . ($id > 0 ? '?id=' . $id : ''));
    }

    if ($id > 0) {
        execute_query(
            'UPDATE coupon_codes
             SET title = :title, code = :code, discount_type = :discount_type, discount_value = :discount_value,
                 min_order_amount = :min_order_amount, description = :description, sort_order = :sort_order, is_active = :is_active
             WHERE id = :id',
            $payload + ['id' => $id]
        );
        flash('success', 'Coupon updated.');
    } else {
        execute_query(
            'INSERT INTO coupon_codes (title, code, discount_type, discount_value, min_order_amount, description, sort_order, is_active)
             VALUES (:title, :code, :discount_type, :discount_value, :min_order_amount, :description, :sort_order, :is_active)',
            $payload
        );
        $id = (int) db()->lastInsertId();
        flash('success', 'Coupon created.');
    }

    redirect('admin/modules/coupons.php?id=' . $id);
}

$items = fetch_all('SELECT * FROM coupon_codes ORDER BY sort_order ASC, id DESC');
$selected = null;
$selectedId = (int) request('id', 0);
if ($selectedId > 0) {
    $selected = fetch_one('SELECT * FROM coupon_codes WHERE id = :id LIMIT 1', ['id' => $selectedId]);
}

$selected ??= [
    'id' => 0,
    'title' => '',
    'code' => '',
    'discount_type' => 'percent',
    'discount_value' => 10,
    'min_order_amount' => 0,
    'description' => '',
    'sort_order' => $nextSortOrder,
    'is_active' => 1,
];

$adminTitle = 'Coupon Codes';
require_once __DIR__ . '/../_header.php';
?>
<div class="admin-page-header">
    <div>
        <span class="admin-page-kicker">Offers</span>
        <h1 class="page-title admin-page-title">Coupon Codes</h1>
        <p class="page-copy">Keep promo codes simple, active, and aligned with banner messaging across the storefront.</p>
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
        <h3>Live Coupons</h3>
        <table class="admin-table">
            <thead><tr><th>Code</th><th>Offer</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($items as $item): ?>
                <tr>
                    <td><strong><?= e($item['code']) ?></strong><br><small><?= e($item['title']) ?></small></td>
                    <td>
                        <?= (string) $item['discount_type'] === 'flat' ? "\u{20B9}" : '' ?><?= e((string) $item['discount_value']) ?>
                        <?= (string) $item['discount_type'] === 'flat' ? ' off' : '% off' ?>
                        <?php if ((float) $item['min_order_amount'] > 0): ?><br><small>Min. order <?= e(money((float) $item['min_order_amount'])) ?></small><?php endif; ?>
                    </td>
                    <td><?= (int) $item['is_active'] === 1 ? 'Active' : 'Inactive' ?></td>
                    <td class="admin-actions"><a href="<?= url('admin/modules/coupons.php?id=' . $item['id']) ?>">Edit</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="admin-card">
        <h3><?= $selected['id'] ? 'Edit Coupon' : 'New Coupon' ?></h3>
        <p class="admin-card__copy">Use short, readable codes that match your announcement bar and campaign creatives. The first active coupon is shown automatically in the top notice bar.</p>
        <form class="admin-form" method="post">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="id" value="<?= e((string) $selected['id']) ?>">
            <input type="text" name="title" value="<?= e((string) $selected['title']) ?>" placeholder="Coupon title">
            <input type="text" name="code" value="<?= e((string) $selected['code']) ?>" placeholder="Coupon code">
            <div class="admin-form__row">
                <select name="discount_type">
                    <option value="percent" <?= (string) $selected['discount_type'] === 'percent' ? 'selected' : '' ?>>Percentage discount</option>
                    <option value="flat" <?= (string) $selected['discount_type'] === 'flat' ? 'selected' : '' ?>>Flat discount</option>
                </select>
                <input type="number" step="0.01" min="0" name="discount_value" value="<?= e((string) $selected['discount_value']) ?>" placeholder="Discount value">
            </div>
            <div class="admin-form__row">
                <input type="number" step="0.01" min="0" name="min_order_amount" value="<?= (float) $selected['min_order_amount'] > 0 ? e((string) $selected['min_order_amount']) : '' ?>" placeholder="Minimum order amount (optional)">
                <input type="number" min="1" name="sort_order" value="<?= e((string) $selected['sort_order']) ?>" placeholder="Sort order">
            </div>
            <textarea name="description" placeholder="Short campaign note or coupon guidance"><?= e((string) $selected['description']) ?></textarea>
            <label><input type="checkbox" name="is_active" value="1" <?= (int) $selected['is_active'] === 1 ? 'checked' : '' ?>> Active coupon</label>
            <div class="admin-form-actions">
                <button type="submit">Save coupon</button>
                <?php if ($selected['id']): ?><button type="submit" name="delete_id" value="<?= e((string) $selected['id']) ?>" onclick="return confirm('Delete this coupon?')">Delete</button><?php endif; ?>
            </div>
        </form>
    </div>
</div>
<?php require_once __DIR__ . '/../_footer.php'; ?>
