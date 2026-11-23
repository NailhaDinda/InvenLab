<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

function hanyaAdmin()
{
    if ($_SESSION['role'] !== 'admin') {
        http_response_code(403);
        exit('Akses ditolak. Anda tidak memiliki izin.');
    }
}
