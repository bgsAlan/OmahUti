<?php
/**
 * Footer Layout "Omah Uti" - Penutup yang Manis dan Informatif
 * 
 * Di sini kita tutup wrapper konten, buat section footer dengan info alamat,
 * kontak WhatsApp, sosial media (Instagram), dan copy-paste Bootstrap JS.
 * 
 * @package OmahUti
 * @author  Cline, Asisten Kece Kamu
 */

// Gunakan variabel dari header.php jika tersedia, atau berikan fallback-nya
$footer_alamat    = isset($web_settings['alamat']) && $web_settings['alamat'] ? $web_settings['alamat'] : "Jl. Kenangan Indah No. 45, Yogyakarta";
$footer_telp      = isset($web_settings['no_telp_admin']) && $web_settings['no_telp_admin'] ? $web_settings['no_telp_admin'] : "+62 821-3383-7748";
$footer_instagram = isset($web_settings['link_instagram']) && $web_settings['link_instagram'] ? $web_settings['link_instagram'] : "https://instagram.com";
$footer_nama_web  = isset($nama_usaha) ? $nama_usaha : "Omah Uti";
?>

</div> <!-- Akhir dari .content-wrapper yang ada di header.php -->

<!-- Mulai Footer Kece -->
<footer class="bg-dark text-white pt-5 pb-3" style="background-color: #3E2723 !important;">
    <div class="container">
        <div class="row g-4">
            <!-- Kolom 1: Profil Singkat -->
            <div class="col-lg-4 col-md-6">
                <h5 class="font-serif text-warning mb-3 fw-bold"><?= htmlspecialchars($footer_nama_web) ?></h5>
                <p class="text-white-50" style="font-size: 0.95rem;">
                    <?= htmlspecialchars(isset($deskripsi_web) ? $deskripsi_web : "Cita Rasa Hangat khas Rumah Nenek") ?>
                </p>
                <!-- Sosmed -->
                <div class="mt-3">
                    <a href="<?= htmlspecialchars($footer_instagram) ?>" target="_blank" class="btn btn-outline-warning btn-sm rounded-circle me-2" style="width: 36px; height: 36px; line-height: 24px; padding: 5px;">
                        <i class="fa-brands fa-instagram"></i>
                    </a>
                    <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $footer_telp) ?>" target="_blank" class="btn btn-outline-success btn-sm rounded-circle" style="width: 36px; height: 36px; line-height: 24px; padding: 5px; color: #25D366; border-color: #25D366;">
                        <i class="fa-brands fa-whatsapp"></i>
                    </a>
                </div>
            </div>

            <!-- Kolom 2: Navigasi Cepat -->
            <div class="col-lg-2 col-md-6">
                <h5 class="text-warning mb-3 fw-bold" style="font-size: 1.1rem;">Navigasi</h5>
                <ul class="list-unstyled">
                    <li class="mb-2"><a href="index.php" class="text-white-50 text-decoration-none hover-link">Beranda</a></li>
                    <li class="mb-2"><a href="#katalog" class="text-white-50 text-decoration-none hover-link">Katalog Produk</a></li>
                    <li class="mb-2"><a href="#artikel" class="text-white-50 text-decoration-none hover-link">Artikel</a></li>
                    <li class="mb-2"><a href="#tentang" class="text-white-50 text-decoration-none hover-link">Tentang Kami</a></li>
                </ul>
            </div>

            <!-- Kolom 3: Jam Operasional (Pelengkap Vibe Omah / Rumah) -->
            <div class="col-lg-3 col-md-6">
                <h5 class="text-warning mb-3 fw-bold" style="font-size: 1.1rem;">Jam Buka</h5>
                <ul class="list-unstyled text-white-50" style="font-size: 0.95rem;">
                    <li class="mb-2">
                        <strong class="text-white">Senin - Jumat:</strong><br>
                        08:00 - 18:00 WIB
                    </li>
                    <li class="mb-2">
                        <strong class="text-white">Sabtu - Minggu:</strong><br>
                        09:00 - 17:00 WIB
                    </li>
                </ul>
            </div>

            <!-- Kolom 4: Info Kontak & Alamat -->
            <div class="col-lg-3 col-md-6">
                <h5 class="text-warning mb-3 fw-bold" style="font-size: 1.1rem;">Hubungi Kami</h5>
                <p class="text-white-50 mb-2" style="font-size: 0.95rem;">
                    <i class="fa-solid fa-map-marker-alt text-warning me-2"></i> 
                    <?= htmlspecialchars($footer_alamat) ?>
                </p>
                <p class="text-white-50 mb-0" style="font-size: 0.95rem;">
                    <i class="fa-solid fa-phone text-warning me-2"></i> 
                    <?= htmlspecialchars($footer_telp) ?>
                </p>
            </div>
        </div>

        <hr class="my-4 border-secondary opacity-25">

        <!-- Copyright -->
        <div class="row align-items-center">
            <div class="col-md-6 text-center text-md-start">
                <p class="text-white-50 mb-md-0" style="font-size: 0.85rem;">
                    &copy; <?= date('Y') ?> <strong class="text-white"><?= htmlspecialchars($footer_nama_web) ?></strong>. All Rights Reserved.
                </p>
            </div>
            <div class="col-md-6 text-center text-md-end">
                <p class="text-white-50 mb-0" style="font-size: 0.85rem;">
                    Dibuat dengan <i class="fa-solid fa-heart text-danger"></i> & Kopi Hangat
                </p>
            </div>
        </div>
    </div>
</footer>


<style>
    .hover-link {
        transition: color 0.2s ease;
    }
    .hover-link:hover {
        color: var(--accent-color) !important;
        text-decoration: underline !important;
    }
</style>

<!-- Bootstrap 5 Bundle JS (termasuk Popper) CDN -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-C6RzsynM9kWDrMNeT87bh95OGNyZPhcTNXj1NW7RuBCsyN/o0jlpcV8Qyq46cDfL" crossorigin="anonymous"></script>
<script src="styles/js/keranjang.js"></script>

</body>
</html>
