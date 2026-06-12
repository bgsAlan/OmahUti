<?php

require '../config/koneksi.php';
ob_start();
$page_title = 'Tambah Produk Baru';

// Init variabel form & pesan
$pesan = '';
$status_pesan = '';
// Sticky form values - biar input gak ilang kalau ada error
$f = ['nama' => '', 'id_kategori' => '', 'deskripsi' => '', 'harga' => '', 'status' => 'aktif'];

// ===== PROSES FORM SUBMIT =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Sanitasi & ambil input
    $f['nama']        = trim($_POST['nama'] ?? '');
    $f['id_kategori'] = intval($_POST['id_kategori'] ?? 0);
    $f['deskripsi']   = trim($_POST['deskripsi'] ?? '');
    $f['harga']       = floatval(str_replace(['.', ','], ['', '.'], $_POST['harga'] ?? '0'));
    $f['status']      = in_array($_POST['status'] ?? '', ['aktif', 'nonaktif']) ? $_POST['status'] : 'aktif';

    // === VALIDASI INPUT TEXT ===
    $errors = [];
    if (empty($f['nama']))                $errors[] = 'Nama produk wajib diisi.';
    if ($f['id_kategori'] <= 0)           $errors[] = 'Pilih kategori produk dulu.';
    if (empty($f['deskripsi']))           $errors[] = 'Deskripsi produk wajib diisi.';
    if ($f['harga'] <= 0)                 $errors[] = 'Harga harus lebih dari 0.';

    // === VALIDASI & PROSES UPLOAD GAMBAR ===
    $nama_gambar_db = '';
    $ekstensi_ok    = ['jpg', 'jpeg', 'png', 'webp'];
    $max_size       = 2 * 1024 * 1024; // 2MB

    if (!isset($_FILES['gambar']) || $_FILES['gambar']['error'] === UPLOAD_ERR_NO_FILE) {
        $errors[] = 'Foto produk wajib di-upload ya, biar pembeli ngiler!';
    } elseif ($_FILES['gambar']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Ada error saat upload gambar. Kode error: ' . $_FILES['gambar']['error'];
    } else {
        $ext = strtolower(pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION));

        // Validasi tipe file pakai mime type, bukan cuma ekstensi - lebih aman!
        $finfo    = finfo_open(FILEINFO_MIME_TYPE);
        $mimetype = finfo_file($finfo, $_FILES['gambar']['tmp_name']);
        finfo_close($finfo);
        $allowed_mimes = ['image/jpeg', 'image/png', 'image/webp'];

        if (!in_array($ext, $ekstensi_ok) || !in_array($mimetype, $allowed_mimes)) {
            $errors[] = 'Format gambar gak valid! Cuma boleh JPG, PNG, atau WEBP.';
        } elseif ($_FILES['gambar']['size'] > $max_size) {
            $errors[] = 'Ukuran gambar terlalu besar! Maksimal 2MB ya.';
        } else {
            // Buat nama file unik: produk_[timestamp]_[uniqid].[ext]
            $dir_upload = '../assets/uploads/';
            if (!is_dir($dir_upload)) mkdir($dir_upload, 0755, true);

            $nama_file_baru = 'produk_' . time() . '_' . uniqid() . '.' . $ext;
            $path_tujuan    = $dir_upload . $nama_file_baru;

            if (!move_uploaded_file($_FILES['gambar']['tmp_name'], $path_tujuan)) {
                $errors[] = 'Gagal mindahin gambar ke folder upload. Cek permission folder!';
            } else {
                $nama_gambar_db = 'assets/uploads/' . $nama_file_baru;
            }
        }
    }

    // === SIMPAN KE DATABASE (kalau gak ada error) ===
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO produk (id_kategori, nama, deskripsi, harga, gambar, status)
                 VALUES (:id_kategori, :nama, :deskripsi, :harga, :gambar, :status)"
            );
            $stmt->execute([
                ':id_kategori' => $f['id_kategori'],
                ':nama'        => $f['nama'],
                ':deskripsi'   => $f['deskripsi'],
                ':harga'       => $f['harga'],
                ':gambar'      => $nama_gambar_db,
                ':status'      => $f['status'],
            ]);

            // Reset form setelah berhasil
            $f = ['nama' => '', 'id_kategori' => '', 'deskripsi' => '', 'harga' => '', 'status' => 'aktif'];
            $status_pesan = 'success';
            $pesan = '🎉 Mantap! Produk baru berhasil ditambahkan dan siap mejeng di katalog!';

        } catch (PDOException $e) {
            // Kalau udah upload gambar tapi DB gagal, hapus gambar yang udah ke-upload
            if ($nama_gambar_db && file_exists('../' . $nama_gambar_db)) {
                unlink('../' . $nama_gambar_db);
            }
            $status_pesan = 'danger';
            $pesan = '🚨 Gagal nyimpen ke database: ' . $e->getMessage();
        }
    } else {
        // Ada error validasi, tampilkan semua sekaligus
        $status_pesan = 'danger';
        $pesan = implode('<br>• ', array_merge(['Tolong perbaiki hal berikut:'], $errors));
        // Kalau gambar sempat ke-upload tapi ada error lain, hapus gambar itu
        if ($nama_gambar_db && file_exists('../' . $nama_gambar_db)) {
            unlink('../' . $nama_gambar_db);
        }
    }
}

