<?php
declare(strict_types=1);
require_once __DIR__ . '/../lib/bootstrap.php';

$user = wajib_penghuni();
$pdo  = db();

$galat = [];
$isi   = '';

// kamar milik penghuni ini, dipakai sebagai pilihan tiket
$kamar = $pdo->prepare(
    "SELECT DISTINCT k.ID_Kamar, k.Nomor_Kamar, g.ID_Gedung
       FROM TRANSAKSI_SEWA ts
       JOIN KAMAR k ON ts.ID_Kamar = k.ID_Kamar
       JOIN GEDUNG g ON k.ID_Gedung = g.ID_Gedung
      WHERE ts.ID_Client = :id
      ORDER BY k.Nomor_Kamar"
);
$kamar->execute(['id' => $user['id']]);
$kamar_saya = $kamar->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $aksi = post('aksi');

    if ($aksi === 'hapus') {
        $id = (int) post('id');
        try {
            // hanya tiket milik sendiri dan yang belum diproses yang boleh dibatalkan
            $del = $pdo->prepare(
                "DELETE FROM TIKET_KELUHAN
                  WHERE ID_Tiket = :id AND ID_Client = :client AND Status_Tiket = 'Baru'"
            );
            $del->execute(['id' => $id, 'client' => $user['id']]);
            flash($del->rowCount() ? 'ok' : 'err',
                  $del->rowCount() ? 'Tiket #' . $id . ' dibatalkan.' : 'Tiket tidak bisa dibatalkan karena sudah diproses.');
        } catch (PDOException $e) {
            flash('err', pesan_db_error($e));
        }
        redirect('/penghuni/keluhan.php');
    }

    $isi = post('isi');
    $id_kamar = post('kamar');

    if ($id_kamar === '') {
        $galat[] = 'Pilih kamar yang dikeluhkan.';
    }
    if (mb_strlen($isi) < 10) {
        $galat[] = 'Tulis keluhan minimal 10 karakter agar pengurus paham masalahnya.';
    }

    if (!$galat) {
        try {
            $ins = $pdo->prepare(
                'INSERT INTO TIKET_KELUHAN (ID_Client, ID_Kamar, Isi_Keluhan)
                 VALUES (:client, :kamar, :isi)'
            );
            $ins->execute(['client' => $user['id'], 'kamar' => $id_kamar, 'isi' => $isi]);

            flash('ok', 'Keluhan terkirim. Pengurus akan menindaklanjuti.');
            redirect('/penghuni/keluhan.php');
        } catch (PDOException $e) {
            $galat[] = pesan_db_error($e);
        }
    }
}

$stmt = $pdo->prepare(
    'SELECT tk.ID_Tiket, tk.Isi_Keluhan, tk.Tanggal_Dibuat, tk.Tanggal_Selesai, tk.Status_Tiket,
            k.Nomor_Kamar, g.ID_Gedung, p.Nama_Pengurus
       FROM TIKET_KELUHAN tk
       JOIN KAMAR k ON tk.ID_Kamar = k.ID_Kamar
       JOIN GEDUNG g ON k.ID_Gedung = g.ID_Gedung
       LEFT JOIN PENGURUS p ON tk.ID_Pengurus = p.ID_Pengurus
      WHERE tk.ID_Client = :id
      ORDER BY tk.Tanggal_Dibuat DESC, tk.ID_Tiket DESC'
);
$stmt->execute(['id' => $user['id']]);
$daftar = $stmt->fetchAll();

layout_penghuni($user, 'Keluhan', 'keluhan', function () use ($galat, $isi, $kamar_saya, $daftar) {
    ?>
<div class="cols">
  <div class="panel">
    <div class="panel-h"><div><h2>Ajukan keluhan</h2><p>Laporkan kerusakan fasilitas kamar</p></div></div>
    <div class="panel-b">
      <?php foreach ($galat as $g): ?><div class="flash err"><?= e($g) ?></div><?php endforeach; ?>

      <?php if (!$kamar_saya): ?>
        <div class="flash err">Kamu belum punya kamar. Keluhan hanya bisa diajukan setelah ada transaksi sewa.</div>
      <?php else: ?>
        <form method="post" action="/penghuni/keluhan.php">
          <?= csrf_field() ?>
          <input type="hidden" name="aksi" value="baru">

          <div class="field">
            <label for="kamar">Kamar</label>
            <select id="kamar" name="kamar" required>
              <?php foreach ($kamar_saya as $k): ?>
                <option value="<?= e($k['id_kamar']) ?>">
                  <?= e($k['nomor_kamar']) ?> · <?= e($k['id_gedung']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="field">
            <label for="isi">Isi keluhan</label>
            <textarea id="isi" name="isi" required
                      placeholder="Contoh: kran air di kamar mandi bocor sejak kemarin malam"><?= e($isi) ?></textarea>
            <div class="petunjuk">Sebutkan bagian yang rusak dan sejak kapan, supaya pengurus bisa langsung menindak.</div>
          </div>

          <button class="btn" type="submit" style="width:100%">Kirim keluhan</button>
        </form>
      <?php endif; ?>
    </div>
  </div>

  <div class="panel">
    <div class="panel-h"><div><h2>Riwayat</h2><p><?= count($daftar) ?> tiket</p></div></div>
    <div class="tabel-wrap">
      <table>
        <tbody>
        <?php if (!$daftar): ?>
          <tr><td class="empty">Belum ada keluhan.</td></tr>
        <?php endif; ?>
        <?php foreach ($daftar as $t): ?>
          <?php
          $kelas = match ($t['status_tiket']) {
              'Baru'     => 'badge grey',
              'Diproses' => 'badge warn',
              default    => 'badge',
          };
          ?>
          <tr>
            <td>
              <div style="display:flex;justify-content:space-between;gap:10px;align-items:center">
                <b style="font-size:12.5px">Tiket #<?= (int) $t['id_tiket'] ?> · <?= e($t['nomor_kamar']) ?></b>
                <span class="<?= $kelas ?>"><?= e($t['status_tiket']) ?></span>
              </div>
              <div style="font-size:12px;margin-top:3px"><?= e($t['isi_keluhan']) ?></div>
              <div class="muted" style="font-size:11px;margin-top:4px">
                <?= tanggal($t['tanggal_dibuat']) ?>
                <?= $t['tanggal_selesai'] ? ' · selesai ' . tanggal($t['tanggal_selesai']) : '' ?>
                <?= $t['nama_pengurus'] ? ' · ' . e($t['nama_pengurus']) : '' ?>
              </div>
              <?php if ($t['status_tiket'] === 'Baru'): ?>
                <form method="post" action="/penghuni/keluhan.php" style="margin-top:8px"
                      onsubmit="return confirm('Batalkan tiket ini?')">
                  <?= csrf_field() ?>
                  <input type="hidden" name="aksi" value="hapus">
                  <input type="hidden" name="id" value="<?= (int) $t['id_tiket'] ?>">
                  <button class="btn danger sm" type="submit">Batalkan</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php
});
