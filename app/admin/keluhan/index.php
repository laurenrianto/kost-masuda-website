<?php
declare(strict_types=1);
require_once __DIR__ . '/../../lib/bootstrap.php';

$user = wajib_admin();
$pdo  = db();

$filter = $_GET['status'] ?? '';
if (!in_array($filter, ['Baru', 'Diproses', 'Selesai'], true)) {
    $filter = '';
}

$sql = "SELECT tk.ID_Tiket, tk.Isi_Keluhan, tk.Tanggal_Dibuat, tk.Tanggal_Selesai, tk.Status_Tiket,
               c.Nama_Client, c.ID_Client,
               k.Nomor_Kamar, k.ID_Gedung,
               p.Nama_Pengurus, p.ID_Pengurus
          FROM TIKET_KELUHAN tk
          JOIN CLIENT c ON tk.ID_Client = c.ID_Client
          JOIN KAMAR k ON tk.ID_Kamar = k.ID_Kamar
          LEFT JOIN PENGURUS p ON tk.ID_Pengurus = p.ID_Pengurus";
$params = [];
if ($filter !== '') {
    $sql .= ' WHERE tk.Status_Tiket = :status';
    $params['status'] = $filter;
}
$sql .= " ORDER BY CASE tk.Status_Tiket WHEN 'Baru' THEN 1 WHEN 'Diproses' THEN 2 ELSE 3 END,
                   tk.Tanggal_Dibuat ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tiket = $stmt->fetchAll();

layout_admin($user, 'Keluhan', 'keluhan', function () use ($tiket, $filter) {
    ?>
<div class="panel">
  <div class="panel-h">
    <div>
      <h2>Tiket keluhan</h2>
      <p><?= count($tiket) ?> tiket ditampilkan, diurutkan dari yang paling lama menunggu</p>
    </div>
    <div style="display:flex;gap:6px;flex-wrap:wrap">
      <a class="btn ghost sm" href="/admin/keluhan/index.php">Semua</a>
      <a class="btn ghost sm" href="/admin/keluhan/index.php?status=Baru">Baru</a>
      <a class="btn ghost sm" href="/admin/keluhan/index.php?status=Diproses">Diproses</a>
      <a class="btn ghost sm" href="/admin/keluhan/index.php?status=Selesai">Selesai</a>
    </div>
  </div>

  <div class="tabel-wrap">
    <table>
      <thead>
        <tr><th>#</th><th>Pelapor</th><th>Kamar</th><th>Keluhan</th><th>Dibuat</th>
            <th>Penanggung jawab</th><th>Status</th><th class="num">Aksi</th></tr>
      </thead>
      <tbody>
      <?php if (!$tiket): ?>
        <tr><td colspan="8" class="empty">Tidak ada tiket pada filter ini.</td></tr>
      <?php endif; ?>
      <?php foreach ($tiket as $t): ?>
        <?php
        $kelas = match ($t['status_tiket']) {
            'Baru'    => 'badge grey',
            'Diproses'=> 'badge warn',
            default   => 'badge',
        };
        ?>
        <tr>
          <td><b><?= (int) $t['id_tiket'] ?></b></td>
          <td><?= e($t['nama_client']) ?><br><span class="muted" style="font-size:11px"><?= e($t['id_client']) ?></span></td>
          <td><?= e($t['nomor_kamar']) ?><br><span class="muted" style="font-size:11px"><?= e($t['id_gedung']) ?></span></td>
          <td style="max-width:320px"><?= e($t['isi_keluhan']) ?></td>
          <td><?= tanggal($t['tanggal_dibuat']) ?></td>
          <td><?= $t['nama_pengurus'] ? e($t['nama_pengurus']) : '<span class="muted">Belum ditugaskan</span>' ?></td>
          <td><span class="<?= $kelas ?>"><?= e($t['status_tiket']) ?></span></td>
          <td>
            <div class="aksi" style="flex-wrap:wrap">
              <?php if ($t['status_tiket'] === 'Baru'): ?>
                <form method="post" action="/admin/keluhan/status.php">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int) $t['id_tiket'] ?>">
                  <input type="hidden" name="aksi" value="proses">
                  <button class="btn sm" type="submit">Proses</button>
                </form>
              <?php elseif ($t['status_tiket'] === 'Diproses'): ?>
                <form method="post" action="/admin/keluhan/status.php"
                      onsubmit="return confirm('Tandai tiket ini selesai hari ini?')">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int) $t['id_tiket'] ?>">
                  <input type="hidden" name="aksi" value="selesai">
                  <button class="btn sm" type="submit">Selesai</button>
                </form>
              <?php endif; ?>
              <a class="btn ghost sm" href="/admin/keluhan/edit.php?id=<?= (int) $t['id_tiket'] ?>">Edit</a>
              <form method="post" action="/admin/keluhan/delete.php"
                    onsubmit="return confirm('Hapus tiket #<?= (int) $t['id_tiket'] ?>?')">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $t['id_tiket'] ?>">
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
