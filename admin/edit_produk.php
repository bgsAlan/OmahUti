<?php


ob_start();
require '../config/koneksi.php';
$page_title = 'Edit Produk';

// Ambil ID dari URL, wajib ada & harus integer
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Redirect ke list kalau ID gak valid
if ($id <= 0) {
    header('Location: produk.php');
    exit();
}

// ===== AMBIL DATA PRODUK DARI DB =====
$produk = null;
try {
    $stmt = $pdo->prepare("SELECT * FROM produk WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $id]);
    $produk = $stmt->fetch();
} catch (PDOException $e) {}

// Kalau produk gak ketemu, redirect balik
if (!$produk) {
    header('Location: produk.php?msg=not_found');
    exit();
}

// Init sticky form values dari data produk
$f = [
    'nama'        => $produk['nama'],
    'id_kategori' => $produk['id_kategori'],
    'deskripsi'   => $produk['deskripsi'],
    'harga'       => $produk['harga'],
    'status'      => $produk['status'],
];

$pesan = '';
$status_pesan = '';

// ===== PROSES UPDATE =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $f['nama']        = trim($_POST['nama'] ?? '');
    $f['id_kategori'] = intval($_POST['id_kategori'] ?? 0);
    $f['deskripsi']   = trim($_POST['deskripsi'] ?? '');
    $f['harga']       = floatval(str_replace(['.', ','], ['', '.'], $_POST['harga'] ?? '0'));
    $f['status']      = in_array($_POST['status'] ?? '', ['aktif', 'nonaktif']) ? $_POST['status'] : 'aktif';

    // Validasi input text
    $errors = [];
    if (empty($f['nama']))       $errors[] = 'Nama produk wajib diisi.';
    if ($f['id_kategori'] <= 0)  $errors[] = 'Pilih kategori produk.';
    if (empty($f['deskripsi']))  $errors[] = 'Deskripsi wajib diisi.';
    if ($f['harga'] <= 0)        $errors[] = 'Harga harus lebih dari 0.';

    // Proses foto baru (opsional saat edit)
    $gambar_baru = $produk['gambar']; // Default: pakai foto lama
    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] !== UPLOAD_ERR_NO_FILE) {

        if ($_FILES['gambar']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Error upload gambar. Kode: ' . $_FILES['gambar']['error'];
        } else {
            $ext = strtolower(pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION));
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime  = finfo_file($finfo, $_FILES['gambar']['tmp_name']);
            finfo_close($finfo);

            if (!in_array($ext, ['jpg','jpeg','png','webp']) || !in_array($mime, ['image/jpeg','image/png','image/webp'])) {
                $errors[] = 'Format gambar tidak valid.';
            } elseif ($_FILES['gambar']['size'] > 2 * 1024 * 1024) {
                $errors[] = 'Gambar terlalu besar, maks 2MB.';
            } else {
                $dir_upload  = '../assets/uploads/';
                if (!is_dir($dir_upload)) mkdir($dir_upload, 0755, true);
                $nama_baru   = 'produk_' . time() . '_' . uniqid() . '.' . $ext;
                $path_tujuan = $dir_upload . $nama_baru;

                if (!move_uploaded_file($_FILES['gambar']['tmp_name'], $path_tujuan)) {
                    $errors[] = 'Gagal upload gambar baru.';
                } else {
                    $gambar_baru = 'assets/uploads/' . $nama_baru;
                }
            }
        }
    }

    // Update DB kalau gak ada error
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare(
                "UPDATE produk
                 SET id_kategori=:id_kategori, nama=:nama, deskripsi=:deskripsi,
                     harga=:harga, gambar=:gambar, status=:status
                 WHERE id=:id"
            );
            $stmt->execute([
                ':id_kategori' => $f['id_kategori'],
                ':nama'        => $f['nama'],
                ':deskripsi'   => $f['deskripsi'],
                ':harga'       => $f['harga'],
                ':gambar'      => $gambar_baru,
                ':status'      => $f['status'],
                ':id'          => $id,
            ]);

            // Kalau ada foto baru yang berhasil ke-upload, hapus foto lama dari server
            // (kecuali kalau kebetulan fotonya sama, walaupun itu scenario yang gak mungkin)
            if ($gambar_baru !== $produk['gambar'] && !empty($produk['gambar'])) {
                $path_lama = '../' . $produk['gambar'];
                if (file_exists($path_lama)) unlink($path_lama);
            }

            // Update variable $produk biar preview foto langsung update
            $produk['gambar'] = $gambar_baru;

            $status_pesan = 'success';
            $pesan = 'Data produk berhasil diperbarui!';

        } catch (PDOException $e) {
            // Rollback: hapus foto baru kalau DB gagal
            if ($gambar_baru !== $produk['gambar'] && file_exists('../' . $gambar_baru)) {
                unlink('../' . $gambar_baru);
            }
            $status_pesan = 'danger';
            $pesan = 'Gagal update ke database: ' . $e->getMessage();
        }
    } else {
        // Ada error, hapus foto baru yang sempat ke-upload
        if ($gambar_baru !== $produk['gambar'] && file_exists('../' . $gambar_baru)) {
            unlink('../' . $gambar_baru);
        }
        $status_pesan = 'danger';
        $pesan = '• ' . implode('<br>• ', $errors);
    }
}

