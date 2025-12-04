<?php
include 'dbconfig.php';
include './users/check_login.php';

// Validasi login
if (!isset($_SESSION['user_id'])) {
    header("Location: Login.html");
    exit;
}

$user_id = (int)$_SESSION['user_id'];

// Validasi input form
$required_fields = ['nama_penerima', 'no_telepon', 'alamat', 'kurir_id', 'pembayaran_id', 'selected_items'];
foreach ($required_fields as $field) {
    if (!isset($_POST[$field]) || (is_array($_POST[$field]) && empty($_POST[$field]))) {
        header("Location: checkout.php?error=Semua field harus diisi.");
        exit;
    }
}

$nama_penerima = trim($_POST['nama_penerima']);
$no_telepon = trim($_POST['no_telepon']);
$alamat = trim($_POST['alamat']);

// ✅ Ubah catatan menjadi string '-' jika kosong, agar tidak null
$catatan = !empty($_POST['catatan']) ? trim($_POST['catatan']) : '-';

$kurir_id = (int)$_POST['kurir_id'];
$pembayaran_id = (int)$_POST['pembayaran_id'];
$selected_items = array_map('intval', $_POST['selected_items']);

// Mapping metode pembayaran
$payment_mapping = [
    1 => 'cod',
    2 => 'transfer',
    3 => 'va',
    4 => 'credit_card'
];

if (!isset($payment_mapping[$pembayaran_id])) {
    header("Location: checkout.php?error=Metode pembayaran tidak valid.");
    exit;
}
$metode_pembayaran = $payment_mapping[$pembayaran_id];

// Validasi kurir
$stmt = $conn->prepare("SELECT biaya_pengiriman FROM kurir WHERE kurir_id = ?");
$stmt->bind_param("i", $kurir_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    $stmt->close();
    header("Location: checkout.php?error=Kurir tidak valid.");
    exit;
}
$row = $result->fetch_assoc();
$biaya_pengiriman = $row['biaya_pengiriman'];
$stmt->close();

// Validasi nomor telepon
if (!preg_match('/^[0-9]{10,15}$/', $no_telepon)) {
    header("Location: checkout.php?error=Nomor telepon tidak valid.");
    exit;
}

// Ambil item keranjang yang dipilih
$placeholders = implode(',', array_fill(0, count($selected_items), '?'));
$query = "SELECT k.keranjang_id, k.produk_id, k.size, k.jumlah, p.harga, p.stok
          FROM keranjang k
          JOIN produk p ON k.produk_id = p.produk_id
          WHERE k.user_id = ? AND k.keranjang_id IN ($placeholders)";
$stmt = $conn->prepare($query);
$stmt->bind_param("i" . str_repeat("i", count($selected_items)), $user_id, ...$selected_items);
$stmt->execute();
$result = $stmt->get_result();
$items = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

if (empty($items)) {
    header("Location: checkout.php?error=Tidak ada item yang valid untuk checkout.");
    exit;
}

// Validasi stok dan hitung total
$total = 0;
foreach ($items as $item) {
    if ($item['jumlah'] > $item['stok']) {
        header("Location: checkout.php?error=Stok tidak mencukupi untuk produk ID: {$item['produk_id']}.");
        exit;
    }
    $total += $item['harga'] * $item['jumlah'];
}
$total += $biaya_pengiriman;

// Generate kode transaksi unik
$kode_transaksi = 'TRX-' . strtoupper(substr(md5(time() . $user_id), 0, 8));

// Mulai transaksi database
$conn->begin_transaction();

try {
    // Simpan transaksi
    $stmt = $conn->prepare("
        INSERT INTO transaksi (
            user_id, total, biaya_pengiriman, status, kode_transaksi, 
            kurir_id, nama_penerima, no_telepon, alamat, catatan, 
            metode_pembayaran, status_pembayaran, tanggal_transaksi
        ) VALUES (?, ?, ?, 'pending', ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
    ");
    $stmt->bind_param(
        "iddsissssss",
        $user_id,
        $total,
        $biaya_pengiriman,
        $kode_transaksi,
        $kurir_id,
        $nama_penerima,
        $no_telepon,
        $alamat,
        $catatan,
        $metode_pembayaran
    );
    $stmt->execute();
    $transaksi_id = $conn->insert_id;
    $stmt->close();

    // Simpan item transaksi
    $stmt = $conn->prepare("
        INSERT INTO item_transaksi (transaksi_id, produk_id, jumlah, harga, size)
        VALUES (?, ?, ?, ?, ?)
    ");
    foreach ($items as $item) {
        $stmt->bind_param(
            "iiids",
            $transaksi_id,
            $item['produk_id'],
            $item['jumlah'],
            $item['harga'],
            $item['size']
        );
        $stmt->execute();

        // Kurangi stok produk
        $stmt_stock = $conn->prepare("UPDATE produk SET stok = stok - ? WHERE produk_id = ?");
        $stmt_stock->bind_param("ii", $item['jumlah'], $item['produk_id']);
        $stmt_stock->execute();
        $stmt_stock->close();
    }
    $stmt->close();

    // Hapus item dari keranjang
    $stmt = $conn->prepare("DELETE FROM keranjang WHERE user_id = ? AND keranjang_id IN ($placeholders)");
    $stmt->bind_param("i" . str_repeat("i", count($selected_items)), $user_id, ...$selected_items);
    $stmt->execute();
    $stmt->close();

    // Commit transaksi
    $conn->commit();

    // Alihkan ke profil_user.php dengan transaksi_id
    header("Location: ../users/profil_user.php?transaksi_id=$transaksi_id");
    exit;

} catch (Exception $e) {
    // Rollback jika ada error
    $conn->rollback();
    header("Location: checkout.php?error=Gagal memproses transaksi: " . urlencode($e->getMessage()));
    exit;
}

$conn->close();
?>
 