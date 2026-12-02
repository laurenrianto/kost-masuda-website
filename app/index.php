<?php
declare(strict_types=1);
require_once __DIR__ . '/lib/bootstrap.php';

$pdo = db();

$q    = trim((string) ($_GET['q'] ?? ''));
$tipe = trim((string) ($_GET['tipe'] ?? ''));
if (!in_array($tipe, ['', 'Rukos', 'Apartemen'], true)) {
    $tipe = '';
}

// ---- angka ringkas, semuanya dari basis data ----
$stat = $pdo->query(
    "SELECT (SELECT COUNT(*) FROM GEDUNG) AS gedung,
            (SELECT COUNT(*) FROM KAMAR)  AS kamar,
            (SELECT COUNT(*) FROM KAMAR WHERE Status_Kamar = 'Available') AS tersedia"
)->fetch();

// ---- daftar kamar tersedia (kueri 4.1 pada laporan) ----
$sql = "SELECT k.ID_Kamar, k.Nomor_Kamar, k.Harga_Bulanan,
               g.ID_Gedung, g.Alamat_Gedung, g.Tipe_Gedung,
               COALESCE(STRING_AGG(f.Nama_Fasilitas, ' · ' ORDER BY f.Nama_Fasilitas), '') AS fasilitas
          FROM KAMAR k
          JOIN GEDUNG g ON k.ID_Gedung = g.ID_Gedung
          LEFT JOIN KAMAR_FASILITAS kf ON k.ID_Kamar = kf.ID_Kamar
          LEFT JOIN FASILITAS f ON kf.ID_Fasilitas = f.ID_Fasilitas
         WHERE k.Status_Kamar = 'Available'";
$params = [];

if ($tipe !== '') {
    $sql .= ' AND g.Tipe_Gedung = :tipe';
    $params['tipe'] = $tipe;
}
if ($q !== '') {
    $sql .= ' AND (g.Alamat_Gedung ILIKE :q1 OR k.Nomor_Kamar ILIKE :q2 OR g.ID_Gedung ILIKE :q3)';
    $params['q1'] = '%' . $q . '%';
    $params['q2'] = '%' . $q . '%';
    $params['q3'] = '%' . $q . '%';
}
$sql .= ' GROUP BY k.ID_Kamar, k.Nomor_Kamar, k.Harga_Bulanan, g.ID_Gedung, g.Alamat_Gedung, g.Tipe_Gedung
          ORDER BY k.Harga_Bulanan ASC LIMIT 9';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$kamar = $stmt->fetchAll();

// ---- fasilitas yang paling banyak tersedia ----
$fasilitas = $pdo->query(
    "SELECT f.Nama_Fasilitas, COUNT(kf.ID_Kamar) AS jumlah
       FROM FASILITAS f
       LEFT JOIN KAMAR_FASILITAS kf ON f.ID_Fasilitas = kf.ID_Fasilitas
      GROUP BY f.Nama_Fasilitas
      ORDER BY jumlah DESC, f.Nama_Fasilitas ASC"
)->fetchAll();

// ---- sebaran gedung ----
$gedung = $pdo->query(
    "SELECT g.ID_Gedung, g.Alamat_Gedung, g.Tipe_Gedung,
            COUNT(k.ID_Kamar) AS total,
            COUNT(*) FILTER (WHERE k.Status_Kamar = 'Available') AS tersedia
       FROM GEDUNG g
       LEFT JOIN KAMAR k ON g.ID_Gedung = k.ID_Gedung
      GROUP BY g.ID_Gedung, g.Alamat_Gedung, g.Tipe_Gedung
      ORDER BY g.ID_Gedung"
)->fetchAll();

$unggulan = $kamar[0] ?? null;

