<?php
// funciones_bitacora.php
// Funciones para registrar en la bitácora de alumnos

/**
 * Registra una acción en la bitácora de alumnos
 * 
 * @param PDO $conn Conexión a la base de datos
 * @param int $alumno_id ID del alumno
 * @param string $expediente Número de expediente
 * @param string $nombre_completo Nombre completo del alumno
 * @param string $accion Acción realizada (ej: "Cambio de horario", "Descarga de PDF")
 * @param string|null $tipo_horario Tipo de horario (ingles/taller/deporte)
 * @param int|null $horario_id ID del horario relacionado
 * @param string|null $detalles Detalles adicionales en formato texto
 * @return bool True si se registró correctamente, False si hubo error
 */
function registrarBitacoraAlumno($conn, $alumno_id, $expediente, $nombre_completo, $accion, $tipo_horario = null, $horario_id = null, $detalles = null) {
    try {
        // Obtener dirección IP del usuario
        $ip_registro = $_SERVER['REMOTE_ADDR'] ?? 'Desconocida';
        
        // Si está detrás de un proxy, obtener la IP real
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip_registro = $_SERVER['HTTP_X_FORWARDED_FOR'];
        } elseif (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip_registro = $_SERVER['HTTP_CLIENT_IP'];
        }
        
        $stmt = $conn->prepare("INSERT INTO bitacora_alumnos 
                              (alumno_id, expediente, nombre_completo, accion, tipo_horario, horario_id, detalles, ip_registro, fecha_registro) 
                              VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())");
        
        $stmt->execute([
            $alumno_id,
            $expediente,
            $nombre_completo,
            $accion,
            $tipo_horario,
            $horario_id,
            $detalles,
            $ip_registro
        ]);
        
        return true;
    } catch(PDOException $e) {
        error_log("Error al registrar en bitácora: " . $e->getMessage());
        return false;
    }
}

/**
 * Registra un cambio de horario específico con detalles completos
 * 
 * @param PDO $conn Conexión a la base de datos
 * @param int $alumno_id ID del alumno
 * @param string $expediente Número de expediente
 * @param string $nombre_completo Nombre completo
 * @param string $tipo_horario Tipo de horario (ingles/taller/deporte)
 * @param int|null $horario_anterior_id ID del horario anterior
 * @param int $horario_nuevo_id ID del nuevo horario
 * @param string|null $detalles_adicionales Detalles adicionales
 * @return bool True si se registró correctamente
 */
function registrarCambioHorario($conn, $alumno_id, $expediente, $nombre_completo, $tipo_horario, $horario_anterior_id, $horario_nuevo_id, $detalles_adicionales = null) {
    try {
        $detalles = "CAMBIO DE HORARIO\n";
        $detalles .= "================\n";
        
        // Información del horario anterior
        if ($horario_anterior_id) {
            $stmt = $conn->prepare("SELECT nombre, tipo, grupo, maestro, dias, hora_inicio, hora_fin, salon FROM horarios WHERE id = ?");
            $stmt->execute([$horario_anterior_id]);
            $horario_anterior = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($horario_anterior) {
                $detalles .= "\nHORARIO ANTERIOR (ID: {$horario_anterior_id}):\n";
                $detalles .= "• Tipo: " . ($horario_anterior['tipo'] ?? 'N/A') . "\n";
                $detalles .= "• Nombre: " . ($horario_anterior['nombre'] ?? 'N/A') . "\n";
                $detalles .= "• Grupo: " . ($horario_anterior['grupo'] ?? 'N/A') . "\n";
                $detalles .= "• Maestro: " . ($horario_anterior['maestro'] ?? 'N/A') . "\n";
                $detalles .= "• Días: " . ($horario_anterior['dias'] ?? 'N/A') . "\n";
                $detalles .= "• Horario: " . ($horario_anterior['hora_inicio'] ?? 'N/A') . " a " . ($horario_anterior['hora_fin'] ?? 'N/A') . "\n";
                $detalles .= "• Salón: " . ($horario_anterior['salon'] ?? 'N/A') . "\n";
            } else {
                $detalles .= "\nHorario anterior ID: {$horario_anterior_id} (no encontrado en sistema)\n";
            }
        } else {
            $detalles .= "\nNo tenía horario anterior asignado\n";
        }
        
        // Información del nuevo horario
        $stmt = $conn->prepare("SELECT nombre, tipo, grupo, maestro, dias, hora_inicio, hora_fin, salon FROM horarios WHERE id = ?");
        $stmt->execute([$horario_nuevo_id]);
        $horario_nuevo = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($horario_nuevo) {
            $detalles .= "\nNUEVO HORARIO (ID: {$horario_nuevo_id}):\n";
            $detalles .= "• Tipo: " . ($horario_nuevo['tipo'] ?? 'N/A') . "\n";
            $detalles .= "• Nombre: " . ($horario_nuevo['nombre'] ?? 'N/A') . "\n";
            $detalles .= "• Grupo: " . ($horario_nuevo['grupo'] ?? 'N/A') . "\n";
            $detalles .= "• Maestro: " . ($horario_nuevo['maestro'] ?? 'N/A') . "\n";
            $detalles .= "• Días: " . ($horario_nuevo['dias'] ?? 'N/A') . "\n";
            $detalles .= "• Horario: " . ($horario_nuevo['hora_inicio'] ?? 'N/A') . " a " . ($horario_nuevo['hora_fin'] ?? 'N/A') . "\n";
            $detalles .= "• Salón: " . ($horario_nuevo['salon'] ?? 'N/A') . "\n";
        } else {
            $detalles .= "\nNuevo horario ID: {$horario_nuevo_id} (no encontrado en sistema)\n";
        }
        
        // Detalles adicionales
        if ($detalles_adicionales) {
            $detalles .= "\nDETALLES ADICIONALES:\n";
            $detalles .= $detalles_adicionales . "\n";
        }
        
        $detalles .= "\nFecha del cambio: " . date('d/m/Y H:i:s');
        
        return registrarBitacoraAlumno(
            $conn,
            $alumno_id,
            $expediente,
            $nombre_completo,
            'Cambio de horario',
            $tipo_horario,
            $horario_nuevo_id,
            $detalles
        );
    } catch(PDOException $e) {
        error_log("Error al registrar cambio de horario: " . $e->getMessage());
        return false;
    }
}

