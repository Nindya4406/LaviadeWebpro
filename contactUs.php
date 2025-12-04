<?php
include 'dbconfig.php'; 

// Inisialisasi variabel buat form
$name = $email = $message = "";
$errors = [];
$success = false;

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Ambil dan sanitize input
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $message = trim($_POST['message'] ?? '');

    // Validasi sederhana
    if (empty($name)) {
        $errors[] = "Name is required!";
    }
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Valid email is required!";
    }
    if (empty($message)) {
        $errors[] = "Message is required!";
    }

    
    if (empty($errors)) {
        $user_id = null;
        $stmt = $conn->prepare("SELECT user_id FROM user WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $user_id = $row['user_id'];
        }
        $stmt->close();

        // Insert ke help_center
        $stmt = $conn->prepare("INSERT INTO help_center (user_id, nama, email, pesan) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isss", $user_id, $name, $email, $message);
        if ($stmt->execute()) {
            $success = true;
        } else {
            $errors[] = "Error saving message: " . $conn->error;
        }
        $stmt->close();
    }
}

// Tutup koneksi
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - Laviade</title>
    <style>
        /* CSS dari contactUs.html, disederhanakan */
        body { font-family: Arial, sans-serif; margin: 0; padding: 0; }
        header { background: #333; color: white; padding: 10px 0; }
        nav ul { list-style: none; padding: 0; text-align: center; }
        nav ul li { display: inline; margin: 0 15px; }
        nav ul li a { color: white; text-decoration: none; }
        .contact-section { max-width: 1200px; margin: 20px auto; padding: 20px; }
        .contact-section h2 { text-align: center; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; }
        .form-group input, .form-group textarea { width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 4px; }
        .form-group textarea { height: 150px; }
        .form-group button { background: #333; color: white; padding: 10px 20px; border: none; cursor: pointer; }
        .form-group button:hover { background: #555; }
        .error { color: red; }
        .success { color: green; }
        footer { background: #333; color: white; text-align: center; padding: 10px 0; margin-top: 20px; }
    </style>
</head>
<body>
    <?php include "./layout/Navbar.php"; ?>

    <section class="contact-section">
        <h2>Contact Us</h2>
        <p style="text-align: center;">We would love to hear from you! Get in touch with us.</p>

        <div style="display: flex; flex-wrap: wrap; gap: 20px; justify-content: center;">
            <div style="flex: 1; min-width: 300px;">
                <h3>Get in Touch</h3>
                <p>If you have any questions, feel free to contact us. We're always here to help!</p>
                <p>+62 812-3456-7890</p>
                <p>contact@laviade.com</p>
                <p>Jakarta, Indonesia</p>
            </div>

            <div style="flex: 1; min-width: 300px;">
                <h3>Send a Message</h3>
                <?php if ($success): ?>
                    <p class="success">Message sent successfully!</p>
                <?php endif; ?>
                <?php if (!empty($errors)): ?>
                    <div class="error">
                        <?php foreach ($errors as $error): ?>
                            <p><?php echo htmlspecialchars($error); ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <form method="POST" action="contactUs.php">
                    <div class="form-group">
                        <label for="name">Name</label>
                        <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($name); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="message">Message</label>
                        <textarea id="message" name="message" required><?php echo htmlspecialchars($message); ?></textarea>
                    </div>
                    <div class="form-group">
                        <button type="submit">Send</button>
                    </div>
                </form>
            </div>
        </div>
    </section>

    <?php include "./layout/footer.html"; ?>
</body>
</html>