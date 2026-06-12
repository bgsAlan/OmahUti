<?php


// Buffer output dulu, baru di-inject ke layout
require_once '../config/koneksi.php';
ob_start();

// Judul halaman buat navbar & title tag
$page_title = 'Dashboard';
?>

<!-- ===== PAGE HEADER ===== -->
<div class="page-header">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item active">Dashboard</li>
        </ol>
    </nav>
    <h2><i class="fa-solid fa-gauge-high me-2 text-warning"></i>Dashboard</h2>
    <p>Halo, <strong><?= htmlspecialchars($_SESSION['admin_username'] ?? 'Admin') ?></strong>! Hallo ini ringkasan toko kamu hari ini.</p>
</div>

<?php
// ===== AMBIL DATA STATISTIK DARI DATABASE =====
// Semua query pake try-catch biar kalo DB ngambek, halaman tetep bisa jalan

// Hitung total produk
$total_produk = 0;
try {
    $total_produk = $pdo->query("SELECT COUNT(*) FROM produk")->fetchColumn();
} catch (PDOException $e) { /* silent fail, value tetap 0 */ }

// Hitung total produk yang aktif
$produk_aktif = 0;
try {
    $produk_aktif = $pdo->query("SELECT COUNT(*) FROM produk WHERE status = 'aktif'")->fetchColumn();
} catch (PDOException $e) {}

// Hitung total pesanan
$total_pesanan = 0;
try {
    $total_pesanan = $pdo->query("SELECT COUNT(*) FROM pesanan")->fetchColumn();
} catch (PDOException $e) {}

// Hitung pesanan yang masih 'menunggu' konfirmasi
$pesanan_pending = 0;
try {
    $pesanan_pending = $pdo->query("SELECT COUNT(*) FROM pesanan WHERE status_pesanan = 'menunggu'")->fetchColumn();
} catch (PDOException $e) {}

// Hitung total kategori
$total_kategori = 0;
try {
    $total_kategori = $pdo->query("SELECT COUNT(*) FROM kategori_produk")->fetchColumn();
} catch (PDOException $e) {}

// Ambil 5 produk terbaru yang baru ditambah
$produk_terbaru = [];
try {
    $produk_terbaru = $pdo->query(
        "SELECT p.id, p.nama, p.harga, p.gambar, p.status, k.nama AS nama_kategori
         FROM produk p
         LEFT JOIN kategori_produk k ON p.id_kategori = k.id
         ORDER BY p.id DESC
         LIMIT 5"
    )->fetchAll();
} catch (PDOException $e) {}
?>

<!-- ===== STATS CARDS ===== -->
<div class="row g-4 mb-4">

    <!-- Card: Total Produk -->
    <div class="col-sm-6 col-xl-3">
        <div class="admin-card p-4 h-100">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <div class="rounded-3 p-3" style="background: rgba(141,91,76,0.1);">
                    <i class="fa-solid fa-box-open fa-lg" style="color: #8D5B4C;"></i>
                </div>
                <span class="badge rounded-pill" style="background: rgba(141,91,76,0.1); color: #8D5B4C; font-size:0.75rem;">
                    Total
                </span>
            </div>
            <h3 class="fw-bold mb-1" style="font-size: 2rem;"><?= number_format($total_produk) ?></h3>
            <p class="text-muted mb-0" style="font-size:0.85rem;">Total Produk</p>
            <small class="text-success"><i class="fa-solid fa-circle-check me-1"></i><?= $produk_aktif ?> produk aktif</small>
        </div>
    </div>

    <!-- Card: Total Pesanan -->
    <div class="col-sm-6 col-xl-3">
        <div class="admin-card p-4 h-100">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <div class="rounded-3 p-3" style="background: rgba(255, 160, 0, 0.1);">
                    <i class="fa-solid fa-bag-shopping fa-lg" style="color: #FFA000;"></i>
                </div>
                <span class="badge rounded-pill" style="background: rgba(255,160,0,0.1); color: #FFA000; font-size:0.75rem;">
                    Pesanan
                </span>
            </div>
            <h3 class="fw-bold mb-1" style="font-size: 2rem;"><?= number_format($total_pesanan) ?></h3>
            <p class="text-muted mb-0" style="font-size:0.85rem;">Total Pesanan</p>
            <?php if ($pesanan_pending > 0): ?>
                <small class="text-warning"><i class="fa-solid fa-clock me-1"></i><?= $pesanan_pending ?> menunggu konfirmasi</small>
            <?php else: ?>
                <small class="text-success"><i class="fa-solid fa-check-circle me-1"></i>Semua pesanan diproses</small>
            <?php endif; ?>
        </div>
    </div>

    <!-- Card: Total Kategori -->
    <div class="col-sm-6 col-xl-3">
        <div class="admin-card p-4 h-100">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <div class="rounded-3 p-3" style="background: rgba(33, 150, 243, 0.1);">
                    <i class="fa-solid fa-tags fa-lg" style="color: #2196F3;"></i>
                </div>
                <span class="badge rounded-pill" style="background: rgba(33,150,243,0.1); color: #2196F3; font-size:0.75rem;">
                    Kategori
                </span>
            </div>
            <h3 class="fw-bold mb-1" style="font-size: 2rem;"><?= number_format($total_kategori) ?></h3>
            <p class="text-muted mb-0" style="font-size:0.85rem;">Total Kategori</p>
            <small class="text-muted"><i class="fa-solid fa-layer-group me-1"></i>Kategori produk aktif</small>
        </div>
    </div>

    <!-- Card: Quick Action (Tambah Produk) -->
    <div class="col-sm-6 col-xl-3">
        <div class="admin-card p-4 h-100 d-flex flex-column justify-content-between"
             style="background: linear-gradient(135deg, #8D5B4C, #5D3A2E); border: none;">
            <div>
                <div class="rounded-3 p-3 d-inline-block mb-3" style="background: rgba(255,255,255,0.15);">
                    <i class="fa-solid fa-plus fa-lg text-white"></i>
                </div>
                <h6 class="text-white fw-bold mb-1">Tambah Produk Baru</h6>
                <p class="mb-0" style="color: rgba(255,255,255,0.7); font-size: 0.8rem;">Punya produk baru? Langsung post ke katalog!</p>
            </div>
            <a href="tambah_produk.php" class="btn btn-light btn-sm mt-3 fw-semibold rounded-3">
                <i class="fa-solid fa-plus me-1"></i> Tambah Sekarang
            </a>
        </div>
    </div>

