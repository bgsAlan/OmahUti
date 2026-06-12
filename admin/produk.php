<?php

require_once '../config/koneksi.php';
ob_start();
$page_title = 'Manajemen Produk';

// Koneksi DB udah di-load sama layout, tapi kalau akses langsung tanpa layout kita butuh ini
// require_once '../config/koneksi.php'; // Di-handle sama layout_admin.php
?>

<?php
// ===== SETUP PAGINATION & FILTER =====
$per_page = 10; // Produk per halaman
$page_num = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset   = ($page_num - 1) * $per_page;

// Keyword search dari query string
$search  = trim($_GET['search'] ?? '');
$filter_status = $_GET['status'] ?? ''; // 'aktif', 'nonaktif', atau '' buat semua

// ===== BUILD QUERY DINAMIS =====
// Bikin WHERE clause berdasarkan filter yang aktif
$where_parts = [];
$params = [];

if ($search !== '') {
    $where_parts[] = "p.nama LIKE :search";
    $params[':search'] = '%' . $search . '%';
}
if ($filter_status !== '') {
    $where_parts[] = "p.status = :status";
    $params[':status'] = $filter_status;
}

$where_sql = !empty($where_parts) ? 'WHERE ' . implode(' AND ', $where_parts) : '';

// Hitung total produk sesuai filter (buat pagination)
$total_produk = 0;
try {
    $count_stmt = $pdo->prepare("SELECT COUNT(*) FROM produk p $where_sql");
    $count_stmt->execute($params);
    $total_produk = $count_stmt->fetchColumn();
} catch (PDOException $e) {}

$total_pages = $total_produk > 0 ? ceil($total_produk / $per_page) : 1;

