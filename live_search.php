<?php
include "./users/check_login.php";
if (!isset($_GET['query'])) {
    header("HTTP/1.1 400 Bad Request");
    die(json_encode(['error' => 'Parameter query diperlukan']));
}
include 'dbconfig.php';

header('Content-Type: application/json');

$query = isset($_GET['query']) ? trim($_GET['query']) : '';
$results = [];

if (!empty($query) && strlen($query) > 2) {
    $searchTerm = '%' . mysqli_real_escape_string($conn, $query) . '%';
    
    $sql = "SELECT p.produk_id, p.nama_produk, p.harga, p.gambar_produk, 
                   bd.harga_diskon, bd.mulai_diskon, bd.selesai_diskon
            FROM produk p
            LEFT JOIN barang_diskon bd ON p.produk_id = bd.produk_id 
                AND CURDATE() BETWEEN bd.mulai_diskon AND bd.selesai_diskon
            WHERE p.nama_produk LIKE ? OR p.deskripsi LIKE ?
            LIMIT 5";
    
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ss", $searchTerm, $searchTerm);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    while ($row = mysqli_fetch_assoc($result)) {
        // Gunakan harga diskon jika tersedia
        if (!empty($row['harga_diskon'])) {
            $row['harga'] = $row['harga_diskon'];
        } 
        $results[] = $row;
    }
}

echo json_encode($results);
?>