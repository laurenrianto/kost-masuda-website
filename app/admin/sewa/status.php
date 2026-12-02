<?php
declare(strict_types=1);
require_once __DIR__ . '/../../lib/bootstrap.php';

wajib_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/admin/sewa/index.php');
}
csrf_check();

$id   = (int) post('id');
$aksi = post('aksi');

$peta = [
    'setujui' => ['dari' => 'Dibooking', 'ke' => 'Aktif',     'pesan' => 'Pengajuan disetujui. Kamar sekarang berstatus Disewa.'],
    'tolak'   => ['dari' => 'Dibooking', 'ke' => 'Dibatalkan', 'pesan' => 'Pengajuan dibatalkan. Kamar kembali tersedia.'],
    'selesai' => ['dari' => 'Aktif',     'ke' => 'Selesai',    'pesan' => 'Sewa ditandai selesai. Kamar kembali tersedia.'],
];

if ($id <= 0 || !isset($peta[$aksi])) {
    flash('err', 'Permintaan tidak dikenal.');
    redirect('/admin/sewa/index.php');
}

$aturan = $peta[$aksi];

try {
    $stmt = db()->prepare(
        'UPDATE TRANSAKSI_SEWA SET Status_Sewa = :ke
          WHERE ID_Penyewaan = :id AND Status_Sewa = :dari'
    );
    $stmt->execute(['ke' => $aturan['ke'], 'id' => $id, 'dari' => $aturan['dari']]);

    if ($stmt->rowCount() === 0) {
        flash('err', 'Transaksi #' . $id . ' tidak berstatus ' . $aturan['dari'] . ', jadi tidak bisa diproses.');
    } else {
        flash('ok', $aturan['pesan']);
    }
} catch (PDOException $e) {
    flash('err', pesan_db_error($e));
}

redirect('/admin/sewa/index.php');
