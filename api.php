<?php
// Matikan output error PHP ke response (supaya JSON tidak rusak)
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Mulai session sebelum apapun
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

require_once 'config.php';

//reset master key minimal 12 karakter
define('EMERGENCY_MASTER_KEY', '123');

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

$action = $_REQUEST['action'] ?? '';

switch ($action) {
    // ── Auth ──────────────────────────────────────────
    case 'login':          handleLogin();         break;
    case 'logout':         handleLogout();        break;
    case 'checkAdmin':     checkAdmin();          break;
    case 'getAdmins':      getAdmins();           break;
    case 'resetPassword':  handleResetPassword(); break;

    // ── Produk ────────────────────────────────────────
    case 'getProducts':   getProducts();        break;
    case 'addProduct':    addProduct();         break;
    case 'updateProduct': updateProduct();      break;
    case 'deleteProduct': deleteProduct();      break;
    case 'setStock':      setStock();           break;
    case 'reduceStock':   reduceStock();        break;

    // ── Promo ─────────────────────────────────────────
    case 'getPromos':         getPromos();          break;
    case 'getActivePromo':    getActivePromo();     break;
    case 'getPromoById':      getPromoById();       break;
    case 'addPromo':          addPromo();           break;
    case 'updatePromo':       updatePromo();        break;
    case 'deletePromo':       deletePromo();        break;
    case 'validatePromoCode': validatePromoCode();  break;

    // ── Pengaturan ────────────────────────────────────
    case 'getSettings':     getSettings();       break;
    case 'saveSetting':     saveSetting();       break;
    case 'deleteQrisImage': deleteQrisImage();   break;
    case 'deleteLogoImage': deleteLogoImage();   break;

    // ── Hero Slides & About ───────────────────────────
    case 'getSlides':        getSlides();          break;
    case 'saveSlide':        saveSlide();          break;
    case 'deleteSlide':      deleteSlide();        break;
    case 'getFibMarketing':  getFibMarketing();    break;
    case 'saveFibMarketing': saveFibMarketing_();  break;
    case 'reorderSlides': reorderSlides();      break;

    // ── Pesanan ───────────────────────────────────────
    case 'savePesanan':       savePesanan();        break;
    case 'getPesanan':        getPesanan();         break;
    case 'konfirmasiPesanan': konfirmasiPesanan();  break;
    case 'tolakPesanan':      tolakPesanan();       break;
    case 'deletePesanan':     deletePesanan();      break;
    case 'getPollData':       getPollData();        break;
    case 'runMigration':      runMigration();       break;

    default:
        jsonResponse(false, 'Aksi tidak valid: ' . htmlspecialchars($action));
}

/* ═══════════════════════════════════════════════════════
   AUTH
   ═══════════════════════════════════════════════════════ */
function checkAdmin(): void {
    if (!empty($_SESSION['admin_id'])) {
        jsonResponse(true, 'Admin aktif', [
            'admin' => ['id' => $_SESSION['admin_id'], 'username' => $_SESSION['admin_username']]
        ]);
    }
    jsonResponse(false, 'Belum login');
}

function handleLogin(): void {
    $conn     = connectDatabase();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$username || !$password) jsonResponse(false, 'Username dan password wajib diisi');

    $stmt = $conn->prepare('SELECT id, username, password FROM admin WHERE username = ? LIMIT 1');
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close(); $conn->close();

    if (!$row) { jsonResponse(false, 'Username tidak ditemukan'); }

    // Dukung plain-text (lama) dan password_hash (baru)
    $valid = (password_verify($password, $row['password']) || $password === $row['password']);
    if (!$valid) jsonResponse(false, 'Password salah');

    $_SESSION['admin_id']       = $row['id'];
    $_SESSION['admin_username'] = $row['username'];
    jsonResponse(true, 'Login berhasil', [
        'admin' => ['id' => $row['id'], 'username' => $row['username']]
    ]);
}

function handleLogout(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    jsonResponse(true, 'Logout berhasil');
}

function getAdmins(): void {
    $master = trim($_POST['master_password'] ?? '');
    if (!$master) jsonResponse(false, 'Master password wajib diisi');

    $conn = connectDatabase();
    $res  = $conn->query("SELECT setting_value FROM pengaturan WHERE setting_key='master_password' LIMIT 1");
    $row  = $res ? $res->fetch_assoc() : null;
    $storedMaster = $row ? $row['setting_value'] : 'master123';

    if ($master !== $storedMaster && $master !== EMERGENCY_MASTER_KEY) {
        $conn->close();
        jsonResponse(false, 'Master password salah');
    }

    $result = $conn->query('SELECT id, username FROM admin ORDER BY id ASC');
    $admins = [];
    while ($r = $result->fetch_assoc()) {
        $admins[] = ['id' => (int)$r['id'], 'username' => $r['username']];
    }
    $conn->close();
    jsonResponse(true, 'OK', ['admins' => $admins]);
}

function handleResetPassword(): void {
    $master     = trim($_POST['master_password'] ?? '');
    $adminId    = (int)($_POST['admin_id'] ?? 0);
    $newUsername = trim($_POST['new_username'] ?? '');
    $newPw      = $_POST['new_password'] ?? '';
    $confirmPw  = $_POST['confirm_password'] ?? '';

    if (!$master || !$adminId)                 jsonResponse(false, 'Data tidak lengkap');
    if (!$newUsername && !$newPw)              jsonResponse(false, 'Isi username baru dan/atau password baru');
    if ($newUsername && !preg_match('/^[a-zA-Z0-9_]{3,}$/', $newUsername)) {
        jsonResponse(false, 'Username minimal 3 karakter, hanya huruf/angka/underscore');
    }
    if ($newPw) {
        if (strlen($newPw) < 6)      jsonResponse(false, 'Password minimal 6 karakter');
        if ($newPw !== $confirmPw)   jsonResponse(false, 'Konfirmasi password tidak cocok');
    }

    $conn = connectDatabase();
    $res  = $conn->query("SELECT setting_value FROM pengaturan WHERE setting_key='master_password' LIMIT 1");
    $row  = $res ? $res->fetch_assoc() : null;
    $storedMaster = $row ? $row['setting_value'] : 'master123';

    if ($master !== $storedMaster && $master !== EMERGENCY_MASTER_KEY) {
        $conn->close();
        jsonResponse(false, 'Master password salah');
    }

    $chk = $conn->prepare('SELECT id FROM admin WHERE id=? LIMIT 1');
    $chk->bind_param('i', $adminId);
    $chk->execute();
    $found = $chk->get_result()->fetch_assoc();
    $chk->close();
    if (!$found) { $conn->close(); jsonResponse(false, 'Akun admin tidak ditemukan'); }

    if ($newUsername) {
        $dupe = $conn->prepare('SELECT id FROM admin WHERE username=? AND id<>? LIMIT 1');
        $dupe->bind_param('si', $newUsername, $adminId);
        $dupe->execute();
        if ($dupe->get_result()->fetch_assoc()) {
            $dupe->close(); $conn->close();
            jsonResponse(false, "Username \"$newUsername\" sudah digunakan");
        }
        $dupe->close();
    }

    $changed = [];
    if ($newUsername) {
        $stmt = $conn->prepare('UPDATE admin SET username=? WHERE id=?');
        $stmt->bind_param('si', $newUsername, $adminId);
        $ok = $stmt->execute();
        $stmt->close();
        if (!$ok) { $conn->close(); jsonResponse(false, 'Gagal mengubah username'); }
        $changed[] = 'Username';
    }
    if ($newPw) {
        $hashed = password_hash($newPw, PASSWORD_DEFAULT);
        $stmt   = $conn->prepare('UPDATE admin SET password=? WHERE id=?');
        $stmt->bind_param('si', $hashed, $adminId);
        $ok = $stmt->execute();
        $stmt->close();
        if (!$ok) { $conn->close(); jsonResponse(false, 'Gagal mengubah password'); }
        $changed[] = 'Password';
    }
    $conn->close();

    jsonResponse(true, implode(' & ', $changed) . ' berhasil diperbarui');
}

/* ═══════════════════════════════════════════════════════
   PRODUK
   ═══════════════════════════════════════════════════════ */
