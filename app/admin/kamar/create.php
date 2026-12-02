<?php
declare(strict_types=1);
require_once __DIR__ . '/../../lib/bootstrap.php';

$user = wajib_admin();
$pdo  = db();

$gedung    = $pdo->query('SELECT ID_Gedung, Alamat_Gedung, Tipe_Gedung FROM GEDUNG ORDER BY ID_Gedung')->fetchAll();
$fasilitas = $pdo->query('SELECT ID_Fasilitas, Nama_Fasilitas FROM FASILITAS ORDER BY Nama_Fasilitas')->fetchAll();

$galat = [];
$data  = ['id' => '', 'gedung' => '', 'nomor' => '', 'harga' => '', 'status' => 'Available', 'fas' => []];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $data = [
        'id'     => post('id'),
        'gedung' => post('gedung'),
        'nomor'  => post('nomor'),
        'harga'  => post('harga'),
        'status' => post('status'),
        'fas'    => array_values(array_filter((array) ($_POST['fas'] ?? []), 'is_string')),
    ];

    if ($data['gedung'] === '') {
        $galat[] = 'Gedung wajib dipilih.';
    }
    if ($data['nomor'] === '') {
        $galat[] = 'Nomor kamar wajib diisi.';
    }
    if (!is_numeric($data['harga']) || (float) $data['harga'] <= 0) {
        $galat[] = 'Harga bulanan harus angka lebih besar dari 0.';
    }
    if (!in_array($data['status'], ['Available', 'Dibooking', 'Disewa', 'Maintenance'], true)) {
        $galat[] = 'Status kamar tidak dikenal.';
    }

    if (!$galat) {
        try {
            $pdo->beginTransaction();
            $id = $data['id'] !== '' ? $data['id'] : next_id($pdo, 'KAMAR', 'ID_Kamar', 'KMR');

            $stmt = $pdo->prepare(
                'INSERT INTO KAMAR (ID_Kamar, ID_Gedung, Nomor_Kamar, Harga_Bulanan, Status_Kamar)
                 VALUES (:id, :gedung, :nomor, :harga, :status)'
            );
            $stmt->execute([
                'id'     => $id,
                'gedung' => $data['gedung'],
                'nomor'  => $data['nomor'],
                'harga'  => $data['harga'],
                'status' => $data['status'],
            ]);

            $link = $pdo->prepare(
                'INSERT INTO KAMAR_FASILITAS (ID_Kamar, ID_Fasilitas) VALUES (:kamar, :fas)'
            );
            foreach ($data['fas'] as $f) {
                $link->execute(['kamar' => $id, 'fas' => $f]);
            }

            $pdo->commit();
            flash('ok', 'Kamar ' . $id . ' ditambahkan.');
            redirect('/admin/kamar/index.php');
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $galat[] = pesan_db_error($e);
        }
    }
}

layout_admin($user, 'Tambah kamar', 'kamar', function () use ($galat, $data, $gedung, $fasilitas) {
    ?>
<div class="panel">
  <div class="panel-h"><div><h2>Kamar baru</h2><p>Nomor kamar unik di dalam satu gedung</p></div></div>
  <div class="panel-b">
    <?php foreach ($galat as $g): ?><div class="flash err"><?= e($g) ?></div><?php endforeach; ?>

    <form class="form" method="post" action="/admin/kamar/create.php">
      <?= csrf_field() ?>

      <div class="field">
        <label for="id">ID Kamar (opsional)</label>
        <input id="id" name="id" value="<?= e($data['id']) ?>" placeholder="kosongkan untuk otomatis">
      </div>

      <div class="field">
        <label for="gedung">Gedung</label>
        <select id="gedung" name="gedung" required>
          <option value="">Pilih gedung</option>
          <?php foreach ($gedung as $g): ?>
            <option value="<?= e($g['id_gedung']) ?>" <?= $data['gedung'] === $g['id_gedung'] ? 'selected' : '' ?>>
              <?= e($g['id_gedung']) ?> · <?= e($g['alamat_gedung']) ?> (<?= e($g['tipe_gedung']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="grid2">
        <div class="field">
          <label for="nomor">Nomor kamar</label>
          <input id="nomor" name="nomor" required value="<?= e($data['nomor']) ?>" placeholder="A1">
        </div>
        <div class="field">
          <label for="harga">Harga bulanan (Rp)</label>
          <input id="harga" name="harga" type="number" min="1" step="1000" required value="<?= e($data['harga']) ?>">
        </div>
      </div>

      <div class="field">
        <label for="status">Status kamar</label>
        <select id="status" name="status">
          <?php foreach (['Available', 'Dibooking', 'Disewa', 'Maintenance'] as $s): ?>
            <option value="<?= $s ?>" <?= $data['status'] === $s ? 'selected' : '' ?>><?= $s ?></option>
          <?php endforeach; ?>
        </select>
        <div class="petunjuk">Status ikut berubah otomatis saat ada pengajuan sewa, lewat trigger trg_cek_status_kamar.</div>
      </div>

      <div class="field">
        <label>Fasilitas kamar</label>
        <div style="display:flex;flex-wrap:wrap;gap:8px">
          <?php foreach ($fasilitas as $f): ?>
            <label class="chip" style="display:inline-flex;align-items:center;gap:6px;cursor:pointer">
              <input type="checkbox" name="fas[]" value="<?= e($f['id_fasilitas']) ?>"
                     <?= in_array($f['id_fasilitas'], $data['fas'], true) ? 'checked' : '' ?>>
              <?= e($f['nama_fasilitas']) ?>
            </label>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="form-aksi">
        <button class="btn" type="submit">Simpan kamar</button>
        <a class="btn ghost" href="/admin/kamar/index.php">Batal</a>
      </div>
    </form>
  </div>
</div>
<?php
});
