<?php
session_start();

// SUNTIKAN IDENTITAS PALSU MASTER
$_SESSION['user_login'] = "Hakim Master";
$_SESSION['admin_login'] = "Admin Master";

// TENDANG LANGSUNG KE BERANDA MASING-MASING
header("Location: index.php");
exit();
?>