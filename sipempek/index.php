<?php
require 'config.php';
checkLogin('customer');
$user_id = $_SESSION['user']['id'];
$msg = '';

if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];

// Tambah ke keranjang
if (isset($_POST['add_cart'])) {
    $pid = (int)$_POST['product_id'];
    $qty = (int)$_POST['qty'];
    $p = $conn->query("SELECT * FROM products WHERE id=$pid")->fetch_assoc();
    if ($p && $qty > 0 && $qty <= $p['stock']) {
        $_SESSION['cart'][$pid] = ($_SESSION['cart'][$pid] ?? 0) + $qty;
        $msg = '<div class="alert alert-success">Produk ditambahkan ke keranjang!</div>';
    } else {
        $msg = '<div class="alert alert-danger">Jumlah melebihi stok tersedia!</div>';
    }
}

// Hapus item keranjang
if (isset($_GET['del_cart'])) {
    unset($_SESSION['cart'][(int)$_GET['del_cart']]);
    header("Location: index.php");
    exit;
}

// Proses Checkout
if (isset($_POST['checkout']) && !empty($_SESSION['cart'])) {
    $address = $conn->real_escape_string($_POST['shipping_address']);
    $code = "ORD-" . date("YmdHis");
    $total = 0;

    foreach ($_SESSION['cart'] as $pid => $qty) {
        $p = $conn->query("SELECT price FROM products WHERE id=$pid")->fetch_assoc();
        $total += $p['price'] * $qty;
    }

    $conn->query("INSERT INTO orders (order_code, user_id, total_amount, shipping_address, status) VALUES ('$code', $user_id, $total, '$address', 'Menunggu Pembayaran')");
    $order_id = $conn->insert_id;

    foreach ($_SESSION['cart'] as $pid => $qty) {
        $p = $conn->query("SELECT price FROM products WHERE id=$pid")->fetch_assoc();
        $sub = $p['price'] * $qty;
        $conn->query("INSERT INTO order_items (order_id, product_id, quantity, subtotal) VALUES ($order_id, $pid, $qty, $sub)");
    }
    $_SESSION['cart'] = [];
    $msg = '<div class="alert alert-success">Pesanan <b>'.$code.'</b> berhasil dibuat! Silakan unggah bukti pembayaran di bawah.</div>';
}

