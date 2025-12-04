<?php
session_start();
include '../dbconfig.php'; // Pastikan ini adalah path yang benar ke file koneksi database Anda
include "./users/check_login.php";
// Cek apakah pengguna sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Cek apakah ada data yang dikirimkan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['wishlist_id'])) {
    $wishlist_id = $_POST['wishlist_id'];

    // Hapus data dari tabel wishlist
    $query = "DELETE FROM wishlist WHERE wishlist_id = ? AND user_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ii", $wishlist_id, $_SESSION['user_id']);

    if ($stmt->execute()) {
        // Redirect ke halaman wishlist dengan pesan sukses
        header("Location: wishlist.php?success=1");
        exit();
    } else {
        // Tampilkan pesan error
        echo "Error: " . $stmt->error;
    }
}
?>