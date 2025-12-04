<?php
include "dbconfig.php";
include "./users/check_login.php";

// Ambil wishlist user (contoh id_user = 1)
$id_user = 1;
$sql = "SELECT w.id_wishlist, p.nama_produk, p.gambar, p.harga, w.tanggal
        FROM wishlist w
        JOIN produk p ON w.id_produk = p.id_produk
        WHERE w.id_user = $id_user";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Wishlist</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 p-6">
    <div class="max-w-4xl mx-auto bg-white shadow-lg rounded-lg p-6">
        <h1 class="text-2xl font-bold mb-4">Wishlist Saya</h1>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <?php while($row = $result->fetch_assoc()): ?>
                <div class="bg-gray-50 p-4 rounded shadow">
                    <img src="<?= $row['gambar'] ?>" alt="<?= $row['nama_produk'] ?>" class="w-full h-48 object-cover rounded mb-2">
                    <h2 class="text-xl font-semibold"><?= $row['nama_produk'] ?></h2>
                    <p class="text-gray-600">Rp<?= number_format($row['harga'], 0, ',', '.') ?></p>
                    <form method="POST" action="hapus_wishlist.php">
                        <input type="hidden" name="id_wishlist" value="<?= $row['id_wishlist'] ?>">
                        <button type="submit" class="mt-2 px-3 py-1 bg-red-500 text-white rounded hover:bg-red-600">Hapus</button>
                    </form>
                </div>
            <?php endwhile; ?>
        </div>
    </div>
</body>
</html>
