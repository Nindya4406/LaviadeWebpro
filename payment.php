<?php
session_start();
include 'dbconfig.php';

// Validasi login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$transaksi_id = isset($_GET['transaksi_id']) ? (int)$_GET['transaksi_id'] : 0;
$kode_transaksi = isset($_GET['kode_transaksi']) ? $_GET['kode_transaksi'] : '';

if (!$transaksi_id || !$kode_transaksi) {
    die("Error: Parameter transaksi tidak valid.");
}

// Ambil data transaksi
$stmt = $conn->prepare("
    SELECT t.*, k.nama_kurir 
    FROM transaksi t 
    LEFT JOIN kurir k ON t.kurir_id = k.kurir_id 
    WHERE t.transaksi_id = ? AND t.user_id = ?
");
$stmt->bind_param("ii", $transaksi_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows == 0) {
    die("Error: Transaksi tidak ditemukan.");
}
$transaksi = $result->fetch_assoc();
$stmt->close();

// Ambil detail item transaksi
$stmt = $conn->prepare("
    SELECT it.*, p.nama_produk, p.gambar_produk 
    FROM item_transaksi it 
    JOIN produk p ON it.produk_id = p.produk_id 
    WHERE it.transaksi_id = ?
");
$stmt->bind_param("i", $transaksi_id);
$stmt->execute();
$items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Proses konfirmasi pembayaran
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_payment'])) {
    $stmt = $conn->prepare("UPDATE transaksi SET status = 'completed', status_pembayaran = 'paid' WHERE transaksi_id = ? AND user_id = ?");
    $stmt->bind_param("ii", $transaksi_id, $user_id);
    $stmt->execute();
    $stmt->close();
    header("Location: users/profil_user.php?transaksi_id=$transaksi_id");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran - LAVIADE</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
</head>
<body class="bg-gray-50">
    <?php include "layout/Navbar.php" ?>

    <main class="container mx-auto px-4 mt-20 py-8">
        <h1 class="text-2xl font-bold mb-6">Detail Pembayaran</h1>
        
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-lg font-bold mb-4">Informasi Transaksi</h2>
            <p><strong>Kode Transaksi:</strong> <?= htmlspecialchars($transaksi['kode_transaksi']) ?></p>
            <p><strong>Metode Pembayaran:</strong> <?= htmlspecialchars(ucfirst($transaksi['metode_pembayaran'])) ?></p>
            <p><strong>Total:</strong> Rp <?= number_format($transaksi['total'], 0, ',', '.') ?></p>
            <p><strong>Ongkos Kirim:</strong> Rp <?= number_format($transaksi['biaya_pengiriman'], 0, ',', '.') ?></p>
            <p><strong>Kurir:</strong> <?= htmlspecialchars($transaksi['nama_kurir']) ?></p>
            
            <h3 class="text-lg font-bold mt-6 mb-4">Detail Pesanan</h3>
            <div class="space-y-4">
                <?php foreach ($items as $item): ?>
                    <div class="flex items-center justify-between">
                        <div class="flex items-center space-x-3">
                            <img src="./Uploads/<?= htmlspecialchars($item['gambar_produk']) ?>" 
                                 alt="<?= htmlspecialchars($item['nama_produk']) ?>" 
                                 class="w-12 h-12 object-cover rounded">
                            <div>
                                <p class="font-medium"><?= htmlspecialchars($item['nama_produk']) ?></p>
                                <p class="text-sm text-gray-600"><?= $item['jumlah'] ?> x Rp <?= number_format($item['harga'], 0, ',', '.') ?></p>
                            </div>
                        </div>
                        <p class="font-medium">Rp <?= number_format($item['subtotal'], 0, ',', '.') ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <h3 class="text-lg font-bold mt-6 mb-4">Instruksi Pembayaran</h3>
            <?php if ($transaksi['metode_pembayaran'] === 'va'): ?>
                <p>Silakan transfer ke Virtual Account berikut:</p>
                <p><strong>Nomor VA:</strong> 1234-5678-9012-<?= $transaksi_id ?></p>
                <p><strong>Bank:</strong> Bank XYZ</p>
            <?php elseif ($transaksi['metode_pembayaran'] === 'transfer'): ?>
                <p>Silakan transfer ke rekening berikut:</p>
                <p><strong>No. Rekening:</strong> 9876-5432-1098-<?= $transaksi_id ?></p>
                <p><strong>Bank:</strong> Bank ABC</p>
            <?php elseif ($transaksi['metode_pembayaran'] === 'credit_card'): ?>
                <p>Silakan masukkan detail kartu kredit di gateway pembayaran:</p>
                <p><strong>Kode Pembayaran:</strong> CC-<?= $kode_transaksi ?></p>
            <?php endif; ?>
            <p class="mt-2 text-gray-600">Harap lakukan pembayaran dalam waktu 24 jam. Gunakan kode transaksi sebagai referensi.</p>
            
            <form action="" method="POST" class="mt-6">
                <button type="submit" name="confirm_payment" class="w-full bg-black text-white py-3 rounded-lg hover:bg-gray-800 transition">
                    Konfirmasi Pembayaran
                </button>
            </form>
        </div>
    </main>

    <?php include "layout/footer.html" ?>
</body>
</html>