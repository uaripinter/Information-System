<?php
$page_title = "Laporan";
require_once 'includes/header.php';
require_once 'config/database.php';

if ($_SESSION['role'] != 'bendahara') { header("Location: index.php"); exit; }

// Hitung total
$total_pengeluaran = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT SUM(harga) as total FROM pengeluaran"))['total'] ?? 0;
$total_transaksi_ditagih = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(DISTINCT id_pengeluaran) as total FROM tagihan"))['total'] ?? 0;
$total_lunas = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT SUM(jumlah_tagihan) as total FROM tagihan WHERE status_tagihan='Lunas'"))['total'] ?? 0;
?>

<div class="cards">
    <div class="card">
        <h3>Total Pengeluaran</h3>
        <div class="value">Rp <?= number_format($total_pengeluaran, 0, ',', '.') ?></div>
    </div>
    <div class="card">
        <h3>Pengeluaran yang Sudah Ditagihkan</h3>
        <div class="value"><?= $total_transaksi_ditagih ?> kali</div>
    </div>
    <div class="card">
        <h3>Sudah Dibayar (Lunas)</h3>
        <div class="value" style="color: #16A34A;">Rp <?= number_format($total_lunas, 0, ',', '.') ?></div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
