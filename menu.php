<?php
require 'config.php';
session_start();

// === 1. CEK LOGIN & LOGOUT ===
// Perbaikan: Kalau belum login, lempar ke index.php (Login Utama)
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php"); 
    exit;
}

// Fitur Logout
if (isset($_GET['action']) && $_GET['action'] == 'logout') {
    session_destroy();
    header("Location: index.php"); // <--- INI YG DIBENERIN (Biar gak Not Found)
    exit;
}

$username = $_SESSION['username']; 

// === 2. LOGIC KERANJANG (CART) ===
if (!isset($_SESSION['cart_cust'])) { $_SESSION['cart_cust'] = []; }

function getFoodImage($category) {
    if ($category == 'makanan') return "https://images.unsplash.com/photo-1546069901-ba9599a7e63c?w=400&q=80";
    if ($category == 'minuman') return "https://images.unsplash.com/photo-1544145945-f90425340c7e?w=400&q=80";
    return "https://images.unsplash.com/photo-1565958011703-44f9829ba187?w=400&q=80";
}

// Tambah Item
if (isset($_GET['add'])) {
    $id = $_GET['add'];
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $product = $stmt->fetch();
    if ($product) {
        if (isset($_SESSION['cart_cust'][$id])) {
            $_SESSION['cart_cust'][$id]['qty'] += 1;
        } else {
            $_SESSION['cart_cust'][$id] = [
                'name' => $product['name'], 'price' => $product['price'], 
                'qty' => 1, 'category' => $product['category']
            ];
        }
    }
    header("Location: menu.php?status=added"); exit;
}
// Clear Cart
if (isset($_GET['clear'])) {
    $_SESSION['cart_cust'] = []; header("Location: menu.php"); exit;
}
// Checkout
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = $username; 
    $meja = htmlspecialchars($_POST['no_meja']);
    $total = 0;
    foreach ($_SESSION['cart_cust'] as $item) { $total += $item['price'] * $item['qty']; }
    
    $order_id = "ORD-" . date('His') . "-" . rand(100,999);
    
    $pdo->beginTransaction();
    $pdo->prepare("INSERT INTO orders (id, table_number, total_amount, status, created_at) VALUES (?, ?, ?, 'pending', NOW())")->execute([$order_id, $meja, $total]);
    $stmtItem = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
    foreach ($_SESSION['cart_cust'] as $prodId => $item) {
        $stmtItem->execute([$order_id, $prodId, $item['qty'], $item['price']]);
    }
    $pdo->commit();
    $_SESSION['cart_cust'] = [];
    header("Location: lacak.php?id=$order_id"); exit;
}

