<?php
declare(strict_types=1);
require_once __DIR__ . '/../../lib/bootstrap.php';

$user = wajib_admin();
$pdo  = db();

$status = $_GET['status'] ?? '';
$boleh  = ['Available', 'Dibooking', 'Disewa', 'Maintenance'];
if (!in_array($status, $boleh, true)) {
    $status = '';
}

$sql = "SELECT k.ID_Kamar, k.Nomor_Kamar, k.Harga_Bulanan, k.Status_Kamar,
               g.ID_Gedung, g.Alamat_Gedung, g.Tipe_Gedung,
               COUNT(kf.ID_Fasilitas) AS jumlah_fasilitas
          FROM KAMAR k
          JOIN GEDUNG g ON k.ID_Gedung = g.ID_Gedung
          LEFT JOIN KAMAR_FASILITAS kf ON k.ID_Kamar = kf.ID_Kamar";
$params = [];
if ($status !== '') {
    $sql .= ' WHERE k.Status_Kamar = :status';
    $params['status'] = $status;
}
$sql .= ' GROUP BY k.ID_Kamar, k.Nomor_Kamar, k.Harga_Bulanan, k.Status_Kamar,
                   g.ID_Gedung, g.Alamat_Gedung, g.Tipe_Gedung
          ORDER BY g.ID_Gedung, k.Nomor_Kamar';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$kamar = $stmt->fetchAll();

$ringkas = $pdo->query(
    "SELECT Status_Kamar, COUNT(*) AS n FROM KAMAR GROUP BY Status_Kamar"
)->fetchAll();

layout_admin($user, 'Kamar', 'kamar', function () use ($kamar, $ringkas, $status) {
    ?>
<div class="panel">
  <div class="panel-h">
    <div>
      <h2>Daftar kamar</h2>
      <p>
        <?php foreach ($ringkas as $r): ?>
          <?= e($r['status_kamar']) ?> <?= (int) $r['n'] ?> ·
        <?php endforeach; ?>
        total <?= count($kamar) ?> baris ditampilkan
      </p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
      <a class="btn ghost sm <?= $status === '' ? '' : '' ?>" href="/admin/kamar/index.php">Semua</a>
      <a class="btn ghost sm" href="/admin/kamar/index.php?status=Available">Tersedia</a>
      <a class="btn ghost sm" href="/admin/kamar/index.php?status=Disewa">Disewa</a>
      <a class="btn" href="/admin/kamar/create.php">Tambah kamar</a>
    </div>
  </div>

  <div class="tabel-wrap">
    <table>
      <thead>
        <tr><th>ID</th><th>Gedung</th><th>Nomor</th><th class="num">Harga / bln</th>
            <th>Status</th><th class="num">Fasilitas</th><th class="num">Aksi</th></tr>
      </thead>
      <tbody>
      <?php if (!$kamar): ?>
        <tr><td colspan="7" class="empty">Tidak ada kamar pada filter ini.</td></tr>
      <?php endif; ?>
      <?php foreach ($kamar as $k): ?>
        <?php
        $kelas = match ($k['status_kamar']) {
            'Available'   => 'badge',
            'Dibooking'   => 'badge warn',
            'Disewa'      => 'badge dark',
            default       => 'badge grey',
        };
        ?>
        <tr>
          <td><b><?= e($k['id_kamar']) ?></b></td>
          <td><?= e($k['id_gedung']) ?><br><span class="muted" style="font-size:11px"><?= e($k['alamat_gedung']) ?></span></td>
          <td><?= e($k['nomor_kamar']) ?></td>
          <td class="num"><?= rupiah($k['harga_bulanan']) ?></td>
          <td><span class="<?= $kelas ?>"><?= e($k['status_kamar']) ?></span></td>
          <td class="num"><?= (int) $k['jumlah_fasilitas'] ?></td>
          <td>
            <div class="aksi">
              <a class="btn ghost sm" href="/admin/kamar/edit.php?id=<?= urlencode($k['id_kamar']) ?>">Edit</a>
              <form method="post" action="/admin/kamar/delete.php"
                    onsubmit="return confirm('Hapus kamar <?= e($k['id_kamar']) ?>?')">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= e($k['id_kamar']) ?>">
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
