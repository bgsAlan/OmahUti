<?php

require_once '../config/koneksi.php';
ob_start();
$page_title = 'Manajemen Pesanan';

// ===== HANDLE AKSI POST =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Aksi: Update status pesanan
    if (isset($_POST['update_status'])) {
        $upd_id     = intval($_POST['id'] ?? 0);
        $upd_status = $_POST['status_pesanan'] ?? '';
        $valid_status = ['menunggu', 'diproses', 'dikirim', 'selesai', 'batal'];
        if ($upd_id > 0 && in_array($upd_status, $valid_status)) {
            try {
                $pdo->prepare("UPDATE pesanan SET status_pesanan=? WHERE id=?")->execute([$upd_status, $upd_id]);
            } catch (PDOException $e) {}
        }
    }

    // Aksi: Verifikasi/konfirmasi pembayaran (lunas)
    if (isset($_POST['verif_bayar'])) {
        $verif_id = intval($_POST['id'] ?? 0);
        if ($verif_id > 0) {
            try {
                $pdo->prepare("UPDATE pesanan SET status_pembayaran='lunas' WHERE id=?")->execute([$verif_id]);
                // Kalau bayar lunas, otomatis ubah status pesanan ke 'diproses'
                $pdo->prepare("UPDATE pesanan SET status_pesanan='diproses' WHERE id=? AND status_pesanan='menunggu'")->execute([$verif_id]);
            } catch (PDOException $e) {}
        }
    }

    // Aksi: Tolak pembayaran
    if (isset($_POST['tolak_bayar'])) {
        $tolak_id = intval($_POST['id'] ?? 0);
        if ($tolak_id > 0) {
            try {
                $pdo->prepare("UPDATE pesanan SET status_pembayaran='gagal' WHERE id=?")->execute([$tolak_id]);
            } catch (PDOException $e) {}
        }
    }

    header('Location: pesanan.php?updated=1');
    exit();
}

// ===== FILTER =====
$filter_status_pesanan = $_GET['status'] ?? '';
$filter_status_bayar   = $_GET['bayar'] ?? '';
$page_num = max(1, intval($_GET['page'] ?? 1));
$per_page = 15;
$offset   = ($page_num - 1) * $per_page;

$where = [];
$params = [];
if ($filter_status_pesanan) { $where[] = "p.status_pesanan=?"; $params[] = $filter_status_pesanan; }
if ($filter_status_bayar)   { $where[] = "p.status_pembayaran=?"; $params[] = $filter_status_bayar; }
$where_sql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Hitung total untuk pagination
$total_rows = 0;
try {
    $s = $pdo->prepare("SELECT COUNT(*) FROM pesanan p $where_sql");
    $s->execute($params);
    $total_rows = $s->fetchColumn();
} catch (PDOException $e) {}

$total_pages = max(1, ceil($total_rows / $per_page));

// Ambil pesanan dengan join pelanggan
$pesanan_list = [];
try {
    $s = $pdo->prepare(
        "SELECT p.*, pl.nama AS nama_pelanggan, pl.no_telp
         FROM pesanan p LEFT JOIN pelanggan pl ON p.id_pelanggan = pl.id
         $where_sql
         ORDER BY p.tanggal_pesan DESC
         LIMIT ? OFFSET ?"
    );
    $s->execute(array_merge($params, [$per_page, $offset]));
    $pesanan_list = $s->fetchAll();
} catch (PDOException $e) {}

// Hitung badge: berapa pesanan butuh verifikasi bayar
$pending_verif = 0;
try {
    $pending_verif = $pdo->query("SELECT COUNT(*) FROM pesanan WHERE status_pembayaran='bukti_dikirim'")->fetchColumn();
} catch (PDOException $e) {}

