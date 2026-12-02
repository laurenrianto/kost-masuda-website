-- =====================================================================
-- SISTEM PENGELOLAAN KOST MASUDA - FASE 3
-- 02_DML_Insert_Kost_Masuda.sql
-- Data uji operasional: minimal 5 baris per tabel (12 relasi)
-- Urutan insert mengikuti dependensi Foreign Key.
-- =====================================================================

BEGIN;

-- ---------------------------------------------------------------------
-- PEMILIK (5 baris) - exclusive arc NIK (Perorangan) / NPWP (PT)
-- ---------------------------------------------------------------------
INSERT INTO PEMILIK (ID_Pemilik, Nama_Pemilik, Tipe_Pemilik, No_Contact_Person, NIK, NPWP) VALUES
('P001', 'H. Masuda Wijaya',            'Perorangan', '081234567801', '3201234567890001', NULL),
('P002', 'PT Griya Nusantara Sejahtera','PT',         '081234567802', NULL,               '0123456789012345'),
('P003', 'Ir. Suryani Dewi',            'Perorangan', '081234567803', '3201234567890002', NULL),
('P004', 'PT Properti Cendana Abadi',   'PT',         '081234567804', NULL,               '9876543210987654'),
('P005', 'Bambang Setiawan',            'Perorangan', '081234567805', '3201234567890003', NULL);

-- ---------------------------------------------------------------------
-- PENGURUS (6 baris)
-- ---------------------------------------------------------------------
INSERT INTO PENGURUS (ID_Pengurus, Nama_Pengurus, Nomor_Telpon, Alamat, Jenis_Pengurus) VALUES
('STF001', 'Rizky Ramadhan',   '081298760001', 'Jl. Cempaka No. 5, Bogor',        'Marketing'),
('STF002', 'Suharto Nugroho',  '081298760002', 'Jl. Melati No. 18, Bogor',        'Keamanan'),
('STF003', 'Ahmad Fauzi',      '081298760003', 'Jl. Kenanga No. 2, Bogor',        'Pengurus Gedung'),
('STF004', 'Lestari Handayani','081298760004', 'Jl. Anggrek No. 27, Bogor',       'Pengurus Gedung'),
('STF005', 'Yuni Astuti',      '081298760005', 'Jl. Mawar No. 9, Bogor',          'Marketing'),
('STF006', 'Dedi Kurniawan',   '081298760006', 'Jl. Dahlia No. 14, Bogor',        'Keamanan');

-- ---------------------------------------------------------------------
-- CLIENT (6 baris) - CLN004 berusia < 17 tahun tetapi mahasiswa aktif IPB
-- ---------------------------------------------------------------------
INSERT INTO CLIENT (ID_Client, Nama_Client, Nomor_Telepon, Tanggal_Lahir, Status_Mhs_IPB, NIM_IPB) VALUES
('CLN001', 'Budi Santoso',     '081311110001', '2003-05-12', TRUE,  'A14012001'),
('CLN002', 'Siti Rahmawati',   '081311110002', '2002-11-03', TRUE,  'A24013002'),
('CLN003', 'Andi Pratama',     '081311110003', '2000-02-20', FALSE, NULL),
('CLN004', 'Rina Kartika',     '081311110004', '2010-08-15', TRUE,  'A14014004'),
('CLN005', 'Joko Susilo',      '081311110005', '1995-12-01', FALSE, NULL),
('CLN006', 'Dewi Lestari',     '081311110006', '2001-07-07', TRUE,  'A14015006');

-- ---------------------------------------------------------------------
-- REPUTASI (6 baris, 1:1 ke CLIENT) - CLN006 blacklist
-- ---------------------------------------------------------------------
INSERT INTO REPUTASI (ID_Client, Status_Blacklist, Alasan_Blacklist, Tanggal_Pencatatan) VALUES
('CLN001', FALSE, NULL, '2026-08-20'),
('CLN002', FALSE, NULL, '2026-09-15'),
('CLN003', FALSE, NULL, '2026-10-01'),
('CLN004', FALSE, NULL, '2026-10-25'),
('CLN005', FALSE, NULL, '2025-08-10'),
('CLN006', TRUE,  'Menunggak pembayaran sewa lebih dari 60 hari dan meninggalkan kamar tanpa pemberitahuan.', '2026-03-11');

