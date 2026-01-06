<?php
require 'config.php';
session_start();

// Kalau sudah login, cek role-nya biar gak salah kamar
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] == 'customer') {
        header("Location: menu.php");
    } else {
        header("Location: dashboard.php");
    }
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        // SUKSES LOGIN
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        
        // === LOGIC PENGATUR LALU LINTAS (INITI PERBAIKANNYA) ===
        if ($user['role'] == 'customer') {
            // Kalau dia Pelanggan, lempar ke Menu
            header("Location: menu.php");
        } else {
            // Kalau dia Admin atau Kitchen, lempar ke Dashboard
            header("Location: dashboard.php");
        }
        exit;
        
    } else {
        $error = "Username atau password salah!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Wakrun</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;500;700;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

    <style>
        body { font-family: 'Outfit', sans-serif; background: #fff; height: 100vh; overflow: hidden; }
        
        .split-screen { display: flex; height: 100vh; width: 100%; }
        
        /* KIRI: IMAGE */
        .left-side {
            width: 50%;
            background: url('https://images.unsplash.com/photo-1514362545857-3bc16c4c7d1b?w=800&q=80') center/cover;
            position: relative;
        }
        .overlay {
            position: absolute; inset: 0;
            background: linear-gradient(to right, rgba(47, 53, 66, 0.9), rgba(47, 53, 66, 0.4));
            display: flex; flex-direction: column; justify-content: center; padding: 60px;
            color: white;
        }

        /* KANAN: FORM */
        .right-side {
            width: 50%; display: flex; align-items: center; justify-content: center;
            background: #ffffff; padding: 40px;
        }
        
        @media (max-width: 768px) {
            .left-side { display: none; }
            .right-side { width: 100%; }
        }

        .form-container { width: 100%; max-width: 400px; }
        .form-control { padding: 12px; border-radius: 12px; border: 1px solid #eee; background: #f9f9f9; }
        .form-control:focus { background: white; box-shadow: 0 0 0 4px rgba(47, 53, 66, 0.1); border-color: #2F3542; }
        .btn-dark {
            background: #2F3542; border: none; padding: 14px;
            border-radius: 12px; font-weight: bold; width: 100%; transition: 0.3s;
        }
        .btn-dark:hover { background: #57606f; transform: translateY(-2px); }
        .brand-badge {
            background: #FF4757; color: white; padding: 5px 15px;
            border-radius: 50px; font-size: 0.8rem; font-weight: bold; margin-bottom: 10px; display: inline-block;
        }
    </style>
</head>
<body>

<div class="split-screen">
    <div class="left-side">
        <div class="overlay">
            <span class="brand-badge">WAKRUN SYSTEM</span>
            <h1 class="display-4 fw-black">Selamat<br>Datang.</h1>
            <p class="fs-5 opacity-75">Silakan login untuk memesan atau mengelola warung.</p>
        </div>
    </div>

    <div class="right-side">
        <div class="form-container">
            <div class="mb-4">
                <h3 class="fw-bold mb-1">Login Akun</h3>
                <p class="text-muted small">Masukan username dan password.</p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-danger py-2 small rounded-3 d-flex align-items-center">
                    <i class="bi bi-exclamation-circle-fill me-2"></i> <?= $error ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="mb-3">
                    <label class="form-label small fw-bold text-muted">USERNAME</label>
                    <div class="input-group">
                        <span class="input-group-text border-0 bg-light rounded-start-3 ps-3"><i class="bi bi-person text-muted"></i></span>
                        <input type="text" name="username" class="form-control border-start-0 ps-2" placeholder="Masukan username" required>
                    </div>
                </div>
                
                <div class="mb-4">
                    <label class="form-label small fw-bold text-muted">PASSWORD</label>
                    <div class="input-group">
                        <span class="input-group-text border-0 bg-light rounded-start-3 ps-3"><i class="bi bi-key text-muted"></i></span>
                        <input type="password" name="password" class="form-control border-start-0 ps-2" placeholder="Masukan password" required>
                    </div>
                </div>

                <button type="submit" class="btn btn-dark shadow-lg mb-4">MASUK</button>
                
                <div class="text-center border-top pt-3">
                    <p class="small text-muted mb-1">Belum punya akun?</p>
                    <a href="register.php" class="text-danger fw-bold text-decoration-none">Daftar disini</a>
                </div>
            </form>
        </div>
    </div>
</div>

</body>
</html>