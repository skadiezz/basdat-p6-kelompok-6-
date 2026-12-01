-- Skrip database aplikasi donat (PostgreSQL): buat 7 tabel + isi data contoh.
-- Jalankan sekali di database kosong (mis. lewat pgAdmin atau psql).
-- Peringatan: tabel lama dihapus (DROP TABLE), jadi data yang ada akan hilang.
-- Hapus tabel lama kalau ada (CASCADE = ikut hapus yang bergantung)
DROP TABLE IF EXISTS pembayaran, detail_pesanan, pesanan, produk_donat, reseller, perorangan, pelanggan CASCADE;

-- Tabel pelanggan: data umum semua pelanggan
-- PRIMARY KEY = pengenal unik tiap baris
-- CHAR(6) = teks panjang tetap; VARCHAR(n) = teks sampai n karakter
CREATE TABLE pelanggan (
  id_pelanggan   CHAR(6) PRIMARY KEY,
  -- NOT NULL = wajib diisi
  nama_pelanggan VARCHAR(100) NOT NULL,
  -- CHECK = batasi nilai yang boleh diisi
  kategori       VARCHAR(15) NOT NULL CHECK (kategori IN ('Reseller','Perorangan')),
  -- UNIQUE = tidak boleh kembar
  no_telepon     VARCHAR(15) NOT NULL UNIQUE
);
-- Tabel perorangan: detail khusus pelanggan perorangan
-- id_pelanggan = PRIMARY KEY sekaligus FOREIGN KEY ke pelanggan
-- ON DELETE CASCADE: pelanggan dihapus -> baris ini ikut terhapus
CREATE TABLE perorangan (
  id_pelanggan CHAR(6) PRIMARY KEY REFERENCES pelanggan(id_pelanggan) ON DELETE CASCADE,
  nama_alias   VARCHAR(50)
);
-- Tabel reseller: detail khusus pelanggan reseller (juga ON DELETE CASCADE)
CREATE TABLE reseller (
  id_pelanggan CHAR(6) PRIMARY KEY REFERENCES pelanggan(id_pelanggan) ON DELETE CASCADE,
  nama_toko    VARCHAR(100) NOT NULL,
  -- DECIMAL(12,2) = angka desimal, cocok untuk uang
  -- DEFAULT = nilai awal kalau tidak diisi
  batas_kredit DECIMAL(12,2) NOT NULL DEFAULT 0.00 CHECK (batas_kredit >= 0)
);
-- Tabel produk_donat: daftar varian donat dan harga jualnya.
CREATE TABLE produk_donat (
  id_donat    CHAR(5) PRIMARY KEY,
  -- UNIQUE: nama varian tidak boleh kembar
  nama_varian VARCHAR(60) NOT NULL UNIQUE,
  -- CHECK: harga harus > 0
  harga_jual  DECIMAL(10,2) NOT NULL CHECK (harga_jual > 0)
);
-- Tabel pesanan: satu baris per pesanan (FOREIGN KEY ke pelanggan)
-- Tanpa CASCADE: pelanggan yang punya pesanan tidak bisa dihapus
CREATE TABLE pesanan (
  id_pesanan     CHAR(8) PRIMARY KEY,
  id_pelanggan   CHAR(6) NOT NULL REFERENCES pelanggan(id_pelanggan),
  -- TIMESTAMP = tanggal + jam; DEFAULT = otomatis diisi waktu saat dibuat
  tanggal_pesan  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  waktu_ambil    TIMESTAMP NOT NULL,
  -- CHECK: status hanya 5 tahap antrean
  status_pesanan VARCHAR(20) NOT NULL DEFAULT 'Antrean'
    CHECK (status_pesanan IN ('Antrean','Sedang Digoreng','Sedang Ditopping','Siap Diambil','Selesai')),
  total_harga    DECIMAL(12,2) NOT NULL DEFAULT 0.00 CHECK (total_harga >= 0)
);
-- Tabel detail_pesanan: item tiap pesanan (satu pesanan bisa banyak varian)
-- PRIMARY KEY gabungan: kombinasi pesanan + varian hanya boleh sekali
-- Pesanan dihapus -> rincian ikut terhapus (CASCADE)
-- Produk yang sudah dipakai di pesanan tidak bisa dihapus
CREATE TABLE detail_pesanan (
  id_pesanan      CHAR(8) NOT NULL REFERENCES pesanan(id_pesanan) ON DELETE CASCADE,
  id_donat        CHAR(5) NOT NULL REFERENCES produk_donat(id_donat),
  -- Jumlah donat, harus > 0
  jumlah          INT NOT NULL CHECK (jumlah > 0),
  -- Tahap produksi item, diubah otomatis oleh antrean/update_status.php
  status_produksi VARCHAR(25) NOT NULL DEFAULT 'Menunggu Adonan'
    CHECK (status_produksi IN ('Menunggu Adonan','Penggorengan','Pendinginan & Topping','Selesai Produksi')),
  subtotal        DECIMAL(12,2) NOT NULL CHECK (subtotal >= 0),
  PRIMARY KEY (id_pesanan, id_donat)
);
-- Tabel pembayaran: catatan pembayaran pesanan (bisa dicicil, mis. DP lalu pelunasan)
-- ON DELETE RESTRICT: pesanan yang sudah ada pembayarannya tidak bisa dihapus
-- CHECK: nominal > 0, status dibatasi 4 nilai
-- Catatan: 'Belum Lunas' ada di CHECK agar sesuai DEFAULT
CREATE TABLE pembayaran (
  id_pembayaran CHAR(8) PRIMARY KEY,
  id_pesanan    CHAR(8) NOT NULL REFERENCES pesanan(id_pesanan) ON DELETE RESTRICT,
  nominal       DECIMAL(12,2) NOT NULL CHECK (nominal > 0),
  status        VARCHAR(20) NOT NULL DEFAULT 'Belum Lunas'
    CHECK (status IN ('Belum Lunas','DP / Sebagian','Lunas','Kredit Reseller')),
  tanggal_bayar TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Data contoh (tabel induk dulu, baru yang bergantung)
INSERT INTO pelanggan VALUES
 ('PLG001','Budi Santoso','Perorangan','081200000001'),
 ('PLG002','Siti Aminah','Reseller','081200000002');
INSERT INTO perorangan VALUES ('PLG001','Budi');
INSERT INTO reseller VALUES ('PLG002','Toko Kue Aminah',5000000);
INSERT INTO produk_donat VALUES
 ('DNT01','Donat Gula',3000),('DNT02','Donat Coklat',4000),('DNT03','Donat Keju',4500);
-- CURRENT_TIMESTAMP + INTERVAL = waktu relatif dari sekarang
-- tanggal_pesan pakai DEFAULT
INSERT INTO pesanan (id_pesanan,id_pelanggan,waktu_ambil,status_pesanan,total_harga) VALUES
 ('PSN00001','PLG001', CURRENT_TIMESTAMP + INTERVAL '3 hours','Antrean',27000),
 ('PSN00002','PLG002', CURRENT_TIMESTAMP + INTERVAL '1 day','Sedang Digoreng',120000);
-- Rincian item tiap pesanan
-- subtotal = jumlah x harga
INSERT INTO detail_pesanan (id_pesanan,id_donat,jumlah,subtotal) VALUES
 ('PSN00001','DNT01',5,15000),('PSN00001','DNT02',3,12000),('PSN00002','DNT03',20,90000),('PSN00002','DNT01',10,30000);
-- Satu pembayaran DP 50.000 untuk PSN00002
INSERT INTO pembayaran (id_pembayaran,id_pesanan,nominal,status) VALUES
 ('BYR00001','PSN00002',50000,'DP / Sebagian');
