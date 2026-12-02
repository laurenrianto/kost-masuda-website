<?php
declare(strict_types=1);
require_once __DIR__ . '/../lib/bootstrap.php';

$user = wajib_penghuni();
$pdo  = db();

$stmt = $pdo->prepare(
    "SELECT ts.*, k.Nomor_Kamar, k.Harga_Bulanan, g.ID_Gedung, g.Alamat_Gedung, g.Tipe_Gedung,
            p.Nama_Pengurus, p.Nomor_Telpon
       FROM TRANSAKSI_SEWA ts
       JOIN KAMAR k ON ts.ID_Kamar = k.ID_Kamar
       JOIN GEDUNG g ON k.ID_Gedung = g.ID_Gedung
       JOIN PENGURUS p ON g.ID_Pengurus = p.ID_Pengurus
      WHERE ts.ID_Client = :id AND ts.Status_Sewa IN ('Dibooking', 'Aktif')
      ORDER BY ts.Tanggal_Mulai DESC
      LIMIT 1"
);
$stmt->execute(['id' => $user['id']]);
$sewa = $stmt->fetch();

$tiket = $pdo->prepare(
    'SELECT tk.ID_Tiket, tk.Isi_Keluhan, tk.Tanggal_Dibuat, tk.Tanggal_Selesai, tk.Status_Tiket,
            p.Nama_Pengurus
       FROM TIKET_KELUHAN tk
       LEFT JOIN PENGURUS p ON tk.ID_Pengurus = p.ID_Pengurus
      WHERE tk.ID_Client = :id
      ORDER BY tk.Tanggal_Dibuat DESC, tk.ID_Tiket DESC'
);
$tiket->execute(['id' => $user['id']]);
$daftar_tiket = $tiket->fetchAll();

$reputasi = $pdo->prepare('SELECT Status_Blacklist, Alasan_Blacklist FROM REPUTASI WHERE ID_Client = :id');
$reputasi->execute(['id' => $user['id']]);
$rep = $reputasi->fetch();
$blacklist = $rep && ($rep['status_blacklist'] === 't' || $rep['status_blacklist'] === true);

