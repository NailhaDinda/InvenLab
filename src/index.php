<?php
require_once 'auth.php';
require_once 'koneksi.php';

// Menghitung jumlah seluruh kotak
$total = $koneksi->query(
    "SELECT COUNT(*) FROM kotak"
)->fetchColumn();

// Menghitung kotak tersedia
$tersedia = $koneksi->query(
    "SELECT COUNT(*) FROM kotak WHERE status = 'tersedia'"
)->fetchColumn();

// Menghitung kotak yang sedang dipinjam
$dipinjam = $koneksi->query(
    "SELECT COUNT(*) FROM kotak WHERE status = 'dipinjam'"
)->fetchColumn();

// Menghitung kotak yang perlu diperiksa
$periksa = $koneksi->query(
    "SELECT COUNT(*) FROM kotak WHERE status = 'perlu_diperiksa'"
)->fetchColumn();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>InvenLab - Inventaris Laboratorium</title>

    <style>
     
* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
    font-family: 'Segoe UI', Arial, sans-serif;
}

body {
    background: #dce5e3;
    color: #173f40;
}

/* HEADER */
header {
    background: #073f42;
    color: white;
    margin: 18px 25px;
    padding: 25px 35px;
    border-radius: 22px;
    box-shadow: 7px 7px 16px rgba(29, 65, 63, 0.2);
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

/* AKUN */
.account {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-top: 22px;
    padding-top: 17px;
    border-top: 1px solid rgba(255,255,255,0.2);
}

.account span {
    font-size: 14px;
}

.account a {
    color: #073f42;
    background: #dce5e3;
    padding: 10px 22px;
    border-radius: 20px;
    text-decoration: none;
    font-weight: bold;
    font-size: 13px;
}

.account a:hover {
    background: white;
}

/* KONTEN UTAMA */
main {
    max-width: 1250px;
    margin: auto;
    padding: 25px 35px;
}

.welcome {
    margin-bottom: 28px;
}

.welcome h2 {
    color: #073f42;
    font-size: 25px;
    margin-bottom: 8px;
}

.welcome p {
    color: #617776;
    font-size: 14px;
}

/* KARTU STATISTIK */
.cards {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 20px;
}

.card {
    background: #e7eeec;
    padding: 25px;
    border-radius: 20px;
    box-shadow:
        7px 7px 15px rgba(29, 65, 63, 0.13),
        -6px -6px 14px rgba(255, 255, 255, 0.75);
    transition: 0.2s;
}

.card:hover {
    transform: translateY(-4px);
}

.card p {
    color: #617776;
    font-size: 14px;
    margin-bottom: 15px;
}

.card h3 {
    font-size: 35px;
    color: #073f42;
}

/* MENU */
.menu {
    margin-top: 32px;
    background: #e7eeec;
    padding: 28px;
    border-radius: 22px;
    box-shadow:
        7px 7px 15px rgba(29, 65, 63, 0.13),
        -6px -6px 14px rgba(255, 255, 255, 0.75);
}

.menu h3 {
    color: #073f42;
    font-size: 19px;
    margin-bottom: 22px;
}

.menu-list {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 17px;
}

.menu-list a {
    display: flex;
    align-items: center;
    min-height: 75px;
    background: #073f42;
    color: white;
    padding: 18px;
    border-radius: 15px;
    text-decoration: none;
    font-size: 14px;
    font-weight: 600;
    box-shadow: 4px 4px 9px rgba(29, 65, 63, 0.15);
    transition: 0.2s;
}

.menu-list a:hover {
    background: #176568;
    transform: translateY(-3px);
}

/* FOOTER */
footer {
    text-align: center;
    padding: 28px 15px;
    color: #617776;
    font-size: 13px;
}

/* RESPONSIVE */
@media (max-width: 850px) {
    .cards {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .menu-list {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 550px) {
    header {
        margin: 12px;
        padding: 22px;
    }

    main {
        padding: 20px 18px;
    }

    .cards {
        grid-template-columns: 1fr 1fr;
        gap: 12px;
    }

    .card {
        padding: 18px;
    }

    .card h3 {
        font-size: 28px;
    }

    .menu {
        padding: 20px;
    }

    .menu-list {
        grid-template-columns: 1fr;
    }

    .account {
        align-items: flex-start;
    }
}

    </style>
</head>

<body>

<header>
    <h1>InvenLab</h1>
    <p>Sistem Inventaris dan Peminjaman Kotak Komponen Praktikum</p>

    <div class="account">
        <span>
            Halo, <?= htmlspecialchars($_SESSION['nama']) ?>
            (<?= htmlspecialchars($_SESSION['role']) ?>)
        </span>
        <a href="logout.php">Logout</a>
    </div>
</header>

<main>

    <section class="welcome">
        <h2>Dashboard Inventaris</h2>
        <p>Selamat datang di sistem pengelolaan kotak komponen laboratorium.</p>
    </section>

    <section class="cards">

        <div class="card">
            <p>Total Kotak</p>
            <h3><?= $total ?></h3>
        </div>

        <div class="card">
            <p>Kotak Tersedia</p>
            <h3><?= $tersedia ?></h3>
        </div>

        <div class="card">
            <p>Sedang Dipinjam</p>
            <h3><?= $dipinjam ?></h3>
        </div>

        <div class="card">
            <p>Perlu Diperiksa</p>
            <h3><?= $periksa ?></h3>
        </div>

    </section>

    <section class="menu">
        <h3>Menu Pengelolaan</h3>
        
 	<div class="menu-list">
            <?php if ($_SESSION['role'] === 'admin'): ?>

            <a href="kotak.php">Data Kotak Komponen</a>
            <a href="komponen.php">Daftar Komponen</a>
            <a href="detail_kotak.php">Pengaturan Isi Kotak</a>
            <a href="peminjaman.php">Peminjaman Kotak</a>
            <a href="pengembalian.php">Pengembalian dan Pemeriksaan</a>
	    <a href="tindak_lanjut.php">Tindak Lanjut Pemeriksaan</a>

        <?php else: ?>

            <a href="peminjaman.php">Peminjaman Kotak</a>

        <?php endif; ?>

        </div>
    </section>       

</main>

<footer>
    InvenLab &copy; 2026 | Sistem Inventaris Laboratorium
</footer>

</body>
</html>
