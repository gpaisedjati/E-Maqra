<?php

//get value from page

$surah = $_POST['surah'];
$kategori = $_POST['kategori'];
//Conect with the database
require_once '../koneksi.php';

$query_mysql = _eq_query($koneksi, "SELECT * FROM daftarsurah WHERE ($kategori) and nosurat = '$surah'") or die(_eq_error($koneksi));
$msg = '';
if (_eq_num_rows($query_mysql) == 0) {
    $msg .= "<option value=''>Tidak Ada Ayat</option>";
} else {
    while ($data = _eq_fetch_array($query_mysql)) {
        for ($a = $data['awal']; $a <= $data['akhir']; $a++) {
            $msg .= "<option value='" . $a . "'>" . $a . "</option>";
        }
    }
}
echo $msg;
?>