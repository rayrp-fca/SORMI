<?php
session_start();

// Verificar si el usuario está logueado
if (!isset($_SESSION['alumno_id'])) {
    header("Location: login.php");
    exit();
}

require 'conexion.php';

// Verificar si se envió el formulario
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['horario_id']) || !isset($_POST['horario_actual'])) {
    header("Location: perfil.php?error=Datos incompletos para cambiar el horario");
    exit();
}

$alumno_id = $_SESSION['alumno_id'];
$nuevo_horario_id = $_POST['horario_id'];
$horario_actual_id = $_POST['horario_actual'];

// Verificar que no sea el mismo horario
if ($nuevo_horario_id == $horario_actual_id) {
    header("Location: perfil.php?error=No puedes seleccionar el mismo horario que ya tienes");
    exit();
}

try {
    // Iniciar transacción
    $conn->beginTransaction();
    
    // Verificar que el alumno tiene el horario actual asignado
    $stmt = $conn->prepare("SELECT id FROM alumno_horario 
                          WHERE alumno_id = ? AND horario_id = ?");
    $stmt->execute([$alumno_id, $horario_actual_id]);
    
    if ($stmt->rowCount() == 0) {
        $conn->rollBack();
        header("Location: perfil.php?error=No tienes asignado el horario que intentas cambiar");
        exit();
    }
    
    // Verificar que el nuevo horario existe y tiene cupo disponible
    $stmt = $conn->prepare("SELECT * FROM horarios 
                          WHERE id = ? AND cupo_actual < cupo_maximo FOR UPDATE");
    $stmt->execute([$nuevo_horario_id]);
    $nuevo_horario = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$nuevo_horario) {
        $conn->rollBack();
        header("Location: perfil.php?error=El nuevo horario seleccionado ya no tiene cupo disponible");
        exit();
    }
    
    // Eliminar la asignación actual
    $stmt = $conn->prepare("DELETE FROM alumno_horario 
                          WHERE alumno_id = ? AND horario_id = ?");
    $stmt->execute([$alumno_id, $horario_actual_id]);
    
    // Disminuir el cupo del horario actual
    $stmt = $conn->prepare("UPDATE horarios SET cupo_actual = cupo_actual - 1 WHERE id = ?");
    $stmt->execute([$horario_actual_id]);
    
    // Asignar el nuevo horario
    $stmt = $conn->prepare("INSERT INTO alumno_horario (alumno_id, horario_id) VALUES (?, ?)");
    $stmt->execute([$alumno_id, $nuevo_horario_id]);
    
    // Aumentar el cupo del nuevo horario
    $stmt = $conn->prepare("UPDATE horarios SET cupo_actual = cupo_actual + 1 WHERE id = ?");
    $stmt->execute([$nuevo_horario_id]);
    
    // Confirmar transacción
    $conn->commit();
    
    // Actualizar la sesión con el nuevo horario
    $stmt = $conn->prepare("SELECT * FROM horarios WHERE id = ?");
    $stmt->execute([$nuevo_horario_id]);
    $_SESSION['horario_asignado'] = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Redirigir a perfil.php que ahora manejará la generación del PDF y envío de correo
    header("Location: perfil.php?procesar_confirmacion=1&horario_id=" . $nuevo_horario_id);
    exit();
    
} catch(PDOException $e) {
    $conn->rollBack();
    header("Location: perfil.php?error=Error al cambiar el horario");
    exit();
}