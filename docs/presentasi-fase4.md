# Kerangka Presentasi Fase 4 - Sistem Pengelolaan Kost Masuda

12 slide. Setiap slide berisi poin yang ditampilkan dan catatan pembicara.
Ganti bagian bertanda `[gambar]` dengan tangkapan layar dari `docs/screenshots/`
atau ERD asli Fase 1.

---

## Slide 1 - Judul dan tim

**Tampilkan**
- Sistem Pengelolaan Kost Masuda
- Mata Kuliah Basis Data, Fase 4
- Paralel Praktikum 8
- Dosen: Hari Agung Adrianto
- Isti Chairani (M0405251003), Farrel Ghazi Mumtaz Al Gifari (M0405251030), Dhayfan Akhtar Rianto (M0405251048)

**Catatan**
Satu kalimat pembuka: "Kami membangun basis data pengelolaan kos dari ERD sampai aplikasi web yang dipakai pengurus dan penghuni."

---

## Slide 2 - Latar belakang dan permasalahan

**Tampilkan**
- Pengelolaan kos masih manual: daftar kamar di buku, pengajuan sewa lewat chat, keluhan tercampur
- Akibatnya: kamar bisa dipesan dua kali, status kamar tidak sinkron, riwayat penyewa bermasalah hilang
- Skala sistem: 5 gedung, 12 kamar, 6 penyewa, 2 tipe properti (Rukos dan Apartemen)

**Catatan**
Tekankan bahwa masalah utamanya bukan "belum ada website", tetapi **data yang tidak konsisten** antar catatan.

---

## Slide 3 - Mission statement dan objectives

**Tampilkan**
- Mission: menyediakan satu sumber data untuk ketersediaan kamar, transaksi sewa, dan keluhan penghuni.
- Objectives:
  1. Menampilkan kamar yang benar-benar tersedia beserta fasilitas dan harganya.
  2. Mencatat pengajuan sewa sampai lunas dengan aturan yang tidak bisa dilanggar.
  3. Menelusuri penyewa bermasalah dan menutup keluhan dengan bukti tertulis.

**Catatan**
Objectives ini yang nanti dibuktikan di slide 9-11, bukan hanya di slide ini.

---

## Slide 4 - Deskripsi sistem dan proses bisnis utama

**Tampilkan**
- Dua peran: **Pengurus** (admin) dan **Penghuni** (user)
- Proses bisnis utama: **penyewaan kamar**
- Alur: lihat kamar tersedia -> ajukan sewa -> persetujuan pengurus -> sewa aktif -> selesai
- Proses pendukung: tiket keluhan dan daftar hitam penyewa

**Catatan**
Sebutkan bahwa Fase 4 fokus pada satu proses bisnis, sesuai aturan tugas.

---

## Slide 5 - Fase 1: perancangan konseptual

**Tampilkan**
- `[gambar]` ERD ringkas (boleh disederhanakan, hanya entitas inti dan relasinya)
- Entitas kuat: CLIENT, PENGURUS, PEMILIK, GEDUNG, KAMAR, FASILITAS
- Entitas lemah: PERAWATAN_BULANAN (bergantung pada GEDUNG, PK gabungan)
- Superclass/subclass: PEMILIK (Perorangan/PT), PENGURUS (Marketing/Keamanan/Pengurus Gedung), GEDUNG (Rukos/Apartemen)
- Relasi M:N: KAMAR - FASILITAS lewat KAMAR_FASILITAS
- Relasi 1:1: CLIENT - REPUTASI

**Catatan**
Satu contoh konkret: subclass PEMILIK memakai *exclusive arc*, NIK hanya untuk perorangan dan NPWP hanya untuk PT.

---

## Slide 6 - Fase 2: model relasional dan normalisasi

**Tampilkan**
- 12 relasi hasil transformasi ERD
- Contoh tabel: `KAMAR(ID_Kamar, ID_Gedung, Nomor_Kamar, Harga_Bulanan, Status_Kamar)`
- Contoh normalisasi: data fasilitas kamar yang awalnya satu kolom teks `"AC, WiFi, KM Dalam"`
  dipecah menjadi `FASILITAS` dan `KAMAR_FASILITAS`, menghilangkan pengulangan grup data (1NF)
  dan ketergantungan parsial (2NF)
- Hasil akhir: 3NF, tidak ada ketergantungan transitif

**Catatan**
Siapkan satu contoh sebelum/sesudah bila ditanya detail. Jangan klaim 3NF tanpa contoh.

---

## Slide 7 - Fase 3: perancangan fisik

**Tampilkan**
- DBMS: PostgreSQL 15+ (diuji pada 18.6)
- 12 tabel dengan PK/FK, tipe data presisi (`NUMERIC(12,2)` untuk uang, `CHAR(16)` untuk NIK, `SERIAL` untuk transaksi)
- Kebijakan referensial: `ON DELETE RESTRICT` untuk induk, `ON DELETE CASCADE` untuk `REPUTASI` dan `KAMAR_FASILITAS`
- Contoh constraint:
  - `CHECK (Tanggal_Selesai > Tanggal_Mulai)`
  - `CHECK (Tanggal_Pembayaran <= Tanggal_Jatuh_Tempo + INTERVAL '49 days')`
  - `UNIQUE (ID_Gedung, Nomor_Kamar)`

