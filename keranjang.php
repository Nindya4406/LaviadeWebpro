<?php
//session_start();
include "./users/check_login.php";
// Validasi login
if (!isset($_SESSION['user_id'])) {
    header("Location: Login.html");
    exit;
}

include 'dbconfig.php';

$user_id = (int)$_SESSION['user_id'];

// Ambil data keranjang
$query = "SELECT k.*, p.nama_produk, p.harga, p.gambar_produk, p.stok, 
                 bd.harga_diskon, bd.mulai_diskon, bd.selesai_diskon
          FROM keranjang k
          JOIN produk p ON k.produk_id = p.produk_id
          LEFT JOIN barang_diskon bd ON p.produk_id = bd.produk_id 
              AND CURDATE() BETWEEN bd.mulai_diskon AND bd.selesai_diskon
          WHERE k.user_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$cart_items = $stmt->get_result();
$stmt->close();

// Hitung total
$total = 0;
$cart_count = $cart_items->num_rows;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang Belanja - LAVIADE</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
</head>
<body class="bg-gray-50">
    <?php include "layout/Navbar.php" ?>

    <main class="container mx-auto px-4 mt-20 py-8">
        <h1 class="text-2xl font-bold mb-6">Keranjang Belanja</h1>
        
        <?php if ($cart_count > 0): ?>
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <div class="lg:col-span-2">
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex items-center mb-4">
                            <input type="checkbox" id="select-all" class="mr-2" onclick="toggleSelectAll()">
                            <label for="select-all" class="text-sm font-medium">Pilih Semua</label>
                        </div>
                        <?php while ($item = $cart_items->fetch_assoc()): 
                            // Pastikan quantity ada, jika tidak set default ke 1
                           $quantity = isset($item['jumlah']) ? (int)$item['jumlah'] : 1;
                            $price = ($item['harga_diskon'] ?? $item['harga']);
                            $subtotal = $price * $quantity;
                            $total += $subtotal;
                        ?>
                            <div class="flex items-center border-b pb-4 mb-4">
                                <input type="checkbox" 
                                       class="mr-4 item-checkbox" 
                                       data-keranjang-id="<?= $item['keranjang_id'] ?>" 
                                       data-subtotal="<?= $subtotal ?>" 
                                       onchange="updateSummary()">
                                <img src="./Uploads/<?= htmlspecialchars($item['gambar_produk']) ?>" 
                                     alt="<?= htmlspecialchars($item['nama_produk']) ?>" 
                                     class="w-20 h-20 object-cover rounded">
                                
                                <div class="ml-4 flex-1">
                                    <h3 class="font-medium"><?= htmlspecialchars($item['nama_produk']) ?></h3>
                                    <p class="text-sm text-gray-600">Size: <?= htmlspecialchars($item['size']) ?></p>
                                    <p class="text-sm text-gray-600">Stok: <?= $item['stok'] ?></p>
                                    <p class="font-semibold">Rp <?= number_format($price, 0, ',', '.') ?></p>
                                    
                                    <div class="flex items-center mt-2">
                                      <button onclick="updateQuantity(<?= $item['keranjang_id'] ?>, 'decrease')" 
        class="px-2 py-1 bg-gray-200 rounded-l" <?= ($quantity <= 1) ? 'disabled' : '' ?>>
    -
</button>
<span class="px-4 py-1 bg-gray-100"><?= $quantity ?></span>
<button onclick="updateQuantity(<?= $item['keranjang_id'] ?>, 'increase')" 
        class="px-2 py-1 bg-gray-200 rounded-r" <?= ($quantity >= $item['stok']) ? 'disabled' : '' ?>>
    +
</button>
                                        <!-- Tombol trash yang dimodifikasi -->
                                        <button onclick="removeItem(<?= $item['keranjang_id'] ?>)" 
                                                class="ml-4 text-red-500 hover:text-red-700">
                                            <i class="fa fa-trash"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                </div>
                
                <div>
                    <div class="bg-white rounded-lg shadow p-6">
                        <h2 class="text-lg font-bold mb-4">Ringkasan Belanja</h2>
                        <div class="flex justify-between mb-2">
                            <span>Total Harga (<span id="selected-count">0</span> item)</span>
                            <span>Rp <span id="selected-total">0</span></span>
                        </div>
                        <div class="flex justify-between mb-4">
                            <span>Ongkos Kirim</span>
                            <span>Gratis</span>
                        </div>
                        <div class="border-t pt-4 mb-4">
                            <div class="flex justify-between font-bold">
                                <span>Total</span>
                                <span>Rp <span id="selected-total-final">0</span></span>
                            </div>
                        </div>
                        <button onclick="checkout()" class="w-full bg-black text-white py-3 rounded-lg hover:bg-gray-800 transition" id="checkout-btn" disabled>
                            Checkout
                        </button>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="text-center py-12">
                <i class="fa fa-shopping-cart text-5xl text-gray-300 mb-4"></i>
                <p class="text-xl text-gray-600 mb-4">Keranjang belanja Anda kosong</p>
                <a href="index.php" class="bg-black text-white px-6 py-2 rounded-lg hover:bg-gray-800 transition">
                    Lanjutkan Belanja
                </a>
            </div>
        <?php endif; ?>
    </main>

    <script>
        function updateQuantity(cartId, action) {
    fetch('update_cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `cart_id=${cartId}&action=${action}`
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert(data.message); // Tampilin pesan error spesifik
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Terjadi kesalahan saat memperbarui jumlah. Silakan coba lagi.');
    });
}

        // Fungsi removeItem yang dimodifikasi
        function removeItem(cartId) {
            if (confirm('Apakah Anda yakin ingin menghapus item ini dari keranjang?')) {
                fetch('remove_from_cart.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `cart_id=${cartId}`
                })
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert(data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Terjadi kesalahan saat menghapus item. Silakan coba lagi.');
                });
            }
        }

        function toggleSelectAll() {
            const selectAllCheckbox = document.getElementById('select-all');
            const checkboxes = document.querySelectorAll('.item-checkbox');
            checkboxes.forEach(checkbox => {
                checkbox.checked = selectAllCheckbox.checked;
            });
            updateSummary();
        }

        function updateSummary() {
            const checkboxes = document.querySelectorAll('.item-checkbox');
            let selectedCount = 0;
            let selectedTotal = 0;

            checkboxes.forEach(checkbox => {
                if (checkbox.checked) {
                    selectedCount++;
                    selectedTotal += parseFloat(checkbox.dataset.subtotal);
                }
            });

            document.getElementById('selected-count').textContent = selectedCount;
            document.getElementById('selected-total').textContent = selectedTotal.toLocaleString('id-ID');
            document.getElementById('selected-total-final').textContent = selectedTotal.toLocaleString('id-ID');
            document.getElementById('checkout-btn').disabled = selectedCount === 0;
        }

        function checkout() {
            const checkboxes = document.querySelectorAll('.item-checkbox:checked');
            if (checkboxes.length === 0) {
                alert('Pilih setidaknya satu item untuk checkout.');
                return;
            }

            const selectedIds = Array.from(checkboxes).map(checkbox => checkbox.dataset.keranjangId);
            // Kirim data ke halaman checkout melalui form atau URL
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'checkout.php';
            
            selectedIds.forEach(id => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'selected_items[]';
                input.value = id;
                form.appendChild(input);
            });

            document.body.appendChild(form);
            form.submit();
        }
    </script>

    <?php include "layout/footer.html" ?>
</body>
</html>