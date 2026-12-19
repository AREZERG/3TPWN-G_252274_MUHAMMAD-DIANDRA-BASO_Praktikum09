<?php

if (isset($_GET["tema"])) {
    $pilihan = $_GET["tema"];

    if (in_array($pilihan, ["terang", "gelap"], true)) {
        setcookie(
            "tema",
            $pilihan,
            time() + (86400 * 30),
            "/"
        );

        $_COOKIE["tema"] = $pilihan;
    }
}

$tema = $_COOKIE["tema"] ?? "terang";

if (!in_array($tema, ["terang", "gelap"], true)) {
    $tema = "terang";
}

require __DIR__ . "/auth.php";

require __DIR__ . "/koneksi.php";
require __DIR__ . "/fungsi.php";

$judulHalaman = "Katalog Buku";
$kategoriTerpilih = (int) ($_GET["kategori"] ?? 0);
$kataCari = trim($_GET["cari"] ?? "");
$urut = $_GET["urut"] ?? "judul";

$pilihanUrut = ["judul", "tahun", "stok"];

if (!in_array($urut, $pilihanUrut, true)) {
    $urut = "judul";
}
$pesan = "";
$jenisPesan = "error";
$kategori = [];
$buku = [];
$ringkasan = ["judul" => 0, "stok" => 0];

// Pesan setelah berhasil menambahkan buku
if (($_GET["status"] ?? "") === "tambah") {
    $pesan = "Buku berhasil ditambahkan!";
    $jenisPesan = "sukses";
}

try {
    $kategori = ambilKategori($koneksi);
    $buku = ambilBuku($koneksi, $kategoriTerpilih, $kataCari, $urut);

    $ringkasan = ambilRingkasan($koneksi);

    $jumlahHasil = count($buku);

} catch (mysqli_sql_exception $e) {
    error_log("Katalog gagal dimuat: " . $e->getMessage());
    $pesan = "Katalog buku gagal dimuat. Coba lagi beberapa saat.";
    $jumlahHasil = 0;
}

require __DIR__ . "/partials/header.php";
?>

<main class="konten">
    <section class="kartu-katalog">

        <h1><?= htmlspecialchars($judulHalaman) ?></h1>

        <p class="ringkas">
            Menampilkan <?= $jumlahHasil ?> judul.
        </p>

        <form method="get" class="form-tema">
            <label for="tema">Tampilan</label>

            <select name="tema" id="tema">
                <option value="terang" <?= $tema === "terang" ? "selected" : "" ?>>
                    Terang
                </option>

                <option value="gelap" <?= $tema === "gelap" ? "selected" : "" ?>>
                    Gelap
                </option>
            </select>

            <button type="submit">Terapkan</button>
        </form>

        <?php if ($pesan !== ""): ?>
            <p class="pesan-<?= $jenisPesan ?>">
                <?= htmlspecialchars($pesan) ?>
            </p>

        <?php elseif ($jumlahHasil === 0): ?>
            <p class="pesan-kosong">
                Belum ada buku pada kategori ini.
            </p>

        <?php else: ?>

            <div class="tabel-wrapper">
                <table class="tabel-data">

                    <caption>
                        Koleksi <?= htmlspecialchars(NAMA_APLIKASI) ?>
                    </caption>

                    <thead>
                        <tr>
                            <th>Judul</th>
                            <th>Penulis</th>
                            <th>Rak</th>
                            <th>Kategori</th>
                            <th>Tahun</th>
                            <th>Stok</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($buku as $b): ?>
                            <tr>
                                <td>
                                    <?= htmlspecialchars($b["judul"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($b["penulis"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($b["rak"], ENT_QUOTES, "UTF-8") ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($b["kategori"]) ?>
                                </td>

                                <td>
                                    <?= (int) $b["tahun"] ?>
                                    <span class="dekade">
                                        (<?= labelTahun((int) $b["tahun"]) ?>)
                                    </span>
                                </td>

                                <td>
                                    <?= (int) $b["stok"] ?>
                                    &middot;
                                    <?= labelStok((int) $b["stok"]) ?>
                                </td>

                                <td class="aksi">
                                    <?php if ($_SESSION["peran"] === "admin"): ?>

                                        <a href="ubah.php?id=<?= (int) $b["id"] ?>"
                                            class="tombol-ubah">
                                            Ubah
                                        </a>

                                        <form action="hapus.php" method="post"
                                            class="form-hapus">

                                            <input type="hidden" name="id"
                                                value="<?= (int) $b["id"] ?>">

                                            <input type="hidden" name="token"
                                                value="<?= tokenCsrf() ?>">

                                            <button type="submit" class="tombol-hapus">
                                                Hapus
                                            </button>
                                        </form>

                                    <?php else: ?>

                                        <span class="ringkas">—</span>

                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php endif; ?>

    </section>

    <?php require __DIR__ . "/partials/sidebar.php"; ?>

</main>

<?php require __DIR__ . "/partials/footer.php"; ?>