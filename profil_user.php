<?php
include '../dbconfig.php';
include 'check_login.php';

$user_id = (int)$_SESSION['user_id'];

// Tangani unggah foto profil
$upload_error = '';
$upload_success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['profile_picture'])) {
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
    $max_file_size = 2 * 1024 * 1024; // 2MB
    $upload_dir = '../Uploads/avatars/';
    
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }

    $file = $_FILES['profile_picture'];
    $file_name = basename($file['name']);
    $file_type = $file['type'];
    $file_size = $file['size'];
    $file_tmp = $file['tmp_name'];
    
    if (!in_array($file_type, $allowed_types)) {
        $upload_error = "Hanya file JPEG, PNG, atau GIF yang diizinkan.";
    } elseif ($file_size > $max_file_size) {
        $upload_error = "Ukuran file maksimum adalah 2MB.";
    } else {
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $new_file_name = 'avatar_' . $user_id . '_' . time() . '.' . $file_ext;
        $file_path = $upload_dir . $new_file_name;

        if (move_uploaded_file($file_tmp, $file_path)) {
            $stmt = $conn->prepare("UPDATE user SET profile_picture = ? WHERE user_id = ?");
            $stmt->bind_param("si", $new_file_name, $user_id);
            if ($stmt->execute()) {
                $upload_success = "Foto profil berhasil diunggah!";
            } else {
                $upload_error = "Gagal memperbarui foto profil di database.";
                unlink($file_path);
            }
            $stmt->close();
        } else {
            $upload_error = "Gagal mengunggah file.";
        }
    }
}

// Tangani konfirmasi pesanan selesai
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_complete'])) {
    $transaksi_id = (int)$_POST['transaksi_id'];
    
    // Cek status transaksi saat ini
    $stmt_check = $conn->prepare("SELECT status FROM transaksi WHERE transaksi_id = ? AND user_id = ?");
    $stmt_check->bind_param("ii", $transaksi_id, $user_id);
    $stmt_check->execute();
    $result = $stmt_check->get_result();
    if ($result->num_rows > 0) {
        $current_status = $result->fetch_assoc()['status'];
        $stmt_check->close(); // Close the check statement
        if ($current_status === 'dikirim') {
            $stmt_update = $conn->prepare("UPDATE transaksi SET status = 'completed' WHERE transaksi_id = ?");
            $stmt_update->bind_param("i", $transaksi_id);
            if ($stmt_update->execute()) {
                $success_message = "Pesanan telah dikonfirmasi selesai!";
            } else {
                $error_message = "Gagal mengkonfirmasi pesanan selesai: " . $stmt_update->error;
            }
            $stmt_update->close();
        } else {
            $error_message = "Hanya pesanan dengan status 'Dikirim' yang dapat dikonfirmasi selesai.";
        }
    } else {
        $error_message = "Transaksi tidak ditemukan atau tidak valid.";
        $stmt_check->close();
    }
}

// Tangani pembatalan pesanan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_order'])) {
    $transaksi_id = (int)$_POST['transaksi_id'];
    
    // Cek status transaksi saat ini
    $stmt_check = $conn->prepare("SELECT status FROM transaksi WHERE transaksi_id = ? AND user_id = ?");
    $stmt_check->bind_param("ii", $transaksi_id, $user_id);
    $stmt_check->execute();
    $result = $stmt_check->get_result();
    if ($result->num_rows > 0) {
        $current_status = $result->fetch_assoc()['status'];
        $stmt_check->close(); // Close the check statement
        if ($current_status === 'pending') {
            $stmt_update = $conn->prepare("UPDATE transaksi SET status = 'cancelled' WHERE transaksi_id = ?");
            $stmt_update->bind_param("i", $transaksi_id);
            if ($stmt_update->execute()) {
                $success_message = "Pesanan telah dibatalkan!";
            } else {
                $error_message = "Gagal membatalkan pesanan: " . $stmt_update->error;
            }
            $stmt_update->close();
        } else {
            $error_message = "Hanya pesanan dengan status 'Menunggu Konfirmasi' yang dapat dibatalkan.";
        }
    } else {
        $error_message = "Transaksi tidak ditemukan atau tidak valid.";
        $stmt_check->close();
    }
}

