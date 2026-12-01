-- Pembatal tambah_harga_reseller.sql (fitur harga reseller sudah dihapus).
-- Jalankan sekali di database yang sudah ada (data tidak direset).
-- Hapus aturan CHECK dulu (harus sebelum kolomnya dihapus)
ALTER TABLE produk_donat DROP CONSTRAINT IF EXISTS chk_harga_reseller;
-- Hapus kolom harga_reseller
ALTER TABLE produk_donat DROP COLUMN IF EXISTS harga_reseller;
