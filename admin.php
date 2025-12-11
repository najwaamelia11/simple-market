<?php
require_once 'config.php';
require_once 'database.php';

// OWASP A01: Hanya admin yang bisa akses
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: index.php');
    exit();
}

// Handle admin actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("Invalid CSRF token");
    }
    
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add_product') {
        $name = Database::clean($_POST['name']);
        $price = floatval($_POST['price']);
        $stock = intval($_POST['stock']);
        
        if ($name && $price > 0) {
            Database::query(
                "INSERT INTO products (name, price, stock) VALUES (?, ?, ?)",
                [$name, $price, $stock]
            );
            $message = '<div class="alert alert-success">Produk ditambahkan!</div>';
        }
    } elseif ($action === 'delete_product') {
        $id = intval($_POST['id']);
        Database::query("DELETE FROM products WHERE id = ?", [$id]);
        $message = '<div class="alert alert-success">Produk dihapus!</div>';
    }
}

// Ambil data
$products = Database::query("SELECT * FROM products")->fetchAll();
$orders = Database::query("SELECT o.*, u.username, p.name FROM orders o 
                          JOIN users u ON o.user_id = u.id 
                          JOIN products p ON o.product_id = p.id 
                          ORDER BY o.created_at DESC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Admin - <?= SITE_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-4">
        <nav class="mb-4">
            <a href="index.php" class="btn btn-secondary">← Kembali ke Home</a>
        </nav>
        
        <h2 class="mb-4">👑 Admin Panel</h2>
        
        <?= $message ?? '' ?>
        
        <!-- TAB 1: TAMBAH PRODUK -->
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">Tambah Produk Baru</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                    <input type="hidden" name="action" value="add_product">
                    
                    <div class="row">
                        <div class="col-md-4">
                            <input type="text" name="name" class="form-control" placeholder="Nama produk" required>
                        </div>
                        <div class="col-md-3">
                            <input type="number" name="price" class="form-control" placeholder="Harga" min="0" required>
                        </div>
                        <div class="col-md-3">
                            <input type="number" name="stock" class="form-control" placeholder="Stok" min="0" required>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary w-100">Tambah</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- TAB 2: DAFTAR PRODUK -->
        <div class="card mb-4">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0">Daftar Produk</h5>
            </div>
            <div class="card-body">
                <table class="table table-sm">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nama</th>
                            <th>Harga</th>
                            <th>Stok</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($products as $product): ?>
                        <tr>
                            <td><?= $product['id'] ?></td>
                            <td><?= Database::clean($product['name']) ?></td>
                            <td>Rp <?= number_format($product['price'], 0, ',', '.') ?></td>
                            <td><?= $product['stock'] ?></td>
                            <td>
                                <form method="POST" onsubmit="return confirm('Hapus produk?')" class="d-inline">
                                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                    <input type="hidden" name="action" value="delete_product">
                                    <input type="hidden" name="id" value="<?= $product['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- TAB 3: DAFTAR ORDER -->
        <div class="card">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0">Daftar Pesanan</h5>
            </div>
            <div class="card-body">
                <table class="table table-sm">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Customer</th>
                            <th>Produk</th>
                            <th>Qty</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Tanggal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($orders as $order): ?>
                        <tr>
                            <td><?= $order['id'] ?></td>
                            <td><?= Database::clean($order['username']) ?></td>
                            <td><?= Database::clean($order['name']) ?></td>
                            <td><?= $order['quantity'] ?></td>
                            <td>Rp <?= number_format($order['total_price'], 0, ',', '.') ?></td>
                            <td>
                                <span class="badge bg-<?= $order['status'] == 'completed' ? 'success' : 'warning' ?>">
                                    <?= $order['status'] ?>
                                </span>
                            </td>
                            <td><?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>