<?php

declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function request_method(): string
{
    return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
}

function is_post(): bool
{
    return request_method() === 'POST';
}

function request(string $key, mixed $default = null): mixed
{
    return $_POST[$key] ?? $_GET[$key] ?? $default;
}

function request_int(string $key, int $default = 0): int
{
    return (int) request($key, $default);
}

function current_path(): string
{
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    $path = parse_url($uri, PHP_URL_PATH);

    return $path ?: '/';
}

function root_url(): string
{
    if (PHP_SAPI === 'cli') {
        return rtrim((string) getenv('APP_BASE_URL'), '/');
    }

    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $documentRoot = rtrim(str_replace('\\', '/', (string) ($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
    $rootPath = str_replace('\\', '/', ROOT_PATH);

    if ($documentRoot !== '' && str_starts_with($rootPath, $documentRoot)) {
        $baseDir = substr($rootPath, strlen($documentRoot)) ?: '';
        $baseDir = $baseDir === '/' ? '' : rtrim($baseDir, '/');
    } else {
        $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
        $baseDir = str_replace('\\', '/', dirname($scriptName));
        $baseDir = $baseDir === '/' ? '' : rtrim($baseDir, '/');
    }

    return rtrim(sprintf('%s://%s%s', $scheme, $host, $baseDir), '/');
}

function url(string $path = ''): string
{
    $base = root_url();
    $path = ltrim($path, '/');

    return $path === '' ? $base : $base . '/' . $path;
}

function asset_url(string $path): string
{
    return url(ltrim($path, '/'));
}

function redirect(string $path, int $statusCode = 302): never
{
    if (str_starts_with($path, 'http')) {
        $location = $path;
    } elseif (str_starts_with($path, '/')) {
        $location = $path;
    } else {
        $location = url($path);
    }

    header('Location: ' . $location, true, $statusCode);
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['_csrf'];
}

function verify_csrf(?string $token): bool
{
    return is_string($token) && hash_equals($_SESSION['_csrf'] ?? '', $token);
}

function ensure_csrf(): void
{
    if (!verify_csrf($_POST['_csrf'] ?? null)) {
        http_response_code(419);
        exit('Invalid CSRF token.');
    }
}

function flash(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $messages = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);

    return $messages;
}

function fetch_all(string $sql, array $params = []): array
{
    $statement = db()->prepare($sql);
    $statement->execute($params);

    return $statement->fetchAll();
}

function fetch_one(string $sql, array $params = []): ?array
{
    $statement = db()->prepare($sql);
    $statement->execute($params);
    $row = $statement->fetch();

    return $row ?: null;
}

function execute_query(string $sql, array $params = []): bool
{
    $statement = db()->prepare($sql);

    return $statement->execute($params);
}

function slugify(string $value): string
{
    $value = strtolower(trim($value));
    $value = preg_replace('/[^a-z0-9]+/', '-', $value) ?: '';

    return trim($value, '-') ?: 'item';
}

function money(float|int|string|null $value): string
{
    return "\u{20B9}" . number_format((float) $value, 2);
}

function normalized_postal_code(?string $value, ?string $country = null): string
{
    $postalCode = trim((string) $value);
    $country = strtolower(trim((string) $country));

    if ($postalCode === '') {
        return '';
    }

    if (in_array($country, ['', 'india', 'in', 'bharat'], true)) {
        return preg_replace('/\s+/', '', $postalCode) ?? $postalCode;
    }

    $postalCode = strtoupper($postalCode);
    $postalCode = preg_replace('/\s+/', ' ', $postalCode) ?? $postalCode;

    return trim($postalCode);
}

function valid_postal_code(?string $value, ?string $country = null): bool
{
    $postalCode = normalized_postal_code($value, $country);
    $country = strtolower(trim((string) $country));

    if ($postalCode === '') {
        return false;
    }

    if (in_array($country, ['', 'india', 'in', 'bharat'], true)) {
        return preg_match('/^[1-9][0-9]{5}$/', $postalCode) === 1;
    }

    return preg_match('/^[A-Z0-9][A-Z0-9 -]{1,10}[A-Z0-9]$/', $postalCode) === 1;
}

function media_url(?string $path): string
{
    $path = trim((string) $path);
    if ($path === '') {
        return '';
    }

    if (preg_match('#^(https?:)?//#i', $path) === 1 || str_starts_with($path, 'data:')) {
        return $path;
    }

    return asset_url(ltrim($path, '/'));
}

function upload_attempted(array $file): bool
{
    return ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
}

function uploaded_media_or_existing(array $file, string $directory, ?string $current = null): ?string
{
    $current = trim((string) $current);
    if (!upload_attempted($file)) {
        return $current === '' ? null : $current;
    }

    return upload_media($file, $directory);
}

function normalized_uploaded_files(array $files): array
{
    if (!isset($files['name'])) {
        return [];
    }

    if (!is_array($files['name'])) {
        return [$files];
    }

    $normalized = [];
    foreach ($files['name'] as $index => $name) {
        $normalized[] = [
            'name' => $name,
            'type' => $files['type'][$index] ?? '',
            'tmp_name' => $files['tmp_name'][$index] ?? '',
            'error' => $files['error'][$index] ?? UPLOAD_ERR_NO_FILE,
            'size' => $files['size'][$index] ?? 0,
        ];
    }

    return $normalized;
}

function uploaded_file_count(array $files): int
{
    $count = 0;
    foreach (normalized_uploaded_files($files) as $file) {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $count++;
        }
    }

    return $count;
}

function upload_multiple_media(array $files, string $directory = 'general', int $limit = 10): array
{
    $uploaded = [];
    foreach (normalized_uploaded_files($files) as $file) {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            continue;
        }

        if (count($uploaded) >= $limit) {
            break;
        }

        $path = upload_media($file, $directory);
        if ($path !== null) {
            $uploaded[] = $path;
        }
    }

    return $uploaded;
}

function phone_href(?string $value): string
{
    $phone = preg_replace('/[^0-9+]/', '', (string) $value) ?: '';

    return $phone;
}

function whatsapp_url_from_phone(?string $value, string $message = 'Hi'): string
{
    $phone = preg_replace('/\D+/', '', (string) $value) ?: '';
    $text = rawurlencode($message);

    return 'https://api.whatsapp.com/send?phone=' . $phone . '&text=' . $text;
}

function rating_stars(int $rating): string
{
    $rating = max(0, min(5, $rating));

    return str_repeat('&#9733;', $rating) . str_repeat('&#9734;', max(0, 5 - $rating));
}

function google_map_embed_url(?string $address): string
{
    $query = trim((string) $address);
    if ($query === '') {
        return '';
    }

    return 'https://www.google.com/maps?q=' . rawurlencode($query) . '&output=embed';
}

function site_settings(): array
{
    static $settings = null;

    if (is_array($settings)) {
        return $settings;
    }

    $rows = [];
    try {
        $rows = fetch_all('SELECT setting_key, setting_value FROM settings');
    } catch (Throwable) {
        $rows = [];
    }

    $settings = [];

    foreach ($rows as $row) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }

    $defaults = [
        'site_name' => APP_NAME,
        'site_tagline' => "Ahmedabad's Premium Ethnic & Western Wear for Women",
        'primary_phone' => '+91 76000 58863',
        'primary_email' => 'thenewfashion42@gmail.com',
        'store_address' => 'Ahmedabad, Gujarat, India',
        'announcement_primary' => 'EXCLUSIVE DISCOUNT ON PREPAID ORDERS | USE CODE: SHESHFOREVER10',
        'announcement_secondary' => 'WORLDWIDE SHIPPING | FREE DELIVERY',
        'announcement_tertiary' => '',
        'seo_title' => "SHESH FOREVER | Ahmedabad's Premium Ethnic & Western Wear for Women",
        'seo_description' => "Explore SHESH FOREVER - Ahmedabad's trusted ethnic and fusion wear brand. Shop anarkalis, lehengas, dresses and western sets with easy ordering and standout style.",
        'footer_about' => 'At SHESH FOREVER, we strive to provide our customers with outfits that reflect their true selves, making them feel confident and gorgeous inside and out.',
        'instagram_url' => 'https://www.instagram.com/shesh_forever_official/',
        'instagram_handle' => '@shesh_forever_official',
        'facebook_url' => '',
        'facebook_handle' => '',
        'youtube_url' => '',
        'youtube_handle' => '',
        'whatsapp_url' => whatsapp_url_from_phone('+91 76000 58863'),
        'google_maps_url' => 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode('Ahmedabad, Gujarat, India'),
        'mail_transport' => MAIL_TRANSPORT,
        'mail_host' => MAIL_HOST,
        'mail_port' => (string) MAIL_PORT,
        'mail_encryption' => MAIL_ENCRYPTION,
        'mail_username' => MAIL_USERNAME,
        'mail_password' => MAIL_PASSWORD,
        'mail_from_address' => MAIL_FROM_ADDRESS,
        'mail_from_name' => MAIL_FROM_NAME !== '' ? MAIL_FROM_NAME : APP_NAME,
        'admin_order_email' => ADMIN_ORDER_EMAIL !== '' ? ADMIN_ORDER_EMAIL : 'thenewfashion42@gmail.com',
        'footer_background' => 'https://idaho-o.com/cdn/shop/files/ss.png?v=1733751228',
        'footer_whatsapp_icon' => 'https://idaho-o.com/cdn/shop/files/whatsapp_2_small.png?v=1732271055',
        'logo_url' => 'assets/images/logo.png',
    ];

    return array_merge($defaults, $settings);
}