// Ambil daftar kategori buat dropdown
$daftar_kategori = [];
try {
    // Auto-seed kategori default kalau belum ada - QoL feature kecil yang helpful
    $cek = $pdo->query("SELECT COUNT(*) FROM kategori_produk")->fetchColumn();
    if ($cek == 0) {
        $seed_kat = ['Kue Basah', 'Kue Kering', 'Sambal', 'Makanan Tradisional', 'Minuman Sehat'];
        $s = $pdo->prepare("INSERT INTO kategori_produk (nama) VALUES (?)");
        foreach ($seed_kat as $k) $s->execute([$k]);
    }
    $daftar_kategori = $pdo->query("SELECT * FROM kategori_produk ORDER BY nama ASC")->fetchAll();
} catch (PDOException $e) {}
?>

<!-- ===== PAGE HEADER ===== -->
<div class="page-header">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="produk.php">Produk</a></li>
            <li class="breadcrumb-item active">Tambah Produk</li>
        </ol>
    </nav>
    <h2><i class="fa-solid fa-plus-circle me-2" style="color:#8D5B4C;"></i>Tambah Produk Baru</h2>
    <p>Isi form di bawah untuk menambahkan produk baru ke katalog Omah Uti.</p>
</div>

<!-- ===== FORM CARD ===== -->
<div class="admin-card p-4">

    <!-- Alert Pesan Sukses/Error -->
    <?php if ($pesan): ?>
    <div class="alert alert-<?= $status_pesan ?> alert-dismissible fade show rounded-3 mb-4" role="alert">
        <i class="fa-solid fa-<?= $status_pesan === 'success' ? 'circle-check' : 'circle-exclamation' ?> me-2"></i>
        <?= $pesan ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <form action="" method="POST" enctype="multipart/form-data" novalidate>

        <div class="row g-4">
            <!-- Kolom kiri: Informasi Produk -->
            <div class="col-lg-8">
                <h6 class="fw-bold text-muted mb-3" style="font-size:0.8rem; text-transform:uppercase; letter-spacing:0.05em;">
                    <i class="fa-solid fa-circle-info me-1"></i> Informasi Produk
                </h6>

                <!-- Nama Produk -->
                <div class="mb-3">
                    <label for="nama" class="form-label fw-semibold">Nama Produk <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="nama" name="nama"
                           value="<?= htmlspecialchars($f['nama']) ?>"
                           placeholder="Contoh: Kue Lumpur Surga" required>
                </div>

                <!-- Kategori & Harga - 2 kolom -->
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
                                   value="<?= htmlspecialchars($f['harga']) ?>"
                                   placeholder="15000" min="1" required>
                        </div>
                    </div>
                </div>

                <!-- Deskripsi -->
                <div class="mb-3">
                    <label for="deskripsi" class="form-label fw-semibold">Deskripsi Produk <span class="text-danger">*</span></label>
                    <textarea class="form-control" id="deskripsi" name="deskripsi" rows="5"
                              placeholder="Ceritain keunggulan produk, bahan, cara penyimpanan, dll..."
                              required><?= htmlspecialchars($f['deskripsi']) ?></textarea>
                </div>

                <!-- Status -->
                <div class="mb-3">
                    <label class="form-label fw-semibold">Status Produk</label>
                    <div class="d-flex gap-3">
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="status" id="st_aktif"
                                   value="aktif" <?= $f['status'] === 'aktif' ? 'checked' : '' ?>>
                            <label class="form-check-label" for="st_aktif">
                                <span class="badge rounded-pill" style="background:#E8F5E9; color:#2E7D32; font-size:0.8rem; padding:5px 12px;">
                                    ● Aktif <small>(tampil di katalog)</small>
                                </span>
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="status" id="st_nonaktif"
                                   value="nonaktif" <?= $f['status'] === 'nonaktif' ? 'checked' : '' ?>>
                            <label class="form-check-label" for="st_nonaktif">
                                <span class="badge rounded-pill" style="background:#FFEBEE; color:#C62828; font-size:0.8rem; padding:5px 12px;">
                                    ● Nonaktif <small>(disembunyikan)</small>
                                </span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Kolom kanan: Upload Foto -->
            <div class="col-lg-4">
                <h6 class="fw-bold text-muted mb-3" style="font-size:0.8rem; text-transform:uppercase; letter-spacing:0.05em;">
                    <i class="fa-solid fa-image me-1"></i> Foto Produk
                </h6>

                <!-- Area preview foto -->
                <div id="preview-wrapper"
                     style="width:100%; aspect-ratio:1; border-radius:14px; border:2px dashed #D7C4BA;
                            background:#FAF6F0; display:flex; align-items:center; justify-content:center;
                            cursor:pointer; overflow:hidden; position:relative; transition:border-color 0.2s;"
                     onclick="document.getElementById('gambar').click()"
                     ondragover="event.preventDefault(); this.style.borderColor='#8D5B4C';"
                     ondragleave="this.style.borderColor='#D7C4BA';"
                     ondrop="handleDrop(event)">
                    <!-- Placeholder state -->
                    <div id="preview-placeholder" class="text-center p-3">
                        <i class="fa-solid fa-cloud-arrow-up fa-2x mb-2" style="color:#C8A99A;"></i>
                        <p class="mb-1" style="font-size:0.85rem; color:#8D6E63; font-weight:600;">Klik atau drag foto ke sini</p>
                        <p class="mb-0" style="font-size:0.75rem; color:#BFAA9E;">JPG, PNG, WEBP • Maks 2MB</p>
                    </div>
                    <!-- Preview image -->
                    <img id="preview-img" src="" alt="Preview"
                         style="display:none; width:100%; height:100%; object-fit:cover; position:absolute; inset:0;">
                </div>

                <!-- Input file (disembunyiin, trigger via klik area preview) -->
                <input type="file" id="gambar" name="gambar"
                       accept="image/jpeg,image/png,image/webp"
                       class="d-none" required
                       onchange="previewGambar(this)">

                <div class="mt-2">
                    <small class="text-muted">Format: JPG, PNG, WEBP • Maks 2MB</small>
                </div>

                <!-- Tombol ganti foto (muncul setelah ada foto yang dipilih) -->
                <button type="button" id="btn-ganti-foto"
                        class="btn btn-outline-secondary btn-sm rounded-3 mt-2 w-100 d-none"
                        onclick="document.getElementById('gambar').click()">
                    <i class="fa-solid fa-arrows-rotate me-1"></i> Ganti Foto
                </button>
            </div>

            <!-- Tombol submit -->
            <div class="col-12 border-top pt-4 mt-2">
                <div class="d-flex gap-3">
                    <button type="submit" class="btn btn-lg px-5 fw-bold rounded-3"
                            style="background:#8D5B4C; color:white; min-width:200px;">
                        <i class="fa-solid fa-cloud-arrow-up me-2"></i> Simpan Produk
                    </button>
                    <a href="produk.php" class="btn btn-lg btn-outline-secondary rounded-3 px-4">
                        <i class="fa-solid fa-xmark me-1"></i> Batal
                    </a>
                </div>
            </div>
        </div>

    </form>
</div>

<script>
// ===== Preview gambar real-time =====
function previewGambar(input) {
    if (input.files && input.files[0]) {
        const file = input.files[0];

        // Validasi ukuran di client-side (double check sebelum sampai server)
        if (file.size > 2 * 1024 * 1024) {
            alert('Ukuran gambar kegedean! Maksimal 2MB ya.');
            input.value = '';
            return;
        }

        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('preview-img').src = e.target.result;
            document.getElementById('preview-img').style.display = 'block';
            document.getElementById('preview-placeholder').style.display = 'none';
            document.getElementById('btn-ganti-foto').classList.remove('d-none');
        };
        reader.readAsDataURL(file);
    }
}

// Support drag-and-drop ke area preview
function handleDrop(e) {
    e.preventDefault();
    const input = document.getElementById('gambar');
    const dt = e.dataTransfer;
    if (dt.files.length) {
        input.files = dt.files;
        previewGambar(input);
    }
    e.currentTarget.style.borderColor = '#D7C4BA';
}
</script>

<?php
$page_content = ob_get_clean();
require_once 'layout_admin.php';
?>
