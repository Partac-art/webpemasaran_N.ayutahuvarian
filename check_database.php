<?php
require_once 'config.php';

$conn = connectDatabase();

// Cek koneksi
if ($conn->connect_error) {
    die("Koneksi database gagal: " . $conn->connect_error);
}

echo "<h3>Status Database</h3>";

// Cek tabel admin
$result = $conn->query("SHOW TABLES LIKE 'admin'");
if ($result->num_rows > 0) {
    echo "✓ Tabel admin ada<br>";
    
    // Cek data admin
    $adminResult = $conn->query("SELECT COUNT(*) as count FROM admin");
    $adminCount = $adminResult->fetch_assoc()['count'];
    echo "✓ Jumlah admin: $adminCount<br>";
} else {
    echo "✗ Tabel admin tidak ada<br>";
}

// Cek tabel produk
$result = $conn->query("SHOW TABLES LIKE 'produk'");
if ($result->num_rows > 0) {
    echo "✓ Tabel produk ada<br>";
    
    // Cek data produk
    $productResult = $conn->query("SELECT COUNT(*) as count FROM produk");
    $productCount = $productResult->fetch_assoc()['count'];
    echo "✓ Jumlah produk: $productCount<br>";
    
    // Tampilkan data produk
    $products = $conn->query("SELECT * FROM produk");
    echo "<h4>Data Produk:</h4>";
    echo "<table border='1'>";
    echo "<tr><th>ID</th><th>Nama</th><th>Harga</th><th>Gambar</th><th>Created At</th></tr>";
    while ($row = $products->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['nama'] . "</td>";
        echo "<td>Rp " . number_format($row['harga']) . "</td>";
        echo "<td>" . $row['gambar'] . "</td>";
        echo "<td>" . $row['created_at'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "✗ Tabel produk tidak ada<br>";
}

$conn->close();
?>