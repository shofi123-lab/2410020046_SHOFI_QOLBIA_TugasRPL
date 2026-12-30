<?php
require 'config.php';
$msg = '';

// Proses Register
if (isset($_POST['register'])) {
    $name = $conn->real_escape_string($_POST['name']);
    $email = $conn->real_escape_string($_POST['email']);
    $phone = $conn->real_escape_string($_POST['phone']);
    $address = $conn->real_escape_string($_POST['address']);
    $pass = password_hash($_POST['password'], PASSWORD_BCRYPT);

    $cek = $conn->query("SELECT id FROM users WHERE email='$email'");
    if ($cek->num_rows > 0) {
        $msg = '<div class="alert alert-danger">Email sudah terdaftar!</div>';
    } else {
        $conn->query("INSERT INTO users (name, email, password, phone, address, role) VALUES ('$name','$email','$pass','$phone','$address','customer')");
        $msg = '<div class="alert alert-success">Registrasi berhasil! Silakan login.</div>';
    }
}

// Proses Login
if (isset($_POST['login'])) {
    $email = $conn->real_escape_string($_POST['email']);
    $password = $_POST['password'];
    $res = $conn->query("SELECT * FROM users WHERE email='$email'");
    if ($res->num_rows === 1) {
        $user = $res->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            $_SESSION['user'] = $user;
            header("Location: " . ($user['role'] === 'admin' ? 'admin.php' : 'index.php'));
            exit;
        }
    }
    $msg = '<div class="alert alert-danger">Email atau password salah!</div>';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - SiPempek</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white text-center">
                    <h4 class="mb-0">SiPempek - UMKM Pempek Nikmat</h4>
                </div>
                <div class="card-body">
                    <?= $msg ?>
                    <ul class="nav nav-tabs mb-3" role="tablist">
                        <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabLogin">Login</button></li>
                        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabReg">Daftar Pelanggan</button></li>
                    </ul>
                    <div class="tab-content">
                        <div class="tab-pane fade show active" id="tabLogin">
                            <form method="POST">
                                <div class="mb-3"><label>Email</label><input type="email" name="email" class="form-control" required placeholder="admin@pempeknikmat.id"></div>
                                <div class="mb-3"><label>Password</label><input type="password" name="password" class="form-control" required placeholder="password"></div>
                                <button type="submit" name="login" class="btn btn-primary w-100">Masuk</button>
                            </form>
                            <small class="text-muted d-block mt-2">Demo Admin: <code>admin@pempeknikmat.id</code> | Pass: <code>password</code><br>Demo Pelanggan: <code>budi@gmail.com</code> | Pass: <code>password</code></small>
                        </div>
                        <div class="tab-pane fade" id="tabReg">
                            <form method="POST">
                                <div class="mb-2"><label>Nama Lengkap</label><input type="text" name="name" class="form-control" required></div>
                                <div class="mb-2"><label>Email</label><input type="email" name="email" class="form-control" required></div>
                                <div class="mb-2"><label>No. HP / WA</label><input type="text" name="phone" class="form-control" required></div>
                                <div class="mb-2"><label>Alamat Lengkap</label><textarea name="address" class="form-control" required></textarea></div>
                                <div class="mb-3"><label>Password</label><input type="password" name="password" class="form-control" required></div>
                                <button type="submit" name="register" class="btn btn-success w-100">Daftar Sekarang</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>