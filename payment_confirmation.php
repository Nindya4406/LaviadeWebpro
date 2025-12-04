<?php
session_start();
include 'dbconfig.php';

// Validasi login
if (!isset($_SESSION['user_id'])) {
    header("Location: Login.html");
    exit;
}

$transaksi_id = (int)($_GET['transaksi_id'] ?? 0);
if ($transaksi_id <= 0) {
    die("Transaksi tidak valid.");
}

$user_id = (int)$_SESSION['user_id'];

// Ambil data transaksi
$stmt = $conn->prepare("SELECT t.*, k.nama_kurir, p.label AS pembayaran_label FROM transaksi t 
                       LEFT JOIN kurir k ON t.kurir_id = k.kurir_id 
                       JOIN pembayaran p ON t.metode_pembayaran = p.metode_pembayaran 
                       WHERE t.transaksi_id = ? AND t.user_id = ?");
$stmt->bind_param("ii", $transaksi_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$transaksi = $result->fetch_assoc();

if (!$transaksi) {
    die("Transaksi tidak ditemukan.");
}

$payment_mapping = [
    'transfer' => 'Silakan transfer ke rekening berikut: BRI 123-456-789 a/n LAVIADE dengan jumlah Rp ' . number_format($transaksi['total'], 0, ',', '.') . '. Upload bukti transfer di bawah ini.',
    'va' => 'Silakan lakukan pembayaran melalui Virtual Account dengan kode ' . $transaksi['kode_transaksi'] . '. Total: Rp ' . number_format($transaksi['total'], 0, ',', '.') . '. Upload bukti pembayaran di bawah ini.',
    'credit_card' => 'Silakan masukkan detail kartu kredit Anda di halaman berikut untuk pembayaran sebesar Rp ' . number_format($transaksi['total'], 0, ',', '.') . '. Klik tombol di bawah untuk melanjutkan.',
];
$payment_method = $transaksi['metode_pembayaran'];
$payment_instruction = $payment_mapping[$payment_method] ?? 'Instruksi pembayaran tidak tersedia.';

$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Konfirmasi Pembayaran - LAVIADE</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
</head>
<body class="bg-gray-50">
    <?php include "layout/Navbar.php" ?>

    <main class="container mx-auto px-4 mt-20 py-8">
        <h1 class="text-2xl font-bold mb-6">Konfirmasi Pembayaran</h1>
        
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-lg font-bold mb-4">Detail Transaksi</h2>
            <p class="mb-2"><strong>ID Transaksi:</strong> <?= htmlspecialchars($transaksi['transaksi_id']) ?></p>
            <p class="mb-2"><strong>Tanggal:</strong> <?= htmlspecialchars(date('d-m-Y H:i', strtotime($transaksi['tanggal_transaksi']))) ?></p>
            <p class="mb-2"><strong>Total:</strong> Rp <?= number_format($transaksi['total'], 0, ',', '.') ?></p>
            <p class="mb-4"><strong>Kurir:</strong> <?= htmlspecialchars($transaksi['nama_kurir'] ?? 'Tidak ada') ?></p>

            <h3 class="text-md font-semibold mb-2">Instruksi Pembayaran</h3>
            <p class="mb-4"><?= $payment_instruction ?></p>

            <?php if ($payment_method === 'credit_card'): ?>
                <a href="credit_card_payment.php?transaksi_id=<?= $transaksi['transaksi_id'] ?>" class="inline-block bg-black text-white px-6 py-2 rounded-lg hover:bg-gray-800 transition">
                    Lanjutkan ke Pembayaran Kartu Kredit
                </a>
            <?php else: ?>
                <form action="upload_proof.php" method="POST" enctype="multipart/form-data" class="space-y-4">
                    <input type="hidden" name="transaksi_id" value="<?= $transaksi['transaksi_id'] ?>">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Unggah Bukti Pembayaran</label>
                        <input type="file" name="bukti_pembayaran" required class="w-full px-3 py-2 border rounded-lg">
                    </div>
                    <button type="submit" class="w-full bg-black text-white py-3 rounded-lg hover:bg-gray-800 transition">
                        Kirim Bukti Pembayaran
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </main>

    <?php include "layout/footer.html" ?>
</body>
</html>