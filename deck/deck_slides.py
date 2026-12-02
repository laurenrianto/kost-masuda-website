# -*- coding: utf-8 -*-
"""Slide bagian Dhayfan: Fase 2 dan Fase 4."""
import sys, os
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))

from build_deck import *   # noqa
from pptx.util import Inches, Pt
from pptx.enum.text import PP_ALIGN, MSO_ANCHOR
from pptx.enum.shapes import MSO_SHAPE
from pptx.dml.color import RGBColor

TOTAL = 5
prs = Presentation()
prs.slide_width = Inches(W)
prs.slide_height = Inches(H)

# =====================================================================
# 1. SAMPUL BAGIAN
# =====================================================================
s = prs.slides.add_slide(prs.slide_layouts[6])
s.shapes.add_picture(BG_PATH, 0, 0, width=Inches(W), height=Inches(H))

tf = tbox(s, ML, 0.52, 6.0, 0.26)
run(tf.paragraphs[0], "MASUDA KOST", 9.5, bold=True, color=MUTED, spacing=1.7)
pill(s, W - ML - 1.62, 0.46, 1.62, 0.34, "PROJEK BASDAT")

clover(s, 10.95, 1.05, 0.46, RGBColor(0xD8, 0xF1, 0xEA))
dots(s, 0.90, 5.55, 9, 4)

pill(s, ML, 1.62, 3.35, 0.36, "BAGIAN 2  ·  FASE 2 & FASE 4", size=8.5)

tf = tbox(s, ML, 2.18, 10.9, 2.3)
for i, (baris, warna) in enumerate([("PERANCANGAN LOGIS", NAVY),
                                   ("& IMPLEMENTASI APLIKASI", TEAL)]):
    p = tf.paragraphs[0] if i == 0 else tf.add_paragraph()
    p.line_spacing = 0.94
    run(p, baris, 40, bold=True, color=warna, spacing=-1.0)

tf = tbox(s, ML, 4.34, 8.9, 0.9)
p = tf.paragraphs[0]
p.line_spacing = 1.5
run(p, "Dari 12 tabel relasional 3NF menuju aplikasi web PHP dan PostgreSQL "
       "dengan dua peran pengguna.", 12.5, color=MUTED)

card(s, ML, 5.32, 6.55, 1.02, radius=0.10)
tf = tbox(s, ML + 0.30, 5.50, 5.9, 0.7)
p = tf.paragraphs[0]
run(p, "Dhayfan Akhtar Rianto", 13, bold=True, color=INK)
p2 = tf.add_paragraph()
run(p2, "M0405251048  ·  Paralel Praktikum 8", 10, color=MUTED)

clover(s, 11.55, 6.15, 0.38, RGBColor(0xD8, 0xF1, 0xEA))

# =====================================================================
# 2. FASE 2 - MODEL RELASIONAL
# =====================================================================
s = new_slide(prs, 2, TOTAL, "FASE 2  ·  PERANCANGAN LOGIS")
judul(s, ["DARI ERD KE 12 TABEL", "RELASIONAL"], y=1.14, size=30)

isi(s, "Setiap entitas dan relasi pada Fase 1 diturunkan menjadi tabel dengan primary key, "
       "foreign key, dan batas integritas. Skema dinormalisasi sampai Third Normal Form.",
    ML, 2.44, CW - 0.2, size=11.5)

TABEL = [
    ("CLIENT", "Data penyewa", [
        ("ID_Client", "PK"), ("Nama_Client", ""), ("Tanggal_Lahir", ""), ("NIM_IPB", "UQ")]),
    ("KAMAR", "Unit yang disewakan", [
        ("ID_Kamar", "PK"), ("ID_Gedung", "FK"), ("Nomor_Kamar", "UQ"), ("Harga_Bulanan", "")]),
    ("TRANSAKSI_SEWA", "Transaksi utama", [
        ("ID_Penyewaan", "PK"), ("ID_Client", "FK"), ("ID_Kamar", "FK"), ("Status_Sewa", "")]),
]