function setting(string $key, ?string $default = null): ?string
{
    $settings = site_settings();

    return $settings[$key] ?? $default;
}

function razorpay_settings(): array
{
    return [
        'key_id' => RAZORPAY_KEY_ID,
        'key_secret' => RAZORPAY_KEY_SECRET,
        'checkout_name' => RAZORPAY_CHECKOUT_NAME !== '' ? RAZORPAY_CHECKOUT_NAME : (setting('site_name', APP_NAME) ?: APP_NAME),
        'checkout_description' => RAZORPAY_CHECKOUT_DESCRIPTION !== '' ? RAZORPAY_CHECKOUT_DESCRIPTION : 'Secure checkout powered by Razorpay.',
        'theme_color' => preg_match('/^#[0-9A-Fa-f]{6}$/', RAZORPAY_THEME_COLOR)
            ? RAZORPAY_THEME_COLOR
            : '#7a2139',
    ];
}

function razorpay_checkout_ready(): bool
{
    $settings = razorpay_settings();

    return $settings['key_id'] !== '' && $settings['key_secret'] !== '';
}

function razorpay_api_request(string $method, string $endpoint, array $payload = []): array
{
    $settings = razorpay_settings();
    if ($settings['key_id'] === '' || $settings['key_secret'] === '') {
        return ['success' => false, 'message' => 'Razorpay checkout is not configured right now.'];
    }

    $url = 'https://api.razorpay.com' . $endpoint;
    $body = $payload === [] ? '' : json_encode($payload, JSON_UNESCAPED_SLASHES);
    $authorization = base64_encode($settings['key_id'] . ':' . $settings['key_secret']);
    $headers = [
        'Authorization: Basic ' . $authorization,
        'Content-Type: application/json',
    ];

    $statusCode = 0;
    $responseBody = '';

    if (function_exists('curl_init')) {
        $handle = curl_init($url);
        curl_setopt_array($handle, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => strtoupper($method),
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_CONNECTTIMEOUT => 10,
        ]);

        if ($body !== '') {
            curl_setopt($handle, CURLOPT_POSTFIELDS, $body);
        }

        $responseBody = (string) curl_exec($handle);
        $statusCode = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        $curlError = curl_error($handle);
        curl_close($handle);

        if ($responseBody === '' && $curlError !== '') {
            return ['success' => false, 'message' => 'Unable to contact Razorpay: ' . $curlError];
        }
    } else {
        $context = stream_context_create([
            'http' => [
                'method' => strtoupper($method),
                'header' => implode("\r\n", $headers),
                'content' => $body,
                'ignore_errors' => true,
                'timeout' => 20,
            ],
        ]);

        $responseBody = (string) @file_get_contents($url, false, $context);
        $statusLine = $http_response_header[0] ?? '';
        if (preg_match('/\s(\d{3})\s/', $statusLine, $matches) === 1) {
            $statusCode = (int) $matches[1];
        }
    }

    $decoded = json_decode($responseBody, true);
    if ($statusCode >= 200 && $statusCode < 300 && is_array($decoded)) {
        return ['success' => true, 'data' => $decoded];
    }

    $message = 'Razorpay request failed.';
    if (is_array($decoded)) {
        $message = trim((string) ($decoded['error']['description'] ?? $decoded['error']['reason'] ?? $decoded['message'] ?? $message));
    } elseif ($responseBody !== '') {
        $message = trim($responseBody);
    }

    return ['success' => false, 'message' => $message];
}

function razorpay_create_order(array $customer, array $totals): array
{
    $payableTotal = (float) ($totals['total'] ?? 0);
    if ($payableTotal <= 0) {
        return ['success' => false, 'message' => 'A payable order total is required for Razorpay checkout.'];
    }

    $amount = (int) max(10, round($payableTotal * 100));
    $receipt = substr('sf_' . date('YmdHis') . '_' . bin2hex(random_bytes(3)), 0, 40);

    $response = razorpay_api_request('POST', '/v1/orders', [
        'amount' => $amount,
        'currency' => 'INR',
        'receipt' => $receipt,
        'notes' => [
            'customer_name' => truncate_text((string) ($customer['name'] ?? ''), 60),
            'customer_email' => truncate_text((string) ($customer['email'] ?? ''), 80),
            'customer_phone' => truncate_text((string) ($customer['phone'] ?? ''), 30),
            'items' => (string) cart_count(),
        ],
    ]);

    if (!$response['success']) {
        return $response;
    }

    return [
        'success' => true,
        'data' => $response['data'],
    ];
}

function razorpay_verify_payment_signature(string $orderId, string $paymentId, string $signature): bool
{
    $settings = razorpay_settings();
    if ($settings['key_secret'] === '' || $orderId === '' || $paymentId === '' || $signature === '') {
        return false;
    }

    $generatedSignature = hash_hmac('sha256', $orderId . '|' . $paymentId, $settings['key_secret']);

    return hash_equals($generatedSignature, $signature);
}

function paid_order_filter_sql(string $alias = ''): string
{
    $prefix = trim($alias);
    if ($prefix !== '' && !str_ends_with($prefix, '.')) {
        $prefix .= '.';
    }

    return "(COALESCE({$prefix}payment_reference, '') <> '' OR COALESCE({$prefix}payment_gateway, '') = 'razorpay')";
}

function normalized_phone_lookup(string $value): string
{
    return preg_replace('/\D+/', '', trim($value)) ?: '';
}

function paid_order_phone_sql(string $alias = ''): string
{
    $prefix = trim($alias);
    if ($prefix !== '' && !str_ends_with($prefix, '.')) {
        $prefix .= '.';
    }

    return "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(LOWER(TRIM(COALESCE({$prefix}phone, ''))), ' ', ''), '-', ''), '(', ''), ')', ''), '+', ''), '.', '')";
}

function customer_order_history(string $email = '', string $phone = ''): array
{
    $email = strtolower(trim($email));
    $phone = normalized_phone_lookup($phone);
    if ($email === '' && $phone === '') {
        return [];
    }

    $conditions = [];
    $params = [];

    if ($email !== '') {
        $conditions[] = "LOWER(TRIM(COALESCE(email, ''))) = :email";
        $params['email'] = $email;
    }

    if ($phone !== '') {
        $phoneSql = paid_order_phone_sql();
        $conditions[] = "({$phoneSql} = :phone OR RIGHT({$phoneSql}, 10) = :phone_last10)";
        $params['phone'] = $phone;
        $params['phone_last10'] = substr($phone, -10);
    }

    if ($conditions === []) {
        return [];
    }

    return fetch_all(
        'SELECT * FROM contacts
         WHERE ' . paid_order_filter_sql() . '
           AND (' . implode(' OR ', $conditions) . ')
         ORDER BY created_at DESC, id DESC
         LIMIT 50',
        $params
    );
}

function order_history_summary_lines(string $message): array
{
    $lines = preg_split('/\R/', $message) ?: [];
    $capture = false;
    $summary = [];

    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '') {
            continue;
        }

        if ($line === 'Order summary:') {
            $capture = true;
            continue;
        }

        if ($capture && $line === 'Payment summary:') {
            break;
        }

        if ($capture) {
            $summary[] = $line;
        }
    }

    return $summary;
}

function get_announcements(): array
{
    $messages = [];
    $noticeCoupon = featured_coupon();
    $noticeCouponCode = strtoupper((string) ($noticeCoupon['code'] ?? ''));

    if ($noticeCoupon) {
        $messages[] = coupon_notice_message($noticeCoupon);
    }

    foreach ([setting('announcement_primary'), setting('announcement_secondary'), setting('announcement_tertiary')] as $message) {
        $message = trim((string) $message);
        if ($message === '') {
            continue;
        }

        if ($noticeCouponCode !== '' && str_contains(strtoupper($message), $noticeCouponCode)) {
            continue;
        }

        $messages[] = $message;
    }

    return array_slice(array_values(array_unique($messages)), 0, 3);
}

function featured_coupon(): ?array
{
    ensure_admin_management_schema();

    return fetch_one('SELECT * FROM coupon_codes WHERE is_active = 1 ORDER BY sort_order ASC, id ASC LIMIT 1');
}

function get_coupon_by_code(string $code): ?array
{
    $code = strtoupper(trim($code));
    if ($code === '') {
        return null;
    }

    ensure_admin_management_schema();

    return fetch_one('SELECT * FROM coupon_codes WHERE is_active = 1 AND UPPER(code) = :code LIMIT 1', ['code' => $code]);
}

