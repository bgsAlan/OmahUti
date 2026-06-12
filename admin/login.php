<?php


if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Kalau udah login, langsung ke dashboard - gak perlu balik lagi ke login
if (isset($_SESSION['admin_login']) && $_SESSION['admin_login'] === true) {
    header('Location: index.php');
    exit();
}

$pesan_error   = '';
$pesan_success = '';

// Flash message dari sesi (error login)
if (isset($_SESSION['login_error'])) {
    $pesan_error = $_SESSION['login_error'];
    unset($_SESSION['login_error']);
}

// Pesan sukses logout
if (isset($_GET['logout'])) {
    $pesan_success = 'Kamu berhasil logout. Sampai jumpa lagi, Admin!';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin - Omah Uti</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #2C1810, #4A2C1A);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Poppins', sans-serif;
        }
        .login-card {
            background: #fff;
            border-radius: 20px;
            padding: 40px;
            width: 100%;
            max-width: 420px;
            box-shadow: 0 25px 60px rgba(0,0,0,0.3);
        }
        .brand-logo {
            width: 64px;
            height: 64px;
            background: linear-gradient(135deg, #8D5B4C, #5D3A2E);
            border-radius: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 16px;
            font-size: 26px;
            color: white;
        }
        .form-control:focus {
            border-color: #8D5B4C;
            box-shadow: 0 0 0 0.2rem rgba(141,91,76,0.2);
        }
        .btn-login {
            background: linear-gradient(135deg, #8D5B4C, #5D3A2E);
            border: none;
            color: white;
            font-weight: 600;
            padding: 12px;
            border-radius: 12px;
            transition: all 0.3s;
        }
        .btn-login:hover {
            background: linear-gradient(135deg, #72483B, #4A2C1A);
            color: white;
            transform: translateY(-1px);
            box-shadow: 0 8px 20px rgba(141,91,76,0.3);
        }
    </style>
</head>
<body>
<div class="container px-3">
    <div class="login-card mx-auto">
        <!-- Brand -->
        <div class="text-center mb-4">
            <div class="brand-logo">
                <i class="fa-solid fa-store"></i>
            </div>
            <h4 class="fw-bold mb-1" style="color:#3E2723;">Admin Omah Uti</h4>
            <p class="text-muted small">Masuk ke panel manajemen toko</p>
        </div>

        <!-- Alert sukses logout -->
        <?php if ($pesan_success): ?>
        <div class="alert alert-success rounded-3 mb-3" style="font-size:0.875rem;">
            <?= htmlspecialchars($pesan_success) ?>
        </div>
        <?php endif; ?>

        <!-- Alert error -->
        <?php if ($pesan_error): ?>
        <div class="alert alert-danger rounded-3 mb-3" style="font-size:0.875rem;">
            <i class="fa-solid fa-circle-exclamation me-2"></i>
            <?= htmlspecialchars($pesan_error) ?>
        </div>
        <?php endif; ?>

        <!-- Form Login -->
        <form action="proses_login.php" method="POST">
            <div class="mb-3">
                <label for="username" class="form-label fw-semibold" style="font-size:0.875rem;">Username</label>
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="fa-solid fa-user text-muted"></i></span>
                    <input type="text" class="form-control" id="username" name="username"
                           placeholder="Masukkan username" required autofocus>
                </div>
            </div>
            <div class="mb-4">
                <label for="password" class="form-label fw-semibold" style="font-size:0.875rem;">Password</label>
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="fa-solid fa-lock text-muted"></i></span>
                    <input type="password" class="form-control" id="password" name="password"
                           placeholder="Masukkan password" required>
                    <!-- Toggle show/hide password -->
                    <button class="btn btn-outline-secondary" type="button" id="togglePass"
                            onclick="togglePassword()" tabindex="-1">
                        <i class="fa-solid fa-eye" id="eyeIcon"></i>
                    </button>
                </div>
            </div>
            <button type="submit" class="btn btn-login w-100">
                <i class="fa-solid fa-right-to-bracket me-2"></i> Login
            </button>
        </form>

        <p class="text-center mt-4 mb-0" style="font-size:0.75rem; color:#BFAA9E;">
            Omah Uti Admin Panel &copy; <?= date('Y') ?>
        </p>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
function togglePassword() {
    const input = document.getElementById('password');
    const icon  = document.getElementById('eyeIcon');
    if (input.type === 'password') {
        input.type = 'text';
        icon.className = 'fa-solid fa-eye-slash';
    } else {
        input.type = 'password';
        icon.className = 'fa-solid fa-eye';
    }
}
</script>
</body>
</html>
