<?php
// pengeluaran/edit.php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'bendahara') {
    header("Location: ../index.php"); exit;
}

$id = (int) ($_GET['id'] ?? 0);
$data = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM pengeluaran WHERE id_pengeluaran = $id"));
if (!$data) { header("Location: catat.php"); exit; }

$pesan = "";

if (isset($_POST['update'])) {
    $nama_barang = mysqli_real_escape_string($koneksi, $_POST['nama_barang']);
    $harga       = (int) $_POST['harga'];
    $tanggal     = $_POST['tanggal'];
    $pembayar    = (int) $_POST['id_penghuni_pembayar'];

    // Tampilkan kembali isian terakhir jika ada error
    $data['nama_barang'] = $_POST['nama_barang'];
    $data['harga'] = $harga;
    $data['tanggal'] = $tanggal;
    $data['id_penghuni_pembayar'] = $pembayar;

    if (empty($nama_barang) || $harga <= 0 || empty($tanggal) || empty($pembayar)) {
        $pesan = "Data tidak lengkap! Harga harus lebih dari 0.";
    } else {
        $harga_lama = (int) mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT harga FROM pengeluaran WHERE id_pengeluaran = $id"))['harga'];
        $harga_berubah = ($harga != $harga_lama);

        $sudah_bayar = mysqli_num_rows(mysqli_query($koneksi,
            "SELECT 1 FROM tagihan WHERE id_pengeluaran = $id AND status_tagihan != 'Belum' LIMIT 1")) > 0;

        if ($harga_berubah && $sudah_bayar) {
            $pesan = "Harga tidak bisa diubah karena sudah ada tagihan yang dibayar.";
        } else {
            mysqli_query($koneksi, "UPDATE pengeluaran SET nama_barang='$nama_barang', harga='$harga',
                                    tanggal='$tanggal', id_penghuni_pembayar='$pembayar'
                                    WHERE id_pengeluaran = $id");

            // Hitung ulang tagihan jika harga berubah
            if ($harga_berubah) {
                $jml = mysqli_num_rows(mysqli_query($koneksi, "SELECT id_tagihan FROM tagihan WHERE id_pengeluaran = $id"));
                if ($jml > 0) {
                    $per_orang = $harga / $jml;
                    mysqli_query($koneksi, "UPDATE tagihan SET jumlah_tagihan = '$per_orang' WHERE id_pengeluaran = $id");
                }
            }
            header("Location: catat.php");
            exit;
        }
    }
}

$page_title = "Edit Pengeluaran";
require_once '../includes/header.php';
$q_p = mysqli_query($koneksi, "SELECT id_penghuni, nama FROM penghuni WHERE status_aktif = TRUE");
?>

<?php if ($pesan): ?>
    <div style="color:red; margin-bottom:10px; background:#FEE2E2; padding:10px; border-radius:5px;"><?= $pesan ?></div>
<?php endif; ?>

<div class="panel" style="max-width: 800px;">
    <h2>Edit Pengeluaran</h2>
    <form method="POST">
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
            <div class="field">
                <label>Nama Barang / Kebutuhan *</label>
                <input type="text" name="nama_barang" value="<?= htmlspecialchars($data['nama_barang']) ?>">
            </div>
            <div class="field">
                <label>Harga (Rp) *</label>
                <input type="number" name="harga" value="<?= (int) $data['harga'] ?>">
            </div>
            <div class="field">
                <label>Tanggal *</label>
                <input type="date" name="tanggal" value="<?= $data['tanggal'] ?>">
            </div>
            <div class="field">
                <label>Pembayar *</label>
                <select name="id_penghuni_pembayar">
                    <?php while($p = mysqli_fetch_assoc($q_p)): ?>
                        <option value="<?= $p['id_penghuni'] ?>" <?= $p['id_penghuni'] == $data['id_penghuni_pembayar'] ? 'selected' : '' ?>>
                            <?= $p['nama'] ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
        </div>
        <button type="submit" name="update" class="btn btn-primary" style="margin-top: 10px;">Simpan Perubahan</button>
        <a href="catat.php" style="margin-left: 10px;">Batal</a>
    </form>
</div>

<?php require_once '../includes/footer.php'; ?>