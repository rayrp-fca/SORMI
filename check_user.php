<?php
// CONFIGURACIÓN
$host = 'localhost';
$dbname = 'uaq_alumnos';
$username = 'root';
$password_db = 'AdmionFca24.';

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password_db);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h2>Usuarios en la tabla 'alumnos':</h2>";
    $stmt = $conn->query("SELECT id, expediente, nombres, apellidos, LEFT(password_hash, 20) as hash_sample FROM alumnos LIMIT 10");
    $alumnos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($alumnos) > 0) {
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>ID</th><th>Expediente</th><th>Nombre</th><th>Hash (primeros 20 chars)</th></tr>";
        foreach ($alumnos as $alumno) {
            echo "<tr>";
            echo "<td>{$alumno['id']}</td>";
            echo "<td>{$alumno['expediente']}</td>";
            echo "<td>{$alumno['nombres']} {$alumno['apellidos']}</td>";
            echo "<td>{$alumno['hash_sample']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "No hay usuarios en la tabla 'alumnos'<br>";
    }
    
    echo "<hr><h2>Usuarios en la tabla 'alumnos_respaldo':</h2>";
    $stmt = $conn->query("SELECT id, expediente, nombres, apellidos, clave FROM alumnos_respaldo LIMIT 10");
    $respaldo = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($respaldo) > 0) {
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>ID</th><th>Expediente</th><th>Nombre</th><th>Clave (texto plano)</th></tr>";
        foreach ($respaldo as $user) {
            echo "<tr>";
            echo "<td>{$user['id']}</td>";
            echo "<td>{$user['expediente']}</td>";
            echo "<td>{$user['nombres']} {$user['apellidos']}</td>";
            echo "<td>{$user['clave']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "No hay usuarios en la tabla 'alumnos_respaldo'<br>";
    }
    
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>