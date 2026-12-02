<?php
declare(strict_types=1);
require_once __DIR__ . '/../../lib/bootstrap.php';

$user = wajib_admin();
$pdo  = db();

$client = $pdo->query(
    "SELECT c.ID_Client, c.Nama_Client, COALESCE(r.Status_Blacklist, FALSE) AS blacklist
       FROM CLIENT c LEFT JOIN REPUTASI r ON c.ID_Client = r.ID_Client
      ORDER BY c.Nama_Client"
)->fetchAll();

$kamar = $pdo->query(
    "SELECT k.ID_Kamar, k.Nomor_Kamar, k.Harga_Bulanan, g.ID_Gedung, g.Alamat_Gedung
       FROM KAMAR k JOIN GEDUNG g ON k.ID_Gedung = g.ID_Gedung
      WHERE k.Status_Kamar = 'Available'
      ORDER BY g.ID_Gedung, k.Nomor_Kamar"
)->fetchAll();

$galat = [];
$data  = ['client' => '', 'kamar' => '', 'mulai' => date('Y-m-d'), 'durasi' => '12', 'tempo' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $data = [
        'client' => post('client'),
        'kamar'  => post('kamar'),
        'mulai'  => post('mulai'),
        'durasi' => post('durasi'),
        'tempo'  => post('tempo'),
    ];

    if ($data['client'] === '') {
        $galat[] = 'Penyewa wajib dipilih.';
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
        // harga diambil dari basis data, bukan dari form
        $stmt = $pdo->prepare('SELECT Harga_Bulanan FROM KAMAR WHERE ID_Kamar = :id');
        $stmt->execute(['id' => $data['kamar']]);
        $harga = $stmt->fetchColumn();

        if ($harga === false) {
            $galat[] = 'Kamar tidak ditemukan.';
        } else {
            $mulai = new DateTime($data['mulai']);
            $selesai = (clone $mulai)->modify('+' . $durasi . ' months')->modify('-1 day');
            $tempo = $data['tempo'] !== '' ? $data['tempo'] : (clone $mulai)->modify('+7 days')->format('Y-m-d');
            $total = (float) $harga * $durasi;

            try {
                $ins = $pdo->prepare(
                    'INSERT INTO TRANSAKSI_SEWA
                        (ID_Client, ID_Kamar, Tanggal_Mulai, Tanggal_Selesai,
                         Tanggal_Jatuh_Tempo, Total_Biaya, Status_Sewa)
                     VALUES (:client, :kamar, :mulai, :selesai, :tempo, :total, :status)'
                );
                $ins->execute([
                    'client'  => $data['client'],
                    'kamar'   => $data['kamar'],
                    'mulai'   => $mulai->format('Y-m-d'),
                    'selesai' => $selesai->format('Y-m-d'),
                    'tempo'   => $tempo,
                    'total'   => $total,
                    'status'  => 'Dibooking',
                ]);

                flash('ok', 'Pengajuan sewa dicatat. Status kamar otomatis menjadi Dibooking.');
                redirect('/admin/sewa/index.php');
            } catch (PDOException $e) {
                $galat[] = pesan_db_error($e);
            }
        }
    }
}

layout_admin($user, 'Tambah sewa', 'sewa', function () use ($galat, $data, $client, $kamar) {
    ?>
<div class="panel">
  <div class="panel-h"><div><h2>Catat penyewaan</h2><p>Hanya kamar berstatus Available yang muncul di sini</p></div></div>
  <div class="panel-b">
    <?php foreach ($galat as $g): ?><div class="flash err"><?= e($g) ?></div><?php endforeach; ?>

    <form class="form" method="post" action="/admin/sewa/create.php" id="form-sewa">
      <?= csrf_field() ?>

      <div class="field">
        <label for="client">Penyewa</label>
        <select id="client" name="client" required>
          <option value="">Pilih penyewa</option>
          <?php foreach ($client as $c): ?>
            <?php $bl = ($c['blacklist'] === 't' || $c['blacklist'] === true); ?>
            <option value="<?= e($c['id_client']) ?>" <?= $data['client'] === $c['id_client'] ? 'selected' : '' ?>>
              <?= e($c['id_client']) ?> · <?= e($c['nama_client']) ?><?= $bl ? ' (daftar hitam)' : '' ?>
            </option>
          <?php endforeach; ?>
        </select>
        <div class="petunjuk">Penyewa berstatus daftar hitam akan ditolak oleh trigger trg_cek_client.</div>
      </div>

      <div class="field">
        <label for="kamar">Kamar</label>
        <select id="kamar" name="kamar" required>
          <option value="">Pilih kamar</option>
          <?php foreach ($kamar as $k): ?>
            <option value="<?= e($k['id_kamar']) ?>" data-harga="<?= e((string) $k['harga_bulanan']) ?>"
                    <?= $data['kamar'] === $k['id_kamar'] ? 'selected' : '' ?>>
              <?= e($k['id_kamar']) ?> · <?= e($k['nomor_kamar']) ?> · <?= e($k['id_gedung']) ?>
              (<?= rupiah($k['harga_bulanan']) ?>/bln)
            </option>
          <?php endforeach; ?>
        </select>
        <?php if (!$kamar): ?>
          <div class="petunjuk">Tidak ada kamar tersedia. Tambah kamar atau selesaikan sewa yang berjalan.</div>
        <?php endif; ?>
      </div>

      <div class="grid2">
        <div class="field">
          <label for="mulai">Tanggal mulai</label>
          <input id="mulai" name="mulai" type="date" required value="<?= e($data['mulai']) ?>">
        </div>
        <div class="field">
          <label for="durasi">Durasi (bulan)</label>
          <input id="durasi" name="durasi" type="number" min="1" max="24" required value="<?= e($data['durasi']) ?>">
        </div>
      </div>

      <div class="field">
        <label for="tempo">Tanggal jatuh tempo (opsional)</label>
        <input id="tempo" name="tempo" type="date" value="<?= e($data['tempo']) ?>">
        <div class="petunjuk">Kosongkan untuk memakai 7 hari setelah tanggal mulai. Keterlambatan lebih dari 49 hari tidak dapat dicatat.</div>
      </div>

      <div class="panel" style="background:#fbfaf6;margin:0 0 16px">
        <div class="panel-b" style="display:flex;justify-content:space-between;align-items:center">
          <span class="muted" style="font-size:12px">Perkiraan total biaya</span>
          <b id="total-pratinjau" style="font-size:16px">Rp0</b>
        </div>
      </div>

      <div class="form-aksi">
        <button class="btn" type="submit">Simpan pengajuan</button>
        <a class="btn ghost" href="/admin/sewa/index.php">Batal</a>
      </div>
    </form>
  </div>
</div>

<script>
(function () {
  var kamar = document.getElementById('kamar');
  var durasi = document.getElementById('durasi');
  var out = document.getElementById('total-pratinjau');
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
