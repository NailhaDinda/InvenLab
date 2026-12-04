
-- Tabel 1: Data kotak praktikum
CREATE TABLE kotak (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nomor_kotak VARCHAR(20) NOT NULL UNIQUE,
    status ENUM('tersedia', 'dipinjam', 'perlu_diperiksa')
        NOT NULL DEFAULT 'tersedia'
) ENGINE=InnoDB;

-- Tabel 2: Daftar jenis komponen
CREATE TABLE komponen (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_komponen VARCHAR(100) NOT NULL UNIQUE,
    satuan VARCHAR(30) NOT NULL DEFAULT 'buah',
    gambar_path VARCHAR(255) NULL
) ENGINE=InnoDB;

-- Tabel 3: Isi komponen setiap kotak
CREATE TABLE detail_kotak (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_kotak INT NOT NULL,
    id_komponen INT NOT NULL,
    jumlah INT UNSIGNED NOT NULL,

    UNIQUE (id_kotak, id_komponen),

    FOREIGN KEY (id_kotak) REFERENCES kotak(id),
    FOREIGN KEY (id_komponen) REFERENCES komponen(id),

    CHECK (jumlah > 0)
) ENGINE=InnoDB;

-- Tabel 4: Riwayat peminjaman kotak
CREATE TABLE peminjaman (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_kotak INT NOT NULL,
    nama_peminjam VARCHAR(100) NOT NULL,
    nim VARCHAR(30) NOT NULL,
    tanggal_pinjam DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    tanggal_kembali DATETIME NULL,
    status ENUM('dipinjam', 'dikembalikan')
        NOT NULL DEFAULT 'dipinjam',

    FOREIGN KEY (id_kotak) REFERENCES kotak(id),

    INDEX idx_status (status),
    INDEX idx_nim (nim)
) ENGINE=InnoDB;

-- Tabel 5: Hasil pemeriksaan ketika kotak dikembalikan
CREATE TABLE detail_pengembalian (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_peminjaman INT NOT NULL,
    id_komponen INT NOT NULL,
    jumlah_awal INT UNSIGNED NOT NULL,
    jumlah_baik INT UNSIGNED NOT NULL DEFAULT 0,
    jumlah_rusak INT UNSIGNED NOT NULL DEFAULT 0,
    jumlah_hilang INT UNSIGNED NOT NULL DEFAULT 0,
    catatan TEXT NULL,

    UNIQUE (id_peminjaman, id_komponen),

    FOREIGN KEY (id_peminjaman) REFERENCES peminjaman(id),
    FOREIGN KEY (id_komponen) REFERENCES komponen(id),

    CHECK (
        jumlah_baik + jumlah_rusak + jumlah_hilang = jumlah_awal
    )
) ENGINE=InnoDB;
