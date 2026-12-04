-- Jalankan sekali pada database yang sudah dibuat sebelum fitur gambar ditambahkan.
ALTER TABLE komponen
    ADD COLUMN gambar_path VARCHAR(255) NULL AFTER satuan;
