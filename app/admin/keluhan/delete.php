<?php
declare(strict_types=1);
require_once __DIR__ . '/../../lib/bootstrap.php';

wajib_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/admin/keluhan/index.php');
}
csrf_check();

$id = (int) post('id');
if ($id <= 0) {
    flash('err', 'Tiket tidak disebutkan.');
    redirect('/admin/keluhan/index.php');
}

try {
    $stmt = db()->prepare('DELETE FROM TIKET_KELUHAN WHERE ID_Tiket = :id');
    $stmt->execute(['id' => $id]);

    if ($stmt->rowCount() === 0) {
        flash('err', 'Tiket #' . $id . ' tidak ditemukan.');
    } else {
        flash('ok', 'Tiket #' . $id . ' dihapus.');
    }
} catch (PDOException $e) {
    flash('err', pesan_db_error($e));
}

redirect('/admin/keluhan/index.php');
