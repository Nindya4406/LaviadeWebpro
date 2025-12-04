<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false]);
    exit;
}

include 'dbconfig.php';

$user_id = (int)$_SESSION['user_id'];

$query = "SELECT SUM(jumlah) as total FROM keranjang WHERE user_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$total = $result->fetch_assoc()['total'] ?? 0;

echo json_encode([
    'success' => true,
    'count' => $total
]);

$stmt->close();
$conn->close();
?>