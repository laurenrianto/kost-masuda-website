<?php
declare(strict_types=1);
require_once __DIR__ . '/../../lib/bootstrap.php';

$user = wajib_admin();
$pdo  = db();

$id = (string) ($_GET['id'] ?? $_POST['id'] ?? '');
if ($id === '') {
    flash('err', 'ID kamar tidak disebutkan.');
    redirect('/admin/kamar/index.php');
}

$stmt = $pdo->prepare('SELECT * FROM KAMAR WHERE ID_Kamar = :id');
$stmt->execute(['id' => $id]);
$kamar = $stmt->fetch();

if (!$kamar) {
    flash('err', 'Kamar ' . $id . ' tidak ditemukan.');
    redirect('/admin/kamar/index.php');
}

$gedung    = $pdo->query('SELECT ID_Gedung, Alamat_Gedung, Tipe_Gedung FROM GEDUNG ORDER BY ID_Gedung')->fetchAll();
$fasilitas = $pdo->query('SELECT ID_Fasilitas, Nama_Fasilitas FROM FASILITAS ORDER BY Nama_Fasilitas')->fetchAll();

$milik = $pdo->prepare('SELECT ID_Fasilitas FROM KAMAR_FASILITAS WHERE ID_Kamar = :id');
$milik->execute(['id' => $id]);
$fas_terpilih = array_column($milik->fetchAll(), 'id_fasilitas');

// kamar yang sedang disewa/dibooking: statusnya dikunci agar tidak bertentangan dengan trigger
$cek = $pdo->prepare(
    "SELECT COUNT(*) FROM TRANSAKSI_SEWA
      WHERE ID_Kamar = :id AND Status_Sewa IN ('Dibooking', 'Aktif')"
);
$cek->execute(['id' => $id]);
$terkunci = (int) $cek->fetchColumn() > 0;

$galat = [];
$data  = [
    'gedung' => $kamar['id_gedung'],
    'nomor'  => $kamar['nomor_kamar'],
    'harga'  => $kamar['harga_bulanan'],
    'status' => $kamar['status_kamar'],
    'fas'    => $fas_terpilih,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $data = [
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

            if ($terkunci) {
                // status dibiarkan apa adanya, sumber kebenarannya transaksi sewa
                $up = $pdo->prepare(
                    'UPDATE KAMAR SET ID_Gedung = :gedung, Nomor_Kamar = :nomor, Harga_Bulanan = :harga
                      WHERE ID_Kamar = :id'
                );
                $up->execute([
                    'gedung' => $data['gedung'],
                    'nomor'  => $data['nomor'],
                    'harga'  => $data['harga'],
                    'id'     => $id,
                ]);
            } else {
                $up = $pdo->prepare(
                    'UPDATE KAMAR
                        SET ID_Gedung = :gedung, Nomor_Kamar = :nomor,
                            Harga_Bulanan = :harga, Status_Kamar = :status
                      WHERE ID_Kamar = :id'
                );
                $up->execute([
                    'gedung' => $data['gedung'],
                    'nomor'  => $data['nomor'],
                    'harga'  => $data['harga'],
                    'status' => $data['status'],
                    'id'     => $id,
                ]);
            }

            // sinkronkan relasi M:N fasilitas
            $pdo->prepare('DELETE FROM KAMAR_FASILITAS WHERE ID_Kamar = :id')->execute(['id' => $id]);
            $link = $pdo->prepare('INSERT INTO KAMAR_FASILITAS (ID_Kamar, ID_Fasilitas) VALUES (:k, :f)');
            foreach ($data['fas'] as $f) {
                $link->execute(['k' => $id, 'f' => $f]);
            }

            $pdo->commit();
            flash('ok', 'Kamar ' . $id . ' diperbarui.');
            redirect('/admin/kamar/index.php');
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $galat[] = pesan_db_error($e);
        }
    }
}

layout_admin($user, 'Ubah kamar', 'kamar', function () use ($galat, $data, $gedung, $fasilitas, $id, $terkunci) {
    ?>
<div class="panel">
  <div class="panel-h"><div><h2><?= e($id) ?></h2><p>Ubah data kamar</p></div></div>
  <div class="panel-b">
    <?php foreach ($galat as $g): ?><div class="flash err"><?= e($g) ?></div><?php endforeach; ?>
    <?php if ($terkunci): ?>
      <div class="flash ok">Kamar ini sedang dibooking atau disewa. Status kamar dikunci dan hanya berubah lewat transaksi sewa.</div>
    <?php endif; ?>

    <form class="form" method="post" action="/admin/kamar/edit.php">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= e($id) ?>">

      <div class="field">
        <label>ID Kamar</label>
        <input value="<?= e($id) ?>" disabled>
      </div>

      <div class="field">
        <label for="gedung">Gedung</label>
        <select id="gedung" name="gedung" required>
          <?php foreach ($gedung as $g): ?>
            <option value="<?= e($g['id_gedung']) ?>" <?= $data['gedung'] === $g['id_gedung'] ? 'selected' : '' ?>>
              <?= e($g['id_gedung']) ?> · <?= e($g['alamat_gedung']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="grid2">
        <div class="field">
          <label for="nomor">Nomor kamar</label>
          <input id="nomor" name="nomor" required value="<?= e($data['nomor']) ?>">
        </div>
        <div class="field">
          <label for="harga">Harga bulanan (Rp)</label>
          <input id="harga" name="harga" type="number" min="1" step="1000" required value="<?= e($data['harga']) ?>">
        </div>
      </div>

      <div class="field">
        <label for="status">Status kamar</label>
        <select id="status" name="status" <?= $terkunci ? 'disabled' : '' ?>>
          <?php foreach (['Available', 'Dibooking', 'Disewa', 'Maintenance'] as $s): ?>
            <option value="<?= $s ?>" <?= $data['status'] === $s ? 'selected' : '' ?>><?= $s ?></option>
          <?php endforeach; ?>
        </select>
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
        <button class="btn" type="submit">Simpan perubahan</button>
        <a class="btn ghost" href="/admin/kamar/index.php">Batal</a>
      </div>
    </form>
  </div>
</div>
<?php
});
