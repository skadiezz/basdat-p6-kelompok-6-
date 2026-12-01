<?php
// Halaman antrean produksi: pesanan belum selesai, peringatan mendesak, dan rekap donat.
// Status diubah lewat update_status.php
// Mulai session (untuk pesan flash)
session_start();
// Muat header
require '../layout/header.php';
date_default_timezone_set('Asia/Jakarta');

// Ambil pesan flash dari session lalu hapus supaya tidak muncul lagi
$msg = $_SESSION['msg'] ?? null; $err = $_SESSION['err'] ?? null;
unset($_SESSION['msg'], $_SESSION['err']);

// Daftar status untuk dropdown
$statusList = ['Antrean', 'Sedang Digoreng', 'Sedang Ditopping', 'Siap Diambil', 'Selesai'];

// Ambil pesanan belum selesai + nama pelanggan + daftar item, urut waktu ambil terdekat
$rows = $pdo->query("
  SELECT ps.id_pesanan, pl.nama_pelanggan, pl.kategori, ps.waktu_ambil, ps.status_pesanan,
         (SELECT STRING_AGG(pr.nama_varian || ' x' || d.jumlah, ', ' ORDER BY pr.nama_varian)
            FROM detail_pesanan d JOIN produk_donat pr ON pr.id_donat = d.id_donat
           WHERE d.id_pesanan = ps.id_pesanan) AS item
  FROM pesanan ps
  JOIN pelanggan pl ON pl.id_pelanggan = ps.id_pelanggan
  WHERE ps.status_pesanan <> 'Selesai'
  ORDER BY ps.waktu_ambil ASC
")->fetchAll();

// Rekap total donat per varian yang masih harus diproduksi
$rekap = $pdo->query("
  SELECT pr.nama_varian, SUM(d.jumlah) AS total
  FROM detail_pesanan d
  JOIN pesanan ps ON ps.id_pesanan = d.id_pesanan
  JOIN produk_donat pr ON pr.id_donat = d.id_donat
  WHERE ps.status_pesanan IN ('Antrean', 'Sedang Digoreng', 'Sedang Ditopping')
  GROUP BY pr.nama_varian
  ORDER BY total DESC
")->fetchAll();

// Hitung sisa menit; mendesak = belum siap diambil dan waktu ambil < 2 jam
$mendesak = [];
foreach ($rows as $i => $r) {
    $menit = (strtotime($r['waktu_ambil']) - time()) / 60;
    $rows[$i]['menit'] = $menit;
    if ($menit <= 120 && $r['status_pesanan'] !== 'Siap Diambil') $mendesak[] = $r['id_pesanan'];
}
?>
<?php // Pesan sukses/error ?>
<?php if ($msg): ?><div class="alert ok"><?= h($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert err"><?= h($err) ?></div><?php endif; ?>

<?php // Peringatan pesanan mendesak ?>
<?php if ($mendesak): ?>
 <div class="alert err">
  <strong>Peringatan:</strong> <?= count($mendesak) ?> pesanan waktu ambilnya kurang dari 2 jam tetapi belum "Siap Diambil":
  <?= h(implode(', ', array_map('trim', $mendesak))) ?>
 </div>
<?php endif; ?>

<?php // Tabel antrean ?>
<table>
 <tr><th>No</th><th>ID</th><th>Pelanggan</th><th>Item</th><th>Waktu Ambil</th><th>Status</th></tr>
 <?php if (!$rows): ?>
  <tr><td colspan="6">Tidak ada pesanan dalam antrean.</td></tr>
 <?php endif; ?>
<?php // Satu baris per pesanan, diberi warna kalau mendesak ?>
 <?php foreach ($rows as $n => $r): $urgent = in_array($r['id_pesanan'], $mendesak, true); ?>
 <tr <?= $urgent ? 'style="background:#fde8d0"' : '' ?>>
  <td><?= $n + 1 ?></td>
  <td><?= h($r['id_pesanan']) ?></td>
  <td><?= h($r['nama_pelanggan']) ?> <small>(<?= h($r['kategori']) ?>)</small></td>
  <td><?= h($r['item']) ?></td>
  <td><?= h(date('d M Y H:i', strtotime($r['waktu_ambil']))) ?></td>
  <td>
<?php // Form ubah status, otomatis terkirim saat dropdown diganti ?>
   <form action="update_status.php" method="post">
    <input type="hidden" name="id" value="<?= h(trim($r['id_pesanan'])) ?>">
    <select name="status" style="width:auto" onchange="this.form.submit()">
     <?php foreach ($statusList as $s): ?>
      <option value="<?= h($s) ?>" <?= $s === $r['status_pesanan'] ? 'selected' : '' ?>><?= h($s) ?></option>
     <?php endforeach; ?>
    </select>
   </form>
  </td>
 </tr>
 <?php endforeach; ?>
</table>

<?php // Tabel rekap produksi ?>
<table style="max-width:480px">
 <tr><th>Varian</th><th>Total (pcs)</th></tr>
 <?php if (!$rekap): ?><tr><td colspan="2">Tidak ada yang perlu diproduksi.</td></tr><?php endif; ?>
 <?php foreach ($rekap as $r): ?>
  <tr><td><?= h($r['nama_varian']) ?></td><td><?= h($r['total']) ?></td></tr>
 <?php endforeach; ?>
</table>
<?php require '../layout/footer.php'; ?>
