<?php
session_start();

// Validasi login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../users/login.php");
    exit;
}

include 'dbconfig.php';

$user_id = (int)$_SESSION['user_id'];

// Ambil data wishlist
$query = "SELECT w.*, p.nama_produk, p.harga, p.gambar_produk, p.stok, 
                 bd.harga_diskon, bd.mulai_diskon, bd.selesai_diskon
          FROM wishlist w
          JOIN produk p ON w.produk_id = p.produk_id
          LEFT JOIN barang_diskon bd ON p.produk_id = bd.produk_id 
              AND CURDATE() BETWEEN bd.mulai_diskon AND bd.selesai_diskon
          WHERE w.user_id = ?
          ORDER BY w.tanggal_ditambahkan DESC";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$wishlist_items = $stmt->get_result();
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Wishlist - LAVIADE</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
</head>
<body class="bg-gray-50">
    <?php include "layout/Navbar.php" ?>

    <main class="container mx-auto px-4 py-8">
        <h1 class="text-2xl font-bold mb-6 mt-20">Wishlist Saya</h1>
        
        <?php if ($wishlist_items->num_rows > 0): ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
                <?php while ($item = $wishlist_items->fetch_assoc()): ?>
                    <div class="bg-white rounded-lg shadow overflow-hidden hover:shadow-lg transition">
                        <a href="product.php?id=<?= $item['produk_id'] ?>">
                            <img src="./uploads/<?= htmlspecialchars($item['gambar_produk']) ?>" 
                                 alt="<?= htmlspecialchars($item['nama_produk']) ?>" 
                                 class="w-full h-64 object-cover">
                        </a>
                        <div class="p-4">
                            <h3 class="font-medium text-lg mb-1">
                                <a href="product.php?id=<?= $item['produk_id'] ?>">
                                    <?= htmlspecialchars($item['nama_produk']) ?>
                                </a>
                            </h3>
                            <p class="text-gray-600 mb-2">Rp <?= number_format($item['harga_diskon'] ?? $item['harga'], 0, ',', '.') ?></p>
                            <div class="flex justify-between items-center">
                                <button onclick="window.location.href='product.php?id=<?= $item['produk_id'] ?>'" 
                                        class="text-sm bg-black text-white px-3 py-1 rounded hover:bg-gray-800">
                                    Lihat Produk
                                </button>
                                <button onclick="removeFromWishlist(<?= $item['wishlist_id'] ?>)" 
                                        class="text-red-500 hover:text-red-700">
                                    <i class="fa fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="text-center py-12">
                <i class="fa fa-heart text-5xl text-gray-300 mb-4"></i>
                <p class="text-xl text-gray-600 mb-4">Wishlist Anda kosong</p>
                <a href="shopAll.php" class="bg-black text-white px-6 py-2 rounded-lg hover:bg-gray-800 transition">
                    Mulai Belanja
                </a>
            </div>
        <?php endif; ?>
    </main>

    <script>
        function removeFromWishlist(wishlistId) {
            if (confirm('Apakah Anda yakin ingin menghapus item ini dari wishlist?')) {
                fetch('remove_from_wishlist.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `wishlist_id=${wishlistId}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert(data.message);
                    }
                });
            }
        }
    </script>

    <?php include "layout/footer.html" ?>
</body>
</html>