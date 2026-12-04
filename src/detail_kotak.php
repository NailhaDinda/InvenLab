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
    $aksi = $_POST['aksi'] ?? 'tambah';

    if ($id_kotak <= 0) {
        $pesan = 'Pilih kotak yang valid.';
        $jenis_pesan = 'error';
    } elseif ($aksi === 'ubah_jumlah') {
        $id_detail = filter_var($_POST['id_detail'] ?? null, FILTER_VALIDATE_INT);
        $jumlah = filter_var($_POST['jumlah'] ?? null, FILTER_VALIDATE_INT);

        if ($id_detail === false || $id_detail === null || $id_detail <= 0 || $jumlah === false || $jumlah === null || $jumlah <= 0) {
            $pesan = 'Jumlah komponen harus berupa bilangan bulat lebih dari 0.';
            $jenis_pesan = 'error';
        } else {
            try {
                $stmt = $koneksi->prepare(
                    "UPDATE detail_kotak SET jumlah = ? WHERE id = ? AND id_kotak = ?"
                );
                $stmt->execute([$jumlah, $id_detail, $id_kotak]);

                if ($stmt->rowCount() === 0) {
                    $cek = $koneksi->prepare(
                        "SELECT id FROM detail_kotak WHERE id = ? AND id_kotak = ?"
                    );
                    $cek->execute([$id_detail, $id_kotak]);
                    if (!$cek->fetch()) {
                        throw new RuntimeException('Komponen tidak ditemukan pada kotak ini.');
                    }
                }

                header('Location: detail_kotak.php?id_kotak=' . $id_kotak . '&status=jumlah_diperbarui');
                exit;
            } catch (PDOException $e) {
                error_log('Gagal mengubah jumlah isi kotak: ' . $e->getMessage());
                $pesan = 'Gagal mengubah jumlah komponen.';
                $jenis_pesan = 'error';
            } catch (RuntimeException $e) {
                $pesan = $e->getMessage();
                $jenis_pesan = 'error';
            }
        }
    } elseif ($aksi === 'hapus') {
        $id_detail = filter_var($_POST['id_detail'] ?? null, FILTER_VALIDATE_INT);

        if ($id_detail === false || $id_detail === null || $id_detail <= 0) {
            $pesan = 'Komponen yang dipilih tidak valid.';
            $jenis_pesan = 'error';
        } else {
            try {
                $stmt = $koneksi->prepare(
                    "DELETE FROM detail_kotak WHERE id = ? AND id_kotak = ?"
                );
                $stmt->execute([$id_detail, $id_kotak]);

                if ($stmt->rowCount() === 0) {
                    throw new RuntimeException('Komponen tidak ditemukan pada kotak ini.');
                }

                header('Location: detail_kotak.php?id_kotak=' . $id_kotak . '&status=komponen_dihapus');
                exit;
            } catch (PDOException $e) {
                error_log('Gagal menghapus isi kotak: ' . $e->getMessage());
                $pesan = 'Gagal menghapus komponen dari kotak.';
                $jenis_pesan = 'error';
            } catch (RuntimeException $e) {
                $pesan = $e->getMessage();
                $jenis_pesan = 'error';
            }
        }
    } elseif ($aksi === 'tambah') {
        $id_komponen = (int) ($_POST['id_komponen'] ?? 0);
        $jumlah = filter_var($_POST['jumlah'] ?? null, FILTER_VALIDATE_INT);

        if ($id_komponen <= 0 || $jumlah === false || $jumlah === null || $jumlah <= 0) {
            $pesan = 'Pilih komponen dan jumlah yang valid.';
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
    } else {
        $pesan = 'Aksi tidak dikenali.';
        $jenis_pesan = 'error';
    }
}

if (isset($_GET['status'])) {
    $pesan_status = [
        'berhasil' => 'Komponen berhasil ditambahkan ke kotak.',
        'jumlah_diperbarui' => 'Jumlah komponen berhasil diperbarui.',
        'komponen_dihapus' => 'Komponen berhasil dihapus dari kotak.',
    ];

    if (isset($pesan_status[$_GET['status']])) {
        $pesan = $pesan_status[$_GET['status']];
        $jenis_pesan = 'success';
    }
}

if (isset($_GET['berhasil'])) {
    $pesan = 'Komponen berhasil ditambahkan ke kotak.';
    $jenis_pesan = 'success';
}

$isi_kotak = [];

