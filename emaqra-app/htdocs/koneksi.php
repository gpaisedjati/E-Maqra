<?php
require_once __DIR__ . '/mysqli_shim.php';

$host = "localhost";
$user = "root";
$pass = "";
$db   = "emaqra";

$koneksi   = _eq_connect($host, $user, $pass, $db);
$dbconnect = new _EqMysqli($host, $user, $pass, $db);

if (!$koneksi) {
    die("Gagal Terhubung ke Database. Pastikan setup_db.py sudah dijalankan.");
}
