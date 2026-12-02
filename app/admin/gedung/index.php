<?php
declare(strict_types=1);
require_once __DIR__ . '/../../lib/bootstrap.php';

$user = wajib_admin();
$pdo  = db();

$gedung = $pdo->query(
    "SELECT g.ID_Gedung, g.Alamat_Gedung, g.Tipe_Gedung,
            p.Nama_Pemilik, p.Tipe_Pemilik,
            s.Nama_Pengurus,
            COUNT(k.ID_Kamar) AS jumlah_kamar
       FROM GEDUNG g
       JOIN PEMILIK p ON g.ID_Pemilik = p.ID_Pemilik
       JOIN PENGURUS s ON g.ID_Pengurus = s.ID_Pengurus
       LEFT JOIN KAMAR k ON g.ID_Gedung = k.ID_Gedung
      GROUP BY g.ID_Gedung, g.Alamat_Gedung, g.Tipe_Gedung, p.Nama_Pemilik, p.Tipe_Pemilik, s.Nama_Pengurus
      ORDER BY g.ID_Gedung"
)->fetchAll();

layout_admin($user, 'Gedung', 'gedung', function () use ($gedung) {
    ?>
<div class="panel">
  <div class="panel-h">
    <div><h2>Daftar gedung</h2><p><?= count($gedung) ?> gedung terdaftar</p></div>
    <a class="btn" href="/admin/gedung/create.php">Tambah gedung</a>
  </div>
  <div class="tabel-wrap">
    <table>
      <thead>
        <tr>
          <th>ID</th><th>Alamat</th><th>Tipe</th><th>Pemilik</th><th>Pengurus</th>
          <th class="num">Kamar</th><th class="num">Aksi</th>
        </tr>
      </thead>
      <tbody>
      <?php if (!$gedung): ?>
        <tr><td colspan="7" class="empty">Belum ada gedung. Tambahkan yang pertama.</td></tr>
      <?php endif; ?>
      <?php foreach ($gedung as $g): ?>
        <tr>
          <td><b><?= e($g['id_gedung']) ?></b></td>
          <td><?= e($g['alamat_gedung']) ?></td>
          <td><span class="badge grey"><?= e($g['tipe_gedung']) ?></span></td>
          <td><?= e($g['nama_pemilik']) ?><br><span class="muted" style="font-size:11px"><?= e($g['tipe_pemilik']) ?></span></td>
          <td><?= e($g['nama_pengurus']) ?></td>
          <td class="num"><?= (int) $g['jumlah_kamar'] ?></td>
          <td>
            <div class="aksi">
              <a class="btn ghost sm" href="/admin/gedung/edit.php?id=<?= urlencode($g['id_gedung']) ?>">Edit</a>
              <form method="post" action="/admin/gedung/delete.php"
                    onsubmit="return confirm('Hapus gedung <?= e($g['id_gedung']) ?>? Tindakan ini tidak bisa dibatalkan.')">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= e($g['id_gedung']) ?>">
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
