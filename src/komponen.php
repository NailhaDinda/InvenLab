<?php
require_once 'auth.php';
hanyaAdmin();
require_once 'koneksi.php';

$pesan = '';
$jenis_pesan = '';

function simpanGambarKomponen($berkas) {
    if ($berkas['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Gambar gagal diunggah. Silakan coba lagi.');
    }

    if ($berkas['size'] > 2 * 1024 * 1024) {
        throw new RuntimeException('Ukuran gambar maksimal 2 MB.');
    }

    $info_gambar = @getimagesize($berkas['tmp_name']);
    $pemeriksa_mime = new finfo(FILEINFO_MIME_TYPE);
    $mime = $pemeriksa_mime->file($berkas['tmp_name']);
    $ekstensi_berdasarkan_mime = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    if (!$info_gambar || ($info_gambar['mime'] ?? '') !== $mime || !isset($ekstensi_berdasarkan_mime[$mime])) {
        throw new RuntimeException('Format gambar harus JPG, PNG, atau WebP.');
    }

    if ($info_gambar[0] > 6000 || $info_gambar[1] > 6000) {
        throw new RuntimeException('Dimensi gambar maksimal 6000 × 6000 piksel.');
    }

    $direktori_gambar = __DIR__ . '/uploads/komponen';
    if (!is_dir($direktori_gambar) && !mkdir($direktori_gambar, 0755, true) && !is_dir($direktori_gambar)) {
        throw new RuntimeException('Folder penyimpanan gambar tidak dapat dibuat.');
    }

    $nama_file = bin2hex(random_bytes(16)) . '.' . $ekstensi_berdasarkan_mime[$mime];
    if (!move_uploaded_file($berkas['tmp_name'], $direktori_gambar . '/' . $nama_file)) {
        throw new RuntimeException('Gambar gagal disimpan.');
    }

    return 'uploads/komponen/' . $nama_file;
}

