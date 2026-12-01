<?php
// Proses ubah status pesanan (tanpa HTML), lalu kembali ke halaman antrean.
// Mulai session (untuk pesan flash)
session_start();
require '../config/db.php';

// Peta status pesanan -> status produksi (sekaligus daftar status yang valid)
$peta = [
    'Antrean'          => 'Menunggu Adonan',
    'Sedang Digoreng'  => 'Penggorengan',
    'Sedang Ditopping' => 'Pendinginan & Topping',
    'Siap Diambil'     => 'Selesai Produksi',
    'Selesai'          => 'Selesai Produksi',
];

// Hanya proses kalau dikirim lewat POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? '';
    $status = $_POST['status'] ?? '';

    // Tolak status yang tidak valid
    if (!isset($peta[$status])) {
        $_SESSION['err'] = 'Status tidak valid.';
    } else {
        try {
            // Transaksi: kedua UPDATE berhasil bersama atau dibatalkan bersama
            $pdo->beginTransaction();
            // Prepared statement (mencegah SQL injection)
            $up = $pdo->prepare("UPDATE pesanan SET status_pesanan = ? WHERE id_pesanan = ?");
            $up->execute([$status, $id]);
            // Tidak ada baris berubah = pesanan tidak ketemu
            if ($up->rowCount() === 0) throw new Exception('Pesanan tidak ditemukan.');

            // Samakan status produksi semua item
            $pdo->prepare("UPDATE detail_pesanan SET status_produksi = ? WHERE id_pesanan = ?")
                ->execute([$peta[$status], $id]);
            // Simpan permanen + pesan sukses
            $pdo->commit();
            $_SESSION['msg'] = "Status pesanan $id diubah menjadi \"$status\".";
        // Kalau error: batalkan perubahan + simpan pesan error
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $_SESSION['err'] = 'Gagal mengubah status: ' . $e->getMessage();
        }
    }
}
// Redirect ke antrean (supaya refresh tidak kirim ulang form)
header('Location: index.php');
