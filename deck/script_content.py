# -*- coding: utf-8 -*-
"""Isi naskah, dipisah agar mudah disunting."""
import os
from build_script import *   # noqa
from docx.enum.text import WD_ALIGN_PARAGRAPH

# ===================================================== judul
p = doc.add_paragraph()
p.paragraph_format.space_after = Pt(2)
r = p.add_run("NASKAH PRESENTASI")
r.font.size = Pt(9)
r.font.bold = True
r.font.color.rgb = TEAL
r.font.name = FONT

p = doc.add_paragraph()
p.paragraph_format.space_after = Pt(2)
r = p.add_run("Bagian Dhayfan: Fase 2 dan Fase 4")
r.font.size = Pt(22)
r.font.bold = True
r.font.color.rgb = NAVY
r.font.name = FONT

para("Sistem Basis Data Penyewaan Masuda Kost  ·  Projek Basis Data  ·  Paralel 8",
     size=10.5, color=GREY)
aturan()

para("Dhayfan Akhtar Rianto  ·  M0405251048", size=10, bold=True)
para("Total durasi sekitar 5 menit 10 detik: 5 slide, termasuk sampul bagian. "
     "Naskah ini ditulis untuk diucapkan, bukan dibaca kata per kata. "
     "Bagian yang ditandai miring adalah isyarat gerakan, bukan kalimat.",
     size=9.5, color=GREY, space_after=10)

# ===================================================== alokasi waktu
heading("Alokasi waktu", size=12, before=6, after=6)
tabel([
    ["Slide", "Isi", "Durasi"],
    ["1", "Sampul bagian dan perkenalan", "20 detik"],
    ["2", "Dari ERD ke 12 tabel relasional", "70 detik"],
    ["3", "Normalisasi fasilitas", "80 detik"],
    ["4", "Aplikasi web dan fitur CRUD", "70 detik"],
    ["5", "Alur penyewaan dan aturan database", "70 detik"],
    ["", "Total", "5 menit 10 detik"],
], [1.4, 11.2, 3.0])

# ===================================================== slide 1
heading("Slide 1  ·  Sampul bagian", size=13, before=16)
para("20 detik", size=9, color=TEAL, bold=True, space_after=6)

para("\u201cTerima kasih. Saya Dhayfan, bagian saya ada dua: perancangan logis di Fase 2 "
     "dan implementasi aplikasi di Fase 4. Dua bagian ini sebenarnya satu cerita, karena "
     "tabel yang saya rancang di Fase 2 itulah yang dipakai aplikasi di Fase 4.\u201d",
     size=11, spacing=1.35)
isyarat("berdiri di sisi kiri layar, tangan terbuka ke arah slide, jangan membaca teks.")

# ===================================================== slide 2
heading("Slide 2  ·  Dari ERD ke 12 tabel relasional", size=13, before=14)
para("70 detik", size=9, color=TEAL, bold=True, space_after=6)

para("\u201cDi Fase 1 kita sudah punya ERD. Di Fase 2, ERD itu saya turunkan menjadi 12 tabel "
     "relasional. Aturan turunannya sederhana: entitas menjadi tabel, atribut menjadi kolom, "
     "dan hubungan antar entitas menjadi foreign key.\u201d", size=11, spacing=1.35)

para("\u201cSaya ambil tiga tabel yang paling sering dipakai. CLIENT menyimpan data penyewa, "
     "dengan ID_Client sebagai primary key. KAMAR menyimpan unit yang disewakan, dan di dalamnya "
     "ada ID_Gedung sebagai foreign key, jadi jelas kamar itu milik gedung mana. "
     "TRANSAKSI_SEWA menyimpan transaksi, dan dia membawa dua foreign key sekaligus, "
     "ID_Client dan ID_Kamar.\u201d", size=11, spacing=1.35)

para("\u201cHasil akhirnya 12 tabel yang sudah memenuhi Third Normal Form. Artinya tidak ada data "
     "yang berulang tanpa alasan, dan setiap kolom bergantung penuh pada kunci tabelnya.\u201d",
     size=11, spacing=1.35)
isyarat("saat menyebut CLIENT, KAMAR, TRANSAKSI_SEWA, tunjuk kartu yang sesuai, lalu tunjuk pita "
        "gradien di bawah sebagai penutup.")

# ===================================================== slide 3
heading("Slide 3  ·  Normalisasi: fasilitas dipisah dari kamar", size=13, before=14)
para("80 detik", size=9, color=TEAL, bold=True, space_after=6)

para("\u201cContoh normalisasi yang paling mudah dilihat ada di fasilitas kamar.\u201d",
     size=11, spacing=1.35)

