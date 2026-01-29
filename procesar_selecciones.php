<?php
session_start();

// Verificar si el usuario está logueado
if (!isset($_SESSION['alumno_id'])) {
    header("Location: login.php");
    exit();
}

// Procesar las selecciones
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Aquí puedes procesar y guardar las selecciones en la base de datos
    $selecciones = [
        'nivel' => $_SESSION['nivel_ingles'],
        'selecciones' => $_POST
    ];
    
    // Ejemplo: Guardar en sesión (en un caso real, guardarías en la base de datos)
    $_SESSION['ultimas_selecciones'] = $selecciones;
    
    // Redirigir de vuelta al perfil con mensaje de éxito
    header("Location: perfil.php?exito=1");
    exit();
}

// Si no es POST, redirigir al perfil
header("Location: perfil.php");
exit();
?>