// Ambil daftar kategori buat dropdown
$daftar_kategori = [];
try {
    $daftar_kategori = $pdo->query("SELECT * FROM kategori_produk ORDER BY nama ASC")->fetchAll();
} catch (PDOException $e) {}
?>

<!-- ===== PAGE HEADER ===== -->
<div class="page-header">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="produk.php">Produk</a></li>
            <li class="breadcrumb-item active">Edit Produk</li>
        </ol>
    </nav>
    <h2><i class="fa-solid fa-pen-to-square me-2" style="color:#8D5B4C;"></i>Edit Produk</h2>
    <p>Perbarui informasi untuk: <strong><?= htmlspecialchars($produk['nama']) ?></strong></p>
</div>

<!-- ===== FORM CARD ===== -->
<div class="admin-card p-4">

    <?php if ($pesan): ?>
    <div class="alert alert-<?= $status_pesan ?> alert-dismissible fade show rounded-3 mb-4" role="alert">
        <i class="fa-solid fa-<?= $status_pesan === 'success' ? 'circle-check' : 'circle-exclamation' ?> me-2"></i>
        <?= $pesan ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <form action="" method="POST" enctype="multipart/form-data" novalidate>

        <div class="row g-4">
            <!-- Kolom kiri -->
            <div class="col-lg-8">
                <h6 class="fw-bold text-muted mb-3" style="font-size:0.8rem; text-transform:uppercase; letter-spacing:0.05em;">
                    <i class="fa-solid fa-circle-info me-1"></i> Informasi Produk
                </h6>

                <div class="mb-3">
                    <label for="nama" class="form-label fw-semibold">Nama Produk <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="nama" name="nama"
                           value="<?= htmlspecialchars($f['nama']) ?>" required>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-sm-6">
                        <label for="id_kategori" class="form-label fw-semibold">Kategori <span class="text-danger">*</span></label>
                        <select class="form-select" id="id_kategori" name="id_kategori" required>
                            <option value="">-- Pilih Kategori --</option>
                            <?php foreach ($daftar_kategori as $kat): ?>
                            <option value="<?= $kat['id'] ?>"
                                    <?= $f['id_kategori'] == $kat['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($kat['nama']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-sm-6">
                        <label for="harga" class="form-label fw-semibold">Harga <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text">Rp</span>
                            <input type="number" class="form-control" id="harga" name="harga"
                                   value="<?= htmlspecialchars($f['harga']) ?>" min="1" required>
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="deskripsi" class="form-label fw-semibold">Deskripsi <span class="text-danger">*</span></label>
                    <textarea class="form-control" id="deskripsi" name="deskripsi" rows="5"
                              required><?= htmlspecialchars($f['deskripsi']) ?></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Status Produk</label>
                    <div class="d-flex gap-3">
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="status" id="st_aktif"
                                   value="aktif" <?= $f['status'] === 'aktif' ? 'checked' : '' ?>>
                            <label class="form-check-label" for="st_aktif">
                                <span class="badge rounded-pill" style="background:#E8F5E9; color:#2E7D32; font-size:0.8rem; padding:5px 12px;">
                                    ● Aktif
                                </span>
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="status" id="st_nonaktif"
                                   value="nonaktif" <?= $f['status'] === 'nonaktif' ? 'checked' : '' ?>>
                            <label class="form-check-label" for="st_nonaktif">
                                <span class="badge rounded-pill" style="background:#FFEBEE; color:#C62828; font-size:0.8rem; padding:5px 12px;">
                                    ● Nonaktif
                                </span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Kolom kanan: Foto -->
            <div class="col-lg-4">
                <h6 class="fw-bold text-muted mb-3" style="font-size:0.8rem; text-transform:uppercase; letter-spacing:0.05em;">
                    <i class="fa-solid fa-image me-1"></i> Foto Produk
                </h6>

                <!-- Preview foto saat ini -->
                <div id="preview-wrapper"
                     style="width:100%; aspect-ratio:1; border-radius:14px; border:2px dashed #D7C4BA;
                            background:#FAF6F0; display:flex; align-items:center; justify-content:center;
                            cursor:pointer; overflow:hidden; position:relative;"
                     onclick="document.getElementById('gambar').click()">
                    <?php
                    $has_foto = !empty($produk['gambar']) && file_exists('../' . $produk['gambar']);
                    ?>
                    <img id="preview-img"
                         src="<?= $has_foto ? '../' . htmlspecialchars($produk['gambar']) : '' ?>"
                         alt="Foto Produk"
                         style="display:<?= $has_foto ? 'block' : 'none' ?>; width:100%; height:100%; object-fit:cover; position:absolute; inset:0;">
                    <div id="preview-placeholder" style="text-align:center; padding:20px; <?= $has_foto ? 'display:none;' : '' ?>">
                        <i class="fa-solid fa-cloud-arrow-up fa-2x mb-2" style="color:#C8A99A;"></i>
                        <p class="mb-0" style="font-size:0.82rem; color:#8D6E63; font-weight:600;">Klik untuk ganti foto</p>
                    </div>
                </div>

                <input type="file" id="gambar" name="gambar"
                       accept="image/jpeg,image/png,image/webp"
                       class="d-none"
                       onchange="previewGambar(this)">

                <div class="mt-2">
                    <small class="text-muted">
                        <?= $has_foto ? ' Foto tersedia. Klik untuk ganti.' : ' Belum ada foto.' ?>
                        Biarkan kosong untuk tetap pakai foto lama.
                    </small>
                </div>
            </div>

            <!-- Submit buttons -->
            <div class="col-12 border-top pt-4 mt-2">
                <div class="d-flex gap-3">
                    <button type="submit" class="btn btn-lg px-5 fw-bold rounded-3"
                            style="background:#8D5B4C; color:white; min-width:200px;">
                        <i class="fa-solid fa-floppy-disk me-2"></i> Simpan Perubahan
                    </button>
                    <a href="produk.php" class="btn btn-lg btn-outline-secondary rounded-3 px-4">
                        <i class="fa-solid fa-arrow-left me-1"></i> Kembali
                    </a>
                </div>
            </div>
        </div>

    </form>
</div>

<script>
function previewGambar(input) {
    if (input.files && input.files[0]) {
        if (input.files[0].size > 2 * 1024 * 1024) {
            alert('Ukuran gambar terlalu besar! Maks 2MB ya.');
            input.value = '';
            return;
        }
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('preview-img').src = e.target.result;
            document.getElementById('preview-img').style.display = 'block';
            document.getElementById('preview-placeholder').style.display = 'none';
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

<?php
$page_content = ob_get_clean();
require_once 'layout_admin.php';
?>