function coupon_notice_message(array $coupon): string
{
    $discountValue = (float) ($coupon['discount_value'] ?? 0);
    $discountType = (string) ($coupon['discount_type'] ?? 'percent');
    $minOrder = (float) ($coupon['min_order_amount'] ?? 0);
    $offer = $discountType === 'flat'
        ? "\u{20B9}" . number_format($discountValue, 0) . ' off'
        : rtrim(rtrim(number_format($discountValue, 2), '0'), '.') . '% off';

    $message = 'Use code ' . strtoupper((string) ($coupon['code'] ?? '')) . ' for ' . $offer;
    if ($minOrder > 0) {
        $message .= ' on orders above ' . money($minOrder);
    }

    return strtoupper($message);
}

function applied_coupon_code(): string
{
    return strtoupper(trim((string) ($_SESSION['applied_coupon_code'] ?? '')));
}

function clear_applied_coupon(): void
{
    unset($_SESSION['applied_coupon_code']);
}

function apply_coupon_to_cart(string $code): array
{
    $code = strtoupper(trim($code));
    if ($code === '') {
        clear_applied_coupon();

        return ['success' => false, 'message' => 'Enter a valid coupon code.'];
    }

    $coupon = get_coupon_by_code($code);
    if (!$coupon) {
        clear_applied_coupon();

        return ['success' => false, 'message' => 'That coupon code is not valid right now.'];
    }

    $subtotal = 0.0;
    foreach (get_cart() as $item) {
        $subtotal += (float) $item['price'] * (int) $item['quantity'];
    }

    $minimum = (float) ($coupon['min_order_amount'] ?? 0);
    if ($minimum > $subtotal) {
        clear_applied_coupon();

        return ['success' => false, 'message' => 'This code works on orders above ' . money($minimum) . '.'];
    }

    $_SESSION['applied_coupon_code'] = $coupon['code'];

    return ['success' => true, 'message' => 'Coupon applied successfully.', 'coupon' => $coupon];
}

function coupon_discount_amount(float $subtotal, array $coupon): float
{
    $discountValue = (float) ($coupon['discount_value'] ?? 0);
    $discountType = (string) ($coupon['discount_type'] ?? 'percent');

    if ($discountType === 'flat') {
        return min($subtotal, $discountValue);
    }

    return round($subtotal * ($discountValue / 100), 2);
}

function valid_applied_coupon(float $subtotal): ?array
{
    $code = applied_coupon_code();
    if ($code === '') {
        return null;
    }

    $coupon = get_coupon_by_code($code);
    if (!$coupon) {
        clear_applied_coupon();

        return null;
    }

    $minimum = (float) ($coupon['min_order_amount'] ?? 0);
    if ($minimum > $subtotal) {
        clear_applied_coupon();

        return null;
    }

    return $coupon;
}

function get_pages(bool $publishedOnly = true): array
{
    $sql = 'SELECT * FROM pages';

    if ($publishedOnly) {
        $sql .= ' WHERE is_published = 1';
    }

    $sql .= ' ORDER BY sort_order ASC, title ASC';

    return fetch_all($sql);
}

function footer_policy_pages(): array
{
    $policySlugs = [
        'shipping-policy',
        'privacy-policy',
        'refund-policy',
        'terms-conditions',
    ];

    $pages = get_pages(true);

    return array_values(array_filter(
        $pages,
        static fn (array $page): bool => in_array((string) ($page['slug'] ?? ''), $policySlugs, true)
    ));
}

function social_handle_from_url(string $url, string $platform): string
{
    $path = trim((string) parse_url($url, PHP_URL_PATH), '/');
    if ($path === '') {
        return ucfirst($platform);
    }

    $segments = array_values(array_filter(explode('/', $path), static fn (string $segment): bool => $segment !== ''));
    $lastSegment = end($segments);
    if ($lastSegment === false || $lastSegment === '') {
        return ucfirst($platform);
    }

    if ($platform === 'youtube' && str_starts_with($lastSegment, '@')) {
        return $lastSegment;
    }

    return '@' . ltrim($lastSegment, '@');
}

function footer_social_links(): array
{
    $settings = site_settings();
    $items = [
        [
            'platform' => 'instagram',
            'label' => 'Instagram',
            'url' => trim((string) ($settings['instagram_url'] ?? '')),
            'handle' => trim((string) ($settings['instagram_handle'] ?? '')),
        ],
        [
            'platform' => 'facebook',
            'label' => 'Facebook',
            'url' => trim((string) ($settings['facebook_url'] ?? '')),
            'handle' => trim((string) ($settings['facebook_handle'] ?? '')),
        ],
        [
            'platform' => 'youtube',
            'label' => 'YouTube',
            'url' => trim((string) ($settings['youtube_url'] ?? '')),
            'handle' => trim((string) ($settings['youtube_handle'] ?? '')),
        ],
    ];

    $links = [];
    foreach ($items as $item) {
        if ($item['url'] === '') {
            continue;
        }

        $handle = $item['handle'] !== '' ? $item['handle'] : social_handle_from_url($item['url'], $item['platform']);
        $links[] = [
            'platform' => $item['platform'],
            'label' => $item['label'],
            'url' => $item['url'],
            'handle' => $handle,
        ];
    }

    return $links;
}

function normalize_product_gallery(mixed $value): array
{
    if (is_string($value)) {
        $decoded = json_decode($value, true);
        $gallery = is_array($decoded) ? $decoded : [];
    } elseif (is_array($value)) {
        $gallery = $value;
    } else {
        $gallery = [];
    }

    if (array_is_list($gallery)) {
        return [
            'images' => array_values(array_filter($gallery, static fn (mixed $item): bool => is_string($item) && trim($item) !== '')),
            'spec_groups' => [],
        ];
    }

    return [
        'images' => array_values(array_filter($gallery['images'] ?? [], static fn (mixed $item): bool => is_string($item) && trim($item) !== '')),
        'spec_groups' => is_array($gallery['spec_groups'] ?? null) ? $gallery['spec_groups'] : [],
    ];
}

function encode_product_gallery(array $images = [], array $specGroups = []): string
{
    $images = array_values(array_unique(array_filter(array_map(static fn (mixed $item): string => trim((string) $item), $images))));
    if ($specGroups === []) {
        return json_encode($images, JSON_UNESCAPED_SLASHES);
    }

    return json_encode([
        'images' => $images,
        'spec_groups' => $specGroups,
    ], JSON_UNESCAPED_SLASHES);
}

function gallery_images_from_gallery(array $gallery, ?string $primaryImage = null, int $limit = 4): array
{
    $images = $gallery['images'] ?? [];
    $primaryImage = trim((string) $primaryImage);
    if ($primaryImage !== '') {
        array_unshift($images, $primaryImage);
    }

    $images = array_values(array_unique(array_filter(array_map(static fn (mixed $item): string => trim((string) $item), $images))));

    return array_slice($images, 0, $limit);
}

function collection_product_type_suggestions(): array
{
    return [
        'kurti-sets' => 'Kurti Set',
        'three-piece-kurti-sets' => 'Three Piece Kurti Set',
        'kurtis-only-top' => 'Kurti Top',
        'sarees' => 'Saree',
        'mini-dresses' => 'Mini Dress',
        'long-dresses' => 'Long Dress',
        'short-dresses' => 'Short Dress',
        'jumpsuits' => 'Jumpsuit',
        'co-ord-sets' => 'Co-ord Set',
        'sharara-sets-wedding-wear' => 'Sharara Set',
        'wedding-wear-outfits-heavy-collection' => 'Wedding Wear',
    ];
}

function infer_product_type(?string $collectionHandle, string $currentValue = ''): string
{
    $currentValue = trim($currentValue);
    if ($currentValue !== '') {
        return $currentValue;
    }

    $map = collection_product_type_suggestions();

    return $map[(string) $collectionHandle] ?? 'Women Wear';
}

function infer_product_excerpt(string $title, ?array $collection = null, string $currentValue = ''): string
{
    $currentValue = trim($currentValue);
    if ($currentValue !== '') {
        return $currentValue;
    }

    $title = trim($title);
    if ($title === '') {
        return '';
    }

    $collectionTitle = trim((string) ($collection['title'] ?? 'SHESH FOREVER collection'));
    $collectionDescription = trim((string) ($collection['description'] ?? ''));
    $sentence = $title . ' by SHESH FOREVER is part of our ' . $collectionTitle . ' edit.';
    $supporting = $collectionDescription !== '' ? $collectionDescription : 'Designed for polished day-to-evening styling with a confident women wear feel.';

    return '<p>' . htmlspecialchars($sentence . ' ' . $supporting, ENT_QUOTES, 'UTF-8') . '</p>';
}

function infer_product_description_html(string $title, ?array $collection = null, string $excerpt = '', string $currentValue = ''): string
{
    $currentValue = trim($currentValue);
    if ($currentValue !== '') {
        return $currentValue;
    }

    $title = trim($title);
    if ($title === '') {
        return '';
    }

    $collectionTitle = trim((string) ($collection['title'] ?? 'SHESH FOREVER collection'));
    $collectionDescription = trim((string) ($collection['description'] ?? ''));
    $plainExcerpt = trim(strip_tags($excerpt));
    $paragraphOne = $plainExcerpt !== '' ? $plainExcerpt : ($title . ' is curated by SHESH FOREVER for standout styling and easy wearability.');
    $paragraphTwo = $collectionDescription !== '' ? $collectionDescription : ('This ' . strtolower($collectionTitle) . ' piece is ideal for customers looking for elevated detail, clean silhouettes and versatile event dressing.');

    return '<p>' . htmlspecialchars($paragraphOne, ENT_QUOTES, 'UTF-8') . '</p><p>' . htmlspecialchars($paragraphTwo, ENT_QUOTES, 'UTF-8') . '</p>';
}

