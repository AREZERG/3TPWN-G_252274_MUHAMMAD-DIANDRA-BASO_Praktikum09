<?php
require __DIR__ . "/auth.php";
butuhPeran("admin");
require __DIR__ . "/koneksi.php";
require __DIR__ . "/fungsi.php";

$judulHalaman = "Ubah Buku";
$errors = [];
$kategori = ambilKategori($koneksi);

$id = (int) ($_GET["id"] ?? $_POST["id"] ?? 0);

$buku = $id > 0 ? ambilBukuSatu($koneksi, $id) : false;

if ($buku === false) {
    header("Location: index.php?status=tidak-ada");
    exit;
}

$isian = [
    "judul" => $buku["judul"],
    "penulis" => $buku["penulis"],
    "kategori_id" => (int) $buku["kategori_id"],
    "tahun" => (int) $buku["tahun"],
    "stok" => (int) $buku["stok"],
    "rak" => $buku["rak"]
];

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!tokenSah()) {
        header("Location: index.php?status=token");
        exit;
    }

    $isian = [
        "judul" => trim($_POST["judul"] ?? ""),
        "penulis" => trim($_POST["penulis"] ?? ""),
        "kategori_id" => (int) ($_POST["kategori_id"] ?? 0),
        "tahun" => (int) ($_POST["tahun"] ?? 0),
        "stok" => (int) ($_POST["stok"] ?? 0),
        "rak" => trim($_POST["rak"] ?? "")
    ];

    if ($isian["judul"] === "") {
        $errors[] = "Judul wajib diisi.";
    }

    if ($isian["penulis"] === "") {
        $errors[] = "Penulis wajib diisi.";
    }

    if (!isset($kategori[$isian["kategori_id"]])) {
        $errors[] = "Kategori belum dipilih.";
    }

    if ($isian["tahun"] < 1900 || $isian["tahun"] > 2026) {
        $errors[] = "Tahun harus antara 1900 dan 2026.";
    }

    if ($isian["stok"] < 0) {
        $errors[] = "Stok tidak boleh negatif.";
    }

    if ($isian["rak"] === "") {
        $errors[] = "Rak wajib diisi.";
    }

    if ($errors === []) {

        $stmt = mysqli_prepare(
            $koneksi,
            "UPDATE buku
             SET judul = ?,
                 penulis = ?,
                 kategori_id = ?,
                 tahun = ?,
                 stok = ?,
                 rak = ?
             WHERE id = ?"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "ssiiisi",
            $isian["judul"],
            $isian["penulis"],
            $isian["kategori_id"],
            $isian["tahun"],
            $isian["stok"],
            $isian["rak"],
            $id
        );

        mysqli_stmt_execute($stmt);
        catatLog(
            $koneksi,   
            "tambah",
            "Buku: " . $sisipan["judul"]
        );
        mysqli_stmt_close($stmt);

        header("Location: index.php?status=ubah");
        exit;
    }
}

require __DIR__ . "/partials/header.php";
?>

<main class="konten">
    <section class="kartu-katalog">

        <h1>Ubah Buku</h1>
        <p>Silakan ubah informasi buku.</p>

        <?php if ($errors !== []): ?>
            <ul class="pesan-error">
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <form action="ubah.php" method="post" class="form-buku">

            <input type="hidden" name="id" value="<?= $id ?>">

            <input type="hidden" name="token"
                   value="<?= htmlspecialchars(tokenCsrf()) ?>">

            <label for="judul">Judul Buku</label>
            <input type="text" id="judul" name="judul"
                value="<?= htmlspecialchars($isian["judul"]) ?>" required>

            <label for="penulis">Penulis</label>
            <input type="text" id="penulis" name="penulis"
                value="<?= htmlspecialchars($isian["penulis"]) ?>" required>

            <label for="kategori_id">Kategori</label>
            <select id="kategori_id" name="kategori_id" required>
                <option value="">Pilih kategori</option>

                <?php foreach ($kategori as $kategoriId => $nama): ?>
                    <option value="<?= $kategoriId ?>"
                        <?= $isian["kategori_id"] === (int) $kategoriId ? "selected" : "" ?>>
                        <?= htmlspecialchars($nama) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="tahun">Tahun</label>
            <input type="number" id="tahun" name="tahun"
                min="1900" max="2026"
                value="<?= $isian["tahun"] ?>" required>

            <label for="stok">Stok</label>
            <input type="number" id="stok" name="stok"
                min="0" value="<?= $isian["stok"] ?>" required>

            <label for="rak">Rak Buku</label>
            <input type="text" id="rak" name="rak"
                value="<?= htmlspecialchars($isian["rak"]) ?>" required>

            <button type="submit" name="simpan">
                Simpan Perubahan
            </button>

        </form>
    </section>
</main>

<?php require __DIR__ . "/partials/footer.php"; ?>