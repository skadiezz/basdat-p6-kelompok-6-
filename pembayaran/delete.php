<?php
// Hapus satu pembayaran lalu sinkronkan ulang status pembayaran pesanannya (tanpa tampilan).
// Mulai session (untuk pesan flash)
session_start();
require '../config/db.php';
require '_helpers.php';

// Hanya proses kalau POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = trim($_POST['id'] ?? '');
    try {
        // Transaksi: hapus + update status harus berhasil bersama
        $pdo->beginTransaction();
        // Cari dulu pesanan milik pembayaran ini (untuk sinkron status)
        $st = $pdo->prepare("SELECT id_pesanan FROM pembayaran WHERE id_pembayaran = ?");
        $st->execute([$id]);
        $idPesanan = $st->fetchColumn();
        // Tidak ketemu -> lempar exception ke catch
        if (!$idPesanan) throw new Exception('Pembayaran tidak ditemukan.');

        // Hapus pembayaran, lalu hitung ulang status sisanya
        $pdo->prepare("DELETE FROM pembayaran WHERE id_pembayaran = ?")->execute([$id]);
        sync_status_pembayaran($pdo, trim($idPesanan));
        // Simpan permanen
        $pdo->commit();
        $_SESSION['msg'] = "Pembayaran $id berhasil dihapus.";
    // Gagal -> batalkan + simpan pesan error
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $_SESSION['err'] = 'Gagal menghapus: ' . $e->getMessage();
    }
}
// Kembali ke daftar pembayaran
header('Location: index.php');
