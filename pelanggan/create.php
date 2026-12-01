<?php
// Tambah pelanggan baru (Perorangan atau Reseller).
// GET = tampilkan form, POST = validasi lalu simpan

// Mulai session (untuk pesan flash)
session_start();
// Muat koneksi $pdo, h(), dan next_id()
require '../config/db.php';

// $errors = pesan validasi; $d = nilai form (default, lalu diisi input user)
$errors = [];
$d = ['nama'=>'','kategori'=>'Perorangan','telp'=>'','alias'=>'','toko'=>'','kredit'=>'','pakai_kredit'=>false];

// Jalan hanya saat form dikirim (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Ambil input form, trim() buang spasi
    $d['nama']     = trim($_POST['nama_pelanggan'] ?? '');
    $d['kategori'] = $_POST['kategori'] ?? '';
    $d['telp']     = trim($_POST['no_telepon'] ?? '');
    $d['alias']    = trim($_POST['nama_alias'] ?? '');
    $d['toko']     = trim($_POST['nama_toko'] ?? '');
    $d['pakai_kredit'] = isset($_POST['pakai_kredit']);
    $d['kredit']   = $d['pakai_kredit'] ? trim($_POST['batas_kredit'] ?? '') : '0';   // tidak dicentang = tanpa kredit

    // Validasi di sisi server
    if ($d['nama'] === '') $errors[] = 'Nama pelanggan wajib diisi.';
    if (!in_array($d['kategori'], ['Perorangan', 'Reseller'], true)) $errors[] = 'Kategori tidak valid.';
    // Telepon: angka/+, 8-15 karakter
    if (!preg_match('/^[0-9+]{8,15}$/', $d['telp'])) $errors[] = 'No. telepon harus 8-15 digit angka.';
    // Reseller: nama toko wajib, kredit (kalau dipakai) harus > 0
    if ($d['kategori'] === 'Reseller') {
        if ($d['toko'] === '') $errors[] = 'Nama toko wajib diisi untuk reseller.';
        if ($d['pakai_kredit'] && (!is_numeric($d['kredit']) || $d['kredit'] <= 0)) $errors[] = 'Batas kredit harus lebih dari 0 jika kredit diberikan.';
    }

    // Simpan kalau tidak ada error
    if (!$errors) {
        // Tangkap error database
        try {
            // Transaksi: insert pelanggan dan subtype harus berhasil bersama
            $pdo->beginTransaction();
            // Buat ID baru, mis. PLG001
            $id = next_id($pdo, 'pelanggan', 'id_pelanggan', 'PLG', 3);

            // Prepared statement (aman dari SQL injection)
            $pdo->prepare("INSERT INTO pelanggan (id_pelanggan, nama_pelanggan, kategori, no_telepon) VALUES (?,?,?,?)")
                ->execute([$id, $d['nama'], $d['kategori'], $d['telp']]);

            // Isi tabel sesuai kategori
            if ($d['kategori'] === 'Reseller') {
                $pdo->prepare("INSERT INTO reseller (id_pelanggan, nama_toko, batas_kredit) VALUES (?,?,?)")
                    ->execute([$id, $d['toko'], $d['kredit']]);
            } else {
                $pdo->prepare("INSERT INTO perorangan (id_pelanggan, nama_alias) VALUES (?,?)")
                    ->execute([$id, $d['alias'] !== '' ? $d['alias'] : null]);
            }
            // Simpan permanen
            $pdo->commit();
            // Pesan sukses untuk index.php
            $_SESSION['msg'] = "Pelanggan $id berhasil ditambahkan.";
            // Redirect setelah simpan (refresh tidak kirim ulang) + exit supaya script berhenti
            header('Location: index.php'); exit;
        } catch (PDOException $e) {
            // Gagal -> batalkan semua perubahan
            if ($pdo->inTransaction()) $pdo->rollBack();
            // 23505 = nomor telepon sudah dipakai
            $errors[] = $e->getCode() === '23505' ? 'No. telepon sudah terdaftar.' : 'Gagal menyimpan: ' . $e->getMessage();
        }
    }
}
// Header dimuat setelah logika karena redirect tidak boleh setelah ada output
require '../layout/header.php';
?>
<?php // Tampilkan pesan error ?>
<?php foreach ($errors as $e): ?><div class="alert err"><?= h($e) ?></div><?php endforeach; ?>
<?php // Form kirim ke halaman ini sendiri, nilai lama diisi ulang ?>
<form method="post">
 <label>Nama Pelanggan</label>
 <input type="text" name="nama_pelanggan" value="<?= h($d['nama']) ?>" required>

 <label>Kategori</label>
<?php // Ganti kategori -> toggle() atur bagian form yang tampil ?>
 <select name="kategori" id="kategori" onchange="toggle()">
   <option value="Perorangan" <?= $d['kategori']==='Perorangan' ? 'selected' : '' ?>>Perorangan</option>
   <option value="Reseller"   <?= $d['kategori']==='Reseller' ? 'selected' : '' ?>>Reseller</option>
 </select>

 <label>No. Telepon</label>
 <input type="text" name="no_telepon" value="<?= h($d['telp']) ?>" required>

<?php // Bagian Perorangan ?>
 <div id="box-perorangan">
  <label>Nama Alias (opsional)</label>
  <input type="text" name="nama_alias" value="<?= h($d['alias']) ?>">
 </div>
<?php // Bagian Reseller (awalnya tersembunyi) ?>
 <div id="box-reseller" style="display:none">
  <label>Nama Toko</label>
  <input type="text" name="nama_toko" value="<?= h($d['toko']) ?>">
  <label><input type="checkbox" name="pakai_kredit" id="pakai_kredit" value="1" onchange="toggle()"
         <?= $d['pakai_kredit'] ? 'checked' : '' ?> style="width:auto;margin-right:8px">Beri fasilitas kredit</label>
<?php // Batas kredit muncul kalau checkbox dicentang ?>
  <div id="box-kredit" style="display:none">
   <label>Batas Kredit (Rp)</label>
   <input type="number" name="batas_kredit" value="<?= h($d['pakai_kredit'] ? $d['kredit'] : '') ?>" min="1" step="1">
  </div>
 </div>

 <p><button class="btn" type="submit">Simpan</button>
    <a class="btn btn-gray" href="index.php">Batal</a></p>
</form>
<?php // JavaScript: toggle() tampil/sembunyikan bagian form ?>
<script>
function toggle() {
  // r = true kalau kategori Reseller
  var r = document.getElementById('kategori').value === 'Reseller';
  document.getElementById('box-reseller').style.display = r ? 'block' : 'none';
  document.getElementById('box-perorangan').style.display = r ? 'none' : 'block';
  document.getElementById('box-kredit').style.display = (r && document.getElementById('pakai_kredit').checked) ? 'block' : 'none';
}
// Jalankan sekali saat halaman dimuat
toggle();
</script>
<?php // Tutup halaman ?>
<?php require '../layout/footer.php'; ?>
