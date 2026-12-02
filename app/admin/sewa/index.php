<?php
declare(strict_types=1);
require_once __DIR__ . '/../../lib/bootstrap.php';

$user = wajib_admin();
$pdo  = db();

$filter = $_GET['status'] ?? '';
$boleh  = ['Dibooking', 'Aktif', 'Selesai', 'Dibatalkan'];
if (!in_array($filter, $boleh, true)) {
    $filter = '';
}

$sql = "SELECT ts.ID_Penyewaan, ts.Tanggal_Mulai, ts.Tanggal_Selesai, ts.Tanggal_Jatuh_Tempo,
               ts.Tanggal_Pembayaran, ts.Total_Biaya, ts.Status_Sewa,
               c.Nama_Client, c.ID_Client,
               k.Nomor_Kamar, k.ID_Kamar,
               g.Alamat_Gedung, g.ID_Gedung
          FROM TRANSAKSI_SEWA ts
          JOIN CLIENT c ON ts.ID_Client = c.ID_Client
          JOIN KAMAR k ON ts.ID_Kamar = k.ID_Kamar
          JOIN GEDUNG g ON k.ID_Gedung = g.ID_Gedung";
$params = [];
if ($filter !== '') {
    $sql .= ' WHERE ts.Status_Sewa = :status';
    $params['status'] = $filter;
}
$sql .= ' ORDER BY ts.Tanggal_Mulai DESC, ts.ID_Penyewaan DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$sewa = $stmt->fetchAll();

$ringkas = $pdo->query(
    "SELECT Status_Sewa, COUNT(*) AS n FROM TRANSAKSI_SEWA GROUP BY Status_Sewa"
)->fetchAll();

layout_admin($user, 'Penyewaan', 'sewa', function () use ($sewa, $ringkas, $filter) {
    ?>
<div class="panel">
  <div class="panel-h">
    <div>
      <h2>Transaksi sewa</h2>
      <p>
        <?php foreach ($ringkas as $r): ?>
          <?= e($r['status_sewa']) ?> <?= (int) $r['n'] ?> ·
        <?php endforeach; ?>
        menampilkan <?= count($sewa) ?> baris
      </p>
    </div>
    <div style="display:flex;gap:6px;flex-wrap:wrap">
      <a class="btn ghost sm" href="/admin/sewa/index.php">Semua</a>
      <a class="btn ghost sm" href="/admin/sewa/index.php?status=Dibooking">Menunggu</a>
      <a class="btn ghost sm" href="/admin/sewa/index.php?status=Aktif">Aktif</a>
      <a class="btn" href="/admin/sewa/create.php">Tambah sewa</a>
    </div>
  </div>

  <div class="tabel-wrap">
    <table>
      <thead>
        <tr><th>#</th><th>Penyewa</th><th>Kamar</th><th>Periode</th><th>Jatuh tempo</th>
            <th class="num">Total</th><th>Status</th><th class="num">Aksi</th></tr>
      </thead>
      <tbody>
      <?php if (!$sewa): ?>
        <tr><td colspan="8" class="empty">Belum ada transaksi pada filter ini.</td></tr>
      <?php endif; ?>
      <?php foreach ($sewa as $s): ?>
        <?php
        $kelas = match ($s['status_sewa']) {
            'Aktif'     => 'badge dark',
            'Dibooking' => 'badge warn',
            'Selesai'   => 'badge',
            default     => 'badge grey',
        };
        ?>
        <tr>
          <td><b><?= (int) $s['id_penyewaan'] ?></b></td>
          <td><?= e($s['nama_client']) ?><br><span class="muted" style="font-size:11px"><?= e($s['id_client']) ?></span></td>
          <td><?= e($s['nomor_kamar']) ?> · <?= e($s['id_gedung']) ?><br>
              <span class="muted" style="font-size:11px"><?= e($s['alamat_gedung']) ?></span></td>
          <td><?= tanggal($s['tanggal_mulai']) ?><br>
              <span class="muted" style="font-size:11px">s.d. <?= tanggal($s['tanggal_selesai']) ?></span></td>
          <td>
            <?= tanggal($s['tanggal_jatuh_tempo']) ?><br>
            <span class="muted" style="font-size:11px">
              <?= $s['tanggal_pembayaran'] ? 'dibayar ' . tanggal($s['tanggal_pembayaran']) : 'belum dibayar' ?>
            </span>
          </td>
          <td class="num"><?= rupiah($s['total_biaya']) ?></td>
          <td><span class="<?= $kelas ?>"><?= e($s['status_sewa']) ?></span></td>
          <td>
            <div class="aksi" style="flex-wrap:wrap">
              <?php if ($s['status_sewa'] === 'Dibooking'): ?>
                <form method="post" action="/admin/sewa/status.php">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int) $s['id_penyewaan'] ?>">
                  <input type="hidden" name="aksi" value="setujui">
                  <button class="btn sm" type="submit">Setujui</button>
                </form>
                <form method="post" action="/admin/sewa/status.php"
                      onsubmit="return confirm('Batalkan pengajuan ini?')">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int) $s['id_penyewaan'] ?>">
                  <input type="hidden" name="aksi" value="tolak">
                  <button class="btn danger sm" type="submit">Tolak</button>
                </form>
              <?php elseif ($s['status_sewa'] === 'Aktif'): ?>
                <form method="post" action="/admin/sewa/status.php"
                      onsubmit="return confirm('Tandai sewa ini selesai? Kamar akan kembali tersedia.')">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int) $s['id_penyewaan'] ?>">
                  <input type="hidden" name="aksi" value="selesai">
                  <button class="btn ghost sm" type="submit">Selesaikan</button>
                </form>
              <?php endif; ?>
              <a class="btn ghost sm" href="/admin/sewa/edit.php?id=<?= (int) $s['id_penyewaan'] ?>">Edit</a>
              <form method="post" action="/admin/sewa/delete.php"
                    onsubmit="return confirm('Hapus transaksi #<?= (int) $s['id_penyewaan'] ?>?')">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $s['id_penyewaan'] ?>">
                <button class="btn danger sm" type="submit">Hapus</button>
              </form>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
});
