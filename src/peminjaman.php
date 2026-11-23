<?php
require_once 'auth.php';
require_once 'koneksi.php';

$pesan = '';
$jenis_pesan = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_kotak = (int) ($_POST['id_kotak'] ?? 0);
    $nama = trim($_POST['nama_peminjam'] ?? '');
    $nim = trim($_POST['nim'] ?? '');

    if ($id_kotak <= 0 || $nama === '' || $nim === '') {
        $pesan = 'Semua data peminjaman harus diisi.';
        $jenis_pesan = 'error';
    } else {
        try {
            $koneksi->beginTransaction();

            $stmt = $koneksi->prepare(
                "SELECT status FROM kotak WHERE id = ? FOR UPDATE"
            );
            $stmt->execute([$id_kotak]);
            $kotak = $stmt->fetch();

            if (!$kotak || $kotak['status'] !== 'tersedia') {
                throw new Exception('Kotak tidak tersedia untuk dipinjam.');
            }

            $stmt = $koneksi->prepare(
                "INSERT INTO peminjaman
                 (id_kotak, nama_peminjam, nim)
                 VALUES (?, ?, ?)"
            );
            $stmt->execute([$id_kotak, $nama, $nim]);

            $stmt = $koneksi->prepare(
                "UPDATE kotak SET status = 'dipinjam' WHERE id = ?"
            );
            $stmt->execute([$id_kotak]);

            $koneksi->commit();

            header('Location: peminjaman.php?berhasil=1');
            exit;

        } catch (Exception $e) {
            if ($koneksi->inTransaction()) {
                $koneksi->rollBack();
            }

            $pesan = $e instanceof PDOException
                ? 'Terjadi kesalahan saat menyimpan peminjaman.'
                : $e->getMessage();

            $jenis_pesan = 'error';
        }
    }
}

if (isset($_GET['berhasil'])) {
    $pesan = 'Peminjaman berhasil dicatat.';
    $jenis_pesan = 'success';
}

$kotak_tersedia = $koneksi->query(
    "SELECT id, nomor_kotak FROM kotak
     WHERE status = 'tersedia'
     ORDER BY nomor_kotak ASC"
)->fetchAll();

$riwayat = $koneksi->query(
    "SELECT p.*, k.nomor_kotak
     FROM peminjaman p
     JOIN kotak k ON p.id_kotak = k.id
     ORDER BY p.tanggal_pinjam DESC"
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
    <title>Peminjaman - InvenLab</title>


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
    overflow-x: auto;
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

input, select {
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

input:focus, select:focus {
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
    min-width: 650px;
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
    }
}
</style>

</head>

<body>

<header>
    <h1>InvenLab</h1>
    <p>Pencatatan Peminjaman Kotak Praktikum</p>
</header>

<main>
    <p><a href="index.php">← Kembali ke Dashboard</a></p>

    <section class="panel">
        <h2>Form Peminjaman</h2>

        <?php if ($pesan): ?>
            <div class="pesan <?= aman($jenis_pesan) ?>">
                <?= aman($pesan) ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <label for="id_kotak">Pilih Kotak</label>

            <select name="id_kotak" id="id_kotak" required>
                <option value="">-- Pilih Kotak Tersedia --</option>

                <?php foreach ($kotak_tersedia as $kotak): ?>
                    <option value="<?= $kotak['id'] ?>">
                        <?= aman($kotak['nomor_kotak']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="nama_peminjam">Nama Mahasiswa</label>
            <input
                type="text"
                id="nama_peminjam"
                name="nama_peminjam"
                required
            >

            <label for="nim">NIM</label>
            <input
                type="text"
                id="nim"
                name="nim"
                required
            >

            <button type="submit">Simpan Peminjaman</button>
        </form>
    </section>

    <section class="panel">
        <h2>Riwayat Peminjaman</h2>

        <table>
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Nomor Kotak</th>
                    <th>Nama Peminjam</th>
                    <th>NIM</th>
                    <th>Tanggal Pinjam</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>
                <?php if (count($riwayat) > 0): ?>
                    <?php foreach ($riwayat as $i => $data): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= aman($data['nomor_kotak']) ?></td>
                            <td><?= aman($data['nama_peminjam']) ?></td>
                            <td><?= aman($data['nim']) ?></td>
                            <td><?= aman($data['tanggal_pinjam']) ?></td>
                            <td><?= aman($data['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6">Belum ada riwayat peminjaman.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </section>
</main>

</body>
</html>
