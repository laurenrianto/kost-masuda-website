<?php
declare(strict_types=1);
require_once __DIR__ . '/../../lib/bootstrap.php';

$user = wajib_admin();
$pdo  = db();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
if ($id <= 0) {
    flash('err', 'Tiket tidak disebutkan.');
    redirect('/admin/keluhan/index.php');
}

$stmt = $pdo->prepare('SELECT * FROM TIKET_KELUHAN WHERE ID_Tiket = :id');
$stmt->execute(['id' => $id]);
$tiket = $stmt->fetch();

if (!$tiket) {
    flash('err', 'Tiket #' . $id . ' tidak ditemukan.');
    redirect('/admin/keluhan/index.php');
}

$pengurus = $pdo->query(
    "SELECT ID_Pengurus, Nama_Pengurus, Jenis_Pengurus FROM PENGURUS ORDER BY Nama_Pengurus"
)->fetchAll();

$galat = [];
$data  = [
    'isi'      => $tiket['isi_keluhan'],
    'pengurus' => (string) ($tiket['id_pengurus'] ?? ''),
    'status'   => $tiket['status_tiket'],
    'selesai'  => (string) ($tiket['tanggal_selesai'] ?? ''),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $data = [
        'isi'      => post('isi'),
        'pengurus' => post('pengurus'),
        'status'   => post('status'),
        'selesai'  => post('selesai'),
    ];

    if ($data['isi'] === '') {
        $galat[] = 'Isi keluhan wajib diisi.';
    }
    if (!in_array($data['status'], ['Baru', 'Diproses', 'Selesai'], true)) {
        $galat[] = 'Status tiket tidak dikenal.';
    }
    if ($data['status'] === 'Selesai' && $data['selesai'] === '') {
        $galat[] = 'Tanggal selesai wajib diisi saat status Selesai.';
    }

    if (!$galat) {
        try {
            $up = $pdo->prepare(
                'UPDATE TIKET_KELUHAN
                    SET Isi_Keluhan = :isi, ID_Pengurus = :pengurus,
                        Status_Tiket = :status, Tanggal_Selesai = :selesai
                  WHERE ID_Tiket = :id'
            );
            $up->execute([
                'isi'      => $data['isi'],
                'pengurus' => $data['pengurus'] !== '' ? $data['pengurus'] : null,
                'status'   => $data['status'],
                'selesai'  => $data['status'] === 'Selesai' ? $data['selesai'] : null,
                'id'       => $id,
            ]);

            flash('ok', 'Tiket #' . $id . ' diperbarui.');
            redirect('/admin/keluhan/index.php');
        } catch (PDOException $e) {
            $galat[] = pesan_db_error($e);
        }
    }
}

layout_admin($user, 'Ubah tiket', 'keluhan', function () use ($galat, $data, $pengurus, $id) {
    ?>
<div class="panel">
  <div class="panel-h"><div><h2>Tiket #<?= $id ?></h2><p>Tugaskan pengurus dan perbarui status</p></div></div>
  <div class="panel-b">
    <?php foreach ($galat as $g): ?><div class="flash err"><?= e($g) ?></div><?php endforeach; ?>

    <form class="form" method="post" action="/admin/keluhan/edit.php">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= $id ?>">

      <div class="field">
        <label for="isi">Isi keluhan</label>
        <textarea id="isi" name="isi" required><?= e($data['isi']) ?></textarea>
      </div>

      <div class="field">
        <label for="pengurus">Ditangani oleh</label>
        <select id="pengurus" name="pengurus">
          <option value="">Belum ditugaskan</option>
          <?php foreach ($pengurus as $p): ?>
            <option value="<?= e($p['id_pengurus']) ?>" <?= $data['pengurus'] === $p['id_pengurus'] ? 'selected' : '' ?>>
              <?= e($p['id_pengurus']) ?> · <?= e($p['nama_pengurus']) ?> (<?= e($p['jenis_pengurus']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="grid2">
        <div class="field">
          <label for="status">Status tiket</label>
          <select id="status" name="status">
            <?php foreach (['Baru', 'Diproses', 'Selesai'] as $s): ?>
              <option value="<?= $s ?>" <?= $data['status'] === $s ? 'selected' : '' ?>><?= $s ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="selesai">Tanggal selesai</label>
          <input id="selesai" name="selesai" type="date" value="<?= e($data['selesai']) ?>">
          <div class="petunjuk">Tidak boleh lebih awal dari tanggal tiket dibuat.</div>
        </div>
      </div>

      <div class="form-aksi">
        <button class="btn" type="submit">Simpan perubahan</button>
        <a class="btn ghost" href="/admin/keluhan/index.php">Batal</a>
      </div>
    </form>
  </div>
</div>
<?php
});
