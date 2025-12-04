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
          ORDER BY p.produk_id DESC LIMIT 12";
$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home Page</title>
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
<body class="bg-gray-100">
    <?php include "./layout/Navbar.php" ?>

    <main>
        <!-- Slider -->
        <div class="relative w-full overflow-hidden mt-11 top-5">
            <div class="slider-container flex transition-transform duration-700">
                <img src="aset/d.jpg" alt="Slide 1" class="w-full flex-shrink-0 object-cover" style="max-height: 700px;">
                <img src="aset/s.jpg" alt="Slide 2" class="w-full flex-shrink-0 object-cover" style="max-height: 700px;">
                <img src="aset/a.jpg" alt="Slide 3" class="w-full flex-shrink-0 object-cover" style="max-height: 700px;">
            </div>

            <div class="absolute top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 text-center text-white z-10 px-4">
                <h1 class="text-xl md:text-3xl font-bold mb-4 text-shadow" style="text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.5), 0 0 25px rgba(255, 255, 255, 0.5);">WELCOME TO LAVIADE<br>NEW PRODUCT OUT NOW</h1>

                <div class="flex flex-row justify-center space-x-4 mt-4 overflow-x-auto">
                    <a href="shopAll.php" class="min-w-32 h-10 bg-white bg-opacity-10 backdrop-filter backdrop-blur-md text-white border border-white px-4 py-2 rounded-sm transition duration-300 hover:bg-white hover:text-black hover:border-black text-sm md:text-base">
                        SHOP NOW
                    </a>
                    <a href="categories.php" class="min-w-32 h-10 bg-white bg-opacity-10 backdrop-filter backdrop-blur-md text-white border border-white px-4 py-2 rounded-sm transition duration-300 hover:bg-white hover:text-black hover:border-black text-sm md:text-base">
                        CATEGORIES
                    </a>
                </div>
            </div>

            <div class="absolute bottom-4 left-1/2 transform -translate-x-1/2 flex space-x-2">
                <button class="slide-btn w-3 h-3 rounded-full bg-white"></button>
                <button class="slide-btn w-3 h-3 rounded-full bg-gray-400"></button>
                <button class="slide-btn w-3 h-3 rounded-full bg-gray-400"></button>
            </div>
        </div>

        <!-- NEW PRODUCTS SECTION -->
        <h1 class="text-lg font-bold mb-4 mt-14 text-center">NEW PRODUCTS</h1>
        <div class="grid grid-cols-5 md:grid-cols-5 lg:grid-cols-4 gap-6 py-10">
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
    <script src="./js/home.js"></script>

    <?php include "layout/footer.html" ?>
</body>
</html>