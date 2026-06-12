<?php
// Load koneksi database
require_once 'config/koneksi.php';

// Ambil kategori terpilih jika ada di URL (?kategori_id=...)
$kategori_filter = isset($_GET['kategori_id']) ? intval($_GET['kategori_id']) : 0;

// Load Header
require_once 'includes/header.php';
?>

<!-- Section Header Katalog -->
<section class="py-5 text-center text-white" style="background: linear-gradient(rgba(62, 39, 35, 0.85), rgba(141, 91, 76, 0.9)), url('https://images.unsplash.com/photo-1551024601-bec78aea704b?q=80&w=1200') center/cover no-repeat;">
    <div class="container py-lg-4">
        <h1 class="display-4 font-serif fw-bold mb-2">Katalog Produk</h1>
        <p class="lead mb-0 text-warning" style="font-family: 'Playfair Display', serif; font-style: italic;">Sajian Hangat dengan Bahan Pilihan & Resep Asli Uti</p>
    </div>
</section>

<!-- Konten Utama Katalog -->
<section class="py-5">
    <div class="container">

        <!-- Filter Kategori & Tombol Admin -->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-5">
            <!-- Filter Kategori Kiri -->
            <div class="d-flex flex-wrap gap-2">
                <a href="katalog.php" class="btn btn-sm rounded-pill px-3 py-2 fw-semibold <?= $kategori_filter === 0 ? 'btn-primary' : 'btn-outline-dark' ?>" style="<?= $kategori_filter === 0 ? 'background-color: var(--primary-color); border-color: var(--primary-color);' : '' ?>">
                    Semua Kategori
                </a>

                <?php
                // Ambil daftar kategori dari database buat nampilin tombol filter
                try {
                    $stmt_kat = $pdo->query("SELECT * FROM kategori_produk ORDER BY nama ASC");
                    $kategori_list = $stmt_kat->fetchAll();
                    foreach ($kategori_list as $kat) {
                        $is_active = $kategori_filter === intval($kat['id']);
                        $btn_class = $is_active ? 'btn-primary' : 'btn-outline-dark';
                        $style_primary = $is_active ? 'background-color: var(--primary-color); border-color: var(--primary-color);' : '';
                        echo '<a href="katalog.php?kategori_id=' . $kat['id'] . '" class="btn btn-sm rounded-pill px-3 py-2 fw-semibold ' . $btn_class . '" style="' . $style_primary . '">' . htmlspecialchars($kat['nama']) . '</a>';
                    }
                } catch (PDOException $e) {
                    // Silently fail, fallback ke filter standar
                }
                ?>
            </div>
        </div>

        <!-- Grid Produk Dinamis -->
        <div class="row g-4">
            <?php
            $has_products = false;

            // Query ambil produk aktif berdasarkan filter kategori
            if (isset($pdo)) {
                try {
                    $sql_produk = "SELECT p.*, k.nama AS nama_kategori 
                                   FROM produk p 
                                   LEFT JOIN kategori_produk k ON p.id_kategori = k.id 
                                   WHERE p.status = 'aktif'";

                    if ($kategori_filter > 0) {
                        $sql_produk .= " AND p.id_kategori = :kategori_id";
                    }

                    $sql_produk .= " ORDER BY p.id DESC";

                    $stmt_prod = $pdo->prepare($sql_produk);

                    if ($kategori_filter > 0) {
                        $stmt_prod->execute([':kategori_id' => $kategori_filter]);
                    } else {
                        $stmt_prod->execute();
                    }

                    $produk_list = $stmt_prod->fetchAll();

                    if (count($produk_list) > 0) {
                        $has_products = true;
                        foreach ($produk_list as $produk) {
                            $harga_format = "Rp " . number_format($produk['harga'], 0, ',', '.');
                            $gambar = $produk['gambar'] ?: 'https://images.unsplash.com/photo-1546069901-ba9599a7e63c?q=80&w=400';
            ?>
                            <div class="col-lg-3 col-md-6">
                                <div class="card border-0 shadow-sm h-100 rounded-4 overflow-hidden product-card" style="transition: all 0.3s ease;">
                                    <div class="position-relative" style="height: 220px; overflow: hidden;">
                                        <img src="<?= htmlspecialchars($gambar) ?>" class="card-img-top w-100 h-100" style="object-fit: cover; transition: transform 0.3s ease;" alt="<?= htmlspecialchars($produk['nama']) ?>">
                                        <span class="position-absolute top-0 end-0 bg-warning text-dark px-3 py-1 m-3 rounded-pill fw-semibold shadow-sm" style="font-size: 0.8rem;">
                                            <?= htmlspecialchars($produk['nama_kategori'] ?: 'Kategori') ?>
                                        </span>
                                    </div>
                                    <div class="card-body p-4 d-flex flex-column">
                                        <h5 class="card-title fw-bold mb-2 text-dark"><?= htmlspecialchars($produk['nama']) ?></h5>
                                        <p class="card-text text-muted mb-4 flex-grow-1" style="font-size: 0.85rem;">
                                            <?= htmlspecialchars(substr($produk['deskripsi'], 0, 85)) ?><?= strlen($produk['deskripsi']) > 85 ? '...' : '' ?>
                                        </p>
                                        <div class="d-flex align-items-center justify-content-between mt-auto">
                                            <span class="fs-5 fw-bold text-color-primary" style="color: var(--primary-color);"><?= $harga_format ?></span>
                                            <button class="btn btn-success btn-sm rounded-pill px-3 fw-semibold add-to-cart-btn" data-id="<?= $produk["id"] ?>" data-nama="<?= htmlspecialchars($produk["nama"]) ?>" data-harga="<?= $produk["harga"] ?>">
                                                <i class="fa-solid fa-cart-plus me-1"></i> Pesan
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                    <?php
                        }
                    }
                } catch (PDOException $e) {
                    // Silently fail
                }
            }
            ?>
        </div>
        <!-- Tombol Lanjut ke Keranjang (muncul jika ada item di keranjang) -->
        <div class="text-center mt-5">
            <a href="keranjang.php" class="btn btn-lg fw-bold rounded-pill shadow-sm d-none" id="btnLanjutKeranjang" style="background-color: var(--accent-color); color: #ffffff;">
                <i class="fa-solid fa-shopping-cart me-2"></i> Lihat Keranjang <span class="badge bg-white text-primary ms-2" id="jumlahKeranjang">0</span>
            </a>
        </div>
    </div>
</section>

<?php 
require_once 'includes/footer.php';
?>