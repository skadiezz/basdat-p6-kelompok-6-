<?php
// Daftar pelanggan + pencarian.

// Mulai session (untuk pesan flash)
session_start();
// Muat header (koneksi DB, menu, CSS)
require '../layout/header.php';

// Ambil pesan flash dari session lalu hapus
$msg = $_SESSION['msg'] ?? null; $err = $_SESSION['err'] ?? null;
unset($_SESSION['msg'], $_SESSION['err']);

// Kata kunci pencarian dari URL (?q=...)
$q = trim($_GET['q'] ?? '');
// Query utama: semua pelanggan + data perorangan/reseller (LEFT JOIN) + total tagihan terpakai
$sql = "
  SELECT p.id_pelanggan, p.nama_pelanggan, p.kategori, p.no_telepon,
         o.nama_alias, r.nama_toko, r.batas_kredit,
         COALESCE((SELECT SUM(GREATEST(ps.total_harga - COALESCE((SELECT SUM(py.nominal) FROM pembayaran py
                                                                   WHERE py.id_pesanan = ps.id_pesanan), 0), 0))
                   FROM pesanan ps WHERE ps.id_pelanggan = p.id_pelanggan), 0) AS terpakai
  FROM pelanggan p
  LEFT JOIN perorangan o ON o.id_pelanggan = p.id_pelanggan
  LEFT JOIN reseller r   ON r.id_pelanggan = p.id_pelanggan
";
// Kalau ada kata kunci, tambah filter WHERE (ILIKE = tidak peduli huruf besar/kecil)
$params = [];
if ($q !== '') {
    $sql .= " WHERE (p.nama_pelanggan ILIKE ? OR p.id_pelanggan::text ILIKE ? OR p.no_telepon ILIKE ?
                     OR r.nama_toko ILIKE ? OR o.nama_alias ILIKE ?)";
    // Escape karakter spesial LIKE; % kiri-kanan = cocok di bagian mana pun
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $params = [$like, $like, $like, $like, $like];
}
$sql .= " ORDER BY p.id_pelanggan";
// Prepared statement (aman dari SQL injection)
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();
?>
<?php // Pesan sukses/error ?>
<?php if ($msg): ?><div class="alert ok"><?= h($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert err"><?= h($err) ?></div><?php endif; ?>

<?php // Form pencarian (GET) ?>
<form method="get" style="margin-bottom:16px">
 <input type="text" name="q" value="<?= h($q) ?>" placeholder="Cari nama, ID, telepon, atau toko..." style="width:420px">
 <button class="btn" type="submit">Cari</button>
 <?php if ($q !== ''): ?><a class="btn btn-gray" href="index.php">Reset</a><?php endif; ?>
 <a class="btn" href="create.php" style="float:right">+ Tambah Pelanggan</a>
</form>

<?php // Jumlah hasil, hanya saat mencari ?>
<?php if ($q !== ''): ?>
 <p>Hasil pencarian "<strong><?= h($q) ?></strong>": <?= count($rows) ?> pelanggan.</p>
<?php endif; ?>

<?php // Tabel pelanggan ?>
<table>
 <tr><th>ID</th><th>Nama</th><th>Kategori</th><th>No. Telepon</th><th>Detail</th><th>Aksi</th></tr>
 <?php if (!$rows): ?><tr><td colspan="6">Tidak ada pelanggan<?= $q !== '' ? ' yang cocok' : '' ?>.</td></tr><?php endif; ?>
<?php // Satu baris per pelanggan ?>
 <?php foreach ($rows as $r): ?>
 <tr>
  <td><?= h($r['id_pelanggan']) ?></td>
  <td><?= h($r['nama_pelanggan']) ?></td>
  <td><?= h($r['kategori']) ?></td>
  <td><?= h($r['no_telepon']) ?></td>
<?php // Detail beda per kategori: Reseller = toko + kredit, Perorangan = alias ?>
  <td>
   <?php if ($r['kategori'] === 'Reseller'): ?>
     Toko: <?= h($r['nama_toko']) ?><br>
     <?php if ((float)$r['batas_kredit'] > 0): ?>
       Kredit: Rp <?= number_format($r['batas_kredit'], 0, ',', '.') ?>
       (terpakai Rp <?= number_format($r['terpakai'], 0, ',', '.') ?>)
     <?php else: ?>
       Tanpa kredit
     <?php endif; ?>
   <?php else: ?>
     Alias: <?= h($r['nama_alias'] ?: '-') ?>
   <?php endif; ?>
  </td>
<?php // Tombol Edit dan Hapus (Hapus pakai POST + konfirmasi) ?>
  <td>
   <a class="btn btn-gray" href="edit.php?id=<?= h($r['id_pelanggan']) ?>">Edit</a>
   <form action="delete.php" method="post" style="display:inline"
         onsubmit="return confirm('Yakin hapus pelanggan ini?')">
     <input type="hidden" name="id" value="<?= h($r['id_pelanggan']) ?>">
     <button class="btn btn-red" type="submit">Hapus</button>
   </form>
  </td>
 </tr>
 <?php endforeach; ?>
</table>
<?php // Tutup halaman ?>
<?php require '../layout/footer.php'; ?>
