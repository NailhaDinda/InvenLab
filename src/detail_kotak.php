<?php
require_once 'auth.php';
hanyaAdmin();
require_once 'koneksi.php';

$pesan = '';
$jenis_pesan = '';

$daftar_kotak = $koneksi->query(
    "SELECT * FROM kotak ORDER BY nomor_kotak ASC"
)->fetchAll();

$daftar_komponen = $koneksi->query(
    "SELECT * FROM komponen ORDER BY nama_komponen ASC"
)->fetchAll();

$id_kotak = (int) ($_GET['id_kotak'] ?? $_POST['id_kotak'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_komponen = (int) ($_POST['id_komponen'] ?? 0);
    $jumlah = filter_var(
        $_POST['jumlah'] ?? null,
        FILTER_VALIDATE_INT
    );

    if ($id_kotak <= 0 || $id_komponen <= 0 || $jumlah === false || $jumlah === null || $jumlah <= 0) {
        $pesan = 'Pilih kotak, komponen, dan jumlah yang valid.';
        $jenis_pesan = 'error';
    } else {
        try {
            $stmt = $koneksi->prepare(
                "INSERT INTO detail_kotak (id_kotak, id_komponen, jumlah)
                 VALUES (?, ?, ?)"
            );
            $stmt->execute([$id_kotak, $id_komponen, $jumlah]);

            header('Location: detail_kotak.php?id_kotak=' . $id_kotak . '&berhasil=1');
            exit;
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $pesan = 'Komponen tersebut sudah ada di kotak ini.';
            } else {
                $pesan = 'Gagal menambahkan komponen.';
            }
            $jenis_pesan = 'error';
        }
    }
}

if (isset($_GET['berhasil'])) {
    $pesan = 'Komponen berhasil ditambahkan ke kotak.';
    $jenis_pesan = 'success';
}

$isi_kotak = [];

if ($id_kotak > 0) {
    $stmt = $koneksi->prepare(
        "SELECT dk.id, k.nama_komponen, k.satuan, dk.jumlah
         FROM detail_kotak dk
         JOIN komponen k ON dk.id_komponen = k.id
         WHERE dk.id_kotak = ?
         ORDER BY k.nama_komponen ASC"
    );
    $stmt->execute([$id_kotak]);
    $isi_kotak = $stmt->fetchAll();
}

function aman($teks) {
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Isi Kotak - InvenLab</title>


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
    max-width: 1200px;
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
}

.panel h2 {
    color: #073f42;
    margin-bottom: 22px;
    font-size: 21px;
}

label {
    display: block;
    margin-top: 15px;
    font-weight: 600;
    font-size: 14px;
}

select, input {
    display: block;
    width: 100%;
    max-width: 450px;
    padding: 14px 16px;
    margin: 9px 0 16px;
    border: none;
    outline: none;
    border-radius: 14px;
    background: #e5ecea;
    color: #173f40;
    box-shadow: inset 3px 3px 7px rgba(29,65,63,.12),
                inset -3px -3px 7px rgba(255,255,255,.8);
}

select:focus, input:focus {
    box-shadow: 0 0 0 2px #176568;
}

button {
    padding: 13px 22px;
    margin-top: 10px;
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

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 18px;
}

th, td {
    padding: 15px;
    text-align: left;
    border-bottom: 1px solid #d3dfdc;
    font-size: 14px;
}

th {
    background: #073f42;
    color: white;
}

tbody tr:hover {
    background: #dce8e5;
}

@media (max-width: 600px) {
    header {
        margin: 12px;
        padding: 22px;
    }

    main {
        padding: 15px;
    }

    .panel {
        padding: 20px;
        overflow-x: auto;
    }

    table {
        min-width: 450px;
    }
}
</style>
 
</head>

<body>

<header>
    <h1>InvenLab</h1>
    <p>Pengaturan Isi Kotak Komponen</p>
</header>

<main>
    <p><a href="index.php">← Kembali ke Dashboard</a></p>

    <section class="panel">
        <h2>Pilih Kotak</h2>

        <form method="GET">
            <label for="id_kotak">Nomor Kotak</label>

            <select name="id_kotak" id="id_kotak" required>
                <option value="">-- Pilih Kotak --</option>

                <?php foreach ($daftar_kotak as $kotak): ?>
                    <option
                        value="<?= $kotak['id'] ?>"
                        <?= $id_kotak === (int) $kotak['id'] ? 'selected' : '' ?>
                    >
                        <?= aman($kotak['nomor_kotak']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit">Lihat Isi Kotak</button>
        </form>
    </section>

    <?php if ($pesan): ?>
        <div class="pesan <?= aman($jenis_pesan) ?>">
            <?= aman($pesan) ?>
        </div>
    <?php endif; ?>

    <?php if ($id_kotak > 0): ?>

        <?php
        $stmt = $koneksi->prepare(
            "SELECT nomor_kotak FROM kotak WHERE id = ?"
        );
        $stmt->execute([$id_kotak]);
        $kotak_terpilih = $stmt->fetch();
        ?>

        <?php if ($kotak_terpilih): ?>

            <section class="panel">
                <h2>Tambah Komponen ke <?= aman($kotak_terpilih['nomor_kotak']) ?></h2>

                <form method="POST">
                    <input type="hidden" name="id_kotak" value="<?= $id_kotak ?>">

                    <label for="id_komponen">Nama Komponen</label>

                    <select name="id_komponen" id="id_komponen" required>
                        <option value="">-- Pilih Komponen --</option>

                        <?php foreach ($daftar_komponen as $komponen): ?>
                            <option value="<?= $komponen['id'] ?>">
                                <?= aman($komponen['nama_komponen']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <label for="jumlah">Jumlah</label>
                    <input
                        type="number"
                        name="jumlah"
                        id="jumlah"
                        min="1"
                        required
                    >

                    <button type="submit">Simpan Komponen</button>
                </form>
            </section>

            <section class="panel">
                <h2>Daftar Isi Kotak</h2>

                <table>
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Komponen</th>
                            <th>Jumlah</th>
                            <th>Satuan</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if (count($isi_kotak) > 0): ?>
                            <?php foreach ($isi_kotak as $i => $item): ?>
                                <tr>
                                    <td><?= $i + 1 ?></td>
                                    <td><?= aman($item['nama_komponen']) ?></td>
                                    <td><?= aman($item['jumlah']) ?></td>
                                    <td><?= aman($item['satuan']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4">Belum ada komponen di kotak ini.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </section>

        <?php else: ?>
            <div class="panel">Kotak tidak ditemukan.</div>
        <?php endif; ?>

    <?php endif; ?>

</main>

</body>
</html>