layout_publik('Kamar kos di Bogor', function () use ($kamar, $stat, $fasilitas, $gedung, $unggulan, $q, $tipe) {
    $user = user_saat_ini();
    ?>
<section class="hero">
  <div>
    <div class="eyebrow">Dramaga · Bogor</div>
    <h1>Sewa kamar kos<br><em>tanpa tanya stok</em>.</h1>
    <p>Harga, status, dan fasilitas tiap kamar dibaca langsung dari basis data pengelolaan.
       Kamar yang tampil tersedia memang bisa diajukan hari itu juga.</p>

    <form class="search" method="get" action="/index.php">
      <select name="tipe" aria-label="Tipe gedung">
        <option value="" <?= $tipe === '' ? 'selected' : '' ?>>Semua tipe</option>
        <option value="Rukos" <?= $tipe === 'Rukos' ? 'selected' : '' ?>>Rukos</option>
        <option value="Apartemen" <?= $tipe === 'Apartemen' ? 'selected' : '' ?>>Apartemen</option>
      </select>
      <input name="q" value="<?= e($q) ?>" placeholder="Cari alamat atau nomor kamar" aria-label="Kata kunci">
      <button class="btn" type="submit">Cari kamar</button>
    </form>

    <div class="stats">
      <div class="stat"><b><?= (int) $stat['gedung'] ?></b><span>Gedung</span></div>
      <div class="stat"><b><?= (int) $stat['kamar'] ?></b><span>Unit kamar</span></div>
      <div class="stat"><b><?= (int) $stat['tersedia'] ?></b><span>Tersedia</span></div>
    </div>
  </div>

  <div class="hero-art">
    <div class="glow"></div>
    <div class="label">Tarif terendah yang masih tersedia</div>
    <div class="angka">
      <b><?= (int) $stat['tersedia'] ?></b>
      <span>kamar siap disewa dari <?= (int) $stat['kamar'] ?> unit</span>
    </div>
    <?php if ($unggulan): ?>
      <div class="kartu">
        <div>
          <b>Kamar <?= e($unggulan['nomor_kamar']) ?> · <?= e($unggulan['id_gedung']) ?></b><br>
          <span class="muted" style="font-size:11px">
            <?= e($unggulan['fasilitas'] !== '' ? $unggulan['fasilitas'] : 'Belum ada data fasilitas') ?>
            · <?= rupiah($unggulan['harga_bulanan']) ?>/bln
          </span>
        </div>
        <span class="badge">Tersedia</span>
      </div>
    <?php else: ?>
      <div class="kartu"><span class="muted" style="font-size:12px">Tidak ada kamar tersedia saat ini.</span></div>
    <?php endif; ?>
  </div>
</section>

<section class="bagian" id="kamar">
  <div class="bagian-kepala">
    <div>
      <h2>Kamar tersedia</h2>
      <p>Status kamar dibaca langsung dari tabel KAMAR, bukan daftar manual</p>
    </div>
    <?php if ($q !== '' || $tipe !== ''): ?>
      <a class="btn ghost sm" href="/index.php">Hapus filter</a>
    <?php endif; ?>
  </div>

  <?php if (!$kamar): ?>
    <div class="panel"><div class="empty">Tidak ada kamar yang cocok dengan pencarian itu. Coba kata kunci lain atau hapus filter.</div></div>
  <?php else: ?>
    <div class="grid">
      <?php foreach ($kamar as $k): ?>
        <article class="room">
          <div class="ph">
            <span class="badge" style="position:absolute;top:9px;left:9px">Tersedia</span>
            <svg viewBox="0 0 120 80" fill="none" stroke="#9fb3a3" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M8 66h104"/><rect x="18" y="34" width="38" height="26" rx="2"/>
              <path d="M18 44h38"/><path d="M22 34v-6a4 4 0 0 1 4-4h26a4 4 0 0 1 4 4v6"/>
              <rect x="66" y="40" width="26" height="20" rx="2"/><path d="M66 50h26"/>
              <path d="M72 66v-6M86 66v-6"/><path d="M100 20v46"/>
            </svg>
            <span class="cap">Denah</span>
          </div>
          <div class="body">
            <h4>Kamar <?= e($k['nomor_kamar']) ?> · <?= e($k['id_gedung']) ?></h4>
            <div class="loc"><?= e($k['alamat_gedung']) ?> · <?= e($k['tipe_gedung']) ?></div>
            <div class="chips">
              <?php
              $daftar = $k['fasilitas'] === '' ? [] : explode(' · ', $k['fasilitas']);
              foreach ($daftar as $f) {
                  echo '<span class="chip">' . e($f) . '</span>';
              }
              if (!$daftar) {
                  echo '<span class="chip">Belum ada data fasilitas</span>';
              }
              ?>
            </div>
            <div class="room-foot">
              <div class="price"><?= rupiah($k['harga_bulanan']) ?><small>/bln</small></div>
              <a class="btn sm" href="<?= $user && $user['role'] === 'penghuni'
                    ? '/penghuni/sewa_baru.php?kamar=' . urlencode($k['id_kamar'])
                    : '/login.php?peran=penghuni' ?>">Ajukan</a>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<section class="bagian" id="fasilitas">
  <div class="bagian-kepala">
    <div><h2>Fasilitas yang tercatat</h2><p>Jumlah kamar yang memiliki tiap fasilitas</p></div>
  </div>
  <div class="panel">
    <div class="panel-b" style="display:flex;flex-wrap:wrap;gap:8px">
      <?php foreach ($fasilitas as $f): ?>
        <span class="chip"><?= e($f['nama_fasilitas']) ?> · <?= (int) $f['jumlah'] ?> kamar</span>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="bagian" id="lokasi">
  <div class="bagian-kepala">
    <div><h2>Gedung dan ketersediaan</h2><p>Rekap per gedung dari tabel KAMAR</p></div>
  </div>
  <div class="panel">
    <div class="tabel-wrap">
      <table>
        <thead><tr><th>Gedung</th><th>Alamat</th><th>Tipe</th><th class="num">Kamar</th><th class="num">Tersedia</th></tr></thead>
        <tbody>
        <?php foreach ($gedung as $g): ?>
          <tr>
            <td><b><?= e($g['id_gedung']) ?></b></td>
            <td><?= e($g['alamat_gedung']) ?></td>
            <td><?= e($g['tipe_gedung']) ?></td>
            <td class="num"><?= (int) $g['total'] ?></td>
            <td class="num"><?= (int) $g['tersedia'] ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>
<?php
});
