<?php
/**
 * Status Pesanan - Omah Uti
 * Bisa cek via kode_unik (OU-YYYYMMDD-XXXXX) atau ID numerik
 */

require_once 'config/koneksi.php';
if (session_status() === PHP_SESSION_NONE) session_start();

// Support ?kode=OU-xxx atau ?id=123
$kode_input = trim($_GET['kode'] ?? $_POST['kode_cari'] ?? '');
$id_input   = intval($_GET['id'] ?? 0);

$pesanan   = null;
$detail    = [];
$not_found = false;

if ($kode_input !== '' || $id_input > 0) {
    try {
        if ($kode_input !== '') {
            // Bisa diisi kode_unik ATAU ID numerik di field yang sama
            $stmt = $pdo->prepare(
                "SELECT p.*, pl.nama AS nama_pelanggan, pl.no_telp, pl.alamat
                 FROM pesanan p LEFT JOIN pelanggan pl ON p.id_pelanggan = pl.id
                 WHERE p.kode_unik = ? OR p.id = ?
                 LIMIT 1"
            );
            $stmt->execute([$kode_input, intval($kode_input)]);
        } else {
            $stmt = $pdo->prepare(
                "SELECT p.*, pl.nama AS nama_pelanggan, pl.no_telp, pl.alamat
                 FROM pesanan p LEFT JOIN pelanggan pl ON p.id_pelanggan = pl.id
                 WHERE p.id = ? LIMIT 1"
            );
            $stmt->execute([$id_input]);
        }
        $pesanan = $stmt->fetch();

        if ($pesanan) {
            $s2 = $pdo->prepare(
                "SELECT dp.qty, dp.subtotal, pr.nama AS nama_produk
                 FROM detail_pesanan dp LEFT JOIN produk pr ON dp.id_produk = pr.id
                 WHERE dp.id_pesanan = ?"
            );
            $s2->execute([$pesanan['id']]);
            $detail = $s2->fetchAll();
        } else {
            $not_found = true;
        }
    } catch (PDOException $e) {
        $not_found = true;
    }
}

$status_config = [
    'menunggu' => ['label'=>'Menunggu Konfirmasi','color'=>'#E65100','bg'=>'#FFF3E0','icon'=>'fa-hourglass-half','desc'=>'Pesananmu sudah masuk! Admin akan segera mengkonfirmasi.'],
    'diproses' => ['label'=>'Sedang Diproses','color'=>'#1565C0','bg'=>'#E3F2FD','icon'=>'fa-kitchen-set','desc'=>'Pesananmu sedang disiapkan dapur Omah Uti. 🍳'],
    'dikirim'  => ['label'=>'Sedang Dikirim','color'=>'#4527A0','bg'=>'#EDE7F6','icon'=>'fa-motorcycle','desc'=>'Pesananmu dalam perjalanan ke alamatmu! 🛵'],
    'selesai'  => ['label'=>'Selesai','color'=>'#2E7D32','bg'=>'#E8F5E9','icon'=>'fa-circle-check','desc'=>'Pesanan telah diterima. Selamat menikmati! 😋'],
    'batal'    => ['label'=>'Dibatalkan','color'=>'#C62828','bg'=>'#FFEBEE','icon'=>'fa-circle-xmark','desc'=>'Pesanan ini dibatalkan.'],
];
$bayar_config = [
    'menunggu_bukti' => ['label'=>'Menunggu Bukti','color'=>'#E65100','bg'=>'#FFF3E0'],
    'bukti_dikirim'  => ['label'=>'Menunggu Verifikasi','color'=>'#1565C0','bg'=>'#E3F2FD'],
    'lunas'          => ['label'=>'Lunas ✓','color'=>'#2E7D32','bg'=>'#E8F5E9'],
    'gagal'          => ['label'=>'Gagal','color'=>'#C62828','bg'=>'#FFEBEE'],
];
$timeline_steps  = ['menunggu','diproses','dikirim','selesai'];
$status_pesanan  = $pesanan['status_pesanan'] ?? 'menunggu';
$status_bayar    = $pesanan['status_pembayaran'] ?? 'menunggu_bukti';
$current_step    = array_search($status_pesanan, $timeline_steps);

require_once 'includes/header.php';
?>

