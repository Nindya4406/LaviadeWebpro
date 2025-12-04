<?php
session_start();
include '../dbconfig.php';

// Periksa apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Silakan login terlebih dahulu']);
    exit;
}

// Validasi ID produk
if (!isset($_POST['produk_id']) || empty($_POST['produk_id'])) {
    echo json_encode(['success' => false, 'message' => 'ID produk tidak valid']);
    exit;
}

$user_id = $_SESSION['user_id'];
$produk_id = (int)$_POST['produk_id'];

// Hapus dari wishlist
$stmt = $conn->prepare("DELETE FROM wishlist WHERE user_id = ? AND produk_id = ?");
$stmt->bind_param("ii", $user_id, $produk_id);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Berhasil dihapus dari wishlist']);
} else {
    echo json_encode(['success' => false, 'message' => 'Gagal menghapus dari wishlist: ' . $conn->error]);
}

$stmt->close();
$conn->close();
?>