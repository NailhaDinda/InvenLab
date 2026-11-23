<?php
require_once 'auth.php';
hanyaAdmin();
require_once 'koneksi.php';

$pesan = '';
$jenis_pesan = '';

function aman($teks) {
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

// Memproses pengembalian
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_peminjaman = (int) ($_POST['id_peminjaman'] ?? 0);

    try {
        $koneksi->beginTransaction();

        // Mengambil data peminjaman yang masih aktif
        $stmt = $koneksi->prepare(
            "SELECT p.id, p.id_kotak
             FROM peminjaman p
             WHERE p.id = ? AND p.status = 'dipinjam'
             FOR UPDATE"
        );
        $stmt->execute([$id_peminjaman]);
        $pinjaman = $stmt->fetch();

        if (!$pinjaman) {
            throw new Exception('Data peminjaman tidak ditemukan atau sudah dikembalikan.');
        }

        // Mengambil daftar komponen dalam kotak
        $stmt = $koneksi->prepare(
            "SELECT dk.id_komponen, dk.jumlah, k.nama_komponen
             FROM detail_kotak dk
             JOIN komponen k ON dk.id_komponen = k.id
             WHERE dk.id_kotak = ?
             FOR UPDATE"
        );
        $stmt->execute([$pinjaman['id_kotak']]);
        $komponen = $stmt->fetchAll();

        if (count($komponen) === 0) {
            throw new Exception('Kotak belum memiliki daftar komponen.');
        }

        // Menyimpan hasil pemeriksaan setiap komponen
        $stmt_simpan = $koneksi->prepare(
            "INSERT INTO detail_pengembalian
             (id_peminjaman, id_komponen, jumlah_awal,
              jumlah_baik, jumlah_rusak, jumlah_hilang)
             VALUES (?, ?, ?, ?, ?, ?)"
        );

        $ada_masalah = false;

        foreach ($komponen as $item) {
            $id_komponen = (int) $item['id_komponen'];
            $jumlah_awal = (int) $item['jumlah'];

            $baik = filter_var(
                $_POST['baik'][$id_komponen] ?? null,
                FILTER_VALIDATE_INT
            );

            $rusak = filter_var(
                $_POST['rusak'][$id_komponen] ?? null,
                FILTER_VALIDATE_INT
            );

            $hilang = filter_var(
                $_POST['hilang'][$id_komponen] ?? null,
                FILTER_VALIDATE_INT
            );

            if (
                $baik === false || $baik === null || $baik < 0 ||
                $rusak === false || $rusak === null || $rusak < 0 ||
                $hilang === false || $hilang === null || $hilang < 0 ||
                ($baik + $rusak + $hilang) !== $jumlah_awal
            ) {
                throw new Exception(
                    'Jumlah pemeriksaan ' . $item['nama_komponen'] .
                    ' harus sama dengan jumlah awal (' . $jumlah_awal . ').'
                );
            }

            if ($rusak > 0 || $hilang > 0) {
                $ada_masalah = true;
            }

            $stmt_simpan->execute([
                $id_peminjaman,
                $id_komponen,
                $jumlah_awal,
                $baik,
                $rusak,
                $hilang
            ]);
        }

        // Memperbarui status peminjaman
        $stmt = $koneksi->prepare(
            "UPDATE peminjaman
             SET status = 'dikembalikan',
                 tanggal_kembali = NOW()
             WHERE id = ?"
        );
        $stmt->execute([$id_peminjaman]);

        // Memperbarui status kotak
        $status_kotak = $ada_masalah
            ? 'perlu_diperiksa'
            : 'tersedia';

        $stmt = $koneksi->prepare(
            "UPDATE kotak SET status = ? WHERE id = ?"
        );
        $stmt->execute([$status_kotak, $pinjaman['id_kotak']]);

        $koneksi->commit();

        header('Location: pengembalian.php?berhasil=1');
        exit;

    } catch (Exception $e) {
        if ($koneksi->inTransaction()) {
            $koneksi->rollBack();
        }

        $pesan = $e instanceof PDOException
            ? 'Terjadi kesalahan saat menyimpan pengembalian.'
            : $e->getMessage();

        $jenis_pesan = 'error';
    }
}

