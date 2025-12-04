<?php
include 'dbconfig.php';
include "./users/check_login.php";

if (!isset($_SESSION['user_id'])) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['buy_now'])) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Anda harus login terlebih dahulu.']);
        exit;
    }
    header("Location: Login.html");
    exit;
}

$user_id = (int)$_SESSION['user_id'];

/* =======================================================
   AMBIL ALAMAT TERSIMPAN
   =======================================================*/
$alamat_list = [];
$stmt = $conn->prepare("SELECT alamat_id, jalan, kota, provinsi, kode_pos FROM alamat WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) { $alamat_list[] = $row; }
$stmt->close();

/* =======================================================
   PROSES BUY NOW (langsung dari halaman produk)
   =======================================================*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['buy_now']) && $_POST['buy_now'] == 1) {
    header('Content-Type: application/json');

    $produk_id = $_POST['produk_id'] ?? null;
    $size      = $_POST['size']      ?? null;
    $price     = $_POST['price']     ?? null;
    $quantity  = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;

    if (!$produk_id || !$size || !$price) {
        echo json_encode(['success' => false, 'message' => 'Data tidak lengkap.']);
        exit;
    }

    $stmt = $conn->prepare("SELECT stok, nama_produk, harga FROM produk WHERE produk_id = ?");
    $stmt->bind_param("i", $produk_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $produk = $result->fetch_assoc();
    $stmt->close();

    if (!$produk || $produk['stok'] < $quantity) {
        echo json_encode(['success' => false, 'message' => 'Stok tidak cukup atau produk tidak ditemukan.']);
        exit;
    }

    $conn->begin_transaction();
    try {
        $subtotal = $quantity * $price;

        $stmt = $conn->prepare("
            INSERT INTO transaksi (user_id, total, status, tanggal_transaksi)
            VALUES (?, ?, 'pending', NOW())
        ");
        $stmt->bind_param("id", $user_id, $subtotal);
        $stmt->execute();
        $transaksi_id = $conn->insert_id;
        $stmt->close();

        $stmt = $conn->prepare("
            INSERT INTO item_transaksi (transaksi_id, produk_id, jumlah, harga, subtotal, ukuran)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("iiidds", $transaksi_id, $produk_id, $quantity, $price, $subtotal, $size);
        $stmt->execute();
        $stmt->close();

        $stmt = $conn->prepare("UPDATE produk SET stok = stok - ? WHERE produk_id = ?");
        $stmt->bind_param("ii", $quantity, $produk_id);
        $stmt->execute();
        $stmt->close();

        $conn->commit();
        echo json_encode(['success' => true, 'transaksi_id' => $transaksi_id]);
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => 'Error saat memproses transaksi: ' . $e->getMessage()]);
    }
    $conn->close();
    exit;
}

/* =======================================================
   KERANJANG – Ambil item ter-pilih
   =======================================================*/
$selected_items = isset($_POST['selected_items']) && is_array($_POST['selected_items'])
    ? array_map('intval', $_POST['selected_items'])
    : [];

$cart_items = null;
$cart_count = 0;
$cart_data  = [];

if (!empty($selected_items)) {
    $placeholders = implode(',', array_fill(0, count($selected_items), '?'));
    $query = "SELECT k.*, p.nama_produk, p.harga, p.gambar_produk
              FROM keranjang k
              JOIN produk p ON k.produk_id = p.produk_id
              WHERE k.user_id = ? AND k.keranjang_id IN ($placeholders)";

    $stmt = $conn->prepare($query);
    $stmt->bind_param("i" . str_repeat("i", count($selected_items)), $user_id, ...$selected_items);
    $stmt->execute();
    $cart_items = $stmt->get_result();
    $cart_count = $cart_items->num_rows;
    while ($item = $cart_items->fetch_assoc()) { $cart_data[] = $item; }
    $stmt->close();
}

/* =======================================================
   MODE “upload bukti” – Ambil transaksi lama
   =======================================================*/
if (isset($_GET['transaksi_id']) && !empty($_GET['transaksi_id'])) {
    $transaksi_id = (int)$_GET['transaksi_id'];
    $stmt = $conn->prepare("
        SELECT t.*, it.produk_id, it.jumlah, it.harga, it.subtotal, it.ukuran,
               p.nama_produk, p.gambar_produk
        FROM transaksi t
        JOIN item_transaksi it ON t.transaksi_id = it.transaksi_id
        JOIN produk p ON it.produk_id = p.produk_id
        WHERE t.transaksi_id = ? AND t.user_id = ?
    ");
    $stmt->bind_param("ii", $transaksi_id, $user_id);
    $stmt->execute();
    $cart_items = $stmt->get_result();
    $cart_count = $cart_items->num_rows;
    $cart_data  = [];
    while ($item = $cart_items->fetch_assoc()) { $cart_data[] = $item; }
    $stmt->close();
}

/* =======================================================
   HITUNG TOTAL SEMENTARA
   =======================================================*/
$total = 0;
foreach ($cart_data as $item) {
    $qty       = isset($item['jumlah']) ? (int)$item['jumlah'] : 1;
    $subtotal  = isset($item['subtotal']) ? $item['subtotal'] : ($qty * $item['harga']);
    $total    += $subtotal;
}

/* =======================================================
   DATA EKSPEDISI
   =======================================================*/
$expeditions = $conn->query("
    SELECT
        ekspedisi_id   AS ekspedisi_id,
        nama_ekspedisi AS nama_ekspedisi,
        estimasi_pengiriman,
        biaya_pengiriman
    FROM ekspedisi
    ORDER BY nama_ekspedisi
");

/* =======================================================
   MAPPING METODE PEMBAYARAN
   =======================================================*/
$payment_mapping = [
    1 => ['method' => 'cod',         'label' => 'Cash on Delivery (COD)', 'icon' => '<i class="fa fa-money text-green-600"></i>',  'description' => 'Bayar ketika barang diterima'],
    2 => ['method' => 'transfer',    'label' => 'Transfer Bank',          'icon' => '<i class="fa fa-bank text-blue-600"></i>',   'description' => 'Transfer manual ke rekening kami', 'details' => 'BCA 123-456-789 a/n Admin LAVIADE'],
    3 => ['method' => 'va',          'label' => 'Virtual Account',        'icon' => '<i class="fa fa-credit-card-alt text-purple-600"></i>', 'description' => 'Bayar melalui Virtual Account', 'details' => 'Nomor VA: 9876543210 (Bank Mandiri)'],
    4 => ['method' => 'credit_card', 'label' => 'Kartu Kredit',           'icon' => '<i class="fa fa-credit-card text-orange-600"></i>',     'description' => 'Bayar dengan kartu kredit', 'details' => 'Masukkan detail kartu kredit Anda pada halaman pembayaran aman kami'],
];

/* =======================================================
   SUBMIT CHECKOUT
   =======================================================*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checkout_submit'])) {
    $alamat_id      = isset($_POST['alamat_id']) && $_POST['alamat_id'] !== 'new' ? (int)$_POST['alamat_id'] : null;
    $nama_penerima  = $_POST['nama_penerima']  ?? '';
    $no_telepon     = $_POST['no_telepon']     ?? '';
    $jalan          = $_POST['jalan']          ?? '';
    $kota           = $_POST['kota']           ?? '';
    $provinsi       = $_POST['provinsi']       ?? '';
    $kode_pos       = $_POST['kode_pos']       ?? '';
    $catatan        = $_POST['catatan']        ?? '';
    $ekspedisi_id   = (int)($_POST['ekspedisi_id'] ?? 0);
    $pembayaran_id  = (int)($_POST['pembayaran_id'] ?? 0);
    $save_alamat    = isset($_POST['save_alamat']) && $_POST['save_alamat'] === '1';
    $selected_items = $_POST['selected_items'] ?? [];

    // Validasi: nama_penerima dan no_telepon wajib, alamat wajib jika alamat_id tidak dipilih
    if (empty($nama_penerima) || empty($no_telepon) || empty($ekspedisi_id) || empty($pembayaran_id) ||
        (!$alamat_id && (empty($jalan) || empty($kota) || empty($provinsi)))) {
        $error_message = "Nama penerima, no telepon, ekspedisi, dan metode pembayaran wajib diisi. Jika tidak memilih alamat tersimpan, kolom alamat juga wajib diisi.";
    } else {
        /* biaya kirim */
        $stmt = $conn->prepare("SELECT biaya_pengiriman FROM ekspedisi WHERE ekspedisi_id = ?");
        $stmt->bind_param("i", $ekspedisi_id);
        $stmt->execute();
        $result           = $stmt->get_result();
        $biaya_pengiriman = $result->num_rows ? $result->fetch_assoc()['biaya_pengiriman'] : 0;
        $stmt->close();

        $grand_total    = $total + $biaya_pengiriman;
        $kode_transaksi = 'TRX' . date('YmdHis') . rand(100, 999);

        // Jika alamat_id dipilih, ambil data alamat dari database
        if ($alamat_id) {
            $stmt = $conn->prepare("SELECT jalan, kota, provinsi, kode_pos FROM alamat WHERE alamat_id = ? AND user_id = ?");
            $stmt->bind_param("ii", $alamat_id, $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($alamat = $result->fetch_assoc()) {
                $jalan = $alamat['jalan'];
                $kota = $alamat['kota'];
                $provinsi = $alamat['provinsi'];
                $kode_pos = $alamat['kode_pos'];
            }
            $stmt->close();
        }

        $conn->begin_transaction();
        try {
            /* update transaksi lama atau buat baru */
            if (isset($_GET['transaksi_id']) && !empty($_GET['transaksi_id'])) {
                $transaksi_id = (int)$_GET['transaksi_id'];
                $stmt = $conn->prepare("
                    UPDATE transaksi SET
                        total = ?, biaya_pengiriman = ?, status = ?, ekspedisi_id = ?,
                        nama_penerima = ?, no_telepon = ?, alamat = ?, catatan = ?,
                        metode_pembayaran = ?, status_pembayaran = ?, kode_transaksi = ?
                    WHERE transaksi_id = ? AND user_id = ?
                ");
                $status            = ($payment_mapping[$pembayaran_id]['method'] === 'cod') ? 'completed' : 'pending';
                $status_bayar      = ($payment_mapping[$pembayaran_id]['method'] === 'cod') ? 'paid' : 'pending';
                $alamat_combined   = "$jalan, $kota, $provinsi" . ($kode_pos ? ", $kode_pos" : '');
                $stmt->bind_param(
                    "ddsissssssii",
                    $grand_total,
                    $biaya_pengiriman,
                    $status,
                    $ekspedisi_id,
                    $nama_penerima,
                    $no_telepon,
                    $alamat_combined,
                    $catatan,
                    $payment_mapping[$pembayaran_id]['method'],
                    $status_bayar,
                    $kode_transaksi,
                    $transaksi_id,
                    $user_id
                );
                $stmt->execute();
                $stmt->close();
            } else {
                /* transaksi baru */
                $status          = ($payment_mapping[$pembayaran_id]['method'] === 'cod') ? 'completed' : 'pending';
                $status_bayar    = ($payment_mapping[$pembayaran_id]['method'] === 'cod') ? 'paid' : 'pending';
                $alamat_combined = "$jalan, $kota, $provinsi" . ($kode_pos ? ", $kode_pos" : '');

                $stmt = $conn->prepare("
                    INSERT INTO transaksi (
                        user_id, total, biaya_pengiriman, status, tanggal_transaksi, ekspedisi_id,
                        nama_penerima, no_telepon, alamat, catatan, metode_pembayaran,
                        status_pembayaran, kode_transaksi
                    ) VALUES (?, ?, ?, ?, NOW(), ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->bind_param(
                    "iddsisisssss",
                    $user_id,
                    $grand_total,
                    $biaya_pengiriman,
                    $status,
                    $ekspedisi_id,
                    $nama_penerima,
                    $no_telepon,
                    $alamat_combined,
                    $catatan,
                    $payment_mapping[$pembayaran_id]['method'],
                    $status_bayar,
                    $kode_transaksi
                );
                $stmt->execute();
                $transaksi_id = $conn->insert_id;
                $stmt->close();

                /* simpan item ke item_transaksi */
                $stmt = $conn->prepare("
                    INSERT INTO item_transaksi (transaksi_id, produk_id, jumlah, harga, subtotal, ukuran)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                foreach ($cart_data as $item) {
                    if (in_array($item['keranjang_id'], $selected_items)) {
                        $produk_id = $item['produk_id'];
                        $jumlah    = $item['jumlah'];
                        $harga     = $item['harga'];
                        $sub_total = $jumlah * $harga;
                        $ukuran    = $item['ukuran'] ?? null;
                        $stmt->bind_param("iiidds", $transaksi_id, $produk_id, $jumlah, $harga, $sub_total, $ukuran);
                        $stmt->execute();
                    }
                }
                $stmt->close();

                /* kurangi stok */
                foreach ($cart_data as $item) {
                    if (in_array($item['keranjang_id'], $selected_items)) {
                        $stmt = $conn->prepare("UPDATE produk SET stok = stok - ? WHERE produk_id = ?");
                        $stmt->bind_param("ii", $item['jumlah'], $item['produk_id']);
                        $stmt->execute();
                        $stmt->close();
                    }
                }

                /* hapus dari keranjang */
                $placeholders = implode(',', array_fill(0, count($selected_items), '?'));
                $stmt = $conn->prepare("DELETE FROM keranjang WHERE user_id = ? AND keranjang_id IN ($placeholders)");
                $stmt->bind_param("i" . str_repeat("i", count($selected_items)), $user_id, ...$selected_items);
                $stmt->execute();
                $stmt->close();
            }

            /* simpan alamat baru jika diminta dan tidak menggunakan alamat tersimpan */
            if ($save_alamat && !$alamat_id) {
                $stmt = $conn->prepare("
                    INSERT INTO alamat (user_id, jalan, kota, provinsi, kode_pos)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->bind_param("issss", $user_id, $jalan, $kota, $provinsi, $kode_pos);
                $stmt->execute();
                $stmt->close();
            }

            $conn->commit();

            // Redirect berdasarkan metode pembayaran
            $payment_method = $payment_mapping[$pembayaran_id]['method'];
            if ($payment_method === 'cod') {
                $_SESSION['transaksi_message'] = "Pesanan Anda telah dikonfirmasi! Terima kasih atas pembelian Anda.";
                header("Location: users/profil_user.php?transaksi_id=$transaksi_id");
            } else {
                $_SESSION['transaksi_message'] = "Pesanan Anda telah dibuat. Silakan unggah bukti pembayaran.";
                $_SESSION['transaksi_id'] = $transaksi_id;
                $_SESSION['kode_transaksi'] = $kode_transaksi;
                $_SESSION['pembayaran_id'] = $pembayaran_id;
                header("Location: upload_payment_proof.php?transaksi_id=$transaksi_id&kode_transaksi=$kode_transaksi");
            }
            exit;
        } catch (Exception $e) {
            $conn->rollback();
            $error_message = "Error saat memproses transaksi: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - LAVIADE</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
        .payment-icon{width:24px;height:24px;margin-right:10px;display:inline-flex;align-items:center;justify-content:center}
    </style>
</head>
<body class="bg-gray-50">
<?php include "layout/Navbar.php"; ?>

<main class="container mx-auto px-4 mt-20 py-8">
    <h1 class="text-2xl font-bold mb-6">Checkout</h1>

    <?php if (isset($error_message)): ?>
    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
        <?= htmlspecialchars($error_message) ?>
    </div>
    <?php endif; ?>

    <?php if ($cart_count > 0): ?>
    <form action="" method="POST" class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- ================================================= -->
        <!-- KOLOM KIRI: ALAMAT, EKSPEDISI, PEMBAYARAN         -->
        <!-- ================================================= -->
        <div class="lg:col-span-2 space-y-6">

            <!-- Alamat -->
            <div class="bg-white rounded-lg shadow p-6">
                <h2 class="text-lg font-bold mb-4">Alamat Pengiriman</h2>
                <div class="mb-6">
                    <h3 class="text-sm font-medium text-gray-700 mb-2">Pilih Alamat</h3>
                    <div class="space-y-3">
                        <label class="flex items-center space-x-3 p-3 border rounded-lg hover:bg-gray-50">
                            <input type="radio" name="alamat_id" value="new" class="h-4 w-4 text-black focus:ring-black" checked onchange="resetAddressForm()">
                            <div>
                                <p class="font-medium">Gunakan alamat baru</p>
                            </div>
                        </label>
                        <?php foreach ($alamat_list as $al): ?>
                        <label class="flex items-center space-x-3 p-3 border rounded-lg hover:bg-gray-50">
                            <input type="radio" name="alamat_id" value="<?= $al['alamat_id'] ?>" class="h-4 w-4 text-black focus:ring-black" onchange='fillAddressForm(<?= json_encode($al) ?>)'>
                            <div>
                                <p class="font-medium"><?= htmlspecialchars($al['jalan']) ?></p>
                                <p class="text-sm text-gray-600">
                                    <?= htmlspecialchars($al['kota'] . ', ' . $al['provinsi'] . ($al['kode_pos'] ? ', ' . $al['kode_pos'] : '')) ?>
                                </p>
                            </div>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="space-y-4" id="address-form">
                    <div>
                        <label class="block text-sm font-medium mb-1">Nama Penerima <span class="text-red-500">*</span></label>
                        <input type="text" name="nama_penerima" id="nama_penerima" class="w-full px-3 py-2 border rounded-lg" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">No. Telepon <span class="text-red-500">*</span></label>
                        <input type="text" name="no_telepon" id="no_telepon" class="w-full px-3 py-2 border rounded-lg" pattern="[0-9]+" title="Masukkan nomor telepon yang valid" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Jalan <span id="jalan-required" class="text-red-500">*</span></label>
                        <input type="text" name="jalan" id="jalan" class="w-full px-3 py-2 border rounded-lg" required>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-medium mb-1">Kota <span id="kota-required" class="text-red-500">*</span></label>
                            <input type="text" name="kota" id="kota" class="w-full px-3 py-2 border rounded-lg" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1">Provinsi <span id="provinsi-required" class="text-red-500">*</span></label>
                            <input type="text" name="provinsi" id="provinsi" class="w-full px-3 py-2 border rounded-lg" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1">Kode Pos</label>
                            <input type="text" name="kode_pos" id="kode_pos" class="w-full px-3 py-2 border rounded-lg">
                        </div>
                    </div>
                    <div class="flex items-center">
                        <input type="checkbox" name="save_alamat" value="1" id="save_alamat" class="h-4 w-4 text-black focus:ring-black">
                        <label for="save_alamat" class="ml-2 text-sm text-gray-600">Simpan alamat ini</label>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Catatan (Opsional)</label>
                        <textarea name="catatan" id="catatan" rows="3" class="w-full px-3 py-2 border rounded-lg"></textarea>
                    </div>
                </div>
            </div>

            <!-- Ekspedisi -->
            <div class="bg-white rounded-lg shadow p-6">
                <h2 class="text-lg font-bold mb-4">Pilih Ekspedisi</h2>
                <div class="space-y-3">
                    <?php while ($e = $expeditions->fetch_assoc()): ?>
                    <label class="flex items-center space-x-3 p-3 border rounded-lg hover:bg-gray-50">
                        <input type="radio" name="ekspedisi_id" value="<?= $e['ekspedisi_id'] ?>" class="h-4 w-4 text-black focus:ring-black" required>
                        <div>
                            <p class="font-medium"><?= htmlspecialchars($e['nama_ekspedisi']) ?></p>
                            <p class="text-sm text-gray-600">Estimasi: <?= htmlspecialchars($e['estimasi_pengiriman']) ?></p>
                            <p class="text-sm text-gray-600">Biaya: Rp <?= number_format($e['biaya_pengiriman'],0,',','.') ?></p>
                        </div>
                    </label>
                    <?php endwhile; ?>
                </div>
            </div>

            <!-- Pembayaran -->
            <div class="bg-white rounded-lg shadow p-6">
                <h2 class="text-lg font-bold mb-4">Metode Pembayaran</h2>
                <div class="space-y-3">
                    <?php foreach ($payment_mapping as $id => $p): ?>
                    <label class="flex items-center space-x-3 p-3 border rounded-lg hover:bg-gray-50">
                        <input type="radio" name="pembayaran_id" value="<?= $id ?>" class="h-4 w-4 text-black focus:ring-black" required>
                        <div class="flex items-center">
                            <span class="payment-icon"><?= $p['icon'] ?></span>
                            <div>
                                <p class="font-medium"><?= $p['label'] ?></p>
                                <p class="text-sm text-gray-600"><?= $p['description'] ?></p>
                            </div>
                        </div>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- ================================================ -->
        <!-- RINGKASAN PESANAN                                -->
        <!-- ================================================ -->
        <div class="bg-white rounded-lg shadow p-6 h-fit">
            <h2 class="text-lg font-bold mb-4">Ringkasan Pesanan</h2>
            <div class="space-y-4">
                <?php foreach ($cart_data as $item): ?>
                <div class="flex justify-between">
                    <div>
                        <p class="font-medium"><?= htmlspecialchars($item['nama_produk']) ?></p>
                        <p class="text-sm text-gray-600">
                            <?php if (isset($item['ukuran']) && $item['ukuran']): ?>
                                Size: <?= htmlspecialchars($item['ukuran']) ?> |
                            <?php endif; ?>
                            Qty: <?= $item['jumlah'] ?>
                        </p>
                    </div>
                    <?php
                        $sub = isset($item['subtotal']) ? $item['subtotal'] : ($item['jumlah'] * $item['harga']);
                    ?>
                    <p class="font-medium">Rp <?= number_format($sub, 0, ',', '.') ?></p>
                </div>
                <?php endforeach; ?>

                <div class="border-t pt-4">
                    <div class="flex justify-between">
                        <p>Subtotal</p>
                        <p>Rp <?= number_format($total,0,',','.') ?></p>
                    </div>
                    <div class="flex justify-between">
                        <p>Biaya Pengiriman</p>
                        <p id="biaya_pengiriman">Rp 0</p>
                    </div>
                    <div class="flex justify-between font-bold text-lg">
                        <p>Total</p>
                        <p id="grand_total">Rp <?= number_format($total,0,',','.') ?></p>
                    </div>
                </div>

                <?php foreach ($selected_items as $sid): ?>
                <input type="hidden" name="selected_items[]" value="<?= $sid ?>">
                <?php endforeach; ?>

                <button type="submit" name="checkout_submit" class="w-full bg-black text-white py-3 rounded-lg hover:bg-gray-800 transition">
                    Buat Pesanan
                </button>
            </div>
        </div>
    </form>
    <?php else: ?>
    <div class="bg-white rounded-lg shadow p-6 text-center">
        <h2 class="text-lg font-bold mb-4">Keranjang Kosong</h2>
        <p class="text-gray-600 mb-4">Tidak ada item untuk di-checkout.</p>
        <a href="shopAll.php" class="inline-block bg-black text-white px-6 py-2 rounded-md hover:bg-gray-800 transition">
            Belanja Sekarang
        </a>    
    </div>
    <?php endif; ?>
</main>

<?php include "layout/footer.html"; ?>

<script>
/* isi otomatis jika pilih alamat tersimpan */
function fillAddressForm(a) {
    document.getElementById('jalan').value = a.jalan;
    document.getElementById('kota').value = a.kota;
    document.getElementById('provinsi').value = a.provinsi;
    document.getElementById('kode_pos').value = a.kode_pos || '';
    // Nonaktifkan kolom alamat, tapi nama_penerima, no_telepon, dan catatan tetap aktif
    document.querySelectorAll('#address-form input:not(#nama_penerima):not(#no_telepon):not(#kode_pos), #address-form textarea:not(#catatan)').forEach(input => {
        input.classList.add('bg-gray-100');
        input.disabled = true;
        input.removeAttribute('required');
    });
    document.querySelectorAll('#jalan-required, #kota-required, #provinsi-required').forEach(span => {
        span.style.display = 'none';
    });
    document.getElementById('save_alamat').disabled = true;
}

/* aktifkan kembali kolom alamat untuk alamat baru */
function resetAddressForm() {
    document.getElementById('jalan').value = '';
    document.getElementById('kota').value = '';
    document.getElementById('provinsi').value = '';
    document.getElementById('kode_pos').value = '';
    document.querySelectorAll('#address-form input:not(#nama_penerima):not(#no_telepon):not(#kode_pos), #address-form textarea:not(#catatan)').forEach(input => {
        input.classList.remove('bg-gray-100');
        input.disabled = false;
        input.setAttribute('required', 'required');
    });
    document.querySelectorAll('#jalan-required, #kota-required, #provinsi-required').forEach(span => {
        span.style.display = 'inline';
    });
    document.getElementById('save_alamat').disabled = false;
}

/* atur ulang form saat halaman dimuat */
document.addEventListener('DOMContentLoaded', () => {
    const alamatRadios = document.querySelectorAll('input[name="alamat_id"]');
    alamatRadios.forEach(radio => {
        radio.addEventListener('change', () => {
            if (radio.checked && radio.value === 'new') {
                resetAddressForm();
            } else if (radio.checked) {
                fillAddressForm(JSON.parse(radio.getAttribute('onchange').match(/\{.*\}/)[0]));
            }
        });
    });

    // Deteksi input pada kolom alamat untuk memilih "Gunakan alamat baru"
    document.querySelectorAll('#jalan, #kota, #provinsi, #kode_pos').forEach(input => {
        input.addEventListener('input', () => {
            document.querySelector('input[name="alamat_id"][value="new"]').checked = true;
            resetAddressForm();
        });
    });

    // Jika tidak ada alamat tersimpan yang dipilih, aktifkan kolom
    if (!document.querySelector('input[name="alamat_id"]:checked') || document.querySelector('input[name="alamat_id"]:checked').value === 'new') {
        resetAddressForm();
    }
});

// Update biaya pengiriman dan total
document.querySelectorAll('input[name="ekspedisi_id"]').forEach(i => {
    i.addEventListener('change', () => {
        const biaya = parseInt(i.nextElementSibling.querySelector('p:last-child').textContent.replace(/[^0-9]/g, '')) || 0;
        const subTot = <?= $total ?>;
        const grand = subTot + biaya;
        document.getElementById('biaya_pengiriman').textContent = `Rp ${biaya.toLocaleString('id-ID')}`;
        document.getElementById('grand_total').textContent = `Rp ${grand.toLocaleString('id-ID')}`;
    });
});
</script>
</body>
</html>