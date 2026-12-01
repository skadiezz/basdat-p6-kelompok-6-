<?php
// Daftar pesanan: semua pesanan (bisa dicari), status pembayaran, tombol Edit/Hapus.
session_start();
require '../layout/header.php';
require '../pembayaran/_helpers.php';

// Ambil pesan flash dari session lalu hapus
$msg = $_SESSION['msg'] ?? null; $err = $_SESSION['err'] ?? null;
unset($_SESSION['msg'], $_SESSION['err']);

// Kata kunci pencarian dari URL (?q=...)
$q = trim($_GET['q'] ?? '');

// Query utama: pesanan + pelanggan, total dibayar, dan daftar item (STRING_AGG) dalam satu teks
$sql = "
  SELECT ps.id_pesanan, pl.nama_pelanggan, ps.tanggal_pesan, ps.waktu_ambil,
         ps.status_pesanan, ps.total_harga,
         COALESCE((SELECT SUM(py.nominal) FROM pembayaran py WHERE py.id_pesanan = ps.id_pesanan), 0) AS dibayar,
         (SELECT STRING_AGG(pr.nama_varian || ' x' || d.jumlah, ', ' ORDER BY pr.nama_varian)
            FROM detail_pesanan d JOIN produk_donat pr ON pr.id_donat = d.id_donat
           WHERE d.id_pesanan = ps.id_pesanan) AS item
  FROM pesanan ps
  JOIN pelanggan pl ON pl.id_pelanggan = ps.id_pelanggan";
// Kalau ada pencarian, tambah WHERE (ILIKE = tidak peduli huruf besar/kecil)
// addcslashes: escape karakter spesial LIKE
$params = [];
if ($q !== '') {
    $sql .= " WHERE (pl.nama_pelanggan ILIKE ? OR ps.id_pesanan::text ILIKE ?)";
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $params = [$like, $like];
}
// Urutkan pesanan terbaru di atas, lalu jalankan query
$sql .= " ORDER BY ps.id_pesanan DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();
?>
<?php // Pesan sukses/error ?>
<?php if ($msg): ?><div class="alert ok"><?= h($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert err"><?= h($err) ?></div><?php endif; ?>

<?php // Form pencarian (GET) ?>
<form method="get" style="margin-bottom:16px">
 <input type="text" name="q" value="<?= h($q) ?>" placeholder="Cari nama pelanggan atau ID pesanan..." style="width:420px">
 <button class="btn" type="submit">Cari</button>
 <?php if ($q !== ''): ?><a class="btn btn-gray" href="index.php">Reset</a><?php endif; ?>
 <a class="btn" href="create.php" style="float:right">+ Buat Pesanan</a>
</form>

<?php // Jumlah hasil pencarian ?>
<?php if ($q !== ''): ?>
 <p>Hasil pencarian "<strong><?= h($q) ?></strong>": <?= count($rows) ?> pesanan.</p>
<?php endif; ?>

<?php // Tabel daftar pesanan ?>
<table>
 <tr><th>ID</th><th>Pelanggan</th><th>Item</th><th>Waktu Ambil</th><th>Status</th><th>Pembayaran</th><th>Total</th><th>Aksi</th></tr>
 <?php // Baris pengganti jika tidak ada data ?>
 <?php if (!$rows): ?><tr><td colspan="8">Tidak ada pesanan<?= $q !== '' ? ' yang cocok' : '' ?>.</td></tr><?php endif; ?>
 <?php // Satu baris per pesanan, status pembayaran dari status_bayar() ?>
 <?php foreach ($rows as $r):
   $total = (float)$r['total_harga']; $dibayar = (float)$r['dibayar']; $sb = status_bayar($total, $dibayar); ?>
 <tr>
  <td><?= h($r['id_pesanan']) ?></td>
  <td><?= h($r['nama_pelanggan']) ?></td>
  <td><?= h($r['item']) ?></td>
  <td><?= h(date('d M Y H:i', strtotime($r['waktu_ambil']))) ?></td>
  <td><?= h($r['status_pesanan']) ?></td>
  <td>
   <?= badge_bayar($sb) ?>
   <?php // Kalau belum lunas, tampilkan sisa dan link bayar ?>
   <?php if ($sb !== 'Lunas'): ?>
     <br><small>Sisa <?= rp($total - $dibayar) ?></small>
     <br><a href="../pembayaran/create.php?id=<?= h(trim($r['id_pesanan'])) ?>">+ Bayar</a>
   <?php endif; ?>
  </td>
  <td><?= rp($total) ?></td>
  <?php // Tombol Edit dan Hapus (POST + konfirmasi) ?>
  <td>
   <a class="btn btn-gray" href="edit.php?id=<?= h(trim($r['id_pesanan'])) ?>">Edit</a>
   <form action="delete.php" method="post" style="display:inline"
         onsubmit="return confirm('Yakin hapus pesanan ini?')">
     <input type="hidden" name="id" value="<?= h(trim($r['id_pesanan'])) ?>">
     <button class="btn btn-red" type="submit">Hapus</button>
   </form>
  </td>
 </tr>
 <?php endforeach; ?>
</table>
<?php require '../layout/footer.php'; ?>
