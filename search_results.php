<?php
// Aktifkan error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

include 'dbconfig.php'; // Pastikan koneksi database sudah benar
$search_query = $_GET['query'] ?? '';
if (empty($search_query)) {
    header("Location: /index.php");
    exit();
}

// Query pencarian
$sql = "SELECT p.*, 
               bd.diskon_persen, 
               bd.harga_diskon,
               bd.mulai_diskon,
               bd.selesai_diskon
        FROM produk p
        LEFT JOIN barang_diskon bd ON p.produk_id = bd.produk_id 
            AND CURDATE() BETWEEN bd.mulai_diskon AND bd.selesai_diskon
        WHERE p.nama_produk LIKE ? OR p.deskripsi LIKE ?";

$stmt = mysqli_prepare($conn, $sql);
$search_param = "%$search_query%";
mysqli_stmt_bind_param($stmt, "ss", $search_param, $search_param);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

include __DIR__ . '/layout/Navbar.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hasil Pencarian - Laviade</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
        .product-card {
            transition: all 0.3s ease;
        }
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        .price-cut {
            text-decoration: line-through;
            color: #999;
        }
        .discount-badge {
            background-color: #ef4444;
            color: white;
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
            border-radius: 9999px;
            position: absolute;
            top: 0.5rem;
            right: 0.5rem;
        }
        .sold-out {
            background: #000;
            color: white;
            padding: 2px 8px;
            font-size: 12px;
            position: absolute;
            top: 0.5rem;
            left: 0.5rem;
            z-index: 10;
        }
    </style>
</head>
<body class="bg-gray-100">
    <main class="mt-20"> <!-- Margin top untuk navbar fixed -->
        <div class="container mx-auto px-4 py-8">
            <h1 class="text-2xl font-bold mb-8 text-center">Hasil Pencarian: "<?= htmlspecialchars($search_query) ?>"</h1>
            
            <?php if (mysqli_num_rows($result) > 0): ?>
                <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
                    <?php while ($row = mysqli_fetch_assoc($result)): ?>
                        <a href="product.php?id=<?= $row['produk_id'] ?>" class="product-card bg-white p-4 rounded-md shadow-md block relative">
                            <!-- Sold Out Label -->
                            <?php if ($row['stok'] <= 0): ?>
                                <span class="sold-out">SOLD OUT</span>
                            <?php endif; ?>
                            
                            <!-- Discount Badge -->
                            <?php if (!empty($row['diskon_persen'])): ?>
                                <span class="discount-badge">-<?= $row['diskon_persen'] ?>%</span>
                            <?php endif; ?>
                            
                            <!-- Product Image -->
                            <img src="uploads/<?= $row['gambar_produk'] ?>" 
                                 alt="<?= $row['nama_produk'] ?>" 
                                 class="w-full aspect-square object-cover mb-3 rounded">
                            
                            <!-- Product Info -->
                            <h3 class="text-sm font-medium"><?= $row['nama_produk'] ?></h3>
                            
                            <!-- Price -->
                            <?php if (!empty($row['harga_diskon']) && $row['harga_diskon'] < $row['harga']): ?>
                                <p class="text-xs price-cut">Rp <?= number_format($row['harga'], 0, ',', '.') ?></p>
                                <p class="text-sm font-bold text-black">Rp <?= number_format($row['harga_diskon'], 0, ',', '.') ?></p>
                            <?php else: ?>
                                <p class="text-sm font-bold">Rp <?= number_format($row['harga'], 0, ',', '.') ?></p>
                            <?php endif; ?>
                            
                        </a>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="text-center py-12">
                    <p class="text-gray-500 text-lg mb-4">Produk tidak ditemukan</p>
                    <a href="index.php" class="bg-black text-white px-4 py-2 rounded inline-block hover:bg-gray-800 transition">
                        Kembali ke Beranda
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <script>
    function addToCart(produkId) {
        fetch('add_to_cart.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'produk_id=' + produkId
        })
        .then(response => response.json())
        .then(data => {
            if(data.success) {
                alert('Produk ditambahkan ke keranjang!');
                const cartCount = document.getElementById('cart-count');
                if(cartCount) cartCount.innerText = parseInt(cartCount.innerText) + 1;
            } else {
                alert(data.message);
            }
        });
    }
    </script>

    <?php include './layout/footer.html' ?>
</body>
</html>