function getProducts(): void {
    $conn   = connectDatabase();
    // Pastikan kolom stok ada
    ensureStockColumn($conn);
    $result = $conn->query('SELECT * FROM produk ORDER BY created_at DESC');
    $rows   = [];

    while ($r = $result->fetch_assoc()) {
        $img = $r['gambar'] ?? '';
        if ($img && !filter_var($img, FILTER_VALIDATE_URL)) {
            $img = file_exists('uploads/' . $img) ? 'uploads/' . $img
                 : 'https://images.unsplash.com/photo-1546069901-ba9599a7e63c?auto=format&fit=crop&w=500&q=80';
        } elseif (!$img) {
            $img = 'https://images.unsplash.com/photo-1546069901-ba9599a7e63c?auto=format&fit=crop&w=500&q=80';
        }
        $stok = isset($r['stok']) ? (int)$r['stok'] : -1;
        $rows[] = [
            'id'          => (int)$r['id'],
            'name'        => $r['nama'],
            'description' => $r['deskripsi'],
            'price'       => (float)$r['harga'],
            'image'       => $img,
            'stock'       => $stok,
        ];
    }
    $conn->close();
    jsonResponse(true, '', ['products' => $rows]);
}

function ensureStockColumn($conn): void {
    $res = $conn->query("SHOW COLUMNS FROM produk LIKE 'stok'");
    if ($res->num_rows === 0) {
        $conn->query("ALTER TABLE produk ADD COLUMN stok INT NOT NULL DEFAULT -1 COMMENT '-1=tidak diatur'");
    }
    // Pastikan kolom updated_at ada agar polling bisa deteksi perubahan
    $res2 = $conn->query("SHOW COLUMNS FROM produk LIKE 'updated_at'");
    if ($res2->num_rows === 0) {
        $conn->query("ALTER TABLE produk ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");
        // Set semua baris ke waktu sekarang
        $conn->query("UPDATE produk SET updated_at=NOW()");
    }
}

function requireAdmin(): void {
    if (empty($_SESSION['admin_id'])) jsonResponse(false, 'Anda harus login sebagai admin');
}

function addProduct(): void {
    requireAdmin();
    $conn  = connectDatabase();
    ensureStockColumn($conn);
    $err   = validateInput($_POST, ['productName','productPrice','productDescription']);
    if ($err) jsonResponse(false, $err);

    $name  = sanitizeInput($conn, $_POST['productName']);
    $price = (float)$_POST['productPrice'];
    $desc  = sanitizeInput($conn, $_POST['productDescription']);
    $stok  = isset($_POST['productStock']) ? (int)$_POST['productStock'] : -1;
    if ($price <= 0) jsonResponse(false, 'Harga harus lebih dari 0');

    $imgFile = 'default_product.jpg';
    if (!empty($_FILES['productImage']['name'])) {
        $up = uploadFile($_FILES['productImage']);
        if (!$up['success']) jsonResponse(false, $up['message']);
        $imgFile = $up['filename'];
    }

    $stmt = $conn->prepare('INSERT INTO produk (nama, deskripsi, harga, gambar, stok) VALUES (?,?,?,?,?)');
    $stmt->bind_param('ssdsi', $name, $desc, $price, $imgFile, $stok);
    $ok   = $stmt->execute();
    $id   = $conn->insert_id;
    $stmt->close(); $conn->close();

    $ok ? jsonResponse(true, 'Produk ditambahkan', ['productId' => $id])
        : jsonResponse(false, 'Gagal menambahkan produk');
}

function updateProduct(): void {
    requireAdmin();
    $conn = connectDatabase();
    ensureStockColumn($conn);
    $err  = validateInput($_POST, ['productId','productName','productPrice','productDescription']);
    if ($err) jsonResponse(false, $err);

    $pid   = (int)$_POST['productId'];
    $name  = sanitizeInput($conn, $_POST['productName']);
    $price = (float)$_POST['productPrice'];
    $desc  = sanitizeInput($conn, $_POST['productDescription']);
    $stok  = isset($_POST['productStock']) ? (int)$_POST['productStock'] : -1;
    if ($price <= 0) jsonResponse(false, 'Harga harus lebih dari 0');

    // Gambar lama
    $chk = $conn->prepare('SELECT gambar FROM produk WHERE id=?');
    $chk->bind_param('i', $pid);
    $chk->execute();
    $cur = $chk->get_result()->fetch_assoc();
    $chk->close();
    if (!$cur) jsonResponse(false, 'Produk tidak ditemukan');

    $imgFile = $cur['gambar'];
    if (!empty($_FILES['productImage']['name'])) {
        $up = uploadFile($_FILES['productImage']);
        if (!$up['success']) jsonResponse(false, $up['message']);
        if ($imgFile !== 'default_product.jpg' && file_exists('uploads/' . $imgFile)) unlink('uploads/' . $imgFile);
        $imgFile = $up['filename'];
    }

    $stmt = $conn->prepare('UPDATE produk SET nama=?, deskripsi=?, harga=?, gambar=?, stok=? WHERE id=?');
    $stmt->bind_param('ssdsii', $name, $desc, $price, $imgFile, $stok, $pid);
    $ok   = $stmt->execute();
    $stmt->close(); $conn->close();

    $ok ? jsonResponse(true, 'Produk diperbarui') : jsonResponse(false, 'Gagal memperbarui');
}

function deleteProduct(): void {
    requireAdmin();
    $conn = connectDatabase();
    $pid  = (int)($_POST['productId'] ?? 0);
    if (!$pid) jsonResponse(false, 'ID tidak valid');

    $stmt = $conn->prepare('SELECT gambar FROM produk WHERE id=?');
    $stmt->bind_param('i', $pid);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$row) jsonResponse(false, 'Produk tidak ditemukan');

    if ($row['gambar'] !== 'default_product.jpg' && file_exists('uploads/' . $row['gambar'])) {
        unlink('uploads/' . $row['gambar']);
    }

    $del = $conn->prepare('DELETE FROM produk WHERE id=?');
    $del->bind_param('i', $pid);
    $ok  = $del->execute();
    $del->close(); $conn->close();

    $ok ? jsonResponse(true, 'Produk dihapus') : jsonResponse(false, 'Gagal menghapus');
}

function setStock(): void {
    requireAdmin();
    $conn  = connectDatabase();
    ensureStockColumn($conn);
    $pid   = (int)($_POST['productId'] ?? 0);
    $stock = (int)($_POST['stock'] ?? 0);
    if (!$pid) jsonResponse(false, 'ID produk tidak valid');

    $stmt = $conn->prepare('UPDATE produk SET stok=? WHERE id=?');
    $stmt->bind_param('ii', $stock, $pid);
    $ok = $stmt->execute();
    $stmt->close(); $conn->close();

    $ok ? jsonResponse(true, 'Stok berhasil diperbarui', ['stock' => $stock])
        : jsonResponse(false, 'Gagal memperbarui stok');
}

function reduceStock(): void {
    requireAdmin();
    $conn  = connectDatabase();
    ensureStockColumn($conn);
    $pid   = (int)($_POST['productId'] ?? 0);
    $qty   = (int)($_POST['qty'] ?? 1);
    if (!$pid) jsonResponse(false, 'ID produk tidak valid');
    if ($qty <= 0) jsonResponse(false, 'Jumlah tidak valid');

    // Ambil stok saat ini
    $chk = $conn->prepare('SELECT stok FROM produk WHERE id=?');
    $chk->bind_param('i', $pid);
    $chk->execute();
    $row = $chk->get_result()->fetch_assoc();
    $chk->close();

    if (!$row) { $conn->close(); jsonResponse(false, 'Produk tidak ditemukan'); }

    $currentStock = (int)$row['stok'];
    if ($currentStock < 0) { $conn->close(); jsonResponse(true, 'Stok tidak dibatasi', ['stock' => -1]); }
    if ($currentStock < $qty) { $conn->close(); jsonResponse(false, 'Stok tidak mencukupi'); }

    $newStock = $currentStock - $qty;
    $upd = $conn->prepare('UPDATE produk SET stok=? WHERE id=?');
    $upd->bind_param('ii', $newStock, $pid);
    $ok = $upd->execute();
    $upd->close(); $conn->close();

    $ok ? jsonResponse(true, 'Stok berkurang', ['stock' => $newStock])
        : jsonResponse(false, 'Gagal mengurangi stok');
}

/* ═══════════════════════════════════════════════════════
   PROMO — MIGRASI KOLOM BARU
   ═══════════════════════════════════════════════════════ */

/**
 * Pastikan tabel promo memiliki kolom-kolom baru:
 * - persen_diskon_kode  INT (persentase diskon khusus kode promo)
 * - min_qty            INT (syarat minimum total item)
 * - min_variant        INT (syarat minimum varian berbeda)
 * - min_amount         INT (syarat minimum total belanja)
 */
