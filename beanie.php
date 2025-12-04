<?php
session_start();

include("../dbconfig.php");

// 2. VALIDASI PARAMETER ID
if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("ID produk harus diberikan!");
}

$id_produk = $_GET['id'];

// 3. AMBIL DATA PRODUK DENGAN PREPARED STATEMENT
$stmt = $conn->prepare("SELECT * FROM produk WHERE produk_id = ?");
$stmt->bind_param("i", $id_produk);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Produk tidak ditemukan.");
}

$produk = $result->fetch_assoc();
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($produk['nama_produk']); ?> - LAVIADE</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
        .slide-in {
            animation: slide-in 0.5s forwards;
        }
        @keyframes slide-in {
            from { transform: translateX(100%); }
            to { transform: translateX(0); }
        }
    </style>
</head>
<body class="bg-gray-50 font-sans text-gray-800">
    

<!-- Navbar -->
<nav class="fixed top-0 left-0 right-0 z-40 flex justify-between items-center p-2 bg-white">
    <div>
        <button onclick="history.back()" class="text-black hover:text-black mr-4">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-6 h-6">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
            </svg>
        </button>
    </div>
    <a href="Home.html"><img src="aset/png logo.png" class="object-cover mx-auto top-0 h-14 w-14"></a>
    <div class="flex space-x-4 items-center">
        <button onclick="toggleCart()" class="hover:scale-105">
            <svg xmlns="http://www.w3.org/2000/svg" width="35" height="35" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M5 4h1.5L9 16m0 0h8m-8 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4Zm8 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4Zm-8.5-3h9.25L19 7H7.312"/>
            </svg>
        </button>
        <a href="<?php echo isset($_SESSION['user_id']) ? 'tampilan_user.php' : 'Login.html'; ?>" class="hover:scale-105">
            <svg xmlns="http://www.w3.org/2000/svg" width="37" height="37" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-width="1.5" d="M7 17v1a1 1 0 0 0 1 1h8a1 1 0 0 0 1-1v-1a3 3 0 0 0-3-3h-4a3 3 0 0 0-3 3Zm8-9a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
            </svg>
        </a>
    </div>
</nav>

<!-- Sidebar Notifikasi -->
<div id="notifSidebar" class="fixed right-0 top-0 h-full w-1/3 bg-white shadow-lg p-6 transform translate-x-full transition-transform duration-300 z-50">
    <div class="flex justify-between items-center mb-4">
        <h2 class="text-xl font-bold">Your Cart</h2>
        <button onclick="closeSidebar()" class="text-gray-600 hover:text-gray-900">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>
    <div id="notifContent" class="mb-4"></div>
    <button onclick="viewCart()" class="w-full bg-yellow-500 text-white px-4 py-2 rounded">View my cart</button>
</div>

<!-- Detail Produk -->
<section class="container mx-auto px-6 py-12 grid grid-cols-1 md:grid-cols-2 gap-8 mt-11">
    <div>
        <img src="../uploads/<?php echo htmlspecialchars($produk['gambar_produk']); ?>"
             alt="Produk ID <?php echo $produk['produk_id']; ?> - <?php echo htmlspecialchars($produk['nama_produk']); ?>"
             title="Produk ID <?php echo $produk['produk_id']; ?>"
             data-id="<?php echo $produk['produk_id']; ?>"
             class="rounded-lg shadow-xl w-full">
    </div>

    <div>
        <p class="text-xs <?php echo ($produk['stok'] > 0) ? 'bg-green-600' : 'bg-red-600'; ?> text-white px-2 py-1 rounded inline-block mb-2">
            <?php echo ($produk['stok'] > 0) ? 'In Stock' : 'Out of Stock'; ?>
        </p>
        <h1 class="text-3xl font-bold mb-2">
            <?php echo htmlspecialchars($produk['nama_produk']); ?> (ID: <?php echo $produk['produk_id']; ?>)
        </h1>
        <p class="text-lg text-black font-semibold">Rp <?php echo number_format($produk['harga'], 0, ',', '.'); ?></p>

        <p class="text-sm text-gray-600 mb-2">Size:</p>
        <div class="flex space-x-4 mb-4">
            <button class="size-button px-4 py-2 rounded border hover:bg-gray-800 hover:text-white" data-size="M">M</button>
            <button class="size-button px-4 py-2 rounded border hover:bg-gray-800 hover:text-white" data-size="L">L</button>
            <button class="size-button px-4 py-2 rounded border hover:bg-gray-800 hover:text-white" data-size="XL">XL</button>
        </div>

        <div class="flex items-center space-x-4 mb-6">
            <button id="addToCartButton"
                    data-id="<?php echo $produk['produk_id']; ?>"
                    onclick="addToCart()" 
                    class="flex-1 bg-black text-white py-3 rounded-lg hover:bg-gray-800 transition"
                    <?php echo ($produk['stok'] <= 0) ? 'disabled' : ''; ?>>
                <?php echo ($produk['stok'] > 0) ? 'Add to Cart' : 'Out of Stock'; ?>
            </button>
            <button onclick="buyNow('<?php echo htmlspecialchars($produk['nama_produk']); ?>', <?php echo (int)$produk['harga']; ?>)" class="flex-1 bg-white border border-black py-3 rounded-lg hover:bg-gray-200 transition" <?php echo ($produk['stok'] <= 0) ? 'disabled' : ''; ?>>
                Buy It Now
            </button>
            <a href="<?php echo isset($_SESSION['user_id']) ? 'add_to_wishlist.php?produk_id='.$produk['produk_id'] : '../users/login.php'; ?>" class="p-2 rounded-full border hover:bg-pink-100">
                <i class="fa fa-heart text-gray-500 hover:text-pink-500 text-xl"></i>
            </a>
        </div>

        <div class="text-sm text-gray-600 space-y-1 mb-6">
            <?php echo nl2br(htmlspecialchars($produk['deskripsi'])); ?>
            <p class="mt-2 text-gray-500">Product ID: <?php echo $produk['produk_id']; ?></p>
        </div>

        <div class="text-sm text-gray-600">
            <p>Delivery:</p>
            <p>Shipped within 24 hours. Weight: 250-500g</p>
        </div>
    </div>
