<?php

declare(strict_types=1);

require_once __DIR__ . '/../_bootstrap.php';
require_admin();

$status = (string) request('status', 'pending');
if (!in_array($status, ['pending', 'completed'], true)) {
    $status = 'pending';
}

if (is_post()) {
    ensure_csrf();

    $orderId = (int) ($_POST['order_id'] ?? 0);
    if ($orderId > 0 && isset($_POST['target_status'])) {
        $targetStatus = (string) $_POST['target_status'];
        if (in_array($targetStatus, ['pending', 'completed'], true)) {
            execute_query(
                'UPDATE contacts
                 SET status = :status, completed_at = :completed_at
                 WHERE id = :id',
                [
                    'status' => $targetStatus,
                    'completed_at' => $targetStatus === 'completed' ? date('Y-m-d H:i:s') : null,
                    'id' => $orderId,
                ]
            );
            flash('success', $targetStatus === 'completed' ? 'Order moved to completed.' : 'Order moved back to pending.');
        }
    }

    if (isset($_POST['delete_id'])) {
        execute_query('DELETE FROM contacts WHERE id = :id', ['id' => (int) $_POST['delete_id']]);
        flash('success', 'Order record removed.');
    }

    redirect('admin/modules/orders.php?status=' . $status);
}

$orderFilter = paid_order_filter_sql();
$counts = fetch_one(
    "SELECT
        SUM(CASE WHEN status = 'pending' AND {$orderFilter} THEN 1 ELSE 0 END) AS pending_total,
        SUM(CASE WHEN status = 'completed' AND {$orderFilter} THEN 1 ELSE 0 END) AS completed_total
     FROM contacts"
);
$items = fetch_all("SELECT * FROM contacts WHERE status = :status AND {$orderFilter} ORDER BY created_at DESC, id DESC LIMIT 300", ['status' => $status]);
$adminTitle = $status === 'completed' ? 'Completed Orders' : 'Pending Orders';
require_once __DIR__ . '/../_header.php';
?>
<div class="admin-page-header">
    <div>
        <span class="admin-page-kicker">Razorpay Orders</span>
        <h1 class="page-title admin-page-title"><?= e($adminTitle) ?></h1>
        <p class="page-copy">Paid storefront orders are managed here with a simple pending/completed workflow.</p>
    </div>
    <div class="admin-page-actions">
        <a class="button-link<?= $status === 'pending' ? ' is-active' : '' ?>" href="<?= url('admin/modules/orders.php?status=pending') ?>">Pending <?= e((string) ($counts['pending_total'] ?? 0)) ?></a>
        <a class="button-link<?= $status === 'completed' ? ' is-active' : '' ?>" href="<?= url('admin/modules/orders.php?status=completed') ?>">Completed <?= e((string) ($counts['completed_total'] ?? 0)) ?></a>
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
    <?php if ($items === []): ?>
        <div class="empty-state">
            <div class="shop-empty-state">
                <strong>No <?= e($status) ?> orders</strong>
                <p><?= $status === 'pending' ? 'New paid Razorpay orders from the storefront will appear here.' : 'Completed paid orders will appear here after the team marks them done.' ?></p>
            </div>
        </div>
    <?php else: ?>
        <table class="admin-table">
            <thead><tr><th>Customer</th><th>Request</th><th>Payment</th><th>Received</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($items as $item): ?>
                <tr>
                    <td>
                        <strong><?= e($item['name']) ?></strong><br>
                        <small><a href="mailto:<?= e($item['email']) ?>"><?= e($item['email']) ?></a></small><br>
                        <?php if (!empty($item['phone'])): ?><small><?= e((string) $item['phone']) ?></small><?php endif; ?>
                    </td>
                    <td>
                        <strong><?= e($item['subject']) ?></strong><br>
                        <small><?= e(truncate_text((string) $item['message'], 180)) ?></small>
                    </td>
                    <td>
                        <?php if (!empty($item['payment_reference'])): ?>
                            <strong><?= e(ucfirst((string) ($item['payment_status'] ?? 'paid'))) ?></strong><br>
                            <small><?= e((string) ($item['payment_gateway'] ?? 'Razorpay')) ?></small><br>
                            <small><?= e(truncate_text((string) $item['payment_reference'], 36)) ?></small>
                            <?php if (!empty($item['payment_amount'])): ?><br><small><?= e(money((float) $item['payment_amount'])) ?></small><?php endif; ?>
                        <?php else: ?>
                            <small>Paid order</small>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?= e((string) $item['created_at']) ?>
                        <?php if (!empty($item['completed_at'])): ?><br><small>Completed <?= e((string) $item['completed_at']) ?></small><?php endif; ?>
                    </td>
                    <td class="admin-actions">
                        <form method="post">
                            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="order_id" value="<?= e((string) $item['id']) ?>">
                            <input type="hidden" name="target_status" value="<?= $status === 'pending' ? 'completed' : 'pending' ?>">
                            <button type="submit"><?= $status === 'pending' ? 'Mark completed' : 'Move to pending' ?></button>
                        </form>
                        <form method="post">
                            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                            <button type="submit" name="delete_id" value="<?= e((string) $item['id']) ?>" onclick="return confirm('Delete this order record?')">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
<?php require_once __DIR__ . '/../_footer.php'; ?>