-- ---------------------------------------------------------------------
-- GEDUNG (5 baris)
-- ---------------------------------------------------------------------
INSERT INTO GEDUNG (ID_Gedung, Alamat_Gedung, Tipe_Gedung, ID_Pemilik, ID_Pengurus) VALUES
('GDG001', 'Jl. Cempaka No. 12, Dramaga, Bogor',      'Rukos',     'P001', 'STF003'),
('GDG002', 'Jl. Melati No. 45, Babakan, Bogor',       'Apartemen', 'P002', 'STF003'),
('GDG003', 'Jl. Kenanga No. 8, Ciomas, Bogor',        'Rukos',     'P003', 'STF004'),
('GDG004', 'Jl. Anggrek No. 21, Tanah Sareal, Bogor', 'Apartemen', 'P004', 'STF004'),
('GDG005', 'Jl. Mawar No. 3, Dramaga, Bogor',         'Rukos',     'P005', 'STF003');

-- ---------------------------------------------------------------------
-- KAMAR (12 baris)
-- ---------------------------------------------------------------------
INSERT INTO KAMAR (ID_Kamar, ID_Gedung, Nomor_Kamar, Harga_Bulanan, Status_Kamar) VALUES
('KMR001', 'GDG001', 'A1', 1500000.00, 'Available'),
('KMR002', 'GDG001', 'A2', 1500000.00, 'Available'),
('KMR003', 'GDG001', 'A3', 1600000.00, 'Available'),
('KMR004', 'GDG002', '101', 1750000.00, 'Available'),
('KMR005', 'GDG002', '102', 1800000.00, 'Available'),
('KMR006', 'GDG003', 'B1', 1200000.00, 'Available'),
('KMR007', 'GDG003', 'B2', 1250000.00, 'Available'),
('KMR008', 'GDG004', '201', 2000000.00, 'Available'),
('KMR009', 'GDG004', '202', 1400000.00, 'Available'),
('KMR010', 'GDG005', 'C1', 1100000.00, 'Available'),
('KMR011', 'GDG005', 'C2', 1150000.00, 'Available'),
('KMR012', 'GDG005', 'C3', 1200000.00, 'Maintenance');

-- ---------------------------------------------------------------------
-- FASILITAS (8 baris)
-- ---------------------------------------------------------------------
INSERT INTO FASILITAS (ID_Fasilitas, Nama_Fasilitas) VALUES
('FAS001', 'AC'),
('FAS002', 'WiFi'),
('FAS003', 'Kasur Springbed'),
('FAS004', 'Lemari Pakaian'),
('FAS005', 'Kamar Mandi Dalam'),
('FAS006', 'Dapur Bersama'),
('FAS007', 'Meja Belajar'),
('FAS008', 'Water Heater');

-- ---------------------------------------------------------------------
-- KAMAR_FASILITAS (M:N)
-- ---------------------------------------------------------------------
INSERT INTO KAMAR_FASILITAS (ID_Kamar, ID_Fasilitas) VALUES
('KMR001','FAS001'),('KMR001','FAS002'),('KMR001','FAS003'),('KMR001','FAS005'),
('KMR002','FAS002'),('KMR002','FAS003'),('KMR002','FAS004'),
('KMR003','FAS001'),('KMR003','FAS002'),('KMR003','FAS003'),('KMR003','FAS005'),('KMR003','FAS007'),
('KMR004','FAS001'),('KMR004','FAS002'),('KMR004','FAS003'),('KMR004','FAS005'),('KMR004','FAS008'),
('KMR005','FAS001'),('KMR005','FAS002'),('KMR005','FAS005'),
('KMR006','FAS002'),('KMR006','FAS003'),('KMR006','FAS006'),
('KMR007','FAS002'),('KMR007','FAS003'),('KMR007','FAS004'),('KMR007','FAS006'),
('KMR008','FAS001'),('KMR008','FAS002'),('KMR008','FAS003'),('KMR008','FAS005'),('KMR008','FAS008'),
('KMR009','FAS002'),('KMR009','FAS003'),('KMR009','FAS005'),
('KMR010','FAS002'),('KMR010','FAS003'),('KMR010','FAS006'),
('KMR011','FAS002'),('KMR011','FAS003'),('KMR011','FAS004'),
('KMR012','FAS001'),('KMR012','FAS002');

-- ---------------------------------------------------------------------
-- TRANSAKSI_SEWA (7 baris)
-- Catatan: trigger trg_cek_status_kamar otomatis menyinkronkan
--          KAMAR.Status_Kamar setelah insert.
-- ---------------------------------------------------------------------
INSERT INTO TRANSAKSI_SEWA
    (ID_Client, ID_Kamar, Tanggal_Mulai, Tanggal_Selesai, Tanggal_Jatuh_Tempo,
     Tanggal_Pembayaran, Total_Biaya, Status_Sewa) VALUES
