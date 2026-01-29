<?php
require 'conexion.php';

$usuario = 'admin';
$password = 'adminFCA2025';
$nombre = 'Administrador Principal';


$password_hash = password_hash($password, PASSWORD_DEFAULT);

try {
    $stmt = $conn->prepare("INSERT INTO administradores 
                          (usuario, password_hash, nombre_completo) 
                          VALUES (?, ?, ?)");
    $stmt->execute([$usuario, $password_hash, $nombre]);
    
    echo "Administrador creado exitosamente. Borra este archivo ahora.";
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>