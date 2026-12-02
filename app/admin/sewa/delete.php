<?php
declare(strict_types=1);
require_once __DIR__ . '/../../lib/bootstrap.php';

wajib_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/admin/sewa/index.php');
}
csrf_check();

$id = (int) post('id');
if ($id <= 0) {
    flash('err', 'Transaksi tidak disebutkan.');
    redirect('/admin/sewa/index.php');
}

try {
    // FK pada TIKET_KELUHAN memakai RESTRICT, jadi tiket yang masih menunjuk
    // transaksi ini akan menggagalkan penghapusan. Pesannya diteruskan apa adanya.
    $stmt = db()->prepare('DELETE FROM TRANSAKSI_SEWA WHERE ID_Penyewaan = :id');
    $stmt->execute(['id' => $id]);

    if ($stmt->rowCount() === 0) {
        flash('err', 'Transaksi #' . $id . ' tidak ditemukan.');
    } else {
        flash('ok', 'Transaksi #' . $id . ' dihapus.');
    }
} catch (PDOException $e) {
    flash('err', pesan_db_error($e));
}

redirect('/admin/sewa/index.php');
