<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$token = trim((string) request('token', ''));
$order = find_paid_order_by_invoice_token($token);

if (!$order) {
    http_response_code(404);
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Invoice not found | <?= e(setting('site_name')) ?></title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Bodoni+Moda:wght@400;500;600;700&family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="<?= asset_url('assets/css/main.css') ?>?v=<?= e(APP_VERSION) ?>">
    </head>
    <body class="invoice-page">
        <main class="invoice-shell">
            <section class="invoice-sheet invoice-sheet--empty">
                <h1 class="page-title">Invoice not found</h1>
                <p class="page-copy">The invoice link is missing, expired, or invalid.</p>
                <a class="button-link" href="<?= url('order-history.php') ?>">Back to order history</a>
            </section>
        </main>
    </body>
    </html>
    <?php

    return;
}

$pageTitle = 'Invoice ' . invoice_number($order) . ' | ' . setting('site_name');
$companyName = setting('site_name') ?: APP_NAME;
$items = decode_order_items($order['order_items_json'] ?? []);
$totals = order_record_totals($order);
$addressLines = formatted_address_lines($order);
$customerNotes = trim((string) ($order['customer_notes'] ?? ''));
$autoprint = request('autoprint', '0') === '1';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bodoni+Moda:wght@400;500;600;700&family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset_url('assets/css/main.css') ?>?v=<?= e(APP_VERSION) ?>">
</head>
<body class="invoice-page">
<main class="invoice-shell">
    <div class="invoice-toolbar no-print">
        <a class="button-link button-link--ghost" href="<?= url('order-history.php') ?>">Back to order history</a>
        <button class="button-link" type="button" onclick="window.print()">Print / Download PDF</button>
    </div>

    <section class="invoice-sheet">
        <div class="invoice-header">
            <div>
                <span class="admin-page-kicker">Tax Invoice</span>
                <h1 class="page-title invoice-title"><?= e($companyName) ?></h1>
                <p class="page-copy"><?= e(setting('store_address')) ?></p>
                <p class="page-copy">
                    <?= e(setting('primary_phone')) ?><br>
                    <?= e(setting('primary_email')) ?>
                </p>
            </div>
            <div class="invoice-meta">
                <div>
                    <strong>Invoice No.</strong>
                    <span><?= e(invoice_number($order)) ?></span>
                </div>
                <div>
                    <strong>Invoice Date</strong>
                    <span><?= e(date('d M Y, h:i A', strtotime((string) ($order['created_at'] ?? 'now')))) ?></span>
                </div>
                <div>
                    <strong>Payment ID</strong>
                    <span><?= e((string) ($order['payment_reference'] ?? '')) ?></span>
                </div>
                <div>
                    <strong>Razorpay Order</strong>
                    <span><?= e((string) ($order['payment_order_id'] ?? '')) ?></span>
                </div>
            </div>
        </div>

        <div class="invoice-address-grid">
            <div class="invoice-card">
                <strong>Bill To</strong>
                <span><?= e((string) ($order['name'] ?? '')) ?></span>
                <span><?= e((string) ($order['email'] ?? '')) ?></span>
                <span><?= e((string) ($order['phone'] ?? '')) ?></span>
                <?php foreach ($addressLines as $line): ?>
                    <span><?= e($line) ?></span>
                <?php endforeach; ?>
            </div>
            <div class="invoice-card">
                <strong>Order Details</strong>
                <span>Status: <?= e(ucfirst((string) ($order['status'] ?? 'pending'))) ?></span>
                <span>Payment: <?= e(ucfirst((string) ($order['payment_status'] ?? 'paid'))) ?></span>
                <span>Gateway: <?= e((string) ($order['payment_gateway'] ?? 'Razorpay')) ?></span>
                <?php if ($customerNotes !== ''): ?>
                    <span>Notes: <?= e($customerNotes) ?></span>
                <?php endif; ?>
            </div>
        </div>

        <div class="invoice-table-wrap">
            <table class="invoice-table">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Qty</th>
                        <th>Unit Price</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($items !== []): ?>
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td><?= e((string) $item['title']) ?></td>
                                <td><?= e((string) ((int) $item['quantity'])) ?></td>
                                <td><?= e(money((float) $item['price'])) ?></td>
                                <td><?= e(money((float) $item['line_total'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4">Line-item details are unavailable for this older order record.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="invoice-footer">
            <div class="invoice-note">
                <strong>Delivery Note</strong>
                <span>Please keep this invoice with the parcel for delivery and customer support reference.</span>
            </div>
            <div class="invoice-totals">
                <div><strong>Subtotal</strong><span><?= e(money($totals['subtotal'])) ?></span></div>
                <?php if ($totals['coupon_code'] !== '' && $totals['discount'] > 0): ?>
                    <div><strong>Coupon <?= e($totals['coupon_code']) ?></strong><span>-<?= e(money($totals['discount'])) ?></span></div>
                <?php endif; ?>
                <div class="invoice-total"><strong>Grand Total</strong><span><?= e(money($totals['total'])) ?></span></div>
            </div>
        </div>
    </section>
</main>
<?php if ($autoprint): ?>
    <script>
        window.addEventListener('load', function () {
            window.print();
        });
    </script>
<?php endif; ?>
</body>
</html>
