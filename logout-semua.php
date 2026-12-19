<?php

require __DIR__ . "/auth.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Metode tidak diizinkan.");
}

// Tambahkan pemeriksaan token CSRF
// sesuai fungsi tokenCsrf() project.

$id = (int) $_SESSION["id"];

$stmt = mysqli_prepare(
    $koneksi,
    "UPDATE pengguna
     SET semua_sesi_logout = NOW(),
         versi_session = versi_session + 1
     WHERE id = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$_SESSION = [];

session_destroy();

header("Location: login.php");
exit;