function ensurePromoColumns(): void {
    $conn = connectDatabase();
    $existing = [];
    $res = $conn->query("SHOW COLUMNS FROM promo");
    while ($r = $res->fetch_assoc()) {
        $existing[] = $r['Field'];
    }
    $alter = [];
    if (!in_array('persen_diskon_kode', $existing)) {
        $alter[] = "ADD COLUMN persen_diskon_kode INT NOT NULL DEFAULT 0 AFTER persen_diskon";
    }
    if (!in_array('min_qty', $existing)) {
        $alter[] = "ADD COLUMN min_qty INT NOT NULL DEFAULT 0 AFTER disc_products";
    }
    if (!in_array('min_variant', $existing)) {
        $alter[] = "ADD COLUMN min_variant INT NOT NULL DEFAULT 0 AFTER min_qty";
    }
    if (!in_array('min_amount', $existing)) {
        $alter[] = "ADD COLUMN min_amount INT NOT NULL DEFAULT 0 AFTER min_variant";
    }
    if (!empty($alter)) {
        $conn->query("ALTER TABLE promo " . implode(', ', $alter));
    }
    $conn->close();
}

/* ═══════════════════════════════════════════════════════
   PROMO — FUNGSI UTAMA
   ═══════════════════════════════════════════════════════ */
function getPromos(): void {
    ensurePromoColumns();
    $conn   = connectDatabase();
    $result = $conn->query('SELECT * FROM promo ORDER BY created_at DESC');
    $rows   = [];
    while ($r = $result->fetch_assoc()) {
        $rows[] = promoRow($r);
    }
    $conn->close();
    jsonResponse(true, '', ['promos' => $rows]);
}

function getActivePromo(): void {
    ensurePromoColumns();
    $conn = connectDatabase();
    $sql  = "SELECT * FROM promo WHERE aktif=1
             AND (berlaku_hingga IS NULL OR berlaku_hingga > NOW())
             ORDER BY updated_at DESC LIMIT 1";
    $row  = $conn->query($sql)->fetch_assoc();
    $conn->close();

    $row ? jsonResponse(true, '', ['promo' => promoRow($row)])
         : jsonResponse(false, 'Tidak ada promo aktif');
}

function getPromoById(): void {
    ensurePromoColumns();
    $conn = connectDatabase();
    $id   = (int)($_GET['id'] ?? 0);
    $stmt = $conn->prepare('SELECT * FROM promo WHERE id=?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row  = $stmt->get_result()->fetch_assoc();
    $stmt->close(); $conn->close();

    $row ? jsonResponse(true, '', ['promo' => promoRow($row)])
         : jsonResponse(false, 'Promo tidak ditemukan');
}

function addPromo(): void {
    requireAdmin();
    ensurePromoColumns();
    $conn  = connectDatabase();
    $judul = sanitizeInput($conn, $_POST['judul'] ?? '');
    if (!$judul) jsonResponse(false, 'Judul promo wajib diisi');

    $label        = sanitizeInput($conn, $_POST['label'] ?? '');
    $persen       = (int)($_POST['persen_diskon'] ?? 0);
    $persenKode   = (int)($_POST['persen_diskon_kode'] ?? 0);
    $kode         = strtoupper(trim($_POST['kode_diskon'] ?? ''));
    $berlaku      = $_POST['berlaku_hingga'] ? $_POST['berlaku_hingga'] : null;
    $desk         = sanitizeInput($conn, $_POST['deskripsi'] ?? '');
    $deskP        = sanitizeInput($conn, $_POST['deskripsi_pendek'] ?? '');
    $aktif        = (int)($_POST['aktif'] ?? 1);
    $discScope    = sanitizeInput($conn, $_POST['disc_scope'] ?? 'all');
    $discProducts = sanitizeInput($conn, $_POST['disc_products'] ?? '');
    $minQty       = (int)($_POST['min_qty'] ?? 0);
    $minVariant   = (int)($_POST['min_variant'] ?? 0);
    $minAmount    = (int)($_POST['min_amount'] ?? 0);

    $gambar      = savePromoImage('promoGambar');
    $gambarStrip = savePromoImage('promoGambarStrip');

    $stmt = $conn->prepare(
        'INSERT INTO promo (judul,label,persen_diskon,persen_diskon_kode,kode_diskon,berlaku_hingga,
         deskripsi,deskripsi_pendek,aktif,gambar,gambar_strip,disc_scope,disc_products,
         min_qty,min_variant,min_amount)
         VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
    );
    $stmt->bind_param('ssiissssissssiii',
        $judul, $label, $persen, $persenKode, $kode, $berlaku,
        $desk, $deskP, $aktif, $gambar, $gambarStrip, $discScope, $discProducts,
        $minQty, $minVariant, $minAmount
    );
    $ok    = $stmt->execute();
    $newId = $conn->insert_id;
    $stmt->close(); $conn->close();

    $ok ? jsonResponse(true, 'Promo ditambahkan', ['promoId' => $newId])
        : jsonResponse(false, 'Gagal menyimpan promo');
}

function updatePromo(): void {
    requireAdmin();
    ensurePromoColumns();
    $conn  = connectDatabase();
    $pid   = (int)($_POST['promoId'] ?? 0);
    $judul = sanitizeInput($conn, $_POST['judul'] ?? '');
    if (!$pid || !$judul) jsonResponse(false, 'Data tidak lengkap');

    // Ambil gambar lama
    $cur = $conn->query("SELECT gambar, gambar_strip FROM promo WHERE id=$pid")->fetch_assoc();
    if (!$cur) jsonResponse(false, 'Promo tidak ditemukan');

    $label        = sanitizeInput($conn, $_POST['label'] ?? '');
    $persen       = (int)($_POST['persen_diskon'] ?? 0);
    $persenKode   = (int)($_POST['persen_diskon_kode'] ?? 0);
    $kode         = strtoupper(trim($_POST['kode_diskon'] ?? ''));
    $berlaku      = $_POST['berlaku_hingga'] ?: null;
    $desk         = sanitizeInput($conn, $_POST['deskripsi'] ?? '');
    $deskP        = sanitizeInput($conn, $_POST['deskripsi_pendek'] ?? '');
    $aktif        = (int)($_POST['aktif'] ?? 1);
    $discScope    = sanitizeInput($conn, $_POST['disc_scope'] ?? 'all');
    $discProducts = sanitizeInput($conn, $_POST['disc_products'] ?? '');
    $minQty       = (int)($_POST['min_qty'] ?? 0);
    $minVariant   = (int)($_POST['min_variant'] ?? 0);
    $minAmount    = (int)($_POST['min_amount'] ?? 0);

    $gambar      = savePromoImage('promoGambar',      $cur['gambar']);
    $gambarStrip = savePromoImage('promoGambarStrip', $cur['gambar_strip']);

    $stmt = $conn->prepare(
        'UPDATE promo SET
         judul=?, label=?, persen_diskon=?, persen_diskon_kode=?, kode_diskon=?,
         berlaku_hingga=?, deskripsi=?, deskripsi_pendek=?, aktif=?,
         gambar=?, gambar_strip=?, disc_scope=?, disc_products=?,
         min_qty=?, min_variant=?, min_amount=?, updated_at=NOW()
         WHERE id=?'
    );
    $stmt->bind_param('ssiissssissssiiii',
        $judul, $label, $persen, $persenKode, $kode, $berlaku,
        $desk, $deskP, $aktif, $gambar, $gambarStrip, $discScope, $discProducts,
        $minQty, $minVariant, $minAmount, $pid
    );
    $ok = $stmt->execute();
    $stmt->close(); $conn->close();

    $ok ? jsonResponse(true, 'Promo diperbarui') : jsonResponse(false, 'Gagal memperbarui');
}

function deletePromo(): void {
    requireAdmin();
    $conn = connectDatabase();
    $pid  = (int)($_POST['promoId'] ?? 0);
    if (!$pid) jsonResponse(false, 'ID tidak valid');

    $row = $conn->query("SELECT gambar,gambar_strip FROM promo WHERE id=$pid")->fetch_assoc();
    if (!$row) jsonResponse(false, 'Promo tidak ditemukan');

    foreach (['gambar','gambar_strip'] as $col) {
        $f = $row[$col] ?? '';
        if ($f && file_exists('uploads/' . $f)) unlink('uploads/' . $f);
    }

    $ok = $conn->query("DELETE FROM promo WHERE id=$pid");
    $conn->close();

    $ok ? jsonResponse(true, 'Promo dihapus') : jsonResponse(false, 'Gagal menghapus');
}

