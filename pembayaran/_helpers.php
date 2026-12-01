<?php
// Fungsi bantu modul pembayaran (di-require file lain)
// Zona waktu WIB
date_default_timezone_set('Asia/Jakarta');

// rp(): format rupiah, mis. 15000 -> 'Rp 15.000'
function rp($n): string { return 'Rp ' . number_format((float)$n, 0, ',', '.'); }

// status_bayar(): tentukan status tagihan (Belum Bayar / DP / Lunas); 0.001 = toleransi pembulatan
function status_bayar(float $total, float $dibayar): string {
    if ($dibayar <= 0) return 'Belum Bayar';
    if ($dibayar + 0.001 >= $total) return 'Lunas';
    return 'DP / Sebagian';
}

// badge_bayar(): escape teks status agar aman di HTML (cegah XSS)
function badge_bayar(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

// sync_status_pembayaran(): hitung ulang status tiap pembayaran milik satu pesanan (Lunas / DP)
// SUM() OVER = jumlah kumulatif; kalau sudah >= total_harga berarti Lunas
// Dipanggil setelah tambah/hapus pembayaran
function sync_status_pembayaran(PDO $pdo, string $idPesanan): void {
    $pdo->prepare("
        UPDATE pembayaran p
        SET status = CASE WHEN x.kum >= ps.total_harga THEN 'Lunas' ELSE 'DP / Sebagian' END
        FROM (SELECT id_pembayaran,
                     SUM(nominal) OVER (ORDER BY tanggal_bayar, id_pembayaran) AS kum
              FROM pembayaran WHERE id_pesanan = ?) x,
             pesanan ps
        WHERE p.id_pembayaran = x.id_pembayaran AND ps.id_pesanan = p.id_pesanan
    ")->execute([$idPesanan]);
}