function hapusGambarKomponen($path) {
    $awalan = 'uploads/komponen/';
    if (!is_string($path) || !str_starts_with($path, $awalan)) {
        return;
    }

    $nama_file = substr($path, strlen($awalan));
    if ($nama_file !== '' && basename($nama_file) === $nama_file) {
        @unlink(__DIR__ . '/' . $awalan . $nama_file);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? 'tambah';
    $nama = trim($_POST['nama_komponen'] ?? '');
    $satuan = trim($_POST['satuan'] ?? 'buah');
    $berkas_gambar = $_FILES['gambar'] ?? null;
    $path_gambar_baru = null;
    $id_komponen = filter_var($_POST['id_komponen'] ?? null, FILTER_VALIDATE_INT);

    if ($nama === '' || $satuan === '') {
        $pesan = 'Nama komponen dan satuan harus diisi.';
        $jenis_pesan = 'error';
    } elseif ($aksi === 'edit' && ($id_komponen === false || $id_komponen === null || $id_komponen <= 0)) {
        $pesan = 'Data komponen yang akan diedit tidak valid.';
        $jenis_pesan = 'error';
    } elseif (!in_array($aksi, ['tambah', 'edit'], true)) {
        $pesan = 'Aksi tidak dikenali.';
        $jenis_pesan = 'error';
    } else {
        try {
            if ($berkas_gambar && $berkas_gambar['error'] !== UPLOAD_ERR_NO_FILE) {
                $path_gambar_baru = simpanGambarKomponen($berkas_gambar);
            }

            if ($aksi === 'edit') {
                $stmt = $koneksi->prepare("SELECT gambar_path FROM komponen WHERE id = ?");
                $stmt->execute([$id_komponen]);
                $komponen_lama = $stmt->fetch();

                if (!$komponen_lama) {
                    throw new RuntimeException('Komponen tidak ditemukan.');
                }

                $path_gambar = $path_gambar_baru ?? $komponen_lama['gambar_path'];
                $stmt = $koneksi->prepare(
                    "UPDATE komponen
                     SET nama_komponen = ?, satuan = ?, gambar_path = ?
                     WHERE id = ?"
                );
                $stmt->execute([$nama, $satuan, $path_gambar, $id_komponen]);

                if ($path_gambar_baru && $komponen_lama['gambar_path']) {
                    hapusGambarKomponen($komponen_lama['gambar_path']);
                }

                header('Location: komponen.php?status=diperbarui');
                exit;
            }

            $stmt = $koneksi->prepare(
                "INSERT INTO komponen (nama_komponen, satuan, gambar_path)
                 VALUES (?, ?, ?)"
            );
            $stmt->execute([$nama, $satuan, $path_gambar_baru]);

            header('Location: komponen.php?berhasil=1');
            exit;
        } catch (PDOException $e) {
            if ($path_gambar_baru) {
                hapusGambarKomponen($path_gambar_baru);
            }
            error_log('Gagal menyimpan komponen: ' . $e->getMessage());
            if ($e->getCode() === '23000') {
                $pesan = 'Nama komponen sudah terdaftar.';
            } else {
                $pesan = $aksi === 'edit' ? 'Gagal mengedit komponen.' : 'Gagal menambahkan komponen.';
            }
            $jenis_pesan = 'error';
        } catch (RuntimeException $e) {
            if ($path_gambar_baru) {
                hapusGambarKomponen($path_gambar_baru);
            }
            $pesan = $e->getMessage();
            $jenis_pesan = 'error';
        }
    }
}

if (isset($_GET['berhasil'])) {
    $pesan = 'Komponen berhasil ditambahkan.';
    $jenis_pesan = 'success';
} elseif (($_GET['status'] ?? '') === 'diperbarui') {
    $pesan = 'Komponen berhasil diperbarui.';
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

.pratinjau-gambar, .gambar-komponen {
    width: 72px;
    height: 72px;
    object-fit: cover;
    border-radius: 12px;
    background: #dce5e3;
}

.pratinjau-gambar {
    display: none;
    margin: 0 0 14px;
}

.tanpa-gambar {
    color: #617675;
    font-size: 13px;
}

.edit-input {
    width: 100%;
    max-width: 220px;
    min-width: 110px;
    margin: 0;
    padding: 10px 12px;
}

.input-gambar-edit {
    max-width: 240px;
    padding: 8px;
    font-size: 12px;
}

.catatan-gambar-edit {
    display: block;
    margin: 6px 0;
    color: #617675;
    font-size: 12px;
}

.aksi-komponen {
    min-width: 260px;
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

        <form method="POST" enctype="multipart/form-data">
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

            <label for="gambar">Gambar Komponen <span class="tanpa-gambar">(opsional)</span></label>
            <input
                type="file"
                id="gambar"
                name="gambar"
                accept="image/jpeg,image/png,image/webp"
            >
            <img id="pratinjau-gambar" class="pratinjau-gambar" alt="Pratinjau gambar komponen">
            <small>Format JPG, PNG, atau WebP. Maksimal 2 MB.</small>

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
                    <th>Gambar</th>
                    <th>Nama Komponen</th>
                    <th>Satuan</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>
                <?php if (count($daftar_komponen) > 0): ?>
                    <?php foreach ($daftar_komponen as $i => $komponen): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td>
                                <img
                                    id="gambar-komponen-<?= aman($komponen['id']) ?>"
                                    class="gambar-komponen"
                                    src="<?= aman($komponen['gambar_path'] ?? '') ?>"
                                    alt="<?= aman($komponen['nama_komponen']) ?>"
                                    <?= empty($komponen['gambar_path']) ? 'hidden' : '' ?>
                                >
                                <span
                                    id="tanpa-gambar-<?= aman($komponen['id']) ?>"
                                    class="tanpa-gambar"
                                    <?= !empty($komponen['gambar_path']) ? 'hidden' : '' ?>
                                >Belum ada</span>
                            </td>
                            <td>
                                <input
                                    form="edit-komponen-<?= aman($komponen['id']) ?>"
                                    class="edit-input"
                                    type="text"
                                    name="nama_komponen"
                                    value="<?= aman($komponen['nama_komponen']) ?>"
                                    maxlength="100"
                                    required
                                    aria-label="Nama komponen"
                                >
                            </td>
                            <td>
                                <input
                                    form="edit-komponen-<?= aman($komponen['id']) ?>"
                                    class="edit-input"
                                    type="text"
                                    name="satuan"
                                    value="<?= aman($komponen['satuan']) ?>"
                                    maxlength="30"
                                    required
                                    aria-label="Satuan"
                                >
                            </td>
                            <td class="aksi-komponen">
                                <form
                                    id="edit-komponen-<?= aman($komponen['id']) ?>"
                                    method="POST"
                                    enctype="multipart/form-data"
                                >
                                    <input type="hidden" name="aksi" value="edit">
                                    <input type="hidden" name="id_komponen" value="<?= aman($komponen['id']) ?>">
                                </form>
                                <input
                                    form="edit-komponen-<?= aman($komponen['id']) ?>"
                                    class="edit-input input-gambar-edit"
                                    type="file"
                                    name="gambar"
                                    accept="image/jpeg,image/png,image/webp"
                                    data-komponen="<?= aman($komponen['id']) ?>"
                                    aria-label="Ganti gambar komponen"
                                >
                                <small class="catatan-gambar-edit">Pilih gambar baru jika ingin menggantinya.</small>
                                <button type="submit" form="edit-komponen-<?= aman($komponen['id']) ?>">Simpan perubahan</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5">Belum ada komponen.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </section>
</main>

<script>
document.getElementById('gambar').addEventListener('change', function () {
    const pratinjau = document.getElementById('pratinjau-gambar');
    const berkas = this.files[0];

    if (!berkas) {
        pratinjau.removeAttribute('src');
        pratinjau.style.display = 'none';
        return;
    }

    pratinjau.src = URL.createObjectURL(berkas);
    pratinjau.style.display = 'block';
});

document.querySelectorAll('input[type="file"][data-komponen]').forEach(function (input) {
    input.addEventListener('change', function () {
        const id = this.dataset.komponen;
        const gambar = document.getElementById('gambar-komponen-' + id);
        const pesan = document.getElementById('tanpa-gambar-' + id);
        const berkas = this.files[0];

        if (!berkas) {
            return;
        }

        gambar.src = URL.createObjectURL(berkas);
        gambar.hidden = false;
        pesan.hidden = true;
    });
});
</script>
</body>
</html>
