<?php
// Hapus produk (tanpa tampilan), menerima POST dari tombol Hapus.
// Mulai session (untuk pesan flash)
session_start();
require '../config/db.php';

// Hanya proses kalau POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? '';
    try {
        // DELETE dengan prepared statement
        $stmt = $pdo->prepare("DELETE FROM produk_donat WHERE id_donat = ?");
        $stmt->execute([$id]);
        $_SESSION['msg'] = "Produk $id berhasil dihapus.";
    // 23503 = produk masih dipakai di detail_pesanan, jadi tidak boleh dihapus
    } catch (PDOException $e) {
        $_SESSION['err'] = $e->getCode() === '23503'
            ? 'Produk tidak bisa dihapus karena sudah dipakai di pesanan.'
            : 'Gagal menghapus: ' . $e->getMessage();
    }
}
// Kembali ke daftar produk
header('Location: index.php');
