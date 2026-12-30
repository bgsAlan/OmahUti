# OmahUti

A native PHP and MySQL (PDO) e-commerce web application for a traditional food and homemade snacks shop. It covers product browsing, session-based shopping cart, checkout with unique order codes (`OU-YYYYMMDD-XXXXX`), QRIS payment proof upload with WhatsApp handoff links, order tracking, and a session-protected admin panel.

![OmahUti storefront hero screen](docs/screenshots/home.png)

## Main Features

### Customer Storefront

- Home (`index.php`): hero banner, embedded order-tracking form (`#lacak`), value highlights, active product preview (up to 3 items from MySQL), and brand story (`#tentang`).
- Product catalog (`katalog.php`): category filter pills and active product grid with AJAX add-to-cart buttons wired to `styles/js/keranjang.js`.
- Product detail (`produk_detail.php`): full description, availability badge, product code (`#PROD0001`), and category info.
- Shopping cart (`keranjang.php`, `keranjang_count.php`): PHP session cart (`$_SESSION['keranjang']`) with server-side price lookup on add, quantity increment/decrement, item removal, and clear-cart actions.
- Checkout (`checkout.php`, `controllers/checkout_controller.php`): delivery form, database transaction across `pelanggan`, `pesanan`, and `detail_pesanan`, and unique order code generation avoiding visually ambiguous characters (`0/O`, `1/I`).
- QRIS payment and confirmation (`pembayaran.php`, `controllers/pembayaran_controller.php`, `konfirmasi_pembayaran.php`): displays the configured QRIS image and exact transfer total, validates uploaded payment proofs by extension, MIME type (`finfo_file`), and size (`<= 3 MB`), stores files in `assets/bukti_pembayaran/`, and builds a prefilled `wa.me` admin notification link.
- Order status tracking (`status_pesanan.php`): lookup by `kode_unik` or numeric ID with a four-step progress timeline (`menunggu`, `diproses`, `dikirim`, `selesai`) and payment status badge.

### Admin Panel (`admin/`)

- Auth (`login.php`, `proses_login.php`, `logout.php`, `auth.php`): bcrypt password verification (`password_verify`), session cookie clearing on logout, and login redirect gate.
- Dashboard (`index.php`): summary counters for total/active products, total/pending orders, total categories, and a recent-products table.
- Product CRUD (`produk.php`, `tambah_produk.php`, `edit_produk.php`, `hapus_produk.php`): search, status filter, pagination (`10` per page), image upload validation (`JPG`/`PNG`/`WEBP`, `<= 2 MB`, MIME check), drag-and-drop preview, and file cleanup on replace/delete. `tambah_produk.php` auto-seeds 5 default categories when `kategori_produk` is empty.
- Categories (`kategori.php`): create and delete categories (deletion enabled when product count is `0`).
- Orders (`pesanan.php`): filter by order/payment status, pagination (`15` per page), inline status updates, payment proof preview modal, approve (`lunas`) / reject (`gagal`) actions, and direct customer WhatsApp links.
- Store settings (`pengaturan.php`): edit shop name, description, address, admin WhatsApp number, Instagram link, and upload the QRIS image.

See [FLOW.md](FLOW.md) for the original business flow diagram.

## Screenshots

### Storefront

![Order tracking section and value highlights on the home page](docs/screenshots/home-tracking.png)

![Product catalog page with category filter bar and footer](docs/screenshots/katalog.png)

![Shopping cart empty state](docs/screenshots/keranjang-empty.png)

![Order status tracking search page](docs/screenshots/status-pesanan.png)

### Admin Panel

![Admin login screen](docs/screenshots/admin-login.png)

![Admin dashboard showing summary cards and recent products empty state](docs/screenshots/admin-dashboard.png)

![Admin Add Product form with image drag-and-drop preview](docs/screenshots/admin-tambah-produk.png)

![Admin Order Management screen with status filters](docs/screenshots/admin-pesanan.png)

### Mobile Layout (390x844)

| Home View |
| :---: |
| <img src="docs/screenshots/mobile-home.png" alt="OmahUti mobile storefront view" width="280" /> |

## Tech Stack