('CLN001','KMR001','2026-09-01','2027-08-31','2026-09-05','2026-09-03',18000000.00,'Aktif'),
('CLN002','KMR004','2026-10-01','2027-09-30','2026-10-05','2026-10-04',21000000.00,'Aktif'),
('CLN003','KMR007','2026-12-01','2027-11-30','2026-12-05',NULL,        15000000.00,'Dibooking'),
('CLN004','KMR009','2026-11-15','2027-11-14','2026-11-20',NULL,        16800000.00,'Dibooking'),
('CLN005','KMR002','2025-09-01','2026-08-31','2025-09-05','2025-09-05',18000000.00,'Selesai'),
('CLN002','KMR003','2025-08-01','2026-07-31','2025-08-05','2025-08-20',19200000.00,'Selesai'),
('CLN001','KMR010','2025-07-01','2026-06-30','2025-07-05','2025-07-02',13200000.00,'Selesai');

-- ---------------------------------------------------------------------
-- PERAWATAN_BULANAN (6 baris)
-- ---------------------------------------------------------------------
INSERT INTO PERAWATAN_BULANAN (ID_Gedung, Tanggal_Perawatan, ID_Pengurus, Keterangan, Status_Perawatan) VALUES
('GDG001','2026-11-05','STF003','Pembersihan tandon air dan pengecekan pompa lantai 1.','Selesai'),
('GDG002','2026-11-10','STF003','Servis AC koridor lantai 2 dan pengecekan lift.','Selesai'),
('GDG003','2026-11-18','STF004','Perbaikan kunci pintu gerbang dan pengecatan ulang pagar.','Selesai'),
('GDG004','2026-12-02','STF004','Pengecekan instalasi listrik dan penggantian lampu koridor.','Terjadwal'),
('GDG005','2026-12-08','STF003','Pembersihan saluran air dan fogging nyamuk.','Terjadwal'),
('GDG001','2026-12-15','STF003','Pengecekan atap dan talang air menjelang musim hujan.','Terjadwal');

-- ---------------------------------------------------------------------
-- TIKET_KELUHAN (5 baris)
-- ---------------------------------------------------------------------
INSERT INTO TIKET_KELUHAN
    (ID_Client, ID_Kamar, ID_Pengurus, Isi_Keluhan, Tanggal_Dibuat, Tanggal_Selesai, Status_Tiket) VALUES
('CLN001','KMR001','STF003','AC kamar tidak dingin sejak dua hari lalu.','2026-11-20','2026-11-22','Selesai'),
('CLN002','KMR004','STF004','Kran air kamar mandi bocor dan lantai tergenang.','2026-11-24',NULL,'Diproses'),
('CLN003','KMR007',NULL,     'Lampu kamar mati, sudah coba ganti bohlam tetap tidak menyala.','2026-11-26',NULL,'Baru'),
('CLN004','KMR009','STF003','WiFi di lantai 2 sangat lambat pada malam hari.','2026-11-27',NULL,'Diproses'),
('CLN001','KMR001',NULL,     'Pintu lemari pakaian lepas dari engselnya.','2026-11-28',NULL,'Baru');

-- ---------------------------------------------------------------------
-- SURVEY (5 baris)
-- ---------------------------------------------------------------------
INSERT INTO SURVEY (ID_Client, ID_Pengurus, Tanggal_Survey) VALUES
('CLN001','STF001','2026-08-25'),
('CLN002','STF001','2026-09-20'),
('CLN003','STF005','2026-11-22'),
('CLN004','STF005','2026-11-10'),
('CLN005','STF001','2026-11-27');

COMMIT;

-- Verifikasi jumlah baris
SELECT 'PEMILIK' AS tabel, COUNT(*) FROM PEMILIK
UNION ALL SELECT 'PENGURUS',          COUNT(*) FROM PENGURUS
UNION ALL SELECT 'CLIENT',            COUNT(*) FROM CLIENT
UNION ALL SELECT 'GEDUNG',            COUNT(*) FROM GEDUNG
UNION ALL SELECT 'KAMAR',             COUNT(*) FROM KAMAR
UNION ALL SELECT 'FASILITAS',         COUNT(*) FROM FASILITAS
UNION ALL SELECT 'KAMAR_FASILITAS',   COUNT(*) FROM KAMAR_FASILITAS
UNION ALL SELECT 'REPUTASI',          COUNT(*) FROM REPUTASI
UNION ALL SELECT 'TRANSAKSI_SEWA',    COUNT(*) FROM TRANSAKSI_SEWA
UNION ALL SELECT 'PERAWATAN_BULANAN', COUNT(*) FROM PERAWATAN_BULANAN
UNION ALL SELECT 'TIKET_KELUHAN',     COUNT(*) FROM TIKET_KELUHAN
UNION ALL SELECT 'SURVEY',            COUNT(*) FROM SURVEY;