if (isset($_GET['berhasil'])) {
    $pesan = 'Pengembalian berhasil dicatat.';
    $jenis_pesan = 'success';
}

// Mengambil peminjaman yang masih aktif
$pinjaman_aktif = $koneksi->query(
    "SELECT p.id, p.nama_peminjam, p.nim,
            p.tanggal_pinjam, k.nomor_kotak
     FROM peminjaman p
     JOIN kotak k ON p.id_kotak = k.id
     WHERE p.status = 'dipinjam'
     ORDER BY p.tanggal_pinjam ASC"
)->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengembalian - InvenLab</title>


<style>
* {
    box-sizing: border-box;
    font-family: 'Segoe UI', Arial, sans-serif;
}

body {
    margin: 0;
    background: #dce5e3;
    color: #173f40;
}

header {
    background: #073f42;
    color: white;
    padding: 25px 35px;
    margin: 18px 25px;
    border-radius: 22px;
    box-shadow: 7px 7px 16px rgba(29,65,63,.2);
}

header h1 {
    font-size: 28px;
    letter-spacing: 2px;
}

header p {
    margin-top: 7px;
    color: #c7dcda;
    font-size: 14px;
}

main {
    max-width: 1250px;
    margin: auto;
    padding: 20px 35px 35px;
}

a {
    color: #176568;
    text-decoration: none;
    font-weight: bold;
}

a:hover {
    text-decoration: underline;
}

main > p {
    margin-bottom: 22px;
}

.panel {
    background: #e7eeec;
    padding: 28px;
    border-radius: 22px;
    margin-bottom: 25px;
    box-shadow: 7px 7px 15px rgba(29,65,63,.13),
                -6px -6px 14px rgba(255,255,255,.75);
    overflow-x: auto;
}

.panel h2 {
    color: #073f42;
    margin-bottom: 22px;
    font-size: 21px;
}

.panel h3 {
    color: #176568;
    margin: 25px 0 12px;
}

.panel p {
    line-height: 1.7;
}

label {
    display: block;
    margin-top: 15px;
    font-weight: 600;
    font-size: 14px;
}

select {
    display: block;
    width: 100%;
    max-width: 500px;
    padding: 14px 16px;
    margin: 10px 0 20px;
    border: none;
    outline: none;
    border-radius: 14px;
    background: #e5ecea;
    color: #173f40;
    box-shadow: inset 3px 3px 7px rgba(29,65,63,.12),
                inset -3px -3px 7px rgba(255,255,255,.8);
}

select:focus {
    box-shadow: 0 0 0 2px #176568;
}

input[type="number"] {
    width: 75px;
    padding: 11px 8px;
    border: none;
    outline: none;
    border-radius: 10px;
    background: #e5ecea;
    color: #173f40;
    text-align: center;
    box-shadow: inset 3px 3px 6px rgba(29,65,63,.12),
                inset -3px -3px 6px rgba(255,255,255,.8);
}

input:focus {
    box-shadow: 0 0 0 2px #176568;
}

button {
    padding: 14px 22px;
    margin-top: 18px;
    background: #073f42;
    color: white;
    border: none;
    border-radius: 13px;
    font-weight: bold;
    cursor: pointer;
    transition: .2s;
}

button:hover {
    background: #176568;
    transform: translateY(-2px);
}

table {
    width: 100%;
    min-width: 650px;
    border-collapse: collapse;
    margin: 18px 0;
}

th, td {
    padding: 15px 12px;
    text-align: left;
    border-bottom: 1px solid #d3dfdc;
    font-size: 14px;
}

th {
    background: #073f42;
    color: white;
    white-space: nowrap;
}

tbody tr:hover {
    background: #dce8e5;
}

.pesan {
    padding: 13px;
    margin-bottom: 20px;
    border-radius: 10px;
    font-size: 14px;
}

.success {
    background: #d5e9df;
    color: #176548;
}

.error {
    background: #f7dddd;
    color: #a83232;
}

@media (max-width: 650px) {
    header {
        margin: 12px;
        padding: 22px;
    }

    main {
        padding: 15px;
    }

    .panel {
        padding: 20px;
    }
}
</style>

</head>

<body>

<header>
    <h1>InvenLab</h1>
    <p>Pengembalian dan Pemeriksaan Kotak Praktikum</p>
