# Kost Masuda - Aplikasi Web Pengelolaan Sewa Kamar

Proyek Fase 4 mata kuliah Basis Data. Aplikasi PHP native di atas basis data PostgreSQL
`kost_masuda` yang dirancang pada Fase 3 (12 relasi, 3NF, tiga trigger, satu partial unique index).

---

## 1. Proses bisnis utama

**Penyewaan kamar**, dengan alur:

1. Calon penyewa melihat kamar berstatus `Available` di beranda publik.
2. Penyewa masuk, memilih kamar, mengisi tanggal mulai dan durasi, lalu mengirim pengajuan.
3. Pengajuan tercatat di `TRANSAKSI_SEWA` dengan status `Dibooking`. Status kamar otomatis
   berubah menjadi `Dibooking` lewat trigger `trg_cek_status_kamar`.
4. Pengurus menyetujui (status menjadi `Aktif`, kamar menjadi `Disewa`) atau menolak
   (status `Dibatalkan`, kamar kembali `Available`).
5. Setelah masa sewa habis, pengurus menandai `Selesai` dan kamar kembali `Available`.
6. Sepanjang masa sewa, penyewa dapat mengirim tiket keluhan; pengurus menugaskan staf
   dan menutup tiket.

Entitas yang terlibat: `CLIENT`, `KAMAR`, `GEDUNG`, `TRANSAKSI_SEWA`, `REPUTASI`, `TIKET_KELUHAN`.

## 2. Fitur CRUD yang tersedia

| Entitas | Create | Read | Update | Delete |
|---|---|---|---|---|
| Gedung | `admin/gedung/create.php` | `admin/gedung/index.php` | `admin/gedung/edit.php` | `admin/gedung/delete.php` |
| Kamar (+ fasilitas) | `admin/kamar/create.php` | `admin/kamar/index.php` | `admin/kamar/edit.php` | `admin/kamar/delete.php` |
| Penyewa (+ reputasi) | `admin/penyewa/create.php` | `admin/penyewa/index.php` | `admin/penyewa/edit.php` | `admin/penyewa/delete.php` |
| Transaksi sewa | `admin/sewa/create.php`, `penghuni/sewa_baru.php` | `admin/sewa/index.php` | `admin/sewa/edit.php`, `admin/sewa/status.php` | `admin/sewa/delete.php` |
| Tiket keluhan | `penghuni/keluhan.php` | `admin/keluhan/index.php`, `penghuni/keluhan.php` | `admin/keluhan/edit.php`, `admin/keluhan/status.php` | `admin/keluhan/delete.php`, batal oleh penyewa |
| Daftar hitam (REPUTASI) | otomatis saat penyewa dibuat | `admin/penyewa/index.php` | `admin/penyewa/edit.php` | otomatis lewat CASCADE |

Hak akses dipisah dua peran: **pengurus** (admin, 6 akun di tabel `PENGURUS`) dan
**penghuni** (user, tabel `CLIENT`). Setiap halaman admin memanggil `wajib_admin()`,
setiap halaman penghuni memanggil `wajib_penghuni()`.

## 3. Cara menjalankan

Prasyarat: PostgreSQL 15+ (diuji 18.6), PHP 8.1+ dengan ekstensi `pdo_pgsql` (diuji 8.4.28).

```bash
# 1. buat database
psql -U postgres -h 127.0.0.1 -c "CREATE DATABASE kost_masuda WITH ENCODING 'UTF8'"

# 2. skema fisik + data uji + kolom kredensial
psql -U postgres -h 127.0.0.1 -d kost_masuda -f sql/01_ddl_kost_masuda.sql
psql -U postgres -h 127.0.0.1 -d kost_masuda -f sql/02_dml_kost_masuda.sql
psql -U postgres -h 127.0.0.1 -d kost_masuda -f sql/03_auth_tambahan.sql

# 3. kata sandi akun demo (default: kostmasuda)
php tools/seed_password.php

# 4. jalankan
php -S 127.0.0.1:8080 -t app
```

Buka `http://127.0.0.1:8080`.

Salin `app/config/local.example.php` menjadi `app/config/local.php`, lalu isi sandi PostgreSQL lokal masing-masing. `local.php` tidak ikut GitHub. `app/config/db.php` membaca file itu atau variabel lingkungan `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`.

### Akun demo

| Peran | ID | Kata sandi | Keterangan |
|---|---|---|---|
| Pengurus | `STF003` | `kostmasuda` | Ahmad Fauzi, Pengurus Gedung |
| Pengurus | `STF001` | `kostmasuda` | Rizky Ramadhan, Marketing |
| Penghuni | `CLN001` | `kostmasuda` | Budi Santoso, sewa aktif di kamar A1 |
| Penghuni | `CLN005` | `kostmasuda` | Joko Susilo, belum punya sewa |

## 4. Struktur folder