function next_product_sort_order(): int
{
    $row = fetch_one('SELECT COALESCE(MAX(sort_order), 0) + 1 AS next_sort_order FROM products');

    return (int) ($row['next_sort_order'] ?? 1);
}

function get_page_by_slug(string $slug): ?array
{
    return fetch_one('SELECT * FROM pages WHERE slug = :slug LIMIT 1', ['slug' => $slug]);
}

function get_home_sections(): array
{
    $rows = fetch_all('SELECT * FROM sections WHERE page_slug = :page_slug AND is_enabled = 1 ORDER BY sort_order ASC, id ASC', [
        'page_slug' => 'home',
    ]);

    foreach ($rows as &$row) {
        $row['content'] = json_decode($row['content_json'] ?? '{}', true) ?: [];
    }

    return $rows;
}

function get_hero_slides(): array
{
    return fetch_all('SELECT * FROM hero_slides WHERE is_enabled = 1 ORDER BY sort_order ASC, id ASC');
}

function get_collections(bool $featuredOnly = false): array
{
    $sql = 'SELECT * FROM collections';

    if ($featuredOnly) {
        $sql .= ' WHERE is_featured = 1';
    }

    $sql .= ' ORDER BY sort_order ASC, title ASC';

    return fetch_all($sql);
}

function get_collection_by_handle(string $handle): ?array
{
    return fetch_one('SELECT * FROM collections WHERE handle = :handle LIMIT 1', ['handle' => $handle]);
}

function get_products(array $options = []): array
{
    $sql = 'SELECT DISTINCT p.* FROM products p';
    $params = [];
    $conditions = [];

    if (!empty($options['collection_handle'])) {
        $sql .= ' INNER JOIN product_collections pc ON pc.product_id = p.id INNER JOIN collections c ON c.id = pc.collection_id';
        $conditions[] = 'c.handle = :collection_handle';
        $params['collection_handle'] = $options['collection_handle'];
    }

    if (!empty($options['search'])) {
        $conditions[] = '(p.title LIKE :search OR p.product_type LIKE :search OR p.excerpt LIKE :search)';
        $params['search'] = '%' . $options['search'] . '%';
    }

    if (!empty($options['featured_only'])) {
        $conditions[] = 'p.is_featured = 1';
    }

    if ($conditions) {
        $sql .= ' WHERE ' . implode(' AND ', $conditions);
    }

    $sql .= ' ORDER BY ' . ($options['sort'] ?? 'p.sort_order ASC, p.title ASC');

    if (!empty($options['limit'])) {
        $sql .= ' LIMIT ' . (int) $options['limit'];
    }

    return fetch_all($sql, $params);
}

function get_product_by_slug(string $slug): ?array
{
    $product = fetch_one('SELECT * FROM products WHERE handle = :handle LIMIT 1', ['handle' => $slug]);

    if (!$product) {
        return null;
    }

    $product['gallery'] = normalize_product_gallery($product['gallery_json'] ?? '[]');
    $product['gallery_images'] = gallery_images_from_gallery($product['gallery'], $product['image_url']);
    $product['collections'] = fetch_all(
        'SELECT c.* FROM collections c INNER JOIN product_collections pc ON pc.collection_id = c.id WHERE pc.product_id = :product_id ORDER BY c.sort_order ASC, c.title ASC',
        ['product_id' => $product['id']]
    );

    return $product;
}

function get_related_products(int $productId, int $limit = 4): array
{
    return fetch_all(
        'SELECT DISTINCT p.*
         FROM products p
         INNER JOIN product_collections pc ON pc.product_id = p.id
         WHERE pc.collection_id IN (SELECT collection_id FROM product_collections WHERE product_id = :related_product_id)
         AND p.id != :excluded_product_id
         ORDER BY p.sort_order ASC, p.title ASC
         LIMIT ' . (int) $limit,
        [
            'related_product_id' => $productId,
            'excluded_product_id' => $productId,
        ]
    );
}

function get_featured_collection_products(string $handle, int $limit = 8): array
{
    return get_products([
        'collection_handle' => $handle,
        'limit' => $limit,
    ]);
}

function get_testimonials(): array
{
    return fetch_all('SELECT * FROM testimonials WHERE is_enabled = 1 ORDER BY sort_order ASC, id ASC');
}

function get_blog_posts(int $limit = 12): array
{
    return fetch_all('SELECT * FROM blog_posts WHERE is_published = 1 ORDER BY published_at DESC, id DESC LIMIT ' . (int) $limit);
}

function get_blog_post_by_slug(string $slug): ?array
{
    return fetch_one('SELECT * FROM blog_posts WHERE slug = :slug LIMIT 1', ['slug' => $slug]);
}

function get_faqs(): array
{
    return fetch_all('SELECT * FROM faqs WHERE is_enabled = 1 ORDER BY sort_order ASC, id ASC');
}

function get_featured_product(): ?array
{
    $section = fetch_one('SELECT * FROM sections WHERE page_slug = :page_slug AND section_type = :section_type LIMIT 1', [
        'page_slug' => 'home',
        'section_type' => 'featured_product',
    ]);

    if (!$section) {
        return null;
    }

    $config = json_decode($section['content_json'] ?? '{}', true) ?: [];
    if (empty($config['product_handle'])) {
        return null;
    }

    return get_product_by_slug($config['product_handle']);
}

function get_cart(): array
{
    $_SESSION['cart'] ??= [];

    return $_SESSION['cart'];
}

function cart_count(): int
{
    return array_sum(array_column(get_cart(), 'quantity'));
}

function add_to_cart(int $productId, int $quantity = 1): void
{
    $cart = get_cart();

    if (isset($cart[$productId])) {
        $cart[$productId]['quantity'] += $quantity;
    } else {
        $product = fetch_one('SELECT id, title, handle, price, image_url FROM products WHERE id = :id LIMIT 1', ['id' => $productId]);
        if (!$product) {
            return;
        }

        $cart[$productId] = [
            'product_id' => (int) $product['id'],
            'title' => $product['title'],
            'handle' => $product['handle'],
            'price' => (float) $product['price'],
            'image_url' => $product['image_url'],
            'quantity' => max(1, $quantity),
        ];
    }

    $_SESSION['cart'] = $cart;
}

function update_cart_quantity(int $productId, int $quantity): void
{
    $cart = get_cart();

    if (!isset($cart[$productId])) {
        return;
    }

    if ($quantity <= 0) {
        unset($cart[$productId]);
    } else {
        $cart[$productId]['quantity'] = $quantity;
    }

    $_SESSION['cart'] = $cart;
}

function cart_totals(): array
{
    $subtotal = 0.0;

    foreach (get_cart() as $item) {
        $subtotal += $item['price'] * $item['quantity'];
    }

    $coupon = valid_applied_coupon($subtotal);
    $discount = $coupon ? coupon_discount_amount($subtotal, $coupon) : 0.0;
    $total = max(0, $subtotal - $discount);

    return [
        'subtotal' => $subtotal,
        'count' => cart_count(),
        'coupon' => $coupon,
        'discount' => $discount,
        'total' => $total,
    ];
}

function checkout_order_items(?array $cart = null): array
{
    $items = [];

    foreach (($cart ?? get_cart()) as $item) {
        $title = trim((string) ($item['title'] ?? ''));
        $quantity = max(1, (int) ($item['quantity'] ?? 1));
        $price = (float) ($item['price'] ?? 0);

        if ($title === '') {
            continue;
        }

        $items[] = [
            'product_id' => (int) ($item['product_id'] ?? 0),
            'title' => $title,
            'image_url' => trim((string) ($item['image_url'] ?? '')),
            'quantity' => $quantity,
            'price' => $price,
            'line_total' => $price * $quantity,
        ];
    }

    return $items;
}

