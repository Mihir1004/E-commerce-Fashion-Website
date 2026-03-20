<?php

declare(strict_types=1);

require_once __DIR__ . '/../_bootstrap.php';
require_admin();

$allCollections = fetch_all('SELECT id, title, handle, description FROM collections ORDER BY sort_order ASC, title ASC');
$productTypeSuggestions = collection_product_type_suggestions();
$nextSortOrder = next_product_sort_order();

if (is_post()) {
    ensure_csrf();
    if (isset($_POST['delete_id'])) {
        $id = (int) $_POST['delete_id'];
        execute_query('DELETE FROM product_collections WHERE product_id = :product_id', ['product_id' => $id]);
        execute_query('DELETE FROM products WHERE id = :id', ['id' => $id]);
        flash('success', 'Product deleted.');
        redirect('admin/modules/products.php');
    }

    $id = (int) ($_POST['id'] ?? 0);
    $galleryRaw = trim((string) ($_POST['gallery_json'] ?? ''));
    $collectionId = (int) ($_POST['collection_id'] ?? 0);
    $currentProduct = $id > 0 ? fetch_one('SELECT id, sort_order FROM products WHERE id = :id LIMIT 1', ['id' => $id]) : null;
    $collectionRecord = $collectionId > 0
        ? fetch_one('SELECT id, title, handle, description FROM collections WHERE id = :id LIMIT 1', ['id' => $collectionId])
        : null;
    $gallery = normalize_product_gallery($galleryRaw);
    $payload = [
        'title' => trim((string) $_POST['title']),
        'handle' => trim((string) $_POST['handle']) ?: slugify((string) $_POST['title']),
        'vendor' => trim((string) ($_POST['vendor'] ?? 'SHESH FOREVER')),
        'product_type' => trim((string) ($_POST['product_type'] ?? '')),
        'price' => (float) ($_POST['price'] ?? 0),
        'compare_at_price' => (float) ($_POST['compare_at_price'] ?? 0),
        'image_url' => trim((string) ($_POST['image_url'] ?? '')),
        'excerpt' => trim((string) ($_POST['excerpt'] ?? '')),
        'description_html' => trim((string) ($_POST['description_html'] ?? '')),
        'gallery_json' => $galleryRaw,
        'sort_order' => (int) ($_POST['sort_order'] ?? 0),
        'is_featured' => isset($_POST['is_featured']) ? 1 : 0,
    ];

    $payload['product_type'] = infer_product_type($collectionRecord['handle'] ?? null, $payload['product_type']);
    $payload['excerpt'] = infer_product_excerpt($payload['title'], $collectionRecord, $payload['excerpt']);
    $payload['description_html'] = infer_product_description_html($payload['title'], $collectionRecord, $payload['excerpt'], $payload['description_html']);
    if ($payload['sort_order'] <= 0) {
        $payload['sort_order'] = $id > 0 ? max(1, (int) ($currentProduct['sort_order'] ?? 1)) : $nextSortOrder;
    }

    $payload['image_url'] = (string) uploaded_media_or_existing($_FILES['image_file'] ?? [], 'products', $payload['image_url']);
    if (upload_attempted($_FILES['image_file'] ?? []) && $payload['image_url'] === '') {
        flash('error', 'Product image upload failed. Please use JPG, PNG, WEBP, GIF or SVG files.');
        redirect('admin/modules/products.php' . ($id > 0 ? '?id=' . $id : ''));
    }

    $galleryUploadAttempts = uploaded_file_count($_FILES['gallery_files'] ?? []);
    $uploadedGalleryImages = upload_multiple_media($_FILES['gallery_files'] ?? [], 'products', 4);
    if ($galleryUploadAttempts > 0 && count($uploadedGalleryImages) !== min(4, $galleryUploadAttempts)) {
        flash('error', 'One or more gallery images failed to upload. Please use JPG, PNG, WEBP, GIF or SVG files.');
        redirect('admin/modules/products.php' . ($id > 0 ? '?id=' . $id : ''));
    }

    $galleryImages = $uploadedGalleryImages !== [] ? $uploadedGalleryImages : ($gallery['images'] ?? []);
    $galleryImages = array_values(array_filter(
        array_map(static fn (mixed $item): string => trim((string) $item), $galleryImages),
        static fn (string $item): bool => $item !== '' && $item !== $payload['image_url']
    ));

    if ($payload['image_url'] === '' && $galleryImages !== []) {
        $payload['image_url'] = array_shift($galleryImages);
    }

    $payload['gallery_json'] = encode_product_gallery($galleryImages, $gallery['spec_groups'] ?? []);

    if ($id > 0) {
        execute_query('UPDATE products SET title = :title, handle = :handle, vendor = :vendor, product_type = :product_type, price = :price, compare_at_price = :compare_at_price, image_url = :image_url, excerpt = :excerpt, description_html = :description_html, gallery_json = :gallery_json, sort_order = :sort_order, is_featured = :is_featured WHERE id = :id', $payload + ['id' => $id]);
        $productId = $id;
        flash('success', 'Product updated.');
    } else {
        execute_query('INSERT INTO products (title, handle, vendor, product_type, price, compare_at_price, image_url, excerpt, description_html, gallery_json, sort_order, is_featured) VALUES (:title, :handle, :vendor, :product_type, :price, :compare_at_price, :image_url, :excerpt, :description_html, :gallery_json, :sort_order, :is_featured)', $payload);
        $productId = (int) db()->lastInsertId();
        flash('success', 'Product created.');
    }

    execute_query('DELETE FROM product_collections WHERE product_id = :product_id', ['product_id' => $productId]);
    if ($collectionId > 0) {
        execute_query('INSERT INTO product_collections (product_id, collection_id) VALUES (:product_id, :collection_id)', [
            'product_id' => $productId,
            'collection_id' => $collectionId,
        ]);
    }

    redirect('admin/modules/products.php?id=' . $productId);
}

