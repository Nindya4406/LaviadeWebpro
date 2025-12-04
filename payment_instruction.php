<?php
session_start();
include 'dbconfig.php';
include './users/check_login.php';

if (!isset($_GET['order_id']) || !isset($_GET['kode_pembayaran'])) {
    header("Location: cart.php");
    exit;
}

$order_id = (int)$_GET['order_id'];
$kode_pembayaran = $_GET['kode_pembayaran'];
$user_id = (int)$_SESSION['user_id'];

// Ambil informasi pembayaran
$query = "SELECT p.metode_pembayaran, o.order_date
          FROM pembayaran p
          JOIN orders o ON p.order_id = o.order_id
          WHERE p.order_id = ? AND o.user_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instruksi Pembayaran - LAVIADE</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <?php include "layout/Navbar.php"; ?>
    <main class="container mx-auto px-4 py-8">
        <h1 class="text-2xl font-bold mb-6">Instruksi Pembayaran</h1>
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-lg font-bold">Pesanan #<?php echo htmlspecialchars($order_id); ?></h2>
            <p class="text-gray-600">Tanggal: <?php echo htmlspecialchars($result['order_date']); ?></p>
            <p class="text-gray-600">Metode Pembayaran: <?php echo htmlspecialchars($result['metode_pembayaran']); ?></p>
            <h3 class="text-lg font-bold mt-4">Kode Pembayaran</h3>
            <p class="text-xl font-mono"><?php echo htmlspecialchars($kode_pembayaran); ?></p>
            <h3 class="text-lg font-bold mt-4">Instruksi</h3>
            <?php if ($result['metode_pembayaran'] === 'transfer'): ?>
                <p>Transfer ke rekening berikut:</p>
                <p>Bank: BCA</p>
                <p>No. Rekening: 123-456-789</p>
                <p>Atas Nama: LAVIADE</p>
                <p>Gunakan kode pembayaran sebagai referensi.</p>
            <?php else: // credit_card sebagai proxy untuk VA ?>
                <p>Lakukan pembayaran melalui Virtual Account:</p>
                <p>Bank: BNI</p>
                <p>No. Virtual Account: <?php echo htmlspecialchars($kode_pembayaran); ?></p>
                <p>Atas Nama: LAVIADE</p>
            <?php endif; ?>
            <p class="mt-4">Harap lakukan pembayaran dalam 24 jam.</p>
            <a href="user_profil.php" class="mt-4 inline-block bg-black text-white px-6 py-2 rounded-md">Kembali ke Profil</a>
        </div>
    </main>
    <?php include "layout/footer.html"; ?>
</body>
</html>
<?php
$stmt->close();
$conn->close();
?>