<?php

require_once '../config/koneksi.php';
ob_start();
$page_title = 'Pengaturan Toko';

// Ambil settings saat ini
$settings = [];
try {
    $s = $pdo->query("SELECT * FROM pengaturan_web LIMIT 1")->fetch();
    if ($s) $settings = $s;
} catch (PDOException $e) {}

$pesan = '';
$status_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_usaha     = trim($_POST['nama_usaha'] ?? '');
    $deskripsi      = trim($_POST['deskripsi'] ?? '');
    $alamat         = trim($_POST['alamat'] ?? '');
    $no_telp_admin  = preg_replace('/[^0-9]/', '', trim($_POST['no_telp_admin'] ?? ''));
    $link_ig        = trim($_POST['link_instagram'] ?? '');

    // Update gambar QRIS kalau ada file baru
    $path_qris_baru = $settings['no_qris'] ?? '';
    if (isset($_FILES['gambar_qris']) && $_FILES['gambar_qris']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['gambar_qris']['error'] === UPLOAD_ERR_OK) {
            $ext  = strtolower(pathinfo($_FILES['gambar_qris']['name'], PATHINFO_EXTENSION));
            $mime = finfo_file(finfo_open(FILEINFO_MIME_TYPE), $_FILES['gambar_qris']['tmp_name']);
            if (in_array($ext, ['jpg','jpeg','png','webp']) && in_array($mime, ['image/jpeg','image/png','image/webp'])) {
                $dir = '../assets/uploads/';
                if (!is_dir($dir)) mkdir($dir, 0755, true);
                $nama_file = 'qris_omahuti.' . $ext;
                $path_full = $dir . $nama_file;
                if (move_uploaded_file($_FILES['gambar_qris']['tmp_name'], $path_full)) {
                    $path_qris_baru = 'assets/uploads/' . $nama_file;
                } else {
                    $pesan = 'Gagal upload gambar QRIS.'; $status_msg = 'danger';
                }
            } else {
                $pesan = 'Format gambar tidak valid.'; $status_msg = 'danger';
            }
        }
    }

    if (empty($pesan)) {
        try {
            if (empty($settings)) {
                // Insert baru
                $pdo->prepare("INSERT INTO pengaturan_web (nama_usaha, deskripsi, alamat, no_telp_admin, link_instagram, no_qris) VALUES (?,?,?,?,?,?)")
                    ->execute([$nama_usaha, $deskripsi, $alamat, $no_telp_admin, $link_ig, $path_qris_baru]);
            } else {
                // Update existing
                $pdo->prepare("UPDATE pengaturan_web SET nama_usaha=?, deskripsi=?, alamat=?, no_telp_admin=?, link_instagram=?, no_qris=? WHERE id=1")
                    ->execute([$nama_usaha, $deskripsi, $alamat, $no_telp_admin, $link_ig, $path_qris_baru]);
            }
            // Refresh settings
            $settings = $pdo->query("SELECT * FROM pengaturan_web LIMIT 1")->fetch();
            $pesan = '✅ Pengaturan berhasil disimpan!';
            $status_msg = 'success';
        } catch (PDOException $e) {
            $pesan = 'Gagal simpan: ' . $e->getMessage(); $status_msg = 'danger';
        }
    }
}
?>

<div class="page-header">
    <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="index.php">Dashboard</a></li><li class="breadcrumb-item active">Pengaturan</li></ol></nav>
    <h2><i class="fa-solid fa-gear me-2" style="color:#8D5B4C;"></i>Pengaturan Toko</h2>
    <p>Atur informasi toko, nomor WA admin, dan gambar QRIS pembayaran.</p>
</div>

