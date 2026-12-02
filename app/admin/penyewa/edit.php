<?php
declare(strict_types=1);
require_once __DIR__ . '/../../lib/bootstrap.php';

$user = wajib_admin();
$pdo  = db();

$id = (string) ($_GET['id'] ?? $_POST['id'] ?? '');
if ($id === '') {
    flash('err', 'ID penyewa tidak disebutkan.');
    redirect('/admin/penyewa/index.php');
}

$stmt = $pdo->prepare(
    'SELECT c.*, COALESCE(r.Status_Blacklist, FALSE) AS blacklist,
            r.Alasan_Blacklist, r.Tanggal_Pencatatan
       FROM CLIENT c
       LEFT JOIN REPUTASI r ON c.ID_Client = r.ID_Client
      WHERE c.ID_Client = :id'
);
$stmt->execute(['id' => $id]);
$client = $stmt->fetch();

if (!$client) {
    flash('err', 'Penyewa ' . $id . ' tidak ditemukan.');
    redirect('/admin/penyewa/index.php');
}

$galat = [];
$data  = [
    'nama'     => $client['nama_client'],
    'telepon'  => $client['nomor_telepon'],
    'lahir'    => $client['tanggal_lahir'],
    'mhs'      => ($client['status_mhs_ipb'] === 't' || $client['status_mhs_ipb'] === true) ? '1' : '0',
    'nim'      => (string) $client['nim_ipb'],
    'blacklist' => ($client['blacklist'] === 't' || $client['blacklist'] === true) ? '1' : '0',
    'alasan'   => (string) $client['alasan_blacklist'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $data = [
        'nama'      => post('nama'),
        'telepon'   => post('telepon'),
        'lahir'     => post('lahir'),
        'mhs'       => post('mhs') === '1' ? '1' : '0',
        'nim'       => post('nim'),
        'blacklist' => post('blacklist') === '1' ? '1' : '0',
        'alasan'    => post('alasan'),
    ];
    $sandi = (string) ($_POST['sandi'] ?? '');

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
    if ($data['blacklist'] === '1' && $data['alasan'] === '') {
        $galat[] = 'Alasan wajib diisi saat penyewa masuk daftar hitam.';
    }
    if ($sandi !== '' && strlen($sandi) < 8) {
        $galat[] = 'Kata sandi baru minimal 8 karakter.';
    }

    if (!$galat) {
        try {
            $pdo->beginTransaction();

            $sql = 'UPDATE CLIENT
                       SET Nama_Client = :nama, Nomor_Telepon = :telp, Tanggal_Lahir = :lahir,
                           Status_Mhs_IPB = :mhs, NIM_IPB = :nim';
            $par = [
                'nama'  => $data['nama'],
                'telp'  => $data['telepon'],
                'lahir' => $data['lahir'],
                'mhs'   => $data['mhs'] === '1' ? 'true' : 'false',
                'nim'   => $data['mhs'] === '1' ? $data['nim'] : null,
                'id'    => $id,
            ];
            if ($sandi !== '') {
                $sql .= ', Password_Hash = :sandi';
                $par['sandi'] = password_hash($sandi, PASSWORD_DEFAULT);
            }
            $sql .= ' WHERE ID_Client = :id';
            $pdo->prepare($sql)->execute($par);

            // reputasi 1:1, dibuat bila belum ada
            $rep = $pdo->prepare(
                'INSERT INTO REPUTASI (ID_Client, Status_Blacklist, Alasan_Blacklist, Tanggal_Pencatatan)
                 VALUES (:id, :bl, :alasan, CURRENT_DATE)
                 ON CONFLICT (ID_Client) DO UPDATE
                    SET Status_Blacklist = EXCLUDED.Status_Blacklist,
                        Alasan_Blacklist = EXCLUDED.Alasan_Blacklist,
                        Tanggal_Pencatatan = CASE
                            WHEN REPUTASI.Status_Blacklist IS DISTINCT FROM EXCLUDED.Status_Blacklist
                            THEN CURRENT_DATE ELSE REPUTASI.Tanggal_Pencatatan END'
            );
            $rep->execute([
                'id'     => $id,
                'bl'     => $data['blacklist'] === '1' ? 'true' : 'false',
                'alasan' => $data['blacklist'] === '1' ? $data['alasan'] : null,
            ]);

            $pdo->commit();
            flash('ok', 'Data penyewa ' . $id . ' diperbarui.');
            redirect('/admin/penyewa/index.php');
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $galat[] = pesan_db_error($e);
        }
    }
}

layout_admin($user, 'Ubah penyewa', 'penyewa', function () use ($galat, $data, $id) {
    ?>
<div class="panel">
  <div class="panel-h"><div><h2><?= e($id) ?></h2><p>Data penyewa dan status reputasi</p></div></div>
  <div class="panel-b">
    <?php foreach ($galat as $g): ?><div class="flash err"><?= e($g) ?></div><?php endforeach; ?>

    <form class="form" method="post" action="/admin/penyewa/edit.php">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= e($id) ?>">

      <div class="field">
        <label>ID Penyewa</label>
        <input value="<?= e($id) ?>" disabled>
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
          <input id="nim" name="nim" value="<?= e($data['nim']) ?>">
        </div>
      </div>

      <div class="field">
        <label for="sandi">Kata sandi baru (opsional)</label>
        <input id="sandi" name="sandi" type="password" autocomplete="new-password">
        <div class="petunjuk">Kosongkan bila tidak ingin mengubah kata sandi penyewa.</div>
      </div>

      <h3 style="font-size:14px;margin:24px 0 10px;padding-top:16px;border-top:1px solid var(--line)">Reputasi</h3>

      <div class="field">
        <label for="blacklist">Status daftar hitam</label>
        <select id="blacklist" name="blacklist">
          <option value="0" <?= $data['blacklist'] === '0' ? 'selected' : '' ?>>Bersih</option>
          <option value="1" <?= $data['blacklist'] === '1' ? 'selected' : '' ?>>Daftar hitam</option>
        </select>
        <div class="petunjuk">Penyewa berstatus daftar hitam ditolak otomatis saat mengajukan sewa (trigger trg_cek_client).</div>
      </div>

      <div class="field">
        <label for="alasan">Alasan daftar hitam</label>
        <textarea id="alasan" name="alasan" placeholder="Wajib diisi bila status daftar hitam"><?= e($data['alasan']) ?></textarea>
      </div>

      <div class="form-aksi">
        <button class="btn" type="submit">Simpan perubahan</button>
        <a class="btn ghost" href="/admin/penyewa/index.php">Batal</a>
      </div>
    </form>
  </div>
</div>
<?php
});
