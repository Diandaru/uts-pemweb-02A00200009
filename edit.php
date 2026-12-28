<?php
session_start();
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/functions.php';
requireAdmin();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$sepatu = $id > 0 ? getSepatuById($pdo, $id) : null;

if (!$sepatu) {
    http_response_code(404);
    exit('Data sepatu tidak ditemukan.');
}

$errors = [];
$nama = $sepatu['nama'];
$harga = (string)$sepatu['harga'];
$stok = (string)$sepatu['stok'];
$kategoriId = (int)$sepatu['kategori_id'];
$deskripsi = $sepatu['deskripsi'];
$gambarLama = $sepatu['gambar'];
$kategoriList = getKategoriList($pdo);
$cartCount = getCartCount();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $harga = trim($_POST['harga'] ?? '');
    $stok = trim($_POST['stok'] ?? '0');
    $kategoriId = (int)($_POST['kategori_id'] ?? 0);
    $deskripsi = trim($_POST['deskripsi'] ?? '');

    if ($nama === '' || mb_strlen($nama) > 100) {
        $errors[] = 'Nama produk wajib diisi (maksimal 100 karakter).';
    }
    if (!ctype_digit($harga) || (int)$harga <= 0) {
        $errors[] = 'Harga harus berupa angka bulat lebih dari 0.';
    }
    if (!ctype_digit($stok)) {
        $errors[] = 'Stok harus berupa angka bulat minimal 0.';
    }
    if ($kategoriId <= 0) {
        $errors[] = 'Kategori wajib dipilih.';
    }
    if ($deskripsi === '') {
        $errors[] = 'Deskripsi wajib diisi.';
    }

    $gambarBaru = uploadGambar($_FILES['gambar'] ?? [], $gambarLama, $errors);

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            "UPDATE item
             SET nama = :nama, harga = :harga, stok = :stok, kategori_id = :kategori_id, deskripsi = :deskripsi, gambar = :gambar
             WHERE id = :id"
        );
        $stmt->execute([
            ':nama' => $nama,
            ':harga' => (int)$harga,
            ':stok' => (int)$stok,
            ':kategori_id' => $kategoriId,
            ':deskripsi' => $deskripsi,
            ':gambar' => $gambarBaru,
            ':id' => $id,
        ]);

        if ($gambarBaru !== $gambarLama && str_starts_with($gambarLama, 'assets/uploads/')) {
            $oldFile = __DIR__ . '/' . $gambarLama;
            if (is_file($oldFile)) {
                @unlink($oldFile);
            }
        }

        header("Location: detail.php?id={$id}&status=updated", true, 303);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Sepatu - Fision Ara Store</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header>
    <h1><a href="index.php" style="color:inherit;text-decoration:none;">Fision Ara Store</a></h1>
    <?php renderNav($cartCount); ?>
</header>

<div class="container">
    <div class="checkout-box">
        <h2>Edit Data Sepatu #<?= (int)$id; ?></h2>
        <?php if (!empty($errors)): ?>
            <div class="error-msg">
                <ul style="margin-left:1.2rem;">
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form action="edit.php?id=<?= (int)$id; ?>" method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label for="nama">Nama Sepatu</label>
                <input type="text" id="nama" name="nama" value="<?= e($nama); ?>" maxlength="100" required>
            </div>
            <div class="form-group">
                <label for="harga">Harga (Rp)</label>
                <input type="number" id="harga" name="harga" value="<?= e($harga); ?>" min="1" required>
            </div>
            <div class="form-group">
                <label for="stok">Stok</label>
                <input type="number" id="stok" name="stok" value="<?= e($stok); ?>" min="0" required>
            </div>
            <div class="form-group">
                <label for="kategori_id">Kategori</label>
                <select id="kategori_id" name="kategori_id" required>
                    <?php foreach ($kategoriList as $kat): ?>
                        <option value="<?= (int)$kat['id']; ?>" <?= $kategoriId === (int)$kat['id'] ? 'selected' : ''; ?>>
                            <?= e($kat['nama']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Foto Saat Ini</label>
                <img src="<?= e($gambarLama); ?>" alt="<?= e($nama); ?>" style="width:140px;height:100px;object-fit:cover;border-radius:6px;display:block;margin-bottom:0.5rem;">
                <label for="gambar">Ganti Foto (dari perangkat, kosongkan jika tidak diubah)</label>
                <input type="file" id="gambar" name="gambar" accept="image/jpeg,image/png,image/webp">
            </div>
            <div class="form-group">
                <label for="deskripsi">Deskripsi</label>
                <textarea id="deskripsi" name="deskripsi" rows="4" style="width:100%;padding:0.6rem;border:1px solid #cbd5e1;border-radius:4px;" required><?= e($deskripsi); ?></textarea>
            </div>
            <button type="submit" class="btn" style="background:#d97706;">Simpan Perubahan</button>
            <a href="detail.php?id=<?= (int)$id; ?>" class="btn" style="background:#64748b;text-decoration:none;margin-left:0.5rem;">Batal</a>
        </form>
    </div>
</div>

</body>
</html>