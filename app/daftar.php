<?php
declare(strict_types=1);
require_once __DIR__ . '/lib/bootstrap.php';

$galat = [];
$lama  = ['nama' => '', 'telepon' => '', 'lahir' => '', 'mhs' => '0', 'nim' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $lama = [
        'nama'    => post('nama'),
        'telepon' => post('telepon'),
        'lahir'   => post('lahir'),
        'mhs'     => post('mhs') === '1' ? '1' : '0',
        'nim'     => post('nim'),
    ];
    $sandi = (string) ($_POST['sandi'] ?? '');
    $ulang = (string) ($_POST['ulang'] ?? '');

    if ($lama['nama'] === '') {
        $galat[] = 'Nama lengkap wajib diisi.';
    }
    if (!preg_match('/^[0-9+\-\s]{8,15}$/', $lama['telepon'])) {
        $galat[] = 'Nomor telepon 8 sampai 15 digit.';
    }
    if ($lama['lahir'] === '' || !strtotime($lama['lahir'])) {
        $galat[] = 'Tanggal lahir wajib diisi.';
    }
    if ($lama['mhs'] === '1' && $lama['nim'] === '') {
        $galat[] = 'NIM wajib diisi bila kamu mahasiswa IPB.';
    }
    if (strlen($sandi) < 8) {
        $galat[] = 'Kata sandi minimal 8 karakter.';
    }
    if ($sandi !== $ulang) {
        $galat[] = 'Kata sandi dan ulangannya tidak sama.';
    }

    if (!$galat) {
        $pdo = db();
        try {
            $pdo->beginTransaction();

            $id = next_id($pdo, 'CLIENT', 'ID_Client', 'CLN');

            $stmt = $pdo->prepare(
                'INSERT INTO CLIENT (ID_Client, Nama_Client, Nomor_Telepon, Tanggal_Lahir,
                                     Status_Mhs_IPB, NIM_IPB, Password_Hash)
                 VALUES (:id, :nama, :telp, :lahir, :mhs, :nim, :sandi)'
            );
            $stmt->execute([
                'id'    => $id,
                'nama'  => $lama['nama'],
                'telp'  => $lama['telepon'],
                'lahir' => $lama['lahir'],
                'mhs'   => $lama['mhs'] === '1' ? 'true' : 'false',
                'nim'   => $lama['mhs'] === '1' ? $lama['nim'] : null,
                'sandi' => password_hash($sandi, PASSWORD_DEFAULT),
            ]);

            // setiap penyewa baru mendapat baris reputasi (1:1), default tidak blacklist
            $pdo->prepare('INSERT INTO REPUTASI (ID_Client) VALUES (:id)')->execute(['id' => $id]);

            $pdo->commit();

            $galat_login = login_penghuni($id, $sandi);
            if ($galat_login === null) {
                flash('ok', 'Akun dibuat. Selamat datang, ' . $lama['nama'] . '.');
                redirect('/penghuni/dashboard.php');
            }
            flash('ok', 'Akun dibuat. Silakan masuk.');
            redirect('/login.php?peran=penghuni');
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $galat[] = pesan_db_error($e);
        }
    }
}

layout_publik('Daftar penghuni', function () use ($galat, $lama) {
    ?>
<section class="auth" style="max-width:520px">
  <h1>Daftar sebagai penghuni</h1>
  <div class="sub">Data ini dipakai untuk memeriksa kelayakan sewa dan menagih sewa bulanan.</div>

  <?php foreach ($galat as $g): ?>
    <div class="flash err"><?= e($g) ?></div>
  <?php endforeach; ?>

  <form method="post" action="/daftar.php">
    <?= csrf_field() ?>

    <div class="field">
      <label for="nama">Nama lengkap</label>
      <input id="nama" name="nama" required value="<?= e($lama['nama']) ?>">
    </div>

    <div class="grid2">
      <div class="field">
        <label for="telepon">Nomor telepon</label>
        <input id="telepon" name="telepon" required value="<?= e($lama['telepon']) ?>" placeholder="08xxxxxxxxxx">
      </div>
      <div class="field">
        <label for="lahir">Tanggal lahir</label>
        <input id="lahir" name="lahir" type="date" required value="<?= e($lama['lahir']) ?>">
      </div>
    </div>

    <div class="field">
      <label for="mhs">Status mahasiswa IPB</label>
      <select id="mhs" name="mhs">
        <option value="0" <?= $lama['mhs'] === '0' ? 'selected' : '' ?>>Bukan mahasiswa IPB</option>
        <option value="1" <?= $lama['mhs'] === '1' ? 'selected' : '' ?>>Mahasiswa aktif IPB</option>
      </select>
      <div class="petunjuk">Penyewa wajib berusia minimal 17 tahun, atau mahasiswa aktif IPB dengan NIM.</div>
    </div>

    <div class="field">
      <label for="nim">NIM IPB (kosongkan bila bukan mahasiswa)</label>
      <input id="nim" name="nim" value="<?= e($lama['nim']) ?>" placeholder="A14012001">
    </div>

    <div class="grid2">
      <div class="field">
        <label for="sandi">Kata sandi</label>
        <input id="sandi" name="sandi" type="password" required autocomplete="new-password">
      </div>
      <div class="field">
        <label for="ulang">Ulangi kata sandi</label>
        <input id="ulang" name="ulang" type="password" required autocomplete="new-password">
      </div>
    </div>

    <button class="btn" type="submit" style="width:100%">Buat akun</button>
  </form>

  <div class="hint">Sudah punya akun? <a href="/login.php?peran=penghuni">Masuk di sini</a>.</div>
</section>
<?php
});