/**
 * Registra la selección inicial de un horario
 * 
 * @param PDO $conn Conexión a la base de datos
 * @param int $alumno_id ID del alumno
 * @param string $expediente Número de expediente
 * @param string $nombre_completo Nombre completo
 * @param string $tipo_horario Tipo de horario (ingles/taller/deporte)
 * @param int $horario_id ID del horario seleccionado
 * @return bool True si se registró correctamente
 */
function registrarSeleccionHorario($conn, $alumno_id, $expediente, $nombre_completo, $tipo_horario, $horario_id) {
    try {
        $detalles = "SELECCIÓN INICIAL DE HORARIO\n";
        $detalles .= "============================\n";
        
        // Información del horario seleccionado
        $stmt = $conn->prepare("SELECT nombre, tipo, grupo, maestro, dias, hora_inicio, hora_fin, salon FROM horarios WHERE id = ?");
        $stmt->execute([$horario_id]);
        $horario = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($horario) {
            $detalles .= "\nHORARIO SELECCIONADO (ID: {$horario_id}):\n";
            $detalles .= "• Tipo: " . ($horario['tipo'] ?? 'N/A') . "\n";
            $detalles .= "• Nombre: " . ($horario['nombre'] ?? 'N/A') . "\n";
            $detalles .= "• Grupo: " . ($horario['grupo'] ?? 'N/A') . "\n";
            $detalles .= "• Maestro: " . ($horario['maestro'] ?? 'N/A') . "\n";
            $detalles .= "• Días: " . ($horario['dias'] ?? 'N/A') . "\n";
            $detalles .= "• Horario: " . ($horario['hora_inicio'] ?? 'N/A') . " a " . ($horario['hora_fin'] ?? 'N/A') . "\n";
            $detalles .= "• Salón: " . ($horario['salon'] ?? 'N/A') . "\n";
        }
        
        $detalles .= "\nFecha de selección: " . date('d/m/Y H:i:s');
        
        return registrarBitacoraAlumno(
            $conn,
            $alumno_id,
            $expediente,
            $nombre_completo,
            'Selección de horario',
            $tipo_horario,
            $horario_id,
            $detalles
        );
    } catch(PDOException $e) {
        error_log("Error al registrar selección de horario: " . $e->getMessage());
        return false;
    }
}

/**
 * Registra la descarga de un PDF
 * 
 * @param PDO $conn Conexión a la base de datos
 * @param int $alumno_id ID del alumno
 * @param string $expediente Número de expediente
 * @param string $nombre_completo Nombre completo
 * @param array $horarios Horarios asignados al alumno
 * @return bool True si se registró correctamente
 */
function registrarDescargaPDF($conn, $alumno_id, $expediente, $nombre_completo, $horarios) {
    try {
        $detalles = "DESCARGA DE CONFIRMACIÓN EN PDF\n";
        $detalles .= "================================\n\n";
        
        // Resumen de horarios
        $detalles .= "HORARIOS ASIGNADOS:\n";
        foreach ($horarios as $tipo => $horario) {
            if ($horario) {
                $detalles .= "\n• " . strtoupper($tipo) . ":\n";
                $detalles .= "  - ID: " . ($horario['id'] ?? 'N/A') . "\n";
                $detalles .= "  - Nombre: " . ($horario['nombre'] ?? 'N/A') . "\n";
                $detalles .= "  - Maestro: " . ($horario['maestro'] ?? 'N/A') . "\n";
                $detalles .= "  - Días: " . ($horario['dias'] ?? 'N/A') . "\n";
                $detalles .= "  - Horario: " . ($horario['hora_inicio'] ?? 'N/A') . " a " . ($horario['hora_fin'] ?? 'N/A') . "\n";
                $detalles .= "  - Salón: " . ($horario['salon'] ?? 'N/A') . "\n";
            }
        }
        
        $detalles .= "\nFecha de descarga: " . date('d/m/Y H:i:s');
        $detalles .= "\nArchivo generado: confirmacion_horarios_" . $expediente . ".pdf";
        
        return registrarBitacoraAlumno(
            $conn,
            $alumno_id,
            $expediente,
            $nombre_completo,
            'Descarga de PDF',
            null,
            null,
            $detalles
        );
    } catch(PDOException $e) {
        error_log("Error al registrar descarga de PDF: " . $e->getMessage());
        return false;
    }
}
?>