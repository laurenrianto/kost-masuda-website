<?php
declare(strict_types=1);
require_once __DIR__ . '/lib/bootstrap.php';

layout_publik('Kebijakan Privasi', function () {
    ?>
<article class="legal">
  <div class="eyebrow">Dokumen</div>
  <h1>Kebijakan Privasi</h1>
  <div class="meta">Berlaku sejak 29 November 2026 · Kost Masuda, Dramaga, Bogor</div>

  <h3>1. Data yang kami simpan</h3>
  <p>Kami hanya menyimpan data yang diperlukan untuk mengelola sewa kamar:</p>
  <ul>
    <li><b>Identitas penyewa:</b> nama, nomor telepon, tanggal lahir, status mahasiswa IPB, dan NIM bila ada.</li>
    <li><b>Data sewa:</b> kamar, periode, nominal, tanggal jatuh tempo, dan tanggal pembayaran.</li>
    <li><b>Keluhan:</b> isi laporan, kamar terkait, pengurus yang menangani, dan status penyelesaian.</li>
    <li><b>Status reputasi:</b> penanda daftar hitam beserta alasannya, bila pernah dicatat.</li>
  </ul>

  <h3>2. Tujuan pemrosesan</h3>
  <ul>
    <li>Memeriksa kelayakan penyewa: usia minimal 17 tahun atau mahasiswa aktif IPB.</li>
    <li>Mencatat transaksi sewa dan menagih sesuai tanggal jatuh tempo.</li>
    <li>Menangani keluhan fasilitas dan mencegah satu kamar dipesan dua kali.</li>
  </ul>

  <h3>3. Siapa yang dapat mengakses</h3>
  <p>Data sewa dan keluhan dapat dibaca oleh pengurus yang ditugaskan pada gedung tempat kamu menyewa.
     Pemilik gedung menerima rekap pendapatan tanpa detail keluhan pribadi. Data tidak dijual,
     tidak dibagikan ke pihak ketiga, dan tidak dipakai untuk iklan.</p>

  <h3>4. Lama penyimpanan</h3>
  <p>Data sewa disimpan selama masa sewa berjalan ditambah 12 bulan untuk keperluan administrasi dan penagihan.
     Data keluhan disimpan 12 bulan setelah tiket dinyatakan selesai.</p>

  <h3>5. Hak kamu</h3>
  <p>Kamu dapat meminta salinan data, perbaikan data yang keliru, atau penghapusan data yang tidak lagi diperlukan.
     Permintaan yang berkaitan dengan kewajiban pembukuan dapat ditolak sebagian. Ajukan lewat pengurus gedung.</p>

  <h3>6. Cookie dan sesi</h3>
  <p>Situs ini hanya memakai cookie sesi untuk menjaga status login. Tidak ada cookie iklan maupun pelacakan pihak ketiga.</p>

  <h3>7. Perubahan kebijakan</h3>
  <p>Bila ada perubahan cara pengelolaan data, halaman ini diperbarui dan tanggal berlakunya diubah.
     Perubahan berlaku untuk data yang tersimpan setelah tanggal tersebut.</p>
</article>
<?php
});
