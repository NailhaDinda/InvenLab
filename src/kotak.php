<?php
require_once 'auth.php';
hanyaAdmin();
require_once 'koneksi.php';

$pesan = '';
$jenis_pesan = '';

// Proses menambahkan kotak
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nomor = trim($_POST['nomor_kotak'] ?? '');

    if ($nomor === '') {
        $pesan = 'Nomor kotak harus diisi.';
        $jenis_pesan = 'error';
    } else {
        try {
            $stmt = $koneksi->prepare(
                "INSERT INTO kotak (nomor_kotak) VALUES (?)"
            );
            $stmt->execute([$nomor]);

            header('Location: kotak.php?berhasil=1');
            exit;
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $pesan = 'Nomor kotak sudah digunakan.';
            } else {
                $pesan = 'Gagal menambahkan kotak.';
            }
            $jenis_pesan = 'error';
        }
    }
}

if (isset($_GET['berhasil'])) {
    $pesan = 'Kotak berhasil ditambahkan.';
    $jenis_pesan = 'success';
}

// Mengambil seluruh data kotak
$daftar_kotak = $koneksi->query(
    "SELECT * FROM kotak ORDER BY nomor_kotak ASC"
)->fetchAll();

function aman($teks) {
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Kotak - InvenLab</title>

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

input {
    width: 100%;
    max-width: 450px;
    padding: 14px 16px;
    border: none;
    outline: none;
    border-radius: 14px;
    margin: 9px 0 15px;
    background: #e5ecea;
    color: #173f40;
    box-shadow: inset 3px 3px 7px rgba(29,65,63,.12),
                inset -3px -3px 7px rgba(255,255,255,.8);
}

input:focus {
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

.pesan {
    padding: 13px;
    margin-bottom: 18px;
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

.status {
    text-transform: capitalize;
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
        min-width: 400px;
    }
}
</style>
 
</head>

<body>

<header>
    <h1>InvenLab</h1>
    <p>Pengelolaan Data Kotak Komponen</p>
</header>

<main>
    <p><a href="index.php">← Kembali ke Dashboard</a></p>

    <section class="panel">
        <h2>Tambah Kotak Baru</h2>

        <?php if ($pesan): ?>
            <div class="pesan <?= aman($jenis_pesan) ?>">
                <?= aman($pesan) ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <label for="nomor_kotak">Nomor Kotak</label><br>

            <input
                type="text"
                id="nomor_kotak"
                name="nomor_kotak"
                placeholder="Contoh: Kotak 1"
                required
            >

            <br>
            <button type="submit">Tambah Kotak</button>
        </form>
    </section>

    <section class="panel">
        <h2>Daftar Kotak</h2>

        <table>
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Nomor Kotak</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>
                <?php if (count($daftar_kotak) > 0): ?>
                    <?php foreach ($daftar_kotak as $i => $kotak): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= aman($kotak['nomor_kotak']) ?></td>
                            <td class="status">
                                <?= aman($kotak['status']) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="3">
                            Belum ada data kotak.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </section>
</main>

</body>
</html>
