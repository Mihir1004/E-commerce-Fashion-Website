<?php

declare(strict_types=1);

require_once __DIR__ . '/../_bootstrap.php';
require_admin();

$items = fetch_all('SELECT * FROM contacts ORDER BY id DESC LIMIT 300');
$adminTitle = 'Contacts';
require_once __DIR__ . '/../_header.php';
?>
<div class="admin-page-header">
    <div>
        <span class="admin-page-kicker">Lead Inbox</span>
        <h1 class="page-title admin-page-title">Contact Submissions</h1>
        <p class="page-copy">Saved enquiries from the website contact form and customer lead inbox.</p>
    </div>
</div>
<div class="admin-card">
    <table class="admin-table">
        <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Subject</th><th>Message</th><th>Received</th></tr></thead>
        <tbody>
        <?php foreach ($items as $item): ?>
            <tr>
                <td><?= e($item['name']) ?></td>
                <td><a href="mailto:<?= e($item['email']) ?>"><?= e($item['email']) ?></a></td>
                <td><?= e($item['phone']) ?></td>
                <td><?= e($item['subject']) ?></td>
                <td><?= e($item['message']) ?></td>
                <td><?= e((string) $item['created_at']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require_once __DIR__ . '/../_footer.php'; ?>
