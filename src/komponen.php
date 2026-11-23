<?php
require_once 'auth.php';
hanyaAdmin();
require_once 'koneksi.php';

$pesan = '';
$jenis_pesan = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama_komponen'] ?? '');
    $satuan = trim($_POST['satuan'] ?? 'buah');

    if ($nama === '' || $satuan === '') {
        $pesan = 'Nama komponen dan satuan harus diisi.';
        $jenis_pesan = 'error';
    } else {
        try {
            $stmt = $koneksi->prepare(
                "INSERT INTO komponen (nama_komponen, satuan)
                 VALUES (?, ?)"
            );
            $stmt->execute([$nama, $satuan]);

            header('Location: komponen.php?berhasil=1');
            exit;
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $pesan = 'Nama komponen sudah terdaftar.';
            } else {
                $pesan = 'Gagal menambahkan komponen.';
            }
            $jenis_pesan = 'error';
        }
    }
}

if (isset($_GET['berhasil'])) {
    $pesan = 'Komponen berhasil ditambahkan.';
    $jenis_pesan = 'success';
}

$daftar_komponen = $koneksi->query(
    "SELECT * FROM komponen ORDER BY nama_komponen ASC"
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
    <title>Data Komponen - InvenLab</title>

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
    overflow: hidden;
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
    <p>Pengelolaan Daftar Komponen Praktikum</p>
</header>

<main>
    <p><a href="index.php">← Kembali ke Dashboard</a></p>

    <section class="panel">
        <h2>Tambah Komponen</h2>

        <?php if ($pesan): ?>
            <div class="pesan <?= aman($jenis_pesan) ?>">
                <?= aman($pesan) ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <label for="nama_komponen">Nama Komponen</label><br>
            <input
                type="text"
                id="nama_komponen"
                name="nama_komponen"
                placeholder="Contoh: Resistor"
                required
            >

            <br>

            <label for="satuan">Satuan</label><br>
            <input
                type="text"
                id="satuan"
                name="satuan"
                value="buah"
                required
            >

            <br>
            <button type="submit">Tambah Komponen</button>
        </form>
    </section>

    <section class="panel">
        <h2>Daftar Komponen</h2>

        <table>
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Nama Komponen</th>
                    <th>Satuan</th>
                </tr>
            </thead>

            <tbody>
                <?php if (count($daftar_komponen) > 0): ?>
                    <?php foreach ($daftar_komponen as $i => $komponen): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= aman($komponen['nama_komponen']) ?></td>
                            <td><?= aman($komponen['satuan']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="3">Belum ada komponen.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </section>
</main>

</body>
</html>
