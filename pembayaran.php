<?php

/**
 * View Halaman Pembayaran QRIS - Omah Uti
 */

require_once 'config/koneksi.php';
if (session_status() === PHP_SESSION_NONE) session_start();

$id_pesanan = intval($_GET['id'] ?? 0);
if ($id_pesanan <= 0) {
    header('Location: index.php');
    exit();
}

// Tarik data pesanan
$pesanan = null;
try {
    $stmt = $pdo->prepare(
        "SELECT p.*, pl.nama AS nama_pelanggan, pl.no_telp, pl.alamat
         FROM pesanan p LEFT JOIN pelanggan pl ON p.id_pelanggan = pl.id
         WHERE p.id = ? LIMIT 1"
    );
    $stmt->execute([$id_pesanan]);
    $pesanan = $stmt->fetch();
} catch (PDOException $e) {
}

if (!$pesanan) {
    header('Location: index.php');
    exit();
}

$status_bayar = $pesanan['status_pembayaran'] ?? 'menunggu_bukti';
if (!in_array($status_bayar, ['menunggu_bukti', 'bukti_dikirim'])) {
    header('Location: status_pesanan.php?kode=' . urlencode($pesanan['kode_unik'] ?? $id_pesanan));
    exit();
}

// Tarik detail pesanan
$detail_pesanan = [];
try {
    $s = $pdo->prepare("SELECT dp.qty, dp.subtotal, pr.nama AS nama_produk FROM detail_pesanan dp LEFT JOIN produk pr ON dp.id_produk = pr.id WHERE dp.id_pesanan = ?");
    $s->execute([$id_pesanan]);
    $detail_pesanan = $s->fetchAll();
} catch (PDOException $e) {
}

// Tarik setting web (No admin & Foto QRIS)
$web_settings = [];
try {
    $web_settings = $pdo->query("SELECT * FROM pengaturan_web LIMIT 1")->fetch() ?: [];
} catch (PDOException $e) {
}
$no_wa_admin = preg_replace('/[^0-9]/', '', $web_settings['no_telp_admin'] ?? '');
$gambar_qris = $web_settings['no_qris'] ?? '';

// Tangkap Flash Message (Error/Sukses) dari pembayaran_process.php
$pesan      = $_SESSION['pesan'] ?? '';
$status_msg = $_SESSION['status_msg'] ?? '';
unset($_SESSION['pesan'], $_SESSION['status_msg']);

require_once 'includes/header.php';
?>

<section class="py-3 py-md-4 text-center text-white" style="background:linear-gradient(135deg,#2C1810,#8D5B4C);">
    <div class="container">
        <h2 class="fw-bold mb-1" style="font-family:'Playfair Display',serif; font-size:clamp(1.3rem,4vw,2rem);">Selesaikan Pembayaran</h2>
        <p class="mb-1 opacity-75 small">Kode Pesanan: <strong><?= htmlspecialchars($pesanan['kode_unik'] ?? '#' . $id_pesanan) ?></strong></p>
    </div>
</section>

