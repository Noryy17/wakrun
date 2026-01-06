<?php
require 'config.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

// === LOGIC 1: SIAPKAN KERANJANG ===
// Kalau belum ada keranjang, bikin keranjang kosong (Array)
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// === LOGIC 2: TAMBAH ITEM KE KERANJANG ===
// Ini jalan kalau tombol "Tambah" ditekan (link ?add=ID)
if (isset($_GET['add'])) {
    $id = $_GET['add'];
    
    // Cari detail produknya dulu biar tau harganya
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $product = $stmt->fetch();

    if ($product) {
        // Cek: Barang ini udah ada di keranjang belum?
        if (isset($_SESSION['cart'][$id])) {
            $_SESSION['cart'][$id]['qty'] += 1; // Kalau ada, tambah jumlahnya
        } else {
            // Kalau belum, masukkan sebagai item baru
            $_SESSION['cart'][$id] = [
                'name' => $product['name'],
                'price' => $product['price'],
                'qty' => 1
            ];
        }
    }
    // Refresh halaman biar url bersih
    header("Location: pos.php");
    exit;
}

// === LOGIC 3: HAPUS ITEM / RESET ===
if (isset($_GET['clear'])) {
    $_SESSION['cart'] = []; // Kosongkan keranjang
    header("Location: pos.php");
    exit;
}

// === LOGIC 4: PROSES CHECKOUT (SIMPAN KE DATABASE) ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checkout'])) {
    if (empty($_SESSION['cart'])) {
        echo "<script>alert('Keranjang masih kosong!');</script>";
    } else {
        $table_number = $_POST['table_number'];
        $total_amount = $_POST['total_amount'];
        
        // A. BIKIN ID UNIK (Contoh: ORD-20231025-123)
        $order_id = "ORD-" . date('YmdHis') . "-" . rand(100, 999);
        
        try {
            // Mulai Transaksi (Biar aman, kalau error satu, batal semua)
            $pdo->beginTransaction();

            // B. SIMPAN KEPALA NOTA (Tabel orders)
            $sqlOrder = "INSERT INTO orders (id, table_number, total_amount, status) VALUES (?, ?, ?, 'pending')";
            $stmt = $pdo->prepare($sqlOrder);
            $stmt->execute([$order_id, $table_number, $total_amount]);

            // C. SIMPAN RINCIAN MENU (Tabel order_items)
            $sqlItem = "INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)";
            $stmtItem = $pdo->prepare($sqlItem);

            foreach ($_SESSION['cart'] as $productId => $item) {
                $stmtItem->execute([$order_id, $productId, $item['qty'], $item['price']]);
            }

            // Kalau semua lancar, sahkan transaksi
            $pdo->commit();

            // Kosongkan keranjang & kasih notifikasi
            $_SESSION['cart'] = [];
            echo "<script>alert('Pesanan Berhasil Disimpan! ID: $order_id'); window.location='pos.php';</script>";

        } catch (Exception $e) {
            $pdo->rollBack(); // Batalkan semua kalau ada error
            echo "Gagal menyimpan: " . $e->getMessage();
        }
    }
}

// === AMBIL DAFTAR MENU DARI DATABASE ===
$products = $pdo->query("SELECT * FROM products WHERE is_available = 1 ORDER BY category ASC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kasir (POS) - Wakrun</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f4f6f9; }
        .sidebar { min-height: 100vh; background: #fff; border-right: 1px solid #e0e0e0; }
        .nav-link { color: #555; padding: 12px 20px; }
        .nav-link:hover, .nav-link.active { background-color: #e3f2fd; color: #0d6efd; border-radius: 8px;}
        
        /* Style Kartu Menu */
        .product-card { 
            cursor: pointer; 
            transition: 0.2s; 
            border: none; 
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }
        .product-card:hover { transform: translateY(-5px); box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
        .price-tag { font-weight: bold; color: #0d6efd; }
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
                <li class="nav-item"><a class="nav-link active bg-primary text-white" href="pos.php"><i class="bi bi-cart4 me-2"></i> Kasir</a></li>
                <li class="nav-item"><a class="nav-link" href="kitchen.php"><i class="bi bi-fire me-2"></i> Dapur</a></li>
                <li class="nav-item mt-4"><a class="nav-link text-danger" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i> Logout</a></li>
            </ul>
        </div>

        <div class="col-md-6 p-4" style="background: #f4f6f9; min-height: 100vh;">
            <h4 class="mb-4">Pilih Menu</h4>
            <div class="row g-3">
                <?php foreach ($products as $item): ?>
                <div class="col-md-4 col-sm-6">
                    <a href="pos.php?add=<?= $item['id'] ?>" class="text-decoration-none text-dark">
                        <div class="card product-card h-100">
                            <div style="height: 100px; background-color: <?= $item['category'] == 'makanan' ? '#ffecb3' : '#b3e5fc' ?>; display: flex; align-items: center; justify-content: center;">
                                <i class="bi <?= $item['category'] == 'makanan' ? 'bi-egg-fried' : 'bi-cup-straw' ?>" style="font-size: 2rem; opacity: 0.5;"></i>
                            </div>
                            <div class="card-body p-2 text-center">
                                <h6 class="card-title mb-1 small"><?= $item['name'] ?></h6>
                                <div class="price-tag small">Rp <?= number_format($item['price'], 0, ',', '.') ?></div>
                            </div>
                        </div>
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="col-md-4 p-4 bg-white border-start">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="fw-bold">Pesanan</h4>
                <a href="pos.php?clear=true" class="btn btn-sm btn-outline-danger">Reset</a>
            </div>

            <div class="table-responsive mb-3" style="max-height: 400px; overflow-y: auto;">
                <table class="table table-sm">
                    <thead class="table-light">
                        <tr>
                            <th>Item</th>
                            <th class="text-center">Qty</th>
                            <th class="text-end">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $grandTotal = 0;
                        if (!empty($_SESSION['cart'])):
                            foreach ($_SESSION['cart'] as $id => $item): 
                                $subtotal = $item['price'] * $item['qty'];
                                $grandTotal += $subtotal;
                        ?>
                        <tr>
                            <td><?= $item['name'] ?> <br> <small class="text-muted">@ <?= number_format($item['price']) ?></small></td>
                            <td class="text-center fw-bold"><?= $item['qty'] ?></td>
                            <td class="text-end">Rp <?= number_format($subtotal) ?></td>
                        </tr>
                        <?php endforeach; else: ?>
                        <tr><td colspan="3" class="text-center text-muted py-3">Keranjang kosong...</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="border-top pt-3">
                <div class="d-flex justify-content-between mb-3">
                    <span class="h5">Total Bayar</span>
                    <span class="h4 fw-bold text-primary">Rp <?= number_format($grandTotal, 0, ',', '.') ?></span>
                </div>

                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Nomor Meja</label>
                        <input type="number" name="table_number" class="form-control" placeholder="Contoh: 5" required>
                    </div>
                    <input type="hidden" name="total_amount" value="<?= $grandTotal ?>">
                    
                    <button type="submit" name="checkout" class="btn btn-primary w-100 py-2 fw-bold" <?= empty($_SESSION['cart']) ? 'disabled' : '' ?>>
                        <i class="bi bi-cash-coin me-2"></i> PROSES PEMBAYARAN
                    </button>
                </form>
            </div>
        </div>

    </div>
</div>

</body>
</html>