<?php
require 'config.php';
session_start();

if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit; }

$username = $_SESSION['username'];
$role = $_SESSION['role'];

// === LOGIC PHP: AMBIL DATA REAL DARI DATABASE ===

// 1. Hitung Total Menu
$stmt = $pdo->query("SELECT COUNT(*) FROM products");
$total_menu = $stmt->fetchColumn();

// 2. Hitung Pesanan HARI INI
$stmt = $pdo->query("SELECT COUNT(*) FROM orders WHERE DATE(created_at) = CURDATE()");
$order_today = $stmt->fetchColumn();

// 3. Hitung Omset HARI INI (Total duit masuk)
$stmt = $pdo->query("SELECT SUM(total_amount) FROM orders WHERE DATE(created_at) = CURDATE()");
$omset_today = $stmt->fetchColumn() ?: 0; // Kalau null (belum ada order), anggap 0

// 4. Ambil 5 Pesanan Terakhir (Buat tabel ringkasan)
$stmt = $pdo->query("SELECT * FROM orders ORDER BY created_at DESC LIMIT 5");
$recent_orders = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="refresh" content="30">
    
    <title>Dashboard Admin - Wakrun</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;500;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

    <style>
        body { font-family: 'Outfit', sans-serif; background-color: #F4F6F8; }
        
        /* SIDEBAR MODERN */
        .sidebar {
            min-height: 100vh;
            background: #FFFFFF;
            border-right: 1px solid rgba(0,0,0,0.05);
            padding: 20px;
        }
        .brand {
            font-size: 1.5rem; font-weight: 800; color: #2d3436;
            margin-bottom: 40px; display: flex; align-items: center; gap: 10px;
        }
        .menu-item {
            display: block; padding: 12px 20px; margin-bottom: 8px;
            color: #636e72; text-decoration: none; border-radius: 12px;
            font-weight: 500; transition: 0.3s;
        }
        .menu-item:hover, .menu-item.active {
            background: #EFF6FF; color: #0984e3;
        }
        .menu-item i { width: 25px; }
        
        /* CARD STATISTIK (GRADIENT) */
        .stat-card {
            border: none; border-radius: 20px; color: white;
            padding: 25px; position: relative; overflow: hidden;
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
            transition: transform 0.2s;
        }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-card h2 { font-weight: 800; margin: 0; }
        .stat-card p { opacity: 0.8; margin: 0; font-size: 0.9rem; }
        .stat-icon {
            position: absolute; right: -10px; bottom: -10px;
            font-size: 5rem; opacity: 0.2; transform: rotate(-15deg);
        }

        /* WARNA GRADASI KARTU */
        .bg-menu { background: linear-gradient(135deg, #6c5ce7, #a29bfe); }
        .bg-order { background: linear-gradient(135deg, #00b894, #55efc4); }
        .bg-money { background: linear-gradient(135deg, #fdcb6e, #ffeaa7); color: #d35400; }

        /* TABLE CARD */
        .content-card {
            background: white; border-radius: 20px; border: none;
            padding: 25px; box-shadow: 0 5px 15px rgba(0,0,0,0.03);
        }
        .status-badge {
            padding: 5px 12px; border-radius: 30px; font-size: 0.75rem; font-weight: bold;
        }
    </style>
</head>
<body>

<div class="container-fluid">
    <div class="row">
        
        <div class="col-md-2 sidebar d-none d-md-block">
            <div class="brand">
                <i class="bi bi-rocket-takeoff-fill text-primary"></i> WAKRUN
            </div>
            <nav>
                <small class="text-muted fw-bold ps-3 mb-2 d-block">MENU UTAMA</small>
                <a href="dashboard.php" class="menu-item active"><i class="bi bi-grid-fill"></i> Dashboard</a>
                <a href="products.php" class="menu-item"><i class="bi bi-cup-straw"></i> Data Menu</a>
                <a href="pos.php" class="menu-item"><i class="bi bi-cart-fill"></i> Kasir (POS)</a>
                <a href="kitchen.php" class="menu-item"><i class="bi bi-fire"></i> Dapur</a>
                
                <small class="text-muted fw-bold ps-3 mt-4 mb-2 d-block">AKUN</small>
                <a href="logout.php" class="menu-item text-danger"><i class="bi bi-box-arrow-right"></i> Logout</a>
            </nav>
        </div>

        <div class="col-md-10 p-4">
            
            <div class="d-flex justify-content-between align-items-center mb-5">
                <div>
                    <h2 class="fw-bold mb-1">Halo, <?= ucfirst($username) ?>! 👋</h2>
                    <p class="text-muted mb-0">Inilah performa warungmu hari ini.</p>
                </div>
                <div class="bg-white px-3 py-2 rounded-pill shadow-sm d-flex align-items-center gap-2">
                    <div class="bg-success rounded-circle" style="width: 10px; height: 10px;"></div>
                    <small class="fw-bold text-secondary">System Online</small>
                </div>
            </div>

            <div class="row g-4 mb-5">
                <div class="col-md-4">
                    <div class="stat-card bg-menu">
                        <p>Total Menu Aktif</p>
                        <h2><?= $total_menu ?> Item</h2>
                        <i class="bi bi-cup-hot-fill stat-icon"></i>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="stat-card bg-order">
                        <p>Pesanan Hari Ini</p>
                        <h2><?= $order_today ?> Nota</h2>
                        <i class="bi bi-receipt-cutoff stat-icon"></i>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="stat-card bg-money">
                        <p style="color: #d35400;">Omset Hari Ini</p>
                        <h2 style="color: #d35400;">Rp <?= number_format($omset_today, 0, ',', '.') ?></h2>
                        <i class="bi bi-wallet-fill stat-icon"></i>
                    </div>
                </div>
            </div>

            <h5 class="fw-bold mb-3">Transaksi Terakhir Masuk 🕒</h5>
            <div class="content-card">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Order ID</th>
                                <th>Meja</th>
                                <th>Total</th>
                                <th>Waktu</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_orders as $o): ?>
                                <tr>
                                    <td class="fw-bold text-primary">#<?= substr($o['id'], -5) ?></td>
                                    <td>Meja <?= $o['table_number'] ?></td>
                                    <td class="fw-bold">Rp <?= number_format($o['total_amount']) ?></td>
                                    <td class="text-muted small"><?= date('H:i', strtotime($o['created_at'])) ?></td>
                                    <td>
                                        <?php 
                                            $st = $o['status'];
                                            $badge = 'bg-secondary';
                                            if($st=='pending') $badge='bg-warning text-dark';
                                            if($st=='kitchen') $badge='bg-info text-white';
                                            if($st=='ready') $badge='bg-success';
                                        ?>
                                        <span class="badge <?= $badge ?> rounded-pill px-3"><?= strtoupper($st) ?></span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>

                            <?php if(count($recent_orders) == 0): ?>
                                <tr><td colspan="5" class="text-center py-4 text-muted">Belum ada transaksi hari ini.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <div class="text-end mt-3">
                    <a href="kitchen.php" class="btn btn-sm btn-outline-primary rounded-pill px-4">Lihat Semua di Dapur <i class="bi bi-arrow-right"></i></a>
                </div>
            </div>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>