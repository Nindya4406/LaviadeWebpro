<?php
//include '../dbconfig.php'; 
//  include "./users/check_login.php";

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['query'])) {
    $query = urlencode(trim($_GET['query']));
    if (!isset($_GET['from_search_results'])) {
        echo "Redirecting to: /search_results.php?query=$query"; // Tambah log debug
        header("Location: ./search_results.php?query=$query&from_search_results=1"); 
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laviade</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        #search-container {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            background: white;
            padding: 1rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            z-index: 50;
        }
        .search-results {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: white;
            max-height: 400px;
            overflow-y: auto;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            z-index: 40;
        }
        .search-item {
            padding: 10px;
            border-bottom: 1px solid #eee;
            display: flex;
            align-items: center;
        }
        .search-item:hover {
            background-color: #f8f9fa;
        }
        .search-item-img {
            width: 50px;
            height: 50px;
            object-fit: cover;
            margin-right: 10px;
        }
    </style>
</head>
<body>
    <header>
        <main>
            <!-- Navbar -->
            <nav id="navbar" class="fixed top-0 left-0 right-0 z-40 flex justify-between items-center p-2 bg-white shadow-sm">
                <div class="relative">
                    <!-- Hamburger Button -->
                    <button id="hamburger" class="p-2 text-black">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-6 h-6">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                </div>
                
                <!-- Logo Tetap di Tengah -->
                <a href="./index.php" class="absolute left-1/2 transform -translate-x-1/2">
                    <img id="logo-image" src="./aset/png logo.png" class="object-cover h-14 w-14">
                </a>
                
                <!-- Navbar Buttons -->
                <div class="flex space-x-4 items-center">
                    <!-- Search Icon Button -->
                    <button id="search-toggle" class="flex items-center transition duration-300 hover:scale-105">
                        <svg class="text-black" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="35" height="35" fill="none" viewBox="0 0 24 24">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="m21 21-3.5-3.5M17 10a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z"/>
                        </svg>
                    </button>
                    
                    <!-- Cart Icon -->
                    <a href="./keranjang.php" class="flex items-center transition duration-300 hover:scale-105">
                        <svg class="text-black" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="35" height="35" fill="none" viewBox="0 0 24 24">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M5 4h1.5L9 16m0 0h8m-8 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4Zm8 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4Zm-8.5-3h9.25L19 7H7.312"/>
                        </svg>
                    </a>
                    
                    <!-- User Icon -->
                    <?php if (isset($_SESSION['user_id'])) { ?>
                        <a href="./users/profil_user.php" class="flex items-center transition duration-300 hover:scale-105">
                            <svg class="text-black" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="37" height="37" fill="none" viewBox="0 0 24 24">
                                <path stroke="currentColor" stroke-width="1.5" d="M7 17v1a1 1 0 0 0 1 1h8a1 1 0 0 0 1-1v-1a3 3 0 0-3-3h-4a3 3 0 0-3 3Zm8-9a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                            </svg>
                        </a>
                    <?php } else { ?>
                        <a href="./users/login.php" class="flex items-center transition duration-300 hover:scale-105">
                            <svg class="text-black" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="37" height="37" fill="none" viewBox="0 0 24 24">
                                <path stroke="currentColor" stroke-width="1.5" d="M7 17v1a1 1 0 0 0 1 1h8a1 1 0 0 0 1-1v-1a3 3 0 0-3h-4a3 3 0 0-3 3Zm8-9a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                            </svg>
                        </a>
                    <?php } ?>
                </div>
                
                <!-- Search Bar (Awalnya Tersembunyi) -->
                <div id="search-container">
                    <form  action="./search_results.php" method="GET" class="flex items-center w-full max-w-4xl mx-auto relative">
                        <button type="button" id="close-search" class="mr-4 text-gray-500 hover:text-black">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-6 h-6">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                        <input type="text" name="query" id="search-input" placeholder="Search..." 
                               class="flex-1 py-2 px-4 rounded-full border border-gray-300 focus:outline-none focus:ring-2 focus:ring-black focus:border-transparent" 
                               autocomplete="off">
                        <button type="submit" class="ml-4 p-2 text-gray-500 hover:text-black">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-6 h-6">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                            </svg>
                        </button>
                        
                        <!-- Hasil Pencarian Live -->
                        <div id="live-search-results" class="search-results hidden"></div>
                    </form>
                </div>
            </nav>
            
            <!-- Mobile Menu -->
            <div id="menu" class="fixed top-0 left-0 w-72 h-full bg-white backdrop-blur-md bg-opacity-90 transform -translate-x-full transition-transform duration-300 z-50">
                <button id="close" class="absolute top-4 right-4 text-black">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-6 h-6">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
                <nav class="flex flex-col space-y-4 p-6">
                    <a href="./index.php" class="text-base font-medium text-gray-500 hover:text-black">HOME</a>
                    <a href="./shopAll.php" class="text-base font-medium text-gray-500 hover:text-black">SHOPS</a>
                    <a href="categories.html" class="text-base font-medium text-gray-500 hover:text-black">CATEGORIES</a>
                    <a href="./inspirasi_gaya.php" class="text-base font-medium text-gray-500 hover:text-black">INSPIRASI GAYA</a>
                    <a href="about.html" class="text-base font-medium text-gray-500 hover:text-black">ABOUT US</a>
                    <a href="./contactUs.php" class="text-base font-medium text-gray-500 hover:text-black">CONTACT US</a>
                </nav>
            </div>
        </main>
    </header>

    <script>
    // Pastikan DOM sudah sepenuhnya dimuat
    document.addEventListener('DOMContentLoaded', function() {
        // JavaScript untuk menu mobile
        const hamburger = document.getElementById('hamburger');
        const menu = document.getElementById('menu');
        const closeMenu = document.getElementById('close');
        
        if (hamburger && menu && closeMenu) {
            hamburger.addEventListener('click', function() {
                menu.classList.remove('-translate-x-full');
            });

            closeMenu.addEventListener('click', function() {
                menu.classList.add('-translate-x-full');
            });
        }

        // JavaScript untuk search toggle
        const searchToggle = document.getElementById('search-toggle');
        const searchContainer = document.getElementById('search-container');
        const closeSearch = document.getElementById('close-search');
        const searchInput = document.getElementById('search-input');
        const liveResults = document.getElementById('live-search-results');

        if (searchToggle && searchContainer && closeSearch) {
            // Sembunyikan search container saat pertama kali load
            searchContainer.style.display = 'none';
            
            searchToggle.addEventListener('click', function(e) {
                e.preventDefault();
                
                // Toggle display search container
                if (searchContainer.style.display === 'none') {
                    searchContainer.style.display = 'block';
                    searchInput.focus();
                    // Scroll ke atas
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                } else {
                    searchContainer.style.display = 'none';
                    liveResults.classList.add('hidden');
                }
            });

            closeSearch.addEventListener('click', function(e) {
                e.preventDefault();
                searchContainer.style.display = 'none';
                liveResults.classList.add('hidden');
            });
        }

        // Live Search Functionality
        if (searchInput && liveResults) {
            searchInput.addEventListener('input', function() {
                const query = this.value.trim();
                
                if (query.length > 2) {
                    fetchLiveSearchResults(query);
                } else {
                    liveResults.classList.add('hidden');
                }
            });

            // Hide results when clicking outside
            document.addEventListener('click', function(e) {
                if (!e.target.closest('#search-container')) {
                    liveResults.classList.add('hidden');
                }
            });
        }

        function fetchLiveSearchResults(query) {
            fetch(`live_search.php?query=${encodeURIComponent(query)}`)
                .then(response => response.json())
                .then(data => {
                    if (data.length > 0) {
                        liveResults.innerHTML = '';
                        data.forEach(product => {
                            const item = document.createElement('a');
                            item.href = `product.php?id=${product.produk_id}`;
                            item.className = 'search-item';
                            item.innerHTML = `
                                <img src="./uploads/${product.gambar_produk || 'default-product.jpg'}" 
                                     class="search-item-img" 
                                     alt="${product.nama_produk}">
                                <div>
                                    <h4 class="font-medium">${product.nama_produk}</h4>
                                    <p class="text-gray-600">Rp ${new Intl.NumberFormat('id-ID').format(product.harga)}</p>
                                </div>
                            `;
                            liveResults.appendChild(item);
                        });
                        liveResults.classList.remove('hidden');
                    } else {
                        liveResults.innerHTML = '<div class="search-item text-gray-500">Produk tidak ditemukan</div>';
                        liveResults.classList.remove('hidden');
                    }
                })
                .catch(error => {
                    console.error('Error fetching search results:', error);
                    liveResults.innerHTML = '<div class="search-item text-gray-500">Error loading results</div>';
                    liveResults.classList.remove('hidden');
                });
        }
    });
    document.getElementById('search-box').addEventListener('keypress', function(e) {
  if (e.key === 'Enter') {
    e.preventDefault();
    document.getElementById('search-form').submit();
  }
});

    </script>
</body>
</html>