<?php
// Form pesanan yang dipakai bersama create.php (mode 'create') dan edit.php (mode 'edit').
// Variabel dari pemanggil: $mode, $d, $rowsForm, $errors, $produkList, $pelangganList; opsional $id, $lockItems, $totalTersimpan

// Satu baris item (dropdown donat + jumlah + subtotal + tombol hapus), juga dipakai untuk <template>
// h() = escape HTML (cegah XSS); data-harga dipakai JavaScript untuk hitung subtotal
function render_item_row(array $produkList, string $sel = '', $jumlah = 1): void {
    echo '<tr class="item-row"><td><select name="id_donat[]" onchange="hitung()">';
    echo '<option value="" data-harga="0">-- Pilih donat --</option>';
    foreach ($produkList as $p) {
        // Tandai opsi yang sedang terpilih
        $selected = trim($p['id_donat']) === trim($sel) ? ' selected' : '';
        echo '<option value="' . h(trim($p['id_donat'])) . '" data-nama="' . h($p['nama_varian']) . '" data-harga="' . h($p['harga_jual']) . '"' . $selected . '>'
           . h($p['nama_varian']) . ' (Rp ' . number_format($p['harga_jual'], 0, ',', '.') . ')</option>';
    }
    echo '</select></td>';
    echo '<td><input type="number" name="jumlah[]" value="' . h($jumlah) . '" min="1" step="1" oninput="hitung()"></td>';
    echo '<td class="sub">Rp 0</td>';
    echo '<td><button type="button" class="btn btn-red" onclick="hapusBaris(this)">Hapus</button></td></tr>';
}

// Nilai bawaan kalau tidak diset pemanggil
$mode = $mode ?? 'create';
$lockItems = $lockItems ?? false;
?>
<?php // Pesan error validasi ?>
<?php foreach ($errors as $e): ?><div class="alert err"><?= h($e) ?></div><?php endforeach; ?>

<?php // Form dikirim ke halaman ini sendiri (POST) ?>
<form method="post">
 <?php // Mode edit: kirim ID lewat hidden input, ID ditampilkan (disabled) ?>
 <?php if ($mode === 'edit'): ?><input type="hidden" name="id" value="<?= h($id) ?>">
 <label>ID Pesanan</label>
 <input type="text" value="<?= h($id) ?>" disabled><?php endif; ?>

 <?php // Dropdown pelanggan (data-reseller dan data-sisa dibaca JavaScript) ?>
 <label>Pelanggan</label>
 <select name="id_pelanggan" id="pelanggan" required onchange="if (window.hitung) { segarkan(); hitung(); }">
  <option value="">-- Pilih pelanggan --</option>
  <?php foreach ($pelangganList as $p): ?>
   <option value="<?= h(trim($p['id_pelanggan'])) ?>" data-reseller="<?= $p['kategori'] === 'Reseller' ? '1' : '0' ?>" data-sisa="<?= h($p['sisa_kredit'] ?? '') ?>" <?= trim($p['id_pelanggan']) === trim($d['id_pelanggan']) ? 'selected' : '' ?>>
    <?= h($p['nama_pelanggan']) ?> (<?= h($p['kategori']) ?>)
   </option>
  <?php endforeach; ?>
 </select>

 <?php // Waktu ambil (mode create: tidak boleh masa lalu) ?>
 <label>Waktu Pengambilan</label>
 <input type="datetime-local" name="waktu_ambil" value="<?= h($d['waktu_ambil']) ?>"
        <?= $mode === 'create' ? 'min="' . date('Y-m-d\TH:i') . '"' : '' ?> required>

 <?php // Status hanya bisa diubah saat edit (pesanan baru = 'Antrean') ?>
 <?php if ($mode === 'edit'): ?>
  <label>Status Pesanan</label>
  <select name="status_pesanan">
   <?php foreach (STATUS_PESANAN as $s): ?>
    <option value="<?= h($s) ?>" <?= $s === $d['status_pesanan'] ? 'selected' : '' ?>><?= h($s) ?></option>
   <?php endforeach; ?>
  </select>
 <?php endif; ?>


 <?php // Kalau item terkunci (sudah produksi), tampilkan read-only ?>
 <?php if ($lockItems): ?>
  <div class="alert err">Item pesanan terkunci karena pesanan sudah masuk produksi. Hanya waktu ambil dan status yang bisa diubah.</div>
  <?php
   $map = [];
   foreach ($produkList as $p) $map[trim($p['id_donat'])] = $p;
  ?>
  <table>
   <tr><th>Donat</th><th>Jumlah</th><th>Subtotal</th></tr>
   <?php foreach ($rowsForm as $r): $p = $map[trim($r['id_donat'])] ?? null; ?>
    <tr>
     <td><?= h($p['nama_varian'] ?? $r['id_donat']) ?></td>
     <td><?= h($r['jumlah']) ?></td>
     <td>Rp <?= number_format($r['subtotal'] ?? (($p['harga_jual'] ?? 0) * $r['jumlah']), 0, ',', '.') ?></td>
    </tr>
   <?php endforeach; ?>
   <tr><th colspan="2">Total</th><th>Rp <?= number_format($totalTersimpan ?? 0, 0, ',', '.') ?></th></tr>
  </table>
 <?php else: ?>
  <?php // Tabel item dinamis, baris ditambah/dihapus lewat JavaScript ?>
  <table>
   <thead><tr><th>Donat</th><th>Jumlah</th><th>Subtotal</th><th></th></tr></thead>
   <tbody id="items">
    <?php // Satu baris per item (atau satu baris kosong saat create) ?>
    <?php foreach ($rowsForm as $r) render_item_row($produkList, (string)$r['id_donat'], $r['jumlah']); ?>
   </tbody>
   <tfoot>
    <?php // Total diisi oleh JavaScript hitung() ?>
    <tr><th colspan="2">Total</th><th id="total">Rp 0</th><th></th></tr>
    <tr><th colspan="2">Jumlah</th><th id="total-pcs" colspan="2">0 pcs</th></tr>
   </tfoot>
  </table>
  <p><button type="button" class="btn btn-gray" onclick="tambahBaris()">+ Tambah Item</button>
     <small>Produk yang sama di dua baris akan digabung otomatis.</small></p>
  <?php // <template> = cetakan baris baru yang dikloning saat Tambah Item ?>
  <template id="tpl-row"><?php render_item_row($produkList); ?></template>
 <?php endif; ?>

 <?php // Uang muka hanya di mode create, tampil bila pelanggan reseller ?>
 <?php if ($mode === 'create'): ?>
  <div id="box-uang-muka" style="display:none">
   <label>Uang Muka (Rp)</label>
   <input type="number" name="uang_muka" id="uang_muka" value="<?= h($d['uang_muka'] ?? '') ?>" min="0" step="1" placeholder="0" oninput="dpManual = true">
   <small id="info-dp"></small>
  </div>
 <?php endif; ?>

 <?php // Tombol simpan (teks sesuai mode) dan Batal ?>
 <p>
  <button class="btn" type="submit"><?= $mode === 'edit' ? 'Update Pesanan' : 'Simpan Pesanan' ?></button>
  <a class="btn btn-gray" href="index.php">Batal</a>
 </p>
