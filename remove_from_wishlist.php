<?php
session_start();
include 'dbconfig.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Silakan login terlebih dahulu']);
    exit;
}

if (!isset($_POST['wishlist_id']) && !isset($_POST['produk_id'])) {
    echo json_encode(['success' => false, 'message' => 'ID tidak valid']);
    exit;
}

$user_id = (int)$_SESSION['user_id'];

if (isset($_POST['wishlist_id'])) {
    // Hapus berdasarkan wishlist_id
    $wishlist_id = (int)$_POST['wishlist_id'];
    $stmt = $conn->prepare("DELETE FROM wishlist WHERE wishlist_id = ? AND user_id = ?");
    $stmt->bind_param("ii", $wishlist_id, $user_id);
} else {
    // Hapus berdasarkan produk_id
    $produk_id = (int)$_POST['produk_id'];
    $stmt = $conn->prepare("DELETE FROM wishlist WHERE produk_id = ? AND user_id = ?");
    $stmt->bind_param("ii", $produk_id, $user_id);
}

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Gagal menghapus dari wishlist']);
}

$stmt->close();
$conn->close();
?>