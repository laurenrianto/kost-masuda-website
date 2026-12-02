<?php
declare(strict_types=1);
require_once __DIR__ . '/../../lib/bootstrap.php';

$user = wajib_admin();
$pdo  = db();

$cari = trim((string) ($_GET['cari'] ?? ''));

$sql = "SELECT c.ID_Client, c.Nama_Client, c.Nomor_Telepon, c.Tanggal_Lahir,
               c.Status_Mhs_IPB, c.NIM_IPB,
               COALESCE(r.Status_Blacklist, FALSE) AS blacklist,
               r.Alasan_Blacklist,
               COUNT(ts.ID_Penyewaan) AS jumlah_sewa
          FROM CLIENT c
          LEFT JOIN REPUTASI r ON c.ID_Client = r.ID_Client
          LEFT JOIN TRANSAKSI_SEWA ts ON c.ID_Client = ts.ID_Client";
$params = [];
if ($cari !== '') {
    $sql .= ' WHERE c.Nama_Client ILIKE :cari OR c.ID_Client ILIKE :cari2 OR c.Nomor_Telepon ILIKE :cari3';
    $params = ['cari' => "%$cari%", 'cari2' => "%$cari%", 'cari3' => "%$cari%"];
}
$sql .= ' GROUP BY c.ID_Client, c.Nama_Client, c.Nomor_Telepon, c.Tanggal_Lahir,
                    c.Status_Mhs_IPB, c.NIM_IPB, r.Status_Blacklist, r.Alasan_Blacklist
          ORDER BY c.ID_Client';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$client = $stmt->fetchAll();

$jml_blacklist = $pdo->query('SELECT COUNT(*) FROM REPUTASI WHERE Status_Blacklist = TRUE')->fetchColumn();

layout_admin($user, 'Penyewa', 'penyewa', function () use ($client, $cari, $jml_blacklist) {
    ?>
<div class="panel">
  <div class="panel-h">
    <div>
      <h2>Daftar penyewa</h2>
      <p><?= count($client) ?> penyewa ditampilkan · <?= (int) $jml_blacklist ?> berstatus daftar hitam</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
      <form method="get" action="/admin/penyewa/index.php" style="display:flex;gap:6px">
        <input name="cari" value="<?= e($cari) ?>" placeholder="Cari nama, ID, telepon"
               aria-label="Cari penyewa"
               style="border:1px solid var(--line);border-radius:8px;padding:8px 10px;font:600 12.5px inherit">
        <button class="btn ghost sm" type="submit">Cari</button>
      </form>
      <a class="btn" href="/admin/penyewa/create.php">Tambah penyewa</a>
    </div>
  </div>

  <div class="tabel-wrap">
    <table>
      <thead>
        <tr><th>ID</th><th>Nama</th><th>Telepon</th><th>Lahir</th><th>Mahasiswa IPB</th>
            <th class="num">Sewa</th><th>Reputasi</th><th class="num">Aksi</th></tr>
      </thead>
      <tbody>
      <?php if (!$client): ?>
        <tr><td colspan="8" class="empty">Tidak ada penyewa yang cocok.</td></tr>
      <?php endif; ?>
      <?php foreach ($client as $c): ?>
        <tr>
          <td><b><?= e($c['id_client']) ?></b></td>
          <td><?= e($c['nama_client']) ?></td>
          <td><?= e($c['nomor_telepon']) ?></td>
          <td><?= tanggal($c['tanggal_lahir']) ?></td>
          <td>
            <?php if ($c['status_mhs_ipb'] === 't' || $c['status_mhs_ipb'] === true || $c['status_mhs_ipb'] === 1): ?>
              <span class="badge"><?= e((string) $c['nim_ipb']) ?></span>
            <?php else: ?>
              <span class="muted">Bukan</span>
            <?php endif; ?>
          </td>
          <td class="num"><?= (int) $c['jumlah_sewa'] ?></td>
          <td>
            <?php if ($c['blacklist'] === 't' || $c['blacklist'] === true || $c['blacklist'] === 1): ?>
              <span class="badge warn" title="<?= e((string) $c['alasan_blacklist']) ?>">Daftar hitam</span>
            <?php else: ?>
              <span class="badge">Bersih</span>
            <?php endif; ?>
          </td>
          <td>
            <div class="aksi">
              <a class="btn ghost sm" href="/admin/penyewa/edit.php?id=<?= urlencode($c['id_client']) ?>">Edit</a>
              <form method="post" action="/admin/penyewa/delete.php"
                    onsubmit="return confirm('Hapus penyewa <?= e($c['id_client']) ?>?')">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= e($c['id_client']) ?>">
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
