<?php
session_start();
require_once 'conexion.php';

// Verificar si el usuario está autenticado
if (!isset($_SESSION['alumno_id'])) {
    header('Location: login.php?error=Debes iniciar sesión primero');
    exit();
}

$alumno_id = $_SESSION['alumno_id'];

// Definir el ciclo escolar actual (ej: 2024-2025)
$ciclo_actual = '2026-1'; // -1
//$ciclo_actual = '2026-2'; // -2
// Opcional: Determinar ciclo automáticamente
// $ano_actual = date('Y');
// $mes_actual = date('m');
// $ciclo_actual = ($mes_actual >= 8) ? $ano_actual . '-' . ($ano_actual + 1) : ($ano_actual - 1) . '-' . $ano_actual;

// Obtener datos del alumno de ambas tablas
try {
    // Primero intentar obtener de alumnos_respaldo
    $query = "SELECT *, 
                     DATE_FORMAT(ultima_actualizacion, '%d/%m/%Y %H:%i') as fecha_actualizacion_formateada
              FROM alumnos_respaldo 
              WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->execute([$alumno_id]);
    $alumno = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$alumno) {
        // Si no existe en respaldo, intentar en alumnos
        $query = "SELECT *, 
                         DATE_FORMAT(ultima_actualizacion, '%d/%m/%Y %H:%i') as fecha_actualizacion_formateada
                  FROM alumnos 
                  WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->execute([$alumno_id]);
        $alumno = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$alumno) {
            session_destroy();
            header('Location: login.php?error=Usuario no encontrado');
            exit();
        }
    }
    
    // Guardar en sesión los datos actualizados
    $_SESSION['expediente'] = $alumno['expediente'];
    $_SESSION['nombres'] = $alumno['nombres'];
    $_SESSION['apellidos'] = $alumno['apellidos'];
    $_SESSION['email'] = $alumno['email'];
    $_SESSION['carrera'] = $alumno['carrera'];
    $_SESSION['semestre'] = $alumno['semestre'];
    $_SESSION['nivel_ingles'] = $alumno['nivel_ingles'];
    
} catch(PDOException $e) {
    die("Error al obtener datos: " . $e->getMessage());
}

// Definir las carreras especiales (8 niveles máximo)
$carreras_8_niveles = [
    'Actuaría',
    'Negocios y Comercio', 
    'Gestión y Desarrollo de Empresas Sociales'
];

// Definir los máximos para cada tipo de carrera
$es_carrera_8_niveles = in_array($alumno['carrera'], $carreras_8_niveles);
$max_semestres = $es_carrera_8_niveles ? 8 : 9;
$max_niveles = $es_carrera_8_niveles ? 8 : 9;

// Verificar si ya alcanzó alguno de los máximos
$alcanzo_max_semestres = ($alumno['semestre'] >= $max_semestres);
$alcanzo_max_niveles = ($alumno['nivel_ingles'] >= $max_niveles);
$mostrar_terminado = ($alcanzo_max_semestres || $alcanzo_max_niveles);

// Verificar si ya actualizó este ciclo
$ya_actualizo_ciclo = ($alumno['ciclo_actualizacion'] === $ciclo_actual);
$fecha_ultima_actualizacion = $alumno['fecha_actualizacion_formateada'] ?? null;

