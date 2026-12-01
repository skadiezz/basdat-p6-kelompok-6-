<?php
// Ubah pesanan: ambil data lama -> form terisi (GET) -> validasi + update dalam transaksi (POST) -> redirect.
// Form memakai _form.php yang sama dengan create.php
session_start();
require '../config/db.php';
require '_helpers.php';
require '../pembayaran/_helpers.php';

// ID pesanan dari URL atau input hidden
$id = $_GET['id'] ?? $_POST['id'] ?? '';
// Ambil pesanan; kalau tidak ada, pesan error lalu kembali ke daftar
$st = $pdo->prepare("SELECT * FROM pesanan WHERE id_pesanan = ?");
$st->execute([$id]);
$row = $st->fetch();
if (!$row) { $_SESSION['err'] = 'Pesanan tidak ditemukan.'; header('Location: index.php'); exit; }

// Total pembayaran yang sudah masuk untuk pesanan ini
$st = $pdo->prepare("SELECT COALESCE(SUM(nominal), 0) FROM pembayaran WHERE id_pesanan = ?");
$st->execute([$id]);
$dibayarIni = (float)$st->fetchColumn();

// Item hanya boleh diubah selama pesanan masih 'Antrean'
$lockItems = $row['status_pesanan'] !== 'Antrean';

// Ambil item pesanan yang tersimpan untuk form
$st = $pdo->prepare("SELECT id_donat, jumlah, subtotal FROM detail_pesanan WHERE id_pesanan = ? ORDER BY id_donat");
$st->execute([$id]);
$rowsForm = $st->fetchAll();

// Data dropdown + nilai awal form dari database
// Format waktu disesuaikan untuk input datetime-local
$produkList = load_produk($pdo);
$pelangganList = load_pelanggan($pdo);
$totalTersimpan = $row['total_harga'];
$errors = [];
$d = [
    'id_pelanggan'   => $row['id_pelanggan'],
    'waktu_ambil'    => date('Y-m-d\TH:i', strtotime($row['waktu_ambil'])),
    'status_pesanan' => $row['status_pesanan'],
];

// Jalan hanya saat form dikirim (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Cek masa lalu hanya kalau waktu ambil diubah
    $waktuBerubah = ($_POST['waktu_ambil'] ?? '') !== $d['waktu_ambil'];
    // Validasi di server (item divalidasi hanya kalau tidak terkunci)
    [$errors, $data, $items, $total] = parse_pesanan($pdo, $_POST, $waktuBerubah, !$lockItems);
    $d['id_pelanggan']   = $data['id_pelanggan'];
    $d['waktu_ambil']    = $data['waktu_ambil'];
    $d['status_pesanan'] = $data['status_pesanan'];
    if (!$lockItems) $rowsForm = rows_from_post($_POST) ?: $rowsForm;
    // Total baru tidak boleh lebih kecil dari yang sudah dibayar
    if (!$errors && !$lockItems && $total < $dibayarIni - 0.001) {
        $errors[] = 'Total pesanan tidak boleh lebih kecil dari pembayaran yang sudah masuk (' . rp($dibayarIni) . ').';
    }
    // Cek batas kredit reseller (pesanan ini dikecualikan dari tagihan lama)
    if (!$errors && !$lockItems && ($pesanKredit = cek_kredit($pdo, $data['id_pelanggan'], (float)$total, $dibayarIni, trim($id)))) $errors[] = $pesanKredit;

    if (!$errors) {
        try {
            // Transaksi: header dan item berhasil semua atau batal semua
            $pdo->beginTransaction();
            // Item terkunci: hanya pelanggan, waktu, dan status yang diupdate
            if ($lockItems) {
                $pdo->prepare("UPDATE pesanan SET id_pelanggan = ?, waktu_ambil = ?, status_pesanan = ? WHERE id_pesanan = ?")
                    ->execute([$data['id_pelanggan'], $data['waktu_sql'], $data['status_pesanan'], $id]);
            // Item boleh diubah: update header + total baru
            } else {
                $pdo->prepare("UPDATE pesanan SET id_pelanggan = ?, waktu_ambil = ?, status_pesanan = ?, total_harga = ? WHERE id_pesanan = ?")
                    ->execute([$data['id_pelanggan'], $data['waktu_sql'], $data['status_pesanan'], $total, $id]);
                // Ganti semua item lama dengan item baru
                $pdo->prepare("DELETE FROM detail_pesanan WHERE id_pesanan = ?")->execute([$id]);
                $ins = $pdo->prepare("INSERT INTO detail_pesanan (id_pesanan, id_donat, jumlah, subtotal) VALUES (?, ?, ?, ?)");
                foreach ($items as $it) {
                    $ins->execute([$id, $it['id_donat'], $it['jumlah'], $it['subtotal']]);
                }
                sync_status_pembayaran($pdo, trim($id));   // total berubah, status pembayaran ikut disesuaikan
            }
            $pdo->commit();
            // Pesan sukses + redirect
            $_SESSION['msg'] = "Pesanan $id berhasil diubah.";
            header('Location: index.php'); exit;
        // Gagal -> batalkan transaksi + tampilkan error
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = 'Gagal menyimpan: ' . $e->getMessage();
        }
    }
}

// Set mode form, lalu tampilkan header + form + footer
$mode = 'edit';
require '../layout/header.php';
?>
<?php require '_form.php'; ?>
<?php require '../layout/footer.php'; ?>
