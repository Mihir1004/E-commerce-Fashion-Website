<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$successMode = request('success', '0') === '1';
$successOrder = null;

if ($successMode) {
    $successOrder = $_SESSION['checkout_success'] ?? null;
    if (!is_array($successOrder)) {
        flash('error', 'Your checkout session has expired. Please try again.');
        redirect('cart');
    }
    unset($_SESSION['checkout_success']);
}

if (!$successMode && cart_count() === 0) {
    flash('error', 'Your cart is empty. Add a product before checkout.');
    redirect('cart');
}

$pageTitle = 'Checkout | ' . setting('site_name');
$bodyClass = 'checkout-page';
$totals = cart_totals();
$razorpay = razorpay_settings();
$storedCustomer = $_SESSION['checkout_customer'] ?? [];
$storedOrder = $_SESSION['checkout_payment_order'] ?? null;

$customer = [
    'name' => trim((string) ($_POST['name'] ?? ($storedCustomer['name'] ?? ''))),
    'email' => trim((string) ($_POST['email'] ?? ($storedCustomer['email'] ?? ''))),
    'phone' => trim((string) ($_POST['phone'] ?? ($storedCustomer['phone'] ?? ''))),
    'address_line_1' => trim((string) ($_POST['address_line_1'] ?? ($storedCustomer['address_line_1'] ?? ($storedCustomer['address'] ?? '')))),
    'address_line_2' => trim((string) ($_POST['address_line_2'] ?? ($storedCustomer['address_line_2'] ?? ''))),
    'city' => trim((string) ($_POST['city'] ?? ($storedCustomer['city'] ?? ''))),
    'state' => trim((string) ($_POST['state'] ?? ($storedCustomer['state'] ?? ''))),
    'postal_code' => trim((string) ($_POST['postal_code'] ?? ($storedCustomer['postal_code'] ?? ''))),
    'country' => trim((string) ($_POST['country'] ?? ($storedCustomer['country'] ?? 'India'))),
    'notes' => trim((string) ($_POST['notes'] ?? ($storedCustomer['notes'] ?? ''))),
];
$customer['postal_code'] = normalized_postal_code($customer['postal_code'], $customer['country']);
$customer['address'] = formatted_address_text($customer);

