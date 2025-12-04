<?php
session_start();
include 'dbconfig.php';
include './users/check_login.php';

if (!isset($_GET['order_id'])) {
    header("Location: cart.php");
    exit;
}

$order_id = (int)$_GET['order_id'];
$user_id = (int)$_SESSION['user_id'];

// Ambil detail pesanan
$query = "SELECT o.order_id, o.order_date, o.status, a.nama_penerima, a.jalan, a.no_telepon, a.catatan, k.nama_kurir, k.biaya_pengiriman, p.metode_pembayaran
          FROM orders o
          JOIN alamat a ON o.user_id = a.user_id
          JOIN kurir k ON a.kurir_id = k.kurir_id
          JOIN pembayaran p ON o.order_id = p.order_id
          WHERE o.order_id = ? AND o.user_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

// Ambil item pesanan
$query_items = "SELECT it.jumlah, it.harga, pr.nama_produk, pr.gambar_produk
                FROM item_transaksi it
                JOIN produk pr ON it.produk_id = pr.produk_id
                WHERE it.order_id = ?";
$stmt_items = $conn->prepare($query_items);
$stmt_items->bind_param("i", $order_id);
$stmt_items->execute();
$items = $stmt_items->get_result()->fetch_all(MYSQLI_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Konfirmasi Pesanan - LAVIADE</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <?php include "layout/Navbar.php"; ?>
    <main class="container mx-auto px-4 py-8">
        <h1 class="text-2xl font-bold mb-6">Konfirmasi Pesanan</h1>
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-lg font-bold">Pesanan #<?php echo htmlspecialchars($order['order_id']); ?></h2>
            <p class="text-gray-600">Status: <?php echo htmlspecialchars($order['status']); ?></p>
            <p class="text-gray-600">Tanggal: <?php echo htmlspecialchars($order['order_date']); ?></p>
            <p class="text-gray-600">Metode Pembayaran: <?php echo htmlspecialchars($order['metode_pembayaran']); ?></p>
            <h3 class="text-lg font-bold mt-4">Detail Pengiriman</h3>
            <p>Nama Penerima: <?php echo htmlspecialchars($order['nama_penerima']); ?></p>
            <p>Alamat: <?php echo htmlspecialchars($order['jalan']); ?></p>
            <p>No. Telepon: <?php echo htmlspecialchars($order['no_telepon']); ?></p>
            <p>Catatan: <?php echo htmlspecialchars($order['catatan'] ?? 'Tidak ada'); ?></p>
            <p>Kurir: <?php echo htmlspecialchars($order['nama_kurir']); ?> (Rp <?php echo number_format($order['biaya_pengiriman'], 0, ',', '.'); ?>)</p>
            <h3 class="text-lg font-bold mt-4">Item Pesanan</h3>
            <?php foreach ($items as $item): ?>
                <div class="flex items-center justify-between border-b py-2">
                    <div class="flex items-center">
                        <img src="./Uploads/<?php echo htmlspecialchars($item['gambar_produk']); ?>" alt="Produk" class="w-12 h-12 object-cover rounded">
                        <div class="ml-4">
                            <p class="font-medium"><?php echo htmlspecialchars($item['nama_produk']); ?></p>
                            <p class="text-sm text-gray-600"><?php echo $item['jumlah']; ?> x Rp <?php echo number_format($item['harga'], 0, ',', '.'); ?></p>
                        </div>
                    </div>
                    <p>Rp <?php echo number_format($item['harga'] * $item['jumlah'], 0, ',', '.'); ?></p>
                </div>
            <?php endforeach; ?>
            <a href="user_profil.php" class="mt-4 inline-block bg-black text-white px-6 py-2 rounded-md">Kembali ke Profil</a>
        </div>
    </main>
    <?php include "layout/footer.html"; ?>
</body>
</html>
<?php
$stmt->close();
$stmt_items->close();
$conn->close();
?>