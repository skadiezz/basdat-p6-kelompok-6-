<?php
// Fungsi bantu modul Pesanan (dipakai create.php dan edit.php)
// Zona waktu WIB
date_default_timezone_set('Asia/Jakarta');

// Daftar status yang sah (untuk dropdown dan validasi)
const STATUS_PESANAN = ['Antrean', 'Sedang Digoreng', 'Sedang Ditopping', 'Siap Diambil', 'Selesai'];
const MIN_PCS_RESELLER = 30;   // minimum jumlah donat per pesanan untuk reseller

// Ambil semua produk donat (untuk dropdown), urut nama
function load_produk(PDO $pdo): array {
    return $pdo->query("SELECT id_donat, nama_varian, harga_jual FROM produk_donat ORDER BY nama_varian")->fetchAll();
}

function load_pelanggan(PDO $pdo): array {
    // Ambil semua pelanggan + sisa kredit (khusus reseller = batas kredit - tagihan belum lunas)
    return $pdo->query("
        SELECT p.id_pelanggan, p.nama_pelanggan, p.kategori,
               CASE WHEN r.id_pelanggan IS NULL THEN NULL
                    ELSE GREATEST(r.batas_kredit - COALESCE((
                           SELECT SUM(GREATEST(ps.total_harga - COALESCE((SELECT SUM(py.nominal) FROM pembayaran py
                                                                            WHERE py.id_pesanan = ps.id_pesanan), 0), 0))
                           FROM pesanan ps WHERE ps.id_pelanggan = p.id_pelanggan), 0), 0)
               END AS sisa_kredit
        FROM pelanggan p
        LEFT JOIN reseller r ON r.id_pelanggan = p.id_pelanggan
        ORDER BY p.nama_pelanggan
    ")->fetchAll();
}

// Ubah input form (id_donat[] dan jumlah[]) menjadi daftar baris
function rows_from_post(array $post): array {
    $rows = [];
    // '??' = nilai cadangan kalau kunci tidak ada; is_array supaya input aneh tidak error
    $ids = is_array($post['id_donat'] ?? null) ? $post['id_donat'] : [];
    $jml = is_array($post['jumlah'] ?? null) ? $post['jumlah'] : [];
    // Pasangkan id_donat[] dan jumlah[] (indeks sama = baris sama)
    foreach ($ids as $i => $idd) {
        $rows[] = ['id_donat' => (string)$idd, 'jumlah' => $jml[$i] ?? 1];
    }
    return $rows;
}

// Baca dan validasi form pesanan, mengembalikan [errors, data, items, total]
// Harga selalu diambil dari database, bukan dari input user
// $cekMasaLalu = waktu ambil tidak boleh masa lalu; $cekItem = validasi item (false kalau item terkunci)
function parse_pesanan(PDO $pdo, array $post, bool $cekMasaLalu, bool $cekItem = true): array {
    $errors = [];
    // Kumpulkan input yang sudah dibersihkan (trim)
    $data = [
        'id_pelanggan'   => trim((string)($post['id_pelanggan'] ?? '')),
        'waktu_ambil'    => trim((string)($post['waktu_ambil'] ?? '')),
        'status_pesanan' => (string)($post['status_pesanan'] ?? 'Antrean'),
        'reseller'       => false,
    ];

    // Pelanggan harus ada (prepared statement)
    $st = $pdo->prepare("SELECT 1 FROM pelanggan WHERE id_pelanggan = ?");
    $st->execute([$data['id_pelanggan']]);
    if (!$st->fetchColumn()) $errors[] = 'Pilih pelanggan terlebih dahulu.';

    // Cek reseller (berlaku minimum pesanan dan batas kredit)
    $st = $pdo->prepare("SELECT 1 FROM reseller WHERE id_pelanggan = ?");
    $st->execute([$data['id_pelanggan']]);
    $data['reseller'] = (bool)$st->fetchColumn();

    // Waktu ambil: ubah teks datetime-local jadi DateTime (false kalau format salah)
    $dt = DateTime::createFromFormat('Y-m-d\TH:i', $data['waktu_ambil']);
    if (!$dt) {
        $errors[] = 'Waktu pengambilan wajib diisi.';
    } elseif ($cekMasaLalu && $dt < new DateTime()) {
        $errors[] = 'Waktu pengambilan tidak boleh di masa lalu.';
    }
    // Format tanggal untuk database
    $data['waktu_sql'] = $dt ? $dt->format('Y-m-d H:i:s') : null;

    // Status harus persis salah satu dari daftar
    if (!in_array($data['status_pesanan'], STATUS_PESANAN, true)) $errors[] = 'Status pesanan tidak valid.';

    // Item pesanan: $items = baris yang disimpan, $total = jumlah semua subtotal
    $items = []; $total = 0;
    if ($cekItem) {
        // Peta id_donat => harga dari database (harga tidak dipercaya dari form)
        $harga = [];
        foreach (load_produk($pdo) as $p) {
            $harga[trim($p['id_donat'])] = (float)$p['harga_jual'];
        }

        $gabung = []; // produk yang sama di dua baris digabung supaya tidak bentrok PRIMARY KEY
        // Validasi tiap baris item, gabungkan produk yang sama
        foreach (rows_from_post($post) as $r) {
            $idd = trim($r['id_donat']);
            if ($idd === '') continue; // baris kosong dilewati
            $j = trim((string)$r['jumlah']);
            if (!isset($harga[$idd])) { $errors[] = 'Produk tidak valid.'; continue; }
            // Jumlah harus bilangan bulat 1-10000
            if (!ctype_digit($j) || (int)$j < 1 || (int)$j > 10000) {
                $errors[] = 'Jumlah tiap item harus bilangan bulat 1 sampai 10000.';
                continue;
            }
            // Gabung jumlah produk yang sama (id_pesanan + id_donat = PRIMARY KEY)
            $gabung[$idd] = ($gabung[$idd] ?? 0) + (int)$j;
        }
        if (!$gabung) $errors[] = 'Tambahkan minimal satu item donat.';
        // Reseller minimal MIN_PCS_RESELLER pcs
        if ($data['reseller'] && $gabung && array_sum($gabung) < MIN_PCS_RESELLER) {
            $errors[] = 'Pesanan reseller minimal ' . MIN_PCS_RESELLER . ' pcs (saat ini ' . array_sum($gabung) . ' pcs).';
        }

        // Hitung subtotal dan total di server
        foreach ($gabung as $idd => $q) {
            $sub = $harga[$idd] * $q;          // Subtotal = harga saat ini x jumlah
            $items[] = ['id_donat' => $idd, 'jumlah' => $q, 'subtotal' => $sub];
            $total += $sub;                    // Total = jumlah semua subtotal
        }
    }
    // Buang error kembar, lalu kembalikan 4 nilai
    return [array_values(array_unique($errors)), $data, $items, $total];
}

// Cek batas kredit reseller: tagihan belum lunas + utang baru tidak boleh melebihi batas
// Utang baru = total pesanan - uang muka; kalau lunas di muka selalu lolos
// $kecuali = ID pesanan yang sedang diedit (tidak dihitung dua kali)
function cek_kredit(PDO $pdo, string $idPelanggan, float $totalPesanan, float $dibayar = 0, ?string $kecuali = null): ?string {
    // Ambil batas kredit (false = bukan reseller)
    $st = $pdo->prepare("SELECT batas_kredit FROM reseller WHERE id_pelanggan = ?");
    $st->execute([$idPelanggan]);
    $batas = $st->fetchColumn();
    if ($batas === false) return null;            // bukan reseller
    $batas = (float)$batas;

    // Utang baru = bagian yang belum dibayar
    $utangBaru = max(0, $totalPesanan - $dibayar);
    if ($utangBaru <= 0.001) return null;         // lunas di muka, tidak ada utang

    // Hitung tagihan belum lunas pelanggan ini (kecuali pesanan yang sedang diedit)
    $sql = "SELECT COALESCE(SUM(GREATEST(ps.total_harga -
                   COALESCE((SELECT SUM(py.nominal) FROM pembayaran py WHERE py.id_pesanan = ps.id_pesanan), 0), 0)), 0)
            FROM pesanan ps WHERE ps.id_pelanggan = ?";
    $par = [$idPelanggan];
    if ($kecuali !== null) { $sql .= " AND ps.id_pesanan <> ?"; $par[] = $kecuali; }
    $st = $pdo->prepare($sql);
    $st->execute($par);
    $terpakai = (float)$st->fetchColumn();

    // Lolos kalau tagihan lama + utang baru <= batas (+0.001 toleransi pembulatan)
    if ($terpakai + $utangBaru <= $batas + 0.001) return null;

    // Susun pesan error
    // $rp = format rupiah
    $rp = fn($n) => 'Rp ' . number_format($n, 0, ',', '.');
    $sisaKredit = max(0, $batas - $terpakai);
    $minimal = max(0, $totalPesanan - $sisaKredit);

    // Pesan beda: reseller tanpa kredit vs kredit terlampaui
    $awal = ($batas <= 0)
        ? 'Reseller ini tidak memiliki kredit.'
        : 'Melebihi batas kredit reseller (batas ' . $rp($batas) . ', tagihan belum lunas ' . $rp($terpakai)
          . ', sisa kredit ' . $rp($sisaKredit) . ').';
    return $awal . ' Pesanan ' . $rp($totalPesanan) . ' harus dibayar minimal ' . $rp($minimal) . ' di muka.';
}
