<?php
session_start();
include '../dbconfig.php';

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    // Gunakan prepared statement untuk keamanan
    $stmt = mysqli_prepare($conn, "SELECT * FROM user WHERE email = ?");
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) == 1) {
        $user = mysqli_fetch_assoc($result);

        // Verifikasi password
        if (password_verify($password, $user['password'])) {
            $_SESSION['email'] = $email;
            $_SESSION['user_id'] = $user['user_id']; // Simpan user_id juga

            // Redirect ke halaman profil user
            header("Location: profil_user.php"); // Arahkan ke tampilan user
            exit();
        } else {
            $error = "Password salah";
        }
    } else {
        $error = "Email tidak ditemukan";
    }

    mysqli_stmt_close($stmt);
    mysqli_close($conn);
}

// Debugging: Tampilkan error jika ada
if (!empty($error)) {
    error_log($error);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Laviade Studio</title>
    <link rel="stylesheet" href="../Login.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
</head>
<body class="flex flex-col min-h-screen">

<?php include "../layout/Navbar.php"; ?>

<!-- Konten Utama -->
<div class="flex-grow relative w-full h-full flex justify-center items-center">
    <!-- Gambar Latar Belakang -->
    <img id="backgroundImage" src="../aset/d.jpg" alt="background" class="absolute inset-0 w-full h-full object-cover z-0 mt-40">

    <!-- Form Login -->
    <div id="loginForm" class="relative z-10 bg-white bg-opacity-80 p-8 rounded-lg shadow-lg max-w-md w-full mt-52">
        <div class="login-header text-center mb-6">
            <h1 id="formTitleText" class="text-2xl font-bold">LAVIADE STUDIO</h1>
            <p id="formSubtitleText" class="text-gray-600">Selamat datang kembali! Silakan login ke akun Anda.</p>
        </div>

        <?php if (!empty($error)) : ?>
            <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
                <?= htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form class="login-form" action="login.php" method="POST">
            <div class="mb-4">
                <label for="email" class="block text-sm font-medium text-gray-700">Alamat Email</label>
                <input type="email" id="email" name="email" placeholder="Masukkan email Anda" required
                       class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-black focus:border-black">
            </div>
            <div class="mb-4">
                <label for="password" class="block text-sm font-medium text-gray-700">Kata Sandi</label>
                <input type="password" id="password" name="password" placeholder="Masukkan kata sandi Anda" required
                       class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-black focus:border-black">
            </div>
            <div class="mb-6 text-right">
                <a href="ForgotPw.html" class="text-sm text-gray-600 hover:text-black">Lupa Kata Sandi?</a>
            </div>
            <button type="submit"
                    class="w-full bg-black text-white py-2 px-4 rounded-md hover:bg-gray-800 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-black">
                Login
            </button>
        </form>

        <div class="login-footer text-center mt-4">
            <p class="text-sm text-gray-900">Belum punya akun? <a href="register.php" class="text-gray-900 hover:text-black">Daftar</a></p>
        </div>
    </div>
</div>

<?php include "../layout/footer.html"; ?>

<!-- Optional JS Interaktif -->
<script>
// Kosongkan dulu, bisa ditambahin animasi nanti
</script>

</body>
</html>