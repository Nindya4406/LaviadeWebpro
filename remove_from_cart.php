<?php
//session_start();
include "./users/check_login.php";
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Silakan login terlebih dahulu']);
    exit;
}

if (!isset($_POST['cart_id'])) {
    echo json_encode(['success' => false, 'message' => 'Data tidak lengkap']);
    exit;
}

include 'dbconfig.php';

$cart_id = (int)$_POST['cart_id'];

$stmt = $conn->prepare("DELETE FROM keranjang WHERE keranjang_id = ? AND user_id = ?");
$stmt->bind_param("ii", $cart_id, $_SESSION['user_id']);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Item berhasil dihapus dari keranjang']);
} else {
    echo json_encode(['success' => false, 'message' => 'Gagal menghapus item dari keranjang']);
}

$stmt->close();
$conn->close();
?>