// Ambil data produk dengan JOIN ke kategori
$produk_list = [];
try {
    $stmt = $pdo->prepare(
        "SELECT p.id, p.nama, p.harga, p.gambar, p.status, k.nama AS nama_kategori
         FROM produk p
         LEFT JOIN kategori_produk k ON p.id_kategori = k.id
         $where_sql
         ORDER BY p.id DESC
         LIMIT :limit OFFSET :offset"
    );
    // Bind params filter
    foreach ($params as $key => $val) {
        $stmt->bindValue($key, $val);
    }
    // Bind pagination params (harus integer)
    $stmt->bindValue(':limit', $per_page, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $produk_list = $stmt->fetchAll();
} catch (PDOException $e) {
    // Kalo error, list tetap kosong aja
}

// Helper buat build URL dengan query string (buat pagination + filter tetap nyambung)
function buildUrl(array $overrides = []): string {
    $params = array_merge($_GET, $overrides);
    // Hapus page=1 dari URL biar lebih bersih
    if (isset($params['page']) && $params['page'] == 1) unset($params['page']);
    return '?' . http_build_query(array_filter($params, fn($v) => $v !== ''));
}
?>

<!-- ===== PAGE HEADER ===== -->
<div class="page-header d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Produk</li>
            </ol>
        </nav>
        <h2><i class="fa-solid fa-box-open me-2" style="color:#8D5B4C;"></i>Manajemen Produk</h2>
        <p>Total <?= number_format($total_produk) ?> produk <?= $search ? "cocok dengan \"" . htmlspecialchars($search) . "\"" : 'terdaftar' ?></p>
    </div>
    <a href="tambah_produk.php" class="btn rounded-pill px-4 fw-semibold"
       style="background:#8D5B4C; color:white;">
        <i class="fa-solid fa-plus me-2"></i>Tambah Produk
    </a>
</div>

<?php if (!empty($_GET["alert"])): ?>
<div class="alert alert-<?= htmlspecialchars($_GET["type"] ?? "info") ?> alert-dismissible fade show rounded-3 mb-4" role="alert">
    <i class="fa-solid fa-circle-info me-2"></i>
    <?= htmlspecialchars($_GET["alert"]) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>
<!-- ===== FILTER & SEARCH BAR ===== -->
<div class="admin-card p-3 mb-4">
    <form method="GET" action="produk.php" class="row g-2 align-items-center">
        <!-- Search input -->
        <div class="col-md-6 col-lg-5">
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0">
                    <i class="fa-solid fa-search text-muted"></i>
                </span>
                <input type="text" name="search" class="form-control border-start-0"
                       placeholder="Cari nama produk..."
                       value="<?= htmlspecialchars($search) ?>">
            </div>
        </div>
        <!-- Filter status -->
        <div class="col-md-3">
            <select name="status" class="form-select">
                <option value="" <?= $filter_status === '' ? 'selected' : '' ?>>Semua Status</option>
                <option value="aktif"    <?= $filter_status === 'aktif'    ? 'selected' : '' ?>>Aktif</option>
                <option value="nonaktif" <?= $filter_status === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
            </select>
        </div>
        <!-- Tombol filter & reset -->
        <div class="col-auto d-flex gap-2">
            <button type="submit" class="btn fw-semibold rounded-3 px-4"
                    style="background:#8D5B4C; color:white;">
                Filter
            </button>
            <?php if ($search || $filter_status): ?>
                <a href="produk.php" class="btn btn-outline-secondary rounded-3 px-3">Reset</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- ===== TABEL PRODUK ===== -->
<div class="admin-card">
    <?php if (empty($produk_list)): ?>
        <!-- Empty state -->
        <div class="text-center py-5 my-3">
            <i class="fa-solid fa-box-open fa-3x mb-3" style="color: #D7C4BA;"></i>
            <h5 class="text-muted">
                <?= $search ? 'Produk tidak ditemukan 😅' : 'Belum ada produk nih!' ?>
            </h5>
            <p class="text-muted small">
                <?= $search ? 'Coba kata kunci lain atau hapus filter.' : 'Yuk tambah produk pertama kamu!' ?>
            </p>
            <?php if (!$search): ?>
                <a href="tambah_produk.php" class="btn rounded-pill px-4 mt-2"
                   style="background:#8D5B4C; color:white;">
                    <i class="fa-solid fa-plus me-1"></i> Tambah Produk
                </a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead style="background: #FAF6F0;">
                    <tr>
                        <th class="ps-4 py-3" style="font-size:0.8rem; color:#8D6E63; font-weight:600; width:50px;">#</th>
                        <th class="py-3" style="font-size:0.8rem; color:#8D6E63; font-weight:600;">PRODUK</th>
                        <th class="py-3" style="font-size:0.8rem; color:#8D6E63; font-weight:600;">KATEGORI</th>
                        <th class="py-3" style="font-size:0.8rem; color:#8D6E63; font-weight:600;">HARGA</th>
                        <th class="py-3" style="font-size:0.8rem; color:#8D6E63; font-weight:600;">STATUS</th>
                        <th class="py-3 pe-4 text-center" style="font-size:0.8rem; color:#8D6E63; font-weight:600; width:150px;">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // Nomor urut berdasarkan halaman & per_page
                    $no = $offset + 1;
                    foreach ($produk_list as $p):
                    ?>
                    <tr>
                        <!-- Nomor urut -->
                        <td class="ps-4 text-muted" style="font-size:0.85rem;"><?= $no++ ?></td>
                        <!-- Thumbnail + Nama -->
                        <td>
                            <div class="d-flex align-items-center gap-3">
                                <?php if (!empty($p['gambar']) && file_exists('../' . $p['gambar'])): ?>
                                    <img src="../<?= htmlspecialchars($p['gambar']) ?>"
                                         alt="<?= htmlspecialchars($p['nama']) ?>"
                                         style="width:50px; height:50px; border-radius:10px; object-fit:cover; border:1px solid #EDE0D7;">
                                <?php else: ?>
                                    <div style="width:50px; height:50px; border-radius:10px; background:#F5E6DC; display:flex; align-items:center; justify-content:center; border:1px solid #EDE0D7;">
                                        <i class="fa-solid fa-image" style="color:#C8A99A; font-size:1.2rem;"></i>
                                    </div>
                                <?php endif; ?>
                                <div>
                                    <span class="fw-semibold d-block" style="font-size:0.875rem; color:#3E2723;">
                                        <?= htmlspecialchars($p['nama']) ?>
                                    </span>
                                    <small class="text-muted">ID: #<?= $p['id'] ?></small>
                                </div>
                            </div>
                        </td>
                        <!-- Kategori -->
                        <td>
                            <span class="badge rounded-pill" style="background:#F5E6DC; color:#8D5B4C; font-weight:500; font-size:0.75rem;">
                                <?= htmlspecialchars($p['nama_kategori'] ?? 'Tanpa Kategori') ?>
                            </span>
                        </td>
                        <!-- Harga -->
                        <td class="fw-semibold" style="color:#3E2723; font-size:0.9rem;">
                            Rp <?= number_format($p['harga'], 0, ',', '.') ?>
                        </td>
                        <!-- Status -->
                        <td>
                            <?php if ($p['status'] === 'aktif'): ?>
                                <span class="badge rounded-pill px-3 py-2" style="background:#E8F5E9; color:#2E7D32; font-size:0.75rem;">
                                    <i class="fa-solid fa-circle me-1" style="font-size:0.45rem; vertical-align:middle;"></i>Aktif
                                </span>
                            <?php else: ?>
                                <span class="badge rounded-pill px-3 py-2" style="background:#FFEBEE; color:#C62828; font-size:0.75rem;">
                                    <i class="fa-solid fa-circle me-1" style="font-size:0.45rem; vertical-align:middle;"></i>Nonaktif
                                </span>
                            <?php endif; ?>
                        </td>
                        <!-- Tombol Aksi -->
                        <td class="pe-4 text-center">
                            <div class="d-flex gap-2 justify-content-center">
                                <!-- Tombol Edit -->
                                <a href="edit_produk.php?id=<?= $p['id'] ?>"
                                   class="btn btn-sm rounded-3 fw-semibold"
                                   style="background:#FFF3E0; color:#E65100; border:none; font-size:0.78rem; padding:6px 12px;"
                                   title="Edit Produk">
                                    <i class="fa-solid fa-pen-to-square me-1"></i>Edit
                                </a>
                                <!-- Tombol Hapus -->
                                <a href="hapus_produk.php?id=<?= $p['id'] ?>"
                                   class="btn btn-sm rounded-3 fw-semibold btn-hapus"
                                   style="background:#FFEBEE; color:#C62828; border:none; font-size:0.78rem; padding:6px 12px;"
                                   title="Hapus Produk"
                                   data-nama="<?= htmlspecialchars($p['nama']) ?>">
                                    <i class="fa-solid fa-trash me-1"></i>Hapus
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- ===== PAGINATION ===== -->
        <?php if ($total_pages > 1): ?>
        <div class="d-flex align-items-center justify-content-between p-3 border-top">
            <small class="text-muted">
                Menampilkan <?= $offset + 1 ?>–<?= min($offset + $per_page, $total_produk) ?> dari <?= $total_produk ?> produk
            </small>
            <nav>
                <ul class="pagination pagination-sm mb-0 gap-1">
                    <!-- Tombol Previous -->
                    <li class="page-item <?= $page_num <= 1 ? 'disabled' : '' ?>">
                        <a class="page-link rounded-3" href="<?= buildUrl(['page' => $page_num - 1]) ?>">
                            <i class="fa-solid fa-chevron-left"></i>
                        </a>
                    </li>
                    <!-- Nomor halaman -->
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <?php
                        // Tampilkan paling banyak 5 halaman di sekitar halaman aktif
                        if ($i > 1 && $i < $total_pages && abs($i - $page_num) > 2) {
                            if ($i == 2 || $i == $total_pages - 1) echo '<li class="page-item disabled"><span class="page-link">…</span></li>';
                            continue;
                        }
                        ?>
                        <li class="page-item <?= $i == $page_num ? 'active' : '' ?>">
                            <a class="page-link rounded-3" href="<?= buildUrl(['page' => $i]) ?>"
                               style="<?= $i == $page_num ? 'background:#8D5B4C; border-color:#8D5B4C;' : '' ?>">
                                <?= $i ?>
                            </a>
                        </li>
                    <?php endfor; ?>
                    <!-- Tombol Next -->
                    <li class="page-item <?= $page_num >= $total_pages ? 'disabled' : '' ?>">
                        <a class="page-link rounded-3" href="<?= buildUrl(['page' => $page_num + 1]) ?>">
                            <i class="fa-solid fa-chevron-right"></i>
                        </a>
                    </li>
                </ul>
            </nav>
        </div>
        <?php endif; ?>

    <?php endif; ?>
</div><!-- .admin-card -->

<script>
// Konfirmasi hapus yang lebih manusiawi dari alert() biasa
document.querySelectorAll('.btn-hapus').forEach(btn => {
    btn.addEventListener('click', function(e) {
        e.preventDefault();
        const nama = this.dataset.nama;
        // Konfirmasi dua kali 
        if (confirm(`Hapus produk "${nama}"?\n\nTindakan ini TIDAK BISA dibatalkan dan gambar produk juga akan dihapus dari server!`)) {
            window.location.href = this.href;
        }
    });
});
</script>

<?php
$page_content = ob_get_clean();
require_once 'layout_admin.php';
?>
