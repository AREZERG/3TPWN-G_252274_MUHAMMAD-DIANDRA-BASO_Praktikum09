<?php

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $koneksi = mysqli_connect(
        "localhost",
        "root",
        "",
        "perpusmini"
    );

    mysqli_set_charset($koneksi, "utf8mb4");

} catch (mysqli_sql_exception $e) {
    error_log("Koneksi gagal: " . $e->getMessage());

    http_response_code(503);
    exit("Layanan basis data sedang tidak tersedia.");
}

?>