if (is_post()) {
    ensure_csrf();
    $action = (string) ($_POST['_action'] ?? '');

    if ($action === 'prepare_checkout_payment') {
        $_SESSION['checkout_customer'] = $customer;

        if (
            $customer['name'] === '' ||
            $customer['email'] === '' ||
            $customer['phone'] === '' ||
            $customer['address_line_1'] === '' ||
            $customer['city'] === '' ||
            $customer['state'] === '' ||
            $customer['postal_code'] === '' ||
            $customer['country'] === ''
        ) {
            flash('error', 'Please complete your name, email, phone number, and full delivery address before payment.');
            redirect('checkout');
        }

        if (!valid_postal_code($customer['postal_code'], $customer['country'])) {
            flash('error', 'Enter a valid 6-digit PIN code for delivery.');
            redirect('checkout');
        }

        if (!razorpay_checkout_ready()) {
            flash('error', 'Razorpay checkout is temporarily unavailable. Please try again shortly.');
            redirect('checkout');
        }

        $orderResponse = razorpay_create_order($customer, $totals);
        if (!$orderResponse['success']) {
            flash('error', (string) ($orderResponse['message'] ?? 'Unable to start Razorpay checkout right now.'));
            redirect('checkout');
        }

        $orderData = $orderResponse['data'];
        $_SESSION['checkout_payment_order'] = [
            'id' => (string) ($orderData['id'] ?? ''),
            'amount' => (int) ($orderData['amount'] ?? 0),
            'currency' => (string) ($orderData['currency'] ?? 'INR'),
            'receipt' => (string) ($orderData['receipt'] ?? ''),
            'total' => (float) $totals['total'],
        ];

        redirect('checkout?launch=1');
    }

    if ($action === 'verify_checkout_payment') {
        $storedOrder = $_SESSION['checkout_payment_order'] ?? null;

        if (!is_array($storedOrder) || empty($storedOrder['id'])) {
            flash('error', 'Your payment session expired. Please try checkout again.');
            redirect('checkout');
        }

        $razorpayOrderId = trim((string) ($_POST['razorpay_order_id'] ?? ''));
        $razorpayPaymentId = trim((string) ($_POST['razorpay_payment_id'] ?? ''));
        $razorpaySignature = trim((string) ($_POST['razorpay_signature'] ?? ''));

        if (
            $customer['name'] === '' ||
            $customer['email'] === '' ||
            $customer['phone'] === '' ||
            $customer['address'] === '' ||
            !valid_postal_code($customer['postal_code'], $customer['country']) ||
            $razorpayOrderId === '' ||
            $razorpayPaymentId === '' ||
            $razorpaySignature === ''
        ) {
            flash('error', 'Payment was completed, but some checkout details are missing or invalid. Please try again.');
            redirect('checkout');
        }

        if ($razorpayOrderId !== (string) $storedOrder['id']) {
            flash('error', 'Payment order mismatch detected. Please try again.');
            redirect('checkout');
        }

        if (!razorpay_verify_payment_signature($razorpayOrderId, $razorpayPaymentId, $razorpaySignature)) {
            flash('error', 'Razorpay payment verification failed. Please try again or use a different payment attempt.');
            redirect('checkout');
        }

        $existingOrder = fetch_one(
            'SELECT id, invoice_token FROM contacts WHERE payment_reference = :payment_reference LIMIT 1',
            ['payment_reference' => $razorpayPaymentId]
        );
        $invoiceToken = trim((string) ($existingOrder['invoice_token'] ?? ''));

        if (!$existingOrder) {
            $messageSections = [
                "Delivery address:\n" . formatted_address_text($customer),
            ];

            if ($customer['notes'] !== '') {
                $messageSections[] = "Customer notes:\n" . $customer['notes'];
            }

            $orderItems = checkout_order_items();
            $summary = checkout_order_summary($orderItems, $totals);
            if ($summary !== '') {
                $messageSections[] = $summary;
            }

            $messageSections[] = "Payment summary:\nMethod: Razorpay\nStatus: Paid\nPayment ID: {$razorpayPaymentId}\nOrder ID: {$razorpayOrderId}";
            if ($invoiceToken === '') {
                $invoiceToken = generate_invoice_token();
            }

            $payload = [
                'name' => $customer['name'],
                'email' => $customer['email'],
                'phone' => $customer['phone'],
                'address' => $customer['address'],
                'address_line_1' => $customer['address_line_1'],
                'address_line_2' => $customer['address_line_2'],
                'city' => $customer['city'],
                'state' => $customer['state'],
                'postal_code' => $customer['postal_code'],
                'country' => $customer['country'],
                'customer_notes' => $customer['notes'],
                'subject' => 'Paid Order',
                'message' => implode("\n\n", $messageSections),
                'status' => 'pending',
                'payment_gateway' => 'razorpay',
                'payment_status' => 'paid',
                'payment_reference' => $razorpayPaymentId,
                'payment_order_id' => $razorpayOrderId,
                'payment_signature' => $razorpaySignature,
                'payment_amount' => (float) ($storedOrder['total'] ?? $totals['total']),
                'subtotal_amount' => (float) ($totals['subtotal'] ?? 0),
                'discount_amount' => (float) ($totals['discount'] ?? 0),
                'coupon_code' => (string) (($totals['coupon']['code'] ?? '')),
                'order_items_json' => encode_order_items($orderItems),
                'invoice_token' => $invoiceToken,
            ];

            save_contact_submission($payload);
            $notification = send_admin_order_notification($payload, get_cart(), $totals);
            if (!$notification['success']) {
                error_log('Admin order notification failed: ' . ($notification['message'] ?? 'Unknown error.'));
            }
        }

        clear_applied_coupon();
        $_SESSION['cart'] = [];
        $_SESSION['checkout_success'] = [
            'payment_id' => $razorpayPaymentId,
            'order_id' => $razorpayOrderId,
            'amount' => (float) ($storedOrder['total'] ?? $totals['total']),
            'customer_name' => $customer['name'],
            'invoice_token' => $invoiceToken ?? '',
        ];

        unset($_SESSION['checkout_customer'], $_SESSION['checkout_payment_order']);

        flash('success', 'Payment received successfully. Your order is now in the pending orders list.');
        redirect('checkout?success=1');
    }
}

