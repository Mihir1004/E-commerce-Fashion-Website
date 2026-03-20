<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

if (is_admin_logged_in()) {
    redirect('admin/dashboard.php');
}

$error = '';
if (is_post()) {
    if (!verify_csrf($_POST['_csrf'] ?? null)) {
        $error = 'Security token mismatch.';
    } elseif (!authenticate_admin(trim((string) $_POST['email']), (string) $_POST['password'])) {
        $error = 'Invalid email or password.';
    } else {
        redirect('admin/dashboard.php');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Login | <?= e(setting('site_name')) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bodoni+Moda:wght@400;500;600;700&family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset_url('assets/css/main.css') ?>?v=<?= e(APP_VERSION) ?>">
</head>
<body class="admin-login-body">
<section class="admin-login">
    <div class="admin-login__panel">
        <div class="admin-login__intro">
            <span class="admin-pill">Secure Access</span>
            <h1 class="page-title admin-login__title">Run the storefront from a clean, focused admin.</h1>
            <p class="page-copy">Manage only the essentials: hero sliders, collections, products, blogs, testimonials, FAQs, coupons, and order follow-up.</p>
            <div class="admin-login__highlights">
                <div>
                    <strong>Storefront</strong>
                    <span>Hero slider, collections, products, and core catalog updates</span>
                </div>
                <div>
                    <strong>Content</strong>
                    <span>Blogs, testimonials, and FAQs aligned with the frontend</span>
                </div>
                <div>
                    <strong>Operations</strong>
                    <span>Coupon codes plus pending and completed order enquiries</span>
                </div>
            </div>
        </div>
        <div class="admin-login__card">
            <span class="admin-topbar__eyebrow">Administrator Sign In</span>
            <h2 class="page-title admin-login__form-title">Welcome back</h2>
            <p class="page-copy">Sign in to continue managing the SHESH FOREVER storefront.</p>
            <?php if ($error): ?><div class="flash error admin-login__flash"><?= e($error) ?></div><?php endif; ?>
            <form class="admin-form admin-login__form" method="post">
                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                <input type="email" name="email" value="sheshforever@gmail.com" placeholder="Email" required>
                <input type="password" name="password" placeholder="Password" required>
                <button type="submit">Sign in</button>
            </form>
            <div class="admin-login__credentials">
                <span>Default login</span>
                <strong>sheshforever@gmail.com</strong>
                <strong>admin123</strong>
            </div>
        </div>
    </div>
</section>
</body>
</html>
