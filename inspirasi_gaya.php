<?php
include 'dbconfig.php'; 

// Ambil semua artikel buat galeri
$articles = [];
$result = $conn->query("SELECT * FROM artikel ORDER BY tanggal_publish DESC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $articles[] = $row;
    }
    $result->free();
}

// Tutup koneksi
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inspirasi Gaya - Laviade</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Font Urban (kaya Savage) -->
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Montserrat:wght@400;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Montserrat', sans-serif;
        }
        .title-font {
            font-family: 'Bebas Neue', sans-serif;
        }
        
    </style>
</head>
<body class="bg-white text-gray-900">
    <!-- NAVBAR (Savage-style: Minimal) -->
    <?php include "./layout/Navbar.php"; ?>

    <!-- HERO SECTION -->
    <section class="relative h-screen flex items-center justify-center bg-black overflow-hidden">
        <video autoplay muted loop class="absolute inset-0 w-full h-full object-cover opacity-70">
            <source src="assets/videos/hero-video.mp4" type="video/mp4">
        </video>
        <div class="relative z-10 text-center px-4">
            <h1 class="title-font text-6xl md:text-8xl text-white mb-4">INSPIRASI GAYA</h1>
            <p class="text-xl text-gray-300 max-w-2xl mx-auto">Streetwear culture by Laviade</p>
        </div>
    </section>

    <!-- GALLERY SECTION -->
    <section class="container mx-auto px-4 py-20">
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
            <?php foreach ($articles as $article): ?>
                <div class="group relative overflow-hidden rounded-lg shadow-md hover:shadow-xl transition-all duration-300">

                <div class="aspect-w-6 aspect-h-4">
                        <img 
                            src="uploads/<?php echo htmlspecialchars($article['gambar']); ?>" 
                            alt="<?php echo htmlspecialchars($article['judul']); ?>" 
                            class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105"
                            loading="lazy"
                        >
                    </div>
                    
                    <!-- Overlay Text -->
                    <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/30 to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-300 flex items-end p-6">
                        <div class="transform translate-y-5 group-hover:translate-y-0 transition-transform duration-300">
                            <h2 class="title-font text-2xl text-white"><?php echo htmlspecialchars($article['judul']); ?></h2>
                            <p class="text-white/80 text-sm"><?php echo date('d M Y', strtotime($article['tanggal_publish'])); ?></p>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <?php include "./layout/footer.html"; ?>

    <script>
        // Load More (Simulasi AJAX)
        document.querySelector('button').addEventListener('click', () => {
            fetch('load-more.php')
                .then(response => response.text())
                .then(html => {
                    document.querySelector('.savage-grid').insertAdjacentHTML('beforeend', html);
                });
        });
    </script>
</body>
</html>