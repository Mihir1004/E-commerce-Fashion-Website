<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

$databasePath = __DIR__;
$productFeed = $databasePath . DIRECTORY_SEPARATOR . 'products.json';
$collectionFeed = $databasePath . DIRECTORY_SEPARATOR . 'collections.json';

if (!file_exists($productFeed) || !file_exists($collectionFeed)) {
    exit("Missing products.json or collections.json in the database folder.\n");
}

$collectionMap = [
    'kurti-sets' => ['title' => 'Kurti Sets', 'image_url' => 'https://idaho-o.com/cdn/shop/collections/lkjbhvnb.png?v=1773478305&width=1500', 'card_caption' => 'Kurti sets styled for polished everyday and occasion wear.', 'sort_order' => 1, 'is_featured' => 1],
    'three-piece-kurti-sets' => ['title' => 'Three Piece Kurti Sets', 'image_url' => 'https://idaho-o.com/cdn/shop/collections/klj_hhmvngcbv.png?v=1773478169&width=1500', 'card_caption' => 'Complete three-piece looks with coordinated detail.', 'sort_order' => 2, 'is_featured' => 1],
    'kurtis-only-top' => ['title' => 'Kurtis (Only Top)', 'image_url' => 'https://idaho-o.com/cdn/shop/collections/Idaho_Category_Covers_3.png?v=1773478044&width=1500', 'card_caption' => 'Mix-and-match kurtis for lighter, easy wardrobes.', 'sort_order' => 3, 'is_featured' => 1],
    'sarees' => ['title' => 'Sarees', 'image_url' => 'https://idaho-o.com/cdn/shop/collections/Idaho_Category_Covers_980ddfc6-f23a-41f1-a030-e239854a5da1.png?v=1773477944&width=1500', 'card_caption' => 'Elegant saree stories for celebrations and timeless dressing.', 'sort_order' => 4, 'is_featured' => 1],
    'mini-dresses' => ['title' => 'Mini Dresses', 'image_url' => 'https://idaho-o.com/cdn/shop/collections/kjhvmgcnf.png?v=1773478260&width=1500', 'card_caption' => 'Short fashion-led dresses for parties and weekend edits.', 'sort_order' => 5, 'is_featured' => 1],
    'long-dresses' => ['title' => 'Long Dresses', 'image_url' => 'https://idaho-o.com/cdn/shop/collections/Categorykjlhknvb.png?v=1773478214&width=1500', 'card_caption' => 'Flowing long dresses with soft movement and polish.', 'sort_order' => 6, 'is_featured' => 1],
    'short-dresses' => ['title' => 'Short Dresses', 'image_url' => 'https://idaho-o.com/cdn/shop/collections/kjhvmgcnf.png?v=1773478260&width=1500', 'card_caption' => 'Fresh short dresses with easy wearability and impact.', 'sort_order' => 7, 'is_featured' => 1],
    'jumpsuits' => ['title' => 'Jumpsuits', 'image_url' => 'https://idaho-o.com/cdn/shop/collections/Idaho_Category_Covers_3.png?v=1773478044&width=1500', 'card_caption' => 'One-piece jumpsuit looks for sleek contemporary styling.', 'sort_order' => 8, 'is_featured' => 1],
    'co-ord-sets' => ['title' => 'Co-ord Sets', 'image_url' => 'https://idaho-o.com/cdn/shop/collections/Idaho_Category_Covers_3.png?v=1773478044&width=1500', 'card_caption' => 'Matching co-ord sets for modern women wear edits.', 'sort_order' => 9, 'is_featured' => 1],
    'sharara-sets-wedding-wear' => ['title' => 'Sharara Sets (Wedding Wear)', 'image_url' => 'https://idaho-o.com/cdn/shop/collections/Idaho_Category_Covers_2.png?v=1773477979&width=1500', 'card_caption' => 'Sharara sets created for wedding functions and festive styling.', 'sort_order' => 10, 'is_featured' => 1],
    'wedding-wear-outfits-heavy-collection' => ['title' => 'Wedding Wear Outfits (Heavy Collection)', 'image_url' => 'https://idaho-o.com/cdn/shop/collections/Idaho_Category_Covers_1.png?v=1773478081&width=1500', 'card_caption' => 'Heavy occasion wear and wedding looks with standout detail.', 'sort_order' => 11, 'is_featured' => 1],
];

$collectionsData = json_decode((string) file_get_contents($collectionFeed), true);
$productsData = json_decode((string) file_get_contents($productFeed), true);

