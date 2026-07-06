<?php

include "koneksi.php";
/*
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */
$index = $_GET['kategori'];
//echo 'index'.$index;
$pecah = explode("_",$index);
$idkat = $pecah[1];

$cek = false;
while ($cek == false) {
    $querypaket = _eq_query($koneksi, "SELECT * FROM paket WHERE id_kategori = $idkat ORDER BY id") or die(_eq_error($koneksi));
    $ceksoal = _eq_query($koneksi, "SELECT * FROM penjurianpaket WHERE id_kategori = $idkat ORDER BY id") or die(_eq_error($koneksi));
    $jumlahsoal = _eq_num_rows($querypaket);
    $jumlahriwayatsoal = _eq_num_rows($ceksoal);
    if ($jumlahsoal > $jumlahriwayatsoal) {
        $i = 1;
        $random = rand(1, $jumlahsoal);
        $paket = 0;
        while ($data = _eq_fetch_array($querypaket)) {
            if ($i == $random) {
                $paket = $data['id'];
                echo $paket;
                $kategori = $data['indexkategori'];
                $ceksoal = _eq_query($koneksi, "SELECT * FROM penjurianpaket WHERE id_paket = $paket") or die(_eq_error($koneksi));
                $soaldidb = _eq_num_rows($ceksoal);
                if ($soaldidb == 0) {
                    $acakpaket = _eq_query($koneksi, "INSERT INTO penjurianpaket VALUES('', $paket ,'$kategori', '$idkat')") or die(_eq_error($koneksi));
                    $cek = true;
                }
            }
            $i++;
        }
    } else {
        $cek = true;
        $querypaket = false;
    }
}
if ($querypaket) {
    header('location: tafsir.php?note=1&paket=' . $paket.'&pilihan='.$index);
} else {
    header('location: tafsir.php?note=12&pilihan='.$index);
}





    