function validatePromoCode(): void {
    ensurePromoColumns();
    $conn = connectDatabase();
    $code = strtoupper(trim($_POST['code'] ?? ''));
    if (!$code) { $conn->close(); jsonResponse(false, 'Kode kosong'); }

    $stmt = $conn->prepare(
        "SELECT persen_diskon_kode, min_qty, min_variant, min_amount
         FROM promo
         WHERE UPPER(kode_diskon)=? AND aktif=1
         AND (berlaku_hingga IS NULL OR berlaku_hingga > NOW())
         LIMIT 1"
    );
    $stmt->bind_param('s', $code);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close(); $conn->close();

    if ($row) {
        jsonResponse(true, 'Kode valid', [
            'discount'    => (int)$row['persen_diskon_kode'],
            'min_qty'     => (int)$row['min_qty'],
            'min_variant' => (int)$row['min_variant'],
            'min_amount'  => (int)$row['min_amount'],
        ]);
    } else {
        jsonResponse(false, 'Kode promo tidak valid atau sudah kadaluarsa');
    }
}

/* ═══════════════════════════════════════════════════════
   PENGATURAN
   ═══════════════════════════════════════════════════════ */
function getSettings(): void {
    $conn = connectDatabase();
    $res  = $conn->query('SELECT setting_key, setting_value FROM pengaturan');
    $s    = [];
    while ($r = $res->fetch_assoc()) $s[$r['setting_key']] = $r['setting_value'];
    $conn->close();
    jsonResponse(true, '', ['settings' => $s]);
}

function saveSetting(): void {
    requireAdmin();
    $conn = connectDatabase();
    $map  = [
        // Identitas toko
        'wa_number'        => trim($_POST['wa_number']        ?? ''),
        'toko_nama'        => trim($_POST['toko_nama']        ?? ''),
        'tagline'          => trim($_POST['tagline']          ?? ''),
        // Kontak
        'phone'            => trim($_POST['phone']            ?? ''),
        'lokasi'           => trim($_POST['lokasi']           ?? ''),
        'email'            => trim($_POST['email']            ?? ''),
        // Media Sosial
        'facebook'         => trim($_POST['facebook']         ?? ''),
        'instagram'        => trim($_POST['instagram']        ?? ''),
        'tiktok'           => trim($_POST['tiktok']           ?? ''),
        // Beranda (Hero)
        'hero_title'       => trim($_POST['hero_title']       ?? ''),
        'hero_highlight'   => trim($_POST['hero_highlight']   ?? ''),
        'hero_subtitle'    => trim($_POST['hero_subtitle']    ?? ''),
        'hero_cta'         => trim($_POST['hero_cta']         ?? ''),
        // Tentang Kami
        'about_section_title' => trim($_POST['about_section_title'] ?? ''),
        'about_heading'    => trim($_POST['about_heading']    ?? ''),
        'about_para1'      => trim($_POST['about_para1']      ?? ''),
        'about_para2'      => trim($_POST['about_para2']      ?? ''),
        // Fitur unggulan
        'feat_icon1'       => trim($_POST['feat_icon1']       ?? ''),
        'feat_label1'      => trim($_POST['feat_label1']      ?? ''),
        'feat_icon2'       => trim($_POST['feat_icon2']       ?? ''),
        'feat_label2'      => trim($_POST['feat_label2']      ?? ''),
        'feat_icon3'       => trim($_POST['feat_icon3']       ?? ''),
        'feat_label3'      => trim($_POST['feat_label3']      ?? ''),
        // Katalog
        'katalog_title'    => trim($_POST['katalog_title']    ?? ''),
        'katalog_subtitle' => trim($_POST['katalog_subtitle'] ?? ''),
        // Ikon logo
        'logo_icon'        => trim($_POST['logo_icon']        ?? ''),
    ];

    // Upload Logo image jika ada file baru
    $logoImageResult = null;
    if (!empty($_FILES['logo_image']['name']) && $_FILES['logo_image']['error'] === UPLOAD_ERR_OK) {
        // Hapus logo lama dari disk
        $resOld = $conn->query("SELECT setting_value FROM pengaturan WHERE setting_key='logo_image' LIMIT 1");
        $rowOld = $resOld ? $resOld->fetch_assoc() : null;
        if ($rowOld && $rowOld['setting_value'] && file_exists('uploads/' . $rowOld['setting_value'])) {
            @unlink('uploads/' . $rowOld['setting_value']);
        }
        $up = uploadFile($_FILES['logo_image']);
        if ($up['success']) {
            $map['logo_image'] = $up['filename'];
            $logoImageResult   = $up['filename'];
        } else {
            $conn->close();
            jsonResponse(false, 'Gagal upload logo: ' . $up['message']);
        }
    }

    // Upload QRIS image jika ada file baru
    $qrisImageResult = null;
    if (!empty($_FILES['qris_image']['name']) && $_FILES['qris_image']['error'] === UPLOAD_ERR_OK) {
        // Hapus file QRIS lama dari disk sebelum simpan yang baru
        $resOldQris = $conn->query("SELECT setting_value FROM pengaturan WHERE setting_key='qris_image' LIMIT 1");
        $rowOldQris = $resOldQris ? $resOldQris->fetch_assoc() : null;
        if ($rowOldQris && $rowOldQris['setting_value']) {
            $oldQrisFile = $rowOldQris['setting_value'];
            if (!filter_var($oldQrisFile, FILTER_VALIDATE_URL) && file_exists('uploads/' . $oldQrisFile)) {
                @unlink('uploads/' . $oldQrisFile);
            }
        }
        $up = uploadFile($_FILES['qris_image']);
        if ($up['success']) {
            $map['qris_image'] = $up['filename'];
            $qrisImageResult   = $up['filename'];
        }
    }

    $stmt = $conn->prepare(
        'INSERT INTO pengaturan (setting_key,setting_value) VALUES (?,?)
         ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)'
    );
    // Field konten (teks halaman) — hanya simpan jika tidak kosong agar tidak hapus default
    $contentFields = ['hero_title','hero_highlight','hero_subtitle','hero_cta',
                      'about_section_title','about_heading','about_para1','about_para2',
                      'feat_label1','feat_label2','feat_label3',
                      'katalog_title','katalog_subtitle','toko_nama','tagline'];
    foreach ($map as $k => $v) {
        // Skip field konten yang kosong
        if (in_array($k, $contentFields) && $v === '') continue;
        $stmt->bind_param('ss', $k, $v);
        $stmt->execute();
    }

    // Tandai waktu update agar polling customer bisa deteksi perubahan
    $ts = date('Y-m-d H:i:s');
    $stmt->bind_param('ss', ...['_settings_updated', $ts]);
    $stmt->execute();

    $stmt->close(); $conn->close();

    $responseData = [];
    if ($logoImageResult !== null) $responseData['logo_image'] = $logoImageResult;
    if ($qrisImageResult  !== null) $responseData['qris_image']  = $qrisImageResult;

    jsonResponse(true, 'Pengaturan disimpan', $responseData);
}

function deleteQrisImage(): void {
    requireAdmin();
    $conn = connectDatabase();
    // Ambil nama file lama
    $res = $conn->query("SELECT setting_value FROM pengaturan WHERE setting_key='qris_image' LIMIT 1");
    $row = $res ? $res->fetch_assoc() : null;
    if ($row && $row['setting_value']) {
        $f = $row['setting_value'];
        if (!filter_var($f, FILTER_VALIDATE_URL) && file_exists('uploads/' . $f)) {
            @unlink('uploads/' . $f);
        }
    }
    // Hapus dari DB
    $conn->query("DELETE FROM pengaturan WHERE setting_key='qris_image'");
    // Update timestamp
    $ts = date('Y-m-d H:i:s');
    $conn->query("INSERT INTO pengaturan (setting_key,setting_value) VALUES ('_settings_updated','$ts') ON DUPLICATE KEY UPDATE setting_value='$ts'");
    $conn->close();
    jsonResponse(true, 'Foto QRIS berhasil dihapus');
}

function deleteLogoImage(): void {
    requireAdmin();
    $conn = connectDatabase();
    // Ambil nama file lama
    $res = $conn->query("SELECT setting_value FROM pengaturan WHERE setting_key='logo_image' LIMIT 1");
    $row = $res ? $res->fetch_assoc() : null;
    if ($row && $row['setting_value']) {
        $f = $row['setting_value'];
        if (!filter_var($f, FILTER_VALIDATE_URL) && file_exists('uploads/' . $f)) {
            @unlink('uploads/' . $f);
        }
    }
    // Hapus dari DB
    $conn->query("DELETE FROM pengaturan WHERE setting_key='logo_image'");
    // Update timestamp
    $ts = date('Y-m-d H:i:s');
    $conn->query("INSERT INTO pengaturan (setting_key,setting_value) VALUES ('_settings_updated','$ts') ON DUPLICATE KEY UPDATE setting_value='$ts'");
    $conn->close();
    jsonResponse(true, 'Foto logo berhasil dihapus');
}