</header>

<main>
    <p><a href="index.php">← Kembali ke Dashboard</a></p>

    <section class="panel">
        <h2>Form Pengembalian</h2>

        <?php if ($pesan): ?>
            <div class="pesan <?= aman($jenis_pesan) ?>">
                <?= aman($pesan) ?>
            </div>
        <?php endif; ?>

        <?php if (count($pinjaman_aktif) > 0): ?>

            <form method="POST">
                <label for="id_peminjaman">Pilih Peminjaman</label>

                <select
                    name="id_peminjaman"
                    id="id_peminjaman"
                    required
                    onchange="window.location.href='pengembalian.php?id_peminjaman='+this.value"
                >
                    <option value="">-- Pilih Peminjaman --</option>

                    <?php foreach ($pinjaman_aktif as $p): ?>
                        <option
                            value="<?= $p['id'] ?>"
                            <?= (int) ($_GET['id_peminjaman'] ?? 0) === (int) $p['id'] ? 'selected' : '' ?>
                        >
                            <?= aman($p['nomor_kotak']) ?> -
                            <?= aman($p['nama_peminjam']) ?>
                            (<?= aman($p['nim']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>

                <?php
                $id_terpilih = (int) ($_GET['id_peminjaman'] ?? 0);
                $data_terpilih = null;

                foreach ($pinjaman_aktif as $p) {
                    if ((int) $p['id'] === $id_terpilih) {
                        $data_terpilih = $p;
                        break;
                    }
                }
                ?>

                <?php if ($data_terpilih): ?>

                    <?php
                    $stmt = $koneksi->prepare(
                        "SELECT dk.id_komponen, k.nama_komponen,
                                dk.jumlah, k.satuan
                         FROM detail_kotak dk
                         JOIN komponen k ON dk.id_komponen = k.id
                         JOIN peminjaman p ON p.id_kotak = dk.id_kotak
                         WHERE p.id = ?
                         ORDER BY k.nama_komponen ASC"
                    );
                    $stmt->execute([$id_terpilih]);
                    $daftar_item = $stmt->fetchAll();
                    ?>

                    <h3>
                        Pemeriksaan Isi <?= aman($data_terpilih['nomor_kotak']) ?>
                    </h3>

                    <p>
                        Peminjam: <?= aman($data_terpilih['nama_peminjam']) ?>
                        (<?= aman($data_terpilih['nim']) ?>)
                    </p>

                    <table>
                        <thead>
                            <tr>
                                <th>Komponen</th>
                                <th>Jumlah Awal</th>
                                <th>Baik</th>
                                <th>Rusak</th>
                                <th>Hilang</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($daftar_item as $item): ?>
                                <tr>
                                    <td>
                                        <?= aman($item['nama_komponen']) ?>
                                        (<?= aman($item['satuan']) ?>)
                                    </td>

                                    <td><?= (int) $item['jumlah'] ?></td>

                                    <td>
                                        <input
                                            type="number"
                                            name="baik[<?= $item['id_komponen'] ?>]"
                                            min="0"
                                            max="<?= (int) $item['jumlah'] ?>"
                                            value="<?= (int) $item['jumlah'] ?>"
                                            required
                                        >
                                    </td>

                                    <td>
                                        <input
                                            type="number"
                                            name="rusak[<?= $item['id_komponen'] ?>]"
                                            min="0"
                                            max="<?= (int) $item['jumlah'] ?>"
                                            value="0"
                                            required
                                        >
                                    </td>

                                    <td>
                                        <input
                                            type="number"
                                            name="hilang[<?= $item['id_komponen'] ?>]"
                                            min="0"
                                            max="<?= (int) $item['jumlah'] ?>"
                                            value="0"
                                            required
                                        >
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <input
                        type="hidden"
                        name="id_peminjaman"
                        value="<?= $id_terpilih ?>"
                    >

                    <button type="submit">
                        Simpan Pemeriksaan dan Pengembalian
                    </button>

                <?php endif; ?>
            </form>

        <?php else: ?>
            <p>Tidak ada peminjaman aktif yang perlu dikembalikan.</p>
        <?php endif; ?>
    </section>
</main>

</body>
</html>
