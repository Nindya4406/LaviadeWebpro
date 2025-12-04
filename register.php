<?php
include "../dbconfig.php"; // Menghubungkan ke file konfigurasi database

// Mengecek jika form di-submit
if (isset($_POST["register"])) {
    $username = $_POST["username"] ?? ''; // Ambil data username dari form
    $email = $_POST["email"] ?? ''; // Ambil data email dari form
    $password = $_POST["password"] ?? ''; // Ambil data password dari form

    // Jika semua inputan tidak kosong
    if ($username && $email && $password) {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT); // Enkripsi password

        // Query untuk memasukkan data pengguna ke database
        $sql = "INSERT INTO user (username, email, password) VALUES ('$username', '$email', '$hashedPassword')";
        
        // Menjalankan query
        if (mysqli_query($conn, $sql)) {
            echo "<script>alert('Registrasi berhasil!'); window.location.href = '../index.php';</script>"; // Berhasil registrasi
        } else {
            echo "Gagal registrasi: " . mysqli_error($conn); // Jika gagal
        }
    } else {
        echo "Semua field wajib diisi!"; // Jika ada form yang kosong
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
</head>
<body>
    <?php include "../layout/Navbar.php"?>

    <main>
    <div class="min-h-screen bg-cover bg-center mt-10" style="background-image: url('../aset/d.jpg');">
      <div class="flex justify-center items-center pt-32">
          <div class="bg-white bg-opacity-80 p-8 rounded-lg shadow-lg">
              <h1 id="formTitleText" class="text-center text-2xl font-bold">Register Here!</h1>
              <p id="formSubtitleText" class="text-center text-gray-600 mb-5">Welcome! Please create your account.</p>
              
              
              <form action="register.php" method="POST" class="max-w-sm mx-auto mt-5 p-4 rounded-lg shadow-lg">
                  <div class="mb-5">
                      <label for="username" class="block mb-2 text-sm font-medium text-gray-900">Your name</label>
                      <input type="text" id="username" name="username" class="shadow-sm bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2.5" placeholder="e.g asep" required />
                  </div>
                  <div class="mb-5">
                      <label for="email" class="block mb-2 text-sm font-medium text-gray-900">Your Email</label>
                      <div class="relative">
                          <input type="email" id="email" name="email" class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2.5" placeholder="name@flowbite.com" required>
                      </div>
                  </div>
                  <div class="mb-5">
                      <label for="password" class="block mb-2 text-sm font-medium text-gray-900">Your password</label>
                      <input type="password" id="password" name="password" class="shadow-sm bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2.5" placeholder="Password" required />
                </div>
                <button type="submit" name="register" class="w-full text-white bg-gray-700 hover:bg-gray-900 focus:ring-4 focus:outline-none focus:ring-blue-300 font-medium rounded-lg text-sm px-5 py-2.5">Register new account</button>
            </form>
        </div>
    </div>
</div>
    </main>

    <?php include "../layout/footer.html"?>
    <script src="js/home.js"></script>
</body>
</html>