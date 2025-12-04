<?php
session_start();
include 'dbconfig.php';
include 'users/check_login.php';

// Definisikan $payment_mapping di sini
$payment_mapping = [
    1 => ['method' => 'cod',         'label' => 'Cash on Delivery (COD)', 'icon' => '<i class="fa fa-money text-green-600"></i>',  'description' => 'Bayar ketika barang diterima'],
    2 => ['method' => 'transfer',    'label' => 'Transfer Bank',          'icon' => '<i class="fa fa-bank text-blue-600"></i>',   'description' => 'Transfer manual ke rekening kami', 'details' => 'BCA 123-456-789 a/n Admin LAVIADE'],
    3 => ['method' => 'va',          'label' => 'Virtual Account',        'icon' => '<i class="fa fa-credit-card-alt text-purple-600"></i>', 'description' => 'Bayar melalui Virtual Account', 'details' => 'Nomor VA: 9876543210 (Bank Mandiri)'],
    4 => ['method' => 'credit_card', 'label' => 'Kartu Kredit',           'icon' => '<i class="fa fa-credit-card text-orange-600"></i>',     'description' => 'Bayar dengan kartu kredit', 'details' => 'Masukkan detail kartu kredit Anda pada halaman pembayaran aman kami'],
];

if (!isset($_SESSION['user_id'])) {
    header("Location: Login.html");
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$transaksi_id = isset($_GET['transaksi_id']) ? (int)$_GET['transaksi_id'] : 0;
$kode_transaksi = isset($_GET['kode_transaksi']) ? $_GET['kode_transaksi'] : '';

if (!$transaksi_id || !$kode_transaksi) {
    die("Error: Transaksi tidak valid.");
}

// Validasi transaksi milik user
$stmt = $conn->prepare("SELECT kode_transaksi, status, metode_pembayaran, status_pembayaran FROM transaksi WHERE transaksi_id = ? AND user_id = ?");
$stmt->bind_param("ii", $transaksi_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows == 0) {
    die("Error: Transaksi tidak ditemukan atau tidak valid.");
}
$transaksi = $result->fetch_assoc();
$stmt->close();

$upload_error = '';
$upload_success = '';
$payment_method = $transaksi['metode_pembayaran'];

// Ambil pembayaran_id dari session atau fallback ke transaksi
$pembayaran_id = $_SESSION['pembayaran_id'] ?? null;
if ($pembayaran_id === null) {
    // Jika tidak ada di session, coba ambil dari transaksi (jika tersedia)
    foreach ($payment_mapping as $id => $pm) {
        if ($pm['method'] === $payment_method) {
            $pembayaran_id = $id;
            break;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['payment_proof'])) {
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
    $max_file_size = 5 * 1024 * 1024; // 5MB
    $upload_dir = 'Uploads/payments/';
    
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }

    $file = $_FILES['payment_proof'];
    $file_name = basename($file['name']);
    $file_type = $file['type'];
    $file_size = $file['size'];
    $file_tmp = $file['tmp_name'];
    
    if (!in_array($file_type, $allowed_types)) {
        $upload_error = "Hanya file JPEG, PNG, atau GIF yang diizinkan.";
    } elseif ($file_size > $max_file_size) {
        $upload_error = "Ukuran file maksimum adalah 5MB.";
    } else {
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $new_file_name = 'payment_' . $transaksi_id . '_' . time() . '.' . $file_ext;
        $file_path = $upload_dir . $new_file_name;

        if (move_uploaded_file($file_tmp, $file_path)) {
            $stmt = $conn->prepare("INSERT INTO bukti_pembayaran (transaksi_id, file_bukti, waktu_upload) VALUES (?, ?, NOW())");
            $stmt->bind_param("is", $transaksi_id, $new_file_name);
            if ($stmt->execute()) {
                $upload_success = "Bukti pembayaran berhasil diunggah! Menunggu verifikasi admin.";
                $stmt->close();
                // Update status pembayaran menjadi 'pending' setelah unggah
                $stmt = $conn->prepare("UPDATE transaksi SET status_pembayaran = 'pending' WHERE transaksi_id = ? AND user_id = ?");
                $stmt->bind_param("ii", $transaksi_id, $user_id);
                $stmt->execute();
                $stmt->close();
                header("Location: users/profil_user.php?transaksi_id=$transaksi_id");
                exit;
            } else {
                $upload_error = "Gagal menyimpan bukti pembayaran ke database.";
                unlink($file_path);
            }
            $stmt->close();
        } else {
            $upload_error = "Gagal mengunggah file.";
        }
    }
}

// Proses konfirmasi pembayaran tanpa unggah (khusus transfer)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_payment'])) {
    $stmt = $conn->prepare("UPDATE transaksi SET status_pembayaran = 'pending' WHERE transaksi_id = ? AND user_id = ?");
    $stmt->bind_param("ii", $transaksi_id, $user_id);
    if ($stmt->execute()) {
        $upload_success = "Pembayaran telah dikonfirmasi! Menunggu verifikasi admin.";
        $stmt->close();
        header("Location: users/profil_user.php?transaksi_id=$transaksi_id");
        exit;
    } else {
        $upload_error = "Gagal mengkonfirmasi pembayaran.";
    }
    $stmt->close();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Bukti Pembayaran - LAVIADE</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
</head>
<body class="bg-gray-50">
    <?php include "layout/Navbar.php" ?>

    <main class="container mx-auto px-4 mt-20 py-8">
        <h1 class="text-2xl font-bold mb-6">Upload Bukti Pembayaran</h1>
        
        <div class="bg-white rounded-lg shadow p-6 max-w-lg mx-auto">
            <h2 class="text-lg font-bold mb-4">Kode Transaksi: <?php echo htmlspecialchars($kode_transaksi); ?></h2>
            <p class="text-sm text-gray-600 mb-4">Metode Pembayaran: <?php echo htmlspecialchars($pembayaran_id !== null && isset($payment_mapping[$pembayaran_id]) ? $payment_mapping[$pembayaran_id]['label'] : $transaksi['metode_pembayaran']); ?></p>
            
            <?php if ($upload_success): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-2 rounded mb-4" role="alert">
                    <?php echo htmlspecialchars($upload_success); ?>
                </div>
            <?php endif; ?>
            <?php if ($upload_error): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-2 rounded mb-4" role="alert">
                    <?php echo htmlspecialchars($upload_error); ?>
                </div>
            <?php endif; ?>

            <?php if ($payment_method === 'transfer'): ?>
                <div class="mb-4">
                    <p class="text-sm text-gray-600">Silakan transfer ke rekening berikut:</p>
                    <p class="font-medium"><?php echo htmlspecialchars($pembayaran_id !== null && isset($payment_mapping[$pembayaran_id]) ? $payment_mapping[$pembayaran_id]['details'] : ''); ?></p>
                    <form action="" method="POST" class="mt-4">
                       
                </div>
            <?php endif; ?>

            <?php if ($payment_method !== 'cod'): ?>
                <form action="" method="POST" enctype="multipart/form-data" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Unggah Bukti Pembayaran</label>
                        <input type="file" name="payment_proof" accept="image/jpeg,image/png,image/gif" required 
                               class="w-full px-3 py-2 border rounded-lg">
                        <p class="text-sm text-gray-500 mt-1">Hanya file JPEG, PNG, atau GIF. Maksimum 5MB.</p>
                    </div>
                    <button type="submit" class="w-full bg-black text-white py-3 rounded-lg hover:bg-gray-800 transition">
                        Unggah Bukti
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </main>

    <?php include "layout/footer.html" ?>
</body>
</html>