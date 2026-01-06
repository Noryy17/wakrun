<?php
// === KONFIGURASI DATABASE ===
// Ini ibarat alamat rumah dan kuncinya
$host = 'localhost';      // Alamat server (komputer sendiri)
$dbname = 'wakrun_db';    // Nama database yang tadi kita buat di phpMyAdmin
$username = 'root';       // Username default XAMPP
$password = '';           // Password default XAMPP (biasanya kosong)

try {
    // === MEMBUAT KONEKSI ===
    // Kita pakai PDO (PHP Data Objects).
    // Kenapa PDO? Karena lebih aman dan support banyak tipe database.
    // Ibarat colokan listrik universal.
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    
    // Setting mode error
    // Kalau ada error, tolong kasih tau detailnya (Exception) biar gampang diperbaiki.
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    

} catch (PDOException $e) {
    // === BLOK SAFETY (JAGA-JAGA) ===
    // Kalau koneksi gagal (misal salah nama db atau password),
    // program lari ke sini dan menampilkan pesan errornya.
    die("❌ Koneksi Gagal: " . $e->getMessage());
}
?>