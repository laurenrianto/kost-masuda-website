<?php
declare(strict_types=1);
require_once __DIR__ . '/lib/bootstrap.php';

layout_publik('Syarat dan Ketentuan', function () {
    ?>
<article class="legal">
  <div class="eyebrow">Dokumen</div>
  <h1>Syarat dan Ketentuan</h1>
  <div class="meta">Berlaku sejak 29 November 2026 · Kost Masuda, Dramaga, Bogor</div>

  <h3>1. Kelayakan penyewa</h3>
  <p>Penyewa wajib berusia minimal 17 tahun, atau berstatus mahasiswa aktif IPB University dengan NIM yang terdaftar.
     Sistem menolak transaksi yang tidak memenuhi salah satu syarat tersebut.</p>

  <h3>2. Pengajuan dan persetujuan sewa</h3>
  <ul>
    <li>Pengajuan yang dikirim berstatus <b>Dibooking</b> sampai disetujui pengurus.</li>
    <li>Satu kamar hanya dapat memiliki satu pengajuan aktif pada satu waktu. Aturan ini ditegakkan langsung di basis data.</li>
    <li>Pengurus dapat menolak pengajuan bila data tidak lengkap atau kamar tidak lagi tersedia.</li>
  </ul>

  <h3>3. Pembayaran</h3>
  <p>Pembayaran dilakukan paling lambat pada tanggal jatuh tempo yang tercantum di halaman sewa.
     Keterlambatan lebih dari 49 hari setelah jatuh tempo tidak dapat dicatat oleh sistem, dan pengajuan dapat dibatalkan.</p>

  <h3>4. Pembatalan</h3>
  <p>Penyewa dapat mengajukan pembatalan sebelum masa sewa dimulai. Setelah masa sewa berjalan,
     pembatalan mengikuti kesepakatan dengan pengurus gedung dan tidak menghapus kewajiban yang sudah jatuh tempo.</p>

  <h3>5. Perawatan dan akses kamar</h3>
  <p>Pengurus berhak masuk ke kamar untuk perawatan terjadwal dengan pemberitahuan sebelumnya,
     atau tanpa pemberitahuan bila terjadi keadaan darurat seperti kebocoran, korsleting, atau bahaya kebakaran.</p>

  <h3>6. Kerusakan dan kebersihan</h3>
  <p>Penyewa menjaga kamar dan fasilitas bersama. Kerusakan akibat kelalaian penyewa diperbaiki dengan biaya penyewa,
     dibuktikan lewat tiket keluhan yang tercatat.</p>

  <h3>7. Daftar hitam</h3>
  <p>Penyewa dapat dicatat dalam daftar hitam bila menunggak pembayaran melebihi batas, merusak fasilitas,
     atau melanggar aturan gedung. Pencatatan menyertakan alasan dan tanggal. Penyewa berhak mengajukan keberatan
     kepada pengurus, dan pencatatan dapat dicabut bila keberatan diterima.</p>

  <h3>8. Batasan tanggung jawab</h3>
  <p>Pengelola tidak bertanggung jawab atas kehilangan barang pribadi yang tidak dititipkan.
     Pengelola bertanggung jawab atas pemeliharaan struktur bangunan dan fasilitas bersama.</p>

  <h3>9. Perubahan ketentuan</h3>
  <p>Ketentuan dapat diperbarui sewaktu-waktu. Versi yang berlaku adalah yang tercantum di halaman ini
     pada saat transaksi dibuat.</p>
</article>
<?php
});
