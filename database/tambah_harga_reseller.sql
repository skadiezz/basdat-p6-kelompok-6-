-- CATATAN: skrip lama, sudah TIDAK DIPAKAI (dibatalkan oleh hapus_harga_reseller.sql).
-- Jalankan sekali di database yang sudah ada
-- (Lama) Tambah kolom harga_reseller
ALTER TABLE produk_donat ADD COLUMN IF NOT EXISTS harga_reseller DECIMAL(10,2);

ALTER TABLE produk_donat DROP CONSTRAINT IF EXISTS chk_harga_reseller;
-- (Lama) CHECK: harga reseller kosong, atau > 0 dan tidak melebihi harga jual
ALTER TABLE produk_donat ADD CONSTRAINT chk_harga_reseller
  CHECK (harga_reseller IS NULL OR (harga_reseller > 0 AND harga_reseller <= harga_jual));

-- (Lama) Isi nilai awal untuk baris yang masih kosong
-- Nilai awal: diskon 10% dari harga jual
UPDATE produk_donat SET harga_reseller = ROUND(harga_jual * 0.9) WHERE harga_reseller IS NULL;
