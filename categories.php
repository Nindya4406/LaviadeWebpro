<?php
require 'dbconfig.php'; // Menggunakan require untuk memastikan file ada

// Ambil data kategori spesifik (Celana, Hoodie, Kaos, Outer)
$stmt = $conn->prepare("
    SELECT kategori_id, nama_kategori 
    FROM kategori 
    WHERE nama_kategori IN ('Celana', 'Hoodie', 'Kaos', 'Outer')
    ORDER BY FIELD(nama_kategori, 'Celana', 'Hoodie', 'Kaos', 'Outer')
");
$stmt->execute();
$result = $stmt->get_result();
$kategori_list = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Ambil produk untuk setiap kategori (batasi 3 produk per kategori)
$produk_per_kategori = [];
foreach ($kategori_list as $kategori) {
    $stmt = $conn->prepare("
        SELECT produk_id, nama_produk, harga, gambar_produk, stok
        FROM produk
        WHERE kategori_id = ? AND stok > 0
        LIMIT 3
    ");
    $stmt->bind_param("i", $kategori['kategori_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $produk_per_kategori[$kategori['kategori_id']] = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

// Peta gambar statis untuk keempat kategori
$image_map = [
    'Celana' => 'aset/CELANA.png',
    'Hoodie' => 'aset/HOODIE (Boxy Fit)1.png',
    'Kaos' => 'aset/PNG.png',
    'Outer' => 'aset/SWEATER KNIT1.png'
];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kategori - Laviade</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
        .product-card {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .product-card:hover {
            transform: scale(1.05);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Navbar -->
    <nav id="navbar" class="fixed top-0 left-0 right-0 z-40 flex justify-between items-center p-2 bg-white shadow-md">
        <div class="relative">
            <!-- Tombol Kembali -->
            <button onclick="history.back()" class="text-black hover:text-gray-700">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-6 h-6">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
            </button>
        </div>
        
        <!-- Logo -->
        <a href="Home.html"><img src="aset/png logo.png" class="object-cover mx-auto top-0 h-14 w-14"></a>
        
        <!-- Tombol Navbar -->
        <div class="flex space-x-4 items-center">
            <a href="keranjang.php" class="flex items-center transition duration-300 hover:scale-105">
                <svg class="text-black" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="35" height="35" fill="none" viewBox="0 0 24 24">
                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M5 4h1.5L9 16m0 0h8m-8 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4Zm8 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4Zm-8.5-3h9.25L19 7H7.312"/>
                </svg>
            </a>
            <a href="Login.html" class="flex items-center transition duration-300 hover:scale-105">
                <svg class="text-black" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="37" height="37" fill="none" viewBox="0 0 24 24">
                    <path stroke="currentColor" stroke-width="1.5" d="M7 17v1a1 1 0 0 0 1 1h8a1 1 0 0 0 1-1v-1a3 3 0 0 0-3-3h-4a3 3 0 0 0-3 3Zm8-9a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                </svg>
            </a>
        </div>
    </nav>

    <!-- Kategori Produk -->
    <div class="container mx-auto px-4 mt-24 py-8">
        <h1 class="text-2xl font-bold mb-6">Kategori Produk</h1>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            <?php if (empty($kategori_list)): ?>
                <p class="col-span-full text-center text-gray-600">Kategori belum tersedia.</p>
            <?php else: ?>
                <?php foreach ($kategori_list as $kategori): ?>
                    <div class="card bg-white border border-gray-200 p-6 rounded-lg shadow-md transition duration-300 hover:scale-105">
                        <h3 class="font-bold text-xl mb-4"><?php echo htmlspecialchars($kategori['nama_kategori']); ?></h3>
                        <img src="<?php echo htmlspecialchars($image_map[$kategori['nama_kategori']] ?? 'aset/PNG.png'); ?>" 
                             alt="<?php echo htmlspecialchars($kategori['nama_kategori']); ?>" 
                             class="w-full h-48 object-cover rounded-md mb-4">
                        
                        <!-- Daftar Produk -->
                        <div class="space-y-4">
                            <?php if (!empty($produk_per_kategori[$kategori['kategori_id']])): ?>
                                <?php foreach ($produk_per_kategori[$kategori['kategori_id']] as $produk): ?>
                                    <a href="product.php?id=<?php echo htmlspecialchars($produk['produk_id']); ?>" 
                                       class="product-card flex items-center bg-gray-100 p-3 rounded-md border border-gray-200">
                                        <img src="./Uploads/<?php echo htmlspecialchars($produk['gambar_produk'] ?? 'default.png'); ?>" 
                                             alt="<?php echo htmlspecialchars($produk['nama_produk']); ?>" 
                                             class="w-16 h-16 object-cover rounded mr-3">
                                        <div>
                                            <h4 class="font-semibold text-sm"><?php echo htmlspecialchars($produk['nama_produk']); ?></h4>
                                            <p class="text-sm text-gray-600">Rp <?php echo number_format($produk['harga'], 0, ',', '.'); ?></p>
                                            <p class="text-xs text-gray-500">Stok: <?php echo $produk['stok']; ?></p>
                                        </div>
                                    </a>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="text-sm text-gray-600">Belum ada produk di kategori ini.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-black text-gray-300 mt-10 py-10">
        <div class="container mx-auto px-4 grid grid-cols-1 md:grid-cols-3 gap-8">
            <!-- Tentang Kami -->
            <div>
                <h2 class="text-white text-lg font-bold mb-4">Tentang Kami</h2>
                <p class="text-sm leading-relaxed">
                    Laviade adalah brand fashion yang menghadirkan produk berkualitas dengan desain modern. Kami percaya pada gaya hidup yang unik dan inspiratif.
                </p>
            </div>
            <!-- Kontak Kami -->
            <div>
                <h2 class="text-white text-lg font-bold mb-4">Kontak Kami</h2>
                <ul class="text-sm space-y-2">
                    <li><i class="fa fa-phone-alt"></i> +62 81251156</li>
                    <li><i class="fa fa-envelope"></i> laviade.com</li>
                    <li><i class="fa fa-map-marker-alt"></i> Bandung, Indonesia</li>
                </ul>
            </div>
            <!-- Media Sosial -->
            <div class="flex flex-col items-center text-center p-0 m-0">
                <h2 class="text-white text-lg font-bold mb-4">Ikuti Kami</h2>
                <ul class="flex space-x-4 p-0 m-0">
                    <li>
                        <a href="https://www.instagram.com/laviade.studio" target="_blank" class="text-gray-400 hover:text-white transition">
                            <i class="fa fa-instagram text-2xl"></i>
                        </a>
                    </li>
                    <li>
                        <a href="https://www.facebook.com/laviade" target="_blank" class="text-gray-400 hover:text-white transition">
                            <i class="fa fa-facebook text-2xl"></i>
                        </a>
                    </li>
                    <li>
                        <a href="https://www.twitter.com/laviade" target="_blank" class="text-gray-400 hover:text-white transition">
                            <i class="fa fa-twitter text-2xl"></i>
                        </a>
                    </li>
                </ul>
            </div>
        </div>
        <!-- Hak Cipta -->
        <div class="w-full text-center mt-10">
            © 2025 Laviade. Hak Dilindungi.
        </div>
    </footer>
</body>
</html>