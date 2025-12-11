<?php
require_once 'config.php';
require_once 'database.php';

// Ambil produk
$products = Database::query("SELECT * FROM products WHERE stock > 0")->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= SITE_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { padding-top: 20px; }
        .product-card { margin-bottom: 20px; }
        .navbar { margin-bottom: 30px; }
    </style>
</head>
<body>
    <div class="container">
        <!-- NAVBAR SEDERHANA -->
        <nav class="navbar navbar-expand-lg navbar-light bg-light rounded shadow-sm">
            <div class="container-fluid">
                <a class="navbar-brand" href="index.php">🛒 <?= SITE_NAME ?></a>
                <div class="navbar-nav">
                    <a class="nav-link" href="index.php">Home</a>
                    <a class="nav-link" href="cart.php">Cart</a>
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <?php if($_SESSION['role'] == 'admin'): ?>
                            <a class="nav-link text-danger" href="admin.php">Admin</a>
                        <?php endif; ?>
                        <a class="nav-link" href="logout.php">Logout (<?= $_SESSION['username'] ?>)</a>
                    <?php else: ?>
                        <a class="nav-link" href="login.php">Login</a>
                        <a class="nav-link" href="register.php">Register</a>
                    <?php endif; ?>
                </div>
            </div>
        </nav>

        <!-- HEADER -->
        <div class="jumbotron bg-light p-4 rounded mb-4">
            <h1>Selamat Datang di <?= SITE_NAME ?></h1>
            <p class="lead">Belanja kebutuhan sehari-hari dengan mudah dan aman</p>
        </div>

        <!-- PRODUK -->
        <h2 class="mb-3">Produk Tersedia</h2>
        <div class="row">
            <?php foreach($products as $product): ?>
            <div class="col-md-3">
                <div class="card product-card">
                    <div class="card-body">
                        <h5 class="card-title"><?= Database::clean($product['name']) ?></h5>
                        <p class="text-success fw-bold">Rp <?= number_format($product['price'], 0, ',', '.') ?></p>
                        <p>Stok: <?= $product['stock'] ?></p>
                        
                        <form action="cart.php" method="POST" class="mt-2">
                            <!-- OWASP A01: CSRF TOKEN -->
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                            <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                            <input type="hidden" name="action" value="add">
                            
                            <?php if($product['stock'] > 0): ?>
                                <button type="submit" class="btn btn-primary btn-sm w-100">+ Keranjang</button>
                            <?php else: ?>
                                <button disabled class="btn btn-secondary btn-sm w-100">Habis</button>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>