layout_penghuni($user, 'Beranda', 'dashboard', function () use ($sewa, $daftar_tiket, $blacklist, $rep) {
    ?>
<?php if ($blacklist): ?>
  <div class="flash err">
    Akun ini tercatat dalam daftar hitam: <?= e((string) $rep['alasan_blacklist']) ?>.
    Pengajuan sewa baru akan ditolak sampai pencatatan dicabut pengurus.
  </div>
<?php endif; ?>

<?php if (!$sewa): ?>
  <div class="panel">
    <div class="panel-h"><div><h2>Belum ada sewa aktif</h2><p>Kamu belum punya kamar yang sedang dibooking atau disewa</p></div></div>
    <div class="panel-b">
      <p class="muted" style="font-size:13px">Lihat kamar yang tersedia, lalu ajukan sewa. Pengajuan akan berstatus Dibooking sampai disetujui pengurus.</p>
      <a class="btn" href="/penghuni/sewa_baru.php">Ajukan sewa</a>
    </div>
  </div>
<?php else: ?>
  <?php
  $mulai = new DateTime($sewa['tanggal_mulai']);
  $selesai = new DateTime($sewa['tanggal_selesai']);
  $hari_ini = new DateTime('today');
  $total_hari = max(1, $mulai->diff($selesai)->days);
  $terpakai = $hari_ini > $mulai ? min($total_hari, $mulai->diff($hari_ini)->days) : 0;
  $persen = (int) round($terpakai / $total_hari * 100);
  $lunas = $sewa['tanggal_pembayaran'] !== null;
  ?>
  <div class="panel">
    <div class="panel-h">
      <div>
        <h2>Kamar <?= e($sewa['nomor_kamar']) ?> · <?= e($sewa['id_gedung']) ?></h2>
        <p><?= e($sewa['alamat_gedung']) ?> · <?= e($sewa['tipe_gedung']) ?></p>
      </div>
      <?php
      $kelas = $sewa['status_sewa'] === 'Aktif' ? 'badge dark' : 'badge warn';
      ?>
      <span class="<?= $kelas ?>"><?= e($sewa['status_sewa']) ?></span>
    </div>
    <div class="panel-b">
      <div class="grid" style="grid-template-columns:repeat(3,1fr);gap:18px">
        <div>
          <div class="muted" style="font-size:10.5px;text-transform:uppercase;letter-spacing:.06em;font-weight:700">Masa sewa</div>
          <div style="font-weight:700;margin-top:4px"><?= tanggal($sewa['tanggal_mulai']) ?> s.d. <?= tanggal($sewa['tanggal_selesai']) ?></div>
          <div class="bar" style="height:6px;background:#eeece2;border-radius:99px;margin-top:9px;overflow:hidden">
            <div style="height:100%;width:<?= $persen ?>%;background:var(--brand)"></div>
          </div>
          <div class="muted" style="font-size:11px;margin-top:5px"><?= $persen ?>% masa sewa terpakai</div>
        </div>
        <div>
          <div class="muted" style="font-size:10.5px;text-transform:uppercase;letter-spacing:.06em;font-weight:700">Jatuh tempo</div>
          <div style="font-weight:700;margin-top:4px"><?= tanggal($sewa['tanggal_jatuh_tempo']) ?></div>
          <div style="margin-top:8px">
            <?php if ($lunas): ?>
              <span class="badge">Dibayar <?= tanggal($sewa['tanggal_pembayaran']) ?></span>
            <?php else: ?>
              <span class="badge warn">Belum dibayar</span>
            <?php endif; ?>
          </div>
        </div>
        <div>
          <div class="muted" style="font-size:10.5px;text-transform:uppercase;letter-spacing:.06em;font-weight:700">Total biaya</div>
          <div style="font-weight:700;margin-top:4px"><?= rupiah($sewa['total_biaya']) ?></div>
          <div class="muted" style="font-size:11px;margin-top:4px"><?= rupiah($sewa['harga_bulanan']) ?> per bulan</div>
        </div>
      </div>

      <div class="form-aksi" style="margin-top:18px">
        <a class="btn ghost sm" href="/penghuni/keluhan.php">Ajukan keluhan</a>
        <span class="muted" style="font-size:11.5px;align-self:center">
          Pengurus gedung: <?= e($sewa['nama_pengurus']) ?> · <?= e($sewa['nomor_telpon']) ?>
        </span>
      </div>
    </div>
  </div>
<?php endif; ?>

<div class="panel">
  <div class="panel-h">
    <div><h2>Keluhan saya</h2><p><?= count($daftar_tiket) ?> tiket tercatat</p></div>
    <a class="btn ghost sm" href="/penghuni/keluhan.php">Tiket baru</a>
  </div>
  <div class="tabel-wrap">
    <table>
      <thead><tr><th>#</th><th>Keluhan</th><th>Dibuat</th><th>Status</th><th>Ditangani</th></tr></thead>
      <tbody>
      <?php if (!$daftar_tiket): ?>
        <tr><td colspan="5" class="empty">Belum ada keluhan. Laporkan kerusakan lewat menu Keluhan.</td></tr>
      <?php endif; ?>
      <?php foreach ($daftar_tiket as $t): ?>
        <?php
        $kelas = match ($t['status_tiket']) {
            'Baru'     => 'badge grey',
            'Diproses' => 'badge warn',
            default    => 'badge',
        };
        ?>
        <tr>
          <td><b><?= (int) $t['id_tiket'] ?></b></td>
          <td style="max-width:340px"><?= e($t['isi_keluhan']) ?></td>
          <td><?= tanggal($t['tanggal_dibuat']) ?></td>
          <td><span class="<?= $kelas ?>"><?= e($t['status_tiket']) ?></span></td>
          <td><?= $t['nama_pengurus'] ? e($t['nama_pengurus']) : '<span class="muted">Belum ditugaskan</span>' ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
});