// Ambil data pengguna
$stmt = $conn->prepare("SELECT username, email, profile_picture FROM user WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 1) {
    $user = $result->fetch_assoc();
} else {
    session_destroy();
    header("Location: login.php");
    exit;
}
$stmt->close();

// Mapping status dari database ke label user-friendly
$status_mapping = [
    'pending' => 'Menunggu Konfirmasi',
    'dikemas' => 'Dikemas',
    'dikirim' => 'Dikirim',
    'completed' => 'Selesai',
    'cancelled' => 'Dibatalkan'
];

// Ambil transaksi_id dari URL untuk menyoroti pesanan baru
$new_transaction_id = isset($_GET['transaksi_id']) ? (int)$_GET['transaksi_id'] : null;

// Ambil data pesanan pengguna dengan filter status
$status_filter = $_GET['status'] ?? '';
$valid_status = array_keys($status_mapping);
$status_filter_db = array_search($status_filter, $status_mapping);

$query = "SELECT t.transaksi_id, t.kode_transaksi, t.tanggal_transaksi, t.status, t.total, t.metode_pembayaran, t.status_pembayaran, t.nomor_resi 
          FROM transaksi t 
          WHERE t.user_id = ?";
if ($status_filter && in_array($status_filter_db, $valid_status)) {
    $query .= " AND t.status = ?";
}
$query .= " ORDER BY t.tanggal_transaksi DESC";

$stmt = $conn->prepare($query);
if ($status_filter && in_array($status_filter_db, $valid_status)) {
    $stmt->bind_param("is", $user_id, $status_filter_db);
} else {
    $stmt->bind_param("i", $user_id);
}
$stmt->execute();
$order_result = $stmt->get_result();
$orders = $order_result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Ambil detail transaksi untuk setiap pesanan
$order_details = [];
$reviewed_products = [];
foreach ($orders as $order) {
    $stmt = $conn->prepare(
        "SELECT it.*, p.nama_produk, p.gambar_produk, p.produk_id 
         FROM item_transaksi it 
         JOIN produk p ON it.produk_id = p.produk_id 
         WHERE it.transaksi_id = ?"
    );
    $stmt->bind_param("i", $order['transaksi_id']);
    $stmt->execute();
    $order_details[$order['transaksi_id']] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    foreach ($order_details[$order['transaksi_id']] as $detail) {
        $stmt = $conn->prepare("SELECT ulasan_id FROM ulasan WHERE user_id = ? AND produk_id = ? AND transaksi_id = ?");
        $stmt->bind_param("iii", $user_id, $detail['produk_id'], $order['transaksi_id']);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $reviewed_products[$order['transaksi_id']][$detail['produk_id']] = true;
        }
        $stmt->close();
    }
}

// Tangani pesan sukses atau error dari submit_review.php
$success_message = $_GET['success'] ?? $success_message ?? '';
$error_message = $_GET['error'] ?? $error_message ?? '';