function encode_order_items(array $items): string
{
    return json_encode(array_values($items), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '[]';
}

function decode_order_items(mixed $value): array
{
    if (is_array($value)) {
        $items = $value;
    } elseif (is_string($value) && trim($value) !== '') {
        $decoded = json_decode($value, true);
        $items = is_array($decoded) ? $decoded : [];
    } else {
        $items = [];
    }

    $normalized = [];
    foreach ($items as $item) {
        if (!is_array($item)) {
            continue;
        }

        $title = trim((string) ($item['title'] ?? ''));
        if ($title === '') {
            continue;
        }

        $quantity = max(1, (int) ($item['quantity'] ?? 1));
        $price = (float) ($item['price'] ?? 0);
        $lineTotal = array_key_exists('line_total', $item) ? (float) $item['line_total'] : ($price * $quantity);

        $normalized[] = [
            'product_id' => (int) ($item['product_id'] ?? 0),
            'title' => $title,
            'image_url' => trim((string) ($item['image_url'] ?? '')),
            'quantity' => $quantity,
            'price' => $price,
            'line_total' => $lineTotal,
        ];
    }

    return $normalized;
}

function formatted_address_lines(array $data): array
{
    $lines = [];
    $addressLineOne = trim((string) ($data['address_line_1'] ?? ''));
    $addressLineTwo = trim((string) ($data['address_line_2'] ?? ''));
    $city = trim((string) ($data['city'] ?? ''));
    $state = trim((string) ($data['state'] ?? ''));
    $postalCode = trim((string) ($data['postal_code'] ?? ''));
    $country = trim((string) ($data['country'] ?? ''));
    $legacyAddress = trim((string) ($data['address'] ?? ''));

    if ($addressLineOne !== '') {
        $lines[] = $addressLineOne;
    } elseif ($legacyAddress !== '') {
        $legacyLines = preg_split('/\R+/', $legacyAddress) ?: [];
        foreach ($legacyLines as $legacyLine) {
            $legacyLine = trim($legacyLine);
            if ($legacyLine !== '') {
                $lines[] = $legacyLine;
            }
        }
    }

    if ($addressLineTwo !== '') {
        $lines[] = $addressLineTwo;
    }

    $cityLine = trim(implode(', ', array_filter([$city, $state], static fn (string $part): bool => $part !== '')));
    if ($postalCode !== '') {
        $cityLine = trim($cityLine . ($cityLine !== '' ? ' ' : '') . $postalCode);
    }
    if ($cityLine !== '') {
        $lines[] = $cityLine;
    }

    if ($country !== '') {
        $lines[] = $country;
    }

    return $lines;
}

function formatted_address_text(array $data): string
{
    return implode("\n", formatted_address_lines($data));
}

function generate_invoice_token(): string
{
    return bin2hex(random_bytes(16));
}

function invoice_number(array $order): string
{
    $date = trim((string) ($order['created_at'] ?? ''));
    $datePrefix = $date !== '' ? date('Ymd', strtotime($date)) : date('Ymd');
    $id = max(0, (int) ($order['id'] ?? 0));

    return 'SF-' . $datePrefix . '-' . str_pad((string) $id, 5, '0', STR_PAD_LEFT);
}

function order_record_totals(array $order): array
{
    $subtotal = array_key_exists('subtotal_amount', $order) ? (float) $order['subtotal_amount'] : 0.0;
    $discount = array_key_exists('discount_amount', $order) ? (float) $order['discount_amount'] : 0.0;
    $total = array_key_exists('payment_amount', $order) ? (float) $order['payment_amount'] : 0.0;

    if ($subtotal <= 0) {
        foreach (decode_order_items($order['order_items_json'] ?? []) as $item) {
            $subtotal += (float) ($item['line_total'] ?? 0);
        }
    }

    if ($total <= 0) {
        $total = max(0, $subtotal - $discount);
    }

    return [
        'subtotal' => $subtotal,
        'discount' => $discount,
        'total' => $total,
        'coupon_code' => strtoupper(trim((string) ($order['coupon_code'] ?? ''))),
    ];
}

function order_invoice_url(array $order, bool $autoprint = false): string
{
    $token = trim((string) ($order['invoice_token'] ?? ''));
    if ($token === '') {
        return url('invoice.php');
    }

    $query = ['token' => $token];
    if ($autoprint) {
        $query['autoprint'] = '1';
    }

    return url('invoice.php?' . http_build_query($query));
}

function find_paid_order_by_invoice_token(string $token): ?array
{
    $token = trim($token);
    if ($token === '') {
        return null;
    }

    return fetch_one(
        'SELECT * FROM contacts WHERE invoice_token = :invoice_token AND ' . paid_order_filter_sql() . ' LIMIT 1',
        ['invoice_token' => $token]
    );
}

function order_history_line_items(array $order): array
{
    $items = decode_order_items($order['order_items_json'] ?? []);
    if ($items !== []) {
        $lines = [];
        foreach ($items as $item) {
            $lines[] = $item['title'] . ' x ' . (int) $item['quantity'] . ' = ' . money((float) ($item['line_total'] ?? 0));
        }

        $totals = order_record_totals($order);
        $lines[] = 'Subtotal: ' . money($totals['subtotal']);
        if ($totals['coupon_code'] !== '' && $totals['discount'] > 0) {
            $lines[] = 'Coupon: ' . $totals['coupon_code'] . ' (-' . money($totals['discount']) . ')';
        }
        $lines[] = 'Final total: ' . money($totals['total']);

        return $lines;
    }

    return order_history_summary_lines((string) ($order['message'] ?? ''));
}

function checkout_order_summary(?array $items = null, ?array $totals = null): string
{
    $items = $items ?? checkout_order_items();
    if ($items === []) {
        return '';
    }

    $totals = $totals ?? cart_totals();
    $lines = ['Order summary:'];

    foreach ($items as $item) {
        $lines[] = '- ' . $item['title'] . ' x ' . (int) $item['quantity'] . ' = ' . money((float) ($item['line_total'] ?? ((float) $item['price'] * (int) $item['quantity'])));
    }

    $lines[] = 'Subtotal: ' . money($totals['subtotal']);

    if (!empty($totals['coupon'])) {
        $lines[] = 'Coupon: ' . strtoupper((string) $totals['coupon']['code']) . ' (-' . money($totals['discount']) . ')';
    }

    $lines[] = 'Final total: ' . money($totals['total']);

    return implode("\n", $lines);
}

function save_contact_submission(array $payload): bool
{
    ensure_admin_management_schema();

    $data = [
        'name' => trim((string) ($payload['name'] ?? '')),
        'email' => trim((string) ($payload['email'] ?? '')),
        'phone' => trim((string) ($payload['phone'] ?? '')),
        'subject' => trim((string) ($payload['subject'] ?? '')),
        'message' => trim((string) ($payload['message'] ?? '')),
        'status' => trim((string) ($payload['status'] ?? 'pending')) ?: 'pending',
    ];

    $optionalFields = [
        'customer_notes',
        'address_line_1',
        'address_line_2',
        'city',
        'state',
        'postal_code',
        'country',
        'payment_gateway',
        'payment_status',
        'payment_reference',
        'payment_order_id',
        'payment_signature',
        'payment_amount',
        'subtotal_amount',
        'discount_amount',
        'coupon_code',
        'order_items_json',
        'invoice_token',
    ];

    foreach ($optionalFields as $field) {
        if (array_key_exists($field, $payload)) {
            $data[$field] = $payload[$field];
        }
    }

    $columns = array_keys($data);
    $placeholders = array_map(static fn (string $column): string => ':' . $column, $columns);
    $sql = 'INSERT INTO contacts (' . implode(', ', array_merge($columns, ['created_at'])) . ')
            VALUES (' . implode(', ', array_merge($placeholders, ['NOW()'])) . ')';

    return execute_query($sql, $data);
}

function mail_settings(): array
{
    $settings = site_settings();
    $transport = strtolower(trim((string) ($settings['mail_transport'] ?? 'smtp')));
    if ($transport === '') {
        $transport = 'smtp';
    }

    $port = (int) ($settings['mail_port'] ?? MAIL_PORT);
    if ($port <= 0) {
        $port = MAIL_PORT > 0 ? MAIL_PORT : 587;
    }

    $encryption = strtolower(trim((string) ($settings['mail_encryption'] ?? MAIL_ENCRYPTION)));
    if (!in_array($encryption, ['none', 'ssl', 'tls', 'starttls'], true)) {
        $encryption = 'tls';
    }

    $fromAddress = trim((string) ($settings['mail_from_address'] ?? ''));
    if ($fromAddress === '') {
        $fromAddress = trim((string) ($settings['mail_username'] ?? ''));
    }
    if ($fromAddress === '') {
        $fromAddress = trim((string) ($settings['primary_email'] ?? ''));
    }

    $fromName = trim((string) ($settings['mail_from_name'] ?? ''));
    if ($fromName === '') {
        $fromName = trim((string) ($settings['site_name'] ?? APP_NAME));
    }

    $adminOrderEmail = trim((string) ($settings['admin_order_email'] ?? ''));
    if ($adminOrderEmail === '') {
        $adminOrderEmail = trim((string) ($settings['primary_email'] ?? ''));
    }

    return [
        'transport' => $transport,
        'host' => trim((string) ($settings['mail_host'] ?? '')),
        'port' => $port,
        'encryption' => $encryption,
        'username' => trim((string) ($settings['mail_username'] ?? '')),
        'password' => (string) ($settings['mail_password'] ?? ''),
        'from_address' => $fromAddress,
        'from_name' => $fromName,
        'admin_order_email' => $adminOrderEmail,
        'timeout' => MAIL_TIMEOUT,
    ];
}

function normalized_email_address(?string $value): string
{
    $email = trim((string) $value);

    return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : '';
}

function email_header_value(string $value): string
{
    return trim(preg_replace('/[\r\n]+/', ' ', $value) ?? '');
}

function email_display_name(string $value): string
{
    return str_replace(['\\', '"'], ['\\\\', '\"'], email_header_value($value));
}

function email_address_header(string $email, ?string $name = null): string
{
    $email = normalized_email_address($email);
    $name = trim((string) $name);

    if ($email === '') {
        return '';
    }

    if ($name === '') {
        return $email;
    }

    return '"' . email_display_name($name) . "\" <{$email}>";
}

function smtp_read_response($socket): array
{
    $response = '';
    $code = 0;

    while (!feof($socket)) {
        $line = fgets($socket, 515);
        if ($line === false) {
            break;
        }

        $response .= $line;
        if (preg_match('/^(\d{3})([\s-])/', $line, $matches) === 1) {
            $code = (int) $matches[1];
            if (($matches[2] ?? ' ') === ' ') {
                break;
            }
        } else {
            break;
        }
    }

    return ['code' => $code, 'message' => trim($response)];
}

function smtp_send_command($socket, string $command, array $expectedCodes): array
{
    fwrite($socket, $command . "\r\n");
    $response = smtp_read_response($socket);

    if (!in_array($response['code'], $expectedCodes, true)) {
        throw new RuntimeException('SMTP command failed for "' . $command . '": ' . ($response['message'] ?: 'No response from server.'));
    }

    return $response;
}

function smtp_escape_data(string $message): string
{
    $message = str_replace(["\r\n", "\r"], "\n", $message);
    $lines = explode("\n", $message);

    foreach ($lines as &$line) {
        if (str_starts_with($line, '.')) {
            $line = '.' . $line;
        }
    }

    return implode("\r\n", $lines);
}

function email_text_from_html(string $html): string
{
    $text = preg_replace('/<\s*br\s*\/?>/i', "\n", $html) ?? $html;
    $text = preg_replace('/<\s*\/p\s*>/i', "\n\n", $text) ?? $text;
    $text = strip_tags($text);
    $text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');
    $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;

    return trim($text);
}

function build_mime_email(string $fromHeader, string $toHeader, string $subject, string $htmlBody, string $textBody): string
{
    $boundary = 'bnd_' . bin2hex(random_bytes(12));
    $headers = [
        'Date: ' . date(DATE_RFC2822),
        'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . '>',
        'From: ' . $fromHeader,
        'To: ' . $toHeader,
        'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=',
        'MIME-Version: 1.0',
        'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
    ];

    $body = implode("\r\n", $headers) . "\r\n\r\n";
    $body .= '--' . $boundary . "\r\n";
    $body .= "Content-Type: text/plain; charset=UTF-8\r\n";
    $body .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
    $body .= $textBody . "\r\n\r\n";
    $body .= '--' . $boundary . "\r\n";
    $body .= "Content-Type: text/html; charset=UTF-8\r\n";
    $body .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
    $body .= $htmlBody . "\r\n\r\n";
    $body .= '--' . $boundary . "--\r\n";

    return $body;
}

function send_mail_message(string $to, string $subject, string $htmlBody, ?string $textBody = null): array
{
    $settings = mail_settings();
    $to = normalized_email_address($to);
    $fromAddress = normalized_email_address($settings['from_address']);
    $textBody = trim((string) ($textBody ?? ''));
    $textBody = $textBody !== '' ? $textBody : email_text_from_html($htmlBody);

    if ($to === '') {
        return ['success' => false, 'message' => 'Recipient email address is missing or invalid.'];
    }

    if ($fromAddress === '') {
        return ['success' => false, 'message' => 'Mail from address is missing or invalid.'];
    }

    $fromHeader = email_address_header($fromAddress, (string) $settings['from_name']);
    $toHeader = email_address_header($to);

    try {
        $mimeMessage = build_mime_email($fromHeader, $toHeader, $subject, $htmlBody, $textBody);

        if ($settings['transport'] !== 'smtp') {
            $headers = [
                'MIME-Version: 1.0',
                'Content-Type: text/html; charset=UTF-8',
                'From: ' . $fromHeader,
            ];

            $sent = mail($to, $subject, $htmlBody, implode("\r\n", $headers));

            return [
                'success' => $sent,
                'message' => $sent ? 'Email sent.' : 'mail() failed to send the email.',
            ];
        }

        if ($settings['host'] === '') {
            return ['success' => false, 'message' => 'SMTP host is not configured.'];
        }

        $remote = ($settings['encryption'] === 'ssl' ? 'ssl://' : '') . $settings['host'] . ':' . $settings['port'];
        $socket = @stream_socket_client($remote, $errno, $errstr, (int) $settings['timeout'], STREAM_CLIENT_CONNECT);
        if (!$socket) {
            return ['success' => false, 'message' => 'Unable to connect to SMTP server: ' . $errstr . ' (' . $errno . ')'];
        }

        stream_set_timeout($socket, (int) $settings['timeout']);
        $greeting = smtp_read_response($socket);
        if ($greeting['code'] !== 220) {
            fclose($socket);

            return ['success' => false, 'message' => 'Unexpected SMTP greeting: ' . ($greeting['message'] ?: 'No response from server.')];
        }

        $clientHost = parse_url(root_url(), PHP_URL_HOST) ?: 'localhost';
        smtp_send_command($socket, 'EHLO ' . $clientHost, [250]);

        if (in_array($settings['encryption'], ['tls', 'starttls'], true)) {
            smtp_send_command($socket, 'STARTTLS', [220]);
            $cryptoEnabled = stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
            if ($cryptoEnabled !== true) {
                fclose($socket);

                return ['success' => false, 'message' => 'Unable to start TLS encryption for SMTP connection.'];
            }

            smtp_send_command($socket, 'EHLO ' . $clientHost, [250]);
        }

        if ($settings['username'] !== '') {
            smtp_send_command($socket, 'AUTH LOGIN', [334]);
            smtp_send_command($socket, base64_encode($settings['username']), [334]);
            smtp_send_command($socket, base64_encode((string) $settings['password']), [235]);
        }

        smtp_send_command($socket, 'MAIL FROM:<' . $fromAddress . '>', [250, 251]);
        smtp_send_command($socket, 'RCPT TO:<' . $to . '>', [250, 251]);
        smtp_send_command($socket, 'DATA', [354]);
        fwrite($socket, smtp_escape_data($mimeMessage) . "\r\n.\r\n");
        $dataResponse = smtp_read_response($socket);
        if (!in_array($dataResponse['code'], [250], true)) {
            throw new RuntimeException('SMTP DATA send failed: ' . ($dataResponse['message'] ?: 'Unknown SMTP error.'));
        }

        smtp_send_command($socket, 'QUIT', [221]);
        fclose($socket);

        return ['success' => true, 'message' => 'Email sent.'];
    } catch (Throwable $exception) {
        if (isset($socket) && is_resource($socket)) {
            fclose($socket);
        }

        error_log('Mail delivery failed: ' . $exception->getMessage());

        return ['success' => false, 'message' => $exception->getMessage()];
    }
}

function send_contact_email(array $payload): void
{
    $to = setting('primary_email', 'thenewfashion42@gmail.com');
    $subject = '[SHESH FOREVER Contact] ' . ($payload['subject'] ?? 'New message');
    $html = '<h2>New Contact Message</h2>'
        . '<p><strong>Name:</strong> ' . e((string) ($payload['name'] ?? '')) . '</p>'
        . '<p><strong>Email:</strong> ' . e((string) ($payload['email'] ?? '')) . '</p>'
        . '<p><strong>Phone:</strong> ' . e((string) ($payload['phone'] ?? '')) . '</p>';
    $text = "Name: " . ($payload['name'] ?? '') . "\nEmail: " . ($payload['email'] ?? '') . "\nPhone: " . ($payload['phone'] ?? '');

    if (!empty($payload['payment_gateway']) || !empty($payload['payment_reference'])) {
        $html .= '<p><strong>Payment Method:</strong> ' . e((string) ($payload['payment_gateway'] ?? 'Razorpay')) . '</p>';
        $text .= "\nPayment Method: " . ($payload['payment_gateway'] ?? 'Razorpay');

        if (!empty($payload['payment_status'])) {
            $html .= '<p><strong>Payment Status:</strong> ' . e((string) $payload['payment_status']) . '</p>';
            $text .= "\nPayment Status: " . $payload['payment_status'];
        }

        if (!empty($payload['payment_reference'])) {
            $html .= '<p><strong>Payment ID:</strong> ' . e((string) $payload['payment_reference']) . '</p>';
            $text .= "\nPayment ID: " . $payload['payment_reference'];
        }

        if (!empty($payload['payment_order_id'])) {
            $html .= '<p><strong>Order ID:</strong> ' . e((string) $payload['payment_order_id']) . '</p>';
            $text .= "\nOrder ID: " . $payload['payment_order_id'];
        }

        if (!empty($payload['payment_amount'])) {
            $html .= '<p><strong>Paid Amount:</strong> ' . e(money((float) $payload['payment_amount'])) . '</p>';
            $text .= "\nPaid Amount: " . money((float) $payload['payment_amount']);
        }
    }

    $html .= '<hr><p>' . nl2br(e((string) ($payload['message'] ?? ''))) . '</p>';
    $text .= "\n\n" . (string) ($payload['message'] ?? '');
    $result = send_mail_message((string) $to, $subject, $html, $text);

    if (!$result['success']) {
        error_log('Contact email failed: ' . ($result['message'] ?? 'Unknown error.'));
    }
}

function send_admin_order_notification(array $payload, array $items, array $totals): array
{
    $settings = mail_settings();
    $to = $settings['admin_order_email'];
    $subject = '[SHESH FOREVER Order] New paid order from ' . trim((string) ($payload['name'] ?? 'Customer'));
    $orderDate = date('F d, Y h:i A');
    $customerAddressText = formatted_address_text($payload);
    $customerAddress = nl2br(e($customerAddressText));
    $customerNotes = trim((string) ($payload['customer_notes'] ?? ($payload['notes'] ?? '')));
    $paymentAmount = !empty($payload['payment_amount']) ? money((float) $payload['payment_amount']) : money((float) ($totals['total'] ?? 0));

    $rows = '';
    $textRows = [];
    foreach ($items as $item) {
        $title = (string) ($item['title'] ?? 'Product');
        $quantity = (int) ($item['quantity'] ?? 0);
        $price = (float) ($item['price'] ?? 0);
        $lineTotal = $price * $quantity;
        $rows .= '<tr>'
            . '<td style="padding:12px 14px;border-bottom:1px solid #f1d9df;">' . e($title) . '</td>'
            . '<td style="padding:12px 14px;border-bottom:1px solid #f1d9df;text-align:center;">' . e((string) $quantity) . '</td>'
            . '<td style="padding:12px 14px;border-bottom:1px solid #f1d9df;text-align:right;">' . e(money($price)) . '</td>'
            . '<td style="padding:12px 14px;border-bottom:1px solid #f1d9df;text-align:right;">' . e(money($lineTotal)) . '</td>'
            . '</tr>';
        $textRows[] = '- ' . $title . ' | Qty: ' . $quantity . ' | Unit: ' . money($price) . ' | Total: ' . money($lineTotal);
    }

    $discountRow = '';
    $discountText = '';
    if (!empty($totals['coupon'])) {
        $couponCode = strtoupper((string) ($totals['coupon']['code'] ?? ''));
        $discountRow = '<p style="margin:0 0 10px;"><strong>Coupon:</strong> ' . e($couponCode) . ' (-' . e(money((float) ($totals['discount'] ?? 0))) . ')</p>';
        $discountText = "\nCoupon: {$couponCode} (-" . money((float) ($totals['discount'] ?? 0)) . ')';
    }

    $html = '<div style="font-family:Montserrat,Arial,sans-serif;color:#24131b;line-height:1.65;">'
        . '<h2 style="margin:0 0 10px;font-family:Bodoni Moda,Georgia,serif;">New Paid Order Received</h2>'
        . '<p style="margin:0 0 18px;color:#68515a;">A new Razorpay order has just been placed on the storefront.</p>'
        . '<div style="padding:18px 20px;border-radius:18px;background:#fff6f3;border:1px solid #f2dbe2;margin-bottom:18px;">'
        . '<p style="margin:0 0 10px;"><strong>Order Date:</strong> ' . e($orderDate) . '</p>'
        . '<p style="margin:0 0 10px;"><strong>Customer:</strong> ' . e((string) ($payload['name'] ?? '')) . '</p>'
        . '<p style="margin:0 0 10px;"><strong>Email:</strong> ' . e((string) ($payload['email'] ?? '')) . '</p>'
        . '<p style="margin:0 0 10px;"><strong>Phone:</strong> ' . e((string) ($payload['phone'] ?? '')) . '</p>'
        . '<p style="margin:0 0 10px;"><strong>Address:</strong><br>' . $customerAddress . '</p>'
        . ($customerNotes !== '' ? '<p style="margin:0;"><strong>Notes:</strong><br>' . nl2br(e($customerNotes)) . '</p>' : '')
        . '</div>'
        . '<div style="padding:18px 20px;border-radius:18px;background:#ffffff;border:1px solid #f2dbe2;margin-bottom:18px;">'
        . '<p style="margin:0 0 10px;"><strong>Gateway:</strong> ' . e((string) ($payload['payment_gateway'] ?? 'Razorpay')) . '</p>'
        . '<p style="margin:0 0 10px;"><strong>Payment Status:</strong> ' . e((string) ($payload['payment_status'] ?? 'paid')) . '</p>'
        . '<p style="margin:0 0 10px;"><strong>Payment ID:</strong> ' . e((string) ($payload['payment_reference'] ?? '')) . '</p>'
        . '<p style="margin:0 0 10px;"><strong>Order ID:</strong> ' . e((string) ($payload['payment_order_id'] ?? '')) . '</p>'
        . '<p style="margin:0;"><strong>Paid Amount:</strong> ' . e($paymentAmount) . '</p>'
        . '</div>'
        . '<table style="width:100%;border-collapse:collapse;border:1px solid #f2dbe2;border-radius:18px;overflow:hidden;margin-bottom:18px;">'
        . '<thead><tr style="background:#fff1ec;">'
        . '<th style="padding:12px 14px;text-align:left;">Item</th>'
        . '<th style="padding:12px 14px;text-align:center;">Qty</th>'
        . '<th style="padding:12px 14px;text-align:right;">Unit Price</th>'
        . '<th style="padding:12px 14px;text-align:right;">Line Total</th>'
        . '</tr></thead><tbody>' . $rows . '</tbody></table>'
        . '<div style="padding:18px 20px;border-radius:18px;background:#fff6f3;border:1px solid #f2dbe2;">'
        . '<p style="margin:0 0 10px;"><strong>Subtotal:</strong> ' . e(money((float) ($totals['subtotal'] ?? 0))) . '</p>'
        . $discountRow
        . '<p style="margin:0;"><strong>Final Total:</strong> ' . e(money((float) ($totals['total'] ?? 0))) . '</p>'
        . '</div>'
        . '</div>';

    $text = "New Paid Order Received\n\n"
        . "Order Date: {$orderDate}\n"
        . 'Customer: ' . ($payload['name'] ?? '') . "\n"
        . 'Email: ' . ($payload['email'] ?? '') . "\n"
        . 'Phone: ' . ($payload['phone'] ?? '') . "\n"
        . 'Address: ' . $customerAddressText . "\n";

    if ($customerNotes !== '') {
        $text .= 'Notes: ' . $customerNotes . "\n";
    }

    $text .= "\nPayment Details\n"
        . 'Gateway: ' . ($payload['payment_gateway'] ?? 'Razorpay') . "\n"
        . 'Payment Status: ' . ($payload['payment_status'] ?? 'paid') . "\n"
        . 'Payment ID: ' . ($payload['payment_reference'] ?? '') . "\n"
        . 'Order ID: ' . ($payload['payment_order_id'] ?? '') . "\n"
        . 'Paid Amount: ' . $paymentAmount . "\n\n"
        . "Items\n" . implode("\n", $textRows) . "\n\n"
        . 'Subtotal: ' . money((float) ($totals['subtotal'] ?? 0))
        . $discountText . "\n"
        . 'Final Total: ' . money((float) ($totals['total'] ?? 0));

    return send_mail_message((string) $to, $subject, $html, $text);
}

function is_admin_logged_in(): bool
{
    return !empty($_SESSION['admin_id']);
}

function require_admin(): void
{
    if (!is_admin_logged_in()) {
        redirect('admin/login.php');
    }
}

function admin_user(): ?array
{
    if (!is_admin_logged_in()) {
        return null;
    }

    return fetch_one('SELECT id, name, email FROM admins WHERE id = :id LIMIT 1', [
        'id' => $_SESSION['admin_id'],
    ]);
}

function authenticate_admin(string $email, string $password): bool
{
    $admin = fetch_one('SELECT * FROM admins WHERE email = :email LIMIT 1', ['email' => $email]);

    if (!$admin || !password_verify($password, $admin['password_hash'])) {
        return false;
    }

    session_regenerate_id(true);
    $_SESSION['admin_id'] = (int) $admin['id'];

    return true;
}

function logout_admin(): void
{
    unset($_SESSION['admin_id']);
    session_regenerate_id(true);
}

function dashboard_stats(): array
{
    ensure_admin_management_schema();

    $tables = ['products', 'collections', 'blog_posts', 'testimonials', 'faqs', 'hero_slides', 'coupon_codes'];
    $stats = [];

    foreach ($tables as $table) {
        $stats[$table] = (int) fetch_one("SELECT COUNT(*) AS total FROM {$table}")['total'];
    }

    $orderFilter = paid_order_filter_sql();
    $stats['pending_orders'] = (int) fetch_one("SELECT COUNT(*) AS total FROM contacts WHERE status = 'pending' AND {$orderFilter}")['total'];
    $stats['completed_orders'] = (int) fetch_one("SELECT COUNT(*) AS total FROM contacts WHERE status = 'completed' AND {$orderFilter}")['total'];

    return $stats;
}

function ensure_admin_management_schema(): void
{
    static $isReady = false;

    if ($isReady) {
        return;
    }

    db()->exec(
        'CREATE TABLE IF NOT EXISTS coupon_codes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(190) NOT NULL,
            code VARCHAR(120) NOT NULL UNIQUE,
            discount_type VARCHAR(20) NOT NULL DEFAULT "percent",
            discount_value DECIMAL(10,2) NOT NULL DEFAULT 0,
            min_order_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
            description TEXT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )'
    );

    try {
        db()->exec("ALTER TABLE contacts ADD COLUMN status VARCHAR(20) NOT NULL DEFAULT 'pending' AFTER message");
    } catch (Throwable) {
    }

    try {
        db()->exec("ALTER TABLE contacts ADD COLUMN customer_notes TEXT NULL AFTER message");
    } catch (Throwable) {
    }

    try {
        db()->exec("ALTER TABLE contacts ADD COLUMN address_line_1 VARCHAR(255) NULL AFTER phone");
    } catch (Throwable) {
    }

    try {
        db()->exec("ALTER TABLE contacts ADD COLUMN address_line_2 VARCHAR(255) NULL AFTER address_line_1");
    } catch (Throwable) {
    }

    try {
        db()->exec("ALTER TABLE contacts ADD COLUMN city VARCHAR(120) NULL AFTER address_line_2");
    } catch (Throwable) {
    }

    try {
        db()->exec("ALTER TABLE contacts ADD COLUMN state VARCHAR(120) NULL AFTER city");
    } catch (Throwable) {
    }

    try {
        db()->exec("ALTER TABLE contacts ADD COLUMN postal_code VARCHAR(30) NULL AFTER state");
    } catch (Throwable) {
    }

    try {
        db()->exec("ALTER TABLE contacts ADD COLUMN country VARCHAR(120) NULL AFTER postal_code");
    } catch (Throwable) {
    }

    try {
        db()->exec('ALTER TABLE contacts ADD COLUMN completed_at DATETIME NULL AFTER status');
    } catch (Throwable) {
    }

    try {
        db()->exec('ALTER TABLE contacts ADD COLUMN payment_gateway VARCHAR(60) NULL AFTER completed_at');
    } catch (Throwable) {
    }

    try {
        db()->exec('ALTER TABLE contacts ADD COLUMN payment_status VARCHAR(40) NULL AFTER payment_gateway');
    } catch (Throwable) {
    }

    try {
        db()->exec('ALTER TABLE contacts ADD COLUMN payment_reference VARCHAR(191) NULL AFTER payment_status');
    } catch (Throwable) {
    }

    try {
        db()->exec('ALTER TABLE contacts ADD COLUMN payment_order_id VARCHAR(191) NULL AFTER payment_reference');
    } catch (Throwable) {
    }

    try {
        db()->exec('ALTER TABLE contacts ADD COLUMN payment_signature VARCHAR(255) NULL AFTER payment_order_id');
    } catch (Throwable) {
    }

    try {
        db()->exec('ALTER TABLE contacts ADD COLUMN payment_amount DECIMAL(10,2) NULL AFTER payment_signature');
    } catch (Throwable) {
    }

    try {
        db()->exec('ALTER TABLE contacts ADD COLUMN subtotal_amount DECIMAL(10,2) NULL AFTER payment_amount');
    } catch (Throwable) {
    }

    try {
        db()->exec('ALTER TABLE contacts ADD COLUMN discount_amount DECIMAL(10,2) NULL AFTER subtotal_amount');
    } catch (Throwable) {
    }

    try {
        db()->exec('ALTER TABLE contacts ADD COLUMN coupon_code VARCHAR(120) NULL AFTER discount_amount');
    } catch (Throwable) {
    }

    try {
        db()->exec('ALTER TABLE contacts ADD COLUMN order_items_json LONGTEXT NULL AFTER coupon_code');
    } catch (Throwable) {
    }

    try {
        db()->exec('ALTER TABLE contacts ADD COLUMN invoice_token VARCHAR(80) NULL AFTER order_items_json');
    } catch (Throwable) {
    }

    try {
        db()->exec('ALTER TABLE contacts ADD INDEX idx_contacts_status (status)');
    } catch (Throwable) {
    }

    try {
        db()->exec('ALTER TABLE contacts ADD INDEX idx_contacts_payment_reference (payment_reference)');
    } catch (Throwable) {
    }

    try {
        db()->exec('ALTER TABLE contacts ADD INDEX idx_contacts_payment_order_id (payment_order_id)');
    } catch (Throwable) {
    }

    try {
        db()->exec('ALTER TABLE contacts ADD UNIQUE INDEX idx_contacts_invoice_token (invoice_token)');
    } catch (Throwable) {
    }

    db()->exec("UPDATE contacts SET status = 'pending' WHERE status IS NULL OR status = ''");

    execute_query(
        'INSERT INTO coupon_codes (title, code, discount_type, discount_value, min_order_amount, description, sort_order, is_active)
         VALUES (:title, :code, :discount_type, :discount_value, :min_order_amount, :description, :sort_order, :is_active)
         ON DUPLICATE KEY UPDATE title = VALUES(title), description = VALUES(description), is_active = VALUES(is_active)',
        [
            'title' => 'Launch Offer',
            'code' => 'SHESHFOREVER10',
            'discount_type' => 'percent',
            'discount_value' => 10,
            'min_order_amount' => 0,
            'description' => 'Use on prepaid orders for a quick first-order offer.',
            'sort_order' => 1,
            'is_active' => 1,
        ]
    );

    $isReady = true;
}

