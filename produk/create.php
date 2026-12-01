<?php
// Tambah produk (Create): tampilkan form -> validasi (POST) -> simpan -> redirect.
// Logika POST ada di atas header.php karena redirect tidak boleh setelah ada output
session_start();
require '../config/db.php';

// $errors = pesan validasi; $nama dan $harga = nilai awal form
$errors = [];
$nama = ''; $harga = '';

// Jalan hanya saat form dikirim (POST), trim() buang spasi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama  = trim($_POST['nama_varian'] ?? '');
    $harga = trim($_POST['harga_jual'] ?? '');

    // Validasi di sisi server
    if ($nama === '') $errors[] = 'Nama varian wajib diisi.';
    if (!is_numeric($harga) || $harga <= 0) $errors[] = 'Harga harus angka lebih dari 0.';

    // Simpan kalau tidak ada error
    if (!$errors) {
        try {
            // Buat ID baru, mis. DNT04
            $id = next_id($pdo, 'produk_donat', 'id_donat', 'DNT', 2);
            // Prepared statement (aman dari SQL injection)
            $stmt = $pdo->prepare("INSERT INTO produk_donat (id_donat, nama_varian, harga_jual) VALUES (?, ?, ?)");
            $stmt->execute([$id, $nama, $harga]);
            // Pesan sukses lewat session, redirect, lalu exit
            $_SESSION['msg'] = "Produk $id berhasil ditambahkan.";
            header('Location: index.php'); exit;
        // Tangkap error database
        } catch (PDOException $e) {
            // 23505 = nama varian kembar
            $errors[] = $e->getCode() === '23505' ? 'Nama varian sudah ada.' : 'Gagal menyimpan: ' . $e->getMessage();
        }
    }
}
// Header dimuat setelah logika POST
require '../layout/header.php';
?>
<?php // Pesan error ?>
<?php foreach ($errors as $e): ?><div class="alert err"><?= h($e) ?></div><?php endforeach; ?>
<?php // Form tambah produk (kirim ke halaman ini sendiri) ?>
<form method="post">
 <label>Nama Varian</label>
 <input type="text" name="nama_varian" value="<?= h($nama) ?>" required>
 <label>Harga (Rp)</label>
 <input type="number" name="harga_jual" value="<?= h($harga) ?>" min="1" step="1" required>
 <p><button class="btn" type="submit">Simpan</button>
    <a class="btn btn-gray" href="index.php">Batal</a></p>
</form>
<?php require '../layout/footer.php'; ?>