$conn->close();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Pengguna - LAVIADE</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
        .modal {
            display: none;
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
        .clickable-product:hover {
            color: #3b82f6;
            cursor: pointer;
            text-decoration: underline;
        }
        .disabled-product {
            color: #6b7280;
            cursor: default;
        }
        .new-order {
            background-color: #fefcbf;
            border-left: 4px solid #facc15;
        }
        .star-rating {
            color: #facc15;
        }
        .avatar-upload {
            position: relative;
            display: inline-block;
        }
        .avatar-upload input[type="file"] {
            display: none;
        }
        .avatar-upload-label {
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            position: absolute;
            bottom: 0;
            right: 0;
            width: 32px;
            height: 32px;
            background-color: #3b82f6;
            color: white;
            border-radius: 50%;
            transition: background-color 0.3s;
        }
        .avatar-upload-label:hover {
            background-color: #2563eb;
        }
    </style>
</head>
<body class="bg-gray-100">
    <?php include "../layout/Navbar.php" ?>

    <main class="container mx-auto px-4 py-8">
        <div class="flex flex-col md:flex-row gap-8">
            <!-- Sidebar Menu -->
            <div class="w-full md:w-1/4 lg:w-1/5 bg-white rounded-lg shadow-md p-4">
                <div class="flex flex-col items-center py-4 border-b">
                    <div class="w-20 h-20 rounded-full bg-gray-300 mb-3 overflow-hidden relative avatar-upload">
                        <img src="<?php echo $user['profile_picture'] ? '../Uploads/avatars/' . htmlspecialchars($user['profile_picture']) : '../aset/user-avatar.png'; ?>" alt="User Avatar" class="w-full h-full object-cover">
                        <form id="avatarForm" enctype="multipart/form-data" method="POST">
                            <label for="profile_picture" class="avatar-upload-label">
                                <i class="fa fa-camera"></i>
                            </label>
                            <input type="file" id="profile_picture" name="profile_picture" accept="image/jpeg,image/png,image/gif">
                        </form>
                    </div>
                    <?php if ($upload_success): ?>
                        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-2 rounded mt-2 text-sm text-center" role="alert">
                            <?php echo htmlspecialchars($upload_success); ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($upload_error): ?>
                        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-2 rounded mt-2 text-sm text-center" role="alert">
                            <?php echo htmlspecialchars($upload_error); ?>
                        </div>
                    <?php endif; ?>
                    <h3 class="font-semibold text-lg"><?php echo htmlspecialchars($user['username']); ?></h3>
                    <p class="text-gray-500 text-sm"><?php echo htmlspecialchars($user['email']); ?></p>
                </div>
                <nav class="mt-4">
                    <ul class="space-y-2">
                        <li>
                            <a href="#" class="flex items-center px-4 py-2 text-gray-700 bg-gray-100 rounded-md">
                                <i class="fa fa-user mr-3"></i>
                                <span>Profil</span>
                            </a>
                        </li>
                        <li>
                            <a href="../wishlist.php" class="flex items-center px-4 py-2 text-gray-700 hover:bg-gray-100 rounded-md">
                                <i class="fa fa-heart mr-3"></i>
                                <span>Wishlist</span>
                            </a>
                        </li>
                        <li>
                            <a href="logout.php" class="flex items-center px-4 py-2 text-gray-700 hover:bg-gray-100 rounded-md">
                                <i class="fa fa-sign-out mr-3"></i>
                                <span>Logout</span>
                            </a>
                        </li>
                    </ul>
                </nav>
            </div>

            <!-- Main Content -->
            <div class="w-full md:w-3/4 lg:w-4/5">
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

                    <?php if ($new_transaction_id): ?>
                        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6" role="alert">
                            Pesanan baru dengan kode <strong><?php echo htmlspecialchars($orders[array_search($new_transaction_id, array_column($orders, 'transaksi_id'))]['kode_transaksi'] ?? ''); ?></strong> telah ditambahkan!
                        </div>
                    <?php endif; ?>

                    <h2 class="text-xl font-bold mb-6">Pesanan Saya (<?php echo count($orders); ?>)</h2>
                    <p class="text-gray-500 mb-4">Cari pesanan Anda</p>

                    <div class="border-b border-gray-200 mb-6">
                        <ul class="flex flex-wrap -mb-px">
                            <li class="mr-2">
                                <a href="profil_user.php" class="inline-block p-4 border-b-2 <?php echo !$status_filter ? 'border-black text-black font-medium' : 'border-transparent hover:text-gray-600 hover:border-gray-300'; ?>">Semua Status</a>
                            </li>
                            <li class="mr-2">
                                <a href="?status=Menunggu%20Konfirmasi" class="inline-block p-4 border-b-2 <?php echo $status_filter === 'Menunggu Konfirmasi' ? 'border-black text-black font-medium' : 'border-transparent hover:text-gray-600 hover:border-gray-300'; ?>">Menunggu Konfirmasi</a>
                            </li>
                            <li class="mr-2">
                                <a href="?status=Dikemas" class="inline-block p-4 border-b-2 <?php echo $status_filter === 'Dikemas' ? 'border-black text-black font-medium' : 'border-transparent hover:text-gray-600 hover:border-gray-300'; ?>">Dikemas</a>
                            </li>
                            <li class="mr-2">
                                <a href="?status=Dikirim" class="inline-block p-4 border-b-2 <?php echo $status_filter === 'Dikirim' ? 'border-black text-black font-medium' : 'border-transparent hover:text-gray-600 hover:border-gray-300'; ?>">Dikirim</a>
                            </li>
                            <li class="mr-2">
                                <a href="?status=Selesai" class="inline-block p-4 border-b-2 <?php echo $status_filter === 'Selesai' ? 'border-black text-black font-medium' : 'border-transparent hover:text-gray-600 hover:border-gray-300'; ?>">Selesai</a>
                            </li>
                            <li class="mr-2">
                                <a href="?status=Dibatalkan" class="inline-block p-4 border-b-2 <?php echo $status_filter === 'Dibatalkan' ? 'border-black text-black font-medium' : 'border-transparent hover:text-gray-600 hover:border-gray-300'; ?>">Dibatalkan</a>
                            </li>
                        </ul>
                    </div>

                    <?php if (count($orders) > 0): ?>
                        <div class="space-y-6">
                            <?php foreach ($orders as $order): ?>
                                <div class="bg-gray-50 rounded-lg p-4 <?php echo ($new_transaction_id && $order['transaksi_id'] == $new_transaction_id) ? 'new-order' : ''; ?>">
                                    <div class="flex justify-between mb-4">
                                        <div>
                                            <p class="font-medium">Kode Transaksi: <?php echo htmlspecialchars($order['kode_transaksi']); ?></p>
                                            <p class="text-sm text-gray-600">Tanggal: <?php echo htmlspecialchars(date('d-m-Y H:i', strtotime($order['tanggal_transaksi']))); ?></p>
                                            <p class="text-sm text-gray-600">Status: <?php echo htmlspecialchars($status_mapping[$order['status']]); ?></p>
                                            <p class="text-sm text-gray-600">Metode Pembayaran: <?php echo htmlspecialchars(ucfirst($order['metode_pembayaran'])); ?></p>
                                            <p class="text-sm text-gray-600">Status Pembayaran: <?php echo htmlspecialchars($order['status_pembayaran'] == 'paid' ? 'Lunas' : 'Belum Lunas'); ?></p>
                                            <?php if ($order['nomor_resi']): ?>
                                                <p class="text-sm text-gray-600">Nomor Resi: <?php echo htmlspecialchars($order['nomor_resi']); ?></p>
                                            <?php endif; ?>
                                        </div>
                                        <div class="flex flex-col items-end">
                                            <p class="font-bold">Total: Rp <?php echo number_format($order['total'], 0, ',', '.'); ?></p>
                                            <?php if ($order['status'] == 'dikirim'): ?>
                                                <form method="POST" class="mt-2">
                                                    <input type="hidden" name="transaksi_id" value="<?php echo $order['transaksi_id']; ?>">
                                                    <button type="submit" name="confirm_complete" class="text-white bg-green-500 hover:bg-green-600 px-3 py-1 rounded-md text-sm">Selesai</button>
                                                </form>
                                            <?php elseif ($order['status'] == 'pending'): ?>
                                                <form method="POST" class="mt-2">
                                                    <input type="hidden" name="transaksi_id" value="<?php echo $order['transaksi_id']; ?>">
                                                    <button type="submit" name="cancel_order" class="text-white bg-red-500 hover:bg-red-600 px-3 py-1 rounded-md text-sm">Batalkan</button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="border-t pt-4">
                                        <h4 class="font-medium mb-2">Detail Pesanan</h4>
                                        <?php foreach ($order_details[$order['transaksi_id']] as $detail): ?>
                                            <div class="flex items-center justify-between mb-2">
                                                <div class="flex items-center space-x-3">
                                                    <img src="../Uploads/<?php echo htmlspecialchars($detail['gambar_produk']); ?>" alt="<?php echo htmlspecialchars($detail['nama_produk']); ?>" class="w-12 h-12 object-cover rounded">
                                                    <div>
                                                        <a href="../product.php?id=<?php echo $detail['produk_id']; ?>" class="font-medium clickable-product"><?php echo htmlspecialchars($detail['nama_produk']); ?></a>
                                                        <p class="text-sm text-gray-600"><?php echo $detail['jumlah']; ?> x Rp <?php echo number_format($detail['harga'], 0, ',', '.'); ?></p>
                                                        <?php if ($order['status'] == 'completed' && !isset($reviewed_products[$order['transaksi_id']][$detail['produk_id']])): ?>
                                                            <button onclick="openReviewModal(<?php echo $detail['produk_id']; ?>, '<?php echo addslashes($detail['nama_produk']); ?>', <?php echo $order['transaksi_id']; ?>)" class="text-blue-500 text-sm hover:underline">Beri Ulasan</button>
                                                        <?php elseif (isset($reviewed_products[$order['transaksi_id']][$detail['produk_id']])): ?>
                                                            <p class="text-sm text-gray-600">Sudah diulas</p>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                                <p class="font-medium">Rp <?php echo number_format($detail['subtotal'], 0, ',', '.'); ?></p>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-12">
                            <div class="mx-auto w-48 h-48 bg-gray-200 rounded-full flex items-center justify-center mb-6">
                                <i class="fa fa-shopping-bag text-gray-400 text-6xl"></i>
                            </div>
                            <h3 class="text-xl font-semibold mb-2">Tidak Ada Pesanan</h3>
                            <p class="text-gray-500 mb-6">Buat pesanan untuk melihatnya di sini.</p>
                            <a href="../shopAll.php" class="inline-block bg-black text-white px-6 py-2 rounded-md hover:bg-gray-800 transition">Belanja Sekarang</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <!-- Modal untuk Ulasan -->
    <div id="reviewModal" class="modal">
        <div class="modal-content">
            <div class="flex justify-between items-center mb-4">
                <h2 id="modalTitle" class="text-xl font-bold">Beri Ulasan</h2>
                <button onclick="closeReviewModal()" class="text-gray-600 hover:text-gray-900">
                    <i class="fa fa-times"></i>
                </button>
            </div>
            <form id="reviewForm" action="../submit_review.php" method="POST">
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

    <?php include "../layout/footer.html"; ?>

    <script>
        function openReviewModal(produkId, namaProduk, transaksiId) {
            document.getElementById('produkId').value = produkId;
            document.getElementById('transaksiId').value = transaksiId;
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

        document.getElementById('profile_picture').addEventListener('change', function() {
            const file = this.files[0];
            if (file) {
                const formData = new FormData(document.getElementById('avatarForm'));
                fetch('profil_user.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => {
                    window.location.reload();
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Terjadi kesalahan saat mengunggah foto.');
                });
            }
        });

        document.getElementById('reviewForm').addEventListener('submit', function(event) {
            event.preventDefault();
            const formData = new FormData(this);
            fetch('../submit_review.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Ulasan berhasil disimpan!');
                    const produkId = document.getElementById('produkId').value;
                    window.location.href = `../product.php?id=${produkId}&success=Ulasan%20berhasil%20disimpan`;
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