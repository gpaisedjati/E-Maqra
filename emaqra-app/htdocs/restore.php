<?php
include "koneksi.php";

$table_name = "coba";
$backup_file  = "F:/tabel.sql";

$sql = "LOAD DATA INFILE '$backup_file' INTO TABLE $table_name";

$query_mysql = _eq_query($koneksi, $sql) or die(_eq_error($koneksi));

if(!$query_mysql)
{
  die('Gagal Backup: ' . _eq_error($koneksi));
}
echo "Restore Berhasil\n";
?>