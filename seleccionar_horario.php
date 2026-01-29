<?php
session_start();

// Verificar si el usuario está logueado
if (!isset($_SESSION['alumno_id'])) {
    header("Location: login.php");
    exit();
}

require 'conexion.php';

// Incluir funciones de bitácora si existen
if (file_exists('funciones_bitacora.php')) {
    require 'funciones_bitacora.php';
}

// Verificar si se envió el formulario
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['tipo']) || !isset($_POST['horario_id'])) {
    header("Location: perfil_registro.php?error=Datos incompletos");
    exit();
}

$alumno_id = $_SESSION['alumno_id'];
$tipo = $_POST['tipo']; // 'ingles', 'taller', 'deporte'
$nuevo_horario_id = $_POST['horario_id'];
$horario_actual_id = isset($_POST['horario_actual']) ? $_POST['horario_actual'] : null;

// Variables para bitácora
$expediente = '';
$nombre_completo = '';
$tipo_horario = $tipo; // Usar el tipo del formulario como tipo de horario

try {
    // Obtener información del alumno para bitácora
    $stmt = $conn->prepare("SELECT nombres, apellidos, expediente FROM alumnos WHERE id = ?");
    $stmt->execute([$alumno_id]);
    $alumno_info = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($alumno_info) {
        $nombre_completo = $alumno_info['nombres'] . ' ' . $alumno_info['apellidos'];
        $expediente = $alumno_info['expediente'];
    }
    
    // Iniciar transacción
    $conn->beginTransaction();
    
    // Verificar que el nuevo horario existe y tiene cupo disponible
    $stmt = $conn->prepare("SELECT * FROM horarios 
                          WHERE id = ? AND cupo_actual < cupo_maximo FOR UPDATE");
    $stmt->execute([$nuevo_horario_id]);
    $nuevo_horario = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$nuevo_horario) {
        $conn->rollBack();
        header("Location: perfil_registro.php?error=El horario seleccionado ya no tiene cupo disponible");
        exit();
    }
    
    // Si hay horario actual, eliminarlo
    if ($horario_actual_id) {
        // Verificar que el alumno tiene el horario actual asignado
        $stmt = $conn->prepare("SELECT id FROM alumno_horario 
                              WHERE alumno_id = ? AND horario_id = ?");
        $stmt->execute([$alumno_id, $horario_actual_id]);
        
        if ($stmt->rowCount() > 0) {
            // Eliminar la asignación actual
            $stmt = $conn->prepare("DELETE FROM alumno_horario 
                                  WHERE alumno_id = ? AND horario_id = ?");
            $stmt->execute([$alumno_id, $horario_actual_id]);
            
            // Disminuir el cupo del horario actual
            $stmt = $conn->prepare("UPDATE horarios SET cupo_actual = cupo_actual - 1 WHERE id = ?");
            $stmt->execute([$horario_actual_id]);
            
            // Limpiar el campo correspondiente en la tabla alumnos
            $stmt = $conn->prepare("SELECT tipo FROM horarios WHERE id = ?");
            $stmt->execute([$horario_actual_id]);
            $horario_actual_info = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($horario_actual_info) {
                $campo_a_limpiar = '';
                switch ($horario_actual_info['tipo']) {
                    case 'ingles':
                        $campo_a_limpiar = 'grupo';
                        break;
                    case 'taller':
                        $campo_a_limpiar = 'grupo_taller';
                        break;
                    case 'deporte':
                        $campo_a_limpiar = 'grupo_deportes';
                        break;
                }
                
                if (!empty($campo_a_limpiar)) {
                    $stmt = $conn->prepare("UPDATE alumnos SET $campo_a_limpiar = NULL WHERE id = ?");
                    $stmt->execute([$alumno_id]);
                }
            }
        }
    }
    
    // Verificar que no esté ya asignado a este horario
    $stmt = $conn->prepare("SELECT id FROM alumno_horario 
                          WHERE alumno_id = ? AND horario_id = ?");
    $stmt->execute([$alumno_id, $nuevo_horario_id]);
    
    if ($stmt->rowCount() == 0) {
        // Asignar el nuevo horario
        $stmt = $conn->prepare("INSERT INTO alumno_horario (alumno_id, horario_id) VALUES (?, ?)");
        $stmt->execute([$alumno_id, $nuevo_horario_id]);
    }
    
    // Aumentar el cupo del nuevo horario
    $stmt = $conn->prepare("UPDATE horarios SET cupo_actual = cupo_actual + 1 WHERE id = ?");
    $stmt->execute([$nuevo_horario_id]);
    
    // Actualizar el campo correspondiente en la tabla alumnos
    $campo_a_actualizar = '';
    switch ($nuevo_horario['tipo']) {
        case 'ingles':
            $campo_a_actualizar = 'grupo';
            break;
        case 'taller':
            $campo_a_actualizar = 'grupo_taller';
            break;
        case 'deporte':
            $campo_a_actualizar = 'grupo_deportes';
            break;
    }
    
    if (!empty($campo_a_actualizar) && !empty($nuevo_horario['grupo'])) {
        $stmt = $conn->prepare("UPDATE alumnos SET $campo_a_actualizar = ? WHERE id = ?");
        $stmt->execute([$nuevo_horario['grupo'], $alumno_id]);
    }
    
    // Confirmar transacción
    $conn->commit();
    
    // ============ REGISTRAR EN BITÁCORA ============
    if ($horario_actual_id) {
        // Es un cambio de horario
        if (function_exists('registrarCambioHorario')) {
            registrarCambioHorario(
                $conn,
                $alumno_id,
                $expediente,
                $nombre_completo,
                $tipo_horario,
                $horario_actual_id,
                $nuevo_horario_id,
                "Acción realizada desde la selección de horarios"
            );
        } else {
            $detalles = "Cambio de horario:\n";
            $detalles .= "Tipo: " . $tipo_horario . "\n";
            $detalles .= "Horario anterior ID: " . $horario_actual_id . "\n";
            $detalles .= "Nuevo horario ID: " . $nuevo_horario_id . "\n";
            $detalles .= "Fecha: " . date('d/m/Y H:i:s');
            
            $stmt = $conn->prepare("INSERT INTO bitacora_alumnos 
                                  (alumno_id, expediente, nombre_completo, accion, tipo_horario, horario_id, detalles, ip_registro, fecha_registro) 
                                  VALUES (?, ?, ?, 'Cambio de horario', ?, ?, ?, ?, NOW())");
            
            $ip_registro = $_SERVER['REMOTE_ADDR'] ?? 'Desconocida';
            $stmt->execute([
                $alumno_id,
                $expediente,
                $nombre_completo,
                $tipo_horario,
                $nuevo_horario_id,
                $detalles,
                $ip_registro
            ]);
        }
    } else {
        // Es una selección inicial
        if (function_exists('registrarSeleccionHorario')) {
            registrarSeleccionHorario(
                $conn,
                $alumno_id,
                $expediente,
                $nombre_completo,
                $tipo_horario,
                $nuevo_horario_id
            );
        } else {
            $detalles = "Selección inicial de horario:\n";
            $detalles .= "Tipo: " . $tipo_horario . "\n";
            $detalles .= "Horario ID: " . $nuevo_horario_id . "\n";
            $detalles .= "Fecha: " . date('d/m/Y H:i:s');
            
            $stmt = $conn->prepare("INSERT INTO bitacora_alumnos 
                                  (alumno_id, expediente, nombre_completo, accion, tipo_horario, horario_id, detalles, ip_registro, fecha_registro) 
                                  VALUES (?, ?, ?, 'Selección de horario', ?, ?, ?, ?, NOW())");
            
            $ip_registro = $_SERVER['REMOTE_ADDR'] ?? 'Desconocida';
            $stmt->execute([
                $alumno_id,
                $expediente,
                $nombre_completo,
                $tipo_horario,
                $nuevo_horario_id,
                $detalles,
                $ip_registro
            ]);
        }
    }
    // ============ FIN REGISTRO BITÁCORA ============
    
    // Actualizar datos en sesión
    $stmt = $conn->prepare("SELECT * FROM alumnos WHERE id = ?");
    $stmt->execute([$alumno_id]);
    $alumno_actualizado = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $_SESSION['expediente'] = $alumno_actualizado['expediente'];
    $_SESSION['apellidos'] = $alumno_actualizado['apellidos'];
    $_SESSION['nombres'] = $alumno_actualizado['nombres'];
    $_SESSION['email'] = $alumno_actualizado['email'];
    $_SESSION['carrera'] = $alumno_actualizado['carrera'];
    $_SESSION['semestre'] = $alumno_actualizado['semestre'];
    $_SESSION['nivel_ingles'] = $alumno_actualizado['nivel_ingles'];
    
    header("Location: perfil_registro.php?exito=Horario actualizado correctamente");
    exit();
    
} catch(PDOException $e) {
    if (isset($conn) && $conn->inTransaction()) {
        $conn->rollBack();
    }
    header("Location: perfil_registro.php?error=Error al cambiar el horario: " . $e->getMessage());
    exit();
}
?>