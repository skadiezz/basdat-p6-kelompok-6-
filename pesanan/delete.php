<?php
// Hapus satu pesanan (tanpa tampilan), lalu redirect ke daftar pesanan.
session_start();
require '../config/db.php';

// Hanya terima POST supaya tidak terhapus lewat link
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? '';
    try {
        // Prepared statement; pesan hasil disimpan di session
        $pdo->prepare("DELETE FROM pesanan WHERE id_pesanan = ?")->execute([$id]);
        $_SESSION['msg'] = "Pesanan $id berhasil dihapus.";
    } catch (PDOException $e) {
        // 23503 = pesanan masih dipakai tabel lain (pembayaran), jadi ditolak database
        $_SESSION['err'] = in_array($e->getCode(), ['23503', '23001'], true)
            ? 'Pesanan tidak bisa dihapus karena sudah ada pembayaran.'
            : 'Gagal menghapus: ' . $e->getMessage();
    }
}
// Kembali ke daftar pesanan
header('Location: index.php');
