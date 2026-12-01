<?php
// CATATAN: file ini isinya edit PELANGGAN (bukan pembayaran), kemungkinan salinan lama dari pelanggan/edit.php
// dan tidak dipanggil dari pembayaran/index.php. Bedanya: batas kredit reseller tidak ikut disimpan.

// Mulai session (untuk pesan flash)
session_start();
require '../config/db.php';

// ID pelanggan dari URL atau input hidden
$id = $_GET['id'] ?? $_POST['id'] ?? '';
// Ambil data pelanggan + data perorangan/reseller (LEFT JOIN)
$stmt = $pdo->prepare("
  SELECT p.*, o.nama_alias, r.nama_toko, r.batas_kredit
  FROM pelanggan p
  LEFT JOIN perorangan o ON o.id_pelanggan = p.id_pelanggan
  LEFT JOIN reseller r   ON r.id_pelanggan = p.id_pelanggan
  WHERE p.id_pelanggan = ?");
$stmt->execute([$id]);
$row = $stmt->fetch();
// Tidak ketemu -> pesan error lalu redirect
if (!$row) { $_SESSION['err'] = 'Pelanggan tidak ditemukan.'; header('Location: index.php'); exit; }
// batas_kredit NULL (bukan reseller) jadi '0'
if ($row['batas_kredit'] === null) $row['batas_kredit'] = '0';

// $errors = pesan validasi
$errors = [];
// Jalan hanya saat form dikirim (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Ambil input form, trim() buang spasi
    $nama     = trim($_POST['nama_pelanggan'] ?? '');
    $kategori = $_POST['kategori'] ?? '';
    $telp     = trim($_POST['no_telepon'] ?? '');
    $alias    = trim($_POST['nama_alias'] ?? '');
    $toko     = trim($_POST['nama_toko'] ?? '');
    $kredit   = trim($_POST['batas_kredit'] ?? '0');

    // Validasi di sisi server
    if ($nama === '') $errors[] = 'Nama pelanggan wajib diisi.';
    if (!in_array($kategori, ['Perorangan', 'Reseller'], true)) $errors[] = 'Kategori tidak valid.';
    if (!preg_match('/^[0-9+]{8,15}$/', $telp)) $errors[] = 'No. telepon harus 8-15 digit angka.';
    if ($kategori === 'Reseller') {
        if ($toko === '') $errors[] = 'Nama toko wajib diisi untuk reseller.';
    }

    // Simpan kalau tidak ada error
    if (!$errors) {
        try {
            // Transaksi: semua query berhasil atau batal semua
            $pdo->beginTransaction();

            $pdo->prepare("UPDATE pelanggan SET nama_pelanggan = ?, kategori = ?, no_telepon = ? WHERE id_pelanggan = ?")
                ->execute([$nama, $kategori, $telp, $id]);

            // Hapus data subtype lama lalu isi ulang sesuai kategori
            $pdo->prepare("DELETE FROM perorangan WHERE id_pelanggan = ?")->execute([$id]);
            $pdo->prepare("DELETE FROM reseller WHERE id_pelanggan = ?")->execute([$id]);

            if ($kategori === 'Reseller') {
                $pdo->prepare("INSERT INTO reseller (id_pelanggan, nama_toko) VALUES (?,?)")
                    ->execute([$id, $toko]);
            } else {
                $pdo->prepare("INSERT INTO perorangan (id_pelanggan, nama_alias) VALUES (?,?)")
                    ->execute([$id, $alias !== '' ? $alias : null]);
            }

            // Simpan permanen + pesan sukses + redirect
            $pdo->commit();
            $_SESSION['msg'] = "Pelanggan $id berhasil diubah.";
            header('Location: index.php'); exit;
        } catch (PDOException $e) {
            // Gagal -> batalkan; 23505 = nomor telepon duplikat
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = $e->getCode() === '23505' ? 'No. telepon sudah dipakai pelanggan lain.' : 'Gagal menyimpan: ' . $e->getMessage();
        }
    }
    // Kalau error, isi form dengan isian terakhir user
    $row['nama_pelanggan'] = $nama; $row['kategori'] = $kategori; $row['no_telepon'] = $telp;
    $row['nama_alias'] = $alias; $row['nama_toko'] = $toko; $row['batas_kredit'] = $kredit;
}
// Header dimuat setelah logika karena redirect tidak boleh setelah ada output
require '../layout/header.php';
?>
<h2>Edit Pelanggan <?= h($id) ?></h2>
<?php // Pesan error ?>
<?php foreach ($errors as $e): ?><div class="alert err"><?= h($e) ?></div><?php endforeach; ?>
<form method="post">
<?php // Hidden input bawa ID ?>
 <input type="hidden" name="id" value="<?= h($id) ?>">

 <label>Nama Pelanggan</label>
 <input type="text" name="nama_pelanggan" value="<?= h($row['nama_pelanggan']) ?>" required>

 <label>Kategori</label>
<?php // Ganti kategori -> toggle() atur bagian form yang tampil ?>
 <select name="kategori" id="kategori" onchange="toggle()">
   <option value="Perorangan" <?= $row['kategori']==='Perorangan' ? 'selected' : '' ?>>Perorangan</option>
   <option value="Reseller"   <?= $row['kategori']==='Reseller' ? 'selected' : '' ?>>Reseller</option>
 </select>

 <label>No. Telepon</label>
 <input type="text" name="no_telepon" value="<?= h($row['no_telepon']) ?>" required>

<?php // Bagian Perorangan ?>
 <div id="box-perorangan">
  <label>Nama Alias (opsional)</label>
  <input type="text" name="nama_alias" value="<?= h($row['nama_alias']) ?>">
 </div>
<?php // Bagian Reseller (awalnya tersembunyi) ?>
 <div id="box-reseller" style="display:none">
  <label>Nama Toko</label>
  <input type="text" name="nama_toko" value="<?= h($row['nama_toko']) ?>">
 </div>

 <p><button class="btn" type="submit">Update</button>
    <a class="btn btn-gray" href="index.php">Batal</a></p>
</form>
<?php // JavaScript: toggle() tampil/sembunyikan bagian form ?>
<script>
function toggle() {
  // r = true kalau kategori Reseller
  var r = document.getElementById('kategori').value === 'Reseller';
  document.getElementById('box-reseller').style.display = r ? 'block' : 'none';
  document.getElementById('box-perorangan').style.display = r ? 'none' : 'block';
}
// Jalankan sekali saat halaman dimuat
toggle();
</script>
<?php // Tutup halaman ?>
<?php require '../layout/footer.php'; ?>
