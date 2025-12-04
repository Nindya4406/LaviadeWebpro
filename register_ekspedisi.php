<?php
session_start();
include 'config/dbconfig.php';

// Cek apakah user adalah admin
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header("Location: login_admin.php");
    exit;
}

$error = null;
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kurir_id = (int)($_POST['kurir_id'] ?? 0);
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $nama = $_POST['nama'] ?? '';
    $email = $_POST['email'] ?? '';

    if (empty($kurir_id) || empty($username) || empty($password) || empty($nama)) {
        $error = "Semua kolom wajib diisi.";
    } elseif (strlen($password) < 6) {
        $error = "Password minimal 6 karakter.";
    } else {
        // Cek apakah username sudah ada
        $stmt = $conn->prepare("SELECT COUNT(*) FROM ekspedisi WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $stmt->bind_result($count);
        $stmt->fetch();
        $stmt->close();

        if ($count > 0) {
            $error = "Username sudah digunakan.";
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO ekspedisi (kurir_id, username, password, nama, email) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("issss", $kurir_id, $username, $hashed_password, $nama, $email);
            if ($stmt->execute()) {
                $success = "Akun ekspedisi berhasil dibuat.";
            } else {
                $error = "Gagal membuat akun: " . $conn->error;
            }
            $stmt->close();
        }
    }
}

// Ambil daftar kurir untuk dropdown
$kurir_list = $conn->query("SELECT kurir_id, nama_kurir FROM kurir ORDER BY nama_kurir");
$conn->close();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register Ekspedisi - ClothStudio</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 flex items-center justify-center h-screen">
    <div class="bg-white p-8 rounded-lg shadow-lg w-full max-w-md">
        <h2 class="text-2xl font-bold mb-6 text-center">Register Ekspedisi</h2>
        <?php if ($error): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>
        <form method="POST">
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700">Kurir</label>
                <select name="kurir_id" required class="w-full px-3 py-2 border rounded-lg">
                    <option value="">Pilih Kurir</option>
                    <?php while ($kurir = $kurir_list->fetch_assoc()): ?>
                        <option value="<?php echo $kurir['kurir_id']; ?>">
                            <?php echo htmlspecialchars($kurir['nama_kurir']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700">Username</label>
                <input type="text" name="username" required class="w-full px-3 py-2 border rounded-lg">
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700">Password</label>
                <input type="password" name="password" required class="w-full px-3 py-2 border rounded-lg">
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700">Nama</label>
                <input type="text" name="nama" required class="w-full px-3 py-2 border rounded-lg">
            </div>
            <div class="mb-6">
                <label class="block text-sm font-medium text-gray-700">Email (Opsional)</label>
                <input type="email" name="email" class="w-full px-3 py-2 border rounded-lg">
            </div>
            <button type="submit" class="w-full bg-blue-500 text-white py-2 rounded-lg hover:bg-blue-600">Daftar</button>
        </form>
        <p class="mt-4 text-center text-sm">
            Kembali ke <a href="dashboard_admin.php" class="text-blue-500 hover:underline">Dashboard Admin</a>
        </p>
    </div>
</body>
</html>