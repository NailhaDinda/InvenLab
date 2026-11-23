<?php
require_once 'auth.php';
hanyaAdmin();
require_once 'koneksi.php';

$pesan = '';
$jenis_pesan = '';

function aman($teks) {
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}


// Memproses penyimpanan tindak lanjut pemeriksaan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_tindak_lanjut'])) {

    $id_peminjaman = (int) ($_POST['id_peminjaman'] ?? 0);

    try {
        $koneksi->beginTransaction();

        // Memastikan peminjaman masih merupakan pemeriksaan terakhir
        $stmt = $koneksi->prepare(
            "SELECT p.id, p.id_kotak
             FROM peminjaman p
             JOIN kotak k ON k.id = p.id_kotak
             WHERE p.id = ?
               AND p.status = 'dikembalikan'
               AND k.status = 'perlu_diperiksa'
               AND p.id = (
                   SELECT MAX(p2.id)
                   FROM peminjaman p2
                   WHERE p2.id_kotak = p.id_kotak
                     AND p2.status = 'dikembalikan'
               )
             FOR UPDATE"
        );

        $stmt->execute([$id_peminjaman]);
        $pinjaman = $stmt->fetch();

        if (!$pinjaman) {
            throw new Exception('Data pemeriksaan tidak ditemukan.');
        }

        // Mengambil seluruh komponen dari hasil pemeriksaan
        $stmt = $koneksi->prepare(
            "SELECT id_komponen, jumlah_awal,
                    jumlah_baik, jumlah_rusak, jumlah_hilang
             FROM detail_pengembalian
             WHERE id_peminjaman = ?
             FOR UPDATE"
        );

        $stmt->execute([$id_peminjaman]);
        $daftar_detail = $stmt->fetchAll();

        if (!$daftar_detail) {
            throw new Exception('Rincian pemeriksaan tidak ditemukan.');
        }

        $stmt_simpan = $koneksi->prepare(
            "INSERT INTO tindak_lanjut_pemeriksaan
             (id_peminjaman, id_komponen, jumlah_diperbaiki,
              jumlah_diganti)
             VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                jumlah_diperbaiki = VALUES(jumlah_diperbaiki),
                jumlah_diganti = VALUES(jumlah_diganti),
                tanggal_tindak_lanjut = CURRENT_TIMESTAMP"
        );

        $semua_lengkap = true;

        foreach ($daftar_detail as $item) {
            $id_komponen = (int) $item['id_komponen'];

            $diperbaiki = filter_var(
                $_POST['diperbaiki'][$id_komponen] ?? null,
                FILTER_VALIDATE_INT
            );

            $diganti = filter_var(
                $_POST['diganti'][$id_komponen] ?? null,
                FILTER_VALIDATE_INT
            );

            $jumlah_masalah =
                (int) $item['jumlah_rusak'] +
                (int) $item['jumlah_hilang'];

            if (
                $diperbaiki === false ||
                $diganti === false ||
                $diperbaiki === null ||
                $diganti === null ||
                $diperbaiki < 0 ||
                $diganti < 0 ||
                ($diperbaiki + $diganti) > $jumlah_masalah
            ) {
                throw new Exception(
                    'Jumlah perbaikan atau penggantian tidak valid.'
                );
            }

            $stmt_simpan->execute([
                $id_peminjaman,
                $id_komponen,
                $diperbaiki,
                $diganti
            ]);

            $jumlah_pulih =
                (int) $item['jumlah_baik'] +
                $diperbaiki +
                $diganti;

            if ($jumlah_pulih < (int) $item['jumlah_awal']) {
                $semua_lengkap = false;
            }
        }

        // Memperbarui jumlah komponen dalam kotak
        $stmt = $koneksi->prepare(
            "UPDATE detail_kotak dk
             JOIN detail_pengembalian dp
               ON dp.id_komponen = dk.id_komponen
             JOIN tindak_lanjut_pemeriksaan t
               ON t.id_peminjaman = dp.id_peminjaman
               AND t.id_komponen = dp.id_komponen
             SET dk.jumlah =
                 dp.jumlah_baik +
                 t.jumlah_diperbaiki +
                 t.jumlah_diganti
             WHERE dk.id_kotak = ?
               AND dp.id_peminjaman = ?"
        );

        $stmt->execute([
            $pinjaman['id_kotak'],
            $id_peminjaman
        ]);

        // Mengubah status kotak sesuai hasil tindak lanjut
        $status_baru = $semua_lengkap
            ? 'tersedia'
            : 'perlu_diperiksa';

        $stmt = $koneksi->prepare(
            "UPDATE kotak SET status = ? WHERE id = ?"
        );

        $stmt->execute([
            $status_baru,
            $pinjaman['id_kotak']
        ]);

        $koneksi->commit();

        header('Location: tindak_lanjut.php?berhasil=1');
        exit;

    } catch (Exception $e) {
        if ($koneksi->inTransaction()) {
            $koneksi->rollBack();
        }

        $pesan = $e->getMessage();
        $jenis_pesan = 'error';
    }
}

