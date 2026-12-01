<?php
// Catat pembayaran untuk satu pesanan (bisa DP / cicilan).
// GET = tampilkan form, POST = validasi nominal lalu simpan

// Mulai session (untuk pesan flash)
session_start();
require '../config/db.php';
// Muat fungsi bantu: rp(), sync_status_pembayaran()
require '_helpers.php';

// ID pesanan dari URL atau input hidden
$id = trim($_GET['id'] ?? $_POST['id'] ?? '');
// Ambil data pesanan + nama pelanggan + total yang sudah dibayar
$st = $pdo->prepare("
  SELECT ps.id_pesanan, ps.total_harga, pl.nama_pelanggan,
         COALESCE((SELECT SUM(nominal) FROM pembayaran WHERE id_pesanan = ps.id_pesanan), 0) AS dibayar
  FROM pesanan ps JOIN pelanggan pl ON pl.id_pelanggan = ps.id_pelanggan
  WHERE ps.id_pesanan = ?");
$st->execute([$id]);
$p = $st->fetch();
// Pesanan tidak ada -> pesan error lalu redirect
if (!$p) { $_SESSION['err'] = 'Pesanan tidak ditemukan.'; header('Location: index.php'); exit; }

// Sisa tagihan = total - dibayar; kalau 0 berarti sudah lunas
$sisa = (float)$p['total_harga'] - (float)$p['dibayar'];
if ($sisa <= 0) { $_SESSION['err'] = "Pesanan $id sudah lunas."; header('Location: index.php'); exit; }

// Nominal awal di form = seluruh sisa tagihan
$errors = [];
$nominal = (string)round($sisa, 2);

// Jalan hanya saat form dikirim (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nominal = trim($_POST['nominal'] ?? '');
    // Validasi: nominal harus angka > 0 dan tidak melebihi sisa
    if (!is_numeric($nominal) || (float)$nominal <= 0) {
        $errors[] = 'Nominal harus berupa angka lebih dari 0.';
    } elseif ((float)$nominal > $sisa + 0.001) {
        $errors[] = 'Nominal melebihi sisa tagihan (' . rp($sisa) . ').';
    }

    // Kalau valid, simpan dalam transaksi
    if (!$errors) {
        try {
            // Mulai transaksi
            $pdo->beginTransaction();
            // Buat ID pembayaran baru, mis. BYR00001
            $idBayar = next_id($pdo, 'pembayaran', 'id_pembayaran', 'BYR', 5);
            // Status sementara, langsung dikoreksi oleh sync_status_pembayaran()
            $pdo->prepare("INSERT INTO pembayaran (id_pembayaran, id_pesanan, nominal, status) VALUES (?, ?, ?, 'DP / Sebagian')")
                ->execute([$idBayar, $id, $nominal]);
            // Hitung ulang status pembayaran pesanan ini (Lunas kalau sudah penuh)
            sync_status_pembayaran($pdo, $id);
            // Simpan permanen + pesan sukses + redirect
            $pdo->commit();
            $_SESSION['msg'] = "Pembayaran $idBayar sebesar " . rp($nominal) . " untuk pesanan $id berhasil dicatat.";
            header('Location: index.php'); exit;
        } catch (PDOException $e) {
            // Error -> batalkan perubahan
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = 'Gagal menyimpan: ' . $e->getMessage();
        }
    }
}
// Header dimuat setelah logika karena redirect tidak boleh setelah ada output
require '../layout/header.php';
?>
<?php // Pesan error ?>
<?php foreach ($errors as $e): ?><div class="alert err"><?= h($e) ?></div><?php endforeach; ?>

<?php // Ringkasan tagihan ?>
<table style="max-width:480px;margin-bottom:16px">
 <tr><th>Pesanan</th><td><?= h($id) ?></td></tr>
 <tr><th>Pelanggan</th><td><?= h($p['nama_pelanggan']) ?></td></tr>
 <tr><th>Total Tagihan</th><td><?= rp($p['total_harga']) ?></td></tr>
 <tr><th>Sudah Dibayar</th><td><?= rp($p['dibayar']) ?></td></tr>
 <tr><th>Sisa</th><td><strong><?= rp($sisa) ?></strong></td></tr>
</table>

<?php // Form pembayaran (min/max hanya batas di browser, server tetap validasi) ?>
<form method="post">
 <input type="hidden" name="id" value="<?= h($id) ?>">
 <label>Nominal Pembayaran (Rp)</label>
 <input type="number" name="nominal" value="<?= h($nominal) ?>" min="1" max="<?= h($sisa) ?>" step="any" required>
 <p><button class="btn" type="submit">Simpan Pembayaran</button>
    <a class="btn btn-gray" href="index.php">Batal</a></p>
</form>
<?php // Tutup halaman ?>
<?php require '../layout/footer.php'; ?>