</section>

<script>
    let cart = [];
    let selectedSize = null;

    document.querySelectorAll('.size-button').forEach(button => {
        button.addEventListener('click', function() {
            selectedSize = this.getAttribute('data-size');
            document.getElementById('addToCartButton').disabled = false;
            document.querySelectorAll('.size-button').forEach(btn => btn.classList.remove('bg-gray-800', 'text-white'));
            this.classList.add('bg-gray-800', 'text-white');
        });
    });

    function addToCart() {
    if (!selectedSize) {
        alert('Please select a size before adding to cart.');
        return;
    }

    const productId = <?php echo $produk['produk_id']; ?>;
    const size = selectedSize;

    // Kirim data ke server menggunakan AJAX
    fetch('add_to_cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `produk_id=${productId}&size=${size}`
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }
        return response.text();
    })
    .then(data => {
        // Update UI setelah berhasil menambahkan ke keranjang
        const product = {
            name: '<?php echo addslashes($produk['nama_produk']); ?>',
            price: <?php echo (int)$produk['harga']; ?>,
            image: '../uploads/<?php echo addslashes($produk['gambar_produk']); ?>',
            quantity: 1,
            size: selectedSize,
            id: <?php echo $produk['produk_id']; ?>
        };
        showNotification(product);
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Gagal menambahkan ke keranjang. Silakan coba lagi atau login terlebih dahulu.');
        window.location.href = 'Login.html';
    });
}

        const product = {
            name: '<?php echo addslashes($produk['nama_produk']); ?>',
            price: <?php echo (int)$produk['harga']; ?>,
            image: '../uploads/<?php echo addslashes($produk['gambar_produk']); ?>',
            quantity: 1,
            size: selectedSize,
            id: <?php echo $produk['produk_id']; ?>
        };

        cart.push(product);
        showNotification(product);
        updateCartUI();
    }

    function showNotification(product) {
        const notifContent = document.getElementById('notifContent');
        notifContent.innerHTML = `
            <div class="flex justify-between items-center border-b pb-4 mb-4">
                <img src="${product.image}" alt="${product.name}" class="w-12 h-12 object-cover">
                <div class="ml-4">
                    <h3 class="font-bold">${product.name} (Size: ${product.size})</h3>
                    <p>Rp ${product.price.toLocaleString('id-ID')}</p>
                    <small>ID: ${product.id}</small>
                </div>
            </div>
        `;
        const notifSidebar = document.getElementById('notifSidebar');
        notifSidebar.classList.add('slide-in');
        notifSidebar.style.transform = 'translateX(0)';

        setTimeout(() => {
            notifSidebar.style.transform = 'translateX(100%)';
        }, 3000);
    }

    function closeSidebar() {
        document.getElementById('notifSidebar').style.transform = 'translateX(100%)';
    }

    function viewCart() {
        window.location.href = "keranjang.php";
        closeSidebar();
    }

    function updateCartUI() {
        const notifContent = document.getElementById('notifContent');
        notifContent.innerHTML = '';
        cart.forEach(item => {
            notifContent.innerHTML += `
                <div class="flex justify-between items-center border-b pb-4 mb-4">
                    <img src="${item.image}" alt="${item.name}" class="w-12 h-12 object-cover">
                    <div class="ml-4">
                        <h3 class="font-bold">${item.name} (${item.size})</h3>
                        <p>Rp ${item.price.toLocaleString('id-ID')}</p>
                        <small>ID: ${item.id}</small>
                    </div>
                </div>
            `;
        });
    }

    function toggleCart() {
        const notifSidebar = document.getElementById('notifSidebar');
        notifSidebar.style.transform = (notifSidebar.style.transform === 'translateX(0%)') ? 'translateX(100%)' : 'translateX(0%)';
    }

    function buyNow(name, price) {
        alert(`Langsung beli: ${name} dengan harga Rp ${price.toLocaleString('id-ID')}`);
    }
</script>

</body>
</html>
