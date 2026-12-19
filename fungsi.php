<?php
const NAMA_APLIKASI = "Perpus Mini";

function labelStok(int $stok): string
{
    if ($stok === 0) {
        return "Habis";
    }

    if ($stok <= 2) {
        return "Menipis";
    }

    return "Tersedia";
}

function labelTahun(int $tahun): string
{
    $dekade = intdiv($tahun, 10) * 10;
    return $dekade . "-an";
}

function cariBuku(array $daftar, string $kata): array
{
    $kata = strtolower(trim($kata));

    if ($kata === "") {
        return $daftar;
    }

    return array_filter($daftar, function (array $b) use ($kata): bool {
        $judul = strtolower($b["judul"]);
        $penulis = strtolower($b["penulis"]);

        return str_contains($judul, $kata) || str_contains($penulis, $kata);
    });
}

function tanggalServer(): string
{
    date_default_timezone_set("Asia/Makassar");
    return date("d-m-Y");
}


function ambilKategori(mysqli $koneksi): array
{
    $hasil = mysqli_query(
        $koneksi,
        "SELECT id, nama FROM kategori ORDER BY nama"
    );

    $daftar = [];

    while ($baris = mysqli_fetch_assoc($hasil)) {
        $daftar[$baris["id"]] = $baris["nama"];
    }

    return $daftar;
}

function ambilBuku(mysqli $koneksi, int $kategoriId = 0, string $kunci = "", string $urut = "judul"): array
{
    $pola = "%" . $kunci . "%";

    $daftarUrut = [
    "judul" => "b.judul ASC",
    "tahun" => "b.tahun DESC",
    "stok" => "b.stok ASC"
    ];

    $urutan = $daftarUrut[$urut] ?? $daftarUrut["judul"];

    $sql = "SELECT b.id, b.judul, b.penulis,
                   b.tahun, b.stok, b.rak, k.nama AS kategori
            FROM buku b
            JOIN kategori k ON k.id = b.kategori_id
            WHERE (? = 0 OR b.kategori_id = ?)
              AND (b.judul LIKE ? OR b.penulis LIKE ?)
            ORDER BY $urutan";

    $stmt = mysqli_prepare($koneksi, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        "iiss",
        $kategoriId,
        $kategoriId,
        $pola,
        $pola
    );

    mysqli_stmt_execute($stmt);

    $hasil = mysqli_stmt_get_result($stmt);
    $daftar = [];

    while ($baris = mysqli_fetch_assoc($hasil)) {
        $daftar[] = $baris;
    }

    mysqli_stmt_close($stmt);

    return $daftar;
}

function ambilRingkasan(mysqli $koneksi): array
{
    $hasil = mysqli_query(
        $koneksi,
        "SELECT COUNT(*) AS judul,
                COALESCE(SUM(stok), 0) AS stok
         FROM buku"
    );

    return mysqli_fetch_assoc($hasil);
}

function ambilJumlahBukuPerKategori(mysqli $koneksi): array
{
    $sql = "SELECT k.id, k.nama, COUNT(b.id) AS jumlah_buku
            FROM kategori k
            LEFT JOIN buku b ON b.kategori_id = k.id
            GROUP BY k.id, k.nama
            ORDER BY k.nama";

    $hasil = mysqli_query($koneksi, $sql);

    $daftar = [];

    while ($baris = mysqli_fetch_assoc($hasil)) {
        $daftar[] = $baris;
    }

    return $daftar;
}

// Membuat token CSRF
function tokenCsrf(): string
{
    if (!isset($_SESSION["token"])) {
        $_SESSION["token"] = bin2hex(random_bytes(32));
    }

    return $_SESSION["token"];
}

// Memeriksa keabsahan token CSRF
function tokenSah(): bool
{
    $token = $_POST["token"] ?? "";

    return isset($_SESSION["token"])
        && is_string($token)
        && hash_equals($_SESSION["token"], $token);
}

// Mengambil satu data buku berdasarkan ID
function ambilBukuSatu(mysqli $koneksi, int $id)
{
    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT id, judul, penulis, kategori_id, tahun, stok, rak
         FROM buku
         WHERE id = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $buku = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    return $buku ?: false;
}

function catatLog(
    mysqli $koneksi,
    string $aksi,
    string $keterangan
): void {

    $id = (int) ($_SESSION["id"] ?? 0);

    $stmt = mysqli_prepare(
        $koneksi,
        "INSERT INTO log_aktivitas
        (pengguna_id, aksi, keterangan)
        VALUES (?, ?, ?)"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "iss",
        $id,
        $aksi,
        $keterangan
    );

    mysqli_stmt_execute($stmt);
}


function ambilLog(
    mysqli $koneksi,
    int $batas = 20
): array {

    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT
            l.aksi,
            l.keterangan,
            l.waktu,
            COALESCE(p.nama, l.username_dicoba, '-') AS nama
        FROM log_aktivitas l
        LEFT JOIN pengguna p ON p.id = l.pengguna_id
        ORDER BY l.id DESC
        LIMIT ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $batas);
    mysqli_stmt_execute($stmt);

    $hasil = mysqli_stmt_get_result($stmt);

    $daftar = [];

    while ($baris = mysqli_fetch_assoc($hasil)) {
        $daftar[] = $baris;
    }

    return $daftar;
}

function catatLoginGagal(
    mysqli $koneksi,
    string $username
): void {

    $aksi = "login_gagal";
    $keterangan = "Percobaan login gagal";

    $stmt = mysqli_prepare(
        $koneksi,
        "INSERT INTO log_aktivitas
        (pengguna_id, aksi, keterangan, username_dicoba)
        VALUES (NULL, ?, ?, ?)"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "sss",
        $aksi,
        $keterangan,
        $username
    );

    mysqli_stmt_execute($stmt);
}