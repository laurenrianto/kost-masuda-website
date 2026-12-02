<?php
declare(strict_types=1);
require_once __DIR__ . '/../lib/bootstrap.php';

$user = wajib_penghuni();
$pdo  = db();

// sudah punya sewa berjalan? satu penyewa cukup satu pengajuan aktif
$cek = $pdo->prepare(
    "SELECT COUNT(*) FROM TRANSAKSI_SEWA
      WHERE ID_Client = :id AND Status_Sewa IN ('Dibooking', 'Aktif')"
);
$cek->execute(['id' => $user['id']]);
$punya_aktif = (int) $cek->fetchColumn() > 0;

$kamar = $pdo->query(
    "SELECT k.ID_Kamar, k.Nomor_Kamar, k.Harga_Bulanan, g.ID_Gedung, g.Alamat_Gedung, g.Tipe_Gedung,
            COALESCE(STRING_AGG(f.Nama_Fasilitas, ' · ' ORDER BY f.Nama_Fasilitas), '') AS fasilitas
       FROM KAMAR k
       JOIN GEDUNG g ON k.ID_Gedung = g.ID_Gedung
       LEFT JOIN KAMAR_FASILITAS kf ON k.ID_Kamar = kf.ID_Kamar
       LEFT JOIN FASILITAS f ON kf.ID_Fasilitas = f.ID_Fasilitas
      WHERE k.Status_Kamar = 'Available'
      GROUP BY k.ID_Kamar, k.Nomor_Kamar, k.Harga_Bulanan, g.ID_Gedung, g.Alamat_Gedung, g.Tipe_Gedung
      ORDER BY k.Harga_Bulanan"
)->fetchAll();

$galat = [];
$data  = [
    'kamar'  => (string) ($_GET['kamar'] ?? ''),
    'mulai'  => date('Y-m-d'),
    'durasi' => '12',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $data = [
        'kamar'  => post('kamar'),
        'mulai'  => post('mulai'),
        'durasi' => post('durasi'),
    ];

    if ($punya_aktif) {
        $galat[] = 'Kamu masih punya pengajuan atau sewa yang berjalan. Selesaikan dulu sebelum mengajukan kamar lain.';
    }
    if ($data['kamar'] === '') {
        $galat[] = 'Kamar wajib dipilih.';
    }
    if ($data['mulai'] === '' || !strtotime($data['mulai'])) {
        $galat[] = 'Tanggal mulai wajib diisi.';
    }
    $durasi = (int) $data['durasi'];
    if ($durasi < 1 || $durasi > 24) {
        $galat[] = 'Durasi sewa antara 1 sampai 24 bulan.';
    }

    if (!$galat) {
        $stmt = $pdo->prepare('SELECT Harga_Bulanan FROM KAMAR WHERE ID_Kamar = :id');
        $stmt->execute(['id' => $data['kamar']]);
        $harga = $stmt->fetchColumn();

        if ($harga === false) {
            $galat[] = 'Kamar tidak ditemukan.';
        } else {
            $mulai = new DateTime($data['mulai']);
            $selesai = (clone $mulai)->modify('+' . $durasi . ' months')->modify('-1 day');
            $tempo = (clone $mulai)->modify('+7 days')->format('Y-m-d');
            $total = (float) $harga * $durasi;

            try {
                $ins = $pdo->prepare(
                    'INSERT INTO TRANSAKSI_SEWA
                        (ID_Client, ID_Kamar, Tanggal_Mulai, Tanggal_Selesai,
                         Tanggal_Jatuh_Tempo, Total_Biaya, Status_Sewa)
                     VALUES (:client, :kamar, :mulai, :selesai, :tempo, :total, :status)'
                );
                $ins->execute([
                    'client'  => $user['id'],
                    'kamar'   => $data['kamar'],
                    'mulai'   => $mulai->format('Y-m-d'),
                    'selesai' => $selesai->format('Y-m-d'),
                    'tempo'   => $tempo,
                    'total'   => $total,
                    'status'  => 'Dibooking',
                ]);

                flash('ok', 'Pengajuan terkirim. Status kamar menjadi Dibooking dan menunggu persetujuan pengurus.');
                redirect('/penghuni/dashboard.php');
            } catch (PDOException $e) {
                $galat[] = pesan_db_error($e);
            }
        }
    }
}

