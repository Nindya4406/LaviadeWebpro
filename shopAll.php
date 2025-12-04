<?php 
include "dbconfig.php";
include "./users/check_login.php";
// SEARCH FUNCTIONALITY
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$query = "SELECT p.*, 
                 bd.diskon_persen, 
                 bd.harga_diskon,
                 bd.mulai_diskon,
                 bd.selesai_diskon
          FROM produk p
          LEFT JOIN barang_diskon bd ON p.produk_id = bd.produk_id 
              AND CURDATE() BETWEEN bd.mulai_diskon AND bd.selesai_diskon
          WHERE (p.nama_produk LIKE '%$search%' OR p.deskripsi LIKE '%$search%')
          AND p.stok > 0 
          ORDER BY p.produk_id DESC";
$result = mysqli_query($conn, $query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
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
    </style>
</head>
<body class="bg-gray-100 flex flex-col h-screen">
<?php include "./layout/Navbar.php" ?>


<div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6 mt-20 py-10">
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
<section>
<?php include "./layout/footer.html" ?>
    <script>
        // Toggle dropdown menu
        document.getElementById('sortButton').addEventListener('click', function () {
            const menu = document.getElementById('sortMenu');
            menu.classList.toggle('hidden');
        });

        // Close menu when clicking outside
        window.addEventListener('click', function (e) {
            const menu = document.getElementById('sortMenu');
            const button = document.getElementById('sortButton');
            if (!menu.contains(e.target) && !button.contains(e.target)) {
                menu.classList.add('hidden');
            }
        });
    </script>
</body>
</html>