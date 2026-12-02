<?php
declare(strict_types=1);
require_once __DIR__ . '/../lib/bootstrap.php';

$user = wajib_admin();
$pdo  = db();

$kpi = $pdo->query(
    "SELECT (SELECT COUNT(*) FROM GEDUNG) AS gedung,
            (SELECT COUNT(*) FROM KAMAR)  AS kamar,
            (SELECT COUNT(*) FROM KAMAR WHERE Status_Kamar = 'Available') AS tersedia,
            (SELECT COUNT(*) FROM TRANSAKSI_SEWA WHERE Status_Sewa = 'Dibooking') AS menunggu,
            (SELECT COUNT(*) FROM TRANSAKSI_SEWA WHERE Status_Sewa = 'Aktif') AS aktif,
            (SELECT COUNT(*) FROM TIKET_KELUHAN WHERE Status_Tiket <> 'Selesai') AS tiket,
            (SELECT COALESCE(SUM(Total_Biaya), 0) FROM TRANSAKSI_SEWA WHERE Tanggal_Pembayaran IS NOT NULL) AS pendapatan,
            (SELECT COUNT(*) FROM TRANSAKSI_SEWA WHERE Tanggal_Pembayaran IS NOT NULL) AS transaksi_lunas,
            (SELECT COUNT(*) FROM REPUTASI WHERE Status_Blacklist = TRUE) AS blacklist"
)->fetch();

$menunggu = $pdo->query(
    "SELECT ts.ID_Penyewaan, ts.Tanggal_Mulai, ts.Tanggal_Selesai, ts.Total_Biaya,
            c.Nama_Client, c.ID_Client, k.Nomor_Kamar, g.ID_Gedung, g.Alamat_Gedung
       FROM TRANSAKSI_SEWA ts
       JOIN CLIENT c ON ts.ID_Client = c.ID_Client
       JOIN KAMAR k ON ts.ID_Kamar = k.ID_Kamar
       JOIN GEDUNG g ON k.ID_Gedung = g.ID_Gedung
      WHERE ts.Status_Sewa = 'Dibooking'
      ORDER BY ts.Tanggal_Mulai ASC
      LIMIT 6"
)->fetchAll();

$tiket = $pdo->query(
    "SELECT tk.ID_Tiket, tk.Isi_Keluhan, tk.Tanggal_Dibuat, tk.Status_Tiket,
            c.Nama_Client, k.Nomor_Kamar, k.ID_Gedung
       FROM TIKET_KELUHAN tk
       JOIN CLIENT c ON tk.ID_Client = c.ID_Client
       JOIN KAMAR k ON tk.ID_Kamar = k.ID_Kamar
      WHERE tk.Status_Tiket <> 'Selesai'
      ORDER BY CASE tk.Status_Tiket WHEN 'Baru' THEN 1 ELSE 2 END, tk.Tanggal_Dibuat ASC
      LIMIT 5"
)->fetchAll();

// beban pengurus gedung terhadap batas 13 (kueri 4.6)
$beban = $pdo->query(
    "SELECT p.ID_Pengurus, p.Nama_Pengurus,
            COUNT(g.ID_Gedung) AS jumlah,
            (13 - COUNT(g.ID_Gedung)) AS sisa
       FROM PENGURUS p
       LEFT JOIN GEDUNG g ON p.ID_Pengurus = g.ID_Pengurus
      WHERE p.Jenis_Pengurus = 'Pengurus Gedung'
      GROUP BY p.ID_Pengurus, p.Nama_Pengurus
      ORDER BY jumlah DESC"
)->fetchAll();

