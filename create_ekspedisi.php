<?php

include 'dbconfig.php';

$kurir_id = 1; // Ganti dengan kurir_id yang valid dari tabel kurir
$username = 'ekspedisi1';
$password = password_hash('password123', PASSWORD_DEFAULT); // Hash password
$nama = 'Ekspedisi Jaya';
$email = 'ekspedisi@example.com';

$stmt = $conn->prepare("INSERT INTO ekspedisi (kurir_id, username, password, nama, email) VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param("issss", $kurir_id, $username, $password, $nama, $email);
if ($stmt->execute()) {
    echo "Akun ekspedisi berhasil dibuat. Username: $username, Password: password123";
} else {
    echo "Gagal membuat akun: " . $conn->error;
}
$stmt->close();
$conn->close();
?>