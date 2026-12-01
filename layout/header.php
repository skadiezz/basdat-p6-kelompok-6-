<?php
// Header bersama semua halaman: koneksi DB, pembuka HTML + CSS, dan menu navigasi.
// Ditutup oleh footer.php
// __DIR__ = folder file ini, supaya path selalu benar
require_once __DIR__ . '/../config/db.php';
// Alamat folder aplikasi di web server
$base = '/donat-app';
// Daftar menu: folder => teks yang tampil
$menu = [
    ''           => 'Beranda',
    'produk'     => 'Produk',
    'pelanggan'  => 'Pelanggan',
    'pesanan'    => 'Pesanan',
    'antrean'    => 'Antrean',
    'pembayaran' => 'Pembayaran',
    'laporan'    => 'Laporan',
];
// Cari menu yang sedang aktif dari folder halaman
$dir = dirname($_SERVER['SCRIPT_NAME']);
$aktif = ($dir === $base) ? '' : basename($dir);
?>
<?php // Awal dokumen HTML (ditutup di footer.php) ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Sistem Donat</title>
<?php // CSS global ?>
<style>
 /* Reset ukuran elemen */
 *{box-sizing:border-box}
 /* Gaya dasar halaman */
 body{font-family:"Segoe UI",system-ui,sans-serif;font-size:17px;line-height:1.5;margin:0;background:#ffffff;color:#222222}
 a{color:#2b2b2b}

 /* Menu navigasi atas */
 nav{background:#fff;padding:0 24px;display:flex;flex-wrap:wrap;border-bottom:1px solid #e6e6e6}
 nav a{color:#666;text-decoration:none;font-weight:600;padding:16px 18px 13px;border-bottom:3px solid transparent}
 nav a:hover{color:#000;background:#f4f4f4}
 nav a.aktif{color:#000;border-bottom-color:#2b2b2b}

 /* Area isi halaman */
 main{max-width:1100px;margin:32px auto;padding:0 16px}

 /* Tabel data */
 table{width:100%;border-collapse:separate;border-spacing:0;background:#fff;border:1px solid #e6e6e6;
       border-radius:10px;overflow:hidden;margin-bottom:28px}
 th{background:#f6f6f6;color:#555;font-size:14px;text-transform:uppercase;letter-spacing:.04em;padding:12px 14px;text-align:left}
 td{padding:13px 14px;border-top:1px solid #eee;vertical-align:top}
 tr:hover td{background:#fafafa}

 /* Tombol (.btn-red = hapus, .btn-gray = batal) */
 .btn{display:inline-block;padding:8px 16px;border-radius:6px;border:0;background:#2b2b2b;color:#fff;
      text-decoration:none;cursor:pointer;font-size:15px;font-weight:600;font-family:inherit}
 .btn:hover{opacity:.85}
 .btn-red{background:#c0392b}
 .btn-gray{background:#8a8a8a}

 /* Form */
 input,select{padding:11px 12px;font-size:16px;font-family:inherit;width:100%;max-width:480px;
              border:1px solid #cfcfcf;border-radius:6px;background:#fff;color:#222222}
 input:focus,select:focus{outline:2px solid #bdbdbd;border-color:#2b2b2b}
 input:disabled{background:#f3f3f3;color:#888}
 label{display:block;margin:14px 0 6px;font-weight:600}

 /* Kotak pesan: .ok = sukses, .err = error */
 .alert{padding:12px 16px;border-radius:6px;margin-bottom:16px;border-left:5px solid}
 .ok{background:#eaf6ec;border-color:#4a9a55}
 .err{background:#fbeaea;border-color:#c0392b}

 /* Di layar sempit tabel bisa digeser */
 @media (max-width:700px){ table{display:block;overflow-x:auto} }
</style>
</head>
<body>
<?php // Buat menu navigasi, menu aktif diberi class "aktif" ?>
<nav>
<?php // Satu link per menu ?>
<?php foreach ($menu as $slug => $nama): ?>
 <a href="<?= $base . ($slug === '' ? '' : '/' . $slug) ?>/index.php"<?= $slug === $aktif ? ' class="aktif"' : '' ?>><?= $nama ?></a>
<?php endforeach; ?>
</nav>
<?php // Awal isi halaman (ditutup di footer.php) ?>
<main>
