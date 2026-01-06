<?php
require 'config.php';
session_start();

// CEK KEAMANAN: Cuma Admin & Dapur yang boleh akses halaman ini
// Kalau customer nyasar kesini, tendang ke dashboard
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

// === BAGIAN 1: LOGIC TAMBAH DATA (CREATE) ===
// Cek apakah tombol "Simpan Menu" ditekan?
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $price = $_POST['price'];
    $category = $_POST['category'];

    // Syntax SQL untuk memasukkan data baru
    // Kita pakai tanda tanya (?) biar aman dari hacker (SQL Injection)
    $sql = "INSERT INTO products (name, price, category, is_available) VALUES (?, ?, ?, 1)";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$name, $price, $category]);

    // Kalau sukses, refresh halaman biar datanya muncul
    header("Location: products.php");
    exit;
}

// === BAGIAN 2: LOGIC AMBIL DATA (READ) ===
// Kita minta semua data menu dari database, urutkan dari yang terbaru (DESC)
$stmt = $pdo->query("SELECT * FROM products ORDER BY id DESC");
$products = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kelola Menu - Wakrun</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f4f6f9; }
        .sidebar { min-height: 100vh; background: #fff; border-right: 1px solid #e0e0e0; }
        .nav-link { color: #555; padding: 12px 20px; margin-bottom: 5px; border-radius: 8px; }
        .nav-link:hover { background-color: #e3f2fd; color: #0d6efd; }
        .table-card { border-radius: 10px; border: none; box-shadow: 0 2px 15px rgba(0,0,0,0.05); }
    </style>
</head>
<body>

<div class="container-fluid">
    <div class="row">
        
        <div class="col-md-2 sidebar d-none d-md-block p-3">
            <h4 class="fw-bold text-primary mb-4 px-3">WAKRUN</h4>
            <ul class="nav flex-column">
                <li class="nav-item"><a class="nav-link" href="dashboard.php"><i class="bi bi-speedometer2 me-2"></i> Dashboard</a></li>
                <li class="nav-item"><a class="nav-link active bg-primary text-white" href="products.php"><i class="bi bi-cup-straw me-2"></i> Data Menu</a></li>
                <li class="nav-item"><a class="nav-link" href="pos.php"><i class="bi bi-cart4 me-2"></i> Kasir</a></li>
                <li class="nav-item"><a class="nav-link" href="kitchen.php"><i class="bi bi-fire me-2"></i> Dapur</a></li>
                <li class="nav-item mt-4"><a class="nav-link text-danger" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i> Logout</a></li>
            </ul>
        </div>

        <div class="col-md-10 p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h3>Daftar Menu Makanan</h3>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
                    <i class="bi bi-plus-circle me-2"></i> Tambah Menu Baru
                </button>
            </div>

            <div class="card table-card p-3">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Nama Menu</th>
                            <th>Kategori</th>
                            <th>Harga</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $index => $item): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td class="fw-bold"><?= htmlspecialchars($item['name']) ?></td>
                            <td>
                                <span class="badge <?= $item['category'] == 'makanan' ? 'text-bg-warning' : 'text-bg-info' ?>">
                                    <?= strtoupper($item['category']) ?>
                                </span>
                            </td>
                            <td>Rp <?= number_format($item['price'], 0, ',', '.') ?></td>
                            <td>
                                <span class="badge bg-success">Tersedia</span>
                            </td>
                            <td>
                                <button class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></button>
                                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </td>
                        </tr>
                        <?php endforeach; ?>

                        <?php if (count($products) == 0): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">Belum ada menu. Silakan tambah dulu!</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Tambah Menu Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nama Menu</label>
                        <input type="text" name="name" class="form-control" placeholder="Contoh: Nasi Goreng Spesial" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Kategori</label>
                            <select name="category" class="form-select">
                                <option value="makanan">Makanan</option>
                                <option value="minuman">Minuman</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Harga (Rp)</label>
                            <input type="number" name="price" class="form-control" placeholder="15000" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Menu</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>