<section class="py-4 py-lg-5" style="background:#FAF6F0;">
    <div class="container">

        <?php if ($pesan): ?>
            <div class="alert alert-<?= $status_msg ?> alert-dismissible fade show rounded-3 mb-4 shadow-sm">
                <?= htmlspecialchars($pesan) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="d-flex justify-content-center align-items-center gap-2 mb-4">
            <div class="d-flex align-items-center gap-1">
                <div class="rounded-circle d-flex align-items-center justify-content-center"
                    style="width:28px;height:28px;min-width:28px;background:#4CAF50;color:white;font-size:0.7rem;">
                    <i class="fa-solid fa-check"></i>
                </div>
                <span style="font-size:0.78rem;color:#4CAF50;font-weight:600;">Data Diri</span>
            </div>
            <div style="width:28px;height:2px;background:#8D5B4C;"></div>
            <div class="d-flex align-items-center gap-1">
                <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold"
                    style="width:28px;height:28px;min-width:28px;background:#8D5B4C;color:white;font-size:0.8rem;">2</div>
                <span style="font-size:0.78rem;color:#8D5B4C;font-weight:600;">Bayar QRIS</span>
            </div>
            <div style="width:28px;height:2px;background:#D7C4BA;"></div>
            <div class="d-flex align-items-center gap-1">
                <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold"
                    style="width:28px;height:28px;min-width:28px;background:#D7C4BA;color:#8D6E63;font-size:0.8rem;">3</div>
                <span style="font-size:0.78rem;color:#BFAA9E;">Selesai</span>
            </div>
        </div>

        <?php if ($status_bayar === 'bukti_dikirim'): ?>
            <div class="text-center mb-4">
                <div class="card border-0 shadow-sm rounded-4 p-4 p-sm-5 mx-auto" style="max-width:460px;">
                    <div class="rounded-circle d-inline-flex align-items-center justify-content-center mx-auto mb-3"
                        style="width:68px;height:68px;background:#E8F5E9;">
                        <i class="fa-solid fa-clock-rotate-left fa-2x" style="color:#2E7D32;"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Bukti Sudah Diterima!</h5>
                    <p class="text-muted small mb-3">Admin Omah Uti sedang memverifikasi. Biasanya 1–2 jam di jam kerja.</p>
                    <div class="p-2 rounded-3 mb-3" style="background:#F5E6DC;">
                        <span class="fw-semibold small" style="color:#5D3A2E;">
                            Kode: <?= htmlspecialchars($pesanan['kode_unik'] ?? '#' . $id_pesanan) ?>
                        </span>
                    </div>
                    <a href="status_pesanan.php?kode=<?= urlencode($pesanan['kode_unik'] ?? $id_pesanan) ?>"
                        class="btn rounded-3 fw-semibold" style="background:#8D5B4C;color:white;">
                        <i class="fa-solid fa-magnifying-glass me-2"></i>Cek Status
                    </a>
                </div>
            </div>

        <?php else: ?>

            <div class="row g-4 justify-content-center">

                <div class="col-12 col-md-10 col-lg-5">

                    <div class="card border-0 shadow-sm rounded-4 p-3 p-sm-4 mb-4">
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold flex-shrink-0"
                                style="width:26px;height:26px;background:#8D5B4C;color:white;font-size:0.78rem;">1</div>
                            <h6 class="fw-bold mb-0">Scan QR Code QRIS</h6>
                        </div>
                        <?php if (!empty($gambar_qris) && file_exists($gambar_qris)): ?>
                            <div class="text-center">
                                <img src="<?= htmlspecialchars($gambar_qris) ?>" alt="QRIS"
                                    class="img-fluid rounded-3 shadow-sm" style="max-width:220px;">
                            </div>
                        <?php else: ?>
                            <div class="text-center p-4 rounded-3" style="background:#F5E6DC;border:2px dashed #C8A99A;">
                                <i class="fa-solid fa-qrcode fa-3x mb-2" style="color:#8D5B4C;"></i>
                                <p class="small fw-semibold mb-1" style="color:#5D3A2E;">QRIS belum diset admin</p>
                                <small class="text-muted">Hubungi via WA untuk info pembayaran.</small>
                            </div>
                        <?php endif; ?>
                        <div class="mt-3 p-2 rounded-3 text-center" style="background:#FFF9C4;">
                            <small class="fw-semibold" style="color:#F57F17;">
                                <i class="fa-solid fa-triangle-exclamation me-1"></i>Transfer tepat:
                            </small>
                            <div class="fw-bold" style="font-size:1.15rem;color:#E65100;">
                                Rp <?= number_format($pesanan['total_belanja'], 0, ',', '.') ?>
                            </div>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm rounded-4 p-3 p-sm-4">
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold flex-shrink-0"
                                style="width:26px;height:26px;background:#8D5B4C;color:white;font-size:0.78rem;">2</div>
                            <h6 class="fw-bold mb-0">Upload Bukti Pembayaran</h6>
                        </div>

                        <form action="controllers/pembayaran_controller.php" method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="id" value="<?= $id_pesanan ?>">
                            <input type="hidden" name="aksi" value="upload_bukti">

                            <div id="upload-area"
                                style="border:2px dashed #D7C4BA;border-radius:12px;padding:20px;text-align:center;
                                    cursor:pointer;background:#FAF6F0;transition:border-color 0.2s;"
                                onclick="document.getElementById('bukti_input').click()"
                                ondragover="event.preventDefault();this.style.borderColor='#8D5B4C';"
                                ondragleave="this.style.borderColor='#D7C4BA';"
                                ondrop="handleDrop(event)">
                                <div id="upload-ph">
                                    <i class="fa-solid fa-cloud-arrow-up fa-2x mb-2" style="color:#C8A99A;"></i>
                                    <p class="mb-1 fw-semibold small" style="color:#8D6E63;">Klik atau drag screenshot</p>
                                    <small class="text-muted">JPG/PNG/WEBP • Maks 3MB</small>
                                </div>
                                <img id="bukti-preview" src="" style="display:none;max-height:140px;border-radius:8px;object-fit:contain;margin:auto;">
                            </div>
                            <input type="file" id="bukti_input" name="bukti_pembayaran"
                                accept="image/jpeg,image/png,image/webp" class="d-none"
                                onchange="previewBukti(this)">
                            <button type="submit" class="btn w-100 fw-bold rounded-3 mt-3"
                                style="background:linear-gradient(135deg,#8D5B4C,#5D3A2E);color:white;padding:12px;">
                                <i class="fa-solid fa-paper-plane me-2"></i>Kirim Bukti
                            </button>
                        </form>
                        <small class="d-block text-center text-muted mt-2">Admin dapat notifikasi WA otomatis setelah upload 📱</small>
                    </div>
                </div>

                <div class="col-12 col-md-10 col-lg-4">
                    <div class="card border-0 shadow-sm rounded-4 p-3 p-sm-4 position-lg-sticky" style="top:20px;">
                        <h6 class="fw-bold mb-3"><i class="fa-solid fa-receipt me-2" style="color:#8D5B4C;"></i>Ringkasan</h6>
                        <div class="mb-2">
                            <small class="text-muted">Kode Pesanan</small>
                            <div class="fw-bold" style="color:#8D5B4C;font-size:0.95rem;">
                                <?= htmlspecialchars($pesanan['kode_unik'] ?? '#' . $id_pesanan) ?>
                            </div>
                        </div>
                        <div class="mb-3">
                            <small class="text-muted">Pelanggan</small>
                            <div class="fw-semibold small"><?= htmlspecialchars($pesanan['nama_pelanggan'] ?? '-') ?></div>
                        </div>
                        <hr class="my-2">
                        <?php foreach ($detail_pesanan as $d): ?>
                            <div class="d-flex justify-content-between mb-2" style="font-size:0.82rem;">
                                <span class="text-muted"><?= htmlspecialchars($d['nama_produk']) ?> ×<?= $d['qty'] ?></span>
                                <span>Rp <?= number_format($d['subtotal'], 0, ',', '.') ?></span>
                            </div>
                        <?php endforeach; ?>
                        <hr class="my-2">
                        <div class="d-flex justify-content-between fw-bold">
                            <span>Total</span>
                            <span style="color:#8D5B4C;">Rp <?= number_format($pesanan['total_belanja'], 0, ',', '.') ?></span>
                        </div>
                        <a href="https://wa.me/<?= $no_wa_admin ?>?text=<?= urlencode('Halo Omah Uti, ada pertanyaan soal pesanan ' . ($pesanan['kode_unik'] ?? '#' . $id_pesanan)) ?>"
                            target="_blank" class="btn btn-sm w-100 rounded-3 mt-3 fw-semibold"
                            style="background:#25D366;color:white;padding:9px;">
                            <i class="fa-brands fa-whatsapp me-2"></i>Ada Kendala? Chat WA
                        </a>
                    </div>
                </div>

            </div>
        <?php endif; ?>

    </div>
</section>

<script>
    function previewBukti(input) {
        if (input.files && input.files[0]) {
            if (input.files[0].size > 3 * 1024 * 1024) {
                alert('Maks 3MB ngab!');
                input.value = '';
                return;
            }
            const r = new FileReader();
            r.onload = e => {
                document.getElementById('bukti-preview').src = e.target.result;
                document.getElementById('bukti-preview').style.display = 'block';
                document.getElementById('upload-ph').style.display = 'none';
            };
            r.readAsDataURL(input.files[0]);
        }
    }

    function handleDrop(e) {
        e.preventDefault();
        const input = document.getElementById('bukti_input');
        if (e.dataTransfer.files.length) {
            input.files = e.dataTransfer.files;
            previewBukti(input);
        }
        e.currentTarget.style.borderColor = '#D7C4BA';
    }
</script>

<?php require_once 'includes/footer.php'; ?>