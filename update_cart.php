<?php
session_start();
include 'dbconfig.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Silakan login terlebih dahulu']);
    exit;
}

if (!isset($_POST['cart_id']) || !isset($_POST['action'])) {
    echo json_encode(['success' => false, 'message' => 'Data tidak lengkap']);
    exit;
}

$cart_id = (int)$_POST['cart_id'];
$action = $_POST['action'];
$user_id = (int)$_SESSION['user_id'];

// Debug data received
error_log("Update Cart Request: cart_id=$cart_id, action=$action, user_id=$user_id");

$stmt = $conn->prepare("SELECT k.jumlah, p.stok, p.produk_id 
                       FROM keranjang k 
                       JOIN produk p ON k.produk_id = p.produk_id 
                       WHERE k.keranjang_id = ? AND k.user_id = ?");
$stmt->bind_param("ii", $cart_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Item tidak ditemukan']);
    exit;
}

$item = $result->fetch_assoc();
$quantity = (int)$item['jumlah'];
$stok = (int)$item['stok'];

// Debug sebelum update
error_log("Before Update - Quantity: $quantity, Stock: $stok, Action: $action");

if ($action === 'increase') {
    if ($quantity >= $stok) {
        echo json_encode([
            'success' => false,
            'message' => "Stok tidak cukup. Maksimal: $stok",
            'current_quantity' => $quantity,
            'product_stock' => $stok
        ]);
        exit;
    }
    $new_quantity = $quantity + 1;
} elseif ($action === 'decrease') {
    $new_quantity = $quantity - 1;
    if ($new_quantity < 1) {
        $new_quantity = 1;
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Aksi tidak valid']);
    exit;
}

// Debug setelah kalkulasi
error_log("After Update - New Quantity: $new_quantity");

$stmt = $conn->prepare("UPDATE keranjang SET jumlah = ? WHERE keranjang_id = ? AND user_id = ?");
$stmt->bind_param("iii", $new_quantity, $cart_id, $user_id);

if ($stmt->execute()) {
    echo json_encode([
        'success' => true,
        'message' => 'Jumlah berhasil diperbarui',
        'new_quantity' => $new_quantity
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Gagal memperbarui jumlah: ' . $conn->error
    ]);
}

$stmt->close();
$conn->close();
?>