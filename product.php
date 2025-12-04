<?php
include 'dbconfig.php';
include "./users/check_login.php";

// Validasi parameter ID
if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("ID produk harus diberikan!");
}

$id_produk = (int)$_GET['id'];

// Ambil data produk dengan prepared statement
$stmt = $conn->prepare("
    SELECT p.*, 
           bd.diskon_persen, 
           bd.harga_diskon,
           bd.mulai_diskon,
           bd.selesai_diskon
    FROM produk p
    LEFT JOIN barang_diskon bd ON p.produk_id = bd.produk_id 
        AND CURDATE() BETWEEN bd.mulai_diskon AND bd.selesai_diskon
    WHERE p.produk_id = ?
");
$stmt->bind_param("i", $id_produk);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Produk tidak ditemukan.");
}

$produk = $result->fetch_assoc();
$stmt->close();

// Cek apakah produk ada di wishlist user
$in_wishlist = false;
if (isset($_SESSION['user_id'])) {
    $check_wishlist = $conn->prepare("SELECT * FROM wishlist WHERE user_id = ? AND produk_id = ?");
    $check_wishlist->bind_param("ii", $_SESSION['user_id'], $id_produk);
    $check_wishlist->execute();
    $in_wishlist = ($check_wishlist->get_result()->num_rows > 0);
    $check_wishlist->close();
}

