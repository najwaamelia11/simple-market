<?php
require_once 'config.php';
require_once 'database.php';

// OWASP A01: Hanya user yang bisa akses cart
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("Invalid CSRF token");
    }
    
    $action = $_POST['action'] ?? '';
    $product_id = intval($_POST['product_id'] ?? 0);
    
    if ($action === 'add' && $product_id > 0) {
        // Cek stok
        $product = Database::query("SELECT * FROM products WHERE id = ? AND stock > 0", [$product_id])->fetch();
        
        if ($product) {
            // Tambah ke cart (simpan di session atau langsung ke database)
            if (!isset($_SESSION['cart'])) {
                $_SESSION['cart'] = [];
            }
            
            if (isset($_SESSION['cart'][$product_id])) {
                $_SESSION['cart'][$product_id] += 1;
            } else {
                $_SESSION['cart'][$product_id] = 1;
            }
        }
    } elseif ($action === 'checkout') {
        // Proses checkout
        if (!empty($_SESSION['cart'])) {
            foreach ($_SESSION['cart'] as $product_id => $quantity) {
                $product = Database::query("SELECT * FROM products WHERE id = ?", [$product_id])->fetch();
                
                if ($product && $product['stock'] >= $quantity) {
                    // Kurangi stok
                    Database::query(
                        "UPDATE products SET stock = stock - ? WHERE id = ?",
                        [$quantity, $product_id]
                    );
                    
                    // Buat order
                    Database::query(
                        "INSERT INTO orders (user_id, product_id, quantity, total_price) VALUES (?, ?, ?, ?)",
                        [$_SESSION['user_id'], $product_id, $quantity, $product['price'] * $quantity]
                    );
                }
            }
            
            // Kosongkan cart
            $_SESSION['cart'] = [];
            $message = '<div class="alert alert-success">Checkout berhasil!</div>';
        }
    } elseif ($action === 'clear') {
        $_SESSION['cart'] = [];
    }
}

// Hitung total
$total = 0;
$cart_items = [];

if (!empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $product_id => $quantity) {
        $product = Database::query("SELECT * FROM products WHERE id = ?", [$product_id])->fetch();
        if ($product) {
            $product['quantity'] = $quantity;
            $product['subtotal'] = $product['price'] * $quantity;
            $total += $product['subtotal'];
            $cart_items[] = $product;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cart - <?= SITE_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-4">
        <nav class="mb-4">
            <a href="index.php" class="btn btn-secondary">← Kembali</a>
        </nav>
        
        <h2>🛒 Keranjang Belanja</h2>
        
        <?= $message ?? '' ?>
        
        <?php if(empty($cart_items)): ?>
            <div class="alert alert-info">Keranjang kosong</div>
        <?php else: ?>
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th>Harga</th>
                        <th>Jumlah</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($cart_items as $item): ?>
                    <tr>
                        <td><?= Database::clean($item['name']) ?></td>
                        <td>Rp <?= number_format($item['price'], 0, ',', '.') ?></td>
                        <td><?= $item['quantity'] ?></td>
                        <td>Rp <?= number_format($item['subtotal'], 0, ',', '.') ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr class="table-primary">
                        <td colspan="3" class="text-end"><strong>Total:</strong></td>
                        <td><strong>Rp <?= number_format($total, 0, ',', '.') ?></strong></td>
                    </tr>
                </tfoot>
            </table>
            
            <div class="d-flex gap-2">
                <form method="POST" class="me-2">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                    <input type="hidden" name="action" value="checkout">
                    <button type="submit" class="btn btn-success">💳 Checkout</button>
                </form>
                
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                    <input type="hidden" name="action" value="clear">
                    <button type="submit" class="btn btn-danger">🗑️ Kosongkan</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>