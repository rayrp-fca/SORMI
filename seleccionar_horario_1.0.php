<?php
session_start();
require 'conexion.php';

if (!isset($_SESSION['alumno_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: perfil.php");
    exit();
}

$alumno_id = $_SESSION['alumno_id'];
$expediente = $_SESSION['expediente'];
$nombre_completo = $_SESSION['nombres'] . ' ' . $_SESSION['apellidos'];
$tipo = $_POST['tipo'];
$horario_id = $_POST['horario_id'];
$horario_actual = $_POST['horario_actual'] ?? null;
$nivel_ingles = $_POST['nivel_ingles'] ?? null;

try {
    // Obtener información del nuevo horario
    $stmt = $conn->prepare("SELECT * FROM horarios WHERE id = ?");
    $stmt->execute([$horario_id]);
    $nuevo_horario = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$nuevo_horario) {
        throw new Exception("Horario no encontrado");
    }
    
    // Verificar si el nuevo horario empalma con otros horarios del alumno
    $stmt = $conn->prepare("SELECT h.* FROM alumno_horario ah 
                          JOIN horarios h ON ah.horario_id = h.id 
                          WHERE ah.alumno_id = ? AND h.id != ?");
    $stmt->execute([$alumno_id, $horario_id]);
    $horarios_asignados = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($horarios_asignados as $horario) {
        if ($nuevo_horario['dias'] == $horario['dias']) {
            $horaInicioNuevo = strtotime($nuevo_horario['hora_inicio']);
            $horaFinNuevo = strtotime($nuevo_horario['hora_fin']);
            $horaInicioExistente = strtotime($horario['hora_inicio']);
            $horaFinExistente = strtotime($horario['hora_fin']);
            
            if (($horaInicioNuevo < $horaFinExistente) && ($horaInicioExistente < $horaFinNuevo)) {
                throw new Exception("El horario seleccionado empalma con tu horario de " . $horario['tipo']);
            }
        }
    }
    
    $conn->beginTransaction();
    
    // Si hay un horario actual, primero lo eliminamos
    if ($horario_actual) {
        $stmt = $conn->prepare("DELETE FROM alumno_horario WHERE alumno_id = ? AND horario_id = ?");
        $stmt->execute([$alumno_id, $horario_actual]);
        
        // Decrementar cupo del horario anterior
        $stmt = $conn->prepare("UPDATE horarios SET cupo_actual = cupo_actual - 1 WHERE id = ?");
        $stmt->execute([$horario_actual]);
    }
    
    // Asignar nuevo horario
    $stmt = $conn->prepare("INSERT INTO alumno_horario (alumno_id, horario_id) VALUES (?, ?)");
    $stmt->execute([$alumno_id, $horario_id]);
    
    // Incrementar cupo del nuevo horario
    $stmt = $conn->prepare("UPDATE horarios SET cupo_actual = cupo_actual + 1 WHERE id = ?");
    $stmt->execute([$horario_id]);
    
    // Actualizar el grupo correspondiente en la tabla alumnos
    $campo_grupo = '';
    switch ($tipo) {
        case 'ingles':
            $campo_grupo = 'grupo';
            break;
        case 'taller':
            $campo_grupo = 'grupo_taller';
            break;
        case 'deporte':
            $campo_grupo = 'grupo_deportes';
            break;
    }
    
    if (!empty($campo_grupo)) {
        $stmt = $conn->prepare("UPDATE alumnos SET $campo_grupo = ? WHERE id = ?");
        $stmt->execute([$nuevo_horario['grupo'], $alumno_id]);
    }
    
    // Registrar en bitácora
    $accion = $horario_actual ? 'Cambio de horario de ' . $tipo : 'Selección de horario de ' . $tipo;
    $detalles = $horario_actual ? 
        "Cambio desde horario ID $horario_actual a horario ID $horario_id" : 
        json_encode($nuevo_horario, JSON_PRETTY_PRINT);
    
    registrarBitacoraAlumno(
        $alumno_id,
        $expediente,
        $nombre_completo,
        $accion,
        $tipo,
        $horario_id,
        $detalles
    );
    
    $conn->commit();
    
    $_SESSION['mensaje_exito'] = "Horario de " . ucfirst($tipo) . " actualizado correctamente";
    header("Location: perfil.php?exito=Horario+actualizado+correctamente");
    
} catch(PDOException $e) {
    if (isset($conn) && $conn->inTransaction()) {
        $conn->rollBack();
    }
    header("Location: perfil.php?error=Error+al+actualizar+el+horario:+".urlencode($e->getMessage()));
} catch(Exception $e) {
    if (isset($conn) && $conn->inTransaction()) {
        $conn->rollBack();
    }
    header("Location: perfil.php?error=".urlencode($e->getMessage()));
}
?>