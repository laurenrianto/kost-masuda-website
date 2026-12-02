<?php
declare(strict_types=1);
require_once __DIR__ . '/../../lib/bootstrap.php';

$user = wajib_admin();
$pdo  = db();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
if ($id <= 0) {
    flash('err', 'Transaksi tidak disebutkan.');
    redirect('/admin/sewa/index.php');
}

$stmt = $pdo->prepare('SELECT * FROM TRANSAKSI_SEWA WHERE ID_Penyewaan = :id');
$stmt->execute(['id' => $id]);
$sewa = $stmt->fetch();

if (!$sewa) {
    flash('err', 'Transaksi #' . $id . ' tidak ditemukan.');
    redirect('/admin/sewa/index.php');
}

$client = $pdo->query('SELECT ID_Client, Nama_Client FROM CLIENT ORDER BY Nama_Client')->fetchAll();
$kamar  = $pdo->query(
    "SELECT k.ID_Kamar, k.Nomor_Kamar, k.Status_Kamar, g.ID_Gedung
       FROM KAMAR k JOIN GEDUNG g ON k.ID_Gedung = g.ID_Gedung
      ORDER BY g.ID_Gedung, k.Nomor_Kamar"
)->fetchAll();

$galat = [];
$data  = [
    'client'    => $sewa['id_client'],
    'kamar'     => $sewa['id_kamar'],
    'mulai'     => $sewa['tanggal_mulai'],
    'selesai'   => $sewa['tanggal_selesai'],
    'tempo'     => $sewa['tanggal_jatuh_tempo'],
    'bayar'     => (string) ($sewa['tanggal_pembayaran'] ?? ''),
    'total'     => $sewa['total_biaya'],
    'status'    => $sewa['status_sewa'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $data = [
        'client'  => post('client'),
        'kamar'   => post('kamar'),
        'mulai'   => post('mulai'),
        'selesai' => post('selesai'),
        'tempo'   => post('tempo'),
        'bayar'   => post('bayar'),
        'total'   => post('total'),
        'status'  => post('status'),
    ];

    if ($data['mulai'] === '' || $data['selesai'] === '' || $data['tempo'] === '') {
        $galat[] = 'Tanggal mulai, selesai, dan jatuh tempo wajib diisi.';
    }
    if (!is_numeric($data['total']) || (float) $data['total'] < 0) {
        $galat[] = 'Total biaya harus angka dan tidak negatif.';
    }
    if (!in_array($data['status'], ['Dibooking', 'Aktif', 'Selesai', 'Dibatalkan'], true)) {
        $galat[] = 'Status sewa tidak dikenal.';
    }

    if (!$galat) {
        try {
            $up = $pdo->prepare(
                'UPDATE TRANSAKSI_SEWA
                    SET ID_Client = :client, ID_Kamar = :kamar,
                        Tanggal_Mulai = :mulai, Tanggal_Selesai = :selesai,
                        Tanggal_Jatuh_Tempo = :tempo, Tanggal_Pembayaran = :bayar,
                        Total_Biaya = :total, Status_Sewa = :status
                  WHERE ID_Penyewaan = :id'
            );
            $up->execute([
                'client'  => $data['client'],
                'kamar'   => $data['kamar'],
                'mulai'   => $data['mulai'],
                'selesai' => $data['selesai'],
                'tempo'   => $data['tempo'],
                'bayar'   => $data['bayar'] !== '' ? $data['bayar'] : null,
                'total'   => $data['total'],
                'status'  => $data['status'],
                'id'      => $id,
            ]);

            flash('ok', 'Transaksi #' . $id . ' diperbarui.');
            redirect('/admin/sewa/index.php');
        } catch (PDOException $e) {
            $galat[] = pesan_db_error($e);
        }
    }
}

layout_admin($user, 'Ubah sewa', 'sewa', function () use ($galat, $data, $client, $kamar, $id) {
    ?>
<div class="panel">
  <div class="panel-h"><div><h2>Transaksi #<?= $id ?></h2><p>Ubah data penyewaan</p></div></div>
  <div class="panel-b">
    <?php foreach ($galat as $g): ?><div class="flash err"><?= e($g) ?></div><?php endforeach; ?>

    <form class="form" method="post" action="/admin/sewa/edit.php">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= $id ?>">

      <div class="grid2">
        <div class="field">
          <label for="client">Penyewa</label>
          <select id="client" name="client" required>
            <?php foreach ($client as $c): ?>
              <option value="<?= e($c['id_client']) ?>" <?= $data['client'] === $c['id_client'] ? 'selected' : '' ?>>
                <?= e($c['id_client']) ?> · <?= e($c['nama_client']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="field">
          <label for="kamar">Kamar</label>
          <select id="kamar" name="kamar" required>
            <?php foreach ($kamar as $k): ?>
              <option value="<?= e($k['id_kamar']) ?>" <?= $data['kamar'] === $k['id_kamar'] ? 'selected' : '' ?>>
                <?= e($k['id_kamar']) ?> · <?= e($k['nomor_kamar']) ?> · <?= e($k['id_gedung']) ?>
                [<?= e($k['status_kamar']) ?>]
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="grid2">
        <div class="field">
          <label for="mulai">Tanggal mulai</label>
          <input id="mulai" name="mulai" type="date" required value="<?= e($data['mulai']) ?>">
        </div>
        <div class="field">
          <label for="selesai">Tanggal selesai</label>
          <input id="selesai" name="selesai" type="date" required value="<?= e($data['selesai']) ?>">
        </div>
      </div>

      <div class="grid2">
        <div class="field">
          <label for="tempo">Jatuh tempo</label>
          <input id="tempo" name="tempo" type="date" required value="<?= e($data['tempo']) ?>">
        </div>
        <div class="field">
          <label for="bayar">Tanggal pembayaran</label>
          <input id="bayar" name="bayar" type="date" value="<?= e($data['bayar']) ?>">
          <div class="petunjuk">Maksimal 49 hari setelah jatuh tempo.</div>
        </div>
      </div>

      <div class="grid2">
        <div class="field">
          <label for="total">Total biaya (Rp)</label>
          <input id="total" name="total" type="number" min="0" step="1000" required value="<?= e((string) $data['total']) ?>">
        </div>
        <div class="field">
          <label for="status">Status sewa</label>
          <select id="status" name="status">
            <?php foreach (['Dibooking', 'Aktif', 'Selesai', 'Dibatalkan'] as $s): ?>
              <option value="<?= $s ?>" <?= $data['status'] === $s ? 'selected' : '' ?>><?= $s ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="form-aksi">
        <button class="btn" type="submit">Simpan perubahan</button>
        <a class="btn ghost" href="/admin/sewa/index.php">Batal</a>
      </div>
    </form>
  </div>
</div>
<?php
});
