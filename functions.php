<?php
function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function formatRupiah($angka): string {
    return "Rp " . number_format((float)$angka, 0, ',', '.');
}

function navActive(string $file): string {
    return basename($_SERVER['PHP_SELF'] ?? '') === $file ? ' class="active"' : '';
}

function getCartCount(): int {
    if (empty($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        return 0;
    }
    return array_sum(array_map('intval', $_SESSION['cart']));
}

function isAdmin(): bool {
    return !empty($_SESSION['admin_logged_in']) && ($_SESSION['role'] ?? '') === 'admin';
}

function requireAdmin(): void {
    if (!isAdmin()) {
        header('Location: auth.php?redirect=' . urlencode($_SERVER['REQUEST_URI'] ?? 'katalog.php'), true, 303);
        exit;
    }
}

function renderNav(int $cartCount): void {
    echo '<nav aria-label="Navigasi utama">';
    echo '<a href="index.php"' . navActive('index.php') . '>Beranda &amp; Profil</a>';
    echo '<a href="katalog.php"' . navActive('katalog.php') . '>Katalog &amp; Keranjang'
        . ($cartCount > 0 ? ' (' . (int)$cartCount . ')' : '') . '</a>';

    if (isAdmin()) {
        echo '<a href="tambah.php"' . navActive('tambah.php') . '>+ Tambah Data</a>';
        echo '<form action="auth.php?action=logout" method="POST" style="display:inline;">'
            . '<button type="submit" class="btn" style="padding:0.35rem 0.75rem;background:#dc2626;margin-left:1rem;">Logout</button>'
            . '</form>';
    } else {
        echo '<a href="auth.php"' . navActive('auth.php') . '>Login Admin</a>';
    }
    echo '</nav>';
}

function getKategoriList(PDO $pdo): array {
    $stmt = $pdo->query("SELECT id, nama FROM kategori ORDER BY nama ASC");
    return $stmt->fetchAll();
}

function uploadGambar(array $file, string $defaultPath, array &$errors): string {
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return $defaultPath;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Gagal mengunggah file gambar.';
        return $defaultPath;
    }
    if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
        $errors[] = 'Ukuran gambar maksimal 2 MB.';
        return $defaultPath;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    if (!isset($allowed[$mime])) {
        $errors[] = 'Format gambar harus JPG, PNG, atau WEBP.';
        return $defaultPath;
    }

    $uploadDir = __DIR__ . '/assets/uploads';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true)) {
        $errors[] = 'Folder upload tidak dapat dibuat.';
        return $defaultPath;
    }

    $filename = 'sepatu_' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
    $targetPath = $uploadDir . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        $errors[] = 'Gagal menyimpan file gambar ke server.';
        return $defaultPath;
    }

    return 'assets/uploads/' . $filename;
}

function getAllSepatu(PDO $pdo, string $q = '', int $kategoriId = 0): array {
    $sql = "SELECT
                item.id,
                item.kategori_id,
                item.nama,
                item.harga,
                item.stok,
                item.deskripsi,
                item.gambar,
                kategori.nama AS kategori
            FROM item
            INNER JOIN kategori ON item.kategori_id = kategori.id
            WHERE 1=1";
    $params = [];

    if ($q !== '') {
        $sql .= " AND item.nama LIKE :q";
        $params[':q'] = '%' . $q . '%';
    }

    if ($kategoriId > 0) {
        $sql .= " AND item.kategori_id = :kategori_id";
        $params[':kategori_id'] = $kategoriId;
    }

    $sql .= " ORDER BY item.nama ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function getSepatuById(PDO $pdo, int $id): ?array {
    $stmt = $pdo->prepare(
        "SELECT
            item.id,
            item.kategori_id,
            item.nama,
            item.harga,
            item.stok,
            item.deskripsi,
            item.gambar,
            kategori.nama AS kategori
         FROM item
         INNER JOIN kategori ON item.kategori_id = kategori.id
         WHERE item.id = :id
         LIMIT 1"
    );
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function hitungSubtotal($harga, $jumlah): int {
    return (int)$harga * (int)$jumlah;
}

function hitungTotalBayar($subtotal, $pajakPersen = 10): array {
    $pajak = $subtotal * ($pajakPersen / 100);
    return [
        'subtotal' => $subtotal,
        'pajak' => $pajak,
        'total' => $subtotal + $pajak,
    ];
}

function kurangiStok(PDO $pdo, int $id, int $jumlahBeli): bool {
    $stmt = $pdo->prepare(
        "UPDATE item SET stok = stok - :qty WHERE id = :id AND stok >= :qty_check"
    );
    $stmt->execute([
        ':qty' => $jumlahBeli,
        ':id' => $id,
        ':qty_check' => $jumlahBeli,
    ]);
    return $stmt->rowCount() > 0;
}