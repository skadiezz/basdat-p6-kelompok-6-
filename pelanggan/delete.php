<?php
// Hapus satu pelanggan (tanpa tampilan), lalu redirect ke index.php.
// Hanya terima POST dari tombol Hapus
// Mulai session (untuk pesan flash)
session_start();
require '../config/db.php';

// Hanya proses kalau POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? '';
    try {
        // Prepared statement (aman dari SQL injection)
        $pdo->prepare("DELETE FROM pelanggan WHERE id_pelanggan = ?")->execute([$id]);
        $_SESSION['msg'] = "Pelanggan $id berhasil dihapus.";
    } catch (PDOException $e) {
        // 23503 = pelanggan masih punya pesanan, tidak boleh dihapus
        $_SESSION['err'] = $e->getCode() === '23503'
            ? 'Pelanggan tidak bisa dihapus karena masih punya pesanan.'
            : 'Gagal menghapus: ' . $e->getMessage();
    }
}
// Kembali ke daftar pelanggan
header('Location: index.php');