$upsertCollection = db()->prepare('INSERT INTO collections (title, handle, description, image_url, banner_image_url, card_caption, sort_order, is_featured) VALUES (:title, :handle, :description, :image_url, :banner_image_url, :card_caption, :sort_order, :is_featured) ON DUPLICATE KEY UPDATE title = VALUES(title), description = VALUES(description), image_url = COALESCE(NULLIF(VALUES(image_url), ""), image_url), banner_image_url = COALESCE(NULLIF(VALUES(banner_image_url), ""), banner_image_url), card_caption = COALESCE(NULLIF(VALUES(card_caption), ""), card_caption), sort_order = VALUES(sort_order), is_featured = VALUES(is_featured)');
$upsertProduct = db()->prepare('INSERT INTO products (title, handle, vendor, product_type, price, compare_at_price, image_url, excerpt, description_html, gallery_json, sort_order, is_featured) VALUES (:title, :handle, :vendor, :product_type, :price, :compare_at_price, :image_url, :excerpt, :description_html, :gallery_json, :sort_order, :is_featured) ON DUPLICATE KEY UPDATE title = VALUES(title), vendor = VALUES(vendor), product_type = VALUES(product_type), price = VALUES(price), compare_at_price = VALUES(compare_at_price), image_url = VALUES(image_url), excerpt = VALUES(excerpt), description_html = VALUES(description_html), gallery_json = VALUES(gallery_json), is_featured = VALUES(is_featured)');

$collectionCount = 0;
foreach (($collectionsData['collections'] ?? []) as $collection) {
    $handle = $collection['handle'];
    $mapped = $collectionMap[$handle] ?? [];
    $upsertCollection->execute([
        'title' => $mapped['title'] ?? $collection['title'],
        'handle' => $handle,
        'description' => $collection['body_html'] ?? '',
        'image_url' => $mapped['image_url'] ?? (($collection['image']['src'] ?? '') ?: ''),
        'banner_image_url' => $mapped['banner_image_url'] ?? '',
        'card_caption' => $mapped['card_caption'] ?? '',
        'sort_order' => $mapped['sort_order'] ?? 99,
        'is_featured' => $mapped['is_featured'] ?? 0,
    ]);
    $collectionCount++;
}

$productCount = 0;
foreach (($productsData['products'] ?? []) as $product) {
    $images = array_values(array_filter(array_map(static fn (array $image): string => (string) ($image['src'] ?? ''), $product['images'] ?? [])));
    $firstVariant = $product['variants'][0] ?? [];
    $upsertProduct->execute([
        'title' => $product['title'],
        'handle' => $product['handle'],
        'vendor' => $product['vendor'] ?? 'SHESH FOREVER',
        'product_type' => $product['product_type'] ?? '',
        'price' => (float) ($firstVariant['price'] ?? 0),
        'compare_at_price' => (float) ($firstVariant['compare_at_price'] ?? 0),
        'image_url' => $images[0] ?? '',
        'excerpt' => $product['body_html'] ?? '',
        'description_html' => $product['body_html'] ?? '',
        'gallery_json' => json_encode($images, JSON_UNESCAPED_SLASHES),
        'sort_order' => 0,
        'is_featured' => $product['handle'] === 'sangrida-organza-anarkali-suit-set' ? 1 : 0,
    ]);
    $productCount++;
}

$collectionFiles = [];

$linkCount = 0;
foreach ($collectionFiles as $file => $handle) {
    $path = $databasePath . DIRECTORY_SEPARATOR . $file;
    if (!file_exists($path)) {
        continue;
    }
    $collectionRow = fetch_one('SELECT id FROM collections WHERE handle = :handle LIMIT 1', ['handle' => $handle]);
    if (!$collectionRow) {
        continue;
    }
    $collectionId = (int) $collectionRow['id'];
    execute_query('DELETE FROM product_collections WHERE collection_id = :collection_id', ['collection_id' => $collectionId]);
    $payload = json_decode((string) file_get_contents($path), true);
    foreach (($payload['products'] ?? []) as $product) {
        $productRow = fetch_one('SELECT id FROM products WHERE handle = :handle LIMIT 1', ['handle' => $product['handle']]);
        if (!$productRow) {
            continue;
        }
        execute_query('INSERT IGNORE INTO product_collections (product_id, collection_id) VALUES (:product_id, :collection_id)', [
            'product_id' => (int) $productRow['id'],
            'collection_id' => $collectionId,
        ]);
        $linkCount++;
    }
}

echo "Imported {$collectionCount} collections, {$productCount} products and {$linkCount} collection links.\n";
