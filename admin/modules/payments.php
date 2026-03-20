<?php

declare(strict_types=1);

require_once __DIR__ . '/../_bootstrap.php';
require_admin();

flash('success', 'Razorpay is no longer managed from admin. Checkout now uses the site payment configuration directly.');
redirect('admin/dashboard.php');