function upload_media(array $file, string $directory = 'general'): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return null;
    }

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
        'image/svg+xml' => 'svg',
    ];

    $mime = mime_content_type($file['tmp_name']);
    if (!isset($allowed[$mime])) {
        return null;
    }

    $folder = UPLOADS_PATH . DIRECTORY_SEPARATOR . trim($directory, DIRECTORY_SEPARATOR);
    if (!is_dir($folder)) {
        mkdir($folder, 0775, true);
    }

    $filename = slugify(pathinfo($file['name'], PATHINFO_FILENAME)) . '-' . uniqid('', true) . '.' . $allowed[$mime];
    $destination = $folder . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return null;
    }

    $relative = 'uploads/' . trim($directory, '/') . '/' . $filename;

    execute_query(
        'INSERT INTO media (file_name, file_path, file_type, created_at) VALUES (:file_name, :file_path, :file_type, NOW())',
        [
            'file_name' => $filename,
            'file_path' => $relative,
            'file_type' => $mime,
        ]
    );

    return $relative;
}

function save_settings(array $pairs): void
{
    $sql = 'INSERT INTO settings (setting_key, setting_value) VALUES (:setting_key, :setting_value)
            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)';

    foreach ($pairs as $key => $value) {
        execute_query($sql, [
            'setting_key' => $key,
            'setting_value' => $value,
        ]);
    }
}