$items = fetch_all('SELECT * FROM products ORDER BY sort_order ASC, id DESC LIMIT 200');
$selected = null;
$selectedId = (int) request('id', 0);
if ($selectedId > 0) {
    $selected = fetch_one('SELECT * FROM products WHERE id = :id LIMIT 1', ['id' => $selectedId]);
}
$selected ??= ['id' => 0, 'title' => '', 'handle' => '', 'vendor' => 'SHESH FOREVER', 'product_type' => '', 'price' => 0, 'compare_at_price' => 0, 'image_url' => '', 'excerpt' => '', 'description_html' => '', 'gallery_json' => '', 'sort_order' => $nextSortOrder, 'is_featured' => 0];
$selectedGallery = normalize_product_gallery($selected['gallery_json'] ?? '');
$selectedGalleryImages = array_values(array_filter(
    $selectedGallery['images'] ?? [],
    static fn (mixed $image): bool => is_string($image) && trim($image) !== '' && trim((string) $image) !== trim((string) ($selected['image_url'] ?? ''))
));
$selectedCollection = $selected['id']
    ? fetch_one(
        'SELECT c.id, c.title, c.handle, c.description
         FROM collections c
         INNER JOIN product_collections pc ON pc.collection_id = c.id
         WHERE pc.product_id = :product_id
         ORDER BY c.sort_order ASC, c.title ASC
         LIMIT 1',
        ['product_id' => $selected['id']]
    )
    : null;
$selectedCollectionId = (int) ($selectedCollection['id'] ?? 0);
$adminTitle = 'Products';
require_once __DIR__ . '/../_header.php';
?>
<div class="admin-page-header">
    <div>
        <span class="admin-page-kicker">Catalog Manager</span>
        <h1 class="page-title admin-page-title">Products</h1>
        <p class="page-copy">Edit catalog entries, pricing, description HTML, gallery JSON and assign each product to one exact women wear collection.</p>
    </div>
