<?php

require_once 'config/koneksi.php';
if (session_status() === PHP_SESSION_NONE) session_start();

$id_pesanan = intval($_GET['id'] ?? 0);
$url_wa     = $_GET['wa'] ?? '';

if ($id_pesanan <= 0) {
    header('Location: index.php');
    exit();
}

// Ambil data pesanan
$pesanan = null;
try {
    $stmt = $pdo->prepare(
        "SELECT p.*, pl.nama AS nama_pelanggan, pl.no_telp
         FROM pesanan p LEFT JOIN pelanggan pl ON p.id_pelanggan = pl.id
         WHERE p.id = ? LIMIT 1"
    );
    $stmt->execute([$id_pesanan]);
    $pesanan = $stmt->fetch();
} catch (PDOException $e) {}

require_once 'includes/header.php';
?>

<section class="py-5" style="background:#FAF6F0; min-height:80vh;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-6 col-md-8 text-center">

                <!-- Success Animation -->
                <div class="mb-4">
                    <div class="rounded-circle d-inline-flex align-items-center justify-content-center"
                         style="width:90px;height:90px;background:linear-gradient(135deg,#4CAF50,#2E7D32);">
                        <i class="fa-solid fa-circle-check fa-3x text-white"></i>
                    </div>
                </div>

                <h2 class="fw-bold mb-2" style="font-family:'Playfair Display',serif;">
                    Terima Kasih! 
                </h2>
                <p class="text-muted mb-4">
                    Bukti pembayaran kamu sudah kami terima. Admin Omah Uti akan segera memverifikasi dan memproses pesananmu.
                </p>

                <!-- Info Pesanan -->
                <div class="card border-0 shadow-sm rounded-4 p-4 mb-4 text-start">
                    <div class="row g-3">
                        <div class="col-6">
                            <small class="text-muted d-block">Kode Pesanan</small>
                            <span class="fw-bold" style="color:#8D5B4C;font-size:1.1rem;"><?= htmlspecialchars($pesanan["kode_unik"] ?? "#".$id_pesanan) ?></span>
                        </div>
                        <div class="col-6">
                            <small class="text-muted d-block">Status Pembayaran</small>
                            <span class="badge rounded-pill px-3 py-2" style="background:#FFF3E0;color:#E65100;">
                                <i class="fa-solid fa-clock me-1"></i> Menunggu Verifikasi
                            </span>
                        </div>
                        <div class="col-6">
                            <small class="text-muted d-block">Pelanggan</small>
                            <span class="fw-semibold"><?= htmlspecialchars($pesanan['nama_pelanggan'] ?? '-') ?></span>
                        </div>
                        <div class="col-6">
                            <small class="text-muted d-block">Total Pembayaran</small>
                            <span class="fw-bold">Rp <?= number_format($pesanan['total_belanja'] ?? 0, 0, ',', '.') ?></span>
                        </div>
                    </div>
                </div>

                <!-- Timeline Info -->
                <div class="card border-0 shadow-sm rounded-4 p-4 mb-4 text-start">
                    <h6 class="fw-bold mb-3"><i class="fa-solid fa-list-check me-2" style="color:#8D5B4C;"></i>Apa Selanjutnya?</h6>
                    <div class="d-flex gap-3 mb-3">
                        <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                             style="width:28px;height:28px;background:#E8F5E9;color:#2E7D32;font-size:0.75rem;font-weight:700;">✓</div>
                        <div>
                            <span class="fw-semibold d-block" style="font-size:0.875rem;">Bukti terkirim</span>
                            <small class="text-muted">Admin Omah Uti mendapat notifikasi WA</small>
                        </div>
                    </div>
                    <div class="d-flex gap-3 mb-3">
                        <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                             style="width:28px;height:28px;background:#FFF3E0;color:#E65100;font-size:0.75rem;font-weight:700;">2</div>
                        <div>
                            <span class="fw-semibold d-block" style="font-size:0.875rem;">Verifikasi admin</span>
                            <small class="text-muted">1–2 jam di jam kerja (08.00–17.00)</small>
                        </div>
                    </div>
                    <div class="d-flex gap-3">
                        <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                             style="width:28px;height:28px;background:#E3F2FD;color:#1565C0;font-size:0.75rem;font-weight:700;">3</div>
                        <div>
                            <span class="fw-semibold d-block" style="font-size:0.875rem;">Pesanan diproses & dikirim</span>
                            <small class="text-muted">Kamu dapat info via WhatsApp</small>
                        </div>
                    </div>
                </div>

                <!-- Tombol Aksi -->
                <div class="d-flex flex-column gap-3">
                    <!-- Tombol notif WA ke admin (auto-open dengan delay) -->
                    <?php if ($url_wa): ?>
                    <a href="<?= htmlspecialchars($url_wa) ?>" target="_blank" rel="noopener"
                       id="btn-wa-notif"
                       class="btn btn-lg fw-bold rounded-3"
                       style="background:#25D366;color:white;padding:14px;">
                        <i class="fa-brands fa-whatsapp me-2"></i> Kirim Notif ke Admin via WA
                    </a>
                    <?php endif; ?>

                    <a href="status_pesanan.php?kode=<?= urlencode($pesanan["kode_unik"] ?? $id_pesanan) ?>"
                       class="btn btn-lg fw-semibold rounded-3"
                       style="background:#8D5B4C;color:white;padding:14px;">
                        <i class="fa-solid fa-magnifying-glass me-2"></i> Pantau Status Pesanan
                    </a>

                    <a href="katalog.php" class="btn btn-lg btn-outline-secondary rounded-3" style="padding:14px;">
                        <i class="fa-solid fa-store me-2"></i> Lanjut Belanja
                    </a>
                </div>

                <p class="text-muted mt-4 small">
                    Simpan Kode Pesanan <strong><?= htmlspecialchars($pesanan["kode_unik"] ?? "#".$id_pesanan) ?></strong> untuk referensi.<br>
                    Ada pertanyaan? Chat WA kami kapan saja.
                </p>

            </div>
        </div>
    </div>
</section>

<script>
// Auto-click tombol WA setelah 1.5 detik - biar admin langsung dapat notif
// Tapi cuma auto-trigger kalau user belum klik manual
<?php if ($url_wa): ?>
setTimeout(() => {
    const btnWa = document.getElementById('btn-wa-notif');
    if (btnWa) {
        // Highlight tombol dulu biar user sadar ada aksi
        btnWa.style.transform = 'scale(1.03)';
        btnWa.style.boxShadow = '0 8px 24px rgba(37,211,102,0.35)';
    }
}, 1000);
<?php endif; ?>
</script>

<?php require_once 'includes/footer.php'; ?>