para("\u201cKalau fasilitas disimpan sebagai satu kolom teks di tabel KAMAR, isinya bisa "
     "\u2018AC, WiFi, Kasur, KM Dalam\u2019. Sekilas praktis, tapi ada tiga masalah. Satu, satu kolom "
     "berisi banyak nilai sekaligus. Dua, data itu terulang di setiap baris kamar. Tiga, kalau mau "
     "mencari semua kamar yang ada AC, kita harus mencocokkan teks, bukan kueri yang rapi.\u201d",
     size=11, spacing=1.35)

para("\u201cSolusinya saya pisahkan menjadi dua tabel. FASILITAS menyimpan daftar fasilitas, satu "
     "fasilitas satu baris. KAMAR_FASILITAS menjadi tabel penghubung yang isinya pasangan "
     "ID_Kamar dan ID_Fasilitas.\u201d", size=11, spacing=1.35)

para("\u201cDampaknya, hubungan jadi banyak ke banyak. Satu kamar bisa punya banyak fasilitas, satu "
     "fasilitas dipakai banyak kamar, dan tidak ada teks yang berulang. Mencari kamar ber-AC cukup "
     "satu JOIN, dan kalau nama fasilitas berubah, kita ubah satu baris saja.\u201d",
     size=11, spacing=1.35)
isyarat("tunjuk kotak oranye saat menyebut tiga masalah, lalu ikuti panah putus-putus ke kanan, "
        "dan berhenti di kotak HASIL.")

# ===================================================== slide 4
heading("Slide 4  ·  Aplikasi web dan fitur CRUD", size=13, before=14)
para("70 detik", size=9, color=TEAL, bold=True, space_after=6)

para("\u201cMasuk ke Fase 4. Basis data ini saya pakai di aplikasi web dengan PHP native dan "
     "PostgreSQL, koneksinya lewat PDO.\u201d", size=11, spacing=1.35)

para("\u201cAda dua peran. Pengurus adalah admin: dia kelola gedung, kamar, penyewa, menyetujui "
     "atau menolak pengajuan sewa, menangani keluhan, dan mengatur daftar hitam. Penghuni adalah "
     "user: dia melihat kamar yang tersedia, mengajukan sewa, memantau status, dan mengirim "
     "keluhan.\u201d", size=11, spacing=1.35)

para("\u201cDi panel kanan terlihat lima modul, dan semuanya punya fitur lengkap: create, read, "
     "update, delete. Jadi ini bukan cuma halaman tampilan, tapi benar-benar operasi ke database.\u201d",
     size=11, spacing=1.35)

para("\u201cSatu hal yang saya tekankan: aplikasi tidak mengulang validasi yang sudah dijaga "
     "database. Kalau input melanggar aturan, pesan penolakan datang dari PostgreSQL, dan aplikasi "
     "menampilkannya apa adanya.\u201d", size=11, spacing=1.35)
isyarat("sebut dua peran sambil menunjuk kartu PENGURUS lalu PENGHUNI, lalu geser tangan ke "
        "matriks CRUD.")

# ===================================================== slide 5
heading("Slide 5  ·  Alur penyewaan kamar", size=13, before=14)
para("70 detik", size=9, color=TEAL, bold=True, space_after=6)

para("\u201cIni alur penyewaan kamar, proses bisnis utama kami.\u201d", size=11, spacing=1.35)

para("\u201cPenghuni membuka beranda dan melihat kamar yang statusnya Available. Dia memilih kamar, "
     "mengisi tanggal mulai dan durasi, lalu mengirim pengajuan. Total biaya dihitung dari harga "
     "kamar di database, bukan dari angka yang dikirim browser.\u201d", size=11, spacing=1.35)

para("\u201cSetelah tersimpan, transaksi berstatus Dibooking, dan status kamar ikut berubah otomatis "
     "lewat trigger. Pengurus melihat pengajuan di dashboard, lalu menyetujui. Status jadi Aktif, "
     "kamar jadi Disewa. Saat masa sewa selesai, pengurus menandai selesai, dan kamar kembali "
     "Available.\u201d", size=11, spacing=1.35)

para("\u201cTiga aturan di bawah dijaga langsung oleh database: satu kamar hanya boleh punya satu "
     "sewa aktif, penyewa berstatus blacklist ditolak, dan penyewa harus berusia minimal 17 tahun "
     "atau mahasiswa IPB dengan NIM. Karena dijaga di database, aturan ini tetap berlaku walaupun "
     "data diubah dari luar aplikasi, misalnya lewat DBeaver.\u201d", size=11, spacing=1.35)
isyarat("telusuri kartu 01 sampai 05 dengan tangan, lalu berhenti di tiga kartu aturan.")

