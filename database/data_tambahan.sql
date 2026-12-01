-- OPSIONAL: data pesanan lama (9-65 hari lalu) supaya laporan punya banyak periode.
-- INTERVAL mengurangi waktu dari CURRENT_TIMESTAMP (tanggal selalu relatif ke hari ini)
-- Jalankan SETELAH db_donat.sql
-- Pesanan lama, semua "Selesai" (pelanggan PLG001/PLG002 dari db_donat.sql)
INSERT INTO pesanan (id_pesanan, id_pelanggan, tanggal_pesan, waktu_ambil, status_pesanan, total_harga) VALUES
 ('PSN00003','PLG001', CURRENT_TIMESTAMP - INTERVAL '9 days',  CURRENT_TIMESTAMP - INTERVAL '8 days',  'Selesai',  50000),
 ('PSN00004','PLG002', CURRENT_TIMESTAMP - INTERVAL '20 days', CURRENT_TIMESTAMP - INTERVAL '19 days', 'Selesai', 195000),
 ('PSN00005','PLG001', CURRENT_TIMESTAMP - INTERVAL '40 days', CURRENT_TIMESTAMP - INTERVAL '39 days', 'Selesai',  48000),
 ('PSN00006','PLG002', CURRENT_TIMESTAMP - INTERVAL '65 days', CURRENT_TIMESTAMP - INTERVAL '64 days', 'Selesai', 210000);

-- Rincian item pesanan lama
INSERT INTO detail_pesanan (id_pesanan, id_donat, jumlah, status_produksi, subtotal) VALUES
 ('PSN00003','DNT01',10,'Selesai Produksi', 30000),
 ('PSN00003','DNT02', 5,'Selesai Produksi', 20000),
 ('PSN00004','DNT03',30,'Selesai Produksi',135000),
 ('PSN00004','DNT01',20,'Selesai Produksi', 60000),
 ('PSN00005','DNT02',12,'Selesai Produksi', 48000),
 ('PSN00006','DNT03',40,'Selesai Produksi',180000),
 ('PSN00006','DNT01',10,'Selesai Produksi', 30000);

-- Pembayaran pesanan lama (PSN00004 dicicil dua kali)
INSERT INTO pembayaran (id_pembayaran, id_pesanan, nominal, status, tanggal_bayar) VALUES
 ('BYR00002','PSN00003', 50000,'Lunas',         CURRENT_TIMESTAMP - INTERVAL '9 days'),
 ('BYR00003','PSN00004',100000,'DP / Sebagian', CURRENT_TIMESTAMP - INTERVAL '20 days'),
 ('BYR00004','PSN00004', 95000,'Lunas',         CURRENT_TIMESTAMP - INTERVAL '15 days'),
 ('BYR00005','PSN00005', 48000,'Lunas',         CURRENT_TIMESTAMP - INTERVAL '40 days'),
 ('BYR00006','PSN00006',210000,'Lunas',         CURRENT_TIMESTAMP - INTERVAL '65 days');
