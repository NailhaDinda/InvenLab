# InvenLab
## Sistem Inventaris dan Peminjaman Kotak Komponen Praktikum

### 1. Deskripsi Proyek
InvenLab merupakan aplikasi berbasis web untuk mengelola inventaris dan peminjaman kotak komponen praktikum di laboratorium. Aplikasi ini membantu admin mengelola data kotak, komponen, peminjaman, pengembalian, serta pemeriksaan kondisi komponen.

### 2. Fitur Aplikasi
- Login dan logout berdasarkan hak akses pengguna.
- Dashboard inventaris.
- Pengelolaan data kotak komponen.
- Pengelolaan daftar komponen.
- Pengaturan isi setiap kotak.
- Peminjaman kotak komponen.
- Pengembalian dan pemeriksaan kondisi komponen.
- Tindak lanjut komponen rusak atau hilang.
- Pembatasan akses antara admin dan mahasiswa.

### 3. Teknologi yang Digunakan
- PHP 8.4
- MySQL 8.4
- HTML
- Docker
- Docker Compose
- Apache Web Server

### 4. Menjalankan Aplikasi

Pastikan Docker Desktop sudah berjalan.

Buka terminal pada folder proyek, kemudian jalankan:

```bash
docker compose up -d --build
```

Periksa status container:

```bash
docker compose ps
```

Buka aplikasi melalui browser:

```text
http://localhost:8081
```

### 5. Menghentikan Aplikasi

Untuk menghentikan container tanpa menghapus data database:

```bash
docker compose down
```

Untuk menjalankan kembali aplikasi:

```bash
docker compose up -d
```

### 6. Database
Database menggunakan MySQL 8.4 dan dikelola melalui Docker Compose. Data database disimpan menggunakan named volume agar tetap tersedia ketika container dihentikan.

### 7. Pengguna
Aplikasi memiliki dua jenis pengguna:
- Admin: mengelola seluruh data inventaris dan transaksi.
- Mahasiswa: mengakses fitur peminjaman kotak komponen.

