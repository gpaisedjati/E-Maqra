<?php

//get value from page

$kategori = $_POST['kategori'];
//Conect with the database
require_once '../koneksi.php';

$query_mysql = _eq_query($koneksi, "SELECT * FROM daftarsurah WHERE kategori = '$kategori' ORDER BY nosurat") or die(_eq_error($koneksi));
$msg = '';
if (_eq_num_rows($query_mysql) == 0) {
    $msg .= "<option value=''>Tidak Ada Surah</option>";
} else {
    while ($data = _eq_fetch_array($query_mysql)) {
        $msg .= "<option value='" . $data['nosurat'] . "'>" . $data['nosurat'] .". ". $data['nama'] . "</option>";
    }
}
echo $msg;
?>