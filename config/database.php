$host = getenv('DB_HOST') ?: 'localhost';
$user = getenv('DB_USERNAME') ?: 'root';
$pass = getenv('DB_PASSWORD') ?: '';
$db   = getenv('DB_NAME') ?: 'kontrakan_keuangan';
$port = (int) (getenv('DB_PORT') ?: 3306);

$koneksi = mysqli_init();

if (getenv('DB_HOST')) {
    // Server Wasmer: pakai TLS tanpa verifikasi sertifikat
    mysqli_real_connect($koneksi, $host, $user, $pass, $db, $port, null,
        MYSQLI_CLIENT_SSL | MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT);
} else {
    // Lokal (Laragon)
    mysqli_real_connect($koneksi, $host, $user, $pass, $db, $port);
}

if (mysqli_connect_errno()) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}
?>
