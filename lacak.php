<?php
require 'config.php';

$id = $_GET['id'] ?? '';

// Ambil data pesanan
$stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
$stmt->execute([$id]);
$order = $stmt->fetch();

if (!$order) {
    die("<div style='text-align:center; padding:50px; font-family:sans-serif;'><h3>Waduh!</h3><p>Pesanan gak ketemu. Cek ID lagi ya.</p></div>");
}

// === LOGIC TAMPILAN BERDASARKAN STATUS ===
// Kita tentukan warna, icon, dan pesan motivasi buat user
$status = $order['status'];

// Default Values
$step = 1; 
$statusTitle = "Menunggu Konfirmasi";
$statusDesc = "Pesananmu lagi dicek sama kasir...";
$statusImg = "https://cdn-icons-png.flaticon.com/512/2706/2706962.png"; // Icon Note
$bgColor = "linear-gradient(135deg, #f6d365 0%, #fda085 100%)"; // Orange Lembut

if ($status == 'pending') {
    $step = 1;
    $statusTitle = "Pesanan Diterima";
    $statusDesc = "Mohon tunggu sebentar ya, kasir sedang memproses.";
    $statusImg = "https://cdn-icons-png.flaticon.com/512/1046/1046751.png"; // Icon Kasir
    $bgColor = "linear-gradient(135deg, #FF9A9E 0%, #FECFEF 100%)"; // Pinkish
} 
elseif ($status == 'kitchen') {
    $step = 2;
    $statusTitle = "Sedang Dimasak 🔥";
    $statusDesc = "Koki kami lagi beraksi di dapur. Harumnya sampe sini!";
    $statusImg = "https://cdn-icons-png.flaticon.com/512/1830/1830839.png"; // Icon Masak
    $bgColor = "linear-gradient(135deg, #84fab0 0%, #8fd3f4 100%)"; // Biru-Hijau Segar
} 
elseif ($status == 'ready') {
    $step = 3;
    $statusTitle = "Makanan Siap! 🍽️";
    $statusDesc = "Hore! Pesananmu sudah jadi. Silakan ambil di meja kasir/tunggu diantar.";
    $statusImg = "https://cdn-icons-png.flaticon.com/512/7518/7518748.png"; // Icon Makanan Jadi
    $bgColor = "linear-gradient(135deg, #a8edea 0%, #fed6e3 100%)"; // Soft Mix
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta http-equiv="refresh" content="5">
    
    <title>Status Pesanan #<?= substr($id, -4) ?></title>
    
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;500;700;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

    <style>
        body {
            font-family: 'Outfit', sans-serif;
            background: #F8F9FD;
            min-height: 100vh;
            overflow-x: hidden;
        }

        /* HEADER BACKGROUND */
        .status-header {
            background: <?= $bgColor ?>;
            padding: 40px 20px 80px 20px;
            border-radius: 0 0 50px 50px;
            color: #2c3e50;
            text-align: center;
            position: relative;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
        }

        /* GAMBAR STATUS (MENGAMBANG) */
        .status-img-container {
            width: 140px; height: 140px;
            background: white;
            border-radius: 50%;
            margin: -70px auto 20px auto; /* Naik ke atas numpuk header */
            display: flex; align-items: center; justify-content: center;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            position: relative;
            z-index: 10;
        }
        .status-img-container img {
            width: 80px; height: 80px;
            animation: bounce 2s infinite ease-in-out;
        }
        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }

        /* STEPPER (GARIS PROSES) */
        .stepper {
            display: flex; justify-content: space-between;
            margin: 30px 40px;
            position: relative;
        }
        .stepper::before {
            content: ''; position: absolute; top: 15px; left: 0; right: 0;
            height: 4px; background: #e0e0e0; z-index: 0;
            border-radius: 10px;
        }
        .step-item {
            position: relative; z-index: 1;
            text-align: center; width: 30px;
        }
        .step-circle {
            width: 30px; height: 30px;
            background: #e0e0e0;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            color: white; font-weight: bold; font-size: 0.8rem;
            transition: 0.5s;
        }
        .step-item.active .step-circle {
            background: #2c3e50; box-shadow: 0 0 0 5px rgba(44, 62, 80, 0.2);
        }
        .step-item.done .step-circle {
            background: #27ae60;
        }

        /* CARD RINCISAN */
        .ticket-card {
            background: white;
            border-radius: 25px;
            padding: 25px;
            margin: 0 20px 30px 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.03);
            border: 1px solid rgba(0,0,0,0.02);
        }
        
        .dashed-line {
            border-top: 2px dashed #eee;
            margin: 20px 0;
        }
    </style>
