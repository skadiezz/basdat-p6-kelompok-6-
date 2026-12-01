<?php
// Laporan: rekap pembayaran masuk dan penjualan per varian, per minggu atau bulan (?periode=minggu/bulan).
require '../layout/header.php';
// Pinjam fungsi rp() untuk format "Rp 1.000"
require '../pembayaran/_helpers.php';

// Baca periode dari URL (default minggu); $trunc dipakai di DATE_TRUNC
$bulan = (($_GET['periode'] ?? 'minggu') === 'bulan');
$trunc = $bulan ? 'month' : 'week';

// Singkatan nama bulan untuk label
$nama_bln = [1=>'Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
// Ubah tanggal awal periode jadi label, mis. "Des 2026" atau "30 Nov - 6 Des 2026"
function label_periode(string $ts, bool $bulan, array $nb): string {
    $t = strtotime($ts);
    if ($bulan) return $nb[(int)date('n', $t)] . ' ' . date('Y', $t);
    $e = strtotime('+6 days', $t);
    return date('j', $t) . ' ' . $nb[(int)date('n', $t)] . ' - ' . date('j', $e) . ' ' . $nb[(int)date('n', $e)] . ' ' . date('Y', $e);
}

// Total pembayaran per periode (DATE_TRUNC = potong tanggal ke awal minggu/bulan)
$bayar = $pdo->query("
  SELECT DATE_TRUNC('$trunc', tanggal_bayar) AS periode, COUNT(*) AS jumlah, SUM(nominal) AS total
  FROM pembayaran
  GROUP BY 1
  ORDER BY 1 DESC
")->fetchAll();

// Total pcs dan pendapatan per varian per periode
$donat = $pdo->query("
  SELECT DATE_TRUNC('$trunc', ps.tanggal_pesan) AS periode, pr.nama_varian,
         SUM(d.jumlah) AS pcs, SUM(d.subtotal) AS pendapatan
  FROM detail_pesanan d
  JOIN pesanan ps ON ps.id_pesanan = d.id_pesanan
  JOIN produk_donat pr ON pr.id_donat = d.id_donat
  GROUP BY 1, pr.nama_varian
  ORDER BY 1 DESC, pcs DESC
")->fetchAll();

// Jumlahkan seluruh total pembayaran
$total_masuk = array_sum(array_map(fn($r) => (float)$r['total'], $bayar));
?>
<?php // Tombol pilih periode ?>
<p>
 Periode:
 <a class="btn <?= $bulan ? 'btn-gray' : '' ?>" href="?periode=minggu">Mingguan</a>
 <a class="btn <?= $bulan ? '' : 'btn-gray' ?>" href="?periode=bulan">Bulanan</a>
</p>

<?php // Tabel 1: pembayaran per periode + total keseluruhan ?>
<table>
 <tr><th>Periode</th><th>Jumlah Transaksi</th><th>Total Pembayaran</th></tr>
 <?php if (!$bayar): ?><tr><td colspan="3">Belum ada pembayaran.</td></tr><?php endif; ?>
 <?php foreach ($bayar as $r): ?>
  <tr>
   <td><?= h(label_periode($r['periode'], $bulan, $nama_bln)) ?></td>
   <td><?= h($r['jumlah']) ?></td>
   <td><?= rp($r['total']) ?></td>
  </tr>
 <?php endforeach; ?>
 <tr><th colspan="2">Total Keseluruhan</th><th><?= rp($total_masuk) ?></th></tr>
</table>

<?php // Tabel 2: penjualan per varian (label periode hanya di baris pertama tiap periode) ?>
<table>
 <tr><th>Periode</th><th>Varian</th><th>Terjual (pcs)</th><th>Pendapatan</th></tr>
 <?php if (!$donat): ?><tr><td colspan="4">Belum ada pesanan.</td></tr><?php endif; ?>
 <?php $prev = null; foreach ($donat as $r):
   $lbl = label_periode($r['periode'], $bulan, $nama_bln); ?>
  <tr>
   <td><?= $lbl !== $prev ? '<strong>' . h($lbl) . '</strong>' : '' ?></td>
   <td><?= h($r['nama_varian']) ?></td>
   <td><?= h($r['pcs']) ?></td>
   <td><?= rp($r['pendapatan']) ?></td>
  </tr>
 <?php $prev = $lbl; endforeach; ?>
</table>
<?php require '../layout/footer.php'; ?>
