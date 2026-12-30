<?php
require 'config.php';
checkLogin('admin');
$msg = '';

// Tambah Produk Baru
if (isset($_POST['add_product'])) {
    $name = $conn->real_escape_string($_POST['product_name']);
    $cat = $conn->real_escape_string($_POST['category_name']);
    $desc = $conn->real_escape_string($_POST['description']);
    $price = (int)$_POST['price'];
    $stock = (int)$_POST['stock'];
    $conn->query("INSERT INTO products (product_name, category_name, description, price, stock) VALUES ('$name','$cat','$desc',$price,$stock)");
    $msg = '<div class="alert alert-success">Produk baru berhasil ditambahkan!</div>';
}

// Update Stok Harian
if (isset($_POST['update_stock'])) {
    $pid = (int)$_POST['product_id'];
    $stock = (int)$_POST['stock'];
    $conn->query("UPDATE products SET stock=$stock WHERE id=$pid");
    $msg = '<div class="alert alert-success">Stok produk berhasil diperbarui!</div>';
}

// Verifikasi Pembayaran + Pengurangan Stok Otomatis (Database Transaction)
if (isset($_GET['verify_id'])) {
    $oid = (int)$_GET['verify_id'];
    $conn->begin_transaction();
    try {
        $items = $conn->query("SELECT * FROM order_items WHERE order_id=$oid");
        while ($it = $items->fetch_assoc()) {
            $pid = $it['product_id'];
            $qty = $it['quantity'];
            $cek = $conn->query("SELECT stock FROM products WHERE id=$pid FOR UPDATE")->fetch_assoc();
            if ($cek['stock'] < $qty) {
                throw new Exception("Stok tidak mencukupi untuk memverifikasi pesanan!");
            }
            $conn->query("UPDATE products SET stock = stock - $qty WHERE id=$pid");
        }
        $conn->query("UPDATE orders SET status='Diproses' WHERE id=$oid");
        $conn->commit();
        $msg = '<div class="alert alert-success">Pembayaran diverifikasi! Status menjadi <b>Diproses</b> dan stok otomatis berkurang.</div>';
    } catch (Exception $e) {
        $conn->rollback();
        $msg = '<div class="alert alert-danger">Gagal: ' . $e->getMessage() . '</div>';
    }
}

// Ubah Status Pesanan
if (isset($_POST['update_status'])) {
    $oid = (int)$_POST['order_id'];
    $st = $conn->real_escape_string($_POST['status']);
    $conn->query("UPDATE orders SET status='$st' WHERE id=$oid");
    $msg = '<div class="alert alert-success">Status pesanan diperbarui!</div>';
}

$tgl_awal = $_GET['tgl_awal'] ?? date('Y-m-01');
$tgl_akhir = $_GET['tgl_akhir'] ?? date('Y-m-d');

$products = $conn->query("SELECT * FROM products");
$orders = $conn->query("SELECT orders.*, users.name AS customer_name FROM orders JOIN users ON orders.user_id=users.id ORDER BY orders.id DESC");
$reports = $conn->query("SELECT orders.*, users.name AS customer_name FROM orders JOIN users ON orders.user_id=users.id WHERE DATE(order_date) BETWEEN '$tgl_awal' AND '$tgl_akhir' AND status IN ('Diproses','Dikirim','Selesai')");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Admin - SiPempek</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-dark mb-4">
    <div class="container">
        <span class="navbar-brand fw-bold">Admin Panel - UMKM Pempek Nikmat</span>
        <a href="logout.php" class="btn btn-sm btn-outline-light">Logout</a>
    </div>
</nav>

