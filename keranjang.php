<?php
require_once 'config/koneksi.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// Init keranjang di session kalau belum ada
if (!isset($_SESSION['keranjang'])) $_SESSION['keranjang'] = [];

// ===== HANDLER AKSI KERANJANG (AJAX + Form POST) =====
// Semua aksi dikirim via POST dengan field 'aksi'
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi       = $_POST['aksi'] ?? '';
    $id_produk  = intval($_POST['id_produk'] ?? 0);
    $is_ajax    = !empty($_SERVER['HTTP_X_REQUESTED_WITH']); // Cek apakah AJAX request

    if ($aksi === 'tambah' && $id_produk > 0) {
        // Ambil data produk dari DB - validasi harga dari server, bukan dari input user!
        try {
            $stmt = $pdo->prepare("SELECT id, nama, harga, gambar FROM produk WHERE id = ? AND status = 'aktif' LIMIT 1");
            $stmt->execute([$id_produk]);
            $produk = $stmt->fetch();

            if ($produk) {
                $key = 'p_' . $produk['id'];
                if (isset($_SESSION['keranjang'][$key])) {
                    // Produk udah ada, tambah qty-nya aja
                    $_SESSION['keranjang'][$key]['qty']++;
                } else {
                    // Produk baru, masukkan ke keranjang
                    $_SESSION['keranjang'][$key] = [
                        'id'     => $produk['id'],
                        'nama'   => $produk['nama'],
                        'harga'  => (float)$produk['harga'], // Harga dari DB
                        'gambar' => $produk['gambar'],
                        'qty'    => 1,
                    ];
                }
                $total_item = array_sum(array_column($_SESSION['keranjang'], 'qty'));
                if ($is_ajax) {
                    echo json_encode(['status' => 'ok', 'total_item' => $total_item, 'pesan' => $produk['nama'] . ' ditambahkan!']);
                    exit();
                }
            }
        } catch (PDOException $e) {
            if ($is_ajax) { echo json_encode(['status' => 'error', 'pesan' => 'Produk tidak ditemukan']); exit(); }
        }

    } elseif ($aksi === 'kurang' && $id_produk > 0) {
        $key = 'p_' . $id_produk;
        if (isset($_SESSION['keranjang'][$key])) {
            $_SESSION['keranjang'][$key]['qty']--;
            if ($_SESSION['keranjang'][$key]['qty'] <= 0) {
                unset($_SESSION['keranjang'][$key]);
            }
        }

    } elseif ($aksi === 'hapus' && $id_produk > 0) {
        unset($_SESSION['keranjang']['p_' . $id_produk]);

    } elseif ($aksi === 'kosongkan') {
        $_SESSION['keranjang'] = [];
    }

    // Kalau bukan AJAX, redirect balik ke halaman keranjang biar gak double-submit
    if (!$is_ajax) {
        header('Location: keranjang.php');
        exit();
    }
    exit();
}

// ===== HITUNG TOTAL =====
$keranjang   = $_SESSION['keranjang'];
$grand_total = 0;
foreach ($keranjang as $item) {
    $grand_total += $item['harga'] * $item['qty'];
}
$total_item = array_sum(array_column($keranjang, 'qty'));

require_once 'includes/header.php';
?>

