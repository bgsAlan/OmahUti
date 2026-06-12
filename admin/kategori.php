<?php

require_once '../config/koneksi.php';
ob_start();
$page_title = 'Manajemen Kategori';

// Ambil semua kategori
$kategori_list = [];
try {
    $kategori_list = $pdo->query("SELECT k.id, k.nama, COUNT(p.id) AS jumlah_produk FROM kategori_produk k LEFT JOIN produk p ON k.id = p.id_kategori GROUP BY k.id ORDER BY k.nama ASC")->fetchAll();
} catch (PDOException $e) {}

$pesan = '';
$status_pesan = '';

// Proses tambah kategori
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'tambah') {
        $nama_kat = trim($_POST['nama_kategori'] ?? '');
        if (!empty($nama_kat)) {
            try {
                $stmt = $pdo->prepare("INSERT INTO kategori_produk (nama) VALUES (?)");
                $stmt->execute([$nama_kat]);
                $status_pesan = 'success';
                $pesan = "Kategori \"" . htmlspecialchars($nama_kat) . "\" berhasil ditambahkan!";
                header("Location: kategori.php?msg=added");
                exit();
            } catch (PDOException $e) {
                $status_pesan = 'danger';
                $pesan = 'Gagal tambah kategori: ' . $e->getMessage();
            }
        }
    } elseif ($_POST['action'] === 'hapus') {
        $del_id = intval($_POST['id'] ?? 0);
        if ($del_id > 0) {
            try {
                $pdo->prepare("DELETE FROM kategori_produk WHERE id = ?")->execute([$del_id]);
                header("Location: kategori.php?msg=deleted");
                exit();
            } catch (PDOException $e) {
                $status_pesan = 'danger';
                $pesan = 'Gagal hapus (mungkin masih ada produk dengan kategori ini): ' . $e->getMessage();
            }
        }
    }
    // Reload kategori list
    $kategori_list = $pdo->query("SELECT k.id, k.nama, COUNT(p.id) AS jumlah_produk FROM kategori_produk k LEFT JOIN produk p ON k.id = p.id_kategori GROUP BY k.id ORDER BY k.nama ASC")->fetchAll();
}

// Flash message dari redirect
if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'added') { $status_pesan = 'success'; $pesan = 'Kategori berhasil ditambahkan!'; }
    elseif ($_GET['msg'] === 'deleted') { $status_pesan = 'success'; $pesan = 'Kategori berhasil dihapus.'; }
}
?>

<div class="page-header d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div>
        <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="index.php">Dashboard</a></li><li class="breadcrumb-item active">Kategori</li></ol></nav>
        <h2><i class="fa-solid fa-tags me-2" style="color:#8D5B4C;"></i>Manajemen Kategori</h2>
        <p><?= count($kategori_list) ?> kategori terdaftar</p>
    </div>
</div>

<?php if ($pesan): ?>
<div class="alert alert-<?= $status_pesan ?> alert-dismissible fade show rounded-3 mb-4" role="alert">
    <?= htmlspecialchars($pesan) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="row g-4">
    <!-- Form Tambah Kategori -->
    <div class="col-md-4">
        <div class="admin-card p-4">
            <h6 class="fw-bold mb-3"><i class="fa-solid fa-plus me-2" style="color:#8D5B4C;"></i>Tambah Kategori</h6>
            <form method="POST">
                <input type="hidden" name="action" value="tambah">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Nama Kategori <span class="text-danger">*</span></label>
                    <input type="text" name="nama_kategori" class="form-control" placeholder="Contoh: Kue Basah" required>
                </div>
                <button type="submit" class="btn fw-semibold rounded-3 w-100" style="background:#8D5B4C; color:white;">
                    <i class="fa-solid fa-plus me-1"></i> Tambah
                </button>
            </form>
        </div>
    </div>
    <!-- List Kategori -->
    <div class="col-md-8">
        <div class="admin-card">
            <div class="p-4 border-bottom"><h6 class="fw-bold mb-0">Daftar Kategori</h6></div>
            <?php if (empty($kategori_list)): ?>
                <div class="text-center py-5"><i class="fa-solid fa-tags fa-3x mb-3" style="color:#D7C4BA;"></i><p class="text-muted">Belum ada kategori. Tambah sekarang!</p></div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead style="background:#FAF6F0;">
                            <tr>
                                <th class="ps-4 py-3" style="font-size:0.8rem; color:#8D6E63;">#</th>
                                <th class="py-3" style="font-size:0.8rem; color:#8D6E63;">NAMA KATEGORI</th>
                                <th class="py-3" style="font-size:0.8rem; color:#8D6E63;">JUMLAH PRODUK</th>
                                <th class="py-3 pe-4 text-end" style="font-size:0.8rem; color:#8D6E63;">AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($kategori_list as $i => $k): ?>
                            <tr>
                                <td class="ps-4 text-muted"><?= $i+1 ?></td>
                                <td class="fw-semibold"><?= htmlspecialchars($k['nama']) ?></td>
                                <td><span class="badge rounded-pill" style="background:#F5E6DC; color:#8D5B4C;"><?= $k['jumlah_produk'] ?> produk</span></td>
                                <td class="pe-4 text-end">
                                    <?php if ($k['jumlah_produk'] == 0): ?>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Hapus kategori ini?')">
                                        <input type="hidden" name="action" value="hapus">
                                        <input type="hidden" name="id" value="<?= $k['id'] ?>">
                                        <button type="submit" class="btn btn-sm rounded-3" style="background:#FFEBEE; color:#C62828; border:none; font-size:0.78rem;">
                                            <i class="fa-solid fa-trash me-1"></i>Hapus
                                        </button>
                                    </form>
                                    <?php else: ?>
                                        <small class="text-muted"><i class="fa-solid fa-lock me-1"></i>Ada produk</small>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php $page_content = ob_get_clean(); require_once 'layout_admin.php'; ?>