<?php if ($pesan): ?>
<div class="alert alert-<?= $status_msg ?> alert-dismissible fade show rounded-3 mb-4">
    <?= htmlspecialchars($pesan) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="admin-card p-4">
    <form method="POST" enctype="multipart/form-data">
        <div class="row g-4">

            <!-- Kolom Kiri: Info Toko -->
            <div class="col-lg-7">
                <h6 class="fw-bold text-muted mb-3" style="font-size:0.8rem;text-transform:uppercase;letter-spacing:0.05em;">
                    <i class="fa-solid fa-store me-1"></i> Informasi Toko
                </h6>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Nama Usaha</label>
                    <input type="text" name="nama_usaha" class="form-control"
                           value="<?= htmlspecialchars($settings['nama_usaha'] ?? 'Omah Uti') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Deskripsi Singkat</label>
                    <input type="text" name="deskripsi" class="form-control"
                           value="<?= htmlspecialchars($settings['deskripsi'] ?? '') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Alamat Toko</label>
                    <textarea name="alamat" class="form-control" rows="2"><?= htmlspecialchars($settings['alamat'] ?? '') ?></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">
                        <i class="fa-brands fa-whatsapp text-success me-1"></i>
                        Nomor WA Admin <span class="text-danger">*</span>
                    </label>
                    <div class="input-group">
                        <span class="input-group-text">+</span>
                        <input type="text" name="no_telp_admin" class="form-control"
                               placeholder="628123456789 (format internasional, tanpa +)"
                               value="<?= htmlspecialchars($settings['no_telp_admin'] ?? '') ?>">
                    </div>
                    <small class="text-muted">Notifikasi pesanan baru akan dikirim ke nomor ini.</small>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Link Instagram</label>
                    <input type="text" name="link_instagram" class="form-control"
                           placeholder="https://instagram.com/omahuti"
                           value="<?= htmlspecialchars($settings['link_instagram'] ?? '') ?>">
                </div>
            </div>

            <!-- Kolom Kanan: Upload QRIS -->
            <div class="col-lg-5">
                <h6 class="fw-bold text-muted mb-3" style="font-size:0.8rem;text-transform:uppercase;letter-spacing:0.05em;">
                    <i class="fa-solid fa-qrcode me-1"></i> Gambar QRIS Pembayaran
                </h6>

                <!-- Preview QRIS saat ini -->
                <div class="text-center mb-3">
                    <?php $qris_path = $settings['no_qris'] ?? ''; ?>
                    <?php if (!empty($qris_path) && file_exists('../' . $qris_path)): ?>
                    <img src="../<?= htmlspecialchars($qris_path) ?>"
                         alt="QRIS Saat Ini"
                         class="img-fluid rounded-3 shadow-sm mb-2"
                         style="max-width:200px;">
                    <p class="text-success small"><i class="fa-solid fa-circle-check me-1"></i>QRIS sudah diset</p>
                    <?php else: ?>
                    <div class="p-4 rounded-3 mb-2" style="background:#FFF3E0;border:2px dashed #FFB74D;">
                        <i class="fa-solid fa-triangle-exclamation fa-2x mb-2" style="color:#E65100;"></i>
                        <p class="mb-0 small fw-semibold" style="color:#E65100;">
                            QRIS belum diupload!<br>
                            <span class="fw-normal text-muted">Pelanggan tidak bisa lihat QR code pembayaran.</span>
                        </p>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Upload gambar QRIS baru -->
                <div style="border:2px dashed #D7C4BA;border-radius:12px;padding:20px;text-align:center;cursor:pointer;background:#FAF6F0;"
                     onclick="document.getElementById('qris_input').click()"
                     ondragover="event.preventDefault()">
                    <div id="qris-placeholder">
                        <i class="fa-solid fa-cloud-arrow-up fa-2x mb-2" style="color:#C8A99A;"></i>
                        <p class="mb-0 small fw-semibold" style="color:#8D6E63;">Upload Gambar QRIS Baru</p>
                        <small class="text-muted">JPG, PNG, WEBP</small>
                    </div>
                    <img id="qris-preview" src="" alt="" style="display:none;max-height:120px;border-radius:8px;">
                </div>
                <input type="file" id="qris_input" name="gambar_qris"
                       accept="image/jpeg,image/png,image/webp" class="d-none"
                       onchange="previewQris(this)">
                <small class="text-muted d-block mt-2">Screenshot QR code QRIS dari aplikasi bank/dompet digital kamu.</small>
            </div>

            <div class="col-12 border-top pt-4">
                <button type="submit" class="btn btn-lg px-5 fw-bold rounded-3"
                        style="background:#8D5B4C;color:white;">
                    <i class="fa-solid fa-floppy-disk me-2"></i> Simpan Pengaturan
                </button>
            </div>
        </div>
    </form>
</div>

<script>
function previewQris(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = e => {
            document.getElementById('qris-preview').src = e.target.result;
            document.getElementById('qris-preview').style.display = 'block';
            document.getElementById('qris-placeholder').style.display = 'none';
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

<?php $page_content = ob_get_clean(); require_once 'layout_admin.php'; ?>
