<?php
// pengeluaran/delete.php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'bendahara') {
    header("Location: ../index.php"); exit;
}

$id = (int) ($_GET['id'] ?? 0);

// Tolak jika sudah ada tagihan yang dibayar (Sebagian/Lunas)
$cek = mysqli_query($koneksi, "SELECT 1 FROM tagihan WHERE id_pengeluaran = $id AND status_tagihan != 'Belum' LIMIT 1");
if (mysqli_num_rows($cek) > 0) {
    echo "<script>alert('Gagal dihapus! Pengeluaran ini sudah memiliki tagihan yang dibayar.'); window.location='catat.php';</script>";
    exit;
}

// Hapus tagihan dulu (foreign key), baru pengeluarannya
mysqli_query($koneksi, "DELETE FROM tagihan WHERE id_pengeluaran = $id");
mysqli_query($koneksi, "DELETE FROM pengeluaran WHERE id_pengeluaran = $id");

header("Location: catat.php");
exit;