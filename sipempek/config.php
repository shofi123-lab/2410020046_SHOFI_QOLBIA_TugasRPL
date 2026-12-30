<?php
session_start();
$conn = new mysqli("localhost", "root", "", "db_pempek_nikmat");
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

function rupiah($angka) {
    return "Rp " . number_format($angka, 0, ',', '.');
}

function checkLogin($role = null) {
    if (!isset($_SESSION['user'])) {
        header("Location: login.php");
        exit;
    }
    if ($role && $_SESSION['user']['role'] !== $role) {
        header("Location: index.php");
        exit;
    }
}
?>