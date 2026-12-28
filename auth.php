<?php
session_start();
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/functions.php';

$action = $_GET['action'] ?? 'login';
$cartCount = getCartCount();

if ($action === 'logout') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isAdmin()) {
        header('Location: index.php', true, 303);
        exit;
    }

    $_SESSION['admin_logged_in'] = false;
    unset($_SESSION['admin_id'], $_SESSION['admin_username'], $_SESSION['role']);
    session_regenerate_id(true);

    header('Location: auth.php?status=logged_out', true, 303);
    exit;
}

$redirect = $_GET['redirect'] ?? 'katalog.php';
if (!is_string($redirect) || str_starts_with($redirect, 'http') || str_contains($redirect, '//')) {
    $redirect = 'katalog.php';
}

$error = '';
$username = '';
$info = ($_GET['status'] ?? '') === 'logged_out' ? 'Anda telah keluar dari sesi admin.' : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT id, username, password_hash FROM admin WHERE username = :u LIMIT 1");
    $stmt->execute([':u' => $username]);
    $admin = $stmt->fetch();

    $storedHash = (string)($admin['password_hash'] ?? '');
    $isValid = false;

    if ($admin && $storedHash !== '') {
        if (password_verify($password, $storedHash)) {
            $isValid = true;
        } elseif (
            !str_starts_with($storedHash, '$2y$')
            && !str_starts_with($storedHash, '$2a$')
            && !str_starts_with($storedHash, '$2b$')
            && hash_equals($storedHash, $password)
        ) {
            $isValid = true;
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $upd = $pdo->prepare("UPDATE admin SET password_hash = :hash WHERE id = :id");
            $upd->execute([':hash' => $newHash, ':id' => (int)$admin['id']]);
        }
    }

    if ($isValid) {
        session_regenerate_id(true);
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_id'] = (int)$admin['id'];
        $_SESSION['admin_username'] = $admin['username'];
        $_SESSION['role'] = 'admin';

        header("Location: {$redirect}", true, 303);
        exit;
    }

    $error = 'Username atau password admin salah.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin - Fision Ara Store</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header>
    <h1><a href="index.php" style="color:inherit;text-decoration:none;">Fision Ara Store</a></h1>
    <?php renderNav($cartCount); ?>
</header>
<div class="container">
    <div class="checkout-box" style="max-width:440px;margin:0 auto;">
        <h2>Login Admin</h2>
        <?php if ($info !== ''): ?>
            <div style="background:#dcfce7;color:#166534;padding:0.75rem;border-radius:4px;margin-bottom:1rem;border:1px solid #86efac;">
                <?= e($info); ?>
            </div>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <div class="error-msg"><?= e($error); ?></div>
        <?php endif; ?>

        <?php if (isAdmin()): ?>
            <p style="margin-bottom:1rem;">Sudah login sebagai <strong><?= e($_SESSION['admin_username'] ?? 'admin'); ?></strong>.</p>
            <form action="auth.php?action=logout" method="POST" style="display:inline;">
                <button type="submit" class="btn" style="background:#dc2626;">Logout</button>
            </form>
            <a href="katalog.php" class="btn" style="background:#64748b;text-decoration:none;margin-left:0.5rem;">Ke Katalog</a>
        <?php else: ?>
            <form method="POST" action="auth.php?redirect=<?= urlencode($redirect); ?>">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" value="<?= e($username); ?>" required>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <button type="submit" class="btn">Masuk</button>
            </form>
        <?php endif; ?>
    </div>
</div>
</body>
</html>