/* ═══════════════════════════════════════════════════════
   HELPERS
   ═══════════════════════════════════════════════════════ */
function promoRow(array $r): array {
    $base = 'https://images.unsplash.com/photo-1546069901-ba9599a7e63c?auto=format&fit=crop&w=800&q=80';
    $img  = $r['gambar'] ?? '';
    $imgs = $r['gambar_strip'] ?? '';
    if ($img  && !filter_var($img,  FILTER_VALIDATE_URL)) $img  = 'uploads/' . $img;
    if ($imgs && !filter_var($imgs, FILTER_VALIDATE_URL)) $imgs = 'uploads/' . $imgs;
    return [
        'id'               => (int)$r['id'],
        'judul'            => $r['judul'],
        'label'            => $r['label'] ?? '',
        'persen_diskon'    => (int)$r['persen_diskon'],
        'persen_diskon_kode' => (int)($r['persen_diskon_kode'] ?? 0),
        'kode_diskon'      => $r['kode_diskon'] ?? '',
        'berlaku_hingga'   => $r['berlaku_hingga'] ?? null,
        'deskripsi'        => $r['deskripsi'] ?? '',
        'deskripsi_pendek' => $r['deskripsi_pendek'] ?? '',
        'aktif'            => (int)$r['aktif'],
        'gambar'           => $img  ?: $base,
        'gambar_strip'     => $imgs ?: $base,
        'disc_scope'       => $r['disc_scope'] ?? 'all',
        'disc_products'    => $r['disc_products'] ?? '',
        'min_qty'          => (int)($r['min_qty'] ?? 0),
        'min_variant'      => (int)($r['min_variant'] ?? 0),
        'min_amount'       => (int)($r['min_amount'] ?? 0),
    ];
}

function savePromoImage(string $field, string $existing = ''): string {
    if (!empty($_FILES[$field]['name']) && $_FILES[$field]['error'] === UPLOAD_ERR_OK) {
        $up = uploadFile($_FILES[$field]);
        if ($up['success']) {
            if ($existing && !filter_var($existing, FILTER_VALIDATE_URL) && file_exists('uploads/' . $existing)) {
                unlink('uploads/' . $existing);
            }
            return $up['filename'];
        }
    }
    return $existing;
}

/* ═══════════════════════════════════════════════════════
   HERO SLIDES & ABOUT IMAGE
   Disimpan di tabel `pengaturan` dengan key:
     hero_slides  → JSON array [{id, gambar, alt, urutan}]
     about_image  → filename atau URL
   ═══════════════════════════════════════════════════════ */
function getSlides(): void {
    $conn = connectDatabase();
    $res  = $conn->query("SELECT setting_value FROM pengaturan WHERE setting_key='hero_slides' LIMIT 1");
    $row  = $res ? $res->fetch_assoc() : null;
    $conn->close();

    $slides = [];
    if ($row && $row['setting_value']) {
        $slides = json_decode($row['setting_value'], true) ?: [];
    }
    // Tambah about_image
    $conn2 = connectDatabase();
    $res2  = $conn2->query("SELECT setting_value FROM pengaturan WHERE setting_key='about_image' LIMIT 1");
    $ab    = $res2 ? $res2->fetch_assoc() : null;
    $conn2->close();

    $aboutImg = $ab ? ($ab['setting_value'] ?? '') : '';
    if ($aboutImg && !filter_var($aboutImg, FILTER_VALIDATE_URL)) {
        $aboutImg = 'uploads/' . $aboutImg;
    }

    jsonResponse(true, '', ['slides' => $slides, 'about_image' => $aboutImg]);
}

function saveSlide(): void {
    requireAdmin();
    $conn = connectDatabase();

    // Ambil slides lama
    $res  = $conn->query("SELECT setting_value FROM pengaturan WHERE setting_key='hero_slides' LIMIT 1");
    $row  = $res ? $res->fetch_assoc() : null;
    $slides = ($row && $row['setting_value']) ? (json_decode($row['setting_value'], true) ?: []) : [];

    $slideId  = trim($_POST['slide_id'] ?? '');
    $altText  = sanitizeInput($conn, $_POST['alt_text'] ?? 'Hero Image');
    $isAbout  = ($_POST['is_about'] ?? '0') === '1';

    // Upload gambar
    $imgFile = '';
    if (!empty($_FILES['slide_image']['name']) && $_FILES['slide_image']['error'] === UPLOAD_ERR_OK) {
        $up = uploadFile($_FILES['slide_image']);
        if ($up['success']) $imgFile = 'uploads/' . $up['filename'];
    }
    if (!$imgFile) $imgFile = trim($_POST['slide_url'] ?? '');

    if ($isAbout) {
        // Simpan foto tentang kami
        $val = $imgFile;
        if ($val && !filter_var($val, FILTER_VALIDATE_URL)) {
            // sudah berupa 'uploads/xxx', simpan hanya filename
            $val = basename($val);
        }
        $stmt = $conn->prepare(
            "INSERT INTO pengaturan (setting_key,setting_value) VALUES ('about_image',?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)"
        );
        $stmt->bind_param('s', $val);
        $stmt->execute();
        $stmt->close();
        // Tandai timestamp agar polling deteksi perubahan
        $ts = date('Y-m-d H:i:s');
        $conn->query("INSERT INTO pengaturan (setting_key,setting_value) VALUES ('_slides_updated','$ts') ON DUPLICATE KEY UPDATE setting_value='$ts'");
        $conn->close();
        jsonResponse(true, 'Foto Tentang Kami disimpan');
    }

    if (!$imgFile) {
        $conn->close();
        jsonResponse(false, 'Pilih gambar terlebih dahulu');
    }

    if ($slideId) {
        // Update slide yang ada
        foreach ($slides as &$s) {
            if ($s['id'] === $slideId) {
                if ($imgFile) $s['gambar'] = $imgFile;
                $s['alt'] = $altText;
                break;
            }
        }
        unset($s);
    } else {
        // Tambah slide baru
        $newId   = uniqid('slide_');
        $urutan  = count($slides) + 1;
        $slides[] = ['id' => $newId, 'gambar' => $imgFile, 'alt' => $altText, 'urutan' => $urutan];
    }

    $json = json_encode(array_values($slides));
    $stmt = $conn->prepare(
        "INSERT INTO pengaturan (setting_key,setting_value) VALUES ('hero_slides',?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)"
    );
    $stmt->bind_param('s', $json);
    $ok = $stmt->execute();
    $stmt->close();
    // Tandai timestamp agar polling deteksi perubahan slideshow
    if ($ok) {
        $ts = date('Y-m-d H:i:s');
        $conn->query("INSERT INTO pengaturan (setting_key,setting_value) VALUES ('_slides_updated','$ts') ON DUPLICATE KEY UPDATE setting_value='$ts'");
    }
    $conn->close();

    $ok ? jsonResponse(true, 'Slide disimpan', ['slides' => $slides])
        : jsonResponse(false, 'Gagal menyimpan slide');
}

function deleteSlide(): void {
    requireAdmin();
    $conn    = connectDatabase();
    $slideId = trim($_POST['slide_id'] ?? '');
    if (!$slideId) { $conn->close(); jsonResponse(false, 'ID slide tidak valid'); }

    $res    = $conn->query("SELECT setting_value FROM pengaturan WHERE setting_key='hero_slides' LIMIT 1");
    $row    = $res ? $res->fetch_assoc() : null;
    $slides = ($row && $row['setting_value']) ? (json_decode($row['setting_value'], true) ?: []) : [];

    // Hapus file lokal jika ada
    foreach ($slides as $s) {
        if ($s['id'] === $slideId) {
            $f = $s['gambar'] ?? '';
            if ($f && !filter_var($f, FILTER_VALIDATE_URL) && file_exists($f)) unlink($f);
            break;
        }
    }
    $slides = array_values(array_filter($slides, fn($s) => $s['id'] !== $slideId));

    // Re-numbering urutan
    foreach ($slides as $i => &$s) $s['urutan'] = $i + 1;
    unset($s);

    $json = json_encode($slides);
    $stmt = $conn->prepare(
        "INSERT INTO pengaturan (setting_key,setting_value) VALUES ('hero_slides',?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)"
    );
    $stmt->bind_param('s', $json);
    $ok = $stmt->execute();
    $stmt->close();
    if ($ok) {
        $ts = date('Y-m-d H:i:s');
        $conn->query("INSERT INTO pengaturan (setting_key,setting_value) VALUES ('_slides_updated','$ts') ON DUPLICATE KEY UPDATE setting_value='$ts'");
    }
    $conn->close();

    $ok ? jsonResponse(true, 'Slide dihapus', ['slides' => $slides])
        : jsonResponse(false, 'Gagal menghapus slide');
}