x0, y0, cw, ch, gap = ML, 3.16, 3.63, 2.26, 0.185
for i, (nama, ket, kolom) in enumerate(TABEL):
    x = x0 + i * (cw + gap)
    card(s, x, y0, cw, ch)
    shape(s, MSO_SHAPE.ROUNDED_RECTANGLE, x, y0, cw, 0.055, fill=MINT, line=None, adj=0.5)

    tf = tbox(s, x + 0.24, y0 + 0.26, cw - 0.48, 0.3)
    run(tf.paragraphs[0], nama, 12, bold=True, color=BLUE, spacing=0.3)
    tf = tbox(s, x + 0.24, y0 + 0.55, cw - 0.48, 0.24)
    run(tf.paragraphs[0], ket, 8.5, color=MUTED)

    for j, (kol, tag) in enumerate(kolom):
        ry = y0 + 0.92 + j * 0.31
        tf = tbox(s, x + 0.24, ry, cw - 1.0, 0.26)
        run(tf.paragraphs[0], kol, 10, color=INK)
        if tag:
            warna = MINT if tag == "PK" else (BLUE if tag == "FK" else MUTED)
            bw = 0.34 if tag == "UQ" else 0.30
            tf = tbox(s, x + cw - 0.24 - bw, ry + 0.01, bw, 0.22, align=PP_ALIGN.RIGHT)
            run(tf.paragraphs[0], tag, 7.5, bold=True, color=warna, spacing=0.5)

# pita bawah
strip = shape(s, MSO_SHAPE.ROUNDED_RECTANGLE, ML, 5.66, CW, 0.92, fill=BLUE, line=None, adj=0.12)
grad_fill(strip)
tf = tbox(s, ML + 0.34, 5.84, CW - 0.7, 0.6, anchor=MSO_ANCHOR.TOP)
p = tf.paragraphs[0]
run(p, "12 tabel  ·  Third Normal Form  ·  integritas referensial terjaga", 12.5, bold=True, color=WHITE)
p2 = tf.add_paragraph()
run(p2, "Primary key menjaga keunikan baris, foreign key menjaga hubungan antar tabel tetap sah.",
    9.5, color=RGBColor(0xE6, 0xF0, 0xFF))

# =====================================================================
# 3. FASE 2 - NORMALISASI
# =====================================================================
s = new_slide(prs, 3, TOTAL, "FASE 2  ·  PERANCANGAN LOGIS")
judul(s, ["NORMALISASI:", "FASILITAS DIPISAH DARI KAMAR"], y=1.14, size=28)

# kartu sebelum
card(s, ML, 2.52, 5.02, 3.06)
tf = tbox(s, ML + 0.28, 2.72, 4.4, 0.28)
run(tf.paragraphs[0], "SEBELUM", 9, bold=True, color=AMBER, spacing=1.2)
tf = tbox(s, ML + 0.28, 3.00, 4.4, 0.26)
run(tf.paragraphs[0], "KAMAR", 12, bold=True, color=BLUE)
for j, kol in enumerate(["ID_Kamar", "Nomor_Kamar", "Harga_Bulanan"]):
    tf = tbox(s, ML + 0.28, 3.34 + j * 0.28, 4.4, 0.24)
    run(tf.paragraphs[0], kol, 9.5, color=INK)

shape(s, MSO_SHAPE.ROUNDED_RECTANGLE, ML + 0.28, 4.22, 4.44, 0.52,
      fill=RGBColor(0xFD, 0xF2, 0xE6), line=None, adj=0.16)
tf = tbox(s, ML + 0.42, 4.34, 4.2, 0.3)
run(tf.paragraphs[0], "Fasilitas = 'AC, WiFi, Kasur, KM Dalam'", 9, bold=True, color=AMBER)

tf = tbox(s, ML + 0.28, 4.86, 4.4, 0.6)
p = tf.paragraphs[0]
p.line_spacing = 1.4
run(p, "Banyak nilai dalam satu kolom, data berulang di setiap baris kamar.",
    9, color=MUTED)

# panah putus-putus melengkung
panah_putus(s, 5.98, 4.02, 6.94, 4.02, c1=BLUE, c2=TEAL, bulge=0.34)

