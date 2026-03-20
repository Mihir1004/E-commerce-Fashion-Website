<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (is_post()) {
    ensure_csrf();

    if (isset($_POST['apply_coupon'])) {
        $result = apply_coupon_to_cart((string) ($_POST['coupon_code'] ?? ''));
        flash($result['success'] ? 'success' : 'error', $result['message']);
        redirect('cart.php');
    }

    if (isset($_POST['remove_coupon'])) {
        clear_applied_coupon();
        flash('success', 'Coupon removed.');
        redirect('cart.php');
    }

    foreach ($_POST['quantity'] ?? [] as $productId => $quantity) {
        update_cart_quantity((int) $productId, (int) $quantity);
    }
    flash('success', 'Cart updated successfully.');
    redirect('cart.php');
}

$pageTitle = 'Cart | ' . setting('site_name');
$bodyClass = 'cart-page';
$cart = get_cart();
$totals = cart_totals();
$cartItemCount = count($cart);
include __DIR__ . '/includes/header.php';
?>
<section class="cart-shell page-width">
    <div class="cart-hero">
        <div class="cart-hero__copy">
            <span class="cart-kicker">Cart Review</span>
            <h1 class="page-title cart-title">Your Cart</h1>
            <p class="page-copy cart-hero__text">Review your selected pieces, refine quantities, and move forward with a checkout flow that feels clean, premium, and easy to trust.</p>
        </div>
        <?php if ($cart): ?>
            <div class="cart-hero__stats">
                <div class="cart-hero__stat">
                    <strong><?= e((string) $totals['count']) ?></strong>
                    <span>Items in bag</span>
                </div>
                <div class="cart-hero__stat cart-hero__stat--total">
                    <strong><?= e(money(!empty($totals['coupon']) ? $totals['total'] : $totals['subtotal'])) ?></strong>
                    <span><?= !empty($totals['coupon']) ? 'Payable after discount' : 'Current subtotal' ?></span>
                </div>
                <div class="cart-hero__stat">
                    <strong><?= e((string) $cartItemCount) ?></strong>
                    <span>Design<?= $cartItemCount === 1 ? '' : 's' ?> selected</span>
                </div>
            </div>
        <?php endif; ?>
    </div>
    <?php if ($flashes = get_flashes()): ?>
        <div class="flash-stack flash-stack--inline flash-stack--spaced">
            <?php foreach ($flashes as $flash): ?><div class="flash <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endforeach; ?>
        </div>
    <?php endif; ?>
    <?php if ($cart): ?>
        <div class="cart-layout">
            <div class="cart-main">
                <form method="post" class="cart-list" id="cart-update-form">
                    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                    <div class="cart-panel cart-panel--items">
                        <div class="cart-panel__head">
                            <div>
                                <span class="cart-panel__eyebrow">Selected Pieces</span>
                                <h2 class="cart-section-title">Bag Items</h2>
                            </div>
                            <span class="checkout-summary__count"><?= e((string) $totals['count']) ?> item(s)</span>
                        </div>
                        <div class="cart-items">
                            <?php foreach ($cart as $item): ?>
                                <?php $lineTotal = (float) $item['price'] * (int) $item['quantity']; ?>
                                <article class="cart-item">
                                    <a class="cart-item__image" href="<?= url('product/' . $item['handle']) ?>">
                                        <img src="<?= e(media_url((string) $item['image_url'])) ?>" alt="<?= e((string) $item['title']) ?>">
                                    </a>
                                    <div class="cart-item__content">
                                        <div class="cart-item__meta">
                                            <span class="cart-item__eyebrow">SHESH FOREVER edit</span>
                                            <h3 class="product-card__title cart-item-title"><a href="<?= url('product/' . $item['handle']) ?>"><?= e((string) $item['title']) ?></a></h3>
                                            <p class="page-copy cart-item__copy">A polished pick ready for secure checkout, gifting, or a quick quantity update before payment.</p>
                                        </div>
                                        <div class="cart-item__footer">
                                            <label class="cart-qty-field">
                                                <span>Quantity</span>
                                                <div class="quantity-stepper" data-quantity-stepper>
                                                    <button class="quantity-stepper__button" type="button" data-quantity-action="decrease" aria-label="Decrease quantity">-</button>
                                                    <input class="cart-qty quantity-stepper__input" type="number" min="0" step="1" inputmode="numeric" name="quantity[<?= e((string) $item['product_id']) ?>]" value="<?= e((string) $item['quantity']) ?>">
                                                    <button class="quantity-stepper__button" type="button" data-quantity-action="increase" aria-label="Increase quantity">+</button>
                                                </div>
                                            </label>
                                            <div class="cart-item__price-block">
                                                <span>Unit price <?= e(money((float) $item['price'])) ?></span>
                                                <strong><?= e(money($lineTotal)) ?></strong>
                                            </div>
                                        </div>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </form>

                <div class="cart-panel cart-panel--coupon">
                    <div class="cart-panel__head cart-panel__head--tight">
                        <div>
                            <span class="cart-panel__eyebrow">Offer Access</span>
                            <h2 class="cart-section-title">Promo Code</h2>
                        </div>
                    </div>
                    <p class="page-copy cart-panel__copy">Use the active code from the top notice bar to apply your live campaign discount before checkout.</p>
                    <?php if (!empty($totals['coupon'])): ?>
                        <div class="cart-coupon-card__active">
                            <div>
                                <span class="cart-coupon-card__pill"><?= e((string) $totals['coupon']['code']) ?></span>
                                <strong class="cart-coupon-card__amount">Savings applied: <?= e(money($totals['discount'])) ?></strong>
                            </div>
                            <form method="post" class="cart-coupon-form cart-coupon-form--inline">
                                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                                <button type="submit" name="remove_coupon" value="1">Remove coupon</button>
                            </form>
                        </div>
                    <?php else: ?>
                        <form method="post" class="cart-coupon-form">
                            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                            <input type="text" name="coupon_code" placeholder="Enter promo code" autocomplete="off">
                            <button type="submit" name="apply_coupon" value="1">Apply code</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>

            <aside class="cart-sidebar">
                <div class="cart-card cart-summary-card">
                    <div class="cart-summary-card__head">
                        <div>
                            <span class="cart-panel__eyebrow">Order Snapshot</span>
                            <h2 class="cart-section-title">Summary</h2>
                        </div>
                        <span class="checkout-summary__count"><?= e((string) $totals['count']) ?> item(s)</span>
                    </div>
                    <div class="cart-summary-card__rows">
                        <div class="cart-summary-card__row">
                            <span>Subtotal</span>
                            <strong><?= e(money($totals['subtotal'])) ?></strong>
                        </div>
                        <?php if (!empty($totals['coupon'])): ?>
                            <div class="cart-summary-card__row">
                                <span>Coupon <?= e((string) $totals['coupon']['code']) ?></span>
                                <strong>-<?= e(money($totals['discount'])) ?></strong>
                            </div>
                        <?php endif; ?>
                        <div class="cart-summary-card__row cart-summary-card__row--total">
                            <span><?= !empty($totals['coupon']) ? 'Final total' : 'Estimated total' ?></span>
                            <strong><?= e(money($totals['total'])) ?></strong>
                        </div>
                    </div>
                    <p class="cart-summary__note">
                        <?= razorpay_checkout_ready()
                            ? 'Continue to secure Razorpay checkout with your live total and any discount already carried forward.'
                            : 'Secure checkout will open here as soon as Razorpay is configured for the site.' ?>
                    </p>
                    <div class="cart-summary-card__highlight">
                        <strong>What happens next</strong>
                        <span><?= razorpay_checkout_ready() ? 'Your checkout flow opens with a cleaner payment-ready summary.' : 'Your cart is ready for Razorpay checkout as soon as payment configuration is available.' ?></span>
                    </div>
                    <div class="cart-summary__actions">
                        <button type="submit" form="cart-update-form">Update cart</button>
                        <a class="button-link" href="<?= e(url('checkout')) ?>">
                            Proceed to checkout
                        </a>
                    </div>
                    <a class="button-link button-link--ghost cart-summary-card__secondary" href="<?= e(url('shop.php')) ?>">Continue shopping</a>
                </div>

                <div class="cart-card cart-support-card">
                    <span class="cart-panel__eyebrow">Need Assistance?</span>
                    <strong>Ask about sizing, delivery timing, or bulk orders before you continue.</strong>
                    <p class="page-copy">The support team can help you confirm product or delivery details before you continue to secure payment.</p>
                    <a class="button-link button-link--ghost" href="<?= e(url('contact')) ?>">Contact support</a>
                </div>
            </aside>
        </div>
    <?php else: ?>
        <div class="empty-state cart-empty-state">
            <strong>Your cart is empty.</strong>
            <span>Explore the collection and add your favorite SHESH FOREVER pieces to build a more polished order.</span>
            <div class="cart-empty-state__actions">
                <a class="button-link" href="<?= e(url('shop.php')) ?>">Explore collection</a>
                <a class="button-link button-link--ghost" href="<?= e(url('contact')) ?>">Need styling help?</a>
            </div>
        </div>
    <?php endif; ?>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