</head>
<body>

    <div class="status-header">
        <span class="badge bg-white text-dark bg-opacity-75 backdrop-blur shadow-sm px-3 py-2 rounded-pill mb-3">
            Meja #<?= $order['table_number'] ?>
        </span>
        <h2 class="fw-black mb-1" data-aos="fade-down"><?= $statusTitle ?></h2>
        <p class="opacity-75 small mb-0"><?= $statusDesc ?></p>
    </div>

    <div class="status-img-container" data-aos="zoom-in" data-aos-delay="200">
        <img src="<?= $statusImg ?>" alt="Status Icon">
    </div>

    <div class="stepper" data-aos="fade-up" data-aos-delay="400">
        <div class="step-item <?= $step >= 1 ? ($step > 1 ? 'done' : 'active') : '' ?>">
            <div class="step-circle"><i class="bi bi-receipt"></i></div>
            <small class="d-block mt-2 text-muted" style="font-size: 0.65rem;">Diterima</small>
        </div>
        <div class="step-item <?= $step >= 2 ? ($step > 2 ? 'done' : 'active') : '' ?>">
            <div class="step-circle"><i class="bi bi-fire"></i></div>
            <small class="d-block mt-2 text-muted" style="font-size: 0.65rem;">Dimasak</small>
        </div>
        <div class="step-item <?= $step >= 3 ? 'done' : '' ?>">
            <div class="step-circle"><i class="bi bi-check-lg"></i></div>
            <small class="d-block mt-2 text-muted" style="font-size: 0.65rem;">Siap</small>
        </div>
    </div>

    <div class="ticket-card" data-aos="fade-up" data-aos-delay="600">
        <h6 class="fw-bold text-muted small mb-3">Rincian Pesanan</h6>
        
        <?php 
        $stmtItem = $pdo->prepare("SELECT oi.quantity, oi.price, p.name 
                                   FROM order_items oi 
                                   JOIN products p ON oi.product_id = p.id 
                                   WHERE oi.order_id = ?");
        $stmtItem->execute([$id]);
        $items = $stmtItem->fetchAll();
        
        foreach ($items as $item): 
        ?>
        <div class="d-flex justify-content-between align-items-center mb-2">
            <div>
                <span class="fw-bold text-dark"><?= $item['quantity'] ?>x</span> 
                <span class="text-secondary"><?= $item['name'] ?></span>
            </div>
            <span class="fw-bold small">Rp <?= number_format($item['price'] * $item['quantity']) ?></span>
        </div>
        <?php endforeach; ?>

        <div class="dashed-line"></div>
        
        <div class="d-flex justify-content-between align-items-center">
            <span class="text-muted small">Total Tagihan</span>
            <span class="fs-4 fw-bold text-dark">Rp <?= number_format($order['total_amount'], 0, ',', '.') ?></span>
        </div>
        
        <div class="text-center mt-4">
            <p class="small text-muted mb-1">ID Pesanan:</p>
            <code class="bg-light px-2 py-1 rounded text-dark fw-bold"><?= $id ?></code>
        </div>
    </div>

    <div class="container text-center pb-5" data-aos="fade-up" data-aos-delay="800">
        <a href="menu.php" class="btn btn-dark rounded-pill px-5 py-3 fw-bold shadow-lg">
            <i class="bi bi-plus-circle me-2"></i> Pesan Lagi
        </a>
    </div>

    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        AOS.init({ duration: 800, once: true });
    </script>
</body>
</html>