// Ambil ulasan untuk produk ini
$stmt = $conn->prepare("
    SELECT u.username, ul.rating, ul.komentar, ul.tanggal_ulasan
    FROM ulasan ul
    JOIN user u ON ul.user_id = u.user_id
    WHERE ul.produk_id = ?
    ORDER BY ul.tanggal_ulasan DESC
");
$stmt->bind_param("i", $id_produk);
$stmt->execute();
$ulasan_result = $stmt->get_result();
$ulasan = $ulasan_result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Hitung rata-rata rating secara manual
$average_rating = 0;
if (count($ulasan) > 0) {
    $total_rating = array_sum(array_column($ulasan, 'rating'));
    $average_rating = $total_rating / count($ulasan);
}

// Cek apakah pengguna harus memberikan ulasan (dari profil_user.php)
$show_review_modal = isset($_GET['review']) && $_GET['review'] === 'true' && isset($_GET['transaksi_id']);
$transaksi_id = $show_review_modal ? (int)$_GET['transaksi_id'] : null;

// Tangani pesan sukses atau error dari submit_review.php
$success_message = $_GET['success'] ?? '';
$error_message = $_GET['error'] ?? '';

$conn->close();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($produk['nama_produk']); ?> - Laviade</title>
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
        .wishlist-icon {
            transition: all 0.3s ease;
        }
        .wishlist-icon.active {
            color: #ec4899;
            transform: scale(1.1);
        }
        .star-rating {
            color: #facc15;
        }
        .modal {
            display: <?php echo $show_review_modal ? 'flex' : 'none'; ?>;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }
        .modal-content {
            background-color: white;
            padding: 2rem;
            border-radius: 0.5rem;
            width: 90%;
            max-width: 500px;
        }
    </style>
</head>
<body class="bg-gray-50 font-sans text-gray-800">
    <!-- Navbar -->
    <?php include "./layout/Navbar.php" ?>

    <!-- Sidebar Notifikasi Cart -->
    <div id="notifSidebar" class="fixed right-0 top-0 h-full w-1/3 bg-white shadow-lg p-6 transform translate-x-full transition-transform duration-300 z-50">
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-xl font-bold">Keranjang Anda</h2>
            <button onclick="closeSidebar()" class="text-gray-600 hover:text-gray-900">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
        <div id="notifContent" class="mb-4"></div>
        <button onclick="viewCart()" class="w-full bg-yellow-500 text-white px-4 py-2 rounded">Lihat Keranjang</button>
    </div>

    <!-- Detail Produk -->
    <section class="container mx-auto px-6 py-12 grid grid-cols-1 md:grid-cols-2 gap-8 mt-11">
        <div>
            <img src="./Uploads/<?php echo htmlspecialchars($produk['gambar_produk']); ?>"
                 alt="Produk ID <?php echo $produk['produk_id']; ?> - <?php echo htmlspecialchars($produk['nama_produk']); ?>"
                 title="Produk ID <?php echo $produk['produk_id']; ?>"
                 data-id="<?php echo $produk['produk_id']; ?>"
                 class="rounded-lg shadow-xl w-full">
        </div>

        <div>
            <p class="text-xs <?php echo ($produk['stok'] > 0) ? 'bg-green-600' : 'bg-red-600'; ?> text-white px-2 py-1 rounded inline-block mb-2">
                <?php echo ($produk['stok'] > 0) ? 'Stok Tersedia' : 'Stok Habis'; ?>
            </p>
            <h1 class="text-3xl font-bold mb-2">
                <?php echo htmlspecialchars($produk['nama_produk']); ?> (ID: <?php echo $produk['produk_id']; ?>)
            </h1>
            <p class="text-lg text-black font-semibold">Rp <?php echo number_format($produk['harga_diskon'] ?? $produk['harga'], 0, ',', '.'); ?></p>

            <p class="text-sm text-gray-600 mb-2">Ukuran:</p>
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
                    <?php echo ($produk['stok'] > 0) ? 'Tambah ke Keranjang' : 'Stok Habis'; ?>
                </button>
                <button onclick="buyNow('<?php echo htmlspecialchars($produk['nama_produk']); ?>', <?php echo (int)($produk['harga_diskon'] ?? $produk['harga']); ?>)" class="flex-1 bg-white border border-black py-3 rounded-lg hover:bg-gray-200 transition" <?php echo ($produk['stok'] <= 0) ? 'disabled' : ''; ?>>
                    Beli Sekarang
                </button>
                <button id="wishlistButton" onclick="toggleWishlist()" class="p-2 rounded-full border hover:bg-pink-100 transition">
                    <i id="wishlistIcon" class="fa fa-heart wishlist-icon <?php echo $in_wishlist ? 'active text-pink-500' : 'text-gray-500'; ?> text-xl"></i>
                </button>
            </div>

            <div class="text-sm text-gray-600 space-y-1 mb-6">
                <?php echo nl2br(htmlspecialchars($produk['deskripsi'])); ?>
            </div>

            <div class="text-sm text-gray-600">
                <p>Pengiriman:</p>
                <p>Dikirim dalam 24 jam. Berat: 250-500g</p>
            </div>
        </div>
    </section>

    <!-- Bagian Ulasan -->
    <section class="container mx-auto px-6 py-8">
        <h2 class="text-2xl font-bold mb-6">Ulasan Produk</h2>
        <div class="bg-white rounded-lg shadow-md p-6">
            <?php if ($success_message): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6" role="alert">
                    <?php echo htmlspecialchars($success_message); ?>
                </div>
            <?php endif; ?>
            <?php if ($error_message): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6" role="alert">
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>

            <?php if (count($ulasan) > 0): ?>
                <!-- Rata-rata Rating -->
                <div class="mb-6">
                    <p class="text-lg font-semibold">Rata-rata Rating: 
                        <span class="star-rating">
                            <?php
                            $full_stars = floor($average_rating);
                            $half_star = ($average_rating - $full_stars) >= 0.5;
                            for ($i = 1; $i <= 5; $i++) {
                                if ($i <= $full_stars) {
                                    echo '<i class="fa fa-star"></i>';
                                } elseif ($half_star && $i == $full_stars + 1) {
                                    echo '<i class="fa fa-star-half-o"></i>';
                                } else {
                                    echo '<i class="fa fa-star-o"></i>';
                                }
                            }
                            ?>
                        </span>
                        (<?php echo number_format($average_rating, 1); ?> dari 5)
                    </p>
                    <p class="text-sm text-gray-600"><?php echo count($ulasan); ?> ulasan</p>
                </div>

                <!-- Daftar Ulasan -->
                <div class="space-y-6">
                    <?php foreach ($ulasan as $ulas): ?>
                        <div class="border-b pb-4">
                            <div class="flex items-center mb-2">
                                <p class="font-semibold"><?php echo htmlspecialchars($ulas['username']); ?></p>
                                <span class="ml-2 star-rating">
                                    <?php
                                    for ($i = 1; $i <= 5; $i++) {
                                        if ($i <= $ulas['rating']) {
                                            echo '<i class="fa fa-star"></i>';
                                        } else {
                                            echo '<i class="fa fa-star-o"></i>';
                                        }
                                    }
                                    ?>
                                </span>
                            </div>
                            <p class="text-sm text-gray-600 mb-1"><?php echo htmlspecialchars($ulas['komentar']); ?></p>
                            <p class="text-xs text-gray-500"><?php echo date('d-m-Y H:i', strtotime($ulas['tanggal_ulasan'])); ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="text-gray-600">Belum ada ulasan untuk produk ini.</p>
            <?php endif; ?>
        </div>
    </section>

    <!-- Modal untuk Ulasan -->
    <div id="reviewModal" class="modal">
        <div class="modal-content">
            <div class="flex justify-between items-center mb-4">
                <h2 id="modalTitle" class="text-xl font-bold">Beri Ulasan</h2>
                <button onclick="closeReviewModal()" class="text-gray-600 hover:text-gray-900">
                    <i class="fa fa-times"></i>
                </button>
            </div>
            <form id="reviewForm" action="submit_review.php" method="POST">
                <input type="hidden" name="produk_id" id="produkId">
                <input type="hidden" name="transaksi_id" id="transaksiId">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700">Rating</label>
                    <div class="flex space-x-1">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <button type="button" class="star-button" data-rating="<?php echo $i; ?>">
                                <i class="fa fa-star text-gray-300 text-xl"></i>
                            </button>
                        <?php endfor; ?>
                    </div>
                    <input type="hidden" name="rating" id="ratingInput" required>
                </div>
                <div class="mb-4">
                    <label for="komentar" class="block text-sm font-medium text-gray-700">Komentar</label>
                    <textarea name="komentar" id="komentar" rows="4" class="w-full px-3 py-2 border rounded-lg" placeholder="Tulis ulasan Anda..." required></textarea>
                </div>
                <div class="flex justify-end space-x-2">
                    <button type="button" onclick="closeReviewModal()" class="px-4 py-2 border rounded-lg hover:bg-gray-100">Batal</button>
                    <button type="submit" class="px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600">Kirim Ulasan</button>
                </div>
            </form>
        </div>
    </div>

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

        function toggleWishlist() {
            if (!<?php echo isset($_SESSION['user_id']) ? 'true' : 'false'; ?>) {
                window.location.href = 'Login.html';
                return;
            }

            const productId = <?php echo $produk['produk_id']; ?>;
            const isInWishlist = <?php echo $in_wishlist ? 'true' : 'false'; ?>;
            const action = isInWishlist ? 'remove' : 'add';
            const wishlistIcon = document.getElementById('wishlistIcon');

            wishlistIcon.classList.toggle('active');
            wishlistIcon.classList.toggle('text-pink-500');
            wishlistIcon.classList.toggle('text-gray-500');

            fetch(action === 'add' ? 'add_to_wishlist.php' : 'remove_from_wishlist.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `produk_id=${productId}`
            })
            .then(response => response.json())
            .then(data => {
                if (!data.success) {
                    wishlistIcon.classList.toggle('active');
                    wishlistIcon.classList.toggle('text-pink-500');
                    wishlistIcon.classList.toggle('text-gray-500');
                    alert(data.message || 'Gagal update wishlist');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                wishlistIcon.classList.toggle('active');
                wishlistIcon.classList.toggle('text-pink-500');
                wishlistIcon.classList.toggle('text-gray-500');
                alert('Gagal update wishlist. Silakan coba lagi.');
            });
        }

        function addToCart() {
            if (!selectedSize) {
                alert('Pilih ukuran terlebih dahulu sebelum menambah ke keranjang.');
                return;
            }

            const productId = <?php echo $produk['produk_id']; ?>;
            const size = selectedSize;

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
                return response.json();
            })
            .then(data => {
                if(data.success) {
                    const product = {
                        name: '<?php echo addslashes($produk['nama_produk']); ?>',
                        price: <?php echo (int)($produk['harga_diskon'] ?? $produk['harga']); ?>,
                        image: './Uploads/<?php echo addslashes($produk['gambar_produk']); ?>',
                        quantity: 1,
                        size: selectedSize,
                        id: <?php echo $produk['produk_id']; ?>
                    };
                    showNotification(product);
                } else {
                    alert(data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Gagal menambahkan ke keranjang. Silakan coba lagi atau login terlebih dahulu.');
                window.location.href = 'keranjang.php';
            });
        }

 function buyNow(productName, productPrice) {
    if (!<?php echo isset($_SESSION['user_id']) ? 'true' : 'false'; ?>) {
        alert('Anda harus login terlebih dahulu.');
        window.location.href = 'Login.html';
        return;
    }

    if (!selectedSize) {
        alert('Pilih ukuran terlebih dahulu sebelum membeli.');
        return;
    }

    const productId = <?php echo $produk['produk_id']; ?>;
    const size = selectedSize;
    const price = productPrice;
    const quantity = 1;

    // Tampilkan loading state
    const buyNowBtn = document.querySelector('button[onclick^="buyNow"]');
    const originalText = buyNowBtn.innerText;
    buyNowBtn.disabled = true;
    buyNowBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Memproses...';

    fetch('checkout.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `produk_id=${productId}&size=${size}&price=${price}&quantity=${quantity}&buy_now=1`
    })
    .then(response => {
        if (!response.ok) {
            return response.text().then(text => {
                throw new Error(`HTTP error! Status: ${response.status}, Response: ${text}`);
            });
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            // Langsung redirect tanpa showNotification
            window.location.href = `checkout.php?transaksi_id=${data.transaksi_id}`;
        } else {
            alert(data.message || 'Gagal memproses pembelian.');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Terjadi kesalahan saat memproses pembelian: ' + error.message);
    })
    .finally(() => {
        // Reset button state jika redirect tidak terjadi
        if (!window.location.href.includes('checkout.php')) {
            buyNowBtn.disabled = false;
            buyNowBtn.innerText = originalText;
        }
    });
}

        function showNotification(product) {
            const notifContent = document.getElementById('notifContent');
            notifContent.innerHTML = `
                <div class="flex justify-between items-center border-b pb-4 mb-4">
                    <img src="${product.image}" alt="${product.name}" class="w-12 h-12 object-cover">
                    <div class="ml-4">
                        <h3 class="font-bold">${product.name} (Ukuran: ${product.size})</h3>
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

        // Fungsi untuk modal ulasan (diperlukan untuk redirect dari profil_user.php)
        function openReviewModal(produkId, namaProduk, transaksiId) {
            document.getElementById('produkId').value = produkId;
            document.getElementById('transaksiId').value = transaksiId || '';
            document.getElementById('modalTitle').textContent = `Beri Ulasan untuk ${namaProduk}`;
            document.getElementById('reviewModal').style.display = 'flex';
            resetStars();
        }

        function closeReviewModal() {
            document.getElementById('reviewModal').style.display = 'none';
            document.getElementById('reviewForm').reset();
            resetStars();
        }

        function resetStars() {
            document.querySelectorAll('.star-button i').forEach(star => {
                star.classList.remove('text-yellow-400');
                star.classList.add('text-gray-300');
            });
            document.getElementById('ratingInput').value = '';
        }

        document.querySelectorAll('.star-button').forEach(button => {
            button.addEventListener('click', function() {
                const rating = this.getAttribute('data-rating');
                document.getElementById('ratingInput').value = rating;
                document.querySelectorAll('.star-button').forEach(btn => {
                    const btnRating = btn.getAttribute('data-rating');
                    const star = btn.querySelector('i');
                    if (btnRating <= rating) {
                        star.classList.add('text-yellow-400');
                        star.classList.remove('text-gray-300');
                    } else {
                        star.classList.add('text-gray-300');
                        star.classList.remove('text-yellow-400');
                    }
                });
            });
        });

        document.getElementById('reviewForm').addEventListener('submit', function(event) {
            event.preventDefault();

            const formData = new FormData(this);
            // Debug: Periksa isi formData
            for (let pair of formData.entries()) {
                console.log(pair[0] + ': ' + pair[1]);
            }

            fetch('submit_review.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Ulasan berhasil disimpan!');
                    closeReviewModal();
                    window.location.reload();
                } else {
                    alert(data.message || 'Gagal menyimpan ulasan.');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Terjadi kesalahan saat menyimpan ulasan.');
            });
        });
    </script>
</body>
</html>