<?php
require __DIR__ . "/auth.php";

butuhPeran("admin");

require __DIR__ . "/koneksi.php";
require __DIR__ . "/fungsi.php";

$judulHalaman = "Aktivitas";
$log = ambilLog($koneksi, 20);

require __DIR__ . "/partials/header.php";
?>

<main class="konten">

    <h1>Log Aktivitas</h1>

    <p class="ringkas">
        Dua puluh perubahan terakhir, terbaru di atas.
    </p>

    <?php if ($log === []): ?>

        <p class="ringkas">
            Belum ada aktivitas tercatat.
        </p>

    <?php else: ?>

        <table class="tabel-data">

            <caption>
                Jejak perubahan data
            </caption>

            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Pengguna</th>
                    <th>Aksi</th>
                    <th>Keterangan</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($log as $l): ?>

                    <tr>
                        <td>
                            <?= htmlspecialchars($l["waktu"]) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($l["nama"] ?? "-") ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($l["aksi"]) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($l["keterangan"]) ?>
                        </td>
                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    <?php endif; ?>

</main>

<?php require __DIR__ . "/partials/footer.php"; ?>