| Layer | Technology | Version / Source |
| --- | --- | --- |
| Backend | PHP (PDO, `$_SESSION`, `finfo`) | Tested on PHP `8.3.31` |
| Database | MySQL | Tested on MySQL `8.0.30` |
| UI Framework | Bootstrap (CDN) | `5.3.2` |
| Icons | Font Awesome (CDN) | `6.4.2` |
| Typography | `Playfair Display`, `Poppins` | Google Fonts |
| Messaging | WhatsApp `wa.me` deep links | Built in PHP controllers/views |

## Project Structure

```text
OmahUti/
|-- admin/
|   |-- auth.php
|   |-- edit_produk.php
|   |-- hapus_produk.php
|   |-- index.php
|   |-- kategori.php
|   |-- layout_admin.php
|   |-- login.php
|   |-- logout.php
|   |-- pengaturan.php
|   |-- pesanan.php
|   |-- produk.php
|   |-- proses_login.php
|   `-- tambah_produk.php
|-- assets/
|   |-- bukti_pembayaran/            # Uploaded payment proof directory
|   `-- uploads/                     # Uploaded product and QRIS image directory
|-- controllers/
|   |-- checkout_controller.php
|   `-- pembayaran_controller.php
|-- docs/
|   `-- screenshots/                 # Desktop (1440x900) and mobile (390x844) captures
|-- includes/
|   |-- footer.php
|   `-- header.php
|-- styles/
|   |-- css/global.css
|   `-- js/
|       |-- keranjang.js
|       `-- wa.js                    # Empty (0 bytes)
|-- checkout.php
|-- FLOW.md
|-- index.php
|-- katalog.php
|-- keranjang.php
|-- keranjang_count.php
|-- konfirmasi_pembayaran.php
|-- pembayaran.php
|-- produk_detail.php
`-- status_pesanan.php
```

## Database Setup and Local Configuration

The repository excludes `config/koneksi.php` via `.gitignore` and does not include a `.sql` migration file. Create `config/koneksi.php` locally with your own PDO credentials (example below):

```php
<?php
$pdo = new PDO(
    'mysql:host=127.0.0.1;dbname=omahuti;charset=utf8mb4',
    'root',
    '',
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]
);
```

Create the tables referenced across the PHP files:

```sql
CREATE DATABASE omahuti CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE omahuti;

CREATE TABLE admin (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL
);

CREATE TABLE kategori_produk (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL
);

CREATE TABLE produk (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_kategori INT DEFAULT NULL,
  nama VARCHAR(150) NOT NULL,
  deskripsi TEXT,
  harga DECIMAL(12,2) NOT NULL DEFAULT 0,
  gambar VARCHAR(255) DEFAULT NULL,
  status ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  FOREIGN KEY (id_kategori) REFERENCES kategori_produk(id) ON DELETE SET NULL
);

CREATE TABLE pelanggan (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(150) NOT NULL,
  alamat TEXT NOT NULL,
  no_telp VARCHAR(30) NOT NULL
);

CREATE TABLE pesanan (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  kode_unik VARCHAR(30) NOT NULL UNIQUE,
  id_pelanggan INT NOT NULL,
  tanggal_pesan DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  status_pesanan ENUM('menunggu','diproses','dikirim','selesai','batal') NOT NULL DEFAULT 'menunggu',
  status_pembayaran ENUM('menunggu_bukti','bukti_dikirim','lunas','gagal') NOT NULL DEFAULT 'menunggu_bukti',
  metode_bayar VARCHAR(30) NOT NULL DEFAULT 'qris',
  catatan_pelanggan TEXT DEFAULT NULL,
  total_belanja DECIMAL(12,2) NOT NULL DEFAULT 0,
  bukti_pembayaran VARCHAR(255) DEFAULT NULL,
  FOREIGN KEY (id_pelanggan) REFERENCES pelanggan(id)
);

CREATE TABLE detail_pesanan (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_pesanan INT NOT NULL,
  id_produk INT DEFAULT NULL,
  qty INT NOT NULL DEFAULT 1,
  subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
  FOREIGN KEY (id_pesanan) REFERENCES pesanan(id) ON DELETE CASCADE,
  FOREIGN KEY (id_produk) REFERENCES produk(id) ON DELETE SET NULL
);

CREATE TABLE pengaturan_web (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nama_usaha VARCHAR(100) DEFAULT 'Omah Uti',
  logo_web VARCHAR(255) DEFAULT NULL,
  deskripsi VARCHAR(255) DEFAULT NULL,
  alamat TEXT DEFAULT NULL,
  no_telp_admin VARCHAR(30) DEFAULT NULL,
  link_instagram VARCHAR(255) DEFAULT NULL,
  no_qris VARCHAR(255) DEFAULT NULL
);
```