<div class="container">
    <?= $msg ?>

    <!-- 1. Manajemen Produk & Stok -->
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-primary text-white fw-bold">1. Manajemen Produk & Stok Harian</div>
        <div class="card-body">
            <form method="POST" class="row g-2 mb-3">
                <div class="col-md-3"><input type="text" name="product_name" class="form-control form-control-sm" placeholder="Nama Pempek" required></div>
                <div class="col-md-2"><input type="text" name="category_name" class="form-control form-control-sm" placeholder="Kategori" required></div>
                <div class="col-md-3"><input type="text" name="description" class="form-control form-control-sm" placeholder="Deskripsi singkat" required></div>
                <div class="col-md-2"><input type="number" name="price" class="form-control form-control-sm" placeholder="Harga (Rp)" required></div>
                <div class="col-md-1"><input type="number" name="stock" class="form-control form-control-sm" placeholder="Stok" required></div>
                <div class="col-md-1"><button type="submit" name="add_product" class="btn btn-sm btn-success w-100">+ Menu</button></div>
            </form>
            <table class="table table-bordered table-sm align-middle">
                <thead class="table-light"><tr><th>Produk</th><th>Kategori</th><th>Harga</th><th>Stok Saat Ini</th><th>Update Stok</th></tr></thead>
                <tbody>
                <?php while($p = $products->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($p['product_name']) ?></td>
                        <td><?= htmlspecialchars($p['category_name']) ?></td>
                        <td><?= rupiah($p['price']) ?></td>
                        <td><b><?= $p['stock'] ?></b></td>
                        <td>
                            <form method="POST" class="d-flex gap-1" style="width:160px">
                                <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                                <input type="number" name="stock" value="<?= $p['stock'] ?>" class="form-control form-control-sm">
                                <button type="submit" name="update_stock" class="btn btn-sm btn-primary">Simpan</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- 2. Verifikasi Pembayaran & Status Pesanan -->
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-warning fw-bold">2. Pesanan Masuk & Verifikasi Pembayaran</div>
        <div class="card-body table-responsive">
            <table class="table table-bordered table-sm align-middle">
                <thead class="table-light"><tr><th>Kode</th><th>Pelanggan</th><th>Total</th><th>Bukti</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                <?php while($o = $orders->fetch_assoc()): ?>
                    <tr>
                        <td><b><?= $o['order_code'] ?></b></td>
                        <td><?= htmlspecialchars($o['customer_name']) ?><br><small class="text-muted"><?= htmlspecialchars($o['shipping_address']) ?></small></td>
                        <td><?= rupiah($o['total_amount']) ?></td>
                        <td>
                            <?= $o['payment_proof'] ? '<a href="uploads/'.$o['payment_proof'].'" target="_blank">Lihat Bukti</a>' : '-' ?>
                        </td>
                        <td><span class="badge bg-info text-dark"><?= $o['status'] ?></span></td>
                        <td>
                            <?php if($o['status'] == 'Menunggu Verifikasi'): ?>
                                <a href="?verify_id=<?= $o['id'] ?>" class="btn btn-sm btn-success" onclick="return confirm('Verifikasi pembayaran? Stok akan otomatis berkurang.')">Verifikasi Pembayaran</a>
                            <?php else: ?>
                                <form method="POST" class="d-flex gap-1">
                                    <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                    <select name="status" class="form-select form-select-sm">
                                        <option <?= $o['status']=='Diproses'?'selected':'' ?>>Diproses</option>
                                        <option <?= $o['status']=='Dikirim'?'selected':'' ?>>Dikirim</option>
                                        <option <?= $o['status']=='Selesai'?'selected':'' ?>>Selesai</option>
                                        <option <?= $o['status']=='Dibatalkan'?'selected':'' ?>>Dibatalkan</option>
                                    </select>
                                    <button type="submit" name="update_status" class="btn btn-sm btn-secondary">Ubah</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- 3. Laporan Penjualan -->
    <div class="card shadow-sm mb-5">
        <div class="card-header bg-success text-white fw-bold">3. Laporan Penjualan Periodik</div>
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-auto"><input type="date" name="tgl_awal" value="<?= $tgl_awal ?>" class="form-control form-control-sm"></div>
                <div class="col-auto"><input type="date" name="tgl_akhir" value="<?= $tgl_akhir ?>" class="form-control form-control-sm"></div>
                <div class="col-auto"><button type="submit" class="btn btn-sm btn-dark">Filter Laporan</button></div>
            </form>
            <table class="table table-bordered table-sm">
                <thead class="table-light"><tr><th>Kode Pesanan</th><th>Tanggal</th><th>Pelanggan</th><th>Status</th><th>Pendapatan</th></tr></thead>
                <tbody>
                <?php $omzet = 0; while($r = $reports->fetch_assoc()): $omzet += $r['total_amount']; ?>
                    <tr>
                        <td><?= $r['order_code'] ?></td>
                        <td><?= $r['order_date'] ?></td>
                        <td><?= htmlspecialchars($r['customer_name']) ?></td>
                        <td><?= $r['status'] ?></td>
                        <td><?= rupiah($r['total_amount']) ?></td>
                    </tr>
                <?php endwhile; ?>
                    <tr class="table-secondary fw-bold"><td colspan="4" class="text-end">TOTAL PENDAPATAN</td><td><?= rupiah($omzet) ?></td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>