<?php
declare(strict_types=1);
require_once __DIR__ . '/../../lib/bootstrap.php';

$user = wajib_admin();
$pdo  = db();

$id = (string) ($_GET['id'] ?? $_POST['id'] ?? '');
if ($id === '') {
    flash('err', 'ID gedung tidak disebutkan.');
    redirect('/admin/gedung/index.php');
}

$stmt = $pdo->prepare('SELECT * FROM GEDUNG WHERE ID_Gedung = :id');
$stmt->execute(['id' => $id]);
$gedung = $stmt->fetch();

if (!$gedung) {
    flash('err', 'Gedung ' . $id . ' tidak ditemukan.');
    redirect('/admin/gedung/index.php');
}

$pemilik  = $pdo->query('SELECT ID_Pemilik, Nama_Pemilik, Tipe_Pemilik FROM PEMILIK ORDER BY ID_Pemilik')->fetchAll();
$pengurus = $pdo->query('SELECT ID_Pengurus, Nama_Pengurus, Jenis_Pengurus FROM PENGURUS ORDER BY ID_Pengurus')->fetchAll();

$galat = [];
$data  = [
    'alamat'   => $gedung['alamat_gedung'],
    'tipe'     => $gedung['tipe_gedung'],
    'pemilik'  => $gedung['id_pemilik'],
    'pengurus' => $gedung['id_pengurus'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $data = [
        'alamat'   => post('alamat'),
        'tipe'     => post('tipe'),
        'pemilik'  => post('pemilik'),
        'pengurus' => post('pengurus'),
    ];

    if ($data['alamat'] === '') {
        $galat[] = 'Alamat gedung wajib diisi.';
    }
    if (!in_array($data['tipe'], ['Rukos', 'Apartemen'], true)) {
        $galat[] = 'Tipe gedung harus Rukos atau Apartemen.';
    }

    if (!$galat) {
        try {
            $up = $pdo->prepare(
                'UPDATE GEDUNG
                    SET Alamat_Gedung = :alamat, Tipe_Gedung = :tipe,
                        ID_Pemilik = :pemilik, ID_Pengurus = :pengurus
                  WHERE ID_Gedung = :id'
            );
            $up->execute([
                'alamat'   => $data['alamat'],
                'tipe'     => $data['tipe'],
                'pemilik'  => $data['pemilik'],
                'pengurus' => $data['pengurus'],
                'id'       => $id,
            ]);

            flash('ok', 'Gedung ' . $id . ' diperbarui.');
            redirect('/admin/gedung/index.php');
        } catch (PDOException $e) {
            $galat[] = pesan_db_error($e);
        }
    }
}

layout_admin($user, 'Ubah gedung', 'gedung', function () use ($galat, $data, $pemilik, $pengurus, $id) {
    ?>
<div class="panel">
  <div class="panel-h"><div><h2><?= e($id) ?></h2><p>Ubah data gedung</p></div></div>
  <div class="panel-b">
    <?php foreach ($galat as $g): ?><div class="flash err"><?= e($g) ?></div><?php endforeach; ?>

    <form class="form" method="post" action="/admin/gedung/edit.php">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= e($id) ?>">

      <div class="field">
        <label>ID Gedung</label>
        <input value="<?= e($id) ?>" disabled>
        <div class="petunjuk">Primary key tidak diubah agar relasi kamar tetap utuh.</div>
      </div>

      <div class="field">
        <label for="alamat">Alamat gedung</label>
        <textarea id="alamat" name="alamat" required><?= e($data['alamat']) ?></textarea>
      </div>

      <div class="grid2">
        <div class="field">
          <label for="tipe">Tipe gedung</label>
          <select id="tipe" name="tipe">
            <option value="Rukos" <?= $data['tipe'] === 'Rukos' ? 'selected' : '' ?>>Rukos</option>
            <option value="Apartemen" <?= $data['tipe'] === 'Apartemen' ? 'selected' : '' ?>>Apartemen</option>
          </select>
        </div>

        <div class="field">
          <label for="pemilik">Pemilik</label>
          <select id="pemilik" name="pemilik" required>
            <?php foreach ($pemilik as $p): ?>
              <option value="<?= e($p['id_pemilik']) ?>" <?= $data['pemilik'] === $p['id_pemilik'] ? 'selected' : '' ?>>
                <?= e($p['id_pemilik']) ?> · <?= e($p['nama_pemilik']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="field">
        <label for="pengurus">Pengurus penanggung jawab</label>
        <select id="pengurus" name="pengurus" required>
          <?php foreach ($pengurus as $p): ?>
            <option value="<?= e($p['id_pengurus']) ?>" <?= $data['pengurus'] === $p['id_pengurus'] ? 'selected' : '' ?>>
              <?= e($p['id_pengurus']) ?> · <?= e($p['nama_pengurus']) ?> (<?= e($p['jenis_pengurus']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-aksi">
        <button class="btn" type="submit">Simpan perubahan</button>
        <a class="btn ghost" href="/admin/gedung/index.php">Batal</a>
      </div>
    </form>
  </div>
</div>
<?php
});
