<?php

require __DIR__ . "/auth.php";
butuhPeran("admin");
require __DIR__ . "/koneksi.php";
require __DIR__ . "/fungsi.php";

// Pastikan permintaan menggunakan POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php");
    exit;
}

// Periksa token CSRF
if (!tokenSah()) {
    header("Location: index.php?status=token");
    exit;
}

// Ambil ID buku
$id = (int) ($_POST["id"] ?? 0);

if ($id <= 0) {
    header("Location: index.php?status=tidak-ada");
    exit;
}

// Hapus data buku
$stmt = mysqli_prepare(
    $koneksi,
    "DELETE FROM buku WHERE id = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$terhapus = mysqli_stmt_affected_rows($stmt);
catatLog(
    $koneksi,
    "tambah",
    "Buku: " . $sisipan["judul"]
);

mysqli_stmt_close($stmt);

if ($terhapus === 0) {
    header("Location: index.php?status=tidak-ada");
    exit;
}

// Kembali ke katalog
header("Location: index.php?status=hapus");
exit;