<?php
// Ubah produk (Update): ambil data -> form terisi -> validasi + UPDATE (POST) -> redirect.
session_start();
require '../config/db.php';

// ID dari URL atau input hidden
$id = $_GET['id'] ?? $_POST['id'] ?? '';
// Ambil data produk; kalau tidak ada, kembali ke daftar dengan pesan error
$stmt = $pdo->prepare("SELECT * FROM produk_donat WHERE id_donat = ?");
$stmt->execute([$id]);
$row = $stmt->fetch();
if (!$row) { $_SESSION['err'] = 'Produk tidak ditemukan.'; header('Location: index.php'); exit; }

// Proses form saat POST: validasi lalu UPDATE
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama  = trim($_POST['nama_varian'] ?? '');
    $harga = trim($_POST['harga_jual'] ?? '');
    if ($nama === '') $errors[] = 'Nama varian wajib diisi.';
    if (!is_numeric($harga) || $harga <= 0) $errors[] = 'Harga harus angka lebih dari 0.';

    if (!$errors) {
        try {
            // UPDATE dengan prepared statement
            $up = $pdo->prepare("UPDATE produk_donat SET nama_varian = ?, harga_jual = ? WHERE id_donat = ?");
            $up->execute([$nama, $harga, $id]);
            $_SESSION['msg'] = "Produk $id berhasil diubah.";
            header('Location: index.php'); exit;
        } catch (PDOException $e) {
            $errors[] = $e->getCode() === '23505' ? 'Nama varian sudah ada.' : 'Gagal menyimpan: ' . $e->getMessage();
        }
    }
    // Kalau error, isi form dengan input terakhir user
    $row['nama_varian'] = $nama; $row['harga_jual'] = $harga;
}
// Header dimuat setelah logika POST
require '../layout/header.php';
?>
<?php foreach ($errors as $e): ?><div class="alert err"><?= h($e) ?></div><?php endforeach; ?>
<?php // Form ubah produk (kolom ID hanya tampilan, ID dikirim lewat hidden input) ?>
<form method="post">
 <input type="hidden" name="id" value="<?= h($id) ?>">
 <label>ID Produk</label>
 <input type="text" value="<?= h($id) ?>" disabled>
 <label>Nama Varian</label>
 <input type="text" name="nama_varian" value="<?= h($row['nama_varian']) ?>" required>
 <label>Harga (Rp)</label>
 <input type="number" name="harga_jual" value="<?= h($row['harga_jual']) ?>" min="1" step="1" required>
 <p><button class="btn" type="submit">Update</button>
    <a class="btn btn-gray" href="index.php">Batal</a></p>
</form>
<?php require '../layout/footer.php'; ?>
