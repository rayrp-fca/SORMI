<?php
// funciones.php
// Funciones auxiliares para el sistema

function obtenerSeleccionesAlumno($conn, $expediente) {
    try {
        $stmt = $conn->prepare("
            SELECT sa.*, m.nombre as materia_nombre, h.horario, p.nombre as profesor_nombre
            FROM selecciones_alumnos sa
            LEFT JOIN materias m ON sa.materia_id = m.id
            LEFT JOIN horarios h ON sa.horario_id = h.id
            LEFT JOIN profesores p ON h.profesor_id = p.id
            WHERE sa.expediente = ? AND sa.estado = 'activo'
            ORDER BY sa.fecha_seleccion DESC
        ");
        $stmt->execute([$expediente]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        error_log("Error al obtener selecciones: " . $e->getMessage());
        return [];
    }
}

function obtenerInfoAlumno($conn, $expediente) {
    try {
        $stmt = $conn->prepare("SELECT * FROM alumnos WHERE expediente = ?");
        $stmt->execute([$expediente]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        error_log("Error al obtener información del alumno: " . $e->getMessage());
        return null;
    }
}
?>