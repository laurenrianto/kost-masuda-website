<?php
declare(strict_types=1);

/**
 * tools/seed_password.php
 *
 * Mengisi kolom Password_Hash pada PENGURUS dan CLIENT.
 * Jalankan dari terminal, bukan lewat browser.
 *
 *   php tools/seed_password.php
 *   php tools/seed_password.php sandiBaru123
 *   php tools/seed_password.php sandiBaru123 STF003 CLN001
 *
 * Tanpa argumen: semua akun memakai kata sandi "kostmasuda".
 */

require_once __DIR__ . '/../app/config/db.php';

$sandi = $argv[1] ?? 'kostmasuda';
if (strlen($sandi) < 8) {
    fwrite(STDERR, "Kata sandi minimal 8 karakter.\n");
    exit(1);
}

$hanya = array_slice($argv, 2);
$hash  = password_hash($sandi, PASSWORD_DEFAULT);
$pdo   = db();

$jumlah = 0;

foreach ([['PENGURUS', 'ID_Pengurus'], ['CLIENT', 'ID_Client']] as [$tabel, $pk]) {
    if ($hanya) {
        $in = implode(',', array_fill(0, count($hanya), '?'));
        $sql = "UPDATE $tabel SET Password_Hash = ? WHERE $pk IN ($in)";
        $par = array_merge([$hash], $hanya);
    } else {
        $sql = "UPDATE $tabel SET Password_Hash = ?";
        $par = [$hash];
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($par);
    $jumlah += $stmt->rowCount();

    printf("%-10s %d akun diperbarui\n", $tabel, $stmt->rowCount());
}

echo "\nKata sandi dipakai: $sandi\n";
echo "Total $jumlah akun siap login.\n\n";

echo "Akun pengurus:\n";
foreach ($pdo->query('SELECT ID_Pengurus, Nama_Pengurus, Jenis_Pengurus FROM PENGURUS ORDER BY ID_Pengurus') as $r) {
    printf("  %-8s %-22s %s\n", $r['id_pengurus'], $r['nama_pengurus'], $r['jenis_pengurus']);
}

echo "\nAkun penghuni:\n";
foreach ($pdo->query('SELECT ID_Client, Nama_Client FROM CLIENT ORDER BY ID_Client') as $r) {
    printf("  %-8s %s\n", $r['id_client'], $r['nama_client']);
}
