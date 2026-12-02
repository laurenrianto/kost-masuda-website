<?php
declare(strict_types=1);

/** Bagian <head> bersama. */
function _head(string $judul): void
{
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judul) ?> · Kost Masuda</title>
<link rel="icon" type="image/svg+xml" href="/favicon.svg">
<link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<?php
}

/** Kotak pesan sekali-tampil. */
function _flash(): void
{
    $f = ambil_flash();
    if ($f) {
        $kelas = $f['tipe'] === 'ok' ? 'flash ok' : 'flash err';
        echo '<div class="' . $kelas . '">' . e($f['pesan']) . '</div>';
    }
}

/** Halaman publik: beranda, login, dokumen legal. */
function layout_publik(string $judul, callable $body, string $aktif = ''): void
{
    _head($judul);
    $u = user_saat_ini();
    ?>
<header class="nav">
  <a class="logo" href="/index.php"><span class="mark">KM</span> Kost Masuda</a>
  <nav class="menu">
    <a href="/index.php#kamar" class="<?= $aktif === 'kamar' ? 'on' : '' ?>">Kamar</a>
    <a href="/index.php#fasilitas" class="<?= $aktif === 'fasilitas' ? 'on' : '' ?>">Fasilitas</a>
    <a href="/index.php#lokasi" class="<?= $aktif === 'lokasi' ? 'on' : '' ?>">Lokasi</a>
  </nav>
  <div class="nav-aksi">
    <?php if ($u && $u['role'] === 'admin'): ?>
      <a class="btn ghost" href="/admin/dashboard.php">Dashboard</a>
    <?php elseif ($u && $u['role'] === 'penghuni'): ?>
      <a class="btn ghost" href="/penghuni/dashboard.php">Portal saya</a>
    <?php else: ?>
      <a class="btn" href="/login.php">Masuk</a>
    <?php endif; ?>
  </div>
</header>
<main class="wrap">
<?php _flash(); $body(); ?>
</main>
<footer class="foot">
  <div>Kost Masuda, Dramaga, Bogor</div>
  <div class="foot-links">
    <a href="/privasi.php">Kebijakan Privasi</a>
    <a href="/syarat.php">Syarat dan Ketentuan</a>
  </div>
</footer>
</body>
</html>
<?php
}

/** Kerangka dua kolom untuk pengurus. */
function layout_admin(array $user, string $judul, string $aktif, callable $body): void
{
    _head($judul);
    $pdo = db();
    $n_sewa = (int) $pdo->query("SELECT COUNT(*) FROM TRANSAKSI_SEWA WHERE Status_Sewa = 'Dibooking'")->fetchColumn();
    $n_tiket = (int) $pdo->query("SELECT COUNT(*) FROM TIKET_KELUHAN WHERE Status_Tiket <> 'Selesai'")->fetchColumn();
    $menu = [
        ['dashboard.php', 'Dashboard', 'dashboard', null],
        ['gedung/index.php', 'Gedung', 'gedung', null],
        ['kamar/index.php', 'Kamar', 'kamar', null],
        ['penyewa/index.php', 'Penyewa', 'penyewa', null],
        ['sewa/index.php', 'Penyewaan', 'sewa', $n_sewa ?: null],
        ['keluhan/index.php', 'Keluhan', 'keluhan', $n_tiket ?: null],
    ];
    ?>
<div class="shell">
  <aside class="sidenav">
    <a class="brand" href="/admin/dashboard.php"><span class="mark">KM</span> Kost Masuda</a>
    <?php foreach ($menu as [$href, $label, $kunci, $n]): ?>
      <a href="/admin/<?= $href ?>" class="<?= $aktif === $kunci ? 'on' : '' ?>">
        <?= e($label) ?><?php if ($n): ?><span class="n"><?= (int) $n ?></span><?php endif; ?>
      </a>
    <?php endforeach; ?>
    <div class="sidenav-kaki">
      <a href="/index.php">Lihat situs</a>
      <a href="/logout.php">Keluar</a>
    </div>
  </aside>
  <main class="main">
    <div class="topbar">
      <div>
        <h1><?= e($judul) ?></h1>
        <p><?= e($user['nama']) ?> · <?= e($user['jenis']) ?></p>
      </div>
      <div class="who"><span class="av"><?= e(mb_substr($user['nama'], 0, 2)) ?></span><?= e($user['nama']) ?></div>
    </div>
    <?php _flash(); $body(); ?>
  </main>
</div>
</body>
</html>
<?php
}

/** Kerangka portal penghuni. */
function layout_penghuni(array $user, string $judul, string $aktif, callable $body): void
{
    _head($judul);
    ?>
<div class="shell satu">
  <main class="main">
    <div class="topbar">
      <div>
        <h1><?= e($judul) ?></h1>
        <p>Masuk sebagai <?= e($user['nama']) ?></p>
      </div>
      <div class="who"><span class="av"><?= e(mb_substr($user['nama'], 0, 2)) ?></span><?= e($user['nama']) ?></div>
    </div>
    <nav class="tabbar">
      <a href="/penghuni/dashboard.php" class="<?= $aktif === 'dashboard' ? 'on' : '' ?>">Beranda</a>
      <a href="/penghuni/sewa_baru.php" class="<?= $aktif === 'sewa' ? 'on' : '' ?>">Ajukan sewa</a>
      <a href="/penghuni/keluhan.php" class="<?= $aktif === 'keluhan' ? 'on' : '' ?>">Keluhan</a>
      <a href="/index.php">Kamar tersedia</a>
      <a href="/logout.php" class="kanan">Keluar</a>
    </nav>
    <?php _flash(); $body(); ?>
  </main>
</div>
</body>
</html>
<?php
}
