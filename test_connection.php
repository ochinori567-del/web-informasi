<?php
require_once 'config.php';

echo "<h2>Test Koneksi Database</h2>";

if ($conn->connect_error) {
    echo "❌ GAGAL: " . $conn->connect_error;
} else {
    echo "✅ BERHASIL connect ke database!<br>";
    echo "Database: " . DB_NAME . "<br>";
    
    // Test query
    $result = $conn->query("SELECT COUNT(*) as total FROM users");
    if ($result) {
        $row = $result->fetch_assoc();
        echo "✅ Jumlah users: " . $row['total'] . "<br>";
    } else {
        echo "❌ Error query: " . $conn->error;
    }
}

$conn->close();
?>