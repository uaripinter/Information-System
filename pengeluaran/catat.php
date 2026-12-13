<?php
$page_title = "Catat Pengeluaran";
require_once '../config/database.php';

// Cek session dan role
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'bendahara') {
    header("Location: ../index.php"); exit;
}

require_once '../includes/header.php';

$pesan = "";

// ==========================================
// PROSES SIMPAN DATA (FORM INPUT)
// ==========================================
if (isset($_POST['simpan'])) {
    $nama_barang = mysqli_real_escape_string($koneksi, $_POST['nama_barang']);
    $harga       = (int) $_POST['harga'];
    $tanggal     = $_POST['tanggal'];
    $pembayar    = $_POST['id_penghuni_pembayar'];

    // Validasi
    if (empty($nama_barang) || $harga <= 0 || empty($tanggal) || empty($pembayar)) {
        $pesan = "<div style='color:red; margin-bottom:10px; background:#FEE2E2; padding:10px; border-radius:5px;'>Data tidak lengkap! Harga harus lebih dari 0.</div>";
    } else {
        // 1. Simpan ke tabel pengeluaran
        $query = "INSERT INTO pengeluaran (nama_barang, harga, tanggal, id_penghuni_pembayar) 
                  VALUES ('$nama_barang', '$harga', '$tanggal', '$pembayar')";
        mysqli_query($koneksi, $query);
        $id_pengeluaran = mysqli_insert_id($koneksi);

        // 2. Hitung total penghuni aktif
        $q_penghuni = mysqli_query($koneksi, "SELECT id_penghuni FROM penghuni WHERE status_aktif = TRUE");
        $total_penghuni = mysqli_num_rows($q_penghuni);
        
        // 3. Bagi rata (BR-01)
        $tagihan_per_orang = $harga / $total_penghuni;

        // 4. Generate Tagihan
        while ($row = mysqli_fetch_assoc($q_penghuni)) {
            $id_penghuni = $row['id_penghuni'];
            $insert_tagihan = "INSERT INTO tagihan (id_penghuni, id_pengeluaran, jumlah_tagihan, status_tagihan) 
                               VALUES ('$id_penghuni', '$id_pengeluaran', '$tagihan_per_orang', 'Belum')";
            mysqli_query($koneksi, $insert_tagihan);
        }
        $pesan = "<div style='color:green; margin-bottom:10px; background:#DCFCE7; padding:10px; border-radius:5px;'>Pengeluaran berhasil dicatat & tagihan otomatis terbuat!</div>";
    }
}

// Ambil data penghuni untuk dropdown form
$q_p = mysqli_query($koneksi, "SELECT id_penghuni, nama FROM penghuni WHERE status_aktif = TRUE");
?>

<!-- ========================================== -->
<!-- 1. FORM CATAT PENGELUARAN (Integrasi Master) -->
<!-- ========================================== -->
<?= $pesan ?>

<div class="panel" style="max-width: 800px;">
    <h2>Form Catat Pengeluaran</h2>
    <form method="POST">
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
            <div class="field">
                <label>Nama Barang / Kebutuhan *</label>
                <input type="text" name="nama_barang" placeholder="cth: Token Listrik">
            </div>
            <div class="field">
                <label>Harga (Rp) *</label>
                <input type="number" name="harga" placeholder="cth: 200000">
            </div>
            <div class="field">
                <label>Tanggal *</label>
                <input type="date" name="tanggal" value="<?= date('Y-m-d') ?>">
            </div>
            <div class="field">
                <label>Pembayar (Pilih dari Master Penghuni) *</label>
                <select name="id_penghuni_pembayar">
                    <option value="">-- Pilih Pembayar --</option>
                    <?php while($p = mysqli_fetch_assoc($q_p)): ?>
                        <option value="<?= $p['id_penghuni'] ?>"><?= $p['nama'] ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
        </div>
        <button type="submit" name="simpan" class="btn btn-primary" style="margin-top: 10px;">Simpan Pengeluaran</button>
    </form>
</div>

<!-- ========================================== -->
<!-- 2. TABEL DAFTAR PENGELUARAN & FILTER       -->
<!-- ========================================== -->
<div class="panel">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h2>Daftar Pengeluaran</h2>
        
        <!-- FITUR FILTER (Modul 8) -->
        <form method="GET" style="display: flex; gap: 10px; align-items: center;">
            <label style="font-size: 14px; font-weight: bold;">Filter Bulan:</label>
            <input type="month" name="filter_bulan" value="<?= isset($_GET['filter_bulan']) ? $_GET['filter_bulan'] : '' ?>" style="padding: 5px; border-radius: 5px; border: 1px solid #ccc;">
            <button type="submit" class="btn btn-primary" style="padding: 6px 12px; font-size: 13px;">Cari</button>
            <a href="catat.php" class="btn" style="padding: 6px 12px; font-size: 13px; background: #eee; text-decoration: none; color: black; border-radius: 5px;">Reset</a>
        </form>
    </div>

    <table>
        <tr>
            <th>No</th>
            <th>Nama Barang</th>
            <th>Harga</th>
            <th>Tanggal</th>
            <th>Aksi</th>
        </tr>
        <?php 
        $no = 1; 
        // Logika Filter
        $filter = isset($_GET['filter_bulan']) ? $_GET['filter_bulan'] : '';
        if ($filter) {
            $q_list = mysqli_query($koneksi, "SELECT * FROM pengeluaran WHERE tanggal LIKE '$filter%' ORDER BY tanggal DESC");
        } else {
            $q_list = mysqli_query($koneksi, "SELECT * FROM pengeluaran ORDER BY tanggal DESC");
        }
        
        // Cek jika data kosong
        if (mysqli_num_rows($q_list) == 0) {
            echo "<tr><td colspan='5' style='text-align:center;'>Tidak ada data pengeluaran pada periode ini.</td></tr>";
        }

        while($r = mysqli_fetch_assoc($q_list)): 
        ?>
        <tr>
            <td><?= $no++ ?></td>
            <td><?= $r['nama_barang'] ?></td>
            <td>Rp <?= number_format($r['harga'],0,',','.') ?></td>
            <td><?= $r['tanggal'] ?></td>
            <td>
                <a href="edit.php?id=<?= $r['id_pengeluaran'] ?>" class="btn btn-warning" style="padding: 6px 12px; font-size: 13px; text-decoration: none; color: white; background: #ffc107; border-radius: 5px;">Edit</a>
                <a href="delete.php?id=<?= $r['id_pengeluaran'] ?>" class="btn btn-danger" style="padding: 6px 12px; font-size: 13px; text-decoration: none; color: white; background: #dc3545; border-radius: 5px;" onclick="return confirm('Apakah Anda yakin ingin menghapus pengeluaran ini?')">Hapus</a>
            </td>
        </tr>
        <?php endwhile; ?>
    </table>
</div>

<?php require_once '../includes/footer.php'; ?>