function reorderSlides(): void {
    requireAdmin();
    $conn   = connectDatabase();
    $order  = json_decode($_POST['order'] ?? '[]', true);
    if (!is_array($order)) { $conn->close(); jsonResponse(false, 'Data urutan tidak valid'); }

    $res    = $conn->query("SELECT setting_value FROM pengaturan WHERE setting_key='hero_slides' LIMIT 1");
    $row    = $res ? $res->fetch_assoc() : null;
    $slides = ($row && $row['setting_value']) ? (json_decode($row['setting_value'], true) ?: []) : [];

    $indexed = [];
    foreach ($slides as $s) $indexed[$s['id']] = $s;

    $newSlides = [];
    foreach ($order as $i => $id) {
        if (isset($indexed[$id])) {
            $indexed[$id]['urutan'] = $i + 1;
            $newSlides[] = $indexed[$id];
        }
    }

    $json = json_encode($newSlides);
    $stmt = $conn->prepare(
        "INSERT INTO pengaturan (setting_key,setting_value) VALUES ('hero_slides',?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)"
    );
    $stmt->bind_param('s', $json);
    $ok = $stmt->execute();
    $stmt->close();
    if ($ok) {
        $ts = date('Y-m-d H:i:s');
        $conn->query("INSERT INTO pengaturan (setting_key,setting_value) VALUES ('_slides_updated','$ts') ON DUPLICATE KEY UPDATE setting_value='$ts'");
    }
    $conn->close();

    $ok ? jsonResponse(true, 'Urutan disimpan', ['slides' => $newSlides])
        : jsonResponse(false, 'Gagal menyimpan urutan');
}
/* ═══════════════════════════════════════════════════════
   MIGRATION — buat tabel pesanan jika belum ada
   ═══════════════════════════════════════════════════════ */
