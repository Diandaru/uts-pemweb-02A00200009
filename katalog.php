<?php
session_start();
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/functions.php';

$isAdmin = isAdmin();

if (!$isAdmin && !isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$q = trim($_GET['q'] ?? '');
$kategoriId = isset($_GET['kategori']) ? (int)$_GET['kategori'] : 0;
$selected_id = isset($_GET['select_id']) ? (int)$_GET['select_id'] : 0;

$status = $_GET['status'] ?? '';
$error_message = '';
$success_message = '';
$checkout_receipt = null;

if ($status === 'created') {
    $success_message = 'Data sepatu baru berhasil ditambahkan ke database.';
} elseif ($status === 'deleted') {
    $success_message = 'Data sepatu berhasil dihapus dari database.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($isAdmin) {
        $error_message = 'Akun admin tidak dapat menggunakan fitur keranjang, pemilihan produk, maupun checkout.';
    } else {
        $aksi = $_POST['aksi'] ?? '';

        if ($aksi === 'tambah_keranjang') {
            $sepatu_id = (int)($_POST['sepatu_id'] ?? 0);
            $jumlah = (int)($_POST['jumlah'] ?? 0);

            $detail_sepatu = getSepatuById($pdo, $sepatu_id);

            if ($detail_sepatu) {
                $stok_tersedia = (int)$detail_sepatu['stok'];
                $jumlah_di_keranjang = (int)($_SESSION['cart'][$sepatu_id] ?? 0);
                $total_permintaan = $jumlah_di_keranjang + $jumlah;

                if ($jumlah > 0 && $total_permintaan <= $stok_tersedia) {
                    $_SESSION['cart'][$sepatu_id] = $total_permintaan;
                    $success_message = 'Produk berhasil ditambahkan ke keranjang belanja!';
                } else {
                    $error_message = "Jumlah melebihi sisa stok yang tersedia (Stok: {$stok_tersedia})!";
                }
            } else {
                $error_message = 'Produk tidak ditemukan.';
            }
        } elseif ($aksi === 'kurangi_qty') {
            $sepatu_id = (int)($_POST['sepatu_id'] ?? 0);
            if (isset($_SESSION['cart'][$sepatu_id])) {
                if ($_SESSION['cart'][$sepatu_id] > 1) {
                    $_SESSION['cart'][$sepatu_id] -= 1;
                    $success_message = 'Jumlah produk berhasil dikurangi.';
                } else {
                    unset($_SESSION['cart'][$sepatu_id]);
                    $success_message = 'Produk dihapus dari keranjang karena jumlah mencapai 0.';
                }
            }
        } elseif ($aksi === 'tambah_qty') {
            $sepatu_id = (int)($_POST['sepatu_id'] ?? 0);
            $detail_sepatu = getSepatuById($pdo, $sepatu_id);
            if (isset($_SESSION['cart'][$sepatu_id]) && $detail_sepatu) {
                $qty_sekarang = (int)$_SESSION['cart'][$sepatu_id];
                if ($qty_sekarang + 1 <= (int)$detail_sepatu['stok']) {
                    $_SESSION['cart'][$sepatu_id] = $qty_sekarang + 1;
                    $success_message = 'Jumlah produk berhasil ditambah.';
                } else {
                    $error_message = "Jumlah melebihi sisa stok yang tersedia ({$detail_sepatu['stok']}).";
                }
            }
        } elseif ($aksi === 'hapus_item') {
            $sepatu_id = (int)($_POST['sepatu_id'] ?? 0);
            if (isset($_SESSION['cart'][$sepatu_id])) {
                unset($_SESSION['cart'][$sepatu_id]);
                $success_message = 'Produk berhasil dihapus dari keranjang.';
            }
        } elseif ($aksi === 'checkout_semua') {
            $nama_pemesan = trim($_POST['nama_pemesan'] ?? '');

            if ($nama_pemesan === '') {
                $error_message = 'Nama pemesan wajib diisi!';
            } elseif (empty($_SESSION['cart'])) {
                $error_message = 'Keranjang belanja Anda masih kosong!';
            } else {
                try {
                    $pdo->beginTransaction();

                    $items_dibeli = [];
                    $subtotal_seluruhnya = 0;

                    foreach ($_SESSION['cart'] as $id => $qty) {
                        $id = (int)$id;
                        $qty = (int)$qty;

                        $stmt = $pdo->prepare("SELECT * FROM item WHERE id = :id FOR UPDATE");
                        $stmt->execute([':id' => $id]);
                        $item = $stmt->fetch();

                        if (!$item) {
                            throw new RuntimeException("Produk dengan ID #{$id} tidak ditemukan.");
                        }
                        if ((int)$item['stok'] < $qty) {
                            throw new RuntimeException("Stok untuk produk '{$item['nama']}' tidak mencukupi saat proses checkout.");
                        }
                        if (!kurangiStok($pdo, $id, $qty)) {
                            throw new RuntimeException("Gagal memperbarui stok untuk '{$item['nama']}'.");
                        }

                        $subtotal_item = hitungSubtotal($item['harga'], $qty);
                        $subtotal_seluruhnya += $subtotal_item;

                        $items_dibeli[] = [
                            'nama' => $item['nama'],
                            'gambar' => $item['gambar'],
                            'harga_satuan' => (int)$item['harga'],
                            'jumlah' => $qty,
                            'subtotal' => $subtotal_item,
                        ];
                    }

                    $pdo->commit();

                    $kalkulasi = hitungTotalBayar($subtotal_seluruhnya, 10);
                    $checkout_receipt = [
                        'nama_pemesan' => $nama_pemesan,
                        'items' => $items_dibeli,
                        'subtotal' => $kalkulasi['subtotal'],
                        'pajak' => $kalkulasi['pajak'],
                        'total' => $kalkulasi['total'],
                    ];

                    $_SESSION['cart'] = [];
                    $success_message = 'Checkout berhasil dan stok di database telah diperbarui.';
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    $error_message = $e->getMessage();
                }
            }
        }
    }
}