// Pesan setelah berhasil menyimpan
if (isset($_GET['berhasil'])) {
    $pesan = 'Tindak lanjut pemeriksaan berhasil disimpan.';
    $jenis_pesan = 'success';
}

// Mengambil kotak yang perlu diperiksa
$stmt = $koneksi->query(
    "SELECT
        k.id AS id_kotak,
        k.nomor_kotak,
        p.id AS id_peminjaman,
        p.tanggal_kembali
     FROM kotak k
     JOIN peminjaman p ON p.id_kotak = k.id
     WHERE k.status = 'perlu_diperiksa'
       AND p.status = 'dikembalikan'
       AND p.id = (
           SELECT MAX(p2.id)
           FROM peminjaman p2
           WHERE p2.id_kotak = k.id
             AND p2.status = 'dikembalikan'
       )
     ORDER BY k.nomor_kotak ASC"
);

$daftar_kotak = $stmt->fetchAll();

// Mengambil rincian komponen untuk setiap kotak
foreach ($daftar_kotak as &$kotak) {
    $stmt_detail = $koneksi->prepare(
        "SELECT
            dp.id_komponen,
            km.nama_komponen,
            dp.jumlah_awal,
            dp.jumlah_baik,
            dp.jumlah_rusak,
            dp.jumlah_hilang,
            COALESCE(t.jumlah_diperbaiki, 0) AS jumlah_diperbaiki,
            COALESCE(t.jumlah_diganti, 0) AS jumlah_diganti
         FROM detail_pengembalian dp
         JOIN komponen km ON km.id = dp.id_komponen
         LEFT JOIN tindak_lanjut_pemeriksaan t
            ON t.id_peminjaman = dp.id_peminjaman
            AND t.id_komponen = dp.id_komponen
         WHERE dp.id_peminjaman = ?
         ORDER BY km.nama_komponen ASC"
    );

    $stmt_detail->execute([$kotak['id_peminjaman']]);
    $kotak['komponen'] = $stmt_detail->fetchAll();
}
unset($kotak);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tindak Lanjut Pemeriksaan - InvenLab</title>

    <style>
        * {
            box-sizing: border-box;
            font-family: 'Segoe UI', Arial, sans-serif;
        }

        body {
            margin: 0;
            padding: 20px;
            background: #dce5e3;
            color: #173f40;
        }

        .container {
            max-width: 1250px;
            margin: auto;
        }

        header {
            background: #073f42;
            color: white;
            padding: 25px 35px;
            border-radius: 22px;
            margin-bottom: 25px;
            box-shadow: 7px 7px 16px rgba(29,65,63,.2);
        }

        header h1 {
            margin: 0;
            font-size: 28px;
            letter-spacing: 2px;
        }

        header p {
            margin: 8px 0 0;
            color: #c7dcda;
            font-size: 14px;
        }

        .page-title {
            color: #073f42;
            font-size: 24px;
            margin: 0 0 20px;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 22px;
            color: #176568;
            text-decoration: none;
            font-weight: bold;
        }

        .back-link:hover {
            text-decoration: underline;
        }

        .pesan {
            padding: 15px 18px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-weight: 600;
        }

        .success {
            background: #d5e9df;
            color: #176548;
        }

        .error {
            background: #f7dddd;
            color: #a83232;
        }

        .empty {
            background: #e7eeec;
            padding: 30px;
            text-align: center;
            border-radius: 20px;
            box-shadow: 7px 7px 15px rgba(29,65,63,.13),
                        -6px -6px 14px rgba(255,255,255,.75);
        }

        .kotak-card {
            background: #e7eeec;
            padding: 28px;
            margin-bottom: 28px;
            border-radius: 22px;
            box-shadow: 7px 7px 15px rgba(29,65,63,.13),
                        -6px -6px 14px rgba(255,255,255,.75);
        }

        .kotak-card h2 {
            color: #073f42;
            margin: 0 0 8px;
            font-size: 21px;
        }

        .tanggal {
            color: #617776;
            font-size: 14px;
            margin-bottom: 22px;
        }

        h3 {
            color: #176568;
            font-size: 17px;
            margin: 25px 0 12px;
        }

        h4 {
            color: #073f42;
            font-size: 17px;
            margin: 28px 0 12px;
        }

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
            border-radius: 12px;
        }

        table {
            width: 100%;
            min-width: 650px;
            border-collapse: collapse;
            margin-bottom: 20px;
            background: #f5f7f6;
            border-radius: 12px;
            overflow: hidden;
        }

        th, td {
            padding: 14px 12px;
            text-align: center;
            border-bottom: 1px solid #d3dfdc;
            font-size: 14px;
        }

        th {
            background: #073f42;
            color: white;
            white-space: nowrap;
        }

        td:first-child, th:first-child {
            text-align: left;
        }

        tbody tr:hover {
            background: #e1ece9;
        }

        input[type="number"] {
            width: 85px;
            padding: 11px;
            border: none;
            outline: none;
            border-radius: 10px;
            background: #e5ecea;
            color: #173f40;
            text-align: center;
            box-shadow: inset 3px 3px 7px rgba(29,65,63,.12),
                        inset -3px -3px 7px rgba(255,255,255,.8);
        }

        input[type="number"]:focus {
            box-shadow: 0 0 0 2px #176568;
        }

        button {
            padding: 14px 24px;
            margin-top: 5px;
            background: #073f42;
            color: white;
            border: none;
            border-radius: 13px;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
            transition: .2s;
        }

        button:hover {
            background: #176568;
            transform: translateY(-2px);
        }

        @media (max-width: 600px) {
            body {
                padding: 12px;
            }

            header {
                padding: 22px;
            }

            header h1 {
                font-size: 23px;
            }

            .kotak-card {
                padding: 18px;
            }

            .page-title {
                font-size: 21px;
            }

            button {
                width: 100%;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <header>
        <h1>InvenLab</h1>
        <p>Sistem Inventaris dan Peminjaman Kotak Komponen Praktikum</p>
    </header>

    <a class="back-link" href="index.php">← Kembali ke Dashboard</a>

    <h2 class="page-title">Tindak Lanjut Pemeriksaan Kotak</h2>

    <?php if ($pesan !== ''): ?>
        <div class="pesan <?= aman($jenis_pesan) ?>">
            <?= aman($pesan) ?>
        </div>
    <?php endif; ?>

    <?php if (count($daftar_kotak) === 0): ?>

        <div class="empty">
            <h3>Tidak Ada Pemeriksaan</h3>
            <p>Saat ini tidak ada kotak yang perlu diperiksa.</p>
        </div>

    <?php else: ?>

        <h3>Daftar Kotak Perlu Diperiksa</h3>

        <?php foreach ($daftar_kotak as $kotak): ?>

            <section class="kotak-card">

                <h2>Kotak <?= aman($kotak['nomor_kotak']) ?></h2>

                <p class="tanggal">
                    Tanggal pengembalian:
                    <?= aman($kotak['tanggal_kembali']) ?>
                </p>

                <h3>Hasil Pemeriksaan Komponen</h3>

                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Nama Komponen</th>
                                <th>Jumlah Awal</th>
                                <th>Baik</th>
                                <th>Rusak</th>
                                <th>Hilang</th>
                                <th>Diperbaiki</th>
                                <th>Diganti</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php foreach ($kotak['komponen'] as $item): ?>

                            <tr>
                                <td><?= aman($item['nama_komponen']) ?></td>
                                <td><?= aman($item['jumlah_awal']) ?></td>
                                <td><?= aman($item['jumlah_baik']) ?></td>
                                <td><?= aman($item['jumlah_rusak']) ?></td>
                                <td><?= aman($item['jumlah_hilang']) ?></td>
                                <td><?= aman($item['jumlah_diperbaiki']) ?></td>
                                <td><?= aman($item['jumlah_diganti']) ?></td>
                            </tr>

                        <?php endforeach; ?>

                        </tbody>
                    </table>
                </div>

                <h4>Formulir Tindak Lanjut</h4>

                <form method="POST" action="tindak_lanjut.php">

                    <input
                        type="hidden"
                        name="id_peminjaman"
                        value="<?= aman($kotak['id_peminjaman']) ?>"
                    >

                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>Nama Komponen</th>
                                    <th>Jumlah Diperbaiki</th>
                                    <th>Jumlah Diganti</th>
                                </tr>
                            </thead>

                            <tbody>

                            <?php foreach ($kotak['komponen'] as $item): ?>

                                <tr>
                                    <td>
                                        <?= aman($item['nama_komponen']) ?>
                                    </td>

                                    <td>
                                        <input
                                            type="number"
                                            name="diperbaiki[<?= aman($item['id_komponen']) ?>]"
                                            min="0"
                                            max="<?= aman($item['jumlah_rusak'] + $item['jumlah_hilang']) ?>"
                                            value="<?= aman($item['jumlah_diperbaiki']) ?>"
                                        >
                                    </td>

                                    <td>
                                        <input
                                            type="number"
                                            name="diganti[<?= aman($item['id_komponen']) ?>]"
                                            min="0"
                                            max="<?= aman($item['jumlah_rusak'] + $item['jumlah_hilang']) ?>"
                                            value="<?= aman($item['jumlah_diganti']) ?>"
                                        >
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                            </tbody>
                        </table>
                    </div>

                    <button type="submit" name="simpan_tindak_lanjut">
                        Simpan Tindak Lanjut
                    </button>

                </form>

            </section>

        <?php endforeach; ?>

    <?php endif; ?>

</div>

</body>
</html>
