<?php
require 'config.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

// === LOGIC 1: UPDATE STATUS PESANAN ===
// Kalau tombol "Selesai Masak" ditekan
if (isset($_POST['selesai_order_id'])) {
    $id = $_POST['selesai_order_id'];
    
    // Ubah status dari 'pending' jadi 'ready' (Siap Saji)
    $stmt = $pdo->prepare("UPDATE orders SET status = 'ready' WHERE id = ?");
    $stmt->execute([$id]);
    
    // Refresh halaman
    header("Location: kitchen.php");
    exit;
}

// === LOGIC 2: AMBIL DAFTAR ANTRIAN ===
// Kita cari order yang statusnya 'pending' (baru masuk)
// Urutkan dari yang paling lama (ASC) biar yang pesan duluan dimasak duluan
$stmt = $pdo->query("SELECT * FROM orders WHERE status = 'pending' ORDER BY created_at ASC");
$orders = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="refresh" content="10">
    <title>Layar Dapur - Wakrun</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #2c3e50; color: white; }
        .sidebar { min-height: 100vh; background: #fff; }
        .nav-link { color: #555; padding: 12px 20px; }
        
        /* Kartu Pesanan Dapur */
        .order-card {
            background: #fff;
            color: #333;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.3);
            border-top: 5px solid #f1c40f; /* Warna Kuning antrian */
        }
        .order-header {
            background: #f8f9fa;
            padding: 10px 15px;
            border-bottom: 1px solid #eee;
            font-weight: bold;
            display: flex;
            justify-content: space-between;
        }
        .order-items {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .order-items li {
            padding: 8px 15px;
            border-bottom: 1px dashed #eee;
            font-size: 1.1rem; /* Tulisan gede biar koki jelas bacanya */
        }
    </style>
</head>
<body>

<div class="container-fluid">
    <div class="row">
        
        <div class="col-md-2 sidebar d-none d-md-block p-3">
            <h4 class="fw-bold text-primary mb-4 px-3">WAKRUN</h4>
            <ul class="nav flex-column">
                <li class="nav-item"><a class="nav-link" href="dashboard.php"><i class="bi bi-speedometer2 me-2"></i> Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="products.php"><i class="bi bi-cup-straw me-2"></i> Data Menu</a></li>
                <li class="nav-item"><a class="nav-link" href="pos.php"><i class="bi bi-cart4 me-2"></i> Kasir</a></li>
                <li class="nav-item"><a class="nav-link active bg-primary text-white" href="kitchen.php"><i class="bi bi-fire me-2"></i> Dapur</a></li>
                <li class="nav-item mt-4"><a class="nav-link text-danger" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i> Logout</a></li>
            </ul>
        </div>

        <div class="col-md-10 p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h3><i class="bi bi-egg-fried me-2"></i> Antrian Dapur</h3>
                <span class="badge bg-warning text-dark fs-6">Auto-Refresh: ON</span>
            </div>

            <div class="row g-4">
                
                <?php foreach ($orders as $order): ?>
                <div class="col-md-4 col-sm-6">
                    <div class="order-card">
                        <div class="order-header">
                            <span>MEJA #<?= $order['table_number'] ?></span>
                            <span class="text-muted small"><?= date('H:i', strtotime($order['created_at'])) ?> WIB</span>
                        </div>
                        
                        <ul class="order-items">
                            <?php
                            // Ambil rincian makanan KHUSUS untuk order ID ini saja
                            // Kita pakai JOIN biar bisa ambil nama produk dari tabel products
                            $sqlItems = "SELECT oi.quantity, p.name 
                                         FROM order_items oi 
                                         JOIN products p ON oi.product_id = p.id 
                                         WHERE oi.order_id = ?";
                            $stmtItem = $pdo->prepare($sqlItems);
                            $stmtItem->execute([$order['id']]);
                            $items = $stmtItem->fetchAll();
                            
                            foreach ($items as $item): 
                            ?>
                                <li>
                                    <strong><?= $item['quantity'] ?>x</strong> <?= htmlspecialchars($item['name']) ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>

                        <div class="p-3">
                            <form method="POST">
                                <input type="hidden" name="selesai_order_id" value="<?= $order['id'] ?>">
                                <button type="submit" class="btn btn-success w-100 fw-bold">
                                    <i class="bi bi-check-lg me-1"></i> SELESAI MASAK
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>

                <?php if (count($orders) == 0): ?>
                <div class="col-12 text-center text-muted mt-5">
                    <i class="bi bi-emoji-smile" style="font-size: 4rem; opacity: 0.3;"></i>
                    <h4 class="mt-3 opacity-50">Dapur Santuy (Tidak ada antrian)</h4>
                </div>
                <?php endif; ?>

            </div>
        </div>

    </div>
</div>

</body>
</html>