<?php
session_start();
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/functions.php';

$sepatu_list = getAllSepatu($pdo);
$cartCount = isAdmin() ? 0 : getCartCount();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Beranda &amp; Profil - Fision Ara Store</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header>
    <h1><a href="index.php" style="color:inherit;text-decoration:none;">Fision Ara Store</a></h1>
    <?php renderNav($cartCount); ?>
</header>

<div class="container">
    <div class="storefront-banner">
        <div class="store-logo-shield">F</div>
        <div class="store-title-group">
            <h2>Fision Ara Store</h2>
            <p>Pusat Sepatu Original &amp; Berkualitas Tinggi</p>
        </div>
    </div>

    <section class="hero" style="margin-top: -1rem;">
        <h2>Tentang UMKM Kami</h2>
        <p style="max-width: 800px; margin: 0.5rem auto 1.5rem auto; color: #475569;">
            <strong>Fision Ara Store</strong> adalah UMKM lokal yang menyediakan koleksi sepatu original untuk gaya <em>casual</em>, <em>streetwear</em>, hingga <em>running</em>.
        </p>
        <div>
            <?php if (isAdmin()): ?>
                <a href="katalog.php" class="btn" style="text-decoration: none; display: inline-block;">Kelola Katalog Admin</a>
            <?php else: ?>
                <a href="katalog.php" class="btn" style="text-decoration: none; display: inline-block;">Lihat Katalog &amp; Pesan Sekarang</a>
            <?php endif; ?>
        </div>
    </section>

    <h2 style="margin-bottom: 1rem;">Koleksi Sepatu Unggulan</h2>
    <div class="grid">
        <?php foreach ($sepatu_list as $sepatu): ?>
            <?php $targetCardUrl = isAdmin() ? 'detail.php?id=' . (int)$sepatu['id'] : 'katalog.php?select_id=' . (int)$sepatu['id']; ?>
            <div class="card">
                <a href="<?= e($targetCardUrl); ?>" style="display:block; text-decoration:none; color:inherit;">
                    <img src="<?= e($sepatu['gambar']); ?>" alt="<?= e($sepatu['nama']); ?>">
                </a>
                <div class="card-body">
                    <div>
                        <small style="color: #64748b;"><?= e($sepatu['kategori']); ?></small>
                        <h3>
                            <a href="<?= e($targetCardUrl); ?>" style="text-decoration:none; color:inherit;">
                                <?= e($sepatu['nama']); ?>
                            </a>
                        </h3>
                        <p style="font-size: 0.9rem; color: #475569; margin: 0.5rem 0;"><?= e($sepatu['deskripsi']); ?></p>
                        <?php if ((int)$sepatu['stok'] > 0): ?>
                            <span class="badge-stok">Stok: <?= e($sepatu['stok']); ?> pasang</span>
                        <?php else: ?>
                            <span class="badge-stok badge-habis">Stok Habis</span>
                        <?php endif; ?>
                    </div>
                    <div style="margin-top: 1rem;">
                        <div class="price"><?= e(formatRupiah($sepatu['harga'])); ?></div>
                        <div style="display: flex; gap: 0.5rem; margin-top: 0.5rem;">
                            <a href="detail.php?id=<?= (int)$sepatu['id']; ?>" class="btn" style="flex:1; background:#475569; text-decoration:none; text-align:center;">Detail</a>
                            <?php if (isAdmin()): ?>
                                <a href="edit.php?id=<?= (int)$sepatu['id']; ?>" class="btn" style="flex:1; background:#d97706; text-decoration:none; text-align:center;">Edit</a>
                            <?php elseif ((int)$sepatu['stok'] > 0): ?>
                                <a href="katalog.php?select_id=<?= (int)$sepatu['id']; ?>" class="btn" style="flex:1; text-decoration:none; text-align:center;">Ke Katalog</a>
                            <?php else: ?>
                                <a href="katalog.php" class="btn" style="flex:1; background:#94a3b8; text-decoration:none; text-align:center;">Lihat Katalog</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

</body>
</html>