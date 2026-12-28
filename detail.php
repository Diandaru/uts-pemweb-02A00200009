<?php
session_start();
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/functions.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$sepatu = $id > 0 ? getSepatuById($pdo, $id) : null;
$cartCount = isAdmin() ? 0 : getCartCount();
$status = $_GET['status'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Produk - Fision Ara Store</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header>
    <h1><a href="index.php" style="color:inherit;text-decoration:none;">Fision Ara Store</a></h1>
    <?php renderNav($cartCount); ?>
</header>

<div class="container">
    <div class="checkout-box">
        <?php if ($status === 'updated'): ?>
            <div style="background:#dcfce7;color:#166534;padding:0.75rem;border-radius:4px;margin-bottom:1rem;border:1px solid #86efac;">
                Data sepatu berhasil diperbarui.
            </div>
        <?php endif; ?>

        <?php if (!$sepatu): ?>
            <div class="error-msg">Data sepatu tidak ditemukan.</div>
            <a href="katalog.php" class="btn" style="text-decoration:none;">Kembali ke Katalog</a>
        <?php else: ?>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 2rem; align-items: start;">
                <img src="<?= e($sepatu['gambar']); ?>" alt="<?= e($sepatu['nama']); ?>" style="width:100%; max-height:320px; object-fit:cover; border-radius:8px;">
                <div>
                    <small style="color:#64748b;"><?= e($sepatu['kategori']); ?></small>
                    <h2 style="margin: 0.25rem 0 0.75rem;"><?= e($sepatu['nama']); ?></h2>
                    <div class="price" style="font-size:1.4rem;"><?= e(formatRupiah($sepatu['harga'])); ?></div>
                    <p style="margin: 0.75rem 0;">
                        <?php if ((int)$sepatu['stok'] > 0): ?>
                            <span class="badge-stok">Stok: <?= e($sepatu['stok']); ?> pasang</span>
                        <?php else: ?>
                            <span class="badge-stok badge-habis">Stok Habis</span>
                        <?php endif; ?>
                    </p>
                    <p style="color:#475569; margin-bottom:1.5rem;"><?= e($sepatu['deskripsi']); ?></p>

                    <div style="display:flex; flex-wrap:wrap; gap:0.6rem;">
                        <?php if (isAdmin()): ?>
                            <a href="edit.php?id=<?= (int)$sepatu['id']; ?>" class="btn" style="background:#d97706; text-decoration:none;">Edit Data</a>
                            <a href="hapus.php?id=<?= (int)$sepatu['id']; ?>" class="btn" style="background:#dc2626; text-decoration:none;">Hapus Data</a>
                        <?php else: ?>
                            <a href="katalog.php?select_id=<?= (int)$sepatu['id']; ?>" class="btn" style="text-decoration:none;">Pesan di Keranjang</a>
                        <?php endif; ?>
                        <a href="katalog.php" class="btn" style="background:#64748b; text-decoration:none;">Kembali</a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

</body>
</html>