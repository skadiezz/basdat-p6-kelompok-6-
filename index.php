<?php
// Dashboard: kartu menu ke tiap fitur beserta ringkasan angkanya.
// Muat header (koneksi DB + menu)
require 'layout/header.php';
// Zona waktu WIB
date_default_timezone_set('Asia/Jakarta');

// Ambil semua angka ringkasan dalam satu query
$n = $pdo->query("
  SELECT
    (SELECT COUNT(*) FROM pesanan WHERE status_pesanan <> 'Selesai') AS aktif,
    (SELECT COUNT(*) FROM pesanan)                                   AS pesanan,
    (SELECT COUNT(*) FROM pelanggan)                                 AS pelanggan,
    (SELECT COUNT(*) FROM produk_donat)                              AS produk,
    (SELECT COUNT(*) FROM pesanan ps
      WHERE COALESCE((SELECT SUM(nominal) FROM pembayaran py WHERE py.id_pesanan = ps.id_pesanan), 0) < ps.total_harga) AS belum_lunas
")->fetch();

// Nama hari dan bulan dalam bahasa Indonesia
$hari  = [1=>'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'];
$bulan = [1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
// Rangkai teks tanggal, mis. "Senin, 1 Desember 2026"
$tanggal = $hari[(int)date('N')] . ', ' . date('j') . ' ' . $bulan[(int)date('n')] . ' ' . date('Y');

// Daftar kartu menu: [link, judul, keterangan]
$menu = [
    ['antrean/index.php',    'Antrean',    $n['aktif'] . ' pesanan aktif'],
    ['pesanan/index.php',    'Pesanan',    $n['pesanan'] . ' pesanan tercatat'],
    ['pembayaran/index.php', 'Pembayaran', $n['belum_lunas'] . ' belum lunas'],
    ['pelanggan/index.php',  'Pelanggan',  $n['pelanggan'] . ' terdaftar'],
    ['produk/index.php',     'Produk',     $n['produk'] . ' varian donat'],
    ['laporan/index.php',    'Laporan',    'Rekap mingguan dan bulanan'],
];
?>
<?php // CSS dashboard ?>
<style>
 /* Grid kartu menu */
 .menu-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:20px}
 /* Gaya satu kartu */
 .menu-grid a{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:4px;min-height:130px;
              background:#fff;border:1px solid #e6e6e6;border-radius:12px;box-shadow:0 1px 3px rgba(80,40,10,.07);
              color:#2b2b2b;text-decoration:none;transition:background .15s,border-color .15s,transform .15s}
 .menu-grid a b{font-size:23px}
 .menu-grid a span{font-size:15px;opacity:.75}
 /* Efek saat kursor di atas kartu */
 .menu-grid a:hover{background:#222;border-color:#222;transform:translateY(-2px)}
 .menu-grid a:hover b,.menu-grid a:hover span{color:#fff;opacity:1}
</style>

<?php // Judul dan tanggal hari ini ?>
<h1 style="margin:0 0 4px;font-size:32px;color:#2b2b2b">Dashboard</h1>
<p style="margin:0 0 28px;opacity:.75"><?= h($tanggal) ?></p>

<?php // Cetak satu kartu per menu ?>
<div class="menu-grid">
 <?php foreach ($menu as $m): ?>
  <a href="<?= h($m[0]) ?>"><b><?= h($m[1]) ?></b><span><?= h($m[2]) ?></span></a>
 <?php endforeach; ?>
</div>
<?php require 'layout/footer.php'; ?>
