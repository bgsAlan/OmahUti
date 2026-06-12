<?php
// Load koneksi database
require_once 'config/koneksi.php';

// Pastikan ada ID produk di URL
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    // Redirect atau tampilkan pesan error jika ID tidak valid
    header('Location: katalog.php');
    exit('ID Produk tidak valid.');
}

$id_produk = intval($_GET['id']);
$produk = null;

// Ambil detail produk dari database
try {
    $sql_detail = "SELECT p.*, k.nama AS nama_kategori 
                   FROM produk p 
                   LEFT JOIN kategori_produk k ON p.id_kategori = k.id 
                   WHERE p.id = :id_produk AND p.status = 'aktif'";
    $stmt_detail = $pdo->prepare($sql_detail);
    $stmt_detail->execute([':id_produk' => $id_produk]);
    $produk = $stmt_detail->fetch();

    if (!$produk) {
        // Produk tidak ditemukan atau tidak aktif
        header('Location: katalog.php');
        exit('Produk tidak ditemukan atau tidak aktif.');
    }
} catch (PDOException $e) {
    // Tampilkan error atau redirect ke halaman error
    exit('🚨 Error saat mengambil detail produk: ' . $e->getMessage());
}

// Load Header
require_once 'includes/header.php';

// Format harga
$harga_format = "Rp " . number_format($produk['harga'], 0, ',', '.');
$gambar_produk = $produk['gambar'] ?: 'https://images.unsplash.com/photo-1546069901-ba9599a7e63c?q=80&w=600';

// Nomor WhatsApp admin (dari pengaturan web di header)
$no_telp_admin_wa = isset($web_settings['no_telp_admin']) ? preg_replace('/[^0-9]/', '', $web_settings['no_telp_admin']) : '628123456789';
$pesan_wa = urlencode("Halo Omah Uti, saya tertarik dengan produk *" . $produk['nama'] . "* (ID: " . $produk['id'] . "). Apakah produk ini masih tersedia?");
$link_whatsapp = "https://wa.me/{$no_telp_admin_wa}?text={$pesan_wa}";
?>

<!-- Section Detail Produk -->
<section class="py-5">
    <div class="container py-lg-4">
        <!-- Breadcrumb / Kembali ke Katalog -->
        <div class="mb-4">
            <a href="katalog.php" class="btn btn-outline-secondary rounded-pill px-3 py-2 fw-semibold">
                <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Katalog
            </a>
        </div>

        <div class="row g-5">
            <!-- Gambar Produk -->
            <div class="col-lg-6">
                <div class="product-image-wrapper p-3 rounded-4 shadow-sm" style="background-color: #ffffff;">
                    <img src="<?= htmlspecialchars($gambar_produk) ?>" class="img-fluid rounded-3 w-100" alt="<?= htmlspecialchars($produk['nama']) ?>" style="object-fit: cover; max-height: 500px;">
                </div>
            </div>

            <!-- Info Detail Produk -->
            <div class="col-lg-6">
                <span class="badge bg-warning text-dark px-3 py-2 rounded-pill mb-3 fw-semibold">
                    <?= htmlspecialchars($produk['nama_kategori'] ?: 'Umum') ?>
                </span>
                <h1 class="display-5 font-serif fw-bold text-dark mb-3"><?= htmlspecialchars($produk['nama']) ?></h1>
                <p class="lead text-muted mb-4" style="font-size: 1.1rem;">
                    <?= htmlspecialchars($produk['deskripsi']) ?>
                </p>

                <div class="d-flex align-items-center mb-4">
                    <span class="fs-3 fw-bold me-3" style="color: var(--primary-color);"><?= $harga_format ?></span>
                    <?php if ($produk['status'] === 'aktif'): ?>
                        <span class="badge bg-success text-white px-3 py-2 rounded-pill fw-semibold">
                            <i class="fa-solid fa-check-circle me-1"></i> Stok Tersedia
                        </span>
                    <?php else: ?>
                        <span class="badge bg-danger text-white px-3 py-2 rounded-pill fw-semibold">
                            <i class="fa-solid fa-times-circle me-1"></i> Stok Habis / Nonaktif
                        </span>
                    <?php endif; ?>
                </div>

                <!-- Tombol Tambah ke Keranjang (detail page) -->
                <div class="d-grid gap-2 mb-4">
                    <button class="btn btn-success btn-lg px-4 py-3 fw-bold rounded-3 shadow-sm add-to-cart-btn" 
                            data-id="<?= $produk["id"] ?>" 
                            data-nama="<?= htmlspecialchars($produk["nama"]) ?>" 
                            data-harga="<?= $produk["harga"] ?>"
                            style="background-color: #25D366; border: none;">
                        <i class="fa-solid fa-cart-plus fa-xl me-2"></i> Tambahkan ke Keranjang
                    </button>
                </div>

                <hr class="my-5">

                <!-- Info Tambahan (Opsional) -->
                <div class="row">
                    <div class="col-md-6">
                        <p class="text-dark fw-semibold mb-1">Kode Produk:</p>
                        <p class="text-muted" style="font-size: 0.9rem;">#PROD<?= str_pad($produk["id"], 4, "0", STR_PAD_LEFT) ?></p>
                    </div>
                    <div class="col-md-6">
                        <p class="text-dark fw-semibold mb-1">Kategori:</p>
                        <p class="text-muted" style="font-size: 0.9rem;"><?= htmlspecialchars($produk["nama_kategori"] ?: "Tidak Ada Kategori") ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Script untuk AJAX Add to Cart (copy dari katalog.php, bisa di-refactor nanti) -->
<script>
    document.addEventListener("DOMContentLoaded", function() {
        let cart = JSON.parse(localStorage.getItem("omah_uti_cart")) || {};

        document.querySelectorAll(".add-to-cart-btn").forEach(button => {
            button.addEventListener("click", function() {
                const id = this.dataset.id;
                const nama = this.dataset.nama;
                const harga = parseFloat(this.dataset.harga);

                if (cart[id]) {
                    cart[id].qty++;
                } else {
                    cart[id] = { id: id, nama: nama, harga: harga, qty: 1 };
                }
                localStorage.setItem("omah_uti_cart", JSON.stringify(cart));
                alert("Produk berhasil ditambahkan ke keranjang!");
            });
        });
    });
</script>

<!-- Custom CSS for Detail Page -->
<style>
    .product-image-wrapper {
        border: 1px solid rgba(0,0,0,0.05);
        /* min-height: 400px; */
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .product-image-wrapper img {
        border: 4px solid var(--secondary-color);
        transition: transform 0.3s ease;
    }
    .product-image-wrapper img:hover {
        transform: scale(1.02);
    }
</style>

<?php
// Load Footer
require_once 'includes/footer.php';
?>