**Catatan**
Alasan memilih PostgreSQL: CHECK lengkap, partial unique index bawaan, PL/pgSQL untuk trigger.

---

## Slide 8 - Fase 3: integritas aktif (index dan trigger)

**Tampilkan**
- `idx_kamar_aktif`: partial unique index, satu kamar hanya boleh punya satu sewa `Dibooking`/`Aktif`
- `trg_cek_gedung`: maksimal 13 gedung per pengurus
- `trg_cek_client`: usia >= 17 tahun **atau** mahasiswa IPB, dan menolak penyewa blacklist
- `trg_cek_status_kamar`: status kamar mengikuti status sewa (`Dibooking`/`Disewa`/`Available`)

**Catatan**
Ini pembeda proyek: aturan bisnis tidak hanya di aplikasi, tetapi ditegakkan basis data. Aplikasi menampilkan pesan penolakan dari PostgreSQL apa adanya.

---

## Slide 9 - Fase 4: desain aplikasi dan fitur CRUD

**Tampilkan**
- PHP native + PostgreSQL, prepared statement, sesi dengan dua peran
- `[gambar]` `03-dashboard-admin.png`
- CRUD per entitas: Gedung, Kamar (+ fasilitas), Penyewa (+ reputasi), Transaksi sewa, Tiket keluhan
- Portal penghuni: `[gambar]` `04-portal-penghuni.png`

**Catatan**
Sebutkan pemisahan hak akses: `wajib_admin()` dan `wajib_penghuni()`, dan penyewa hanya melihat datanya sendiri.

---

## Slide 10 - Alur penggunaan (storyboard)

**Tampilkan** enam langkah dengan panah:
1. Penghuni membuka beranda, melihat 7 kamar tersedia
2. Masuk sebagai `CLN005`, memilih kamar 102, durasi 6 bulan, total Rp10.800.000 terhitung otomatis
3. Pengajuan tersimpan sebagai `Dibooking`, kamar otomatis berubah status
4. Pengurus membuka dashboard, menekan **Setujui**, sewa menjadi `Aktif` dan kamar menjadi `Disewa`
5. Penghuni mengirim keluhan, pengurus menugaskan staf dan menutup tiket
6. Pengurus menandai sewa `Selesai`, kamar kembali `Available`

**Catatan**
Ceritakan sebagai satu perjalanan data, bukan daftar menu.

---

## Slide 11 - Bukti aturan berjalan

**Tampilkan** tiga tangkapan layar atau potongan pesan:
- Coba pesan kamar yang masih aktif -> "Kamar ini sudah punya pengajuan sewa yang masih berjalan."
- Coba sewa atas nama penyewa blacklist -> "Client CLN005 berstatus blacklist dan tidak dapat melakukan transaksi sewa."
- Hapus gedung yang masih punya kamar -> ditolak foreign key

**Catatan**
Tunjukkan bahwa pesan itu berasal dari basis data, bukan validasi PHP. Ini bukti integrasi SQL yang diminta tugas.

---

## Slide 12 - Penutup

**Tampilkan**
- Ringkasan: 12 relasi 3NF, 3 trigger, 1 partial unique index, 2 peran pengguna, 5 modul CRUD
- Keterbatasan: pembayaran belum terhubung ke gateway, belum ada unggah foto kamar, notifikasi masih manual
- Rencana lanjutan: unggah bukti transfer, laporan pendapatan per bulan, domain dan HTTPS
- Terima kasih, sesi tanya jawab

**Catatan**
Sebutkan keterbatasan lebih dulu sebelum ditanya. Lebih meyakinkan.

---

## Persiapan tanya jawab

| Kemungkinan pertanyaan | Jawaban singkat |
|---|---|
| Kenapa 12 tabel, bukan lebih sedikit? | Hasil normalisasi 3NF: fasilitas, reputasi, dan perawatan dipisah agar tidak ada redundansi. |
| Kenapa trigger, bukan validasi di PHP? | Aturan harus tetap berlaku walau data diubah lewat DBeaver atau aplikasi lain. |
| Bagaimana mencegah double booking? | Partial unique index `idx_kamar_aktif` pada `TRANSAKSI_SEWA` untuk status `Dibooking` dan `Aktif`. |
| Apa yang terjadi kalau penyewa di bawah 17 tahun? | Ditolak trigger, kecuali berstatus mahasiswa aktif IPB dengan NIM. |
| Kenapa `RESTRICT`, bukan `CASCADE`, di sebagian tabel? | Menghapus gedung tidak boleh menghapus riwayat kamar dan sewa. `CASCADE` hanya untuk data dependen seperti reputasi. |
| Apakah aplikasi aman dari SQL injection? | Semua kueri memakai prepared statement PDO, tidak ada nilai yang disisipkan ke string SQL. |
