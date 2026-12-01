<?php
// Buat pesanan baru: tampilkan form (GET) -> validasi (POST) -> simpan dalam transaksi -> redirect ke daftar.
// Mulai session (untuk pesan flash)
session_start();
// Muat koneksi DB, helper pesanan, helper pembayaran
require '../config/db.php';
require '_helpers.php';
require '../pembayaran/_helpers.php';

// Data dropdown + nilai awal form
$produkList = load_produk($pdo);
$pelangganList = load_pelanggan($pdo);
$errors = [];
$d = ['id_pelanggan' => '', 'waktu_ambil' => '', 'status_pesanan' => 'Antrean', 'uang_muka' => ''];
$rowsForm = [['id_donat' => '', 'jumlah' => 1]];

// Jalan hanya saat form dikirim (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validasi + hitung total di server
    [$errors, $data, $items, $total] = parse_pesanan($pdo, $_POST, true);
    // Simpan input user ke $d supaya form tidak kosong saat error
    $d['id_pelanggan'] = $data['id_pelanggan'];
    $d['waktu_ambil']  = $data['waktu_ambil'];
    $rowsForm = rows_from_post($_POST) ?: $rowsForm;
    // Uang muka (opsional): dicatat sebagai pembayaran pertama
    $d['uang_muka'] = trim($_POST['uang_muka'] ?? '');
    $uangMuka = 0.0;
    // Validasi uang muka: hanya reseller, angka >= 0, tidak melebihi total
    if (!$errors && $data['reseller'] && $d['uang_muka'] !== '') {
        if (!is_numeric($d['uang_muka']) || (float)$d['uang_muka'] < 0) {
            $errors[] = 'Uang muka harus berupa angka 0 atau lebih.';
        } elseif ((float)$d['uang_muka'] > (float)$total + 0.001) {
            $errors[] = 'Uang muka tidak boleh melebihi total pesanan (' . rp($total) . ').';
        } else {
            $uangMuka = (float)$d['uang_muka'];
        }
    }
    // Cek batas kredit reseller; kalau ada pesan error, tambahkan ke daftar error
    if (!$errors && ($pesanKredit = cek_kredit($pdo, $data['id_pelanggan'], (float)$total, $uangMuka))) $errors[] = $pesanKredit;

    // Simpan kalau semua validasi lolos
    if (!$errors) {
        try {
            // Transaksi: pesanan + semua detailnya harus tersimpan bersama
            $pdo->beginTransaction();
            // Buat ID baru, mis. PSN00007
            $id = next_id($pdo, 'pesanan', 'id_pesanan', 'PSN', 5);

            // Simpan header pesanan (status awal selalu 'Antrean', total dari hitungan server)
            $pdo->prepare("INSERT INTO pesanan (id_pesanan, id_pelanggan, waktu_ambil, status_pesanan, total_harga)
                           VALUES (?, ?, ?, 'Antrean', ?)")
                ->execute([$id, $data['id_pelanggan'], $data['waktu_sql'], $total]);

            // Simpan tiap item ke detail_pesanan
            $ins = $pdo->prepare("INSERT INTO detail_pesanan (id_pesanan, id_donat, jumlah, subtotal) VALUES (?, ?, ?, ?)");
            foreach ($items as $it) {
                $ins->execute([$id, $it['id_donat'], $it['jumlah'], $it['subtotal']]);
            }
            // Kalau ada uang muka, catat sebagai pembayaran pertama
            if ($uangMuka > 0) {
                $idBayar = next_id($pdo, 'pembayaran', 'id_pembayaran', 'BYR', 5);
                $pdo->prepare("INSERT INTO pembayaran (id_pembayaran, id_pesanan, nominal, status) VALUES (?, ?, ?, 'DP / Sebagian')")
                    ->execute([$idBayar, $id, $uangMuka]);
                sync_status_pembayaran($pdo, $id);
            }
            // Simpan permanen
            $pdo->commit();

            // Pesan sukses untuk index.php
            $_SESSION['msg'] = "Pesanan $id berhasil dibuat. Total Rp " . number_format($total, 0, ',', '.')
                . ($uangMuka > 0 ? '. Uang muka ' . rp($uangMuka) . ' tercatat.' : '.');
            // Redirect (refresh tidak kirim ulang form) + exit
            header('Location: index.php'); exit;
        // Gagal -> batalkan transaksi + tampilkan error
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = 'Gagal menyimpan: ' . $e->getMessage();
        }
    }
}

// Set mode form, lalu tampilkan header + form + footer
$mode = 'create';
require '../layout/header.php';
?>
<?php require '_form.php'; ?>
<?php require '../layout/footer.php'; ?>
