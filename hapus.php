<?php
session_start();
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/functions.php';
requireAdmin();

$id = isset($_REQUEST['id']) ? (int)$_REQUEST['id'] : 0;
$sepatu = $id > 0 ? getSepatuById($pdo, $id) : null;

if (!$sepatu) {
    http_response_code(404);
    exit('Data sepatu tidak ditemukan.');
}

$cartCount = getCartCount();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare("DELETE FROM item WHERE id = :id");
    $stmt->execute([':id' => $id]);

    if (str_starts_with($sepatu['gambar'], 'assets/uploads/')) {
        $filePath = __DIR__ . '/' . $sepatu['gambar'];
        if (is_file($filePath)) {
            @unlink($filePath);
        }
    }

    header("Location: katalog.php?status=deleted", true, 303);
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Konfirmasi Hapus - Fision Ara Store</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header>
    <h1><a href="index.php" style="color:inherit;text-decoration:none;">Fision Ara Store</a></h1>
    <?php renderNav($cartCount); ?>
</header>

<div class="container">
    <div class="checkout-box">
        <h2>Konfirmasi Hapus Data</h2>
        <div class="error-msg" style="margin-top:1rem;">
            Yakin ingin menghapus <strong><?= e($sepatu['nama']); ?></strong> (<?= e(formatRupiah($sepatu['harga'])); ?>, stok <?= e($sepatu['stok']); ?>)? Tindakan ini tidak dapat dibatalkan.
        </div>

        <form action="hapus.php?id=<?= (int)$id; ?>" method="POST" style="display:flex;gap:0.6rem;">
            <input type="hidden" name="id" value="<?= (int)$id; ?>">
            <button type="submit" class="btn" style="background:#dc2626;">Ya, Hapus Permanen</button>
            <a href="detail.php?id=<?= (int)$id; ?>" class="btn" style="background:#64748b;text-decoration:none;">Batal</a>
        </form>
    </div>
</div>

</body>
</html>