if ($id_kotak > 0) {
    $stmt = $koneksi->prepare(
        "SELECT dk.id, k.nama_komponen, k.satuan, k.gambar_path, dk.jumlah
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

.pratinjau-komponen, .gambar-komponen {
    width: 72px;
    height: 72px;
    object-fit: cover;
    border-radius: 12px;
    background: #dce5e3;
}

.pratinjau-komponen {
    display: none;
    margin: 0 0 12px;
}

.tanpa-gambar {
    color: #617675;
    font-size: 13px;
}

.form-ubah-jumlah label {
    margin: 0;
    font-size: 12px;
    white-space: nowrap;
}

.kolom-aksi {
    min-width: 230px;
}

.form-ubah-jumlah {
    display: flex;
    align-items: center;
    gap: 8px;
    margin: 0;
}

.form-ubah-jumlah input {
    width: 88px;
    max-width: none;
    margin: 0;
    padding: 10px 12px;
}

.form-ubah-jumlah button,
.form-hapus button {
    margin: 0;
    padding: 10px 14px;
}

.form-hapus {
    margin: 8px 0 0;
}

.form-hapus button {
    background: #a83232;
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
                    <input type="hidden" name="aksi" value="tambah">

                    <label for="id_komponen">Nama Komponen</label>

                    <select name="id_komponen" id="id_komponen" required>
                        <option value="">-- Pilih Komponen --</option>

                        <?php foreach ($daftar_komponen as $komponen): ?>
                            <option value="<?= $komponen['id'] ?>" data-gambar="<?= aman($komponen['gambar_path'] ?? '') ?>">
                                <?= aman($komponen['nama_komponen']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <div id="informasi-gambar-komponen" aria-live="polite">
                        <p id="pesan-gambar-komponen" class="tanpa-gambar">Pilih komponen untuk melihat gambarnya.</p>
                        <img id="pratinjau-komponen" class="pratinjau-komponen" alt="Pratinjau komponen yang dipilih">
                    </div>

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
                            <th>Gambar</th>
                            <th>Komponen</th>
                            <th>Jumlah</th>
                            <th>Satuan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if (count($isi_kotak) > 0): ?>
                            <?php foreach ($isi_kotak as $i => $item): ?>
                                <tr>
                                    <td><?= $i + 1 ?></td>
                                    <td>
                                        <?php if (!empty($item['gambar_path'])): ?>
                                            <img class="gambar-komponen" src="<?= aman($item['gambar_path']) ?>" alt="<?= aman($item['nama_komponen']) ?>">
                                        <?php else: ?>
                                            <span class="tanpa-gambar">Belum ada</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= aman($item['nama_komponen']) ?></td>
                                    <td>
                                        <form method="POST" class="form-ubah-jumlah">
                                            <input type="hidden" name="aksi" value="ubah_jumlah">
                                            <input type="hidden" name="id_kotak" value="<?= $id_kotak ?>">
                                            <input type="hidden" name="id_detail" value="<?= aman($item['id']) ?>">
                                            <label class="tanpa-gambar" for="jumlah-<?= aman($item['id']) ?>">Jumlah baru</label>
                                            <input
                                                type="number"
                                                id="jumlah-<?= aman($item['id']) ?>"
                                                name="jumlah"
                                                value="<?= aman($item['jumlah']) ?>"
                                                min="1"
                                                required
                                                aria-label="Jumlah <?= aman($item['nama_komponen']) ?>"
                                            >
                                            <button type="submit">Simpan</button>
                                        </form>
                                    </td>
                                    <td><?= aman($item['satuan']) ?></td>
                                    <td class="kolom-aksi">
                                        <form
                                            method="POST"
                                            class="form-hapus"
                                            onsubmit="return confirm('Hapus komponen ini dari kotak?')"
                                        >
                                            <input type="hidden" name="aksi" value="hapus">
                                            <input type="hidden" name="id_kotak" value="<?= $id_kotak ?>">
                                            <input type="hidden" name="id_detail" value="<?= aman($item['id']) ?>">
                                            <button type="submit">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6">Belum ada komponen di kotak ini.</td>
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

<script>
const pilihanKomponen = document.getElementById('id_komponen');
if (pilihanKomponen) {
    pilihanKomponen.addEventListener('change', function () {
        const gambar = this.selectedOptions[0]?.dataset.gambar || '';
        const pratinjau = document.getElementById('pratinjau-komponen');
        const pesan = document.getElementById('pesan-gambar-komponen');

        if (!this.value) {
            pratinjau.removeAttribute('src');
            pratinjau.style.display = 'none';
            pesan.textContent = 'Pilih komponen untuk melihat gambarnya.';
            pesan.style.display = 'block';
        } else if (gambar) {
            pratinjau.src = gambar;
            pratinjau.style.display = 'block';
            pesan.style.display = 'none';
        } else {
            pratinjau.removeAttribute('src');
            pratinjau.style.display = 'none';
            pesan.textContent = 'Komponen ini belum memiliki gambar.';
            pesan.style.display = 'block';
        }
    });
}
</script>
</body>
</html>