// Upload Bukti Pembayaran
if (isset($_POST['upload_proof'])) {
    $oid = (int)$_POST['order_id'];
    $file = $_FILES['proof'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (in_array($ext, ['jpg', 'jpeg', 'png']) && $file['size'] <= 2097152) {
        $newName = uniqid('bukti_') . '.' . $ext;
        move_uploaded_file($file['tmp_name'], 'uploads/' . $newName);
        $conn->query("UPDATE orders SET payment_proof='$newName', status='Menunggu Verifikasi' WHERE id=$oid AND user_id=$user_id");
        $msg = '<div class="alert alert-success">Bukti pembayaran berhasil diunggah! Menunggu verifikasi Admin.</div>';
    } else {
        $msg = '<div class="alert alert-danger">Format file wajib JPG/PNG dan maksimal 2 MB!</div>';
    }
}

$products = $conn->query("SELECT * FROM products");
$orders = $conn->query("SELECT * FROM orders WHERE user_id=$user_id ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Katalog Pempek Nikmat</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-primary mb-4">
    <div class="container">
        <span class="navbar-brand fw-bold">Pempek Nikmat - Pemesanan Online</span>
        <div class="text-white">
            Halo, <?= htmlspecialchars($_SESSION['user']['name']) ?> | 
            <a href="logout.php" class="btn btn-sm btn-outline-light">Logout</a>
        </div>
    </div>
</nav>

<div class="container">
    <?= $msg ?>
    <div class="row">
        <!-- Katalog Produk -->
        <div class="col-md-8">
            <h5 class="mb-3">Katalog Menu & Stok Real-Time</h5>
            <div class="row">
                <?php while($p = $products->fetch_assoc()): ?>
                <div class="col-md-6 mb-3">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <span class="badge bg-secondary"><?= $p['category_name'] ?></span>
                                <?php if($p['stock'] > 0): ?>
                                    <span class="badge bg-success">Stok: <?= $p['stock'] ?></span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Habis</span>
                                <?php endif; ?>
                            </div>
                            <h6 class="card-title mt-2 fw-bold"><?= htmlspecialchars($p['product_name']) ?></h6>
                            <p class="card-text small text-muted"><?= htmlspecialchars($p['description']) ?></p>
                            <h6 class="text-primary fw-bold"><?= rupiah($p['price']) ?></h6>
                            <form method="POST" class="d-flex gap-2 mt-2">
                                <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                                <input type="number" name="qty" value="1" min="1" max="<?= $p['stock'] ?>" class="form-control form-control-sm" style="width:70px" <?= $p['stock']==0 ? 'disabled' : '' ?>>
                                <button type="submit" name="add_cart" class="btn btn-sm btn-primary w-100" <?= $p['stock']==0 ? 'disabled' : '' ?>>
                                    <?= $p['stock']==0 ? 'Stok Habis' : '+ Keranjang' ?>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>

        <!-- Keranjang & Checkout -->
        <div class="col-md-4">
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-dark text-white fw-bold">Keranjang & Checkout</div>
                <div class="card-body">
                    <?php if(empty($_SESSION['cart'])): ?>
                        <p class="text-muted small mb-0">Keranjang masih kosong.</p>
                    <?php else: ?>
                        <ul class="list-group mb-3">
                        <?php $grandTotal = 0; foreach($_SESSION['cart'] as $pid => $qty): 
                            $item = $conn->query("SELECT * FROM products WHERE id=$pid")->fetch_assoc();
                            $sub = $item['price'] * $qty; $grandTotal += $sub;
                        ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center small">
                                <div><?= $item['product_name'] ?> (x<?= $qty ?>)<br><b><?= rupiah($sub) ?></b></div>
                                <a href="?del_cart=<?= $pid ?>" class="btn btn-sm btn-outline-danger">x</a>
                            </li>
                        <?php endforeach; ?>
                        </ul>
                        <p class="fw-bold">Total: <?= rupiah($grandTotal) ?></p>
                        <form method="POST">
                            <div class="mb-2">
                                <label class="small">Alamat Pengiriman</label>
                                <textarea name="shipping_address" class="form-control form-control-sm" required><?= htmlspecialchars($_SESSION['user']['address']) ?></textarea>
                            </div>
                            <button type="submit" name="checkout" class="btn btn-success w-100">Buat Pesanan (Checkout)</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Riwayat & Upload Bukti Pembayaran -->
    <div class="card shadow-sm my-4">
        <div class="card-header bg-white fw-bold">Riwayat Pesanan Saya & Konfirmasi Pembayaran (Transfer BCA: 1234567890 a.n Pempek Nikmat)</div>
        <div class="card-body table-responsive">
            <table class="table table-bordered table-sm align-middle">
                <thead class="table-light">
                    <tr><th>Kode</th><th>Tanggal</th><th>Total</th><th>Status</th><th>Bukti Pembayaran</th></tr>
                </thead>
                <tbody>
                <?php while($o = $orders->fetch_assoc()): ?>
                    <tr>
                        <td><b><?= $o['order_code'] ?></b></td>
                        <td><?= $o['order_date'] ?></td>
                        <td><?= rupiah($o['total_amount']) ?></td>
                        <td><span class="badge bg-info text-dark"><?= $o['status'] ?></span></td>
                        <td>
                            <?php if($o['status'] == 'Menunggu Pembayaran'): ?>
                            <form method="POST" enctype="multipart/form-data" class="d-flex gap-2">
                                <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                <input type="file" name="proof" class="form-control form-control-sm" accept=".jpg,.jpeg,.png" required>
                                <button type="submit" name="upload_proof" class="btn btn-sm btn-primary">Upload</button>
                            </form>
                            <?php elseif($o['payment_proof']): ?>
                                <a href="uploads/<?= $o['payment_proof'] ?>" target="_blank" class="btn btn-sm btn-outline-secondary">Lihat Bukti</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>