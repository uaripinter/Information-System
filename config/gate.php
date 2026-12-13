<?php
// config/gate.php
// Gerbang password sementara. Aktif hanya jika GATE_USER dan GATE_PASS diisi di Wasmer.
$gate_user = getenv('GATE_USER');
$gate_pass = getenv('GATE_PASS');

if ($gate_user && $gate_pass) {
    $u = $_SERVER['PHP_AUTH_USER'] ?? '';
    $p = $_SERVER['PHP_AUTH_PW'] ?? '';

    // Cadangan jika server tidak mengisi PHP_AUTH_*
    if ($u === '' && !empty($_SERVER['HTTP_AUTHORIZATION'])) {
        if (stripos($_SERVER['HTTP_AUTHORIZATION'], 'Basic ') === 0) {
            $decoded = base64_decode(substr($_SERVER['HTTP_AUTHORIZATION'], 6));
            if ($decoded !== false && strpos($decoded, ':') !== false) {
                list($u, $p) = explode(':', $decoded, 2);
            }
        }
    }

    if (!hash_equals($gate_user, $u) || !hash_equals($gate_pass, $p)) {
        header('WWW-Authenticate: Basic realm="Akses Terbatas"');
        header('HTTP/1.1 401 Unauthorized');
        echo 'Akses ditolak.';
        exit;
    }
}
