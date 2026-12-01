<?php
// Pembayaran: (1) tagihan per pesanan, (2) riwayat pembayaran.

// Mulai session (untuk pesan flash)
session_start();
// Muat header (koneksi DB, menu, CSS)
require '../layout/header.php';
// Muat fungsi bantu: rp(), status_bayar(), badge_bayar()
require '_helpers.php';

// Ambil pesan flash dari session lalu hapus
$msg = $_SESSION['msg'] ?? null; $err = $_SESSION['err'] ?? null;
unset($_SESSION['msg'], $_SESSION['err']);

// Query 1: total tagihan dan jumlah dibayar tiap pesanan (LEFT JOIN supaya yang belum bayar tetap tampil)
$tagihan = $pdo->query("
  SELECT ps.id_pesanan, pl.nama_pelanggan, ps.total_harga,
         COALESCE(SUM(py.nominal), 0) AS dibayar
  FROM pesanan ps
  JOIN pelanggan pl ON pl.id_pelanggan = ps.id_pelanggan
  LEFT JOIN pembayaran py ON py.id_pesanan = ps.id_pesanan
  GROUP BY ps.id_pesanan, pl.nama_pelanggan, ps.total_harga
  ORDER BY ps.id_pesanan DESC
")->fetchAll();

// Query 2: riwayat semua pembayaran, terbaru di atas
$riwayat = $pdo->query("
  SELECT py.id_pembayaran, py.id_pesanan, pl.nama_pelanggan, py.nominal, py.status, py.tanggal_bayar
  FROM pembayaran py
  JOIN pesanan ps ON ps.id_pesanan = py.id_pesanan
  JOIN pelanggan pl ON pl.id_pelanggan = ps.id_pelanggan
  ORDER BY py.tanggal_bayar DESC, py.id_pembayaran DESC
")->fetchAll();
?>
<?php // Pesan sukses/error ?>
<?php if ($msg): ?><div class="alert ok"><?= h($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert err"><?= h($err) ?></div><?php endif; ?>

<?php // Tabel 1: tagihan per pesanan ?>
<table>
 <tr><th>Pesanan</th><th>Pelanggan</th><th>Total</th><th>Dibayar</th><th>Sisa</th><th>Status</th><th>Aksi</th></tr>
<?php // Satu baris per pesanan, sisa = total - dibayar (minimal 0) ?>
 <?php foreach ($tagihan as $t):
   $total = (float)$t['total_harga']; $dibayar = (float)$t['dibayar']; $sisa = max(0, $total - $dibayar); ?>
 <tr>
  <td><?= h($t['id_pesanan']) ?></td>
  <td><?= h($t['nama_pelanggan']) ?></td>
  <td><?= rp($total) ?></td>
  <td><?= rp($dibayar) ?></td>
  <td><?= rp($sisa) ?></td>
  <td><?= badge_bayar(status_bayar($total, $dibayar)) ?></td>
  <td>
<?php // Tombol Bayar hanya muncul kalau masih ada sisa ?>
   <?php if ($sisa > 0): ?>
    <a class="btn" href="create.php?id=<?= h(trim($t['id_pesanan'])) ?>">+ Bayar</a>
   <?php else: ?>-<?php endif; ?>
  </td>
 </tr>
 <?php endforeach; ?>
</table>

<?php // Tabel 2: riwayat pembayaran ?>
<table>
 <tr><th>ID</th><th>Pesanan</th><th>Pelanggan</th><th>Nominal</th><th>Status</th><th>Tanggal</th><th>Aksi</th></tr>
 <?php if (!$riwayat): ?><tr><td colspan="7">Belum ada pembayaran.</td></tr><?php endif; ?>
<?php // Satu baris per pembayaran ?>
 <?php foreach ($riwayat as $r): ?>
 <tr>
  <td><?= h($r['id_pembayaran']) ?></td>
  <td><?= h($r['id_pesanan']) ?></td>
  <td><?= h($r['nama_pelanggan']) ?></td>
  <td><?= rp($r['nominal']) ?></td>
  <td><?= h($r['status']) ?></td>
  <td><?= h(date('d M Y H:i', strtotime($r['tanggal_bayar']))) ?></td>
  <td>
<?php // Tombol Hapus (POST + konfirmasi) ?>
   <form action="delete.php" method="post" style="display:inline"
         onsubmit="return confirm('Yakin hapus catatan pembayaran ini?')">
     <input type="hidden" name="id" value="<?= h(trim($r['id_pembayaran'])) ?>">
     <button class="btn btn-red" type="submit">Hapus</button>
   </form>
  </td>
 </tr>
 <?php endforeach; ?>
</table>
<?php // Tutup halaman ?>
<?php require '../layout/footer.php'; ?>