# kartu sesudah
card(s, 7.02, 2.52, 5.46, 3.06)
tf = tbox(s, 7.30, 2.72, 4.9, 0.28)
run(tf.paragraphs[0], "SESUDAH", 9, bold=True, color=MINT, spacing=1.2)

tf = tbox(s, 7.30, 3.00, 4.9, 0.26)
run(tf.paragraphs[0], "FASILITAS", 11.5, bold=True, color=BLUE)
tf = tbox(s, 7.30, 3.28, 4.9, 0.24)
run(tf.paragraphs[0], "ID_Fasilitas  ·  Nama_Fasilitas", 9, color=INK)

tf = tbox(s, 7.30, 3.66, 4.9, 0.26)
run(tf.paragraphs[0], "KAMAR_FASILITAS", 11.5, bold=True, color=BLUE)
tf = tbox(s, 7.30, 3.94, 4.9, 0.24)
run(tf.paragraphs[0], "ID_Kamar (FK)  ·  ID_Fasilitas (FK)", 9, color=INK)

shape(s, MSO_SHAPE.ROUNDED_RECTANGLE, 7.30, 4.36, 4.86, 0.86,
      fill=SOFTM, line=None, adj=0.14)
tf = tbox(s, 7.46, 4.50, 4.54, 0.66)
p = tf.paragraphs[0]
p.line_spacing = 1.4
run(p, "Satu kamar punya banyak fasilitas, satu fasilitas dipakai banyak kamar. "
       "Tidak ada teks berulang.", 9, color=RGBColor(0x0E, 0x6B, 0x5B))

# kotak HASIL bergradasi
hs = shape(s, MSO_SHAPE.ROUNDED_RECTANGLE, ML, 5.74, CW, 0.94, fill=BLUE, line=None, adj=0.32)
grad_fill(hs)
tf = tbox(s, ML + 0.34, 5.94, CW - 0.7, 0.56)
p = tf.paragraphs[0]
p.line_spacing = 1.35
run(p, "HASIL:  ", 11, bold=True, color=WHITE, spacing=0.8)
run(p, "redundansi hilang, pencarian fasilitas jadi satu kueri JOIN, dan perubahan "
       "nama fasilitas cukup di satu baris.", 11, color=WHITE)

# =====================================================================
# 4. FASE 4 - APLIKASI & CRUD
# =====================================================================
s = new_slide(prs, 4, TOTAL, "FASE 4  ·  APLIKASI WEB")
judul(s, ["APLIKASI WEB: DUA PERAN,", "SATU BASIS DATA"], y=1.14, size=28)

# pilihan teknologi
tech = ["PHP Native", "PostgreSQL 18.6", "PDO", "Session", "Prepared Statement"]
tx = ML
for t in tech:
    wid = 0.30 + 0.082 * len(t)
    shape(s, MSO_SHAPE.ROUNDED_RECTANGLE, tx, 2.44, wid, 0.34, fill=SOFT, line=None, adj=0.5)
    tf = tbox(s, tx, 2.53, wid, 0.22, align=PP_ALIGN.CENTER)
    run(tf.paragraphs[0], t, 8.5, bold=True, color=BLUE)
    tx += wid + 0.12

# kartu peran
for i, (nama, sub, butir_list) in enumerate([
    ("PENGURUS", "Admin operasional", [
        "Kelola gedung, kamar, penyewa",
        "Setujui atau tolak pengajuan",
        "Tangani tiket keluhan",
        "Kelola daftar hitam"]),
    ("PENGHUNI", "User penyewa", [
        "Lihat kamar tersedia",
        "Ajukan sewa dan pantau status",
        "Kirim tiket keluhan",
        "Lihat riwayat sewanya"]),
]):
    x = ML + i * 3.08
    card(s, x, 3.00, 2.95, 3.05)
    tf = tbox(s, x + 0.24, 3.18, 2.4, 0.26)
    run(tf.paragraphs[0], nama, 11, bold=True, color=BLUE, spacing=0.8)
    tf = tbox(s, x + 0.24, 3.44, 2.4, 0.22)
    run(tf.paragraphs[0], sub, 8.5, color=MUTED)
    for j, b in enumerate(butir_list):
        tf = tbox(s, x + 0.24, 3.78 + j * 0.52, 2.48, 0.48)
        p = tf.paragraphs[0]
        p.line_spacing = 1.3
        run(p, "— ", 8.5, bold=True, color=MINT)
        run(p, b, 8.5, color=INK)