$status_pesanan_colors = [
    'menunggu' => ['bg'=>'#FFF3E0','color'=>'#E65100'],
    'diproses' => ['bg'=>'#E3F2FD','color'=>'#1565C0'],
    'dikirim'  => ['bg'=>'#EDE7F6','color'=>'#4527A0'],
    'selesai'  => ['bg'=>'#E8F5E9','color'=>'#2E7D32'],
    'batal'    => ['bg'=>'#FFEBEE','color'=>'#C62828'],
];
$status_bayar_colors = [
    'menunggu_bukti' => ['bg'=>'#FFF3E0','color'=>'#E65100','label'=>'Menunggu Bukti'],
    'bukti_dikirim'  => ['bg'=>'#E3F2FD','color'=>'#1565C0','label'=>'Perlu Verifikasi'],
    'lunas'          => ['bg'=>'#E8F5E9','color'=>'#2E7D32','label'=>'Lunas ✓'],
    'gagal'          => ['bg'=>'#FFEBEE','color'=>'#C62828','label'=>'Gagal'],
];
?>

<!-- Page Header -->
<div class="page-header d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div>
        <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="index.php">Dashboard</a></li><li class="breadcrumb-item active">Pesanan</li></ol></nav>
        <h2>
            <i class="fa-solid fa-bag-shopping me-2" style="color:#8D5B4C;"></i>Manajemen Pesanan
            <?php if ($pending_verif > 0): ?>
            <span class="badge rounded-pill ms-1" style="background:#E65100;font-size:0.75rem;">
                <?= $pending_verif ?> perlu verifikasi
            </span>
            <?php endif; ?>
        </h2>
        <p><?= number_format($total_rows) ?> pesanan <?= $filter_status_pesanan || $filter_status_bayar ? 'sesuai filter' : 'total' ?></p>
    </div>
</div>

<?php if (isset($_GET['updated'])): ?>
<div class="alert alert-success alert-dismissible fade show rounded-3 mb-4">
    Berhasil diperbarui!
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Filter Bar -->
<div class="admin-card p-3 mb-4">
    <form method="GET" class="row g-2 align-items-center">
        <div class="col-md-3">
            <select name="status" class="form-select form-select-sm">
                <option value="">Semua Status Pesanan</option>
                <?php foreach (array_keys($status_pesanan_colors) as $s): ?>
                <option value="<?= $s ?>" <?= $filter_status_pesanan === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <select name="bayar" class="form-select form-select-sm">
                <option value="">Semua Status Pembayaran</option>
                <?php foreach ($status_bayar_colors as $k => $v): ?>
                <option value="<?= $k ?>" <?= $filter_status_bayar === $k ? 'selected' : '' ?>><?= $v['label'] ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-auto d-flex gap-2">
            <button type="submit" class="btn btn-sm rounded-3 fw-semibold px-4" style="background:#8D5B4C;color:white;">Filter</button>
            <?php if ($filter_status_pesanan || $filter_status_bayar): ?>
            <a href="pesanan.php" class="btn btn-sm btn-outline-secondary rounded-3">Reset</a>
            <?php endif; ?>
        </div>
        <!-- Shortcut: filter hanya yang perlu verifikasi -->
        <?php if ($pending_verif > 0): ?>
        <div class="col-auto ms-auto">
            <a href="pesanan.php?bayar=bukti_dikirim" class="btn btn-sm rounded-3 fw-semibold"
               style="background:#E3F2FD;color:#1565C0;border:none;">
                <i class="fa-solid fa-bell me-1"></i> <?= $pending_verif ?> Perlu Diverifikasi
            </a>
        </div>
        <?php endif; ?>
    </form>
</div>

