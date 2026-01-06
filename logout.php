<?php
session_start();
session_destroy(); // Hapus semua tiket sesi
header("Location: index.php"); // Balikin ke halaman login
exit;