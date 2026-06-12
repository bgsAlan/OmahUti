<?php

/**
 * View Checkout - Omah Uti
 */
require_once 'config/koneksi.php';
if (session_status() === PHP_SESSION_NONE) session_start();

// Cek keranjang kosong
if (empty($_SESSION['keranjang'])) {
    header('Location: katalog.php?msg=empty_cart');
    exit();
}

// Tarik data keranjang buat nampilin ringkasan
$keranjang   = $_SESSION['keranjang'];
$grand_total = array_sum(array_map(fn($i) => $i['harga'] * $i['qty'], $keranjang));
$total_item  = array_sum(array_column($keranjang, 'qty'));

// Tangkap pesan error dari checkout_process.php (kalau ada)
$pesan_error = $_SESSION['pesan_error'] ?? '';
$old_input   = $_SESSION['old_input'] ?? [];

// Langsung hapus session error biar gak muncul terus pas direfresh (Flash Message)
unset($_SESSION['pesan_error'], $_SESSION['old_input']);

require_once 'includes/header.php';
?>

<section class="py-4 text-center text-white"
    style="background:linear-gradient(135deg,#2C1810,#8D5B4C); padding-top:3rem!important; padding-bottom:3rem!important;">
    <div class="container">
        <h2 class="fw-bold mb-1" style="font-family:'Playfair Display',serif;">Checkout Pesanan</h2>
        <p class="mb-0 opacity-75 small">Selangkah lagi, pesananmu segera dikirim!</p>
    </div>
</section>

<section class="py-4 py-lg-5" style="background:#FAF6F0;">
    <div class="container">

        <?php if ($pesan_error): ?>
            <div class="alert alert-danger alert-dismissible fade show rounded-3 mb-4 shadow-sm">
                <?= $pesan_error ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="d-flex justify-content-center align-items-center gap-2 mb-4">
            <?php
            $steps = ['Data Diri', 'Bayar QRIS', 'Selesai'];
            foreach ($steps as $i => $s):
                $active = $i === 0;
            ?>
                <?php if ($i > 0): ?><div style="width:32px;height:2px;background:#D7C4BA;"></div><?php endif; ?>
                <div class="d-flex align-items-center gap-1 gap-sm-2">
                    <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold"
                        style="width:28px;height:28px;min-width:28px;font-size:0.8rem;
                            background:<?= $active ? '#8D5B4C' : '#D7C4BA' ?>;
                            color:<?= $active ? 'white' : '#8D6E63' ?>;">
                        <?= $i + 1 ?>
                    </div>
                    <span style="font-size:0.78rem;font-weight:<?= $active ? '600' : '400' ?>;color:<?= $active ? '#8D5B4C' : '#BFAA9E' ?>;">
                        <?= $s ?>
                    </span>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="row g-4 justify-content-center">

            <div class="col-12 col-lg-7">
                <div class="card border-0 shadow-sm rounded-4 p-3 p-sm-4">
                    <h5 class="fw-bold mb-4"><i class="fa-solid fa-user me-2" style="color:#8D5B4C;"></i>Data Pengiriman</h5>

                    <form action="/omahuti/controllers/checkout_controller.php" method="POST" novalidate>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" name="nama_pelanggan" class="form-control rounded-3"
                                placeholder="Nama lengkap penerima" required
                                value="<?= htmlspecialchars($old_input['nama_pelanggan'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Nomor WhatsApp <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fa-brands fa-whatsapp text-success"></i></span>
                                <input type="tel" name="no_telp_pelanggan" class="form-control"
                                    placeholder="Contoh: 081234567890" required
                                    value="<?= htmlspecialchars($old_input['no_telp_pelanggan'] ?? '') ?>">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Alamat Lengkap <span class="text-danger">*</span></label>
                            <textarea name="alamat_pelanggan" class="form-control rounded-3" rows="3"
                                placeholder="Jalan, No. Rumah, RT/RW, Kelurahan, Kota..." required><?= htmlspecialchars($old_input['alamat_pelanggan'] ?? '') ?></textarea>
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-semibold">Catatan <span class="text-muted fw-normal">(opsional)</span></label>
                            <textarea name="catatan" class="form-control rounded-3" rows="2"
                                placeholder="Contoh: tolong dikemas rapi ya..."><?= htmlspecialchars($old_input['catatan'] ?? '') ?></textarea>
                        </div>
                        <button type="submit" class="btn btn-lg w-100 fw-bold rounded-3"
                            style="background:linear-gradient(135deg,#8D5B4C,#5D3A2E);color:white;padding:13px;">
                            <i class="fa-solid fa-lock me-2"></i>Lanjut ke Pembayaran QRIS
                        </button>
                    </form>
                </div>
            </div>

            <div class="col-12 col-lg-4">
                <div class="card border-0 shadow-sm rounded-4 p-3 p-sm-4">
                    <h6 class="fw-bold mb-3"><i class="fa-solid fa-receipt me-2" style="color:#8D5B4C;"></i>Ringkasan Pesanan</h6>
                    <?php foreach ($keranjang as $item): ?>
                        <div class="d-flex justify-content-between align-items-start mb-2 pb-2 border-bottom">
                            <div style="max-width:65%;">
                                <span class="fw-semibold" style="font-size:0.85rem;"><?= htmlspecialchars($item['nama']) ?></span>
                                <small class="d-block text-muted">×<?= $item['qty'] ?> @ Rp <?= number_format($item['harga'], 0, ',', '.') ?></small>
                            </div>
                            <span class="fw-semibold" style="font-size:0.85rem;">Rp <?= number_format($item['harga'] * $item['qty'], 0, ',', '.') ?></span>
                        </div>
                    <?php endforeach; ?>
                    <div class="d-flex justify-content-between fw-bold pt-2">
                        <span>Total</span>
                        <span style="color:#8D5B4C;">Rp <?= number_format($grand_total, 0, ',', '.') ?></span>
                    </div>
                    <div class="mt-3 p-2 rounded-3 text-center" style="background:#F5E6DC;">
                        <small class="fw-semibold" style="color:#5D3A2E;"><i class="fa-solid fa-qrcode me-1"></i>Pembayaran via QRIS</small>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>