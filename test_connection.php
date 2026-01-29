<?php
// test_connection.php

$host = 'localhost';
$dbname = 'tu_base_datos';
$username = 'root';
$password = '';

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "✅ Conexión exitosa a la base de datos!<br>";
    
    // Verificar tablas
    $stmt = $conn->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "Tablas encontradas:<br>";
    foreach ($tables as $table) {
        echo "- $table<br>";
    }
    
} catch(PDOException $e) {
    echo "❌ Error de conexión: " . $e->getMessage() . "<br>";
    echo "Host: $host<br>";
    echo "DB: $dbname<br>";
    echo "User: $username<br>";
}
?>