<section class="py-3 py-md-4 text-center text-white" style="background:linear-gradient(135deg,#2C1810,#8D5B4C);">
    <div class="container">
        <h2 class="fw-bold mb-1" style="font-family:'Playfair Display',serif; font-size:clamp(1.3rem,4vw,2rem);">Lacak Pesanan</h2>
        <p class="mb-0 opacity-75 small">Pantau status pesananmu kapan saja</p>
    </div>
</section>

<section class="py-4 py-lg-5" style="background:#FAF6F0; min-height:65vh;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12 col-md-10 col-lg-7">

                <!-- Form Cek Pesanan -->
                <div class="card border-0 shadow-sm rounded-4 p-3 p-sm-4 mb-4">
                    <h6 class="fw-bold mb-3"><i class="fa-solid fa-magnifying-glass me-2" style="color:#8D5B4C;"></i>Cek Status Pesanan</h6>
                    <form method="GET" action="status_pesanan.php" class="d-flex gap-2">
                        <input type="text" name="kode" class="form-control rounded-3"
                               placeholder="Kode pesanan (contoh: OU-20260610-A3F7K)"
                               value="<?= htmlspecialchars($kode_input) ?>" required>
                        <button type="submit" class="btn fw-semibold rounded-3 px-3 px-sm-4 flex-shrink-0"
                                style="background:#8D5B4C;color:white;white-space:nowrap;">
                            <span class="d-none d-sm-inline">Lacak</span>
                            <i class="fa-solid fa-search d-sm-none"></i>
                        </button>
                    </form>
                    <small class="text-muted mt-2 d-block">
                        <i class="fa-solid fa-circle-info me-1"></i>
                        Kode pesanan dikirim ke WhatsApp kamu setelah checkout. Contoh format: <code>OU-20260610-A3F7K</code>
                    </small>
                </div>

                <?php if ($not_found && ($kode_input || $id_input > 0)): ?>
                <div class="card border-0 shadow-sm rounded-4 p-4 p-sm-5 text-center">
                    <i class="fa-solid fa-box-open fa-3x mb-3" style="color:#D7C4BA;"></i>
                    <h5 class="fw-bold">Pesanan tidak ditemukan!</h5>
                    <p class="text-muted small">Pastikan kode pesanan yang kamu masukkan sudah benar.<br>
                    Kode tersedia di halaman konfirmasi setelah checkout.</p>
                </div>

                <?php elseif ($pesanan): ?>
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">

                    <!-- Header Card -->
                    <?php $sc = $status_config[$status_pesanan] ?? $status_config['menunggu']; ?>
                    <div class="p-3 p-sm-4" style="background:linear-gradient(135deg,#2C1810,#5D3A2E);">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div>
                                <small class="text-white opacity-75" style="font-size:0.75rem;">Kode Pesanan</small>
                                <h5 class="text-white fw-bold mb-0" style="font-size:clamp(0.95rem,3vw,1.2rem); word-break:break-all;">
                                    <?= htmlspecialchars($pesanan['kode_unik'] ?? '#'.$pesanan['id']) ?>
                                </h5>
                            </div>
                            <span class="badge rounded-pill flex-shrink-0"
                                  style="background:<?= $sc['bg'] ?>;color:<?= $sc['color'] ?>;font-size:0.72rem;padding:6px 10px;white-space:nowrap;">
                                <i class="fa-solid <?= $sc['icon'] ?> me-1"></i><?= $sc['label'] ?>
                            </span>
                        </div>
                        <p class="text-white mb-0 mt-2" style="opacity:0.7;font-size:0.82rem;"><?= $sc['desc'] ?></p>
                    </div>

                    <div class="p-3 p-sm-4">

                        <!-- Timeline Progress -->
                        <?php if ($status_pesanan !== 'batal'): ?>
                        <div class="mb-4 px-1">
                            <div class="d-flex align-items-start justify-content-between position-relative">
                                <div style="position:absolute;top:13px;left:14px;right:14px;height:3px;background:#EDE0D7;z-index:0;"></div>
                                <?php
                                $pct = $current_step !== false ? ($current_step / (count($timeline_steps)-1))*100 : 0;
                                ?>
                                <div style="position:absolute;top:13px;left:14px;height:3px;background:#8D5B4C;z-index:1;width:<?= $pct ?>%;"></div>
                                <?php foreach ($timeline_steps as $i => $step):
                                    $done   = $current_step !== false && $i <= $current_step;
                                    $active = $current_step !== false && $i == $current_step;
                                ?>
                                <div class="text-center position-relative flex-fill" style="z-index:2;">
                                    <div class="rounded-circle mx-auto mb-1 d-flex align-items-center justify-content-center"
                                         style="width:27px;height:27px;
                                                background:<?= $done?'#8D5B4C':'#EDE0D7' ?>;
                                                color:<?= $done?'white':'#BFAA9E' ?>;
                                                font-size:0.7rem;
                                                border:<?= $active?'3px solid #F4C67F':'none' ?>;">
                                        <?= ($done && !$active) ? '<i class="fa-solid fa-check" style="font-size:0.6rem;"></i>' : ($i+1) ?>
                                    </div>
                                    <div style="font-size:0.62rem;color:<?= $done?'#8D5B4C':'#BFAA9E' ?>;font-weight:<?= $active?'700':'500' ?>;line-height:1.2;">
                                        <?= $status_config[$step]['label'] ?>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Info Pembayaran -->
                        <?php $bc = $bayar_config[$status_bayar] ?? $bayar_config['menunggu_bukti']; ?>
                        <div class="d-flex justify-content-between align-items-center p-2 p-sm-3 rounded-3 mb-3"
                             style="background:<?= $bc['bg'] ?>;">
                            <span style="font-size:0.82rem;color:<?= $bc['color'] ?>;">
                                <i class="fa-solid fa-credit-card me-2"></i>Pembayaran QRIS
                            </span>
                            <span class="badge rounded-pill" style="background:<?= $bc['color'] ?>;color:white;font-size:0.72rem;">
                                <?= $bc['label'] ?>
                            </span>
                        </div>

                        <!-- Info Pelanggan & Tanggal -->
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <small class="text-muted d-block" style="font-size:0.75rem;">Pelanggan</small>
                                <span class="fw-semibold" style="font-size:0.875rem;"><?= htmlspecialchars($pesanan['nama_pelanggan'] ?? '-') ?></span>
                            </div>
                            <div class="col-6">
                                <small class="text-muted d-block" style="font-size:0.75rem;">Tanggal Pesan</small>
                                <span class="fw-semibold" style="font-size:0.875rem;">
                                    <?= $pesanan['tanggal_pesan'] ? date('d M Y', strtotime($pesanan['tanggal_pesan'])) : '-' ?>
                                </span>
                            </div>
                            <?php if (!empty($pesanan['alamat'])): ?>
                            <div class="col-12">
                                <small class="text-muted d-block" style="font-size:0.75rem;">Alamat</small>
                                <span style="font-size:0.875rem;"><?= htmlspecialchars($pesanan['alamat']) ?></span>
                            </div>
                            <?php endif; ?>
                        </div>

                        <!-- Detail Item -->
                        <h6 class="fw-bold mb-2" style="font-size:0.875rem;"><i class="fa-solid fa-box me-2" style="color:#8D5B4C;"></i>Detail Produk</h6>
                        <?php foreach ($detail as $d): ?>
                        <div class="d-flex justify-content-between mb-2 pb-2 border-bottom" style="font-size:0.82rem;">
                            <span><?= htmlspecialchars($d['nama_produk'] ?? '-') ?> ×<?= $d['qty'] ?></span>
                            <span class="fw-semibold">Rp <?= number_format($d['subtotal'],0,',','.') ?></span>
                        </div>
                        <?php endforeach; ?>
                        <div class="d-flex justify-content-between fw-bold mt-2">
                            <span>Total</span>
                            <span style="color:#8D5B4C;">Rp <?= number_format($pesanan['total_belanja'],0,',','.') ?></span>
                        </div>

                        <!-- CTA kalau belum upload bukti -->
                        <?php if ($status_bayar === 'menunggu_bukti'): ?>
                        <div class="mt-4">
                            <a href="pembayaran.php?id=<?= $pesanan['id'] ?>"
                               class="btn w-100 fw-bold rounded-3"
                               style="background:linear-gradient(135deg,#8D5B4C,#5D3A2E);color:white;padding:12px;">
                                <i class="fa-solid fa-qrcode me-2"></i>Upload Bukti Pembayaran
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>

            </div>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