$launchCheckout = request('launch', '0') === '1'
    && is_array($storedOrder)
    && !empty($storedOrder['id'])
    && razorpay_checkout_ready();

$razorpayOptions = null;
if ($launchCheckout) {
    $razorpayOptions = [
        'key' => $razorpay['key_id'],
        'amount' => (int) ($storedOrder['amount'] ?? 0),
        'currency' => (string) ($storedOrder['currency'] ?? 'INR'),
        'name' => $razorpay['checkout_name'],
        'description' => $razorpay['checkout_description'],
        'image' => media_url(setting('logo_url')),
        'order_id' => (string) $storedOrder['id'],
        'prefill' => [
            'name' => $customer['name'],
            'email' => $customer['email'],
            'contact' => preg_replace('/\D+/', '', $customer['phone']) ?: $customer['phone'],
        ],
        'theme' => [
            'color' => $razorpay['theme_color'],
        ],
    ];
}

include __DIR__ . '/includes/header.php';
?>
<section class="page-width checkout-shell">
    <?php if ($flashes = get_flashes()): ?>
        <div class="flash-stack flash-stack--inline flash-stack--spaced">
            <?php foreach ($flashes as $flash): ?><div class="flash <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($successMode && is_array($successOrder)): ?>
        <div class="checkout-success-card">
            <span class="checkout-status-pill">Payment Confirmed</span>
            <h1 class="page-title">Thanks, <?= e((string) $successOrder['customer_name']) ?></h1>
            <p class="page-copy">Your payment was received and the SHESH FOREVER team can now see it inside pending orders for follow-up and fulfilment.</p>
            <div class="checkout-total-grid">
                <div><strong>Paid Amount</strong><span><?= e(money((float) $successOrder['amount'])) ?></span></div>
                <div><strong>Payment ID</strong><span><?= e((string) $successOrder['payment_id']) ?></span></div>
                <div><strong>Order ID</strong><span><?= e((string) $successOrder['order_id']) ?></span></div>
            </div>
            <div class="checkout-success-card__actions">
                <a class="button-link" href="<?= url() ?>">Continue shopping</a>
                <a class="button-link button-link--ghost" href="<?= url('order-history.php') ?>">View order history</a>
                <?php if (!empty($successOrder['invoice_token'])): ?>
                    <a class="button-link button-link--ghost" href="<?= e(url('invoice.php?token=' . urlencode((string) $successOrder['invoice_token']))) ?>" target="_blank" rel="noreferrer">View invoice</a>
                <?php endif; ?>
            </div>
        </div>
    <?php else: ?>
        <div class="admin-page-header admin-page-header--hero checkout-header">
            <div>
                <span class="admin-page-kicker">Secure Checkout</span>
                <h1 class="page-title">Complete Your Order</h1>
                <p class="page-copy">Review your cart, add delivery details, and continue to Razorpay for a polished prepaid checkout experience.</p>
            </div>
            <div class="checkout-status-stack">
                <span class="checkout-status-pill <?= razorpay_checkout_ready() ? 'checkout-status-pill--ready' : 'checkout-status-pill--pending' ?>">
                    <?= razorpay_checkout_ready() ? 'Razorpay ready' : 'Checkout unavailable' ?>
                </span>
                <span class="page-copy">Total payable: <?= e(money($totals['total'])) ?></span>
            </div>
        </div>

        <div class="checkout-grid">
            <div class="checkout-card">
                <h2 class="section-heading">Customer Details</h2>
                <p class="page-copy">Add the key delivery details once. Razorpay will use them to prefill the payment popup, your paid order will be saved automatically, and a printable invoice will be ready right after confirmation.</p>
                <form class="checkout-form" method="post">
                    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="_action" value="prepare_checkout_payment">

                    <div class="checkout-form__section">
                        <div class="checkout-form__section-head">
                            <strong>Contact information</strong>
                            <span>We use these details for payment prefill, confirmation updates, and delivery support.</span>
                        </div>
                        <div class="checkout-form__row">
                            <label class="checkout-field">
                                <span>Full name</span>
                                <input type="text" name="name" value="<?= e($customer['name']) ?>" placeholder="Enter full name" autocomplete="name" required>
                            </label>
                            <label class="checkout-field">
                                <span>Email address</span>
                                <input type="email" name="email" value="<?= e($customer['email']) ?>" placeholder="Enter email address" autocomplete="email" required>
                            </label>
                        </div>
                        <label class="checkout-field">
                            <span>Phone number</span>
                            <input type="text" name="phone" value="<?= e($customer['phone']) ?>" placeholder="Enter phone number" autocomplete="tel" inputmode="tel" required>
                        </label>
                    </div>

                    <div class="checkout-form__section">
                        <div class="checkout-form__section-head">
                            <strong>Delivery address</strong>
                            <span>Enter the full shipping address exactly as it should appear on the parcel and invoice.</span>
                        </div>
                        <label class="checkout-field">
                            <span>Address line 1</span>
                            <input type="text" name="address_line_1" value="<?= e($customer['address_line_1']) ?>" placeholder="House number, street, or area" autocomplete="address-line1" required>
                        </label>
                        <label class="checkout-field">
                            <span>Address line 2</span>
                            <input type="text" name="address_line_2" value="<?= e($customer['address_line_2']) ?>" placeholder="Apartment, landmark, or locality (optional)" autocomplete="address-line2">
                        </label>
                        <div class="checkout-form__row checkout-form__row--triple">
                            <label class="checkout-field">
                                <span>City</span>
                                <input type="text" name="city" value="<?= e($customer['city']) ?>" placeholder="Enter city" autocomplete="address-level2" required>
                            </label>
                            <label class="checkout-field">
                                <span>State</span>
                                <input type="text" name="state" value="<?= e($customer['state']) ?>" placeholder="Enter state" autocomplete="address-level1" required>
                            </label>
                            <label class="checkout-field">
                                <span>PIN code</span>
                                <input type="text" name="postal_code" value="<?= e($customer['postal_code']) ?>" placeholder="6-digit PIN code" autocomplete="postal-code" inputmode="numeric" maxlength="6" pattern="[1-9][0-9]{5}" title="Enter a valid 6-digit PIN code" required>
                            </label>
                        </div>
                        <label class="checkout-field">
                            <span>Country</span>
                            <input type="text" name="country" value="<?= e($customer['country']) ?>" placeholder="Enter country" autocomplete="country-name" required>
                        </label>
                    </div>

                    <div class="checkout-form__section">
                        <div class="checkout-form__section-head">
                            <strong>Order note</strong>
                            <span>Add any size preference, landmark detail, or delivery instruction if needed.</span>
                        </div>
                        <label class="checkout-field checkout-field--textarea">
                            <span>Optional note</span>
                            <textarea name="notes" placeholder="Add an optional order note, size request, or delivery instruction"><?= e($customer['notes']) ?></textarea>
                        </label>
                    </div>

                    <div class="checkout-card__footer">
                        <button type="submit"<?= razorpay_checkout_ready() ? '' : ' disabled' ?>><?= razorpay_checkout_ready() ? 'Continue to Razorpay' : 'Checkout unavailable' ?></button>
                        <a class="button-link button-link--ghost" href="<?= url('cart') ?>">Back to cart</a>
                    </div>
                </form>
                <?php if (!razorpay_checkout_ready()): ?>
                    <p class="checkout-note">Secure checkout is temporarily unavailable. Please try again after the payment keys are configured.</p>
                <?php elseif ($launchCheckout): ?>
                    <p class="checkout-note checkout-note--active">Opening the Razorpay popup. If it does not appear, click the button again.</p>
                <?php endif; ?>
            </div>

            <aside class="checkout-card checkout-summary">
                <div class="checkout-summary__head">
                    <h2 class="section-heading">Order Summary</h2>
                    <span class="checkout-summary__count"><?= e((string) $totals['count']) ?> item(s)</span>
                </div>
                <div class="checkout-summary__list">
                    <?php foreach (get_cart() as $item): ?>
                        <div class="checkout-summary__item">
                            <img src="<?= e(media_url((string) $item['image_url'])) ?>" alt="<?= e((string) $item['title']) ?>">
                            <div>
                                <strong><?= e((string) $item['title']) ?></strong>
                                <span><?= e((string) $item['quantity']) ?> x <?= e(money((float) $item['price'])) ?></span>
                            </div>
                            <em><?= e(money((float) $item['price'] * (int) $item['quantity'])) ?></em>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="checkout-total-grid checkout-total-grid--summary">
                    <div><strong>Subtotal</strong><span><?= e(money($totals['subtotal'])) ?></span></div>
                    <?php if (!empty($totals['coupon'])): ?>
                        <div><strong>Coupon <?= e((string) $totals['coupon']['code']) ?></strong><span>-<?= e(money($totals['discount'])) ?></span></div>
                    <?php endif; ?>
                    <div><strong>Final Total</strong><span><?= e(money($totals['total'])) ?></span></div>
                </div>
                <div class="checkout-highlight">
                    <strong>Why this feels better</strong>
                    <ul class="checkout-trust-list">
                        <li>Secure Razorpay popup with your brand colors and logo</li>
                        <li>Paid orders land automatically in Pending Orders for the admin team</li>
                        <li>Coupon discounts already stay applied in the total shown here</li>
                    </ul>
                </div>
            </aside>
        </div>

        <form id="razorpay-verification-form" method="post" class="visually-hidden">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="_action" value="verify_checkout_payment">
            <input type="hidden" name="name" value="<?= e($customer['name']) ?>">
            <input type="hidden" name="email" value="<?= e($customer['email']) ?>">
            <input type="hidden" name="phone" value="<?= e($customer['phone']) ?>">
            <input type="hidden" name="address_line_1" value="<?= e($customer['address_line_1']) ?>">
            <input type="hidden" name="address_line_2" value="<?= e($customer['address_line_2']) ?>">
            <input type="hidden" name="city" value="<?= e($customer['city']) ?>">
            <input type="hidden" name="state" value="<?= e($customer['state']) ?>">
            <input type="hidden" name="postal_code" value="<?= e($customer['postal_code']) ?>">
            <input type="hidden" name="country" value="<?= e($customer['country']) ?>">
            <input type="hidden" name="notes" value="<?= e($customer['notes']) ?>">
            <input type="hidden" name="razorpay_payment_id" id="razorpay_payment_id">
            <input type="hidden" name="razorpay_order_id" id="razorpay_order_id">
            <input type="hidden" name="razorpay_signature" id="razorpay_signature">
        </form>
    <?php endif; ?>
</section>

<?php if ($razorpayOptions !== null): ?>
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    <script id="razorpay-checkout-options" type="application/json"><?= json_encode($razorpayOptions, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) ?></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var configNode = document.getElementById('razorpay-checkout-options');
            var verificationForm = document.getElementById('razorpay-verification-form');
            if (!configNode || !verificationForm || typeof Razorpay === 'undefined') {
                return;
            }

            var options = JSON.parse(configNode.textContent);
            options.handler = function (response) {
                document.getElementById('razorpay_payment_id').value = response.razorpay_payment_id || '';
                document.getElementById('razorpay_order_id').value = response.razorpay_order_id || '';
                document.getElementById('razorpay_signature').value = response.razorpay_signature || '';
                verificationForm.submit();
            };
            options.modal = {
                ondismiss: function () {
                    document.body.classList.remove('checkout-payment-open');
                }
            };

            document.body.classList.add('checkout-payment-open');
            var razorpay = new Razorpay(options);
            razorpay.open();
        });
    </script>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
