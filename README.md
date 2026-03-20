# Idaho PHP Clone Setup

## Stack
- Core PHP 8.2+
- MySQL / MariaDB
- Tailwind CSS via CDN
- Vanilla JavaScript with PHP form submissions

## Folder placement
1. Copy this project into your XAMPP `htdocs` folder.
2. Example path: `C:\xampp\htdocs\idaho-php-clone`.

## Database setup
1. Open phpMyAdmin.
2. Import `database/install.sql`.
3. This creates the `idaho_clone` database, schema, admin user, homepage sections, starter content and a few seed products.

## Reference catalog import
1. The workspace already includes `products.json`, `collections.json`, and featured collection JSON files downloaded from the public storefront.
2. Run:
   `C:\xampp\php\php.exe database/import_reference_catalog.php`
3. This populates the local MySQL catalog with the downloaded reference products and collection links.

## Config
The default database settings live in `includes/config.php`:
- `DB_HOST=127.0.0.1`
- `DB_PORT=3306`
- `DB_NAME=idaho_clone`
- `DB_USER=root`
- `DB_PASS=`

Update them if your MySQL setup differs.

## Admin login
- URL: `/admin/login.php`
- Email: `admin@idaho-o.com`
- Password: `admin123`

## Public URLs
- Homepage: `/`
- Shop: `/shop.php`
- Product route with rewrite: `/product/{slug}`
- Collection route with rewrite: `/collections/{handle}`
- Blogs: `/blog.php`
- Contact: `/contact.php`

## Notes
- `.htaccess` is included for clean product, collection, blog and page URLs.
- Contact form submissions are stored in MySQL and also sent through PHP `mail()` when available.
- Media uploads are stored in `/uploads/admin` and indexed in the `media` table.
- Homepage section order can be changed in `Admin -> Sections` using drag and drop.
- WYSIWYG editing is available in the generic content module for pages, blogs, FAQs and other rich text entities.