layout_admin($user, 'Dashboard', 'dashboard', function () use ($kpi, $menunggu, $tiket, $beban) {
    ?>
<div class="kpis">
  <div class="kpi">
    <span>Gedung</span><b><?= (int) $kpi['gedung'] ?></b>
    <i><?= (int) $kpi['kamar'] ?> unit kamar</i>
  </div>
  <div class="kpi">
    <span>Kamar tersedia</span>
    <b><?= (int) $kpi['tersedia'] ?> <span style="font-size:13px;color:#8b948c">/ <?= (int) $kpi['kamar'] ?></span></b>
    <i><?= (int) $kpi['aktif'] ?> sedang disewa</i>
  </div>
  <div class="kpi">
    <span>Pengajuan menunggu</span><b><?= (int) $kpi['menunggu'] ?></b>
    <i style="color:var(--warn)">perlu persetujuan</i>
  </div>
  <div class="kpi">
    <span>Pendapatan lunas</span><b><?= rupiah($kpi['pendapatan']) ?></b>
    <i><?= (int) $kpi['transaksi_lunas'] ?> transaksi</i>
  </div>
</div>

<div class="cols">
  <div class="panel">
    <div class="panel-h">
      <div><h2>Pengajuan sewa menunggu persetujuan</h2><p>Setujui untuk mengubah kamar menjadi Disewa</p></div>
      <a class="btn ghost sm" href="/admin/sewa/index.php?status=Dibooking">Lihat semua</a>
    </div>
    <div class="tabel-wrap">
      <table>
        <thead><tr><th>Penyewa</th><th>Kamar</th><th>Mulai</th><th class="num">Total</th><th class="num">Aksi</th></tr></thead>
        <tbody>
        <?php if (!$menunggu): ?>
          <tr><td colspan="5" class="empty">Tidak ada pengajuan yang menunggu. Semua sudah diproses.</td></tr>
        <?php endif; ?>
        <?php foreach ($menunggu as $m): ?>
          <tr>
            <td><b><?= e($m['nama_client']) ?></b><br>
                <span class="muted" style="font-size:11px"><?= e($m['id_client']) ?></span></td>
            <td><?= e($m['nomor_kamar']) ?> · <?= e($m['id_gedung']) ?><br>
                <span class="muted" style="font-size:11px"><?= e($m['alamat_gedung']) ?></span></td>
            <td><?= tanggal($m['tanggal_mulai']) ?><br>
                <span class="muted" style="font-size:11px">s.d. <?= tanggal($m['tanggal_selesai']) ?></span></td>
            <td class="num"><?= rupiah($m['total_biaya']) ?></td>
            <td>
              <div class="aksi">
                <form method="post" action="/admin/sewa/status.php">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int) $m['id_penyewaan'] ?>">
                  <input type="hidden" name="aksi" value="setujui">
                  <button class="btn sm" type="submit">Setujui</button>
                </form>
                <form method="post" action="/admin/sewa/status.php"
                      onsubmit="return confirm('Batalkan pengajuan ini?')">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int) $m['id_penyewaan'] ?>">
                  <input type="hidden" name="aksi" value="tolak">
                  <button class="btn danger sm" type="submit">Tolak</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="panel">
    <div class="panel-h">
      <div><h2>Tiket keluhan terbuka</h2><p><?= (int) $kpi['tiket'] ?> tiket belum selesai</p></div>
      <a class="btn ghost sm" href="/admin/keluhan/index.php">Buka</a>
    </div>
    <div class="tabel-wrap">
      <table>
        <tbody>
        <?php if (!$tiket): ?>
          <tr><td class="empty">Tidak ada keluhan terbuka.</td></tr>
        <?php endif; ?>
        <?php foreach ($tiket as $t): ?>
          <?php $kelas = $t['status_tiket'] === 'Baru' ? 'badge grey' : 'badge warn'; ?>
          <tr>
            <td>
              <div style="display:flex;justify-content:space-between;gap:10px;align-items:center">
                <b style="font-size:12.5px"><?= e($t['nama_client']) ?></b>
                <span class="<?= $kelas ?>"><?= e($t['status_tiket']) ?></span>
              </div>
              <div style="font-size:12px;margin-top:2px"><?= e($t['isi_keluhan']) ?></div>
              <div class="muted" style="font-size:11px;margin-top:3px">
                Kamar <?= e($t['nomor_kamar']) ?> · <?= e($t['id_gedung']) ?> · <?= tanggal($t['tanggal_dibuat']) ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="panel" style="margin-top:14px">
  <div class="panel-h">
    <div><h2>Beban pengurus gedung</h2><p>Batas maksimal 13 gedung per pengurus, dijaga otomatis oleh basis data</p></div>
    <span class="badge grey"><?= (int) $kpi['tersedia'] ?> kamar siap disewa</span>
  </div>
  <div class="tabel-wrap">
    <table>
      <thead><tr><th>ID</th><th>Pengurus</th><th class="num">Gedung dikelola</th><th class="num">Sisa kuota</th></tr></thead>
      <tbody>
      <?php foreach ($beban as $b): ?>
        <tr>
          <td><b><?= e($b['id_pengurus']) ?></b></td>
          <td><?= e($b['nama_pengurus']) ?></td>
          <td class="num"><?= (int) $b['jumlah'] ?></td>
          <td class="num"><?= (int) $b['sisa'] ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
});
