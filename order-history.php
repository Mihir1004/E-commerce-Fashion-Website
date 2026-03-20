<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'Order History | ' . setting('site_name');
$metaDescription = 'Look up your SHESH FOREVER order history using the same email or phone number used during checkout.';
$bodyClass = 'order-history-page';

$lookup = [
    'email' => trim((string) ($_POST['email'] ?? '')),
    'phone' => trim((string) ($_POST['phone'] ?? '')),
];
$lookupError = '';
$orders = [];
$searched = false;

if (is_post()) {
    ensure_csrf();
    $searched = true;

    if ($lookup['email'] === '' && $lookup['phone'] === '') {
        $lookupError = 'Enter the email address or phone number you used during checkout.';
    } else {
        $orders = customer_order_history($lookup['email'], $lookup['phone']);
    }
}

include __DIR__ . '/includes/header.php';
?>
<section class="page-width order-history-shell">
    <div class="checkout-card order-history-hero">
        <div>
            <span class="admin-page-kicker">Order Lookup</span>
            <h1 class="page-title">Order History</h1>
            <p class="page-copy">Enter the same email address or phone number you used while placing your order. We will show the paid Razorpay orders linked to that information.</p>
        </div>
        <form class="contact-form order-history-form" method="post">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <div class="order-history-form__row">
                <input type="email" name="email" value="<?= e($lookup['email']) ?>" placeholder="Email address used at checkout" autocomplete="email">
                <input type="text" name="phone" value="<?= e($lookup['phone']) ?>" placeholder="Phone number used at checkout" autocomplete="tel" inputmode="tel">
            </div>
            <button type="submit">View order history</button>
        </form>
        <?php if ($lookupError !== ''): ?>
            <div class="flash error"><?= e($lookupError) ?></div>
        <?php elseif ($searched): ?>
            <div class="order-history-search-note">
                <?= $orders === [] ? 'No paid orders were found for those details yet.' : e((string) count($orders)) . ' order(s) found.' ?>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($searched && $lookupError === '' && $orders !== []): ?>
        <div class="order-history-list">
            <?php foreach ($orders as $order): ?>
                <?php
                $summaryLines = order_history_line_items($order);
                $status = strtolower(trim((string) ($order['status'] ?? 'pending')));
                $statusClass = $status === 'completed' ? 'checkout-status-pill--ready' : 'checkout-status-pill--pending';
                $hasInvoice = trim((string) ($order['invoice_token'] ?? '')) !== '';
                ?>
                <article class="checkout-card order-history-card">
                    <div class="order-history-card__head">
                        <div>
                            <span class="admin-page-kicker">Order placed <?= e(date('d M Y', strtotime((string) ($order['created_at'] ?? 'now')))) ?></span>
                            <h2 class="cart-section-title">Payment <?= e(truncate_text((string) ($order['payment_reference'] ?? ''), 28)) ?></h2>
                        </div>
                        <span class="checkout-status-pill <?= e($statusClass) ?>"><?= e(ucfirst($status)) ?></span>
                    </div>
                    <div class="order-history-meta">
                        <div>
                            <strong>Paid amount</strong>
                            <span><?= e(money((float) ($order['payment_amount'] ?? 0))) ?></span>
                        </div>
                        <div>
                            <strong>Razorpay order</strong>
                            <span><?= e((string) ($order['payment_order_id'] ?? 'Not available')) ?></span>
                        </div>
                        <div>
                            <strong>Checkout email</strong>
                            <span><?= e((string) ($order['email'] ?? '')) ?></span>
                        </div>
                        <div>
                            <strong>Checkout phone</strong>
                            <span><?= e((string) ($order['phone'] ?? '')) ?></span>
                        </div>
                        <?php if ($hasInvoice): ?>
                            <div>
                                <strong>Invoice no.</strong>
                                <span><?= e(invoice_number($order)) ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php if ($summaryLines !== []): ?>
                        <div class="order-history-summary">
                            <strong>Order summary</strong>
                            <ul>
                                <?php foreach ($summaryLines as $line): ?>
                                    <li><?= e($line) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                    <div class="order-history-card__actions">
                        <?php if ($hasInvoice): ?>
                            <a class="button-link button-link--ghost" href="<?= e(order_invoice_url($order)) ?>" target="_blank" rel="noreferrer">View invoice</a>
                            <a class="button-link" href="<?= e(order_invoice_url($order, true)) ?>" target="_blank" rel="noreferrer">Print / Download PDF</a>
                        <?php else: ?>
                            <span class="order-history-card__note">Invoice view is available for orders placed after the billing upgrade.</span>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php elseif ($searched && $lookupError === '' && $orders === []): ?>
        <div class="empty-state">
            <div class="shop-empty-state">
                <strong>No matching orders yet</strong>
                <p>Try the exact email address or phone number entered during checkout. Only paid Razorpay orders are shown here.</p>
            </div>
        </div>
    <?php endif; ?>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
