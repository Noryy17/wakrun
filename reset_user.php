<?php
require 'config.php';

// Kita setting password baru: "admin123"
$username = 'admin';
$password_baru = 'admin123';

// 1. Enkripsi passwordnya pakai mesin PHP di komputer Abang sendiri
// Biar pasti cocok saat Login nanti.
$password_hash = password_hash($password_baru, PASSWORD_DEFAULT);

try {
    // 2. Hapus dulu user admin yang lama (kalau ada)
    $pdo->exec("DELETE FROM users WHERE username = 'admin'");

    // 3. Masukin user admin yang baru
    $sql = "INSERT INTO users (username, password, role) VALUES (?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$username, $password_hash, 'admin']);

    echo "<h3>✅ Sukses! User Admin berhasil di-reset.</h3>";
    echo "<p>Username: <strong>admin</strong></p>";
    echo "<p>Password: <strong>admin123</strong></p>";
    echo "<br><a href='index.php'>Klik disini untuk Login</a>";

} catch (PDOException $e) {
    echo "Gagal: " . $e->getMessage();
}
?>