// Procesar el formulario si se envió
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    
    // Verificar que no haya alcanzado los máximos Y que no haya actualizado este ciclo
    if (!$alcanzo_max_semestres && !$alcanzo_max_niveles && !$ya_actualizo_ciclo) {
        $nuevo_semestre = $alumno['semestre'];
        $nuevo_nivel_ingles = $alumno['nivel_ingles'];
        
        if ($accion === 'siguiente') {
            $nuevo_semestre = min($alumno['semestre'] + 1, $max_semestres);
            $nuevo_nivel_ingles = min($alumno['nivel_ingles'] + 1, $max_niveles);
            
        } elseif ($accion === 'repetir') {
            $nuevo_semestre = min($alumno['semestre'] + 1, $max_semestres);
            $nuevo_nivel_ingles = $alumno['nivel_ingles']; // Mantiene el mismo nivel de inglés
        }
        
        // Solo actualizar si hay cambios y es una acción válida
        if (($accion === 'siguiente' || $accion === 'repetir') && 
            (($nuevo_semestre != $alumno['semestre']) || ($nuevo_nivel_ingles != $alumno['nivel_ingles']))) {
            
            // Actualizar en ambas tablas con fecha y ciclo
            try {
                $fecha_actual = date('Y-m-d H:i:s');
                
                // Actualizar tabla alumnos
                $update_query = "UPDATE alumnos 
                                SET semestre = ?, nivel_ingles = ?, 
                                    ultima_actualizacion = ?, ciclo_actualizacion = ?
                                WHERE id = ?";
                $stmt = $conn->prepare($update_query);
                $stmt->execute([
                    $nuevo_semestre, 
                    $nuevo_nivel_ingles, 
                    $fecha_actual, 
                    $ciclo_actual, 
                    $alumno_id
                ]);
                
                // Actualizar tabla alumnos_respaldo
                $update_respaldo_query = "UPDATE alumnos_respaldo 
                                         SET semestre = ?, nivel_ingles = ?, 
                                             ultima_actualizacion = ?, ciclo_actualizacion = ?
                                         WHERE id = ?";
                $stmt_respaldo = $conn->prepare($update_respaldo_query);
                $stmt_respaldo->execute([
                    $nuevo_semestre, 
                    $nuevo_nivel_ingles, 
                    $fecha_actual, 
                    $ciclo_actual, 
                    $alumno_id
                ]);
                
                // Actualizar datos en sesión
                $_SESSION['semestre'] = $nuevo_semestre;
                $_SESSION['nivel_ingles'] = $nuevo_nivel_ingles;
                $_SESSION['ultima_actualizacion'] = $fecha_actual;
                $_SESSION['ciclo_actualizacion'] = $ciclo_actual;
                
                // Guardar mensaje según acción
                $mensaje = '';
                if ($accion === 'siguiente') {
                    $mensaje = '¡Felicidades! Has avanzado al semestre ' . $nuevo_semestre . 
                               ' y nivel de inglés ' . $nuevo_nivel_ingles;
                } elseif ($accion === 'repetir') {
                    $mensaje = 'Has repetido el nivel de inglés ' . $alumno['nivel_ingles'] . 
                               ' y avanzado al semestre ' . $nuevo_semestre;
                }
                
                // Marcar que ya actualizó este ciclo
                $_SESSION['ya_actualizo'] = true;
                
                // Guardar mensaje en sesión
                $_SESSION['mensaje_exito'] = $mensaje . '<br><small>Actualización realizada el ' . 
                                            date('d/m/Y H:i') . ' para el ciclo ' . $ciclo_actual . '</small>';
                
                // Redirigir al perfil
                header('Location: perfil.php');
                exit();
                
            } catch(PDOException $e) {
                die("Error al actualizar: " . $e->getMessage());
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Actualización de Semestre - FCA UAQ</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body {
            font-family: 'Arial', sans-serif;
            line-height: 1.6;
            margin: 0;
            padding: 0;
            background-color: #f4f4f4;
            color: #333;
        }

        .header {
            background-color: #fff;
            padding: 20px 0;
            text-align: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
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
        }

        .container {
            max-width: 800px;
            margin: 20px auto;
            padding: 30px;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
        }

        h1 {
            color: rgb(11, 128, 124);
            text-align: center;
            margin-bottom: 20px;
            font-size: 28px;
        }

        h2 {
            color: rgb(11, 128, 124);
            text-align: center;
            margin-bottom: 30px;
            font-size: 22px;
        }

        .warning-box {
            background-color: #fff3cd;
            border: 1px solid #ffeaa7;
            color: #856404;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
            text-align: center;
        }

        .warning-box i {
            color: #f39c12;
            font-size: 24px;
            margin-bottom: 10px;
            display: block;
        }

        .info-box {
            background-color: #e8f4f8;
            border: 1px solid #b8e0f0;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
        }

        .info-box h3 {
            color: rgb(11, 128, 124);
            margin-top: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }

        .info-item {
            padding: 10px;
            background-color: white;
            border-radius: 4px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }

        .info-label {
            font-weight: bold;
            color: rgb(11, 128, 124);
            display: block;
            margin-bottom: 5px;
            font-size: 14px;
        }

        .info-value {
            font-size: 16px;
            color: #333;
        }

        .estado-actual {
            text-align: center;
            margin: 30px 0;
            padding: 25px;
            background: linear-gradient(135deg, #0b807c, #0a6e6a);
            border-radius: 10px;
            color: white;
            box-shadow: 0 4px 15px rgba(11, 128, 124, 0.2);
        }

        .semestre-numero {
            font-size: 60px;
            font-weight: bold;
            margin: 10px 0;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }

        .nivel-ingles {
            font-size: 40px;
            font-weight: bold;
            margin: 10px 0;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }

        .estado-texto {
            font-size: 20px;
            margin-top: 10px;
        }

        .opciones-container {
            display: flex;
            justify-content: center;
            gap: 30px;
            margin: 40px 0;
            flex-wrap: wrap;
        }

        .opcion {
            flex: 1;
            min-width: 300px;
            max-width: 400px;
            text-align: center;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s, box-shadow 0.3s;
            cursor: pointer;
        }

        .opcion:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.15);
        }

        .opcion-siguiente {
            background: linear-gradient(135deg, #2ecc71, #27ae60);
            color: white;
            border: none;
        }

        .opcion-repetir {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: white;
            border: none;
        }

        .opcion-inactiva {
            background: linear-gradient(135deg, #95a5a6, #7f8c8d);
            color: white;
            cursor: not-allowed;
            opacity: 0.8;
        }

        .opcion-deshabilitada {
            background: linear-gradient(135deg, #7f8c8d, #636e72);
            color: white;
            cursor: not-allowed;
            opacity: 0.6;
        }

        .opcion-icon {
            font-size: 50px;
            margin-bottom: 20px;
            display: block;
        }

        .opcion h3 {
            font-size: 24px;
            margin-bottom: 15px;
        }

        .opcion p {
            font-size: 16px;
            line-height: 1.5;
            margin-bottom: 10px;
        }

        form {
            margin: 0;
        }

        .hidden-input {
            display: none;
        }

        .terminado-container {
            text-align: center;
            margin: 40px 0;
            padding: 40px;
            background: linear-gradient(135deg, #9b59b6, #8e44ad);
            border-radius: 10px;
            color: white;
            box-shadow: 0 4px 15px rgba(155, 89, 182, 0.2);
        }

        .terminado-icon {
            font-size: 60px;
            margin-bottom: 20px;
        }

        .terminado-container h3 {
            font-size: 28px;
            margin-bottom: 15px;
        }

        .terminado-container p {
            font-size: 18px;
            margin-bottom: 10px;
        }

        .btn-perfil {
            display: inline-block;
            background-color: white;
            color: #9b59b6;
            padding: 12px 30px;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
            font-size: 16px;
            transition: all 0.3s;
            margin-top: 20px;
        }

        .btn-perfil:hover {
            background-color: #f8f9fa;
            transform: scale(1.05);
        }

        .instrucciones {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-top: 30px;
            border-left: 4px solid rgb(11, 128, 124);
        }

        .instrucciones h4 {
            color: rgb(11, 128, 124);
            margin-top: 0;
        }

        .instrucciones ul {
            padding-left: 20px;
        }

        .instrucciones li {
            margin-bottom: 8px;
        }

        .footer {
            text-align: center;
            margin-top: 40px;
            padding: 20px;
            color: #666;
            font-size: 14px;
            border-top: 1px solid #eee;
        }

        .razon-terminado {
            background-color: rgba(255, 255, 255, 0.2);
            padding: 10px;
            border-radius: 5px;
            margin: 15px 0;
            font-weight: bold;
        }

        .ya-actualizado-box {
            background-color: #d1ecf1;
            border: 1px solid #bee5eb;
            color: #0c5460;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
            text-align: center;
        }

        .ya-actualizado-box i {
            color: #0c5460;
            font-size: 24px;
            margin-bottom: 10px;
            display: block;
        }

        .ciclo-info {
            background-color: #e8f4f8;
            padding: 15px;
            border-radius: 5px;
            margin: 15px 0;
            font-size: 16px;
        }

        .restriccion-box {
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
            padding: 15px;
            border-radius: 5px;
            margin: 15px 0;
            text-align: center;
        }

        @media (max-width: 768px) {
            .logos {
                flex-direction: column;
                gap: 15px;
            }
            
            .logo-img {
                height: 60px;
            }
            
            .container {
                margin: 10px;
                padding: 20px;
            }
            
            .opciones-container {
                flex-direction: column;
                align-items: center;
            }
            
            .opcion {
                min-width: 100%;
            }
            
            .semestre-numero {
                font-size: 50px;
            }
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
        <h1>Actualización de Semestre y Nivel de Inglés</h1>
        <h2>Facultad de Contaduría y Administración</h2>
    </div>
    
    <div class="container">
        <div class="warning-box">
            <i class="fas fa-exclamation-triangle"></i>
            <h3>¡IMPORTANTE!</h3>
            <p><strong>Es responsabilidad del alumno el cambio de nivel y semestre. Una vez realizado el cambio, no se puede revertir.</strong></p>
            <p><strong>Solo puedes realizar UNA actualización por semestre.</strong></p>
            <p>Por favor, verifica cuidadosamente tu información antes de proceder.</p>
        </div>
        
        <!-- Información del ciclo actual -->
        <div class="info-box">
            <h3><i class="fas fa-calendar-alt"></i> Información del Ciclo Escolar</h3>
            <div class="ciclo-info">
                <div><strong>Ciclo escolar actual:</strong> <?php echo $ciclo_actual; ?></div>
                <?php if ($fecha_ultima_actualizacion): ?>
                    <div><strong>Última actualización:</strong> <?php echo $fecha_ultima_actualizacion; ?></div>
                    <div><strong>Ciclo de última actualización:</strong> <?php echo $alumno['ciclo_actualizacion'] ?? 'No registrado'; ?></div>
                <?php else: ?>
                    <div><strong>No has realizado actualizaciones anteriores.</strong></div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="info-box">
            <div class="instrucciones">
                <h4><i class="fas fa-info-circle "></i> Instrucciones y Restricciones:</h4>
                <ul>
                    <li><strong>Avanzar al siguiente nivel (BOTÓN VERDE):</strong> Solo si aprobaste el nivel de inglés del semestre 2025-2.</li>
                    <li><strong>Repetir nivel de inglés (BOTÓN ROJO):</strong> Si reprobaste el nivel de inglés del semestre 2025-2 y deseas recursarlo.</li>
                    <li><strong>Restricción importante:</strong> Solo puedes realizar <strong>UNA</strong> actualización por ciclo escolar (<?php echo $ciclo_actual; ?>).</li>
                    <li>Los límites máximos son <?php echo $max_semestres; ?> semestres y <?php echo $max_niveles; ?> niveles de inglés para tu carrera.</li>
                    <li>Una vez realizada la actualización, no podrás modificarla hasta el siguiente ciclo escolar.</li>
                    <li>Si tienes dudas o necesitas hacer correcciones, contacta a la coordinación de materias integrales.</li>
                    <li><strong>SI YA REALIZASTE EL CAMBIO DE NIVEL, DESLIZA HASTA ABAJO PARA PRESIONAR IR A MI PERFIL</strong></li>
                </ul>
            </div>
    </div>

        <!-- Información del alumno -->
        <div class="info-box">
            <h3><i class="fas fa-user-graduate"></i> Información del Alumno</h3>
            <div class="info-grid">
                <div class="info-item">
                    <span class="info-label">Expediente:</span>
                    <span class="info-value"><?php echo htmlspecialchars($alumno['expediente']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Nombre:</span>
                    <span class="info-value"><?php echo htmlspecialchars($alumno['nombres'] . ' ' . $alumno['apellidos']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Carrera:</span>
                    <span class="info-value"><?php echo htmlspecialchars($alumno['carrera']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Email:</span>
                    <span class="info-value"><?php echo htmlspecialchars($alumno['email']); ?></span>
                </div>
            </div>
        </div>
        
        <div class="estado-actual">
            <div class="estado-texto">Tu estado actual es:</div>
            <div class="semestre-numero">Semestre <?php echo $alumno['semestre']; ?></div>
            <div class="nivel-ingles">Nivel de Inglés <?php echo $alumno['nivel_ingles']; ?></div>
            <div class="estado-texto">
                Máximos para tu carrera:<br>
                • <?php echo $max_semestres; ?> semestres<br>
                • <?php echo $max_niveles; ?> niveles de inglés
            </div>
        </div>
        
        <?php if ($mostrar_terminado): ?>
            <!-- Si ya alcanzó algún máximo -->
            <div class="terminado-container">
                <i class="fas fa-graduation-cap terminado-icon"></i>
                <h3>¡Niveles Terminados!</h3>
                
                <?php if ($alcanzo_max_semestres && $alcanzo_max_niveles): ?>
                    <div class="razon-terminado">
                        <i class="fas fa-trophy"></i> ¡Felicidades! Has completado todos los semestres y niveles de inglés.
                    </div>
                    <p>Has alcanzado el semestre máximo (<?php echo $max_semestres; ?>) y el nivel máximo de inglés (<?php echo $max_niveles; ?>).</p>
                    
                <?php elseif ($alcanzo_max_semestres): ?>
                    <div class="razon-terminado">
                        <i class="fas fa-calendar-check"></i> Has completado todos los semestres.
                    </div>
                    <p>Has alcanzado el semestre máximo (<?php echo $max_semestres; ?>) para tu carrera.</p>
                    <p>Tu nivel actual de inglés es: <?php echo $alumno['nivel_ingles']; ?> de <?php echo $max_niveles; ?> posibles.</p>
                    
                <?php elseif ($alcanzo_max_niveles): ?>
                    <div class="razon-terminado">
                        <i class="fas fa-language"></i> Has completado todos los niveles de inglés.
                    </div>
                    <p>Has alcanzado el nivel máximo de inglés (<?php echo $max_niveles; ?>) para tu carrera.</p>
                    <p>Tu semestre actual es: <?php echo $alumno['semestre']; ?> de <?php echo $max_semestres; ?> posibles.</p>
                <?php endif; ?>
                
                <p><strong>Si necesitas cursar niveles adicionales o tienes dudas, por favor contacta a tu coordinador de carrera.</strong></p>
                
                <br>
                <a href="perfil.php" class="btn-perfil">
                    <i class="fas fa-user-circle"></i> Ir a mi perfil
                </a>
            </div>
            
        <?php elseif ($ya_actualizo_ciclo): ?>
            <!-- Si ya actualizó este ciclo -->
            <div class="ya-actualizado-box">
                <i class="fas fa-check-circle"></i>
                <h3>Ya realizaste tu actualización para este ciclo</h3>
                <p>Has actualizado tu semestre y nivel de inglés para el ciclo escolar <?php echo $ciclo_actual; ?>.</p>
                <p><strong>Última actualización:</strong> <?php echo $fecha_ultima_actualizacion; ?></p>
                <p>Solo puedes realizar UNA actualización por ciclo escolar.</p>
                <p>Tu próxima actualización será en el siguiente ciclo escolar.</p>
                
                <div class="restriccion-box">
                    <i class="fas fa-lock"></i>
                    <p><strong>Las opciones de actualización están deshabilitadas para este ciclo.</strong></p>
                </div>
                
                <div class="opciones-container">
                    <div class="opcion opcion-deshabilitada">
                        <i class="fas fa-ban opcion-icon"></i>
                        <h3>Actualización no disponible</h3>
                        <p>Ya realizaste tu actualización para el ciclo <?php echo $ciclo_actual; ?>.</p>
                        <p>Podrás realizar una nueva actualización en el siguiente ciclo escolar.</p>
                    </div>
                </div>
                
                <br>
                <a href="perfil.php" class="btn-perfil">
                    <i class="fas fa-user-circle"></i> Ir a mi perfil
                </a>
            </div>
            
        <?php else: ?>
            <!-- Si NO ha alcanzado ningún máximo Y NO ha actualizado este ciclo -->
            <div class="opciones-container">
                <div class="opcion opcion-siguiente" onclick="document.getElementById('formSiguiente').submit();">
                    <i class="fas fa-arrow-up opcion-icon"></i>
                    <h3>Avanzar al siguiente semestre</h3>
                    <p>Si aprobaste el nivel de inglés <?php echo $alumno['nivel_ingles']; ?>, puedes avanzar.</p>
                    <p><strong>Nuevo semestre: <?php echo min($alumno['semestre'] + 1, $max_semestres); ?></strong></p>
                    <p><strong>Nuevo nivel de inglés: <?php echo min($alumno['nivel_ingles'] + 1, $max_niveles); ?></strong></p>
                    <p class="warning-text"><i class="fas fa-exclamation-circle"></i> Solo una vez por ciclo</p>
                </div>
                
                <div class="opcion opcion-repetir" onclick="document.getElementById('formRepetir').submit();">
                    <i class="fas fa-redo opcion-icon"></i>
                    <h3>Repetir nivel de inglés</h3>
                    <p>Si reprobaste el nivel de inglés <?php echo $alumno['nivel_ingles']; ?>, 
                       puedes repetir el mismo nivel de inglés pero avanzar de semestre.</p>
                    <p><strong>Nuevo semestre: <?php echo min($alumno['semestre'] + 1, $max_semestres); ?></strong></p>
                    <p><strong>Nivel de inglés: <?php echo $alumno['nivel_ingles']; ?> (repetido)</strong></p>
                    <p class="warning-text"><i class="fas fa-exclamation-circle"></i> Solo una vez por ciclo</p>
                </div>
            </div>
            
            <!-- Formularios ocultos -->
            <form id="formSiguiente" method="POST" action="actualizar_semestre.php">
                <input type="hidden" name="accion" value="siguiente">
            </form>
            
            <form id="formRepetir" method="POST" action="actualizar_semestre.php">
                <input type="hidden" name="accion" value="repetir">
            </form>
        <?php endif; ?>
           
    <div class="footer">
        <p>Facultad de Contaduría y Administración - Universidad Autónoma de Querétaro</p>
        <p>Sistema de Actualización de Semestre - Ciclo <?php echo $ciclo_actual; ?></p>
        <p><i class="fas fa-shield-alt"></i> Sistema seguro - Tus datos están protegidos</p>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Agregar confirmación antes de enviar los formularios
            const formSiguiente = document.getElementById('formSiguiente');
            const formRepetir = document.getElementById('formRepetir');
            
            if (formSiguiente) {
                formSiguiente.addEventListener('submit', function(e) {
                    if (!confirm('¿Estás seguro de que deseas avanzar al siguiente semestre y nivel de inglés?\n\n' +
                                '⚠️ SOLO PODRÁS REALIZAR ESTA ACCIÓN UNA VEZ POR CICLO ESCOLAR.\n' +
                                '⚠️ Esta acción no se puede deshacer.')) {
                        e.preventDefault();
                    }
                });
            }
            
            if (formRepetir) {
                formRepetir.addEventListener('submit', function(e) {
                    if (!confirm('¿Estás seguro de que deseas repetir el nivel de inglés y avanzar al siguiente semestre?\n\n' +
                                '⚠️ SOLO PODRÁS REALIZAR ESTA ACCIÓN UNA VEZ POR CICLO ESCOLAR.\n' +
                                '⚠️ Esta acción no se puede deshacer.')) {
                        e.preventDefault();
                    }
                });
            }
        });
    </script>
</body>
</html>