Seed an admin account using PHP `password_hash()` before logging in at `/admin/login.php`.

## Running Locally

Requirements: PHP (`pdo_mysql` and `fileinfo` extensions) and MySQL.

```bash
git clone https://github.com/bgsAlan/OmahUti.git
cd OmahUti
# Create config/koneksi.php and import the SQL schema above
php -S 127.0.0.1:8090
```

Open `http://127.0.0.1:8090/index.php` for the storefront and `http://127.0.0.1:8090/admin/login.php` for the admin panel.

## Checks Run

Tested locally with PHP `8.3.31`, MySQL `8.0.30` (temporary empty preview database), and headless Chrome:

- `php -l` passed with zero syntax errors across all 26 `.php` files.
- Verified admin login via `admin/login.php` -> `admin/proses_login.php` -> redirect to `admin/index.php`.
- Rendered 10 screenshots without PHP errors or console errors: storefront home, order tracking section, catalog, empty cart, status lookup, admin login, admin dashboard, add product, orders, and mobile home.
- Desktop views rendered at `1440px` with zero horizontal overflow. Mobile home rendered at `402px` scrollWidth on a `390px` viewport (12px overflow noted below).
- Only failed network request during capture was HTTP `404` for `/favicon.ico`.

No automated test suite or live end-to-end payment upload test was run.

## Known Limitations and Security Notes

These reflect the current repository state and are listed for transparency:

- Missing setup artifacts: `config/koneksi.php` is gitignored without a `.example` template, and no `.sql` dump is included in the repository.
- Tracked upload assets: `assets/bukti_pembayaran/` and `assets/uploads/qris_omahuti.png` are committed in Git; review and remove real payment proof or QRIS images from repository history if this repository is public.
- Routing and redirect mismatches:
  - `checkout.php` posts to hardcoded `/omahuti/controllers/checkout_controller.php` instead of relative `controllers/checkout_controller.php`.
  - `controllers/checkout_controller.php` redirects errors to `checkout.php` instead of `../checkout.php`.
  - `controllers/pembayaran_controller.php` redirects errors and guards to `index.php` and `pembayaran.php` instead of `../index.php` and `../pembayaran.php`.
  - Navbar and footer link to `#artikel` (no matching section exists), and `#katalog` / `#tentang` only resolve on `index.php`.
  - `styles/js/wa.js` is currently empty.
- Cart mismatch: `produk_detail.php` still saves items to `localStorage` (`omah_uti_cart`), while `index.php`, `katalog.php`, and `keranjang.php` use PHP `$_SESSION['keranjang']` via `styles/js/keranjang.js`.
- Markup and minor bugs:
  - `index.php` has duplicate `class` attributes on the tracking input (so `.track-input` styles are ignored) and leaves `<div class="row g-4">` unclosed inside `#katalog`.
  - Mobile home viewport measured `402px` scrollWidth on a `390px` viewport.
  - `admin/proses_login.php` sets `$_SESSION['admin_user']`, while `admin/layout_admin.php` and `admin/index.php` read `$_SESSION['admin_username']`. It also omits `session_regenerate_id(true)` and does not consume `$_SESSION['redirect_after_login']`.
  - `admin/pesanan.php` binds `LIMIT` and `OFFSET` via `execute()` array (may fail with `ATTR_EMULATE_PREPARES = false`).
  - `admin/pengaturan.php` hardcodes `WHERE id=1` on update and omits a file size limit for QRIS uploads.
- Security hardening still needed before production use:
  - Admin pages (`index.php`, `produk.php`, `tambah_produk.php`, `edit_produk.php`, `kategori.php`, `pesanan.php`, `pengaturan.php`) run DB queries and `POST` handlers before `require_once 'layout_admin.php'` loads `auth.php`. Move `require_once 'auth.php';` to the top of every admin file.
  - `admin/hapus_produk.php` deletes records via `GET` without CSRF protection; admin and storefront forms also lack CSRF tokens.
  - `konfirmasi_pembayaran.php` renders `$_GET['wa']` directly inside `href` without validating the URL host/scheme.
- No `LICENSE` file is included in this repository.

## Author

Built by [bgsAlan](https://github.com/bgsAlan) (git commits under `Bagas Alan`).
