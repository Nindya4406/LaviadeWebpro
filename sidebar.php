<div class="w-64 bg-gray-800 text-white flex flex-col">
    <!-- Logo/Brand -->
    <div class="p-4 border-b border-gray-700">
        <h1 class="text-xl font-bold">Laviade Admin</h1>
    </div>
    
    <!-- Navigation -->
    <nav class="flex-1 overflow-y-auto">
        <div class="p-4">
            <h3 class="text-xs uppercase text-gray-400 font-bold mb-2">Main</h3>
            <ul>
                <li>
                    <a href="dashboard.php" class="block py-2 px-3 rounded <?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'bg-gray-700 text-white' : 'hover:bg-gray-700 text-gray-300 hover:text-white' ?>">
                        <i class="fas fa-tachometer-alt mr-2"></i> Dashboard
                    </a>
                </li>
                <li>
                    <a href="produk.php" class="block py-2 px-3 rounded <?= basename($_SERVER['PHP_SELF']) == 'produk.php' ? 'bg-gray-700 text-white' : 'hover:bg-gray-700 text-gray-300 hover:text-white' ?>">
                        <i class="fas fa-boxes mr-2"></i> Produk
                    </a>
                </li>
                <li>
                    <a href="transaksi.php" class="block py-2 px-3 rounded <?= basename($_SERVER['PHP_SELF']) == 'transaksi.php' ? 'bg-gray-700 text-white' : 'hover:bg-gray-700 text-gray-300 hover:text-white' ?>">
                        <i class="fas fa-shopping-cart mr-2"></i> Transaksi
                    </a>
                </li>
                <li>
                    <a href="user.php" class="block py-2 px-3 rounded <?= basename($_SERVER['PHP_SELF']) == 'user.php' ? 'bg-gray-700 text-white' : 'hover:bg-gray-700 text-gray-300 hover:text-white' ?>">
                        <i class="fas fa-users mr-2"></i> User
                    </a>
                </li>
                <li>
                    <a href="artikel.php" class="block py-2 px-3 rounded <?= basename($_SERVER['PHP_SELF']) == 'artikel.php' ? 'bg-gray-700 text-white' : 'hover:bg-gray-700 text-gray-300 hover:text-white' ?>">
                        <i class="fas fa-newspaper mr-2"></i> Artikel
                    </a>
                </li>
            </ul>
        </div>
        
        <div class="p-4 border-t border-gray-700">
            <h3 class="text-xs uppercase text-gray-400 font-bold mb-2">Reports</h3>
            <ul>
                <li>
                    <a href="laporan_penjualan.php" class="block py-2 px-3 rounded <?= basename($_SERVER['PHP_SELF']) == 'laporan_penjualan.php' ? 'bg-gray-700 text-white' : 'hover:bg-gray-700 text-gray-300 hover:text-white' ?>">
                        <i class="fas fa-chart-line mr-2"></i> Laporan Penjualan
                    </a>
                </li>
                <li>
                    <a href="laporan_produk.php" class="block py-2 px-3 rounded <?= basename($_SERVER['PHP_SELF']) == 'laporan_produk.php' ? 'bg-gray-700 text-white' : 'hover:bg-gray-700 text-gray-300 hover:text-white' ?>">
                        <i class="fas fa-chart-pie mr-2"></i> Laporan Produk
                    </a>
                </li>
            </ul>
        </div>
    </nav>
    
    <!-- User Profile -->
    <div class="p-4 border-t border-gray-700">
        <div class="flex items-center">
            <div class="w-10 h-10 rounded-full bg-gray-600 flex items-center justify-center">
                <i class="fas fa-user"></i>
            </div>
            <div class="ml-3">
                <p class="font-medium"><?= $_SESSION['admin']['username'] ?? 'Admin' ?></p>
                <p class="text-xs text-gray-400">Administrator</p>
            </div>
        </div>
        <a href="logout.php" class="block mt-4 text-center py-2 px-4 bg-red-600 hover:bg-red-700 rounded text-sm">
            <i class="fas fa-sign-out-alt mr-1"></i> Logout
        </a>
    </div>
</div>