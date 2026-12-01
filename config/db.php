<?php
// Koneksi database PostgreSQL + fungsi bantu yang dipakai semua halaman.
// Data koneksi database
// Catatan: password sebaiknya tidak ditulis langsung kalau proyek dibagikan publik.
$host = "localhost";
$port = "5432";
$dbname = "db.donat";
$user = "postgres";
$password = "dieska20";

// Buat koneksi pakai PDO
try {
    $pdo = new PDO("pgsql:host=$host;port=$port;dbname=$dbname", $user, $password);
    // Query yang salah akan melempar exception
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Hasil query berupa array asosiatif, mis. $row['nama_varian']
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
// Kalau koneksi gagal, tampilkan pesan lalu berhenti
} catch (PDOException $e) {
    die("Koneksi gagal: " . $e->getMessage());
}

// h() = htmlspecialchars, mencegah XSS saat menampilkan data ke HTML
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

// Buat ID berikutnya (prefix + angka berawalan nol), mis. "DNT04"
// Nama tabel/kolom hanya boleh dari kode, bukan dari input pengguna.
function next_id(PDO $pdo, string $table, string $col, string $prefix, int $digits): string {
    $max = $pdo->query("SELECT MAX($col) FROM $table")->fetchColumn();
    // Ambil angka dari ID terbesar lalu +1; mulai dari 1 kalau tabel kosong
    $n = $max ? (int)substr(trim($max), strlen($prefix)) + 1 : 1;
    return $prefix . str_pad((string)$n, $digits, '0', STR_PAD_LEFT);
}