</form>

<?php // JavaScript untuk hitung otomatis (hanya kenyamanan; server tetap validasi ulang di parse_pesanan) ?>
<?php if (!$lockItems): ?>
<script>
// MIN_RES dari PHP supaya sama dengan server; dpManual = true kalau user ketik uang muka sendiri
var MIN_RES = <?= MIN_PCS_RESELLER ?>;
var dpManual = <?= ($d['uang_muka'] ?? '') !== '' ? 'true' : 'false' ?>;

// Format rupiah, mis. 15000 -> 'Rp 15.000'
function rupiah(n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); }

// Ambil pelanggan terpilih dan cek apakah reseller
function pelangganDipilih() {
  var s = document.getElementById('pelanggan');
  return s ? s.selectedOptions[0] : null;
}
function modeReseller() {
  var o = pelangganDipilih();
  return !!o && o.getAttribute('data-reseller') === '1';
}

// Placeholder kosong supaya pemanggilan segarkan() tidak error
function segarkan() {}

// hitung(): hitung ulang subtotal, total harga, dan total pcs
function hitung() {
  var res = modeReseller(), total = 0, pcs = 0;
  // Subtotal tiap baris = harga x jumlah
  document.querySelectorAll('#items .item-row').forEach(function (tr) {
    var opt = tr.querySelector('select').selectedOptions[0];
    var harga = parseFloat(opt.getAttribute('data-harga')) || 0;
    var q = parseInt(tr.querySelector('input').value) || 0;
    if (opt.value) pcs += q;
    var sub = harga * q;
    total += sub;
    tr.querySelector('.sub').textContent = rupiah(sub);
  });
  // Tampilkan total dan jumlah pcs
  document.getElementById('total').textContent = rupiah(total);
  document.getElementById('total-pcs').textContent = pcs + ' pcs' + (res ? ' (minimal ' + MIN_RES + ' pcs untuk reseller)' : '');

  // Uang muka hanya untuk reseller, terisi otomatis dengan minimal yang dibutuhkan
  var box = document.getElementById('box-uang-muka');
  if (box) {
    box.style.display = res ? 'block' : 'none';
    if (res) {
      var sisa = parseFloat(pelangganDipilih().getAttribute('data-sisa')) || 0;
      var min = Math.max(0, Math.round(total - sisa));
      document.getElementById('info-dp').textContent =
        'Sisa kredit ' + rupiah(sisa) + (min > 0 ? '. Uang muka minimal ' + rupiah(min) + '.' : '.');
      if (!dpManual) document.getElementById('uang_muka').value = min > 0 ? min : '';
    }
  }
}

// Tambah baris baru dari <template>
function tambahBaris() {
  var tpl = document.getElementById('tpl-row');
  document.getElementById('items').appendChild(tpl.content.cloneNode(true));
  segarkan();
  hitung();
}

// Hapus baris (minimal sisa satu)
function hapusBaris(btn) {
  if (document.querySelectorAll('#items .item-row').length <= 1) {
    alert('Minimal harus ada satu baris item.');
    return;
  }
  btn.closest('tr').remove();
  hitung();
}
// Jalankan sekali saat halaman dimuat
segarkan();
hitung();
</script>
<?php endif; ?>