function section_label(string $type): string
{
    return match ($type) {
        'featured_collection' => 'Featured Collection',
        'collection_grid' => 'Collection Grid',
        'testimonials' => 'Testimonials',
        'featured_product' => 'Featured Product',
        'blog_posts' => 'Blog Posts',
        'store_banner' => 'Store Banner',
        'seo_content' => 'SEO Content',
        'faq' => 'FAQ',
        default => ucwords(str_replace('_', ' ', $type)),
    };
}

function truncate_text(string $text, int $length = 120): string
{
    $text = trim(strip_tags($text));
    if (mb_strlen($text) <= $length) {
        return $text;
    }

    return mb_substr($text, 0, $length - 3) . '...';
}

function current_request_uri(): string
{
    return $_SERVER['REQUEST_URI'] ?? '/';
}

function handle_public_form_actions(): void
{
    if (request_method() !== 'POST' || str_contains($_SERVER['PHP_SELF'] ?? '', '/admin/')) {
        return;
    }

    $action = (string) ($_POST['_action'] ?? '');
    if ($action === '') {
        return;
    }

    ensure_csrf();
    $returnUrl = (string) ($_POST['return_url'] ?? current_request_uri());

    if ($action === 'add_to_cart') {
        add_to_cart((int) ($_POST['product_id'] ?? 0), max(1, (int) ($_POST['quantity'] ?? 1)));
        flash('success', 'Product added to cart.');
        redirect($returnUrl);
    }

    if ($action === 'contact_submit') {
        $payload = [
            'name' => trim((string) ($_POST['name'] ?? '')),
            'email' => trim((string) ($_POST['email'] ?? '')),
            'phone' => trim((string) ($_POST['phone'] ?? '')),
            'subject' => trim((string) ($_POST['subject'] ?? '')),
            'message' => trim((string) ($_POST['message'] ?? '')),
        ];

        if ($payload['name'] === '' || $payload['email'] === '' || $payload['subject'] === '' || $payload['message'] === '') {
            flash('error', 'Please complete all required contact fields.');
            redirect($returnUrl);
        }

        save_contact_submission($payload);
        send_contact_email($payload);
        flash('success', 'Thanks. Your message has been sent successfully.');
        redirect($returnUrl);
    }
}