<!-- Hero Section -->
<section class="py-5 text-center text-white" style="background: linear-gradient(rgba(62,39,35,0.85), rgba(141,91,76,0.9)), url('https://images.unsplash.com/photo-1546069901-ba9599a7e63c?q=80&w=1200') center/cover no-repeat;">
    <div class="container py-lg-4">
        <h1 class="display-4 font-serif fw-bold mb-2">Keranjang Belanja</h1>
        <p class="lead mb-0 text-warning" style="font-family:'Playfair Display',serif; font-style:italic;">
            <?= $total_item > 0 ? $total_item . ' item siap di-checkout!' : 'Keranjangmu masih kosong nih...' ?>
        </p>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <?php if (empty($keranjang)): ?>
        <!-- Empty State -->
        <div class="text-center py-5">
            <i class="fa-solid fa-cart-shopping fa-4x mb-4" style="color:#D7C4BA;"></i>
            <h4 class="fw-bold">Keranjangmu masih kosong!</h4>
            <p class="text-muted mb-4">Yuk, lihat-lihat produk Omah Uti dulu. Pasti ada yang bikin ngiler! 😋</p>
            <a href="katalog.php" class="btn btn-lg rounded-pill px-5 fw-bold" style="background:#8D5B4C; color:white;">
                <i class="fa-solid fa-store me-2"></i> Lihat Katalog
            </a>
        </div>

        <?php else: ?>
        <div class="row g-4">
            <!-- Daftar Item Keranjang -->
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                    <div class="card-header bg-white py-3 px-4 border-bottom">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="fw-bold mb-0">
                                <i class="fa-solid fa-cart-shopping me-2" style="color:#8D5B4C;"></i>
                                Daftar Pesanan <span class="badge rounded-pill ms-1" style="background:#8D5B4C; font-size:0.75rem;"><?= $total_item ?></span>
                            </h5>
                            <!-- Tombol kosongkan keranjang -->
                            <form method="POST" onsubmit="return confirm('Yakin mau kosongin keranjang? 😢')">
                                <input type="hidden" name="aksi" value="kosongkan">
                                <button type="submit" class="btn btn-sm rounded-pill" style="background:#FFEBEE; color:#C62828; border:none; font-size:0.78rem;">
                                    <i class="fa-solid fa-trash me-1"></i> Kosongkan
                                </button>
                            </form>
                        </div>
                    </div>

                    <?php foreach ($keranjang as $item): $subtotal = $item['harga'] * $item['qty']; ?>
                    <div class="cart-item d-flex align-items-center gap-3 p-4 border-bottom" id="item-<?= $item['id'] ?>">
                        <!-- Gambar Produk -->
                        <?php if (!empty($item['gambar']) && file_exists($item['gambar'])): ?>
                            <img src="<?= htmlspecialchars($item['gambar']) ?>"
                                 alt="<?= htmlspecialchars($item['nama']) ?>"
                                 style="width:70px; height:70px; border-radius:12px; object-fit:cover; flex-shrink:0;">
                        <?php else: ?>
                            <div style="width:70px; height:70px; border-radius:12px; background:#F5E6DC; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                                <i class="fa-solid fa-cookie-bite" style="color:#C8A99A; font-size:1.5rem;"></i>
                            </div>
                        <?php endif; ?>

                        <!-- Info Produk -->
                        <div class="flex-grow-1">
                            <h6 class="fw-bold mb-1" style="font-size:0.95rem;"><?= htmlspecialchars($item['nama']) ?></h6>
                            <p class="mb-0 text-muted" style="font-size:0.82rem;">Rp <?= number_format($item['harga'], 0, ',', '.') ?> / item</p>
                        </div>

                        <!-- Kontrol Qty -->
                        <div class="d-flex align-items-center gap-2">
                            <!-- Tombol kurang (form POST) -->
                            <form method="POST" class="m-0">
                                <input type="hidden" name="aksi" value="kurang">
                                <input type="hidden" name="id_produk" value="<?= $item['id'] ?>">
                                <button type="submit" class="btn btn-sm rounded-circle"
                                        style="width:32px; height:32px; padding:0; background:#F5E6DC; border:none; color:#8D5B4C; font-weight:bold;">
                                    −
                                </button>
                            </form>

                            <span class="fw-bold px-2" style="min-width:30px; text-align:center; font-size:1rem;">
                                <?= $item['qty'] ?>
                            </span>

                            <!-- Tombol tambah -->
                            <form method="POST" class="m-0">
                                <input type="hidden" name="aksi" value="tambah">
                                <input type="hidden" name="id_produk" value="<?= $item['id'] ?>">
                                <button type="submit" class="btn btn-sm rounded-circle"
                                        style="width:32px; height:32px; padding:0; background:#8D5B4C; border:none; color:white; font-weight:bold;">
                                    +
                                </button>
                            </form>
                        </div>

                        <!-- Subtotal -->
                        <div class="text-end" style="min-width:90px;">
                            <span class="fw-bold" style="color:#3E2723;">Rp <?= number_format($subtotal, 0, ',', '.') ?></span>
                        </div>

                        <!-- Hapus item -->
                        <form method="POST" class="m-0">
                            <input type="hidden" name="aksi" value="hapus">
                            <input type="hidden" name="id_produk" value="<?= $item['id'] ?>">
                            <button type="submit" class="btn btn-sm" style="background:none; border:none; color:#BFAA9E;" title="Hapus">
                                <i class="fa-solid fa-xmark fa-lg"></i>
                            </button>
                        </form>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Lanjut Belanja -->
                <div class="mt-3">
                    <a href="katalog.php" class="text-decoration-none" style="color:#8D5B4C; font-size:0.875rem;">
                        <i class="fa-solid fa-arrow-left me-1"></i> Lanjut Belanja
                    </a>
                </div>
            </div>

            <!-- Ringkasan Order -->
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm rounded-4 p-4 sticky-top" style="top:20px;">
                    <h5 class="fw-bold mb-4">Ringkasan Pesanan</h5>

                    <!-- Detail harga per item -->
                    <?php foreach ($keranjang as $item): ?>
                    <div class="d-flex justify-content-between mb-2" style="font-size:0.85rem;">
                        <span class="text-muted"><?= htmlspecialchars($item['nama']) ?> ×<?= $item['qty'] ?></span>
                        <span>Rp <?= number_format($item['harga'] * $item['qty'], 0, ',', '.') ?></span>
                    </div>
                    <?php endforeach; ?>

                    <hr>
                    <div class="d-flex justify-content-between fw-bold mb-4">
                        <span>Total</span>
                        <span style="color:#8D5B4C; font-size:1.1rem;">Rp <?= number_format($grand_total, 0, ',', '.') ?></span>
                    </div>

                    <a href="checkout.php" class="btn btn-lg w-100 fw-bold rounded-3"
                       style="background: linear-gradient(135deg, #8D5B4C, #5D3A2E); color:white; padding:14px;">
                        <i class="fa-solid fa-lock me-2"></i> Lanjut Checkout
                    </a>

                    <!-- Trust badge -->
                    <div class="text-center mt-3">
                        <small class="text-muted">
                            <i class="fa-solid fa-shield-halved me-1" style="color:#8D5B4C;"></i>
                            Transaksi aman & terpercaya
                        </small>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
