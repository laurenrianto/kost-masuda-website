# Dokumentasi Singkat Website Kost Masuda

## 1. Nama proses bisnis utama

Proses bisnis utama yang diimplementasikan adalah **penyewaan kamar kos**.

Alur prosesnya:

1. Penghuni melihat daftar kamar berstatus `Available`.
2. Penghuni memilih kamar, tanggal mulai, dan durasi sewa.
3. Penghuni mengirim pengajuan sewa.
4. Sistem menyimpan pengajuan pada tabel `TRANSAKSI_SEWA` dengan status `Dibooking`.
5. Pengurus memeriksa pengajuan melalui dashboard admin.
6. Pengurus menyetujui atau menolak pengajuan.
7. Jika disetujui, status transaksi menjadi `Aktif` dan status kamar menjadi `Disewa`.
8. Jika masa sewa selesai, status transaksi menjadi `Selesai` dan kamar kembali `Available`.

Sistem juga memiliki proses pendukung berupa pengelolaan gedung, pengelolaan kamar,
pengelolaan penyewa, dan penanganan tiket keluhan.

## 2. Fitur CRUD yang diimplementasikan

| Modul | Create | Read | Update | Delete |
|---|---|---|---|---|
| Gedung | Tambah gedung | Daftar gedung | Ubah gedung | Hapus gedung |
| Kamar | Tambah kamar dan fasilitas | Daftar kamar | Ubah kamar dan fasilitas | Hapus kamar |
| Penyewa | Tambah penyewa | Daftar penyewa | Ubah data dan reputasi | Hapus penyewa |
| Penyewaan | Buat pengajuan sewa | Daftar transaksi | Ubah status/transaksi | Hapus transaksi |
| Keluhan | Buat tiket keluhan | Daftar tiket | Ubah status dan petugas | Hapus/batalkan tiket |

Akses aplikasi dibagi menjadi dua peran:

- **Pengurus/Admin:** mengelola gedung, kamar, penyewa, transaksi sewa, keluhan, dan status daftar hitam.
- **Penghuni/User:** melihat kamar tersedia, mengajukan sewa, melihat status sewa, dan mengirim keluhan.

Aplikasi menggunakan PHP Native, PostgreSQL, PDO, prepared statement, session login,
CSRF token, dan `password_hash()` untuk kata sandi.

## 3. Cara menjalankan aplikasi

### Prasyarat

- PostgreSQL 15 atau lebih baru. Proyek diuji pada PostgreSQL 18.6.
- PHP 8.1 atau lebih baru dengan ekstensi `pdo_pgsql`. Proyek diuji pada PHP 8.4.28.

### Setup database

Jalankan perintah berikut dari folder proyek:

```bash
psql -U postgres -h 127.0.0.1 -c "CREATE DATABASE kost_masuda WITH ENCODING 'UTF8';"
psql -U postgres -h 127.0.0.1 -d kost_masuda -f sql/01_ddl_kost_masuda.sql
psql -U postgres -h 127.0.0.1 -d kost_masuda -f sql/02_dml_kost_masuda.sql
psql -U postgres -h 127.0.0.1 -d kost_masuda -f sql/03_auth_tambahan.sql
php tools/seed_password.php
```

Alternatifnya, file `sql/kost_masuda_export.sql` berisi export database lengkap.

### Setup konfigurasi

Salin `app/config/local.example.php` menjadi `app/config/local.php`, lalu isi konfigurasi PostgreSQL milikmu:

```php
return [
    'host' => '127.0.0.1',
    'port' => '5432',
    'name' => 'kost_masuda',
    'user' => 'postgres',
    'pass' => 'SANDI_POSTGRES_MILIKMU',
];
```

`local.php` tidak diunggah ke GitHub. File `app/config/db.php` akan membaca konfigurasi lokal itu.

### Menjalankan server

```bash
php -S 127.0.0.1:8080 -t app
```

Buka alamat berikut di browser:

```text
http://127.0.0.1:8080
```

### Akun demo

| Peran | ID | Kata sandi |
|---|---|---|
| Pengurus | `STF003` | `kostmasuda` |
| Penghuni | `CLN001` | `kostmasuda` |

## 4. Integritas dan aturan basis data

Beberapa aturan bisnis dijaga langsung oleh PostgreSQL:

- Partial unique index mencegah satu kamar memiliki lebih dari satu sewa `Dibooking` atau `Aktif`.
- Trigger menolak transaksi dari penyewa yang masuk daftar hitam.
- Trigger memeriksa syarat usia minimal 17 tahun atau mahasiswa aktif IPB dengan NIM.
- Trigger membatasi satu pengurus maksimal mengelola 13 gedung.
- Trigger menyinkronkan status kamar dengan status transaksi sewa.
- Constraint memeriksa rentang tanggal sewa dan batas keterlambatan pembayaran.

Dengan demikian, aturan tetap berlaku meskipun data diubah melalui aplikasi lain, bukan hanya melalui halaman PHP.
