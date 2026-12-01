<?php
// Daftar produk donat (Read): tabel produk dengan tombol Edit dan Hapus.
// Mulai session (untuk pesan flash)
session_start();
require '../layout/header.php';

// Ambil pesan flash dari session lalu hapus
$msg = $_SESSION['msg'] ?? null; $err = $_SESSION['err'] ?? null;
unset($_SESSION['msg'], $_SESSION['err']);

// Ambil semua produk, urut ID
$rows = $pdo->query("SELECT * FROM produk_donat ORDER BY id_donat")->fetchAll();
?>
<?php // Pesan sukses/error ?>
<?php if ($msg): ?><div class="alert ok"><?= h($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert err"><?= h($err) ?></div><?php endif; ?>

<p><a class="btn" href="create.php">+ Tambah Produk</a></p>
<?php // Tabel produk, satu baris per produk ?>
<table>
 <tr><th>ID</th><th>Nama Varian</th><th>Harga</th><th>Aksi</th></tr>
 <?php foreach ($rows as $r): ?>
 <tr>
  <td><?= h($r['id_donat']) ?></td>
  <td><?= h($r['nama_varian']) ?></td>
  <td>Rp <?= number_format($r['harga_jual'], 0, ',', '.') ?></td>
  <td>
   <a class="btn btn-gray" href="edit.php?id=<?= h($r['id_donat']) ?>">Edit</a>
<?php // Tombol Hapus pakai POST + konfirmasi ?>
   <form action="delete.php" method="post" style="display:inline"
         onsubmit="return confirm('Yakin hapus produk ini?')">
     <input type="hidden" name="id" value="<?= h($r['id_donat']) ?>">
     <button class="btn btn-red" type="submit">Hapus</button>
   </form>
  </td>
 </tr>
 <?php endforeach; ?>
</table>
<?php require '../layout/footer.php'; ?>
