<?php
session_start();
include '../dbconfig.php';

if (!isset($_SESSION['ekspedisi_id']) || !isset($_SESSION['kurir_id'])) {
    header("Location: login_ekspedisi.php");
    exit;
}

$kurir_id = (int)$_SESSION['kurir_id'];
$ekspedisi_id = (int)$_SESSION['ekspedisi_id'];

// Proses update status dan nomor resi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $transaksi_id = (int)$_POST['transaksi_id'];
    $nomor_resi = $_POST['nomor_resi'] ?? '';
    $status = $_POST['status'] ?? '';

    if ($status === 'completed' && empty($nomor_resi)) {
        $error = "Nomor resi wajib diisi untuk status Selesai.";
    } else {
        $stmt = $conn->prepare("UPDATE transaksi SET status = ?, nomor_resi = ? WHERE transaksi_id = ? AND kurir_id = ? AND status = 'dikirim'");
        $stmt->bind_param("ssii", $status, $nomor_resi, $transaksi_id, $kurir_id);
        if ($stmt->execute()) {
            $success = "Status dan nomor resi berhasil diperbarui.";
        } else {
            $error = "Gagal memperbarui status.";
        }
        $stmt->close();
    }
}

// Ambil daftar transaksi untuk kurir tertentu
$query = "SELECT t.*, u.username 
          FROM transaksi t 
          JOIN user u ON t.user_id = u.user_id 
          WHERE t.kurir_id = ? AND t.status IN ('dikirim', 'completed') 
          ORDER BY t.tanggal_transaksi DESC";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $kurir_id);
$stmt->execute();
$result = $stmt->get_result();
$transaksi = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$conn->close();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Ekspedisi - Laviede</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-100">
    <div class="container mx-auto px-4 py-8">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold">Dashboard Ekspedisi</h1>
            <a href="logout_ekspedisi.php" class="bg-red-500 text-white px-4 py-2 rounded hover:bg-red-600">Logout</a>
        </div>

        <?php if (isset($success)): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>
        <?php if (isset($error)): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="p-4 border-b">
                <h2 class="text-xl font-bold">Daftar Kiriman</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kode Transaksi</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Customer</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tanggal</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Alamat</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nomor Resi</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if (count($transaksi) > 0): ?>
                            <?php foreach ($transaksi as $row): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($row['kode_transaksi']); ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($row['username']); ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap"><?php echo date('d M Y H:i', strtotime($row['tanggal_transaksi'])); ?></td>
                                    <td class="px-6 py-4"><?php echo htmlspecialchars($row['alamat']); ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="px-2 py-1 text-xs rounded-full 
                                            <?php echo $row['status'] == 'completed' ? 'bg-green-100 text-green-800' : 'bg-blue-100 text-blue-800'; ?>">
                                            <?php echo ucfirst($row['status']); ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($row['nomor_resi'] ?? '-'); ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <?php if ($row['status'] == 'dikirim'): ?>
                                            <form method="POST">
                                                <input type="hidden" name="transaksi_id" value="<?php echo $row['transaksi_id']; ?>">
                                                <input type="text" name="nomor_resi" placeholder="Masukkan nomor resi" 
                                                       class="border rounded px-2 py-1 mb-2 w-40" 
                                                       value="<?php echo htmlspecialchars($row['nomor_resi'] ?? ''); ?>" required>
                                                <select name="status" class="border rounded px-2 py-1 mb-2">
                                                    <option value="dikirim">Dikirim</option>
                                                    <option value="completed">Selesai</option>
                                                </select>
                                                <button type="submit" name="update_status" 
                                                        class="bg-blue-500 text-white px-2 py-1 rounded hover:bg-blue-600">
                                                    Update
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <span class="text-gray-500">Selesai</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="px-6 py-4 text-center text-gray-500">Tidak ada kiriman ditemukan</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>