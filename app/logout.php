<?php
declare(strict_types=1);
require_once __DIR__ . '/lib/bootstrap.php';

logout();
flash('ok', 'Kamu sudah keluar.');
redirect('/index.php');
