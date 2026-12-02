<?php
declare(strict_types=1);
require_once __DIR__ . '/../../lib/bootstrap.php';

$user = wajib_admin();
$pdo  = db();

$galat = [];
$data  = ['id' => '', 'nama' => '', 'telepon' => '', 'lahir' => '', 'mhs' => '0', 'nim' => '', 'sandi' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $data = [
        'id'      => post('id'),
        'nama'    => post('nama'),
        'telepon' => post('telepon'),
        'lahir'   => post('lahir'),
        'mhs'     => post('mhs') === '1' ? '1' : '0',
        'nim'     => post('nim'),
        'sandi'   => (string) ($_POST['sandi'] ?? ''),
    ];

    if ($data['nama'] === '') {
        $galat[] = 'Nama penyewa wajib diisi.';
    }
    if (!preg_match('/^[0-9+\-\s]{8,15}$/', $data['telepon'])) {
        $galat[] = 'Nomor telepon 8 sampai 15 digit.';
    }
    if ($data['lahir'] === '' || !strtotime($data['lahir'])) {
        $galat[] = 'Tanggal lahir wajib diisi.';
    }
    if ($data['mhs'] === '1' && $data['nim'] === '') {
        $galat[] = 'NIM wajib diisi bila statusnya mahasiswa IPB.';
    }
    if ($data['sandi'] !== '' && strlen($data['sandi']) < 8) {
        $galat[] = 'Kata sandi minimal 8 karakter, atau kosongkan.';
    }

    if (!$galat) {
        try {
            $pdo->beginTransaction();
            $id = $data['id'] !== '' ? $data['id'] : next_id($pdo, 'CLIENT', 'ID_Client', 'CLN');

            $stmt = $pdo->prepare(
                'INSERT INTO CLIENT (ID_Client, Nama_Client, Nomor_Telepon, Tanggal_Lahir,
                                     Status_Mhs_IPB, NIM_IPB, Password_Hash)
                 VALUES (:id, :nama, :telp, :lahir, :mhs, :nim, :sandi)'
            );
            $stmt->execute([
                'id'    => $id,
                'nama'  => $data['nama'],
                'telp'  => $data['telepon'],
                'lahir' => $data['lahir'],
                'mhs'   => $data['mhs'] === '1' ? 'true' : 'false',
                'nim'   => $data['mhs'] === '1' ? $data['nim'] : null,
                'sandi' => $data['sandi'] !== '' ? password_hash($data['sandi'], PASSWORD_DEFAULT) : null,
            ]);

            $pdo->prepare('INSERT INTO REPUTASI (ID_Client) VALUES (:id)')->execute(['id' => $id]);

            $pdo->commit();
            flash('ok', 'Penyewa ' . $id . ' ditambahkan.');
            redirect('/admin/penyewa/index.php');
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $galat[] = pesan_db_error($e);
        }
    }
}

layout_admin($user, 'Tambah penyewa', 'penyewa', function () use ($galat, $data) {
    ?>
<div class="panel">
  <div class="panel-h"><div><h2>Penyewa baru</h2><p>ID dibuat otomatis dengan pola CLN001</p></div></div>
  <div class="panel-b">
    <?php foreach ($galat as $g): ?><div class="flash err"><?= e($g) ?></div><?php endforeach; ?>

    <form class="form" method="post" action="/admin/penyewa/create.php">
      <?= csrf_field() ?>

      <div class="field">
        <label for="id">ID Penyewa (opsional)</label>
        <input id="id" name="id" value="<?= e($data['id']) ?>" placeholder="kosongkan untuk otomatis">
      </div>

      <div class="field">
        <label for="nama">Nama lengkap</label>
        <input id="nama" name="nama" required value="<?= e($data['nama']) ?>">
      </div>

      <div class="grid2">
        <div class="field">
          <label for="telepon">Nomor telepon</label>
          <input id="telepon" name="telepon" required value="<?= e($data['telepon']) ?>">
        </div>
        <div class="field">
          <label for="lahir">Tanggal lahir</label>
          <input id="lahir" name="lahir" type="date" required value="<?= e($data['lahir']) ?>">
        </div>
      </div>

      <div class="grid2">
        <div class="field">
          <label for="mhs">Status mahasiswa IPB</label>
          <select id="mhs" name="mhs">
            <option value="0" <?= $data['mhs'] === '0' ? 'selected' : '' ?>>Bukan mahasiswa IPB</option>
            <option value="1" <?= $data['mhs'] === '1' ? 'selected' : '' ?>>Mahasiswa aktif IPB</option>
          </select>
        </div>
        <div class="field">
          <label for="nim">NIM IPB</label>
          <input id="nim" name="nim" value="<?= e($data['nim']) ?>" placeholder="A14012001">
        </div>
      </div>

      <div class="field">
        <label for="sandi">Kata sandi akun (opsional)</label>
        <input id="sandi" name="sandi" type="password" autocomplete="new-password">
        <div class="petunjuk">Diisi bila penyewa ingin masuk sendiri ke portal. Minimal 8 karakter.</div>
      </div>

      <div class="form-aksi">
        <button class="btn" type="submit">Simpan penyewa</button>
        <a class="btn ghost" href="/admin/penyewa/index.php">Batal</a>
      </div>
    </form>
  </div>
</div>
<?php
});