# matriks CRUD
PX, PY, PW = 7.28, 2.44, 5.20
card(s, PX, PY, PW, 3.62)
tf = tbox(s, PX + 0.26, PY + 0.20, 4.6, 0.26)
run(tf.paragraphs[0], "FITUR CRUD", 9, bold=True, color=BLUE, spacing=1.2)

kolom_x = [PX + 0.26, PX + 3.28, PX + 3.74, PX + 4.20, PX + 4.66]
for label, cx in zip(["MODUL", "C", "R", "U", "D"], kolom_x):
    tf = tbox(s, cx, PY + 0.52, 0.5, 0.22,
              align=PP_ALIGN.LEFT if label == "MODUL" else PP_ALIGN.CENTER)
    run(tf.paragraphs[0], label, 7.5, bold=True, color=MUTED, spacing=0.8)

MODUL = [("Gedung", 4), ("Kamar", 4), ("Penyewa", 4), ("Penyewaan", 4), ("Keluhan", 4)]
for j, (nama, n) in enumerate(MODUL):
    ry = PY + 0.82 + j * 0.50
    shape(s, MSO_SHAPE.RECTANGLE, PX + 0.26, ry + 0.44, PW - 0.52, 0.008, fill=LINE, line=None)
    tf = tbox(s, PX + 0.26, ry + 0.10, 2.6, 0.26)
    run(tf.paragraphs[0], nama, 10, bold=True, color=INK)
    for k in range(4):
        cx = kolom_x[1 + k] + 0.16
        shape(s, MSO_SHAPE.OVAL, cx, ry + 0.16, 0.14, 0.14,
              fill=MINT if k < n else LINE, line=None)

tf = tbox(s, PX + 0.26, PY + 3.18, PW - 0.52, 0.28)
run(tf.paragraphs[0], "C = Create · R = Read · U = Update · D = Delete", 7.5, color=MUTED)

# catatan integrasi
card(s, ML, 6.22, CW, 0.56, radius=0.20)
tf = tbox(s, ML + 0.28, 6.36, CW - 0.56, 0.3)
run(tf.paragraphs[0], "Semua kueri memakai prepared statement, dan pesan penolakan berasal dari "
                      "constraint PostgreSQL, bukan validasi PHP.", 9, color=MUTED)

# =====================================================================
# 5. FASE 4 - ALUR
# =====================================================================
s = new_slide(prs, 5, TOTAL, "FASE 4  ·  ALUR PENGGUNAAN")
judul(s, ["ALUR PENYEWAAN KAMAR:", "PENGAJUAN SAMPAI SELESAI"], y=1.14, size=27)

LANGKAH = [
    ("01", "LIHAT KAMAR", "Penghuni membuka beranda, daftar kamar dibaca dari tabel KAMAR."),
    ("02", "AJUKAN SEWA", "Pilih kamar, tanggal mulai, durasi. Total dihitung dari harga di database."),
    ("03", "DIBOOKING", "Transaksi tersimpan, status kamar berubah otomatis lewat trigger."),
    ("04", "DISETUJUI", "Pengurus menyetujui. Status jadi Aktif, kamar menjadi Disewa."),
    ("05", "SELESAI", "Masa sewa berakhir, kamar kembali Available untuk penyewa berikutnya."),
]

sw, sgap = 2.18, 0.135
for i, (no, nama, ket) in enumerate(LANGKAH):
    x = ML + i * (sw + sgap)
    card(s, x, 2.66, sw, 2.12)
    tf = tbox(s, x + 0.22, 2.84, 1.4, 0.3)
    run(tf.paragraphs[0], no, 16, bold=True, color=TEAL)
    tf = tbox(s, x + 0.22, 3.24, sw - 0.44, 0.26)
    run(tf.paragraphs[0], nama, 9.5, bold=True, color=INK, spacing=0.6)
    tf = tbox(s, x + 0.22, 3.54, sw - 0.44, 1.1)
    p = tf.paragraphs[0]
    p.line_spacing = 1.35
    run(p, ket, 8, color=MUTED)

