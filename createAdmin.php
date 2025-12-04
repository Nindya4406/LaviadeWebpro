<?php
include '../dbconfig.php';

$username = 'admin';
$password_plain = 'admin123';
$password_hashed = password_hash($password_plain, PASSWORD_DEFAULT);
$role = 'admin';

$query = "INSERT INTO user (username, password, role) VALUES ('$username', '$password_hashed', '$role')";

if (mysqli_query($conn, $query)) {
    echo "Akun admin berhasil dibuat.";
} else {
    echo "Error: " . mysqli_error($conn);
}

mysqli_close($conn);
?>
