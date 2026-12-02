<?php
declare(strict_types=1);
require_once __DIR__ . '/../../lib/bootstrap.php';

$user = wajib_admin();
$pdo  = db();

$pemilik  = $pdo->query('SELECT ID_Pemilik, Nama_Pemilik, Tipe_Pemilik FROM PEMILIK ORDER BY ID_Pemilik')->fetchAll();
$pengurus = $pdo->query('SELECT ID_Pengurus, Nama_Pengurus, Jenis_Pengurus FROM PENGURUS ORDER BY ID_Pengurus')->fetchAll();

$galat = [];
$data  = ['id' => '', 'alamat' => '', 'tipe' => 'Rukos', 'pemilik' => '', 'pengurus' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $data = [
        'id'       => post('id'),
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
    if ($data['pemilik'] === '') {
        $galat[] = 'Pemilik wajib dipilih.';
    }
    if ($data['pengurus'] === '') {
        $galat[] = 'Pengurus wajib dipilih.';
    }

    if (!$galat) {
        try {
            $id = $data['id'] !== '' ? $data['id'] : next_id($pdo, 'GEDUNG', 'ID_Gedung', 'GDG');

            $stmt = $pdo->prepare(
                'INSERT INTO GEDUNG (ID_Gedung, Alamat_Gedung, Tipe_Gedung, ID_Pemilik, ID_Pengurus)
                 VALUES (:id, :alamat, :tipe, :pemilik, :pengurus)'
            );
            $stmt->execute([
                'id'       => $id,
                'alamat'   => $data['alamat'],
                'tipe'     => $data['tipe'],
                'pemilik'  => $data['pemilik'],
                'pengurus' => $data['pengurus'],
            ]);

            flash('ok', 'Gedung ' . $id . ' ditambahkan.');
            redirect('/admin/gedung/index.php');
        } catch (PDOException $e) {
            $galat[] = pesan_db_error($e);
        }
    }
}

layout_admin($user, 'Tambah gedung', 'gedung', function () use ($galat, $data, $pemilik, $pengurus) {
    ?>
<div class="panel">
  <div class="panel-h"><div><h2>Gedung baru</h2><p>ID dibuat otomatis dengan pola GDG001</p></div></div>
  <div class="panel-b">
    <?php foreach ($galat as $g): ?><div class="flash err"><?= e($g) ?></div><?php endforeach; ?>

    <form class="form" method="post" action="/admin/gedung/create.php">
      <?= csrf_field() ?>

      <div class="field">
        <label for="id">ID Gedung (opsional)</label>
        <input id="id" name="id" value="<?= e($data['id']) ?>" placeholder="kosongkan untuk otomatis">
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
            <option value="">Pilih pemilik</option>
            <?php foreach ($pemilik as $p): ?>
              <option value="<?= e($p['id_pemilik']) ?>" <?= $data['pemilik'] === $p['id_pemilik'] ? 'selected' : '' ?>>
                <?= e($p['id_pemilik']) ?> · <?= e($p['nama_pemilik']) ?> (<?= e($p['tipe_pemilik']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="field">
        <label for="pengurus">Pengurus penanggung jawab</label>
        <select id="pengurus" name="pengurus" required>
          <option value="">Pilih pengurus</option>
          <?php foreach ($pengurus as $p): ?>
            <option value="<?= e($p['id_pengurus']) ?>" <?= $data['pengurus'] === $p['id_pengurus'] ? 'selected' : '' ?>>
              <?= e($p['id_pengurus']) ?> · <?= e($p['nama_pengurus']) ?> (<?= e($p['jenis_pengurus']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
        <div class="petunjuk">Satu pengurus maksimal mengelola 13 gedung. Batas ini dijaga oleh trigger trg_cek_gedung.</div>
      </div>

      <div class="form-aksi">
        <button class="btn" type="submit">Simpan gedung</button>
        <a class="btn ghost" href="/admin/gedung/index.php">Batal</a>
      </div>
    </form>
  </div>
</div>
<?php
});