<!-- Tabel Pesanan -->
<div class="admin-card">
    <?php if (empty($pesanan_list)): ?>
    <div class="text-center py-5">
        <i class="fa-solid fa-bag-shopping fa-3x mb-3" style="color:#D7C4BA;"></i>
        <p class="text-muted">Belum ada pesanan <?= $filter_status_pesanan || $filter_status_bayar ? 'sesuai filter' : '' ?></p>
    </div>
    <?php else: ?>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" style="font-size:0.875rem;">
            <thead style="background:#FAF6F0;">
                <tr>
                    <th class="ps-4 py-3" style="font-size:0.78rem;color:#8D6E63;font-weight:600;">KODE PESANAN</th>
                    <th class="py-3" style="font-size:0.78rem;color:#8D6E63;font-weight:600;">PELANGGAN</th>
                    <th class="py-3" style="font-size:0.78rem;color:#8D6E63;font-weight:600;">TANGGAL</th>
                    <th class="py-3" style="font-size:0.78rem;color:#8D6E63;font-weight:600;">TOTAL</th>
                    <th class="py-3" style="font-size:0.78rem;color:#8D6E63;font-weight:600;">STATUS PESANAN</th>
                    <th class="py-3" style="font-size:0.78rem;color:#8D6E63;font-weight:600;">PEMBAYARAN</th>
                    <th class="py-3 pe-4 text-center" style="font-size:0.78rem;color:#8D6E63;font-weight:600;">AKSI</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($pesanan_list as $p):
                $sp = $status_pesanan_colors[$p['status_pesanan']] ?? ['bg'=>'#eee','color'=>'#333'];
                $sb = $status_bayar_colors[$p["status_pembayaran"] ?? "menunggu_bukti"] ?? $status_bayar_colors["menunggu_bukti"];
            ?>
            <tr>
                <td class="ps-4" style="color:#8D5B4C;">
                    <div class="fw-bold" style="font-size:0.82rem;letter-spacing:0.02em;">
                        <?= htmlspecialchars($p['kode_unik'] ?? '-') ?>
                    </div>
                    <small class="text-muted" style="font-size:0.72rem;">#<?= $p['id'] ?></small>
                </td>
                <td>
                    <span class="fw-semibold d-block"><?= htmlspecialchars($p['nama_pelanggan'] ?? '-') ?></span>
                    <?php if ($p['no_telp']): ?>
                    <small class="text-muted"><?= htmlspecialchars($p['no_telp']) ?></small>
                    <?php endif; ?>
                </td>
                <td class="text-muted" style="font-size:0.82rem;">
                    <?= $p['tanggal_pesan'] ? date('d M Y\nH:i', strtotime($p['tanggal_pesan'])) : '-' ?>
                </td>
                <td class="fw-semibold">Rp <?= number_format($p['total_belanja'], 0, ',', '.') ?></td>
                <!-- Status Pesanan dengan dropdown update inline -->
                <td>
                    <form method="POST" class="d-flex align-items-center gap-1">
                        <input type="hidden" name="id" value="<?= $p['id'] ?>">
                        <select name="status_pesanan" class="form-select form-select-sm rounded-3"
                                style="font-size:0.75rem;padding:4px 8px;border-color:<?= $sp['color'] ?>;color:<?= $sp['color'] ?>;max-width:120px;">
                            <?php foreach (array_keys($status_pesanan_colors) as $s): ?>
                            <option value="<?= $s ?>" <?= $p['status_pesanan']===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" name="update_status" value="1"
                                class="btn btn-sm rounded-2" title="Simpan"
                                style="background:#F5E6DC;border:none;padding:4px 8px;color:#8D5B4C;">
                            <i class="fa-solid fa-check" style="font-size:0.75rem;"></i>
                        </button>
                    </form>
                </td>
                <!-- Status Pembayaran + Tombol Verifikasi -->
                <td>
                    <span class="badge rounded-pill d-block mb-1"
                          style="background:<?= $sb['bg'] ?>;color:<?= $sb['color'] ?>;font-size:0.72rem;white-space:nowrap;">
                        <?= $sb['label'] ?>
                    </span>
                    <?php if (!empty($p['bukti_pembayaran']) && file_exists('../' . $p['bukti_pembayaran'])): ?>
                    <a href="#" onclick="lihatBukti('<?= '../' . htmlspecialchars($p['bukti_pembayaran']) ?>', <?= $p['id'] ?>)"
                       style="font-size:0.72rem;color:#1565C0;text-decoration:none;">
                        <i class="fa-solid fa-image me-1"></i>Lihat Bukti
                    </a>
                    <?php endif; ?>
                </td>
                <!-- Tombol Aksi -->
                <td class="pe-4 text-center">
                    <?php if (($p['status_pembayaran'] ?? 'menunggu_bukti') === 'bukti_dikirim'): ?>
                    <div class="d-flex gap-1 justify-content-center">
                        <form method="POST" class="m-0">
                            <input type="hidden" name="id" value="<?= $p['id'] ?>">
                            <button type="submit" name="verif_bayar" value="1"
                                    class="btn btn-sm rounded-3 fw-semibold"
                                    style="background:#E8F5E9;color:#2E7D32;border:none;font-size:0.75rem;padding:5px 10px;"
                                    title="Konfirmasi Lunas"
                                    onclick="return confirm('Konfirmasi pembayaran #<?= $p['id'] ?> sebagai LUNAS?')">
                                <i class="fa-solid fa-check-double me-1"></i>Lunas
                            </button>
                        </form>
                        <form method="POST" class="m-0">
                            <input type="hidden" name="id" value="<?= $p['id'] ?>">
                            <button type="submit" name="tolak_bayar" value="1"
                                    class="btn btn-sm rounded-3 fw-semibold"
                                    style="background:#FFEBEE;color:#C62828;border:none;font-size:0.75rem;padding:5px 10px;"
                                    title="Tolak Bukti"
                                    onclick="return confirm('Tolak bukti pembayaran #<?= $p['id'] ?>?')">
                                <i class="fa-solid fa-xmark me-1"></i>Tolak
                            </button>
                        </form>
                    </div>
                    <?php else: ?>
                    <!-- WA pelanggan langsung -->
                    <?php if ($p['no_telp']): ?>
                    <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $p['no_telp']) ?>?text=<?= urlencode('Halo ' . ($p['nama_pelanggan'] ?? '') . ', pesanan Omah Uti kamu #' . $p['id'] . ' ') ?>"
                       target="_blank" rel="noopener"
                       class="btn btn-sm rounded-3"
                       style="background:#E8F5E8;color:#2E7D32;border:none;font-size:0.75rem;padding:5px 10px;">
                        <i class="fa-brands fa-whatsapp me-1"></i>WA
                    </a>
                    <?php endif; ?>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
    <div class="d-flex align-items-center justify-content-between p-3 border-top">
        <small class="text-muted">Halaman <?= $page_num ?> dari <?= $total_pages ?></small>
        <nav>
            <ul class="pagination pagination-sm mb-0 gap-1">
                <li class="page-item <?= $page_num<=1?'disabled':'' ?>">
                    <a class="page-link rounded-3" href="?<?= http_build_query(array_merge($_GET,['page'=>$page_num-1])) ?>">‹</a>
                </li>
                <?php for($i=1;$i<=$total_pages;$i++): ?>
                <li class="page-item <?= $i==$page_num?'active':'' ?>">
                    <a class="page-link rounded-3" href="?<?= http_build_query(array_merge($_GET,['page'=>$i])) ?>"
                       style="<?= $i==$page_num?'background:#8D5B4C;border-color:#8D5B4C;':'' ?>"><?= $i ?></a>
                </li>
                <?php endfor; ?>
                <li class="page-item <?= $page_num>=$total_pages?'disabled':'' ?>">
                    <a class="page-link rounded-3" href="?<?= http_build_query(array_merge($_GET,['page'=>$page_num+1])) ?>">›</a>
                </li>
            </ul>
        </nav>
    </div>
    <?php endif; ?>
    <?php endif; ?>
</div>

<!-- Modal Preview Bukti Pembayaran -->
<div class="modal fade" id="modalBukti" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-md">
        <div class="modal-content rounded-4 border-0">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title fw-bold" id="modalBuktiTitle">Bukti Pembayaran</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center">
                <img id="modalBuktiImg" src="" alt="Bukti Pembayaran"
                     class="img-fluid rounded-3" style="max-height:60vh;">
            </div>
        </div>
    </div>
</div>

<script>
function lihatBukti(src, idPesanan) {
    document.getElementById('modalBuktiImg').src = src;
    document.getElementById('modalBuktiTitle').textContent = 'Bukti Pembayaran Pesanan #' + idPesanan;
    new bootstrap.Modal(document.getElementById('modalBukti')).show();
    return false;
}
</script>

<?php $page_content = ob_get_clean(); require_once 'layout_admin.php'; ?>
