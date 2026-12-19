<?php

session_start();

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

// Periksa apakah pengguna sudah login
if (!isset($_SESSION["id"])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . "/koneksi.php";

// Periksa versi session
$stmt = mysqli_prepare(
    $koneksi,
    "SELECT versi_session
     FROM pengguna
     WHERE id = ?"
);

mysqli_stmt_bind_param(
    $stmt,
    "i",
    $_SESSION["id"]
);

mysqli_stmt_execute($stmt);

$data = mysqli_fetch_assoc(
    mysqli_stmt_get_result($stmt)
);

mysqli_stmt_close($stmt);

// Jika versi session tidak cocok, keluarkan pengguna
if (
    !$data ||
    (int) $data["versi_session"] !==
    (int) ($_SESSION["versi_session"] ?? 0)
) {
    $_SESSION = [];

    session_destroy();

    header("Location: login.php");
    exit;
}

// Fungsi pemeriksaan peran
function butuhPeran(string $peran): void
{
    if (($_SESSION["peran"] ?? "") !== $peran) {
        http_response_code(403);
        exit("Halaman ini hanya untuk " . htmlspecialchars($peran) . ".");
    }
}