# aturan yang dijaga basis data
tf = tbox(s, ML, 5.10, 6.0, 0.26)
run(tf.paragraphs[0], "ATURAN YANG DIJAGA LANGSUNG OLEH BASIS DATA", 9, bold=True,
    color=BLUE, spacing=1.2)

ATURAN = [
    ("Satu kamar, satu sewa", "Partial unique index menolak booking ganda."),
    ("Penyewa blacklist", "Trigger menolak transaksi dari penyewa bermasalah."),
    ("Usia dan status kuliah", "Minimal 17 tahun, atau mahasiswa IPB dengan NIM."),
]
for i, (judul_a, ket) in enumerate(ATURAN):
    x = ML + i * (3.63 + 0.185)
    card(s, x, 5.44, 3.63, 1.12, radius=0.10)
    tf = tbox(s, x + 0.24, 5.58, 3.15, 0.24)
    run(tf.paragraphs[0], judul_a, 9.5, bold=True, color=INK)
    tf = tbox(s, x + 0.24, 5.84, 3.15, 0.6)
    p = tf.paragraphs[0]
    p.line_spacing = 1.3
    run(p, ket, 8, color=MUTED)

# ---------------------------------------------------------------- catatan pembicara
NOTES = {
    0: "Saya membahas dua bagian: perancangan logis Fase 2 dan implementasi aplikasi Fase 4. "
       "Keduanya menyambung: tabel hasil Fase 2 yang dipakai aplikasi Fase 4.",
    1: "Fase 1 menghasilkan ERD. Di Fase 2, ERD itu diturunkan menjadi 12 tabel. Setiap tabel "
       "punya primary key sebagai identitas unik dan foreign key untuk menjaga relasi. Contohnya "
       "CLIENT menyimpan penyewa, KAMAR menyimpan unit, TRANSAKSI_SEWA menyimpan transaksi yang "
       "menghubungkan keduanya. Skema dinormalisasi sampai 3NF agar tidak ada data berulang.",
    2: "Contoh normalisasi yang paling jelas ada di fasilitas kamar. Kalau fasilitas disimpan "
       "sebagai satu kolom teks, satu baris berisi beberapa nilai sekaligus dan data itu terulang "
       "di setiap kamar. Solusinya dipisah menjadi tabel FASILITAS dan tabel penghubung "
       "KAMAR_FASILITAS. Hasilnya hubungan banyak ke banyak, tanpa pengulangan.",
    3: "Aplikasi dibuat dengan PHP native dan PostgreSQL. Ada dua peran: pengurus dan penghuni. "
       "Pengurus mengelola gedung, kamar, penyewa, dan menyetujui pengajuan. Penghuni mengajukan "
       "sewa dan mengirim keluhan. Semua modul punya fitur CRUD lengkap.",
    4: "Alurnya: penghuni melihat kamar, mengajukan sewa, statusnya Dibooking. Pengurus menyetujui, "
       "status jadi Aktif dan kamar jadi Disewa. Setelah selesai, kamar kembali Available. Tiga "
       "aturan di bawah dijaga langsung oleh database, bukan oleh kode PHP, sehingga tetap berlaku "
       "walau data diubah dari luar aplikasi.",
}

for idx, slide in enumerate(prs.slides):
    if idx in NOTES:
        slide.notes_slide.notes_text_frame.text = NOTES[idx]

prs.core_properties.title = "Masuda Kost - Perancangan Logis & Implementasi Aplikasi"
prs.core_properties.author = "Dhayfan Akhtar Rianto"
prs.core_properties.subject = "Projek Basis Data - Fase 2 dan Fase 4"

out = os.path.join(os.path.dirname(os.path.abspath(__file__)),
                   "Dhayfan-Fase2-Fase4-MasudaKost.pptx")
prs.save(out)
print("tersimpan:", out)
print("jumlah slide:", len(prs.slides.__iter__.__self__._sldIdLst))
