<?php
require 'config.php';
session_start();

// === LOGIKA PENGAMAN BARU ===
// Cek apakah user sedang login?
if (isset($_SESSION['user_id'])) {
    
    // Kalau yang login adalah CUSTOMER, lempar ke Menu (Gak boleh daftar lagi)
    if ($_SESSION['role'] == 'customer') {
        header("Location: menu.php");
        exit;
    }
    
    // Kalau yang login adalah KITCHEN (Dapur), lempar ke Dashboard (Gak boleh nambah akun)
    if ($_SESSION['role'] == 'kitchen') {
        header("Location: dashboard.php");
        exit;
    }

    // Kalau ADMIN yang login? BIARKAN LANJUT.
    // (Karena Admin mungkin mau nambahin akun pegawai baru tanpa harus logout)
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $role = $_POST['role']; 

    // Cek username udah ada belum?
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$username]);
    
    if ($stmt->rowCount() > 0) {
        $error = "Username '$username' sudah dipakai orang lain!";
    } else {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
        if ($stmt->execute([$username, $hashed_password, $role])) {
            $success = "Akun berhasil dibuat!";
        } else {
            $error = "Gagal mendaftar. Coba lagi.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun Baru - Wakrun</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;500;700;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { font-family: 'Outfit', sans-serif; background: #fff; height: 100vh; overflow: hidden; }
        .split-screen { display: flex; height: 100vh; width: 100%; }
        .left-side {
            width: 50%;
            background: url('https://images.unsplash.com/photo-1556910103-1c02745a30bf?w=800&q=80') center/cover;
            position: relative;
        }
        .overlay {
            position: absolute; inset: 0;
            background: linear-gradient(to right, rgba(255, 71, 87, 0.9), rgba(255, 71, 87, 0.4));
            display: flex; flex-direction: column; justify-content: center; padding: 60px; color: white;
        }
        .right-side {
            width: 50%; display: flex; align-items: center; justify-content: center; background: #ffffff; padding: 40px;
        }
        @media (max-width: 768px) {
            .left-side { display: none; }
            .right-side { width: 100%; }
        }
        .form-container { width: 100%; max-width: 400px; }
        .form-control, .form-select { padding: 12px; border-radius: 12px; border: 1px solid #eee; background: #f9f9f9; }
        .form-control:focus { background: white; box-shadow: 0 0 0 4px rgba(255, 71, 87, 0.1); border-color: #FF4757; }
        .btn-primary { background: #FF4757; border: none; padding: 14px; border-radius: 12px; font-weight: bold; width: 100%; transition: 0.3s; }
        .btn-primary:hover { background: #ff6b81; transform: translateY(-2px); }
    </style>
</head>
<body>

<div class="split-screen">
    <div class="left-side">
        <div class="overlay">
            <h1 class="display-4 fw-black">Kelola Tim<br>Wakrun.</h1>
            <p class="fs-5 opacity-75">Tambah pengguna baru ke dalam sistem.</p>
        </div>
    </div>

    <div class="right-side">
        <div class="form-container">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h3 class="fw-bold mb-0">Buat Akun</h3>
                <?php if(isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
                    <a href="dashboard.php" class="btn btn-sm btn-outline-secondary rounded-pill">
                        <i class="bi bi-arrow-left"></i> Dashboard
                    </a>
                <?php endif; ?>
            </div>

            <p class="text-muted mb-4 small">Isi data di bawah ini.</p>
            
            <?php if ($error): ?>
                <div class="alert alert-danger py-2 small rounded-3"><?= $error ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success py-2 small rounded-3">
                    <?= $success ?>
                    <?php if(!isset($_SESSION['user_id'])): ?>
                        <a href="index.php" class="fw-bold text-success text-decoration-none">Login sekarang</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="mb-3">
                    <label class="form-label small fw-bold text-muted">USERNAME</label>
                    <input type="text" name="username" class="form-control" placeholder="Contoh: kasir_baru" required>
                </div>
                
                <div class="mb-3">
                    <label class="form-label small fw-bold text-muted">PASSWORD</label>
                    <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                </div>

                <div class="mb-4">
                    <label class="form-label small fw-bold text-muted">POSISI / JABATAN</label>
                    <select name="role" class="form-select">
                        <option value="customer">👤 User / Pelanggan</option>
                        <option value="kitchen">👨‍🍳 Dapur (Kitchen)</option>
                        <option value="admin">🤵 Admin / Kasir</option>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary shadow-sm mb-3">SIMPAN DATA</button>
                
                <?php if(!isset($_SESSION['user_id'])): ?>
                <p class="text-center small text-muted">
                    Sudah punya akun? <a href="index.php" class="text-danger fw-bold text-decoration-none">Login disini</a>
                </p>
                <?php endif; ?>
            </form>
        </div>
    </div>
</div>

</body>
</html>