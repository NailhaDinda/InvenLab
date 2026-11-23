
FROM php:8.4-apache

# Memasang ekstensi PHP untuk koneksi ke MySQL
RUN docker-php-ext-install pdo_mysql

# Mengaktifkan Apache rewrite module
RUN a2enmod rewrite

# Menentukan direktori aplikasi
WORKDIR /var/www/html