function runMigration(): void {
    $conn = connectDatabase();

    // Tabel pesanan
    $conn->query("CREATE TABLE IF NOT EXISTS pesanan (
        id          INT AUTO_INCREMENT PRIMARY KEY,
        kode        VARCHAR(32) NOT NULL UNIQUE,
        nama        VARCHAR(150) NOT NULL,
        hp          VARCHAR(30) NOT NULL,
        alamat      TEXT,
        catatan     TEXT,
        items       JSON NOT NULL,
        subtotal    BIGINT NOT NULL DEFAULT 0,
        diskon      BIGINT NOT NULL DEFAULT 0,
        total       BIGINT NOT NULL DEFAULT 0,
        metode_bayar     VARCHAR(60) DEFAULT '',
        metode_kirim     VARCHAR(60) DEFAULT '',
        kode_promo       VARCHAR(50) DEFAULT '',
        bukti_bayar      VARCHAR(255) DEFAULT NULL,
        status      ENUM('pending','dikonfirmasi','ditolak') NOT NULL DEFAULT 'pending',
        created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Tambah kolom bukti_bayar jika belum ada (untuk DB yang sudah ada sebelum migrasi)
    $colCheck = $conn->query("SHOW COLUMNS FROM pesanan LIKE 'bukti_bayar'");
    if ($colCheck && $colCheck->num_rows === 0) {
        $conn->query("ALTER TABLE pesanan ADD COLUMN bukti_bayar VARCHAR(255) DEFAULT NULL AFTER kode_promo");
    }

    // Pastikan kolom stock_enabled di pengaturan
    $conn->query("INSERT IGNORE INTO pengaturan (setting_key, setting_value) VALUES ('stock_enabled','0')");

    $conn->close();
    jsonResponse(true, 'Migrasi selesai');
}

/* ═══════════════════════════════════════════════════════
   PESANAN
   ═══════════════════════════════════════════════════════ */

/**
 * Dipanggil dari frontend saat customer kirim WA.
 * Simpan snapshot pesanan ke DB dengan status 'pending'.
 */
function savePesanan(): void {
    $conn = connectDatabase();

    // Buat tabel pesanan jika belum ada
    $conn->query("CREATE TABLE IF NOT EXISTS pesanan (
        id          INT AUTO_INCREMENT PRIMARY KEY,
        kode        VARCHAR(32) NOT NULL UNIQUE,
        nama        VARCHAR(150) NOT NULL,
        hp          VARCHAR(30) NOT NULL,
        alamat      TEXT,
        catatan     TEXT,
        items       JSON NOT NULL,
        subtotal    BIGINT NOT NULL DEFAULT 0,
        diskon      BIGINT NOT NULL DEFAULT 0,
        total       BIGINT NOT NULL DEFAULT 0,
        metode_bayar     VARCHAR(60) DEFAULT '',
        metode_kirim     VARCHAR(60) DEFAULT '',
        kode_promo       VARCHAR(50) DEFAULT '',
        bukti_bayar      VARCHAR(255) DEFAULT NULL,
        status      ENUM('pending','dikonfirmasi','ditolak') NOT NULL DEFAULT 'pending',
        created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Pastikan kolom bukti_bayar ada (auto-migrate jika belum)
    $colCheck = $conn->query("SHOW COLUMNS FROM pesanan LIKE 'bukti_bayar'");
    if ($colCheck && $colCheck->num_rows === 0) {
        $conn->query("ALTER TABLE pesanan ADD COLUMN bukti_bayar VARCHAR(255) DEFAULT NULL AFTER kode_promo");
    }

    $nama        = sanitizeInput($conn, $_POST['nama']        ?? '');
    $hp          = sanitizeInput($conn, $_POST['hp']          ?? '');
    $alamat      = sanitizeInput($conn, $_POST['alamat']      ?? '');
    $catatan     = sanitizeInput($conn, $_POST['catatan']     ?? '');
    $itemsRaw    = $_POST['items']        ?? '[]';
    $subtotal    = (int)($_POST['subtotal']    ?? 0);
    $diskon      = (int)($_POST['diskon']      ?? 0);
    $total       = (int)($_POST['total']       ?? 0);
    $metodeBayar = sanitizeInput($conn, $_POST['metode_bayar'] ?? '');
    $metodeKirim = sanitizeInput($conn, $_POST['metode_kirim'] ?? '');
    $kodePromo   = sanitizeInput($conn, $_POST['kode_promo']   ?? '');

    if (!$nama || !$hp) {
        $conn->close();
        jsonResponse(false, 'Nama dan HP wajib diisi');
    }

    // Validasi JSON items
    $itemsDecoded = json_decode($itemsRaw, true);
    if (!is_array($itemsDecoded) || empty($itemsDecoded)) {
        $conn->close();
        jsonResponse(false, 'Items pesanan tidak valid');
    }
    $itemsJson = json_encode($itemsDecoded);

    // ── VALIDASI STOK: cek apakah stok mencukupi untuk semua item ──
    ensureStockColumn($conn);
    $stockEnabled = false;
    $seRes = $conn->query("SELECT setting_value FROM pengaturan WHERE setting_key='stock_enabled' LIMIT 1");
    if ($seRes) {
        $seRow = $seRes->fetch_assoc();
        $stockEnabled = ($seRow['setting_value'] ?? '0') === '1';
    }
    if ($stockEnabled) {
        foreach ($itemsDecoded as $item) {
            $pid = (int)($item['id'] ?? 0);
            $qty = (int)($item['quantity'] ?? $item['qty'] ?? 1);
            if (!$pid || $qty <= 0) continue;
            $chkStmt = $conn->prepare('SELECT nama, stok FROM produk WHERE id=? LIMIT 1');
            $chkStmt->bind_param('i', $pid);
            $chkStmt->execute();
            $pRow = $chkStmt->get_result()->fetch_assoc();
            $chkStmt->close();
            if (!$pRow) continue; // produk tidak ditemukan, skip
            $stok = (int)$pRow['stok'];
            if ($stok < 0) continue; // stok tidak dibatasi, skip
            if ($qty > $stok) {
                $conn->close();
                jsonResponse(false, 'Stok "' . $pRow['nama'] . '" tidak mencukupi. Tersisa: ' . $stok . ' pcs, dipesan: ' . $qty . ' pcs.');
            }
        }
    }

    // Upload foto bukti pembayaran (jika ada)
    $buktiBayarFilename = null;
    if (!empty($_FILES['bukti_bayar']) && $_FILES['bukti_bayar']['error'] === UPLOAD_ERR_OK) {
        $file     = $_FILES['bukti_bayar'];
        $allowed  = ['image/jpeg','image/jpg','image/png','image/gif','image/webp'];
        $maxSize  = 5 * 1024 * 1024; // 5 MB

        if (!in_array($file['type'], $allowed)) {
            $conn->close();
            jsonResponse(false, 'Format foto bukti tidak valid (hanya JPG/PNG/GIF/WebP)');
        }
        if ($file['size'] > $maxSize) {
            $conn->close();
            jsonResponse(false, 'Ukuran foto bukti maksimal 5 MB');
        }

        $uploadDir = 'uploads/bukti/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $ext      = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $filename = 'bukti_' . strtoupper(substr(md5(uniqid('', true)), 0, 10)) . '.' . $ext;
        $dest     = $uploadDir . $filename;

        if (move_uploaded_file($file['tmp_name'], $dest)) {
            $buktiBayarFilename = 'bukti/' . $filename;
        }
        // Jika gagal upload, lanjut saja (tidak batalkan pesanan)
    }

    // Generate kode unik
    $kode = strtoupper(substr(md5(uniqid('', true)), 0, 8));

    $stmt = $conn->prepare(
        'INSERT INTO pesanan (kode,nama,hp,alamat,catatan,items,subtotal,diskon,total,metode_bayar,metode_kirim,kode_promo,bukti_bayar,status)
         VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,\'pending\')'
    );
    $stmt->bind_param('ssssssiiissss',
        $kode, $nama, $hp, $alamat, $catatan, $itemsJson,
        $subtotal, $diskon, $total, $metodeBayar, $metodeKirim, $kodePromo, $buktiBayarFilename
    );
    $ok = $stmt->execute();
    $id = $conn->insert_id;
    $stmt->close();
    $conn->close();

    if ($ok) {
        jsonResponse(true, 'Pesanan disimpan', ['pesanan_id' => $id, 'kode' => $kode]);
    } else {
        jsonResponse(false, 'Gagal menyimpan pesanan');
    }
}

/**
 * Admin: ambil semua pesanan (bisa filter status)
 */
function getPesanan(): void {
    requireAdmin();
    $conn   = connectDatabase();
    $status = $_GET['status'] ?? 'all';
    $sql    = 'SELECT * FROM pesanan';
    if (in_array($status, ['pending','dikonfirmasi','ditolak'])) {
        $sql .= " WHERE status='$status'";
    }
    $sql .= ' ORDER BY created_at DESC LIMIT 200';
    $result = $conn->query($sql);
    $rows   = [];
    while ($r = $result->fetch_assoc()) {
        $r['items'] = json_decode($r['items'], true) ?: [];
        // Resolusi path foto bukti bayar
        if (!empty($r['bukti_bayar'])) {
            $path = $r['bukti_bayar'];
            if (!filter_var($path, FILTER_VALIDATE_URL) && !str_starts_with($path, 'uploads/')) {
                $r['bukti_bayar'] = 'uploads/' . $path;
            }
        }
        $rows[] = $r;
    }
    $conn->close();
    jsonResponse(true, '', ['pesanan' => $rows]);
}

/**
 * Admin: konfirmasi pesanan → kurangi stok
 */
function konfirmasiPesanan(): void {
    requireAdmin();
    $conn = connectDatabase();
    $id   = (int)($_POST['pesanan_id'] ?? 0);
    if (!$id) { $conn->close(); jsonResponse(false, 'ID tidak valid'); }

    // Cek pesanan masih pending
    $chk  = $conn->prepare('SELECT id, status, items FROM pesanan WHERE id=? LIMIT 1');
    $chk->bind_param('i', $id);
    $chk->execute();
    $row  = $chk->get_result()->fetch_assoc();
    $chk->close();
    if (!$row) { $conn->close(); jsonResponse(false, 'Pesanan tidak ditemukan'); }
    if ($row['status'] !== 'pending') { $conn->close(); jsonResponse(false, 'Pesanan sudah diproses sebelumnya'); }

    $items = json_decode($row['items'], true) ?: [];

    // Kurangi stok untuk tiap item (hanya jika stok diatur / >= 0)
    ensureStockColumn($conn);
    $errors = [];
    foreach ($items as $item) {
        $pid = (int)($item['id'] ?? 0);
        $qty = (int)($item['quantity'] ?? $item['qty'] ?? 1);
        if (!$pid || $qty <= 0) continue;

        $s = $conn->prepare('SELECT stok FROM produk WHERE id=? FOR UPDATE');
        $s->bind_param('i', $pid);
        $s->execute();
        $pr = $s->get_result()->fetch_assoc();
        $s->close();
        if (!$pr) { $errors[] = "Produk #$pid tidak ditemukan"; continue; }
        $stok = (int)$pr['stok'];
        if ($stok < 0) continue; // stok tidak diatur, skip
        if ($stok < $qty) { $errors[] = "Stok {$item['name']} tidak cukup (sisa $stok, butuh $qty)"; continue; }

        $newStok = $stok - $qty;
        $u = $conn->prepare('UPDATE produk SET stok=? WHERE id=?');
        $u->bind_param('ii', $newStok, $pid);
        $u->execute();
        $u->close();
    }

    // Tandai dikonfirmasi
    $upd = $conn->prepare("UPDATE pesanan SET status='dikonfirmasi' WHERE id=?");
    $upd->bind_param('i', $id);
    $upd->execute();
    $upd->close();
    $conn->close();

    if (empty($errors)) {
        jsonResponse(true, 'Pesanan dikonfirmasi & stok dikurangi');
    } else {
        jsonResponse(true, 'Dikonfirmasi dengan peringatan: ' . implode('; ', $errors), ['warnings' => $errors]);
    }
}

/**
 * Admin: tolak pesanan
 */
function tolakPesanan(): void {
    requireAdmin();
    $conn = connectDatabase();
    $id   = (int)($_POST['pesanan_id'] ?? 0);
    if (!$id) { $conn->close(); jsonResponse(false, 'ID tidak valid'); }

    $stmt = $conn->prepare("UPDATE pesanan SET status='ditolak' WHERE id=? AND status='pending'");
    $stmt->bind_param('i', $id);
    $ok = $stmt->execute();
    $affected = $stmt->affected_rows;
    $stmt->close();
    $conn->close();

    if ($affected > 0) {
        jsonResponse(true, 'Pesanan ditolak');
    } else {
        jsonResponse(false, 'Pesanan tidak ditemukan atau sudah diproses');
    }
}

/**
 * Admin: hapus pesanan
 */
function deletePesanan(): void {
    requireAdmin();
    $conn = connectDatabase();
    $id   = (int)($_POST['pesanan_id'] ?? 0);
    if (!$id) { $conn->close(); jsonResponse(false, 'ID tidak valid'); }

    // Ambil foto bukti sebelum dihapus agar file-nya ikut dihapus
    $chk = $conn->prepare('SELECT bukti_bayar FROM pesanan WHERE id=? LIMIT 1');
    if ($chk) {
        $chk->bind_param('i', $id);
        $chk->execute();
        $row = $chk->get_result()->fetch_assoc();
        $chk->close();
    } else {
        $row = null;
    }

    $stmt = $conn->prepare('DELETE FROM pesanan WHERE id=?');
    $stmt->bind_param('i', $id);
    $ok = $stmt->execute();
    $stmt->close();
    $conn->close();

    // Hapus file foto bukti dari disk jika ada
    if ($ok && !empty($row['bukti_bayar'])) {
        $filePath = $row['bukti_bayar'];
        if (!str_starts_with($filePath, 'uploads/')) $filePath = 'uploads/' . $filePath;
        if (file_exists($filePath)) @unlink($filePath);
    }

    $ok ? jsonResponse(true, 'Pesanan dihapus') : jsonResponse(false, 'Gagal menghapus');
}

/**
 * Polling endpoint — kirim data terbaru: produk + pesanan pending count + timestamp
 * Dipakai frontend untuk real-time sync tanpa SSE
 */
function getPollData(): void {
    $conn = connectDatabase();
    ensureStockColumn($conn);

    // ── 1. Produk: stok + timestamp update terakhir ──
    $result         = $conn->query('SELECT id, stok, updated_at FROM produk');
    $stocks         = [];
    $lastProdUpdate = null;
    while ($r = $result->fetch_assoc()) {
        $stocks[(int)$r['id']] = (int)$r['stok'];
        if (!$lastProdUpdate || $r['updated_at'] > $lastProdUpdate) $lastProdUpdate = $r['updated_at'];
    }

    // ── 2. Settings lengkap + hash ──
    $res2     = $conn->query("SELECT setting_key, setting_value FROM pengaturan");
    $settings = [];
    while ($r2 = $res2->fetch_assoc()) {
        $settings[$r2['setting_key']] = $r2['setting_value'];
    }
    $stockEnabled = ($settings['stock_enabled'] ?? '0') === '1';

    // Hash settings untuk deteksi perubahan (kecuali key internal & key besar)
    $hashableSettings = $settings;
    unset($hashableSettings['hero_slides']);       // exclude, punya hash sendiri
    unset($hashableSettings['_slides_updated']);   // internal timestamp
    unset($hashableSettings['_settings_updated']); // internal timestamp
    unset($hashableSettings['fib_marketing']);     // exclude, punya fib_hash sendiri
    $settingsHash = md5(json_encode($hashableSettings));

    // QRIS image path
    $qrisImage = $settings['qris_image'] ?? '';
    if ($qrisImage && !filter_var($qrisImage, FILTER_VALIDATE_URL) && !str_starts_with($qrisImage, 'uploads/')) {
        $qrisImage = 'uploads/' . $qrisImage;
    }

    // ── 3. Hero slides: hash untuk deteksi perubahan ──
    $slidesJson  = $settings['hero_slides'] ?? '[]';
    // Gunakan timestamp _slides_updated sebagai hash (lebih ringan dari hash JSON besar)
    $slidesHash  = $settings['_slides_updated'] ?? md5($slidesJson);
    $slidesData  = json_decode($slidesJson, true) ?: [];

    // About image
    $aboutImage = $settings['about_image'] ?? '';
    if ($aboutImage && !filter_var($aboutImage, FILTER_VALIDATE_URL) && !str_starts_with($aboutImage, 'uploads/')) {
        $aboutImage = 'uploads/' . $aboutImage;
    }

    // ── 4. Promo aktif: timestamp + hash ──
    $resPromo        = $conn->query("SELECT MAX(updated_at) as ts, COUNT(*) as cnt FROM promo WHERE aktif=1");
    $promoData       = $resPromo ? $resPromo->fetch_assoc() : null;
    $lastPromoUpdate = $promoData ? $promoData['ts'] : null;
    $activePromoCount = $promoData ? (int)$promoData['cnt'] : 0;

    // Timestamp ANY promo berubah (termasuk yang dinonaktifkan)
    $resAllPromo     = $conn->query("SELECT MAX(updated_at) as ts FROM promo");
    $allPromoData    = $resAllPromo ? $resAllPromo->fetch_assoc() : null;
    $lastAnyPromoUpdate = $allPromoData ? $allPromoData['ts'] : null;

    // ── 5. Pesanan pending ──
    $pendingCount    = 0;
    $lastOrderUpdate = null;
    $tblCheck        = $conn->query("SHOW TABLES LIKE 'pesanan'");
    if ($tblCheck && $tblCheck->num_rows > 0) {
        $resOrder = $conn->query("SELECT COUNT(CASE WHEN status='pending' THEN 1 END) as pending_c, MAX(updated_at) as last_upd FROM pesanan");
        if ($resOrder) {
            $od              = $resOrder->fetch_assoc();
            $pendingCount    = (int)($od['pending_c'] ?? 0);
            $lastOrderUpdate = $od['last_upd'] ?? null;
        }
    }

    // ── Fib Marketing banner hash — deteksi perubahan banner di semua HP ──
    $fibValue = $settings['fib_marketing'] ?? '';
    $fibHash  = $fibValue ? md5($fibValue) : 'default';

    $conn->close();

    jsonResponse(true, '', [
        // Stok & produk
        'stocks'             => $stocks,
        'stock_enabled'      => $stockEnabled,
        'last_prod_update'   => $lastProdUpdate,
        // Settings
        'settings_hash'      => $settingsHash,
        'settings'           => $settings,
        'qris_image'         => $qrisImage,
        // Slides / About
        'slides_hash'        => $slidesHash,
        'slides'             => $slidesData,
        'about_image'        => $aboutImage,
        // Promo
        'last_promo_update'  => $lastAnyPromoUpdate,   // track semua promo (aktif & nonaktif)
        'active_promo_count' => $activePromoCount,
        // Pesanan
        'pending_count'      => $pendingCount,
        'last_order_update'  => $lastOrderUpdate,
        // Banner hash — customer auto-refresh saat admin simpan banner
        'fib_hash'           => $fibHash,
        // Server
        'server_time'        => date('Y-m-d H:i:s'),
    ]);
}
function getFibMarketing(): void {
    $conn = connectDatabase();
    $res  = $conn->query("SELECT setting_value FROM pengaturan WHERE setting_key='fib_marketing' LIMIT 1");
    $row  = $res ? $res->fetch_assoc() : null;
    $conn->close();
    $data = ($row && $row['setting_value']) ? json_decode($row['setting_value'], true) : null;
    jsonResponse(true, '', ['fib' => $data]);
}

function saveFibMarketing_(): void {
    requireAdmin();
    $conn = connectDatabase();

    // Baca state — support dua cara: JSON body (baru) atau FormData (lama)
    $raw = null;
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (str_contains($contentType, 'application/json')) {
        // Cara baru: kirim sebagai JSON body (base64 gambar sudah ada di dalam state)
        $raw = file_get_contents('php://input');
    } else {
        // Cara lama: FormData
        $raw = $_POST['state'] ?? '';
    }
    $data = $raw ? json_decode($raw, true) : null;
    if (!is_array($data)) {
        $conn->close();
        jsonResponse(false, 'Data tidak valid');
    }

    // Proses gambar: jika ada file upload, konversi ke base64 dan simpan langsung ke DB.
    // Ini lebih reliable daripada upload file di hosting shared (InfinityFree, dll)
    // karena gambar tersimpan di DB dan bisa diakses dari HP manapun tanpa masalah path.
    foreach (['img1','img2','img3'] as $key) {
        if (!empty($_FILES[$key]['name']) && $_FILES[$key]['error'] === UPLOAD_ERR_OK) {
            $tmpPath  = $_FILES[$key]['tmp_name'];
            $mimeType = mime_content_type($tmpPath) ?: 'image/jpeg';
            $fileSize = filesize($tmpPath);

            // Batasi ukuran: max 1.5MB per gambar (base64 ~2MB di DB)
            if ($fileSize <= 1572864) {
                $raw = file_get_contents($tmpPath);
                if ($raw !== false) {
                    $b64 = 'data:' . $mimeType . ';base64,' . base64_encode($raw);
                    $data[$key] = $b64;
                }
            } else {
                // File terlalu besar, coba resize dulu pakai GD jika tersedia
                if (extension_loaded('gd')) {
                    $imgContent = file_get_contents($tmpPath);
                    $src = imagecreatefromstring($imgContent);
                    if ($src) {
                        $w = imagesx($src); $h = imagesy($src);
                        $maxW = 800; $maxH = 600;
                        $ratio = min($maxW/$w, $maxH/$h, 1.0);
                        $nw = (int)($w*$ratio); $nh = (int)($h*$ratio);
                        $dst = imagecreatetruecolor($nw, $nh);
                        imagecopyresampled($dst,$src,0,0,0,0,$nw,$nh,$w,$h);
                        ob_start();
                        imagejpeg($dst, null, 75);
                        $jpegData = ob_get_clean();
                        imagedestroy($src); imagedestroy($dst);
                        $data[$key] = 'data:image/jpeg;base64,' . base64_encode($jpegData);
                    }
                }
                // Kalau GD tidak ada dan file terlalu besar, biarkan data[$key] apa adanya
            }
        }
        // Catatan: base64 yang sudah ada di $data[$key] (dari URL input) dibiarkan apa adanya
    }

    $json = json_encode($data, JSON_UNESCAPED_UNICODE);
    $stmt = $conn->prepare(
        "INSERT INTO pengaturan (setting_key,setting_value) VALUES ('fib_marketing',?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)"
    );
    $stmt->bind_param('s', $json);
    $ok = $stmt->execute();
    $stmt->close();
    $conn->close();
    if ($ok) {
        // Tandai timestamp agar polling customer bisa deteksi perubahan banner
        $ts = date('Y-m-d H:i:s');
        $conn2 = connectDatabase();
        $conn2->query("INSERT INTO pengaturan (setting_key,setting_value) VALUES ('_settings_updated','$ts') ON DUPLICATE KEY UPDATE setting_value='$ts'");
        $conn2->close();
        jsonResponse(true, 'Banner disimpan', ['fib' => $data]);
    } else {
        jsonResponse(false, 'Gagal menyimpan banner');
    }
}