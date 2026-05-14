<?php
// config.php — Konfigurasi database Laragon
// Jalankan database.sql dulu di phpMyAdmin atau MySQL console

session_start();

// ── Konfigurasi Database ──────────────────────────────
define('DB_HOST',     'localhost');
define('DB_USER',     'root');       // default Laragon
define('DB_PASS',     '');           // default Laragon (kosong)
define('DB_NAME',     'nayutahu_db');
define('DB_CHARSET',  'utf8mb4');

// ── Folder upload ─────────────────────────────────────
define('UPLOAD_DIR',  'uploads/');
define('MAX_FILE_MB', 5);
define('ALLOWED_EXT', ['jpg','jpeg','png','webp','gif']);

// ── Koneksi ───────────────────────────────────────────
function connectDatabase(): mysqli {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        jsonResponse(false, 'Koneksi database gagal: ' . $conn->connect_error);
        exit;
    }
    $conn->set_charset(DB_CHARSET);
    return $conn;
}

// ── Helper response JSON ──────────────────────────────
function jsonResponse(bool $success, string $message = '', array $data = []): void {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data'    => $data,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// ── Upload file ───────────────────────────────────────
function uploadFile(array $file): array {
    if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);

    $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_EXT)) {
        return ['success' => false, 'message' => 'Format file tidak didukung (jpg/png/webp)'];
    }
    if ($file['size'] > MAX_FILE_MB * 1024 * 1024) {
        return ['success' => false, 'message' => 'File terlalu besar (maks ' . MAX_FILE_MB . ' MB)'];
    }
    $filename = uniqid('img_', true) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $filename)) {
        return ['success' => false, 'message' => 'Gagal menyimpan file'];
    }
    return ['success' => true, 'filename' => $filename];
}

// ── Sanitasi input ────────────────────────────────────
function sanitizeInput(mysqli $conn, string $value): string {
    return $conn->real_escape_string(trim(strip_tags($value)));
}

function validateInput(array $data, array $required): ?string {
    foreach ($required as $field) {
        if (!isset($data[$field]) || trim($data[$field]) === '') {
            return "Field '$field' wajib diisi";
        }
    }
    return null;
}