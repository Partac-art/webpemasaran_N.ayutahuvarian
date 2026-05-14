<?php
require_once 'config.php';

$conn = connectDatabase();

// Buat tabel admin jika belum ada
$sqlAdmin = "CREATE TABLE IF NOT EXISTS admin (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

// Buat tabel produk jika belum ada
$sqlProducts = "CREATE TABLE IF NOT EXISTS produk (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    deskripsi TEXT,
    harga DECIMAL(10,2) NOT NULL DEFAULT 0,
    gambar VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

// Tambahkan user admin default jika belum ada
$sqlInsertAdmin = "INSERT IGNORE INTO admin (username, password) VALUES ('admin', 'admin123')";

// Tambahkan beberapa sample produk
$sqlInsertProducts = "INSERT IGNORE INTO produk (nama, deskripsi, harga, gambar) VALUES 
    ('Tahu Crispy Original', 'Tahu goreng crispy dengan lapisan tepung special, renyah di luar lembut di dalam.', 15000, 'tahu_crispy.jpg'),
    ('Tahu Isi Sayuran', 'Tahu yang diisi dengan campuran sayuran segar, dimasak dengan bumbu rahasia.', 20000, 'tahu_isi.jpg'),
    ('Tahu Bakso Kuah', 'Tahu bakso homemade dengan kuah kaldu sapi yang gurih dan lezat.', 18000, 'tahu_bakso.jpg')
";

// Eksekusi queries
$queries = [
    'admin_table' => $sqlAdmin,
    'products_table' => $sqlProducts,
    'insert_admin' => $sqlInsertAdmin,
    'insert_products' => $sqlInsertProducts
];

foreach ($queries as $name => $query) {
    if ($conn->query($query) === TRUE) {
        echo "✓ " . str_replace('_', ' ', $name) . " berhasil<br>";
    } else {
        echo "✗ Error pada $name: " . $conn->error . "<br>";
    }
}

echo "<hr>";
echo "<h3>Status Database:</h3>";

// Cek jumlah data
$tables = ['admin', 'produk'];
foreach ($tables as $table) {
    $result = $conn->query("SELECT COUNT(*) as count FROM $table");
    $count = $result->fetch_assoc()['count'];
    echo "Jumlah data di tabel $table: $count<br>";
}

$conn->close();

echo "<hr>";
echo "<p><a href='test_api.php' target='_blank'>Test API</a></p>";
echo "<p><a href='check_database.php' target='_blank'>Cek Database Detail</a></p>";
echo "<p><a href='index.html' target='_blank'>Kembali ke Halaman Utama</a></p>";
?>