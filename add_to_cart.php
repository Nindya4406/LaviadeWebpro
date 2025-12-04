<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false, 
        'message' => 'Silakan login terlebih dahulu',
        'redirect' => 'Login.html'
    ]);
    exit;
}

if (!isset($_POST['produk_id']) || !isset($_POST['size'])) {
    echo json_encode([
        'success' => false, 
        'message' => 'Data produk tidak lengkap'
    ]);
    exit;
}

include 'dbconfig.php';

$produk_id = (int)$_POST['produk_id'];
$size = $_POST['size'];
$user_id = (int)$_SESSION['user_id'];

// 1. Cek stok produk
$stmt = $conn->prepare("SELECT stok FROM produk WHERE produk_id = ?");
$stmt->bind_param("i", $produk_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode([
        'success' => false, 
        'message' => 'Produk tidak ditemukan'
    ]);
    exit;
}

$produk = $result->fetch_assoc();
if ($produk['stok'] <= 0) {
    echo json_encode([
        'success' => false, 
        'message' => 'Stok produk habis'
    ]);
    exit;
}

// 2. Cek item yang sudah ada di keranjang
$stmt = $conn->prepare("SELECT keranjang_id, jumlah FROM keranjang 
                       WHERE user_id = ? AND produk_id = ? AND size = ?");
$stmt->bind_param("iis", $user_id, $produk_id, $size);
$stmt->execute();
$existing_item = $stmt->get_result();

if ($existing_item->num_rows > 0) {
    $item = $existing_item->fetch_assoc();
    $new_quantity = $item['jumlah'] + 1;
    
    // Cek stok sebelum update
    if ($new_quantity > $produk['stok']) {
        echo json_encode([
            'success' => false, 
            'message' => 'Stok tidak cukup untuk menambah jumlah'
        ]);
        exit;
    }
    
    $stmt = $conn->prepare("UPDATE keranjang SET jumlah = ? WHERE keranjang_id = ?");
    $stmt->bind_param("ii", $new_quantity, $item['keranjang_id']);
} else {
    $stmt = $conn->prepare("INSERT INTO keranjang (user_id, produk_id, size, jumlah) VALUES (?, ?, ?, 1)");
    $stmt->bind_param("iis", $user_id, $produk_id, $size);
}

if ($stmt->execute()) {
    $stmt = $conn->prepare("SELECT nama_produk, harga, gambar_produk FROM produk WHERE produk_id = ?");
    $stmt->bind_param("i", $produk_id);
    $stmt->execute();
    $product_data = $stmt->get_result()->fetch_assoc();
    
    echo json_encode([
        'success' => true,
        'message' => 'Produk berhasil ditambahkan ke keranjang',
        'product' => [
            'name' => $product_data['nama_produk'],
            'price' => $product_data['harga'],
            'image' => $product_data['gambar_produk'],
            'size' => $size,
            'id' => $produk_id
        ]
    ]);
} else {
    echo json_encode([
        'success' => false, 
        'message' => 'Gagal menambahkan ke keranjang: ' . $conn->error
    ]);
}

$stmt->close();
$conn->close();
?>