</div><!-- .row stats cards -->

<!-- ===== TABEL PRODUK TERBARU ===== -->
<div class="admin-card">
    <div class="d-flex align-items-center justify-content-between p-4 border-bottom">
        <div>
            <h5 class="fw-bold mb-1">Produk Terbaru</h5>
            <p class="text-muted mb-0" style="font-size:0.82rem;">5 produk yang baru-baru ini ditambahkan</p>
        </div>
        <a href="produk.php" class="btn btn-sm rounded-pill px-3 fw-semibold"
           style="background: #8D5B4C; color: white; font-size: 0.8rem;">
            Lihat Semua <i class="fa-solid fa-arrow-right ms-1"></i>
        </a>
    </div>

    <?php if (empty($produk_terbaru)): ?>
        <!-- Empty state kalo belum ada produk -->
        <div class="text-center py-5">
            <i class="fa-solid fa-box-open fa-3x text-muted mb-3" style="opacity: 0.3;"></i>
            <p class="text-muted">Belum ada produk nih. Yuk tambah produk pertama kamu!</p>
            <a href="tambah_produk.php" class="btn rounded-pill px-4 fw-semibold" style="background: #8D5B4C; color:white;">
                <i class="fa-solid fa-plus me-1"></i> Tambah Produk
            </a>
        </div>
    <?php else: ?>
        <!-- Tabel produk terbaru -->
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead style="background: #FAF6F0;">
                    <tr>
                        <th class="ps-4 py-3" style="font-size:0.8rem; color:#8D6E63; font-weight:600;">PRODUK</th>
                        <th class="py-3" style="font-size:0.8rem; color:#8D6E63; font-weight:600;">KATEGORI</th>
                        <th class="py-3" style="font-size:0.8rem; color:#8D6E63; font-weight:600;">HARGA</th>
                        <th class="py-3" style="font-size:0.8rem; color:#8D6E63; font-weight:600;">STATUS</th>
                        <th class="py-3 pe-4 text-end" style="font-size:0.8rem; color:#8D6E63; font-weight:600;">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($produk_terbaru as $produk): ?>
                    <tr>
                        <!-- Thumbnail + Nama Produk -->
                        <td class="ps-4">
                            <div class="d-flex align-items-center gap-3">
                                <?php if (!empty($produk['gambar']) && file_exists('../' . $produk['gambar'])): ?>
                                    <img src="../<?= htmlspecialchars($produk['gambar']) ?>"
                                         alt="<?= htmlspecialchars($produk['nama']) ?>"
                                         style="width:44px; height:44px; border-radius:10px; object-fit:cover;">
                                <?php else: ?>
                                    <!-- Placeholder kalau gambar gak ada -->
                                    <div style="width:44px; height:44px; border-radius:10px; background:#F5E6DC; display:flex; align-items:center; justify-content:center;">
                                        <i class="fa-solid fa-image text-muted" style="font-size:1.1rem;"></i>
                                    </div>
                                <?php endif; ?>
                                <span class="fw-semibold" style="font-size:0.875rem;">
                                    <?= htmlspecialchars($produk['nama']) ?>
                                </span>
                            </div>
                        </td>
                        <!-- Kategori -->
                        <td>
                            <span class="badge rounded-pill" style="background:#F5E6DC; color:#8D5B4C; font-weight:500; font-size:0.75rem;">
                                <?= htmlspecialchars($produk['nama_kategori'] ?? 'Tanpa Kategori') ?>
                            </span>
                        </td>
                        <!-- Harga -->
                        <td class="fw-semibold" style="color: #3E2723;">
                            Rp <?= number_format($produk['harga'], 0, ',', '.') ?>
                        </td>
                        <!-- Status badge -->
                        <td>
                            <?php if ($produk['status'] === 'aktif'): ?>
                                <span class="badge rounded-pill" style="background: #E8F5E9; color: #2E7D32; font-size:0.75rem;">
                                    <i class="fa-solid fa-circle me-1" style="font-size:0.5rem;"></i>Aktif
                                </span>
                            <?php else: ?>
                                <span class="badge rounded-pill" style="background: #FFEBEE; color: #C62828; font-size:0.75rem;">
                                    <i class="fa-solid fa-circle me-1" style="font-size:0.5rem;"></i>Nonaktif
                                </span>
                            <?php endif; ?>
                        </td>
                        <!-- Tombol aksi -->
                        <td class="pe-4 text-end">
                            <a href="edit_produk.php?id=<?= $produk['id'] ?>"
                               class="btn btn-sm rounded-3 me-1"
                               style="background:#FFF3E0; color:#E65100; border:none; font-size:0.78rem;">
                                <i class="fa-solid fa-pen me-1"></i>Edit
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php
// Ambil konten yang udah di-buffer, terus inject ke layout
$page_content = ob_get_clean();
require_once 'layout_admin.php';
?>