# ===================================================== penutup
heading("Penutup dan transisi", size=13, before=14)
para("\u201cItu bagian saya. Selanjutnya Isti akan menunjukkan demo aplikasinya langsung.\u201d",
     size=11, spacing=1.35)
isyarat("langsung duduk setelah kalimat ini, jangan menambah penjelasan baru.")

# ===================================================== Q&A
heading("Antisipasi pertanyaan", size=14, before=18, after=6)
para("Jawab singkat dulu, lalu berhenti. Jangan menambah cerita kalau tidak ditanya.",
     size=9.5, color=GREY, space_after=8)

tabel([
    ["Pertanyaan", "Jawaban"],
    ["Kenapa harus 12 tabel, tidak lebih sedikit?",
     "Itu hasil transformasi ERD dan normalisasi 3NF. Fasilitas, reputasi, dan perawatan dipisah "
     "supaya tidak ada data berulang dan setiap tabel punya satu topik."],
    ["Kenapa aturan ditaruh di trigger, bukan di PHP?",
     "Supaya aturan tetap berlaku walau data diubah dari luar aplikasi, misalnya lewat DBeaver "
     "atau skrip lain. Kalau hanya di PHP, aturan bisa dilewati."],
    ["Bagaimana mencegah satu kamar dipesan dua orang?",
     "Ada partial unique index bernama idx_kamar_aktif pada tabel TRANSAKSI_SEWA, khusus untuk "
     "status Dibooking dan Aktif. Percobaan kedua langsung ditolak database."],
    ["Apa arti 3NF secara sederhana?",
     "Setiap kolom bergantung pada kunci tabelnya, bukan pada kolom lain yang bukan kunci. "
     "Jadi tidak ada data yang menumpang di kolom yang salah."],
    ["Kenapa ada RESTRICT dan CASCADE?",
     "RESTRICT melindungi riwayat, jadi gedung atau kamar yang masih dipakai tidak bisa dihapus. "
     "CASCADE hanya untuk data yang memang ikut induknya, seperti reputasi dan kamar_fasilitas."],
    ["Apakah aplikasinya aman dari SQL injection?",
     "Semua kueri memakai prepared statement PDO, jadi nilai dari form tidak pernah disisipkan "
     "langsung ke dalam string SQL."],
    ["Kenapa memakai PostgreSQL, bukan MySQL?",
     "Karena butuh CHECK yang lengkap, partial unique index bawaan, dan PL/pgSQL untuk trigger."],
], [6.4, 10.2], size=9)

# ===================================================== versi singkat
heading("Versi 30 detik per slide, kalau waktu mepet", size=13, before=16)
para("Slide 2: \u201cERD Fase 1 saya turunkan jadi 12 tabel. Entitas jadi tabel, hubungan jadi "
     "foreign key, hasilnya 3NF.\u201d", size=10, spacing=1.3)
para("Slide 3: \u201cFasilitas yang tadinya satu kolom teks saya pisah jadi tabel FASILITAS dan "
     "KAMAR_FASILITAS, supaya tidak ada data berulang.\u201d", size=10, spacing=1.3)
para("Slide 4: \u201cAplikasi PHP dan PostgreSQL, dua peran, lima modul dengan CRUD lengkap.\u201d",
     size=10, spacing=1.3)
para("Slide 5: \u201cPenghuni ajukan sewa, pengurus setujui, status kamar berubah otomatis, dan "
     "aturan pentingnya dijaga database.\u201d", size=10, spacing=1.3)

# ===================================================== catatan latihan
heading("Catatan latihan", size=13, before=16)
for t in [
    "Latihan minimal dua kali dengan stopwatch. Target 5 menit, toleransi plus minus 30 detik.",
    "Jangan menghafal kalimat. Hafalkan urutan: tabel, normalisasi, aplikasi, alur.",
    "Kalau lupa angka, sebut yang aman: \u201c12 tabel\u201d, \u201clima modul\u201d, \u201ctiga aturan\u201d.",
    "Jangan membaca slide. Slide hanya untuk menunjuk, kalimat tetap dari mulut sendiri.",
    "Saat demo dipegang Isti, jangan menyela. Simpan komentar untuk sesi tanya jawab.",
]:
    p = doc.add_paragraph(style="List Bullet")
    p.paragraph_format.space_after = Pt(4)
    p.paragraph_format.line_spacing = 1.25
    r = p.add_run(t)
    r.font.size = Pt(10)
    r.font.name = FONT

out = os.path.join(os.path.dirname(os.path.abspath(__file__)),
                   "Naskah-Presentasi-Dhayfan.docx")
doc.save(out)
print("tersimpan:", out)
