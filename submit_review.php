<?php
session_start();
include 'dbconfig.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Silakan login untuk memberikan ulasan.']);
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$produk_id = isset($_POST['produk_id']) ? (int)$_POST['produk_id'] : 0;
$transaksi_id = isset($_POST['transaksi_id']) ? (int)$_POST['transaksi_id'] : null;
$rating = isset($_POST['rating']) ? (int)$_POST['rating'] : 0;
$komentar = isset($_POST['komentar']) ? trim($_POST['komentar']) : '';

if ($produk_id <= 0 || $rating < 1 || $rating > 5 || empty($komentar)) {
    echo json_encode(['success' => false, 'message' => 'Data ulasan tidak valid.']);
    exit;
}

// Periksa apakah transaksi valid dan statusnya completed
if ($transaksi_id) {
    $stmt = $conn->prepare("SELECT status FROM transaksi WHERE transaksi_id = ? AND user_id = ?");
    $stmt->bind_param("ii", $transaksi_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 0 || $result->fetch_assoc()['status'] !== 'completed') {
        echo json_encode(['success' => false, 'message' => 'Transaksi tidak valid atau belum selesai.']);
        exit;
    }
    $stmt->close();
}

// Simpan ulasan ke database
$stmt = $conn->prepare("INSERT INTO ulasan (user_id, produk_id, transaksi_id, rating, komentar, tanggal_ulasan) VALUES (?, ?, ?, ?, ?, NOW())");
$stmt->bind_param("iiisi", $user_id, $produk_id, $transaksi_id, $rating, $komentar);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Ulasan berhasil disimpan.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Gagal menyimpan ulasan ke database.']);
}

$stmt->close();
$conn->close();
?>