layout_penghuni($user, 'Ajukan sewa', 'sewa', function () use ($galat, $data, $kamar, $punya_aktif) {
    ?>
<div class="panel">
  <div class="panel-h">
    <div><h2>Pengajuan sewa kamar</h2><p>Pengajuan dicatat sebagai Dibooking sampai disetujui pengurus</p></div>
  </div>
  <div class="panel-b">
    <?php foreach ($galat as $g): ?><div class="flash err"><?= e($g) ?></div><?php endforeach; ?>

    <?php if ($punya_aktif): ?>
      <div class="flash ok">Kamu sudah punya sewa berjalan. Lihat detailnya di <a href="/penghuni/dashboard.php">Beranda</a>.</div>
    <?php elseif (!$kamar): ?>
      <div class="flash err">Tidak ada kamar tersedia saat ini.</div>
    <?php endif; ?>

    <form class="form" method="post" action="/penghuni/sewa_baru.php" id="form-sewa">
      <?= csrf_field() ?>

      <div class="field">
        <label for="kamar">Kamar</label>
        <select id="kamar" name="kamar" required <?= ($punya_aktif || !$kamar) ? 'disabled' : '' ?>>
          <option value="">Pilih kamar</option>
          <?php foreach ($kamar as $k): ?>
            <option value="<?= e($k['id_kamar']) ?>" data-harga="<?= e((string) $k['harga_bulanan']) ?>"
                    <?= $data['kamar'] === $k['id_kamar'] ? 'selected' : '' ?>>
              <?= e($k['nomor_kamar']) ?> · <?= e($k['id_gedung']) ?> · <?= rupiah($k['harga_bulanan']) ?>/bln
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div id="ringkas-kamar" class="panel" style="display:none;background:#fbfaf6;margin:0 0 16px">
        <div class="panel-b">
          <div style="font-weight:700" id="rk-judul"></div>
          <div class="muted" style="font-size:12px" id="rk-alamat"></div>
          <div style="margin-top:8px;display:flex;flex-wrap:wrap;gap:4px" id="rk-fasilitas"></div>
        </div>
      </div>

      <div class="grid2">
        <div class="field">
          <label for="mulai">Tanggal mulai</label>
          <input id="mulai" name="mulai" type="date" required value="<?= e($data['mulai']) ?>"
                 <?= $punya_aktif ? 'disabled' : '' ?>>
        </div>
        <div class="field">
          <label for="durasi">Durasi (bulan)</label>
          <input id="durasi" name="durasi" type="number" min="1" max="24" required value="<?= e($data['durasi']) ?>"
                 <?= $punya_aktif ? 'disabled' : '' ?>>
        </div>
      </div>

      <div class="panel" style="background:#fbfaf6;margin:0 0 16px">
        <div class="panel-b" style="display:flex;justify-content:space-between;align-items:center">
          <span class="muted" style="font-size:12px">Perkiraan total biaya</span>
          <b id="total-pratinjau" style="font-size:16px">Rp0</b>
        </div>
      </div>

      <p class="muted" style="font-size:12px">
        Jatuh tempo pembayaran otomatis 7 hari setelah tanggal mulai. Keterlambatan lebih dari 49 hari tidak dapat dicatat sistem.
      </p>

      <div class="form-aksi">
        <button class="btn" type="submit" <?= ($punya_aktif || !$kamar) ? 'disabled' : '' ?>>Kirim pengajuan</button>
        <a class="btn ghost" href="/penghuni/dashboard.php">Batal</a>
      </div>
    </form>
  </div>
</div>

<script>
(function () {
  var kamar = document.getElementById('kamar');
  var durasi = document.getElementById('durasi');
  var out = document.getElementById('total-pratinjau');
  var kotak = document.getElementById('ringkas-kamar');

  function hitung() {
    var opt = kamar.options[kamar.selectedIndex];
    var harga = parseFloat(opt && opt.dataset.harga ? opt.dataset.harga : 0) || 0;
    var n = parseInt(durasi.value, 10) || 0;
    out.textContent = 'Rp' + (harga * n).toLocaleString('id-ID');
  }
  kamar.addEventListener('change', hitung);
  durasi.addEventListener('input', hitung);
  hitung();
})();
</script>
<?php
});
