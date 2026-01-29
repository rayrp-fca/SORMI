<?php
session_start();
date_default_timezone_set('America/Mexico_City');

// Verificar si el usuario está logueado
if (!isset($_SESSION['alumno_id'])) {
    header("Location: login.php");
    exit();
}

require 'conexion.php';
require('fpdf/fpdf.php');

// Incluir funciones de bitácora si existen
if (file_exists('funciones_bitacora.php')) {
    require 'funciones_bitacora.php';
}

// Verificar variables de sesión requeridas
$required_session_vars = ['alumno_id'];
foreach ($required_session_vars as $var) {
    if (!isset($_SESSION[$var])) {
        header("Location: login.php");
        exit();
    }
}

// Función para registrar en bitácora (si no existe en otro archivo)
if (!function_exists('registrarBitacoraAlumno')) {
    function registrarBitacoraAlumno($alumno_id, $expediente, $nombre_completo, $accion, $tipo_horario = null, $horario_id = null, $detalles = null) {
        global $conn;
        
        try {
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
}

// Función para verificar y sincronizar horarios entre alumno_horario y alumnos
function sincronizarHorariosAlumno($conn, $alumno_id) {
    try {
        // Obtener horarios desde alumno_horario
        $stmt = $conn->prepare("SELECT h.tipo, h.grupo FROM alumno_horario ah 
                              JOIN horarios h ON ah.horario_id = h.id 
                              WHERE ah.alumno_id = ?");
        $stmt->execute([$alumno_id]);
        $horarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Preparar actualización
        $updates = [
            'grupo' => NULL,
            'grupo_taller' => NULL,
            'grupo_deportes' => NULL
        ];
        
        foreach ($horarios as $horario) {
            switch ($horario['tipo']) {
                case 'ingles':
                    $updates['grupo'] = $horario['grupo'];
                    break;
                case 'taller':
                    $updates['grupo_taller'] = $horario['grupo'];
                    break;
                case 'deporte':
                    $updates['grupo_deportes'] = $horario['grupo'];
                    break;
            }
        }
        
        // Actualizar tabla alumnos
        $stmt = $conn->prepare("UPDATE alumnos SET 
                              grupo = ?, 
                              grupo_taller = ?, 
                              grupo_deportes = ? 
                              WHERE id = ?");
        $stmt->execute([
            $updates['grupo'],
            $updates['grupo_taller'],
            $updates['grupo_deportes'],
            $alumno_id
        ]);
        
        return true;
    } catch(PDOException $e) {
        error_log("Error sincronizando horarios: " . $e->getMessage());
        return false;
    }
}

// Obtener datos COMPLETOS del alumno desde la base de datos
try {
    $stmt = $conn->prepare("SELECT * FROM alumnos WHERE id = ?");
    $stmt->execute([$_SESSION['alumno_id']]);
    $alumno = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$alumno) {
        session_destroy();
        header("Location: login.php");
        exit();
    }
    
    // Mantener compatibilidad con la sesión
    $_SESSION['expediente'] = $alumno['expediente'];
    $_SESSION['apellidos'] = $alumno['apellidos'];
    $_SESSION['nombres'] = $alumno['nombres'];
    $_SESSION['email'] = $alumno['email'];
    $_SESSION['carrera'] = $alumno['carrera'];
    $_SESSION['semestre'] = $alumno['semestre'];
    $_SESSION['nivel_ingles'] = $alumno['nivel_ingles'];
    
} catch(PDOException $e) {
    die("Error al cargar datos del alumno: " . $e->getMessage());
}

// Sincronizar horarios para asegurar consistencia
sincronizarHorariosAlumno($conn, $alumno['id']);

// Determinar si el alumno es de 1° o 2° semestre
$es_primeros_semestres = ($alumno['semestre'] == 1 || $alumno['semestre'] == 2);

// Obtener todos los horarios asignados del alumno
$horarios_asignados = [
    'ingles' => null,
    'taller' => null,
    'deporte' => null
];

try {
    $stmt = $conn->prepare("SELECT h.* FROM alumno_horario ah 
                          JOIN horarios h ON ah.horario_id = h.id 
                          WHERE ah.alumno_id = ?");
    $stmt->execute([$alumno['id']]);
    
    while ($horario = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $horarios_asignados[$horario['tipo']] = $horario;
    }
    
} catch(PDOException $e) {
    $error_horarios = "Error al verificar horarios asignados: " . $e->getMessage();
}

// Función para verificar empalmes de horarios
function horariosEmpalman($horario1, $horario2) {
    if ($horario1['dias'] != $horario2['dias']) {
        return false;
    }
    
    $horaInicio1 = strtotime($horario1['hora_inicio']);
    $horaFin1 = strtotime($horario1['hora_fin']);
    $horaInicio2 = strtotime($horario2['hora_inicio']);
    $horaFin2 = strtotime($horario2['hora_fin']);
    
    return ($horaInicio1 < $horaFin2) && ($horaInicio2 < $horaFin1);
}

// Verificar si el alumno marcó que reprobó inglés
$reprobo_ingles = isset($_POST['reprobo_ingles']) && $_POST['reprobo_ingles'] == '1';
$opcion_reprobado = isset($_POST['opcion_reprobado']) ? $_POST['opcion_reprobado'] : '';

// Obtener horarios disponibles de taller y deporte
$talleres_disponibles = [];
$deportes_disponibles = [];
if ($es_primeros_semestres) {
    try {
        // Talleres disponibles
        $sql = "SELECT h.* FROM horarios h
                WHERE h.tipo = 'taller' AND h.cupo_actual < h.cupo_maximo
                AND h.nivel = ?";
        
        if ($horarios_asignados['taller']) {
            $sql .= " AND h.id != ?";
            $params = [$alumno['semestre'], $horarios_asignados['taller']['id']];
            $stmt = $conn->prepare($sql);
            $stmt->execute($params);
        } else {
            $params = [$alumno['semestre']];
            $stmt = $conn->prepare($sql);
            $stmt->execute($params);
        }
        $talleres_todos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($talleres_todos as $taller) {
            $valido = true;
            
            if ($horarios_asignados['ingles'] && horariosEmpalman($taller, $horarios_asignados['ingles'])) {
                $valido = false;
            }
            
            if ($horarios_asignados['deporte'] && horariosEmpalman($taller, $horarios_asignados['deporte'])) {
                $valido = false;
            }
            
            if ($valido) {
                $talleres_disponibles[] = $taller;
            }
        }
        
        // Deportes disponibles
        $sql = "SELECT h.* FROM horarios h
                WHERE h.tipo = 'deporte' AND h.cupo_actual < h.cupo_maximo
                AND h.nivel = ?";
        
        if ($horarios_asignados['deporte']) {
            $sql .= " AND h.id != ?";
            $params = [$alumno['semestre'], $horarios_asignados['deporte']['id']];
            $stmt = $conn->prepare($sql);
            $stmt->execute($params);
        } else {
            $params = [$alumno['semestre']];
            $stmt = $conn->prepare($sql);
            $stmt->execute($params);
        }
        $deportes_todos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($deportes_todos as $deporte) {
            $valido = true;
            
            if ($horarios_asignados['ingles'] && horariosEmpalman($deporte, $horarios_asignados['ingles'])) {
                $valido = false;
            }
            
            if ($horarios_asignados['taller'] && horariosEmpalman($deporte, $horarios_asignados['taller'])) {
                $valido = false;
            }
            
            if ($valido) {
                $deportes_disponibles[] = $deporte;
            }
        }
        
    } catch(PDOException $e) {
        $error_horarios = "Error al cargar los horarios de taller/deporte disponibles: " . $e->getMessage();
    }
}

// Obtener horarios disponibles de inglés
$horarios_disponibles = [];
$horarios_extraordinario = [];
$nivel_a_mostrar = $alumno['nivel_ingles'];

if ($alumno['nivel_ingles'] > 0) {
    try {
        if ($reprobo_ingles && $opcion_reprobado == 'recursar' && $alumno['nivel_ingles'] > 1) {
            $nivel_a_mostrar = $alumno['nivel_ingles'] - 1;
        }
        elseif ($reprobo_ingles && $opcion_reprobado == 'extraordinario') {
            $nivel_a_mostrar = $alumno['nivel_ingles'];
        }
        
        $sql = "SELECT h.* FROM horarios h
                WHERE h.nivel = ? AND h.tipo = 'ingles'
                AND h.cupo_actual < h.cupo_maximo";
        
        if ($horarios_asignados['ingles']) {
            $sql .= " AND h.id != ?";
            $params = [$nivel_a_mostrar, $horarios_asignados['ingles']['id']];
        } else {
            $params = [$nivel_a_mostrar];
        }
        
        $sql .= " ORDER BY h.hora_inicio";
        
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        $horarios_todos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($horarios_todos as $horario) {
            $valido = true;
            
            if ($horarios_asignados['taller'] && horariosEmpalman($horario, $horarios_asignados['taller'])) {
                $valido = false;
            }
            
            if ($horarios_asignados['deporte'] && horariosEmpalman($horario, $horarios_asignados['deporte'])) {
                $valido = false;
            }
            
            if ($valido) {
                $horarios_disponibles[] = $horario;
            }
        }
        
        if ($reprobo_ingles && $alumno['nivel_ingles'] > 1) {
            $sql_extra = "SELECT h.* FROM horarios h
                          WHERE h.nivel = ? AND h.tipo = 'ingles'
                          AND h.cupo_actual < h.cupo_maximo";
            
            if ($horarios_asignados['ingles']) {
                $sql_extra .= " AND h.id != ?";
                $params_extra = [$alumno['nivel_ingles'], $horarios_asignados['ingles']['id']];
            } else {
                $params_extra = [$alumno['nivel_ingles']];
            }
            
            $sql_extra .= " ORDER BY h.hora_inicio";
            
            $stmt_extra = $conn->prepare($sql_extra);
            $stmt_extra->execute($params_extra);
            $horarios_extra_todos = $stmt_extra->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($horarios_extra_todos as $horario) {
                $valido = true;
                
                if ($horarios_asignados['taller'] && horariosEmpalman($horario, $horarios_asignados['taller'])) {
                    $valido = false;
                }
                
                if ($horarios_asignados['deporte'] && horariosEmpalman($horario, $horarios_asignados['deporte'])) {
                    $valido = false;
                }
                
                if ($valido) {
                    $horarios_extraordinario[] = $horario;
                }
            }
        }
        
    } catch(PDOException $e) {
        $error_horarios = "Error al cargar los horarios de inglés disponibles: " . $e->getMessage();
    }
}

// Clase PDF modificada sin usar transparencias
class PDF extends FPDF {
    function Header() {
        // Encabezado con colores institucionales
        $this->SetFillColor(255, 255, 255); //rgb(255, 255, 255)
        $this->SetTextColor(0, 88, 80);
        $this->SetFont('Arial', 'B', 12);
        $this->Cell(0, 10, $this->convertText('UNIVERSIDAD AUTÓNOMA DE QUERÉTARO'), 0, 1, 'C', true);
        $this->Cell(0, 10, $this->convertText('FACULTAD DE CONTADURÍA Y ADMINISTRACIÓN - CU'), 0, 1, 'C', true);
        
        // Logos
        $this->Image('img/logo_uaq.png', 10, 12, 25);
        $this->Image('img/logo_FCA.jpeg', 175, 10, 25);
        
        // Título principal
        $this->SetTextColor(205, 222, 0); // #CDDE00
        $this->SetFont('Arial', 'B', 16);
        $this->Cell(0, 10, $this->convertText('CONFIRMACIÓN OFICIAL DE HORARIOS 2025-2'), 0, 1, 'C');
        $this->Ln(5);
        
        // Línea decorativa
        $this->SetDrawColor(205, 222, 0);
        $this->SetLineWidth(0.5);
        $this->Line(10, $this->GetY(), 200, $this->GetY());
        $this->Ln(10);
    }
    
    function Footer() {
        $this->SetY(-15);
        $this->SetFillColor(0, 88, 80);
        $this->SetTextColor(255, 255, 255);
        $this->SetFont('Arial', 'I', 8);
        $this->Cell(0, 10, $this->convertText('FCA UAQ - SORMI - Página '.$this->PageNo().'/{nb}'), 0, 0, 'C', true);
    }
    
    public function convertText($text) {
        if (!is_string($text)) {
            return '';
        }
        $converted = @iconv('UTF-8', 'windows-1252//TRANSLIT', $text);
        if ($converted === false) {
            $converted = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $text);
        }
        return $converted ?: $text;
    }
    
    function Cell($w, $h = 0, $txt = '', $border = 0, $ln = 0, $align = '', $fill = false, $link = '') {
        parent::Cell($w, $h, $this->convertText($txt), $border, $ln, $align, $fill, $link);
    }
    
    function SectionTitle($title) {
        $this->SetFillColor(0, 88, 80);
        $this->SetTextColor(255, 255, 255);
        $this->SetFont('Arial', 'B', 12);
        $this->Cell(0, 10, $this->convertText($title), 0, 1, 'L', true);
        $this->SetTextColor(0, 0, 0);
    }
}

function generarPDF($alumno, $horarios) {
    if (!$alumno || !$horarios) {
        die("Error: Datos del alumno o horarios no disponibles");
    }
    
    global $conn;
    
    // ============ REGISTRAR EN BITÁCORA ============
    try {
        // Usar función de bitácora si existe
        if (function_exists('registrarBitacoraAlumno')) {
            $detalles = "DESCARGA DE CONFIRMACIÓN EN PDF\n";
            $detalles .= "Fecha: " . date('d/m/Y H:i:s') . "\n\n";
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
            
            registrarBitacoraAlumno(
                $alumno['id'],
                $alumno['expediente'],
                $alumno['nombres'] . ' ' . $alumno['apellidos'],
                'Descarga de PDF de horarios',
                null,
                null,
                $detalles
            );
        } else {
            // Registrar directamente
            $detalles = "Descarga de confirmación en PDF\n";
            $detalles .= "Fecha: " . date('d/m/Y H:i:s') . "\n";
            $detalles .= "Horarios: " . json_encode($horarios, JSON_PRETTY_PRINT);
            
            $stmt = $conn->prepare("INSERT INTO bitacora_alumnos 
                                  (alumno_id, expediente, nombre_completo, accion, tipo_horario, horario_id, detalles, ip_registro, fecha_registro) 
                                  VALUES (?, ?, ?, 'Descarga de PDF', NULL, NULL, ?, ?, NOW())");
            
            $ip_registro = $_SERVER['REMOTE_ADDR'] ?? 'Desconocida';
            $stmt->execute([
                $alumno['id'],
                $alumno['expediente'],
                $alumno['nombres'] . ' ' . $alumno['apellidos'],
                $detalles,
                $ip_registro
            ]);
        }
    } catch(Exception $e) {
        // No interrumpir la generación del PDF si falla el registro
        error_log("Error al registrar descarga de PDF: " . $e->getMessage());
    }
    // ============ FIN REGISTRO BITÁCORA ============
    
    $pdf = new PDF();
    $pdf->AliasNbPages();
    $pdf->AddPage();
    
    // Datos del alumno
    $pdf->SectionTitle('DATOS DEL ALUMNO');
    $pdf->SetFont('Arial', '', 12);
    
    $pdf->Cell(0, 10, $pdf->convertText('Nombre: ' . $alumno['nombres'] . ' ' . $alumno['apellidos']), 0, 1);
    $pdf->Cell(0, 10, $pdf->convertText('Expediente: ' . $alumno['expediente']), 0, 1);
    $pdf->Cell(0, 10, $pdf->convertText('Carrera: ' . $alumno['carrera']), 0, 1);
    $pdf->Cell(0, 10, $pdf->convertText('Semestre: ' . $alumno['semestre']), 0, 1);
    
    if ($alumno['nivel_ingles'] > 0) {
        $pdf->Cell(0, 10, $pdf->convertText('Nivel de Inglés: ' . $alumno['nivel_ingles']), 0, 1);
    }
    
    $pdf->Ln(10);
    
    // Mensaje en rojo
    $pdf->SetTextColor(255, 0, 0);
    $pdf->SetFont('Arial', 'I', 10);
    $pdf->Cell(0, 10, $pdf->convertText('*Horarios sujetos a cambios sin previo aviso'), 0, 1, 'C');
    $pdf->SetTextColor(0, 0, 0);
    $pdf->SetFont('Arial', '', 12);
    
    $pdf->Ln(10);
    
    // Mostrar horarios asignados
    foreach ($horarios as $tipo => $horario) {
        if ($horario) {
            switch ($tipo) {
                case 'taller':
                    $pdf->SectionTitle('HORARIO DE TALLER');
                    $pdf->SetFont('Arial', '', 12);
                    $pdf->Cell(5, 10, '', 0, 0);
                    $pdf->Cell(0, 10, $pdf->convertText('   Taller: ' . $horario['nombre']), 0, 1);
                    break;
                case 'deporte':
                    $pdf->SectionTitle('HORARIO DE DEPORTE');
                    $pdf->SetFont('Arial', '', 12);
                    $pdf->Cell(5, 10, '', 0, 0);
                    $pdf->Cell(0, 10, $pdf->convertText('    Deporte: ' . $horario['nombre']), 0, 1);
                    break;
                case 'ingles':
                    $pdf->SectionTitle('HORARIO DE INGLÉS');
                    $pdf->SetFont('Arial', '', 12);
                    $pdf->Cell(5, 10, '', 0, 0);
                    $pdf->Cell(0, 10, $pdf->convertText('   Nivel: Inglés ' . $horario['nivel']), 0, 1);
                    break;
            }
            
            $pdf->Cell(5, 10, '', 0, 0);
            $pdf->Cell(0, 10, $pdf->convertText('   Instructor: ' . $horario['maestro']), 0, 1);
            $pdf->Cell(5, 10, '', 0, 0);
            $pdf->Cell(0, 10, $pdf->convertText('   Días: ' . $horario['dias']), 0, 1);
            $pdf->Cell(5, 10, '', 0, 0);
            $pdf->Cell(0, 10, $pdf->convertText('   Horario: ' . $horario['hora_inicio'] . ' a ' . $horario['hora_fin']), 0, 1);
            $pdf->Cell(5, 10, '', 0, 0);
            $pdf->Cell(0, 10, $pdf->convertText('   Lugar: ' . $horario['salon']), 0, 1);
            $pdf->Ln(10);
        }
    }
    
    // Mensaje final
    $pdf->SetTextColor(255, 0, 0);
    $pdf->SetFont('Arial', 'I', 10);
    $pdf->Cell(0, 10, $pdf->convertText('*Horarios sujetos a cambios sin previo aviso'), 0, 1, 'C');
    $pdf->SetTextColor(0, 0, 0);
    
    // Fecha y hora
    $fechaHora = new DateTime('now', new DateTimeZone('America/Mexico_City'));
    $pdf->SetFont('Arial', 'I', 10);
    $pdf->Cell(0, 10, $pdf->convertText('Fecha y hora de registro: ' . $fechaHora->format('d/m/Y H:i:s')), 0, 1);
    
    $pdf->Output('D', 'confirmacion_horarios_' . $alumno['expediente'] . '.pdf');
    exit;
}

if (isset($_GET['generar_pdf']) && isset($alumno) && isset($horarios_asignados)) {
    while (ob_get_level()) {
        ob_end_clean();
    }
    generarPDF($alumno, $horarios_asignados);
    exit;
}
?>  
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Perfil - FCA UAQ</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        
        body {
            font-family: 'Arial', sans-serif;
            line-height: 1.6;
            background-color: #f4f4f4;
            color: #333;
            padding: 20px;
        }
        
        .header {
            background-color: #fff;
            padding: 20px 0;
            text-align: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            border-radius: 8px;
        }
        
        .logos {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 30px;
            margin-bottom: 20px;
        }
        
        .logo-img {
            height: 80px;
            object-fit: contain;
        }
        
        h1 {
            color: rgb(5, 105, 110);
            text-align: center;
            margin-bottom: 10px;
            font-size: 24px;
        }
        
        .container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 20px;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        
        .profile-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
        }
        
        .welcome-message {
            font-size: 18px;
            font-weight: bold;
            color: rgb(4, 115, 123);
        }
        
        .logout-btn {
            background-color: #d9534f;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            font-size: 14px;
            transition: background-color 0.3s;
        }
        
        .logout-btn:hover {
            background-color: #c9302c;
        }
        
        .profile-info {
            margin-top: 20px;
        }
        
        .info-row {
            display: flex;
            margin-bottom: 12px;
            padding-bottom: 12px;
            border-bottom: 1px solid #eee;
        }
        
        .info-label {
            font-weight: bold;
            width: 200px;
            color: #555;
        }
        
        .info-value {
            flex: 1;
        }
        
        .success-message {
            background-color: #dff0d8;
            color: #3c763d;
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
            border-left: 5px solid #3c763d;
        }
        
        .error-message {
            background-color: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
            border-left: 5px solid #721c24;
        }
        
        .horario-asignado-container {
            margin-top: 30px;
            padding: 20px;
            background-color: #f8f9fa;
            border-radius: 8px;
            border: 1px solid #dee2e6;
        }
        
        .horario-asignado-title {
            font-size: 20px;
            color: rgb(2, 88, 112);
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid rgb(3, 93, 107);
        }
        
        .horario-info {
            display: grid;
            grid-template-columns: 150px 1fr;
            gap: 10px;
            margin-bottom: 10px;
        }
        
        .horario-label {
            font-weight: bold;
            color: rgb(0, 90, 102);
        }
        
        .pdf-btn {
            background-color: #337ab7;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            transition: background-color 0.3s;
            display: block;
            width: auto;
            margin: 30px auto;
            text-align: center;
            text-decoration: none;
        }

        .pdf-btn:hover {
            background-color: #286090;
        }

        .pdf-btn i {
            margin-right: 8px;
        }        

        .horarios-container {
            margin-top: 30px;
        }
        
        .horarios-title {
            font-size: 20px;
            color: rgb(3, 104, 108);
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid rgb(2, 95, 109);
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
            margin-bottom: 20px;
        }
        
        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        
        th {
            background-color: rgb(5, 99, 114);
            color: white;
            position: sticky;
            top: 0;
        }
        
        tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        
        tr:hover {
            background-color: #f1f1f1;
        }
        
        .select-btn {
            background-color: #5cb85c;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            transition: background-color 0.3s;
            display: block;
            width: auto;
            margin: 20px auto 0;
        }
        
        .select-btn:hover {
            background-color: #4cae4c;
        }
        
        .change-btn {
            background-color: #f0ad4e;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            transition: background-color 0.3s;
            display: block;
            width: auto;
            margin: 20px auto 0;
        }
        
        .change-btn:hover {
            background-color: #ec971f;
        }
        
        @media (max-width: 768px) {
            .profile-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
            
            .info-row {
                flex-direction: column;
                gap: 5px;
            }
            
            .info-label {
                width: 100%;
            }
            
            .horario-info {
                grid-template-columns: 1fr;
                gap: 5px;
            }
            
            table {
                display: block;
                overflow-x: auto;
            }
        }
        
        .section-title {
            font-size: 20px;
            color: rgb(3, 104, 108);
            margin: 25px 0 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid rgb(2, 95, 109);
        }
        
        .no-horarios {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
            border-left: 4px solid #6c757d;
        }
        
        .reprobo-container {
            margin: 20px 0;
            padding: 15px;
            background-color: #f8f9fa;
            border-radius: 8px;
            border: 1px solid #dee2e6;
        }
        
        .reprobo-title {
            font-weight: bold;
            margin-bottom: 10px;
            color: #333;
        }
        
        .opciones-reprobo {
            margin-top: 10px;
            margin-left: 20px;
        }
        
        .opcion-radio {
            margin: 5px 0;
        }
        
        .submit-reprobo {
            background-color: #5bc0de;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 4px;
            cursor: pointer;
            margin-top: 10px;
            transition: background-color 0.3s;
        }
        
        .submit-reprobo:hover {
            background-color: #46b8da;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="logos">
            <img src="img/logo_universidad.jpeg" alt="Logo Universidad" class="logo-img">
            <img src="img/sormi1.png" alt="Sormi" class="logo-img">
            <img src="img/logo_FCA.jpeg" alt="Logo FCA" class="logo-img">
        </div>
        <h1>FCA - <?php echo htmlspecialchars($alumno['nombres'] . ' ' . $alumno['apellidos']); ?></h1>
    </div>
    
    <div class="container">
        <?php
        if (isset($_GET['exito'])) {
            echo '<div class="success-message">'.htmlspecialchars($_GET['exito']).'</div>';
        }
        if (isset($_GET['error'])) {
            echo '<div class="error-message">'.htmlspecialchars($_GET['error']).'</div>';
        }
        if (isset($error_horarios)) {
            echo '<div class="error-message">'.$error_horarios.'</div>';
        }
        ?>
        
        <div class="profile-header">
            <div class="welcome-message">
                Mi perfil
            </div>
            <a href="logout.php" class="logout-btn">Cerrar Sesión</a>
        </div>
        
        <div class="profile-info">
            <div class="info-row">
                <div class="info-label">Número de Expediente:</div>
                <div class="info-value"><?php echo htmlspecialchars($alumno['expediente']); ?></div>
            </div>
            
            <div class="info-row">
                <div class="info-label">Nombre Completo:</div>
                <div class="info-value"><?php echo htmlspecialchars($alumno['nombres'] . ' ' . $alumno['apellidos']); ?></div>
            </div>
            
            <div class="info-row">
                <div class="info-label">Correo Electrónico:</div>
                <div class="info-value"><?php echo htmlspecialchars($alumno['email']); ?></div>
            </div>
            
            <div class="info-row">
                <div class="info-label">Carrera:</div>
                <div class="info-value"><?php echo htmlspecialchars($alumno['carrera']); ?></div>
            </div>
            
            <div class="info-row">
                <div class="info-label">Semestre:</div>
                <div class="info-value"><?php echo htmlspecialchars($alumno['semestre']); ?></div>
            </div>
            
            <?php if ($alumno['nivel_ingles'] > 0): ?>
            <div class="info-row">
                <div class="info-label">Nivel de Inglés:</div>
                <div class="info-value">Nivel <?php echo htmlspecialchars($alumno['nivel_ingles']); ?></div>
            </div>
            <?php endif; ?>
        </div>
        <div>
            <b><i><u><label for="horarios_cambios" style="color: red;">*Horarios sujetos a cambios sin previo aviso</label></b></i></u>
        </div>
        


        <!-- Sección de horarios asignados -->
        <?php foreach ($horarios_asignados as $tipo => $horario): ?>
            <?php if ($horario): ?>
                <div class="horario-asignado-container">
                    <div class="horario-asignado-title">
                        <?php 
                        echo match($tipo) {
                            'ingles' => 'Horario de Inglés',
                            'taller' => 'Taller Asignado',
                            'deporte' => 'Deporte Asignado'
                        }; 
                        ?>
                    </div>
                    
                    <div class="horario-info">
                        <?php if ($tipo == 'ingles'): ?>
                            <div class="horario-label">Nivel:</div>
                            <div>Inglés <?php echo htmlspecialchars($horario['nivel']); ?></div>
                        <?php else: ?>
                            <div class="horario-label"><?php echo ucfirst($tipo); ?>:</div>
                            <div><?php echo htmlspecialchars($horario['nombre']); ?></div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="horario-info">
                        <div class="horario-label">Instructor:</div>
                        <div><?php echo htmlspecialchars($horario['maestro']); ?></div>
                    </div>
                    
                    <div class="horario-info">
                        <div class="horario-label">Días:</div>
                        <div><?php echo htmlspecialchars($horario['dias']); ?></div>
                    </div>
                    
                    <div class="horario-info">
                        <div class="horario-label">Horario:</div>
                        <div><?php echo htmlspecialchars($horario['hora_inicio'] . ' a ' . $horario['hora_fin']); ?></div>
                    </div>
                    
                    <div class="horario-info">
                        <div class="horario-label">Lugar:</div>
                        <div><?php echo htmlspecialchars($horario['salon']); ?></div>
                    </div>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>
        
        <!-- Descarga PDF -->
        <?php if ($alumno['nivel_ingles'] > 0 || $es_primeros_semestres): ?>
            <a href="?generar_pdf=1" class="pdf-btn">
                <i class="fas fa-file-pdf"></i> Descargar Confirmación en PDF
            </a>
        <?php endif; ?>
        
        <?php if ($es_primeros_semestres): ?>
            <!-- Talleres disponibles -->
            <?php if (!empty($talleres_disponibles)): ?>
                <div class="horarios-container">
                    <div class="section-title">
                        <?php echo $horarios_asignados['taller'] ? 'Talleres Alternativos' : 'Talleres Disponibles'; ?>
                    </div>
                    <form action="seleccionar_horario.php" method="POST" onsubmit="return confirm('¿Estás seguro de querer asignarte a este taller?');">
                        <input type="hidden" name="tipo" value="taller">
                        <?php if ($horarios_asignados['taller']): ?>
                            <input type="hidden" name="horario_actual" value="<?php echo $horarios_asignados['taller']['id']; ?>">
                        <?php endif; ?>
                        
                        <table>
                            <thead>
                                <tr>
                                    <th>Seleccionar</th>
                                    <th>Taller</th>
                                    <th>Instructor</th>
                                    <th>Días</th>
                                    <th>Horario</th>
                                    <th>Lugar</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($talleres_disponibles as $taller): ?>
                                <tr>
                                    <td>
                                        <input type="radio" name="horario_id" 
                                            value="<?php echo $taller['id']; ?>" 
                                            required
                                            <?php echo $taller === reset($talleres_disponibles) ? 'checked' : ''; ?>>
                                    </td>
                                    <td><?php echo htmlspecialchars($taller['nombre']); ?></td>
                                    <td><?php echo htmlspecialchars($taller['maestro']); ?></td>
                                    <td><?php echo htmlspecialchars($taller['dias']); ?></td>
                                    <td><?php echo htmlspecialchars($taller['hora_inicio'] . ' - ' . $taller['hora_fin']); ?></td>
                                    <td><?php echo htmlspecialchars($taller['salon']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <button type="submit" class="<?php echo $horarios_asignados['taller'] ? 'change-btn' : 'select-btn'; ?>">
                            <?php echo $horarios_asignados['taller'] ? 'Cambiar Taller' : 'Seleccionar Taller'; ?>
                        </button>
                    </form>
                </div>
            <?php elseif (!$horarios_asignados['taller']): ?>
                <div class="horarios-container">
                    <div class="section-title">Talleres Disponibles</div>
                    <div class="no-horarios">
                        No hay talleres disponibles en este momento.
                    </div>
                </div>
            <?php endif; ?>
<!-- Sección de horarios disponibles -->
        <?php if ($alumno['nivel_ingles'] > 0): ?>
            <?php if ($reprobo_ingles && $opcion_reprobado == 'recursar' && $alumno['nivel_ingles'] > 1): ?>
                <?php if (!empty($horarios_disponibles)): ?>
                    <b><i><u><label for="horarios_cambios" style="color: red;">*Horarios sujetos a cambios sin previo aviso</label></b></i></u>
                    <div class="horarios-container">
                        <div class="section-title">
                            <?php echo $horarios_asignados['ingles'] ? 'Horarios Alternativos de Inglés (Nivel '.($alumno['nivel_ingles'] - 1).')' : 'Horarios Disponibles de Inglés (Nivel '.($alumno['nivel_ingles'] - 1).') - Recursar'; ?>
                        </div>
                        <form action="seleccionar_horario.php" method="POST" onsubmit="return confirm('¿Estás seguro de querer asignarte a este horario de recursamiento?');">
                            <input type="hidden" name="tipo" value="ingles">
                            <input type="hidden" name="nivel_ingles" value="<?php echo $alumno['nivel_ingles'] - 1; ?>">
                            <?php if ($horarios_asignados['ingles']): ?>
                                <input type="hidden" name="horario_actual" value="<?php echo $horarios_asignados['ingles']['id']; ?>">
                            <?php endif; ?>
                            
                            <table>
                                <thead>
                                    <tr>
                                        <th>Seleccionar</th>
                                        <th>Nivel</th>
                                        <th>Maestro</th>
                                        <th>Días</th>
                                        <th>Horario</th>
                                        <th>Salón</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($horarios_disponibles as $horario): ?>
                                    <tr>
                                        <td>
                                            <input type="radio" name="horario_id" 
                                                value="<?php echo $horario['id']; ?>" 
                                                required
                                                <?php echo $horario === reset($horarios_disponibles) ? 'checked' : ''; ?>>
                                        </td>
                                        <td>Inglés <?php echo htmlspecialchars($horario['nivel']); ?></td>
                                        <td><?php echo htmlspecialchars($horario['maestro']); ?></td>
                                        <td><?php echo htmlspecialchars($horario['dias']); ?></td>
                                        <td><?php echo htmlspecialchars($horario['hora_inicio'] . ' - ' . $horario['hora_fin']); ?></td>
                                        <td><?php echo htmlspecialchars($horario['salon']); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                            <button type="submit" class="<?php echo $horarios_asignados['ingles'] ? 'change-btn' : 'select-btn'; ?>">
                                <?php echo $horarios_asignados['ingles'] ? 'Cambiar Horario de Inglés' : 'Seleccionar Horario de Inglés'; ?>
                            </button>
                        </form>
                    </div>
                <?php elseif (!$horarios_asignados['ingles']): ?>
                    <div class="horarios-container">
                        <div class="section-title">Horarios de Inglés (Nivel <?php echo $alumno['nivel_ingles'] - 1; ?>)</div>
                        <div class="no-horarios">
                            No hay horarios disponibles para el nivel <?php echo $alumno['nivel_ingles'] - 1; ?> de inglés en este momento.
                        </div>
                    </div>
                <?php endif; ?>
            
            <?php elseif ($reprobo_ingles && $opcion_reprobado == 'extraordinario'): ?>
                <?php if (!empty($horarios_extraordinario)): ?>
                    <div class="horarios-container">
                        <div class="section-title">
                            <?php echo $horarios_asignados['ingles'] ? 'Horarios Alternativos de Inglés (Extraordinario Nivel '.$alumno['nivel_ingles'].')' : 'Horarios Disponibles de Inglés (Extraordinario Nivel '.$alumno['nivel_ingles'].') - Sujeto a pasar examen extraordinario'; ?>
                        </div>
                        <form action="seleccionar_horario.php" method="POST" onsubmit="return confirm('¿Estás seguro de querer asignarte a este horario para extraordinario?');">
                            <input type="hidden" name="tipo" value="ingles">
                            <input type="hidden" name="nivel_ingles" value="<?php echo $alumno['nivel_ingles']; ?>">
                            <?php if ($horarios_asignados['ingles']): ?>
                                <input type="hidden" name="horario_actual" value="<?php echo $horarios_asignados['ingles']['id']; ?>">
                            <?php endif; ?>
                            
                            <table>
                                <thead>
                                    <tr>
                                        <th>Seleccionar</th>
                                        <th>Nivel</th>
                                        <th>Maestro</th>
                                        <th>Días</th>
                                        <th>Horario</th>
                                        <th>Salón</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($horarios_extraordinario as $horario): ?>
                                    <tr>
                                        <td>
                                            <input type="radio" name="horario_id" 
                                                value="<?php echo $horario['id']; ?>" 
                                                required
                                                <?php echo $horario === reset($horarios_extraordinario) ? 'checked' : ''; ?>>
                                        </td>
                                        <td>Inglés <?php echo htmlspecialchars($horario['nivel']); ?></td>
                                        <td><?php echo htmlspecialchars($horario['maestro']); ?></td>
                                        <td><?php echo htmlspecialchars($horario['dias']); ?></td>
                                        <td><?php echo htmlspecialchars($horario['hora_inicio'] . ' - ' . $horario['hora_fin']); ?></td>
                                        <td><?php echo htmlspecialchars($horario['salon']); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                            <button type="submit" class="<?php echo $horarios_asignados['ingles'] ? 'change-btn' : 'select-btn'; ?>">
                                <?php echo $horarios_asignados['ingles'] ? 'Cambiar Horario de Inglés' : 'Seleccionar Horario de Inglés'; ?>
                            </button>
                        </form>
                    </div>
                <?php elseif (!$horarios_asignados['ingles']): ?>
                    <div class="horarios-container">
                        <div class="section-title">Horarios de Inglés (Extraordinario Nivel <?php echo $alumno['nivel_ingles']; ?>)</div>
                        <div class="no-horarios">
                            No hay horarios disponibles para extraordinario del nivel <?php echo $alumno['nivel_ingles']; ?> de inglés en este momento.
                        </div>
                    </div>
                <?php endif; ?>
            
            <?php else: ?>
                <?php if (!empty($horarios_disponibles)): ?>
                    <div class="horarios-container">
                            <div>
                            <b><i><u><label for="horarios_cambios" style="color: red;">*Horarios sujetos a cambios sin previo aviso</label></b></i></u>
                            </div>
                        <div class="section-title">
                            <?php echo $horarios_asignados['ingles'] ? 'Horarios Alternativos de Inglés' : 'Horarios Disponibles de Inglés (Nivel '.($alumno['nivel_ingles']).')'; ?>
                        </div>
                        <form action="seleccionar_horario.php" method="POST" onsubmit="return confirm('¿Estás seguro de querer asignarte a este horario?');">
                            <input type="hidden" name="tipo" value="ingles">
                            <input type="hidden" name="nivel_ingles" value="<?php echo $alumno['nivel_ingles']; ?>">
                            <?php if ($horarios_asignados['ingles']): ?>
                                <input type="hidden" name="horario_actual" value="<?php echo $horarios_asignados['ingles']['id']; ?>">
                            <?php endif; ?>
                            
                            <table>
                                <thead>
                                    <tr>
                                        <th>Seleccionar</th>
                                        <th>Nivel</th>
                                        <th>Maestro</th>
                                        <th>Días</th>
                                        <th>Horario</th>
                                        <th>Salón</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($horarios_disponibles as $horario): ?>
                                    <tr>
                                        <td>
                                            <input type="radio" name="horario_id" 
                                                value="<?php echo $horario['id']; ?>" 
                                                required
                                                <?php echo $horario === reset($horarios_disponibles) ? 'checked' : ''; ?>>
                                        </td>
                                        <td>Inglés <?php echo htmlspecialchars($horario['nivel']); ?></td>
                                        <td><?php echo htmlspecialchars($horario['maestro']); ?></td>
                                        <td><?php echo htmlspecialchars($horario['dias']); ?></td>
                                        <td><?php echo htmlspecialchars($horario['hora_inicio'] . ' - ' . $horario['hora_fin']); ?></td>
                                        <td><?php echo htmlspecialchars($horario['salon']); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                            <button type="submit" class="<?php echo $horarios_asignados['ingles'] ? 'change-btn' : 'select-btn'; ?>">
                                <?php echo $horarios_asignados['ingles'] ? 'Cambiar Horario de Inglés' : 'Seleccionar Horario de Inglés'; ?>
                            </button>
                        </form>
                    </div>
                <?php elseif (!$horarios_asignados['ingles']): ?>
                    <div class="horarios-container">
                        <div class="section-title">Horarios de Inglés</div>
                        <div class="no-horarios">
                            No hay horarios disponibles para tu nivel de inglés en este momento.
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        <?php endif; ?>

            <!-- Deportes disponibles -->
            <?php if (!empty($deportes_disponibles)): ?>
                <div class="horarios-container">
                    <div class="section-title">
                        <?php echo $horarios_asignados['deporte'] ? 'Deportes Alternativos' : 'Deportes Disponibles'; ?>
                    </div>
                    <form action="seleccionar_horario.php" method="POST" onsubmit="return confirm('¿Estás seguro de querer asignarte a este deporte?');">
                        <input type="hidden" name="tipo" value="deporte">
                        <?php if ($horarios_asignados['deporte']): ?>
                            <input type="hidden" name="horario_actual" value="<?php echo $horarios_asignados['deporte']['id']; ?>">
                        <?php endif; ?>
                        
                        <table>
                            <thead>
                                <tr>
                                    <th>Seleccionar</th>
                                    <th>Deporte</th>
                                    <th>Instructor</th>
                                    <th>Días</th>
                                    <th>Horario</th>
                                    <th>Lugar</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($deportes_disponibles as $deporte): ?>
                                <tr>
                                    <td>
                                        <input type="radio" name="horario_id" 
                                            value="<?php echo $deporte['id']; ?>" 
                                            required
                                            <?php echo $deporte === reset($deportes_disponibles) ? 'checked' : ''; ?>>
                                    </td>
                                    <td><?php echo htmlspecialchars($deporte['nombre']); ?></td>
                                    <td><?php echo htmlspecialchars($deporte['maestro']); ?></td>
                                    <td><?php echo htmlspecialchars($deporte['dias']); ?></td>
                                    <td><?php echo htmlspecialchars($deporte['hora_inicio'] . ' - ' . $deporte['hora_fin']); ?></td>
                                    <td><?php echo htmlspecialchars($deporte['salon']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <button type="submit" class="<?php echo $horarios_asignados['deporte'] ? 'change-btn' : 'select-btn'; ?>">
                            <?php echo $horarios_asignados['deporte'] ? 'Cambiar Deporte' : 'Seleccionar Deporte'; ?>
                        </button>
                    </form>
                </div>
            <?php elseif (!$horarios_asignados['deporte']): ?>
                <div class="horarios-container">
                    <div class="section-title">Deportes Disponibles</div>
                    <div class="no-horarios">
                        No hay deportes disponibles en este momento.
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>        
        
        <div>
            <b><i><u><label for="horarios_cambios" style="color: red;">*Horarios sujetos a cambios sin previo aviso</label></b></i></u>
        </div>
    </div>
</body>
</html>