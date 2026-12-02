<?php
declare(strict_types=1);
require_once __DIR__ . '/../../lib/bootstrap.php';

wajib_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/admin/gedung/index.php');
}
csrf_check();

$id = post('id');
if ($id === '') {
    flash('err', 'ID gedung tidak disebutkan.');
    redirect('/admin/gedung/index.php');
}

try {
    $stmt = db()->prepare('DELETE FROM GEDUNG WHERE ID_Gedung = :id');
    $stmt->execute(['id' => $id]);

    if ($stmt->rowCount() === 0) {
        flash('err', 'Gedung ' . $id . ' tidak ditemukan.');
    } else {
        flash('ok', 'Gedung ' . $id . ' dihapus.');
    }
} catch (PDOException $e) {
    // ON DELETE RESTRICT akan menolak bila masih ada kamar di gedung ini
    flash('err', pesan_db_error($e));
}

redirect('/admin/gedung/index.php');
