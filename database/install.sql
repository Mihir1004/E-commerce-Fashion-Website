-- CREATE DATABASE IF NOT EXISTS `idaho_clone` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- USE `idaho_clone`;

CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS settings (
    setting_key VARCHAR(120) PRIMARY KEY,
    setting_value TEXT NULL
);

CREATE TABLE IF NOT EXISTS pages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(190) NOT NULL,
    slug VARCHAR(190) NOT NULL UNIQUE,
    excerpt TEXT NULL,
    body_html LONGTEXT NULL,
    meta_title VARCHAR(255) NULL,
    meta_description TEXT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    is_published TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS sections (
    id INT AUTO_INCREMENT PRIMARY KEY,
    page_slug VARCHAR(100) NOT NULL,
    section_type VARCHAR(100) NOT NULL,
    title VARCHAR(190) NULL,
    subtitle VARCHAR(255) NULL,
    content_json LONGTEXT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    is_enabled TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_sections_page (page_slug, sort_order)
);

CREATE TABLE IF NOT EXISTS hero_slides (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(190) NULL,
    subtitle VARCHAR(255) NULL,
    desktop_image_url TEXT NOT NULL,
    mobile_image_url TEXT NULL,
    link_url TEXT NULL,
    button_text VARCHAR(120) NULL,
    sort_order INT NOT NULL DEFAULT 0,
    is_enabled TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS collections (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(190) NOT NULL,
    handle VARCHAR(190) NOT NULL UNIQUE,
    description TEXT NULL,
    image_url TEXT NULL,
    banner_image_url TEXT NULL,
    card_caption TEXT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    is_featured TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    handle VARCHAR(255) NOT NULL UNIQUE,
    vendor VARCHAR(190) NULL,
    product_type VARCHAR(190) NULL,
    price DECIMAL(10,2) NOT NULL DEFAULT 0,
    compare_at_price DECIMAL(10,2) NULL,
    image_url TEXT NULL,
    excerpt LONGTEXT NULL,
    description_html LONGTEXT NULL,
    gallery_json LONGTEXT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    is_featured TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS product_collections (
    product_id INT NOT NULL,
    collection_id INT NOT NULL,
    PRIMARY KEY (product_id, collection_id),
    CONSTRAINT fk_product_collections_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    CONSTRAINT fk_product_collections_collection FOREIGN KEY (collection_id) REFERENCES collections(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS testimonials (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_name VARCHAR(190) NOT NULL,
    quote LONGTEXT NOT NULL,
    rating INT NOT NULL DEFAULT 5,
    image_url TEXT NULL,
    product_handle VARCHAR(255) NULL,
    sort_order INT NOT NULL DEFAULT 0,
    is_enabled TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS blog_posts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    slug VARCHAR(255) NOT NULL UNIQUE,
    excerpt TEXT NULL,
    content_html LONGTEXT NULL,
    image_url TEXT NULL,
    published_at DATETIME NULL,
    sort_order INT NOT NULL DEFAULT 0,
    is_published TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS faqs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    question VARCHAR(255) NOT NULL,
    answer_html LONGTEXT NOT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    is_enabled TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS contacts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(190) NOT NULL,
    email VARCHAR(190) NOT NULL,
    phone VARCHAR(80) NULL,
    address_line_1 VARCHAR(255) NULL,
    address_line_2 VARCHAR(255) NULL,
    city VARCHAR(120) NULL,
    state VARCHAR(120) NULL,
    postal_code VARCHAR(30) NULL,
    country VARCHAR(120) NULL,
    subject VARCHAR(190) NOT NULL,
    message LONGTEXT NOT NULL,
    customer_notes TEXT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'pending',
    completed_at DATETIME NULL,
    payment_gateway VARCHAR(60) NULL,
    payment_status VARCHAR(40) NULL,
    payment_reference VARCHAR(191) NULL,
    payment_order_id VARCHAR(191) NULL,
    payment_signature VARCHAR(255) NULL,
    payment_amount DECIMAL(10,2) NULL,
    subtotal_amount DECIMAL(10,2) NULL,
    discount_amount DECIMAL(10,2) NULL,
    coupon_code VARCHAR(120) NULL,
    order_items_json LONGTEXT NULL,
    invoice_token VARCHAR(80) NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_contacts_created (created_at),
    INDEX idx_contacts_status (status),
    INDEX idx_contacts_payment_reference (payment_reference),
    INDEX idx_contacts_payment_order_id (payment_order_id),
    UNIQUE KEY idx_contacts_invoice_token (invoice_token)
);

CREATE TABLE IF NOT EXISTS media (
    id INT AUTO_INCREMENT PRIMARY KEY,
    file_name VARCHAR(255) NOT NULL,
    file_path TEXT NOT NULL,
    file_type VARCHAR(120) NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS coupon_codes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(190) NOT NULL,
    code VARCHAR(120) NOT NULL UNIQUE,
    discount_type VARCHAR(20) NOT NULL DEFAULT 'percent',
    discount_value DECIMAL(10,2) NOT NULL DEFAULT 0,
    min_order_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
    description TEXT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(190) NOT NULL,
    slug VARCHAR(190) NOT NULL UNIQUE,
    excerpt TEXT NULL,
    body_html LONGTEXT NULL,
    image_url TEXT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    is_published TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS projects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(190) NOT NULL,
    slug VARCHAR(190) NOT NULL UNIQUE,
    excerpt TEXT NULL,
    body_html LONGTEXT NULL,
    image_url TEXT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    is_published TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS team_members (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(190) NOT NULL,
    role VARCHAR(190) NULL,
    bio_html LONGTEXT NULL,
    image_url TEXT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    is_published TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO admins (id, name, email, password_hash)
VALUES (1, 'SHESH FOREVER Admin', 'sheshforever@gmail.com', '$2y$10$D8cQgdVzgW5eEI/9qd8M/.9PGqw4e3JOZn/HgEEDnX5JySNW52YMO')
ON DUPLICATE KEY UPDATE name = VALUES(name), email = VALUES(email), password_hash = VALUES(password_hash);

INSERT INTO settings (setting_key, setting_value) VALUES
('site_name', 'SHESH FOREVER'),
('site_tagline', 'Ahmedabad''s Premium Ethnic & Western Wear for Women'),
('primary_phone', '+91 76000 58863'),
('primary_email', 'thenewfashion42@gmail.com'),
('store_address', 'Ahmedabad, Gujarat, India'),
('announcement_primary', 'EXCLUSIVE DISCOUNT ON PREPAID ORDERS | USE CODE: SHESHFOREVER10'),
('announcement_secondary', 'WORLDWIDE SHIPPING | FREE DELIVERY'),
('announcement_tertiary', ''),
('seo_title', 'SHESH FOREVER | Ahmedabad''s Premium Ethnic & Western Wear for Women'),
('seo_description', 'Explore SHESH FOREVER - Ahmedabad''s trusted ethnic and fusion wear label. Shop anarkalis, lehengas, dresses and western sets with easy ordering and standout style.'),
('footer_about', 'At SHESH FOREVER, we strive to create outfits that reflect every woman''s true style, making her feel confident and beautiful inside and out.'),
('instagram_url', 'https://www.instagram.com/shesh_forever_official/'),
('instagram_handle', '@shesh_forever_official'),
('whatsapp_url', 'https://api.whatsapp.com/send?phone=917600058863&text=Hi'),
('google_maps_url', 'https://www.google.com/maps/search/?api=1&query=Ahmedabad%2C%20Gujarat%2C%20India'),
('mail_transport', 'smtp'),
('mail_host', ''),
('mail_port', '587'),
('mail_encryption', 'tls'),
('mail_username', ''),
('mail_password', ''),
('mail_from_address', ''),
('mail_from_name', 'SHESH FOREVER'),
('admin_order_email', 'thenewfashion42@gmail.com'),
('footer_background', 'https://idaho-o.com/cdn/shop/files/ss.png?v=1733751228'),
('footer_whatsapp_icon', 'https://idaho-o.com/cdn/shop/files/whatsapp_2_small.png?v=1732271055'),
('logo_url', 'assets/images/logo.png'),
('razorpay_enabled', '0'),
('razorpay_key_id', ''),
('razorpay_key_secret', ''),
('razorpay_checkout_name', 'SHESH FOREVER'),
('razorpay_checkout_description', 'Secure checkout powered by Razorpay.'),
('razorpay_theme_color', '#7a2139')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);

INSERT INTO coupon_codes (title, code, discount_type, discount_value, min_order_amount, description, sort_order, is_active) VALUES
('Launch Offer', 'SHESHFOREVER10', 'percent', 10, 0, 'Use on prepaid orders for a quick first-order offer.', 1, 1)
ON DUPLICATE KEY UPDATE title = VALUES(title), description = VALUES(description), is_active = VALUES(is_active);

INSERT INTO pages (title, slug, excerpt, body_html, meta_title, meta_description, sort_order, is_published) VALUES
('About Us', 'about-us', 'The SHESH FOREVER story and values.', '<h2>Why Choose SHESH FOREVER</h2><p>SHESH FOREVER blends modern styling with rooted Indian craftsmanship. The label focuses on premium women''s ethnic and fusion wear shaped for everyday elegance and occasion dressing.</p><p>Each collection is curated for women who want confident silhouettes, thoughtful detailing, and occasion-ready style with lasting wearability.</p>', 'About Us | SHESH FOREVER', 'Learn more about SHESH FOREVER and its Ahmedabad-based fashion story.', 1, 1),
('Categories', 'categories', 'Explore SHESH FOREVER collections and product categories.', '<p>Explore signature SHESH FOREVER collections crafted for everyday elegance, festive dressing, and statement occasion wear.</p>', 'Categories | SHESH FOREVER', 'Browse featured SHESH FOREVER categories.', 2, 1),
('Shipping Policy', 'shipping-policy', '', '<p>Orders are processed with care and dispatched within the timelines shared at checkout or during order confirmation. Delivery timelines may vary based on product availability, customization, and destination.</p>', 'Shipping Policy | SHESH FOREVER', 'Shipping policy.', 10, 1),
('Privacy Policy', 'privacy-policy', 'Learn how SHESH FOREVER collects, uses, and protects your personal information.', '<h2>Privacy Policy - Shesh Forever</h2><p>At Shesh Forever, we value your privacy and are committed to protecting your personal information.</p><p>We collect basic details such as your name, phone number, email address, and shipping address to process your orders and provide a smooth shopping experience.</p><p>We do not sell, trade, or share your personal information with any third parties, except for trusted partners involved in payment processing and product delivery.</p><p>All your data is secure and used only for order-related communication and updates.</p>', 'Privacy Policy | SHESH FOREVER', 'Read the SHESH FOREVER privacy policy to understand how your personal information is protected.', 11, 1),
('Refund Policy', 'refund-policy', 'Review SHESH FOREVER refund and exchange eligibility, proof requirements, and processing timelines.', '<h2>Refund Policy - Shesh Forever</h2><p>We offer refunds or exchanges only in case of damaged, defective, or incorrect products.</p><p>Customers must notify us within 2-3 days of delivery with proper proof such as photos or videos.</p><p>To be eligible for a refund or exchange, the product must be unused, unworn, and in its original packaging.</p><p>Refunds, if applicable, will be processed within 5-7 business days after approval.</p><p>Shipping charges are non-refundable.</p>', 'Refund Policy | SHESH FOREVER', 'Review the SHESH FOREVER refund policy for damaged, defective, or incorrect orders.', 12, 1),
('Terms & Conditions', 'terms-conditions', 'Understand the website usage terms, product availability, pricing updates, and policy rules for shopping with SHESH FOREVER.', '<h2>Terms &amp; Conditions - Shesh Forever</h2><p>By accessing and using our website, you agree to comply with our terms and conditions.</p><p>All products listed on our website are subject to availability.</p><p>We reserve the right to update product prices, descriptions, and policies at any time without prior notice.</p><p>We are not responsible for any delays caused by courier services or unforeseen circumstances.</p><p>Unauthorized use of this website may give rise to legal action.</p>', 'Terms & Conditions | SHESH FOREVER', 'Read the SHESH FOREVER terms and conditions for website use, product availability, and pricing policies.', 13, 1),
('FAQ''s', 'faqs', '', '<p>Frequently asked questions are also rendered dynamically on the homepage.</p>', 'FAQs | SHESH FOREVER', 'Frequently asked questions.', 14, 1),
('Store Locator', 'store-locator', '', '<p>Visit our Ahmedabad store at Dehgam Zak Road, Ahmedabad, Gujarat 382330.</p>', 'Store Locator | SHESH FOREVER', 'Store locator.', 15, 1),
('Home SEO', 'home-seo', 'Homepage editorial content.', '<h1>SHESH FOREVER: Trendy & Ethnic Women''s Fashion Online</h1><p>From elegant kurta sets to festive lehengas and chic maxis, SHESH FOREVER brings together style, comfort, and tradition in every piece. Whether you are dressing for everyday elegance or grand celebrations, the collection offers something for every modern woman.</p><h2>Why Choose SHESH FOREVER: Our Vision & Values</h2><p>We curate ethnic and fusion wear for women with premium fabrics, rooted silhouettes, rich surface details and statement-making colors for celebrations, festive gatherings, and polished everyday wardrobes.</p><h2>Shop SHESH FOREVER Online: Dresses, Suits, and More</h2><p>Discover curated collections, statement occasion wear, fresh arrivals, and refined styles designed to make every moment feel elevated.</p>', 'SHESH FOREVER | Ahmedabad''s Premium Ethnic & Western Wear for Women', 'Explore SHESH FOREVER - Ahmedabad''s trusted ethnic and fusion wear label.', 0, 1)
ON DUPLICATE KEY UPDATE title = VALUES(title), body_html = VALUES(body_html), meta_title = VALUES(meta_title), meta_description = VALUES(meta_description);

INSERT INTO hero_slides (title, subtitle, desktop_image_url, mobile_image_url, link_url, button_text, sort_order, is_enabled) VALUES
('Autumn Campaign', 'Signature occasion wear and curated edits', 'https://idaho-o.com/cdn/shop/files/SAVE_20250813_171055.jpg?v=1755188614&width=1920', 'https://idaho-o.com/cdn/shop/files/SAVE_20250814_102456.jpg?v=1755188611&width=600', 'collections/kurti-sets', 'Shop now', 1, 1),
('Festive Edit', 'Statement looks for celebrations and events', 'https://idaho-o.com/cdn/shop/files/14_jpg.jpg?v=1773483322&width=1920', 'https://idaho-o.com/cdn/shop/files/14_jpg.jpg?v=1773483322&width=900', 'collections/wedding-wear-outfits-heavy-collection', 'Explore', 2, 1),
('Wedding Spotlight', 'Wedding-ready silhouettes with elevated detail', 'https://idaho-o.com/cdn/shop/files/Store_banner_1.jpg?v=1750244640&width=2200', 'https://idaho-o.com/cdn/shop/files/Mobile_view.jpg?v=1750244636&width=1080', 'collections/sharara-sets-wedding-wear', 'View collection', 3, 1),
('Everyday Elegance', 'Fresh arrivals curated for modern wardrobes', 'https://idaho-o.com/cdn/shop/files/SAVE_20250813_171055.jpg?v=1755188614&width=1920', 'https://idaho-o.com/cdn/shop/files/Mobile_view.jpg?v=1750244636&width=1080', 'collections/co-ord-sets', 'Discover now', 4, 1);

INSERT INTO collections (title, handle, description, image_url, banner_image_url, card_caption, sort_order, is_featured) VALUES
('Kurti Sets', 'kurti-sets', 'Elegant kurti sets for festive events, family gatherings and everyday statement dressing.', 'https://idaho-o.com/cdn/shop/collections/lkjbhvnb.png?v=1773478305&width=1500', NULL, 'Kurti sets styled for polished everyday and occasion wear.', 1, 1),
('Three Piece Kurti Sets', 'three-piece-kurti-sets', 'Three-piece kurti sets with complete styling and coordinated layers.', 'https://idaho-o.com/cdn/shop/collections/klj_hhmvngcbv.png?v=1773478169&width=1500', NULL, 'Complete three-piece looks with coordinated detail.', 2, 1),
('Kurtis (Only Top)', 'kurtis-only-top', 'Standalone kurtis and versatile top silhouettes for easy styling.', 'https://idaho-o.com/cdn/shop/collections/Idaho_Category_Covers_3.png?v=1773478044&width=1500', NULL, 'Mix-and-match kurtis for lighter, easy wardrobes.', 3, 1),
('Sarees', 'sarees', 'Sarees with graceful drape, occasion appeal and rich finishing.', 'https://idaho-o.com/cdn/shop/collections/Idaho_Category_Covers_980ddfc6-f23a-41f1-a030-e239854a5da1.png?v=1773477944&width=1500', NULL, 'Elegant saree stories for celebrations and timeless dressing.', 4, 1),
('Mini Dresses', 'mini-dresses', 'Mini dresses with playful silhouettes and standout styling.', 'https://idaho-o.com/cdn/shop/collections/kjhvmgcnf.png?v=1773478260&width=1500', NULL, 'Short fashion-led dresses for parties and weekend edits.', 5, 1),
('Long Dresses', 'long-dresses', 'Long dresses with flowing shapes and refined event-ready detail.', 'https://idaho-o.com/cdn/shop/collections/Categorykjlhknvb.png?v=1773478214&width=1500', NULL, 'Flowing long dresses with soft movement and polish.', 6, 1),
('Short Dresses', 'short-dresses', 'Short dresses designed for easy glamour and fresh seasonal styling.', 'https://idaho-o.com/cdn/shop/collections/kjhvmgcnf.png?v=1773478260&width=1500', NULL, 'Fresh short dresses with easy wearability and impact.', 7, 1),
('Jumpsuits', 'jumpsuits', 'Jumpsuits with modern tailoring and an effortless one-piece look.', 'https://idaho-o.com/cdn/shop/collections/Idaho_Category_Covers_3.png?v=1773478044&width=1500', NULL, 'One-piece jumpsuit looks for sleek contemporary styling.', 8, 1),
('Co-ord Sets', 'co-ord-sets', 'Co-ord sets that balance matching ease with a sharp fashion finish.', 'https://idaho-o.com/cdn/shop/collections/Idaho_Category_Covers_3.png?v=1773478044&width=1500', NULL, 'Matching co-ord sets for modern women wear edits.', 9, 1),
('Sharara Sets (Wedding Wear)', 'sharara-sets-wedding-wear', 'Wedding wear sharara sets with richer silhouettes and occasion detail.', 'https://idaho-o.com/cdn/shop/collections/Idaho_Category_Covers_2.png?v=1773477979&width=1500', NULL, 'Sharara sets created for wedding functions and festive styling.', 10, 1),
('Wedding Wear Outfits (Heavy Collection)', 'wedding-wear-outfits-heavy-collection', 'Heavy wedding wear outfits crafted for celebrations, statement moments and bridal events.', 'https://idaho-o.com/cdn/shop/collections/Idaho_Category_Covers_1.png?v=1773478081&width=1500', NULL, 'Heavy occasion wear and wedding looks with standout detail.', 11, 1)
ON DUPLICATE KEY UPDATE title = VALUES(title), description = VALUES(description), image_url = VALUES(image_url), banner_image_url = VALUES(banner_image_url), card_caption = VALUES(card_caption), sort_order = VALUES(sort_order), is_featured = VALUES(is_featured);

INSERT INTO products (title, handle, vendor, product_type, price, compare_at_price, image_url, excerpt, description_html, gallery_json, sort_order, is_featured) VALUES
('Sangrida Organza Anarkali Suit Set', 'sangrida-organza-anarkali-suit-set', 'SHESH FOREVER', 'Suit Set', 7000.00, 7000.00, 'https://idaho-o.com/cdn/shop/files/IMG_0302_c5e704d9-e8b8-4b45-97b6-73cf7abfd401.jpg?v=1766468532', '<p>A product that robbed hearts with its style. This organza anarkali set anchors the highlight-of-the-week block on the homepage.</p>', '<p>Sangrida Organza Anarkali Suit Set brings together elegant organza movement, elevated detail, and occasion-ready styling for statement celebrations.</p>', '{"spec_groups":[{"title":"Kurta","items":["Fabric: Organza","Length: 48 inches","Front neck: 7 inches","Back neck: 10 inches","Sleeves: 18 inches"]},{"title":"Dupatta","items":["Fabric: Organza","Length: 2.5 meter"]},{"title":"Palazzo","items":["Fabric: Organza","Length: 40 inches"]}],"images":["https://idaho-o.com/cdn/shop/files/IMG_0302_c5e704d9-e8b8-4b45-97b6-73cf7abfd401.jpg?v=1766468532"]}', 1, 1),
('Mahin Pink Trendy Farsi Salwar Set', 'mahin-pink-trendy-farsi-salwar-set', 'SHESH FOREVER', 'Suit Set', 2350.00, 2800.00, 'https://cdn.shopify.com/s/files/1/0908/6867/8955/files/IMG_8499_bb39fbf6-b49b-48e0-9a2a-6781ade956c2.jpg?v=1773246792', '<p>Fresh daily-wear styling with a soft pink story and easy farsi silhouette.</p>', '<p>Mahin Pink Trendy Farsi Salwar Set is designed for graceful everyday dressing with a soft palette, easy movement, and polished festive charm.</p>', '["https://cdn.shopify.com/s/files/1/0908/6867/8955/files/IMG_8499_bb39fbf6-b49b-48e0-9a2a-6781ade956c2.jpg?v=1773246792"]', 2, 0),
('Ranjana Red Silk Kurta Set', 'ranjana-red-silk-kurta-set', 'SHESH FOREVER', 'Suit Set', 5500.00, 0.00, 'https://cdn.shopify.com/s/files/1/0908/6867/8955/files/IMG_8467.jpg?v=1773248146', '<p>Elevated festive dressing with silk texture and rich red color.</p>', '<p>This seed product gives the storefront a second catalog item before the importer is run.</p>', '["https://cdn.shopify.com/s/files/1/0908/6867/8955/files/IMG_8467.jpg?v=1773248146"]', 3, 0)
ON DUPLICATE KEY UPDATE title = VALUES(title), price = VALUES(price), image_url = VALUES(image_url), excerpt = VALUES(excerpt), description_html = VALUES(description_html), gallery_json = VALUES(gallery_json), is_featured = VALUES(is_featured);

INSERT IGNORE INTO product_collections (product_id, collection_id)
SELECT p.id, c.id FROM products p CROSS JOIN collections c WHERE p.handle = 'sangrida-organza-anarkali-suit-set' AND c.handle IN ('wedding-wear-outfits-heavy-collection');
INSERT IGNORE INTO product_collections (product_id, collection_id)
SELECT p.id, c.id FROM products p CROSS JOIN collections c WHERE p.handle = 'mahin-pink-trendy-farsi-salwar-set' AND c.handle IN ('kurti-sets');
INSERT IGNORE INTO product_collections (product_id, collection_id)
SELECT p.id, c.id FROM products p CROSS JOIN collections c WHERE p.handle = 'ranjana-red-silk-kurta-set' AND c.handle IN ('three-piece-kurti-sets');

INSERT INTO testimonials (customer_name, quote, rating, image_url, product_handle, sort_order, is_enabled) VALUES
('Deshna Mehta', 'I recently bought this suit from SHESH FOREVER, and I must say it is pure elegance. The fit is flattering and the quality is unmatched.', 5, 'https://idaho-o.com/cdn/shop/files/c30b4e31-e57c-44c7-b3cf-a608e86510a1.jpg?v=1738231790&width=1000', 'sangrida-organza-anarkali-suit-set', 1, 1),
('Sia Mishra', 'Perfect for casual outings or dressed-up vibes, effortlessly chic and beyond comfortable. Fast delivery and smooth customer service too.', 5, 'https://idaho-o.com/cdn/shop/files/bc187caa-f68f-4ce1-a7ef-f0bf568aa5e4.jpg?v=1738231815&width=1000', 'mahin-pink-trendy-farsi-salwar-set', 2, 1),
('Tanu Sharma', 'Wore this floral cotton suit and it was the perfect choice for a casual yet elegant look. Soft fabric and easy all-day wear.', 5, 'https://idaho-o.com/cdn/shop/files/WhatsApp_Image_2025-01-17_at_15.16.21.jpg?v=1737109390&width=1000', 'mahin-pink-trendy-farsi-salwar-set', 3, 1),
('Ishani Singh', 'The detailing, fit and polish made it a standout look for an event. Definitely a repeat-purchase brand for occasion wear.', 5, 'https://idaho-o.com/cdn/shop/files/a31bab93-f97e-40c4-8be3-e06e4f9fa53a.jpg?v=1738231938&width=1000', 'ranjana-red-silk-kurta-set', 4, 1)
ON DUPLICATE KEY UPDATE quote = VALUES(quote), image_url = VALUES(image_url), product_handle = VALUES(product_handle), sort_order = VALUES(sort_order);

INSERT INTO blog_posts (title, slug, excerpt, content_html, image_url, published_at, sort_order, is_published) VALUES
('Elevate Your Style with Fashionable Kurti Designs', 'elevate-your-style-with-fashionable-kurti-designs', 'In the world of fashion, one of the most popular and beloved pieces of clothing for women is the kurti.', '<p>In the world of fashion, one of the most popular and beloved pieces of clothing for women is the kurti. Use this editable blog entry to mirror the featured blog cards from the reference storefront.</p>', 'https://idaho-o.com/cdn/shop/articles/Elevate_Your_Style_with_Fashionable_Kurti_Designs.png?v=1742559360&width=1200', '2025-02-13 10:38:50', 1, 1),
('What to Wear at a Roka Ceremony: Elegant Women Suit Set with Cotton Dupattas', 'what-to-wear-at-a-roka-ceremony-elegant-women-suit-set-with-cotton-dupattas', 'Excitement of a Roka ceremony and the outfit choices that photograph beautifully.', '<p>Excitement of a Roka ceremony serves as a prelude to a grand wedding. That is when your outfit becomes part of the memory, and graceful silhouettes with refined detailing photograph beautifully through every celebration.</p>', 'https://idaho-o.com/cdn/shop/articles/What_to_Wear_at_a_Roka_Ceremony_Elegant_Women_Suit_Set_with_Cotton_Dupattas.png?v=1742558090&width=1200', '2024-10-29 07:30:00', 2, 1),
('TV Actresses'' Favorite Ethnic Suit Set and Palazzo Sets: Stylish Looks for Festive Events', 'tv-actresses-favorite-ethnic-suit-set-and-palazzo-sets-stylish-looks-for-festive-events', 'Nothing comes close to the glamour and comfort of a well-fitted ethnic suit set during festive occasions.', '<p>Festive dressing often balances polish and comfort. Use this article to keep the homepage blog carousel populated and fully manageable from MySQL-backed content.</p>', 'https://idaho-o.com/cdn/shop/articles/TV_Actresses_Favorite_Ethnic_Suit_Set_and_Palazzo_Sets_Stylish_Looks_for_Festive_Events.png?v=1742559185&width=1200', '2024-10-28 07:30:00', 3, 1)
ON DUPLICATE KEY UPDATE excerpt = VALUES(excerpt), content_html = VALUES(content_html), image_url = VALUES(image_url), published_at = VALUES(published_at);

INSERT INTO faqs (question, answer_html, sort_order, is_enabled) VALUES
('Is SHESH FOREVER a legit brand?', '<p>SHESH FOREVER presents curated women''s fashion with a focus on quality styling, customer support, and a polished shopping experience.</p>', 1, 1),
('Who is the founder of SHESH FOREVER?', '<p>For founder and brand background details, please connect with SHESH FOREVER directly through the official contact channels.</p>', 2, 1),
('What kind of clothing does SHESH FOREVER specialize in?', '<p>It focuses on women''s ethnic and fusion wear such as suit sets, lehengas, sarees, maxis, shrug sets and co-ord edits.</p>', 3, 1),
('Where is SHESH FOREVER based?', '<p>SHESH FOREVER is based in Ahmedabad, Gujarat, with store and contact details available on the Contact page.</p>', 4, 1),
('How can I contact SHESH FOREVER for support?', '<p>Use the contact page form, WhatsApp button, email address or phone number configured in global settings.</p>', 5, 1)
ON DUPLICATE KEY UPDATE answer_html = VALUES(answer_html), sort_order = VALUES(sort_order);

INSERT INTO services (title, slug, excerpt, body_html, image_url, sort_order, is_published) VALUES
('Category Curation', 'category-curation', 'Homepage category curation and collection storytelling.', '<p>Use services for non-storefront informational sections if needed.</p>', NULL, 1, 1),
('Editorial Styling', 'editorial-styling', 'Editorial layout support for seasonal campaigns.', '<p>Editorial styling helps shape seasonal campaigns, curated launches, and polished visual storytelling for the brand.</p>', NULL, 2, 1)
ON DUPLICATE KEY UPDATE excerpt = VALUES(excerpt), body_html = VALUES(body_html);

INSERT INTO projects (title, slug, excerpt, body_html, image_url, sort_order, is_published) VALUES
('Homepage Recreation', 'homepage-recreation', 'Recreated SHESH FOREVER homepage as a PHP and MySQL storefront.', '<p>Projects can be used for case studies or featured work modules in future sections.</p>', NULL, 1, 1)
ON DUPLICATE KEY UPDATE excerpt = VALUES(excerpt), body_html = VALUES(body_html);

INSERT INTO team_members (name, role, bio_html, image_url, sort_order, is_published) VALUES
('Creative Merchandising Team', 'Design & Merchandising', '<p>Team members can be displayed on informational pages if needed.</p>', NULL, 1, 1)
ON DUPLICATE KEY UPDATE role = VALUES(role), bio_html = VALUES(bio_html);

INSERT INTO sections (page_slug, section_type, title, subtitle, content_json, sort_order, is_enabled) VALUES
('home', 'featured_collection', 'Kurti Sets', '', '{"collection_handle":"kurti-sets","banner_image":"https://idaho-o.com/cdn/shop/files/SAVE_20250813_171055.jpg?v=1755188614&width=1920","limit":8,"button_label":"View all"}', 1, 0),
('home', 'featured_collection', 'Three Piece Kurti Sets', '', '{"collection_handle":"three-piece-kurti-sets","limit":8,"button_label":"View all"}', 2, 1),
('home', 'featured_collection', 'Kurtis (Only Top)', '', '{"collection_handle":"kurtis-only-top","limit":8,"button_label":"View all"}', 3, 1),
('home', 'featured_collection', 'Sarees', '', '{"collection_handle":"sarees","limit":8,"button_label":"View all"}', 4, 1),
('home', 'featured_collection', 'Mini Dresses', '', '{"collection_handle":"mini-dresses","limit":8,"button_label":"View all"}', 5, 1),
('home', 'collection_grid', 'Collection Grid', '', '{"handles":["kurti-sets","three-piece-kurti-sets","kurtis-only-top","sarees","mini-dresses","long-dresses","short-dresses","jumpsuits","co-ord-sets","sharara-sets-wedding-wear","wedding-wear-outfits-heavy-collection"]}', 6, 1),
('home', 'testimonials', 'CUSTOMER REVIEWS?', '', '{}', 7, 1),
('home', 'featured_collection', 'Co-ord Sets', '', '{"collection_handle":"co-ord-sets","limit":8,"button_label":"View all"}', 8, 1),
('home', 'featured_collection', 'Sharara Sets (Wedding Wear)', '', '{"collection_handle":"sharara-sets-wedding-wear","limit":8,"button_label":"View all"}', 9, 1),
('home', 'featured_collection', 'Wedding Wear Outfits (Heavy Collection)', '', '{"collection_handle":"wedding-wear-outfits-heavy-collection","limit":8,"button_label":"View all"}', 10, 1),
('home', 'featured_product', 'highlight of the week', 'A product that robbed hearts with its style', '{"product_handle":"sangrida-organza-anarkali-suit-set"}', 11, 1),
('home', 'blog_posts', 'Blog posts', '', '{"limit":3}', 12, 1),
('home', 'store_banner', 'Store Banner', '', '{"desktop_image":"https://idaho-o.com/cdn/shop/files/Store_banner_1.jpg?v=1750244640&width=2200","mobile_image":"https://idaho-o.com/cdn/shop/files/Mobile_view.jpg?v=1750244636&width=1080","link_url":"https://maps.app.goo.gl/yHxjeemAtreKUYNt9"}', 13, 1),
('home', 'seo_content', 'SEO Content', '', '{}', 14, 1),
('home', 'faq', 'Frequently Asked Questions (FAQs) For SHESH FOREVER', '', '{}', 15, 1)
ON DUPLICATE KEY UPDATE title = VALUES(title), subtitle = VALUES(subtitle), content_json = VALUES(content_json), sort_order = VALUES(sort_order), is_enabled = VALUES(is_enabled);
