# Berkas yang diunggah ke GitHub untuk tugas Basis Data

Unggah isi folder proyek `kost-masuda-web/` sebagai satu repository, **bukan ZIP-nya**.

## Wajib

- `app/` : seluruh source PHP, CSS dan favicon. Kecuali `app/config/local.php`.
- `sql/01_ddl_kost_masuda.sql` : struktur 12 tabel, constraint, index, trigger.
- `sql/02_dml_kost_masuda.sql` : data contoh untuk menjalankan aplikasi.
- `sql/03_auth_tambahan.sql` : kolom hash sandi untuk dua peran.
- `tools/seed_password.php` : menyiapkan kata sandi akun contoh setelah import.
- `README.md` : penjelasan dan langkah instalasi.
- `docs/Dokumentasi-Singkat-Fase4.md` : dokumentasi yang diminta tugas.
- `docs/screenshots/` : bukti tampilan dan CRUD.
- `.gitignore` : mencegah berkas lokal ikut terunggah.

## Opsional

- `deck/Dhayfan-Fase2-Fase4-MasudaKost.pptx` dan PDF: bagian presentasi Dhayfan.
- `mockup/mockup.html` + `mockup/favicon.svg`: rancangan awal.

## Jangan unggah

- `app/config/local.php`: sandi PostgreSQL pada laptop.
- `sql/kost_masuda_export.sql`: dump database lokal yang berisi hash akun demo dan data contoh. Jika dosen meminta dump lengkap, kirim ZIP pengumpulan terpisah atau buat dump dari database demo yang disanitasi.
- `cloudflared.log`, ZIP pengumpulan, render/preview sementara, `__pycache__/`.

## Cara dengan GitHub (tanpa gh CLI)

1. Masuk ke github.com, buat repository **Private** bernama `kost-masuda-web` tanpa centang Add README / .gitignore.
2. Di Git Bash, masuk ke folder proyek: `cd /c/Users/LOQ/kost-masuda-web`.
3. Jalankan `git add .`, lalu cek `git status --short` untuk memastikan `app/config/local.php` dan dump mentah tidak masuk.
4. Jalankan `git commit -m "Proyek Basis Data Fase 4: Kost Masuda"`.
5. Tambahkan remote sesuai URL repository milikmu: `git remote add origin https://github.com/USERNAME/kost-masuda-web.git`.
6. Jalankan `git push -u origin main` dan login GitHub ketika diminta.
7. Buka repository di browser, pastikan README, folder app, sql, docs, dan tools muncul. Bagikan link repo kepada dosen/kelompok. Untuk Private, undang kolaborator dari Settings > Collaborators.

Catatan: GitHub menyimpan kode, bukan menjalankan website PHP/PostgreSQL. Untuk menjalankan setelah clone, ikuti README.
