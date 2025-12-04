<?php
//session_start();
include 'dbconfig.php';
include "./users/check_login.php";
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Silakan login terlebih dahulu']);
    exit;
}

if (!isset($_POST['produk_id']) || empty($_POST['produk_id'])) {
    echo json_encode(['success' => false, 'message' => 'Produk ID tidak valid']);
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$produk_id = (int)$_POST['produk_id'];

// Cek apakah produk sudah ada di wishlist
$check = $conn->prepare("SELECT * FROM wishlist WHERE user_id = ? AND produk_id = ?");
$check->bind_param("ii", $user_id, $produk_id);
$check->execute();
$result = $check->get_result();

if ($result->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'Produk sudah ada di wishlist']);
    exit;
}

// Tambahkan ke wishlist
$stmt = $conn->prepare("INSERT INTO wishlist (user_id, produk_id) VALUES (?, ?)");
$stmt->bind_param("ii", $user_id, $produk_id);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Gagal menambahkan ke wishlist']);
}

$stmt->close();
$conn->close();
?>