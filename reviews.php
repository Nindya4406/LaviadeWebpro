<?php
session_start();
include 'dbconfig.php';

// Validasi parameter produk_id
if (!isset($_GET['produk_id']) || empty($_GET['produk_id'])) {
    die("ID produk harus diberikan!");
}

$produk_id = (int)$_GET['produk_id'];

// Ambil data produk
$stmt = $conn->prepare("SELECT nama_produk FROM produk WHERE produk_id = ?");
$stmt->bind_param("i", $produk_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Produk tidak ditemukan.");
}

$produk = $result->fetch_assoc();
$stmt->close();

// Ambil ulasan dari pengguna yang telah membeli produk
$query = "SELECT u.ulasan_id, u.user_id, u.rating, u.komentar, u.tanggal, us.username 
          FROM ulasan u
          JOIN user us ON u.user_id = us.user_id
          JOIN item_transaksi it ON u.produk_id = it.produk_id
          JOIN transaksi t ON it.transaksi_id = t.transaksi_id
          WHERE u.produk_id = ? AND t.user_id = u.user_id AND t.status = 'completed'";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $produk_id);
$stmt->execute();
$reviews = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$conn->close();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ulasan - <?php echo htmlspecialchars($produk['nama_produk']); ?> - LAVIADE</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
</head>
<body class="bg-gray-50">
    <?php include "layout/Navbar.php"; ?>

    <main class="container mx-auto px-4 py-8">
        <h1 class="text-2xl font-bold mb-6">Ulasan untuk <?php echo htmlspecialchars($produk['nama_produk']); ?></h1>
        
        <?php if (count($reviews) > 0): ?>
            <div class="space-y-6">
                <?php foreach ($reviews as $review): ?>
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex items-center justify-between mb-4">
                            <div>
                                <p class="font-medium"><?php echo htmlspecialchars($review['username']); ?></p>
                                <p class="text-sm text-gray-600"><?php echo htmlspecialchars(date('d-m-Y H:i', strtotime($review['tanggal']))); ?></p>
                            </div>
                            <div class="flex items-center">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fa fa-star <?php echo $i <= $review['rating'] ? 'text-yellow-400' : 'text-gray-300'; ?>"></i>
                                <?php endfor; ?>
                            </div>
                        </div>
                        <p class="text-gray-600"><?php echo nl2br(htmlspecialchars($review['komentar'])); ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="text-center py-12">
                <i class="fa fa-comment-o text-5xl text-gray-300 mb-4"></i>
                <p class="text-xl text-gray-600 mb-4">Belum ada ulasan untuk produk ini.</p>
                <a href="product.php?id=<?php echo $produk_id; ?>" class="inline-block bg-black text-white px-6 py-2 rounded-lg hover:bg-gray-800 transition">Kembali ke Produk</a>
            </div>
        <?php endif; ?>
    </main>

    <?php include "layout/footer.html"; ?>
</body>
</html>