</div>
<?php if ($flashes = get_flashes()): ?>
    <div class="admin-flash-stack">
        <?php foreach ($flashes as $flash): ?>
            <div class="flash <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<div class="admin-columns">
    <div class="admin-card">
        <h3>Products</h3>
        <table class="admin-table"><thead><tr><th>Image</th><th>Title</th><th>Price</th><th>Actions</th></tr></thead><tbody>
        <?php foreach ($items as $item): ?>
            <tr>
                <td><?php if ($item['image_url']): ?><img src="<?= e(media_url($item['image_url'])) ?>" alt=""><?php endif; ?></td>
                <td><?= e($item['title']) ?><br><small><?= e($item['handle']) ?></small></td>
                <td><?= e(money($item['price'])) ?></td>
                <td class="admin-actions"><a href="<?= url('admin/modules/products.php?id=' . $item['id']) ?>">Edit</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody></table>
    </div>
    <div class="admin-card">
        <h3><?= $selected['id'] ? 'Edit Product' : 'New Product' ?></h3>
        <p class="admin-card__copy">Use quick setup for the essentials. The admin can upload images and pricing first, then let the system auto-build the rest.</p>
        <form class="admin-form" method="post" enctype="multipart/form-data" data-product-autofill-form data-form-mode="<?= $selected['id'] ? 'edit' : 'new' ?>">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="id" value="<?= e((string) $selected['id']) ?>">
            <input type="hidden" name="vendor" value="<?= e($selected['vendor'] ?: 'SHESH FOREVER') ?>">
            <div class="admin-form-intro">
                <strong>Quick Setup</strong>
                <span>Choose a collection, set pricing, and upload 1 primary image plus 3-4 gallery photos. Handle, excerpt, description, and product type can auto-fill for you.</span>
            </div>
            <input type="text" name="title" value="<?= e($selected['title']) ?>" placeholder="Product title" data-product-title>
            <label>Collection</label>
            <select name="collection_id" data-product-collection>
                <option value="0">Select collection</option>
                <?php foreach ($allCollections as $collection): ?>
                    <option
                        value="<?= e((string) $collection['id']) ?>"
                        data-handle="<?= e((string) $collection['handle']) ?>"
                        data-title="<?= e((string) $collection['title']) ?>"
                        data-description="<?= e((string) ($collection['description'] ?? '')) ?>"
                        data-default-type="<?= e($productTypeSuggestions[(string) ($collection['handle'] ?? '')] ?? 'Women Wear') ?>"
                        <?= $selectedCollectionId === (int) $collection['id'] ? 'selected' : '' ?>
                    ><?= e($collection['title']) ?></option>
                <?php endforeach; ?>
            </select>
            <div class="admin-form__row">
                <input type="text" name="product_type" value="<?= e($selected['product_type']) ?>" placeholder="Product type (auto-filled from collection)" data-product-type data-autofill="1">
                <div class="admin-form-inline-actions">
                    <button type="button" class="button-link" data-product-autofill-trigger>Auto-fill details</button>
                    <span class="admin-form-hint">Best after adding the title and collection.</span>
                </div>
            </div>
            <div class="admin-form__row">
                <div>
                    <label>Selling Price</label>
                    <input type="number" step="0.01" min="0" name="price" value="<?= (float) $selected['price'] > 0 ? e((string) $selected['price']) : '' ?>" placeholder="Enter the price customers will pay">
                </div>
                <div>
                    <label>Original Price / MRP</label>
                    <input type="number" step="0.01" min="0" name="compare_at_price" value="<?= (float) $selected['compare_at_price'] > 0 ? e((string) $selected['compare_at_price']) : '' ?>" placeholder="Optional. Add only if you want to show a discount">
                </div>
            </div>
            <div>
                <label>Primary Image Upload</label>
                <input type="hidden" name="image_url" value="<?= e($selected['image_url']) ?>">
                <?php if ($selected['image_url'] !== ''): ?><img src="<?= e(media_url($selected['image_url'])) ?>" alt="Current product image" style="max-width:120px;max-height:120px;object-fit:cover;margin:0 0 12px;"><?php endif; ?>
                <input type="file" name="image_file" accept="image/*">
            </div>
            <div>
                <label>Gallery Images Upload (up to 4)</label>
                <?php if ($selectedGalleryImages !== []): ?>
                    <div style="display:flex;flex-wrap:wrap;gap:10px;margin:0 0 12px;">
                        <?php foreach (array_slice($selectedGalleryImages, 0, 4) as $galleryImage): ?>
                            <img src="<?= e(media_url($galleryImage)) ?>" alt="Gallery preview" style="width:88px;height:88px;object-fit:cover;border-radius:14px;">
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <input type="file" name="gallery_files[]" accept="image/*" multiple>
            </div>
            <details class="admin-form-details"<?= $selected['id'] ? ' open' : '' ?>>
                <summary>Advanced Product Details</summary>
                <div class="admin-form-details__body">
                    <input type="text" name="handle" value="<?= e($selected['handle']) ?>" placeholder="Handle" data-product-handle data-autofill="1">
                    <textarea name="excerpt" placeholder="Excerpt" data-product-excerpt data-autofill="1"><?= e($selected['excerpt']) ?></textarea>
                    <div data-wysiwyg>
                        <label>Description HTML</label>
                        <div class="wysiwyg-editor" contenteditable="true" data-product-description-editor></div>
                        <textarea name="description_html" hidden data-product-description data-autofill="1"><?= e($selected['description_html']) ?></textarea>
                    </div>
                    <textarea class="admin-textarea admin-textarea--medium" name="gallery_json" placeholder='Optional gallery JSON for spec_groups. Uploaded gallery images are saved automatically.'><?= e($selected['gallery_json']) ?></textarea>
                    <div class="admin-form__row">
                        <input type="number" name="sort_order" value="<?= e((string) $selected['sort_order']) ?>" placeholder="Sort order" data-product-sort data-next-sort="<?= e((string) $nextSortOrder) ?>">
                        <label><input type="checkbox" name="is_featured" value="1" <?= (int) $selected['is_featured'] === 1 ? 'checked' : '' ?>> Featured</label>
                    </div>
                </div>
            </details>
            <div class="admin-form-actions">
                <button type="submit">Save product</button>
                <?php if ($selected['id']): ?><button type="submit" name="delete_id" value="<?= e((string) $selected['id']) ?>" onclick="return confirm('Delete this product?')">Delete</button><?php endif; ?>
            </div>
        </form>
    </div>
</div>
<?php require_once __DIR__ . '/../_footer.php'; ?>