```
kost-masuda-web/
  app/                     # document root
    config/db.php          # koneksi PDO
    lib/
      bootstrap.php        # sesi, zona waktu, autoload manual
      helpers.php          # escape, rupiah, tanggal, CSRF, pesan error DB
      auth.php             # login pengurus/penghuni, guard peran
      layout.php           # kerangka halaman publik, admin, penghuni
    assets/style.css
    index.php              # beranda publik + pencarian kamar
    login.php  daftar.php  logout.php
    privasi.php  syarat.php
    admin/                 # dashboard + CRUD per entitas
    penghuni/              # portal penyewa
  sql/
    01_ddl_kost_masuda.sql # 12 tabel, index, trigger
    02_dml_kost_masuda.sql # data uji minimal 5 baris per tabel
    03_auth_tambahan.sql   # kolom Password_Hash
    kost_masuda_export.sql # dump lengkap database (pengumpulan saja, tidak di GitHub)
  tools/seed_password.php
  docs/screenshots/        # tangkapan layar untuk laporan
  mockup/mockup.html       # mockup desain awal
```

## 5. Aturan bisnis yang ditegakkan basis data, bukan aplikasi

Aplikasi tidak mengulang validasi yang sudah ada di DB. Pesan galat dari PostgreSQL
ditampilkan apa adanya lewat `pesan_db_error()`.

| Aturan | Ditegakkan oleh | Contoh penolakan |
|---|---|---|
| Satu kamar satu sewa aktif | `idx_kamar_aktif` (partial unique index) | "Kamar ini sudah punya pengajuan sewa yang masih berjalan" |
| Usia minimal 17 tahun atau mahasiswa IPB | trigger `trg_cek_client` | "Client ... berusia ... tahun dan bukan mahasiswa IPB" |
| Penyewa daftar hitam tidak boleh menyewa | trigger `trg_cek_client` | "Client CLN005 berstatus blacklist dan tidak dapat melakukan transaksi sewa" |
| Maksimal 13 gedung per pengurus | trigger `trg_cek_gedung` | "Pengurus ... sudah mengelola 13 gedung" |
| Status kamar mengikuti status sewa | trigger `trg_cek_status_kamar` | kamar otomatis `Dibooking`/`Disewa`/`Available` |
| Pembayaran maksimal 49 hari setelah jatuh tempo | CHECK `chk_ts_bayar_telat` | pelanggaran check constraint |
| NIK wajib untuk Perorangan, NPWP untuk PT | CHECK `chk_pemilik_exclusive_arc` | pelanggaran check constraint |
| Gedung/kamar yang masih dipakai tidak bisa dihapus | `ON DELETE RESTRICT` | "violates foreign key constraint" |

## 6. Keamanan yang diterapkan

- Semua kueri memakai **prepared statement** PDO, tanpa interpolasi nilai.
- Semua keluaran melewati `htmlspecialchars` lewat helper `e()`.
- Form POST dilindungi **token CSRF** (`csrf_field()` / `csrf_check()`).
- Kata sandi disimpan dengan `password_hash()` (bcrypt), diverifikasi `password_verify()`.
- Sesi memakai cookie `HttpOnly`, `SameSite=Lax`, dan `session_regenerate_id()` setelah login.
- Penghuni hanya bisa membaca dan mengubah data miliknya sendiri (filter `ID_Client` dari sesi).

## 7. Domain dan peluncuran

Saat ini aplikasi berjalan di `http://127.0.0.1:8080`. Yang **sudah** siap:

- `app/favicon.svg` dan `<link rel="icon">` di setiap halaman
- Halaman `/privasi.php` dan `/syarat.php`, tertaut di footer semua halaman publik
- Tidak ada badge "made with" atau atribusi pihak ketiga mana pun

Yang **belum** dan butuh tindakan pemilik situs, bukan kode:

1. **Domain kustom**: pembelian domain dan pengaturan DNS dilakukan di registrar
   (mis. `.id` lewat PANDI/reseller). Setelah domain ada, arahkan A record ke server,
   lalu pasang vhost dengan `DocumentRoot` ke folder `app/`.
2. **HTTPS**: pasang sertifikat (Let's Encrypt) setelah domain aktif.
3. `config/db.php` masih memakai kredensial lokal; ganti dengan kredensial server produksi.

Contoh konfigurasi Apache setelah domain aktif:

```apache
<VirtualHost *:443>
    ServerName kostmasuda.example.id
    DocumentRoot "C:/path/kost-masuda-web/app"
    <Directory "C:/path/kost-masuda-web/app">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

## 8. Catatan untuk penilaian

- 12 relasi, jumlah baris per tabel dapat diverifikasi dengan blok `SELECT` di akhir
  `02_dml_kost_masuda.sql`.
- Setiap angka di dashboard dihitung dengan `COUNT`/`SUM` dari basis data, tidak ada
  angka statis di kode.
- Data uji memuat skenario yang mengeksekusi semua aturan: penyewa di bawah 17 tahun
  yang tetap boleh karena mahasiswa IPB (`CLN004`), penyewa blacklist (`CLN006`),
  kamar `Maintenance` (`KMR012`), dan sewa lunas maupun belum dibayar.