$kategori_list = getKategoriList($pdo);
$sepatu_list = getAllSepatu($pdo, $q, $kategoriId);
$cartCount = $isAdmin ? 0 : getCartCount();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Katalog &amp; Keranjang Belanja - Fision Ara Store</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header>
    <h1><a href="index.php" style="color:inherit;text-decoration:none;">Fision Ara Store</a></h1>
    <?php renderNav($cartCount); ?>
</header>

<div class="container">
    <div class="checkout-box">
        <h2><?= $isAdmin ? 'Manajemen Katalog (Mode Admin)' : 'Katalog &amp; Keranjang Belanja'; ?></h2>
        <p style="color: #64748b; font-size: 0.9rem; margin-bottom: 1.5rem;">
            <?= $isAdmin
                ? 'Mode admin aktif: Anda hanya dapat melihat, menambah, mengubah, atau menghapus data produk.'
                : 'Pilih produk, masukkan ke keranjang, dan hitung total pembayaran.'; ?>
        </p>

        <?php if ($error_message !== ''): ?>
            <div class="error-msg"><?= e($error_message); ?></div>
        <?php endif; ?>

        <?php if ($success_message !== ''): ?>
            <div style="background: #dcfce7; color: #166534; padding: 0.75rem; border-radius: 4px; margin-bottom: 1rem; border: 1px solid #86efac;">
                <?= e($success_message); ?>
            </div>
        <?php endif; ?>

        <form action="katalog.php" method="GET" style="display:flex; flex-wrap:wrap; gap:0.6rem; margin-bottom:1.5rem;">
            <input type="text" name="q" value="<?= e($q); ?>" placeholder="Cari nama sepatu..." style="flex:1; min-width:200px; padding:0.6rem; border:1px solid #cbd5e1; border-radius:4px;">
            <select name="kategori" style="padding:0.6rem; border:1px solid #cbd5e1; border-radius:4px;">
                <option value="0">Semua Kategori</option>
                <?php foreach ($kategori_list as $kat): ?>
                    <option value="<?= (int)$kat['id']; ?>" <?= ($kategoriId === (int)$kat['id']) ? 'selected' : ''; ?>>
                        <?= e($kat['nama']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn">Cari / Filter</button>
            <?php if ($q !== '' || $kategoriId > 0): ?>
                <a href="katalog.php" class="btn" style="background:#64748b; text-decoration:none;">Reset</a>
            <?php endif; ?>
            <?php if ($isAdmin): ?>
            <?php endif; ?>
        </form>

        <?php if (!$isAdmin): ?>
            <form action="katalog.php" method="POST" style="margin-bottom: 2rem;">
                <input type="hidden" name="aksi" value="tambah_keranjang">

                <div class="form-group">
                    <label>Pilih Produk Sepatu:</label>
                    <?php if (empty($sepatu_list)): ?>
                        <p style="color:#64748b; font-style:italic;">Tidak ada sepatu yang cocok dengan filter.</p>
                    <?php else: ?>
                        <div class="product-select-grid">
                            <?php foreach ($sepatu_list as $sepatu): ?>
                                <?php
                                    $stok = (int)$sepatu['stok'];
                                    $is_checked = ((int)$sepatu['id'] === $selected_id && $stok > 0) ? 'checked' : '';
                                ?>
                                <label class="product-radio-card" style="<?= ($stok <= 0) ? 'opacity: 0.5; cursor: not-allowed;' : ''; ?>">
                                    <input type="radio" name="sepatu_id" value="<?= (int)$sepatu['id']; ?>" <?= $is_checked; ?> <?= ($stok <= 0) ? 'disabled' : 'required'; ?>>
                                    <img src="<?= e($sepatu['gambar']); ?>" alt="<?= e($sepatu['nama']); ?>">
                                    <div class="card-content" style="width: 100%;">
                                        <div style="font-size: 0.95rem; font-weight: 600;"><?= e($sepatu['nama']); ?></div>
                                        <div style="color: #2563eb; font-size: 0.85rem; margin-top: 2px;"><?= e(formatRupiah($sepatu['harga'])); ?></div>
                                        <div style="margin-top: 4px;">
                                            <?php if ($stok > 0): ?>
                                                <span class="badge-stok" style="font-size: 0.75rem;">Stok: <?= $stok; ?></span>
                                            <?php else: ?>
                                                <span class="badge-stok badge-habis" style="font-size: 0.75rem;">Habis</span>
                                            <?php endif; ?>
                                        </div>
                                        <div style="margin-top: 8px; display:flex; gap:0.35rem; justify-content:center; flex-wrap:wrap;">
                                            <a href="detail.php?id=<?= (int)$sepatu['id']; ?>" style="font-size:0.75rem; color:#1e293b; text-decoration:underline;">Detail</a>
                                        </div>
                                    </div>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="form-group" style="max-width: 300px;">
                    <label for="jumlah">Jumlah Pasang:</label>
                    <input type="number" id="jumlah" name="jumlah" min="1" value="1" required>
                </div>

                <button type="submit" class="btn">+ Tambah ke Keranjang</button>
            </form>

            <hr style="border: 0; border-top: 1px solid #e2e8f0; margin: 2rem 0;">

            <h3>Keranjang Belanja Anda</h3>
            <?php if (!empty($_SESSION['cart'])): ?>
                <div style="overflow-x: auto; margin-top: 1rem;">
                    <table style="width: 100%; border-collapse: collapse; margin-bottom: 1.5rem;">
                        <thead>
                            <tr style="background: #f1f5f9; text-align: left;">
                                <th style="padding: 0.75rem; border-bottom: 2px solid #cbd5e1;">Produk</th>
                                <th style="padding: 0.75rem; border-bottom: 2px solid #cbd5e1;">Harga Satuan</th>
                                <th style="padding: 0.75rem; border-bottom: 2px solid #cbd5e1; text-align: center;">Jumlah</th>
                                <th style="padding: 0.75rem; border-bottom: 2px solid #cbd5e1;">Subtotal</th>
                                <th style="padding: 0.75rem; border-bottom: 2px solid #cbd5e1; text-align: center;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $total_sementara = 0;
                            foreach ($_SESSION['cart'] as $id => $qty):
                                $item = getSepatuById($pdo, (int)$id);
                                if (!$item) continue;
                                $qty = (int)$qty;
                                $sub = hitungSubtotal($item['harga'], $qty);
                                $total_sementara += $sub;
                            ?>
                                <tr>
                                    <td style="padding: 0.75rem; border-bottom: 1px solid #e2e8f0; display: flex; align-items: center; gap: 0.75rem;">
                                        <img src="<?= e($item['gambar']); ?>" alt="" style="width: 50px; height: 40px; object-fit: cover; border-radius: 4px;">
                                        <strong><?= e($item['nama']); ?></strong>
                                    </td>
                                    <td style="padding: 0.75rem; border-bottom: 1px solid #e2e8f0;"><?= e(formatRupiah($item['harga'])); ?></td>
                                    <td style="padding: 0.75rem; border-bottom: 1px solid #e2e8f0; text-align: center; font-weight: bold;">
                                        <?= $qty; ?> pasang
                                    </td>
                                    <td style="padding: 0.75rem; border-bottom: 1px solid #e2e8f0; font-weight: 600; color: #2563eb;"><?= e(formatRupiah($sub)); ?></td>
                                    <td style="padding: 0.75rem; border-bottom: 1px solid #e2e8f0; text-align: center;">
                                        <div style="display: flex; gap: 0.4rem; justify-content: center; align-items: center;">
                                            <form action="katalog.php" method="POST" style="display:inline;">
                                                <input type="hidden" name="aksi" value="kurangi_qty">
                                                <input type="hidden" name="sepatu_id" value="<?= (int)$id; ?>">
                                                <button type="submit" title="Kurangi 1" style="background: #e2e8f0; color: #1e293b; border: 1px solid #cbd5e1; padding: 0.3rem 0.6rem; border-radius: 4px; cursor: pointer; font-weight: bold;">-</button>
                                            </form>
                                            <form action="katalog.php" method="POST" style="display:inline;">
                                                <input type="hidden" name="aksi" value="tambah_qty">
                                                <input type="hidden" name="sepatu_id" value="<?= (int)$id; ?>">
                                                <button type="submit" title="Tambah 1" style="background: #e2e8f0; color: #1e293b; border: 1px solid #cbd5e1; padding: 0.3rem 0.6rem; border-radius: 4px; cursor: pointer; font-weight: bold;">+</button>
                                            </form>
                                            <form action="katalog.php" method="POST" style="display:inline;">
                                                <input type="hidden" name="aksi" value="hapus_item">
                                                <input type="hidden" name="sepatu_id" value="<?= (int)$id; ?>">
                                                <button type="submit" style="background: #fee2e2; color: #991b1b; border: 1px solid #f87171; padding: 0.3rem 0.6rem; border-radius: 4px; cursor: pointer; font-size: 0.8rem;">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php $estimasi = hitungTotalBayar($total_sementara, 10); ?>
                            <tr style="background: #f8fafc;">
                                <td colspan="3" style="padding: 0.6rem 0.75rem; text-align: right;">Subtotal:</td>
                                <td colspan="2" style="padding: 0.6rem 0.75rem; font-weight: 600;"><?= e(formatRupiah($estimasi['subtotal'])); ?></td>
                            </tr>
                            <tr style="background: #f8fafc;">
                                <td colspan="3" style="padding: 0.6rem 0.75rem; text-align: right;">PPN (10%):</td>
                                <td colspan="2" style="padding: 0.6rem 0.75rem;"><?= e(formatRupiah($estimasi['pajak'])); ?></td>
                            </tr>
                            <tr style="background: #f1f5f9; font-weight: bold;">
                                <td colspan="3" style="padding: 0.75rem; text-align: right;">Total Bayar:</td>
                                <td colspan="2" style="padding: 0.75rem; color: #2563eb; font-size: 1.1rem;"><?= e(formatRupiah($estimasi['total'])); ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <form action="katalog.php" method="POST" style="background: #f8fafc; padding: 1.5rem; border-radius: 8px; border: 1px solid #cbd5e1;">
                    <input type="hidden" name="aksi" value="checkout_semua">
                    <h3>3. Konfirmasi Pesanan &amp; Pembayaran</h3>
                    <div class="form-group" style="margin-top: 1rem;">
                        <label for="nama_pemesan">Nama Pemesan:</label>
                        <input type="text" id="nama_pemesan" name="nama_pemesan" required placeholder="Masukkan nama lengkap Anda">
                    </div>
                    <button type="submit" class="btn" style="background: #16a34a;">Proses Checkout Semua Produk</button>
                </form>
            <?php else: ?>
                <p style="color: #64748b; font-style: italic; margin-top: 0.5rem;">Keranjang belanja Anda masih kosong.</p>
            <?php endif; ?>

            <?php if ($checkout_receipt): ?>
                <div class="nota">
                    <h3 style="color: #16a34a;">✔ Checkout Berhasil!</h3>
                    <p style="margin-top: 0.5rem; color: #475569;">Terima kasih, <strong><?= e($checkout_receipt['nama_pemesan']); ?></strong>. Pesanan Anda telah diproses dan stok di database telah diperbarui.</p>

                    <table style="margin-top: 1rem;">
                        <thead>
                            <tr style="border-bottom: 2px solid #94a3b8;">
                                <th style="text-align: left; padding: 0.4rem;">Produk</th>
                                <th style="text-align: center; padding: 0.4rem;">Jumlah</th>
                                <th style="text-align: right; padding: 0.4rem;">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($checkout_receipt['items'] as $item): ?>
                                <tr>
                                    <td style="padding: 0.4rem;"><?= e($item['nama']); ?> <br><small style="color: #64748b;"><?= e(formatRupiah($item['harga_satuan'])); ?></small></td>
                                    <td style="text-align: center; padding: 0.4rem;"><?= (int)$item['jumlah']; ?> pasang</td>
                                    <td style="text-align: right; padding: 0.4rem;"><?= e(formatRupiah($item['subtotal'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <tr>
                                <td colspan="2" style="padding-top: 0.75rem;">Subtotal Keseluruhan</td>
                                <td style="text-align: right; padding-top: 0.75rem;"><?= e(formatRupiah($checkout_receipt['subtotal'])); ?></td>
                            </tr>
                            <tr>
                                <td colspan="2">PPN (10%)</td>
                                <td style="text-align: right;"><?= e(formatRupiah($checkout_receipt['pajak'])); ?></td>
                            </tr>
                            <tr class="total-row">
                                <td colspan="2">Total Bayar</td>
                                <td style="text-align: right; color: #2563eb;"><?= e(formatRupiah($checkout_receipt['total'])); ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <?php if (empty($sepatu_list)): ?>
                <p style="color:#64748b; font-style:italic;">Tidak ada sepatu yang cocok dengan filter.</p>
            <?php else: ?>
                <div class="grid">
                    <?php foreach ($sepatu_list as $sepatu): ?>
                        <div class="card">
                            <img src="<?= e($sepatu['gambar']); ?>" alt="<?= e($sepatu['nama']); ?>">
                            <div class="card-body">
                                <div>
                                    <small style="color:#64748b;"><?= e($sepatu['kategori']); ?></small>
                                    <h3><?= e($sepatu['nama']); ?></h3>
                                    <p style="font-size:0.9rem; color:#475569; margin:0.5rem 0;"><?= e($sepatu['deskripsi']); ?></p>
                                    <?php if ((int)$sepatu['stok'] > 0): ?>
                                        <span class="badge-stok">Stok: <?= e($sepatu['stok']); ?> pasang</span>
                                    <?php else: ?>
                                        <span class="badge-stok badge-habis">Stok Habis</span>
                                    <?php endif; ?>
                                </div>
                                <div style="margin-top:1rem;">
                                    <div class="price"><?= e(formatRupiah($sepatu['harga'])); ?></div>
                                    <div style="display:flex; gap:0.4rem; margin-top:0.5rem; flex-wrap:wrap;">
                                        <a href="detail.php?id=<?= (int)$sepatu['id']; ?>" class="btn" style="flex:1; background:#475569; text-decoration:none; text-align:center;">Detail</a>
                                        <a href="edit.php?id=<?= (int)$sepatu['id']; ?>" class="btn" style="flex:1; background:#d97706; text-decoration:none; text-align:center;">Edit</a>
                                        <a href="hapus.php?id=<?= (int)$sepatu['id']; ?>" class="btn" style="flex:1; background:#dc2626; text-decoration:none; text-align:center;">Hapus</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

</body>
</html>