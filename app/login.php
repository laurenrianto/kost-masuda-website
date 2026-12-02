<?php
declare(strict_types=1);
require_once __DIR__ . '/lib/bootstrap.php';

$peran = ($_GET['peran'] ?? '') === 'penghuni' ? 'penghuni' : 'admin';
$galat = null;

if (sudah_login()) {
    redirect(user_saat_ini()['role'] === 'admin' ? '/admin/dashboard.php' : '/penghuni/dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $peran = ($_POST['peran'] ?? '') === 'penghuni' ? 'penghuni' : 'admin';
    $id    = post('id');
    $sandi = (string) ($_POST['sandi'] ?? '');

    if ($id === '' || $sandi === '') {
        $galat = 'ID dan kata sandi wajib diisi.';
    } else {
        $galat = $peran === 'admin'
            ? login_pengurus($id, $sandi)
            : login_penghuni($id, $sandi);

        if ($galat === null) {
            flash('ok', 'Berhasil masuk.');
            redirect($peran === 'admin' ? '/admin/dashboard.php' : '/penghuni/dashboard.php');
        }
    }
}

layout_publik('Masuk', function () use ($peran, $galat) {
    ?>
<section class="auth">
  <h1>Masuk ke akun</h1>
  <div class="sub">Pilih peran, lalu masukkan ID yang terdaftar.</div>

  <div class="seg">
    <a href="/login.php?peran=admin" class="<?= $peran === 'admin' ? 'on' : '' ?>">Pengurus</a>
    <a href="/login.php?peran=penghuni" class="<?= $peran === 'penghuni' ? 'on' : '' ?>">Penghuni</a>
  </div>

  <?php if ($galat): ?>
    <div class="flash err"><?= e($galat) ?></div>
  <?php endif; ?>

  <form method="post" action="/login.php">
    <?= csrf_field() ?>
    <input type="hidden" name="peran" value="<?= e($peran) ?>">

    <div class="field">
      <label for="id"><?= $peran === 'admin' ? 'ID Pengurus' : 'ID Penghuni' ?></label>
      <input id="id" name="id" required autocomplete="username"
             placeholder="<?= $peran === 'admin' ? 'contoh: STF003' : 'contoh: CLN001' ?>">
    </div>

    <div class="field">
      <label for="sandi">Kata sandi</label>
      <input id="sandi" name="sandi" type="password" required autocomplete="current-password">
    </div>

    <button class="btn" type="submit" style="width:100%">
      Masuk sebagai <?= $peran === 'admin' ? 'pengurus' : 'penghuni' ?>
    </button>
  </form>

  <?php if ($peran === 'penghuni'): ?>
    <div class="hint">Belum punya akun? <a href="/daftar.php">Daftar sebagai penghuni</a>.</div>
  <?php else: ?>
    <div class="hint">Akun pengurus dibuat oleh pemilik lewat tabel PENGURUS. Kata sandi awal diatur dengan <b>tools/seed_password.php</b>.</div>
  <?php endif; ?>
</section>
<?php
});
