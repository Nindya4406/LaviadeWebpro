<?php include '../dbconfig.php'; ?>
<!-- Topbar -->
<nav class="bg-white shadow-sm">
    <div class="flex justify-between items-center px-6 py-4">
        <h2 class="text-xl font-semibold text-gray-800">
            <?= 
                basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'Dashboard' : 
                (basename($_SERVER['PHP_SELF']) == 'produk.php' ? 'Produk' : 
                (basename($_SERVER['PHP_SELF']) == 'transaksi.php' ? 'Transaksi' : 
                (basename($_SERVER['PHP_SELF']) == 'user.php' ? 'User' : 
                (basename($_SERVER['PHP_SELF']) == 'artikel.php' ? 'Artikel' : 
                (basename($_SERVER['PHP_SELF']) == 'laporan_penjualan.php' ? 'Laporan Penjualan' : 
                (basename($_SERVER['PHP_SELF']) == 'laporan_produk.php' ? 'Laporan Produk' : 'Admin'))))))
            ?>
        </h2>
        <div class="flex items-center">
            <div class="relative">
                <span class="mr-2 d-none d-lg-inline text-gray-600"><?= htmlspecialchars($_SESSION['admin']['username']) ?></span>
                <img class="img-profile rounded-circle" src="../uploads/<?= $_SESSION['admin']['profile_photo'] ?? 'img/profile.png' ?>" width="32" alt="Profile">
            </div>
        </div>
    </div>
</nav>