$products = $pdo->query("SELECT * FROM products WHERE is_available = 1")->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Wakrun Premium</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;500;700;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        :root { --primary: #FF4757; --dark: #2F3542; }
        body { font-family: 'Outfit', sans-serif; background-color: #F1F2F6; padding-bottom: 120px; overflow-x: hidden; }
        
        .app-header {
            background: white; padding: 15px 20px; 
            position: sticky; top: 0; z-index: 1000;
            display: flex; justify-content: space-between; align-items: center;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }
        .user-chip {
            background: #f1f2f6; padding: 8px 15px; border-radius: 50px;
            font-size: 0.9rem; font-weight: bold; color: var(--dark);
            text-decoration: none; display: flex; align-items: center; gap: 8px;
            transition: 0.2s;
        }
        .user-chip:hover { background: #ffcccc; color: #d63031; }

        .hero-section {
            background: url('https://images.unsplash.com/photo-1504674900247-0877df9cc836?w=800&q=80') center/cover;
            height: 240px; border-radius: 0 0 40px 40px; margin-bottom: 30px; position: relative;
        }
        .hero-overlay {
            position: absolute; inset: 0; background: linear-gradient(to bottom, rgba(0,0,0,0.2), rgba(0,0,0,0.8));
            border-radius: 0 0 40px 40px; display: flex; flex-direction: column; justify-content: flex-end; padding: 30px;
        }
        .product-card { background: white; border-radius: 25px; border: none; overflow: hidden; box-shadow: 0 10px 25px rgba(0,0,0,0.05); transition: 0.2s; height: 100%; display: flex; flex-direction: column; }
        .product-card:active { transform: scale(0.98); }
        .card-img-wrapper { height: 150px; overflow: hidden; position: relative; }
        .card-img-wrapper img { width: 100%; height: 100%; object-fit: cover; }
        
        .glass-cart {
            position: fixed; bottom: 20px; left: 20px; right: 20px;
            background: rgba(47, 53, 66, 0.95); backdrop-filter: blur(10px);
            padding: 15px 25px; border-radius: 50px; color: white;
            display: flex; justify-content: space-between; align-items: center;
            box-shadow: 0 20px 50px rgba(0,0,0,0.3); z-index: 999; cursor: pointer;
        }
    </style>
</head>
<body>

    <div class="app-header">
        <h5 class="fw-bold mb-0 text-danger">Wakrun App</h5>
        
        <a href="?action=logout" class="user-chip" onclick="return confirm('Yakin mau keluar akun?')">
            <i class="bi bi-person-circle"></i> <?= ucfirst($username) ?> 
            <i class="bi bi-box-arrow-right text-danger ms-1"></i>
        </a>
    </div>

    <div class="hero-section">
        <div class="hero-overlay">
            <h1 class="fw-black text-white display-6 mb-0">Lapar,<br><?= ucfirst($username) ?>?</h1>
            <p class="text-white-50 mb-0">Pesan enak, gak pake antri.</p>
        </div>
    </div>

    <div class="container px-3">
        <div class="row g-3">
            <?php foreach ($products as $index => $p): ?>
            <div class="col-6 col-md-4 col-lg-3" data-aos="fade-up" data-aos-delay="<?= $index * 50 ?>">
                <div class="product-card" onclick="location.href='?add=<?= $p['id'] ?>'">
                    <div class="card-img-wrapper">
                        <img src="<?= getFoodImage($p['category']) ?>" alt="Menu">
                    </div>
                    <div class="card-body p-3 d-flex flex-column">
                        <h6 class="fw-bold mb-1 text-dark text-truncate"><?= $p['name'] ?></h6>
                        <div class="mt-auto d-flex justify-content-between align-items-center">
                            <span class="text-danger fw-bold">Rp <?= number_format($p['price']/1000, 0) ?>k</span>
                            <div class="bg-danger text-white rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 30px; height: 30px;">
                                <i class="bi bi-plus-lg small"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if (!empty($_SESSION['cart_cust'])): ?>
    <?php 
        $totalVal = 0; $totalCount = 0;
        foreach($_SESSION['cart_cust'] as $item) { $totalVal += $item['qty'] * $item['price']; $totalCount += $item['qty']; }
    ?>
    <div class="glass-cart" onclick="new bootstrap.Modal(document.getElementById('checkoutModal')).show()">
        <div class="d-flex align-items-center gap-3">
            <div class="fw-bold fs-5"><?= $totalCount ?> Item</div>
            <div class="small opacity-75">| Rp <?= number_format($totalVal) ?></div>
        </div>
        <div class="fw-bold">Bayar <i class="bi bi-arrow-right"></i></div>
    </div>
    <?php endif; ?>

    <div class="modal fade" id="checkoutModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content rounded-4 border-0">
                <div class="modal-header border-0 pb-0">
                    <h5 class="fw-bold">Konfirmasi Pesanan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form method="POST">
                        <div class="form-floating mb-2">
                            <input type="text" class="form-control rounded-3" value="<?= $username ?>" disabled>
                            <label>Pemesan</label>
                        </div>
                        <div class="form-floating mb-3">
                            <input type="number" name="no_meja" class="form-control rounded-3" placeholder="Meja" required>
                            <label>Nomor Meja</label>
                        </div>
                        <button type="submit" class="btn btn-danger w-100 py-3 rounded-pill fw-bold">Kirim Pesanan</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        AOS.init({ duration: 600, once: true });
        if (new URLSearchParams(window.location.search).get('status') === 'added') {
            Swal.fire({ icon: 'success', title: 'Masuk Keranjang!', toast: true, position: 'top-end', showConfirmButton: false, timer: 1500 });
            window.history.replaceState(null, null, window.location.pathname);
        }
    </script>
</body>
</html>