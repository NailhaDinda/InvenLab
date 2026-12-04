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

Jika database sudah pernah dibuat sebelum fitur gambar komponen ditambahkan, jalankan migrasi satu kali pada MySQL:

```sql
ALTER TABLE komponen ADD COLUMN gambar_path VARCHAR(255) NULL AFTER satuan;
```

File migrasi tersedia di `db/migrations/001_gambar_komponen.sql`. Instalasi database baru sudah mendapatkan kolom ini dari `db/init.sql`. Gambar yang diunggah disimpan di `src/uploads/komponen` dan ikut bertahan di folder proyek.

### 7. Pengguna
Aplikasi memiliki dua jenis pengguna:
- Admin: mengelola seluruh data inventaris dan transaksi.
- Mahasiswa: mengakses fitur peminjaman kotak komponen.

