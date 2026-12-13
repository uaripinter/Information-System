<?php
require_once '../config/database.php';
session_start();

if ($_SESSION['role'] != 'bendahara') { header("Location: ../index.php"); exit; }

$id = $_GET['id'];

// CEK FOREIGN KEY: Apakah penghuni punya tagihan?
$cek_tagihan = mysqli_query($koneksi, "SELECT * FROM tagihan WHERE id_penghuni = '$id'");
if (mysqli_num_rows($cek_tagihan) > 0) {
    // Jika ada tagihan, tolak hapus
    echo "<script>alert('GAGAL: Penghuni ini sudah memiliki riwayat tagihan dan tidak boleh dihapus. Silakan ubah status menjadi Tidak Aktif.'); window.location='index.php';</script>";
} else {
    // Jika tidak ada tagihan, hapus
    mysqli_query($koneksi, "DELETE FROM penghuni WHERE id_penghuni = '$id'");
    echo "<script>alert('Data penghuni berhasil dihapus.'); window.location='index.php';</script>";
}
?>