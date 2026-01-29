<?php
session_start();
require 'conexion.php';

if (!isset($_SESSION['es_admin']) || $_SESSION['es_admin'] !== true) {
    header("Location: admin_login.php");
    exit();
}

$grupo = $_GET['grupo'] ?? '';
$tipo = $_GET['tipo'] ?? 'ingles'; // ingles, taller, deporte

$error = null;
$alumnos = [];
$nombre_grupo = $grupo;

try {
    // Determinar la columna del grupo según el tipo
    $columna_grupo = '';
    switch ($tipo) {
        case 'taller':
            $columna_grupo = 'grupo_taller';
            break;
        case 'deporte':
            $columna_grupo = 'grupo_deportes';
            break;
        case 'ingles':
        default:
            $columna_grupo = 'grupo';
            break;
    }

    // Obtener nombre del grupo si es de inglés
    if ($tipo == 'ingles') {
        $nombre_grupo = "$grupo";
    }

    // Obtener alumnos del grupo
    $stmt = $conn->prepare("
        SELECT id, expediente, nombres, apellidos, email, semestre, nivel_ingles 
        FROM alumnos 
        WHERE $columna_grupo = ? 
        ORDER BY nombres, apellidos
    ");

    $stmt->execute([$grupo]);
    $alumnos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Si no hay alumnos, verificar si es porque la columna está vacía
    if (empty($alumnos)) {
        $stmt = $conn->query("SELECT COUNT(*) FROM alumnos WHERE $columna_grupo IS NULL OR $columna_grupo = ''");
        $count_null = $stmt->fetchColumn();
        
        if ($count_null > 0) {
            $error = "Hay $count_null alumnos sin grupo asignado. Asigne grupos a los alumnos primero.";
        }
    }
} catch(PDOException $e) {
    $error = "Error al obtener datos: " . $e->getMessage();
}

// Determinar el tipo de grupo para mostrar en el título
$tipo_grupo = '';
switch ($tipo) {
    case 'taller':
        $tipo_grupo = 'Taller';
        break;
    case 'deporte':
        $tipo_grupo = 'Deporte';
        break;
    case 'ingles':
    default:
        $tipo_grupo = 'Inglés';
        break;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alumnos del Grupo <?php echo htmlspecialchars($nombre_grupo); ?> (<?php echo $tipo_grupo; ?>)</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        :root {
            --primary-color: rgb(44, 78, 80);
            --secondary-color: rgb(35, 168, 178);
            --light-color: #ecf0f1;
            --dark-color: rgb(28, 105, 109);
            --gold-color: #FFD700;
        }
        
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f4f6f8;
        }
        
        .header {
            background-color: var(--primary-color);
            color: white;
            padding: 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .sidebar {
            background-color: var(--dark-color);
            color: white;
            width: 250px;
            height: 100vh;
            position: fixed;
            padding-top: 1rem;
        }
        
        .main-content {
            margin-left: 250px;
            padding: 1rem;
        }
        
        .card {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        .card-header {
            border-bottom: 1px solid #eee;
            padding-bottom: 0.5rem;
            margin-bottom: 1rem;
            font-size: 1.25rem;
            color: var(--primary-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .action-btn {
            color: white;
            background-color: var(--secondary-color);
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 4px;
            text-decoration: none;
            font-size: 0.9rem;
            cursor: pointer;
        }
        
        .action-btn:hover {
            background-color: var(--dark-color);
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 0.75rem;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        
        th {
            background-color: var(--light-color);
            font-weight: bold;
        }
        
        .error-message {
            color: #e74c3c;
            background-color: #fadbd8;
            padding: 1rem;
            border-radius: 4px;
            margin-bottom: 1rem;
            border-left: 4px solid #e74c3c;
        }
        
        .info-message {
            color: #2980b9;
            background-color: #d6eaf8;
            padding: 1rem;
            border-radius: 4px;
            margin-bottom: 1rem;
            border-left: 4px solid #2980b9;
        }
        
        .nav-link {
            display: block;
            color: white;
            padding: 0.75rem 1rem;
            text-decoration: none;
            transition: background-color 0.3s;
        }
        
        .nav-link:hover {
            background-color: rgba(255,255,255,0.1);
        }
        
        .nav-link.active {
            background-color: var(--secondary-color);
        }
        
        .grupo-info {
            margin-bottom: 1rem;
            padding: 1rem;
            background-color: #f8f9fa;
            border-radius: 4px;
        }
        
        .grupo-info p {
            margin: 0.5rem 0;
        }
        .back-btn {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background-color: var(--gold-color);
            color: #000;
            border: none;
            padding: 10px 20px;
            border-radius: 4px;
            text-decoration: none;
            font-weight: bold;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .back-btn:hover {
            background-color: #e6c200;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }
    </style>
</head>
<body>
    <div class="header">
        <div>Panel de Administración</div>
        <div>
            <span>Bienvenido, <?php echo htmlspecialchars($_SESSION['admin_nombre'] ?? 'Administrador'); ?></span>
            <a href="admin_logout.php" class="logout-btn" style="margin-left: 1rem;">
                <i class="fas fa-sign-out-alt"></i> Salir
            </a>
        </div>
    </div>
    
    <div class="sidebar">
        <a href="admin_dashboard.php" class="nav-link">
            <i class="fas fa-tachometer-alt"></i> Dashboard
        </a>
        <a href="bitacora_alumnos.php" class="nav-link">
            <i class="fas fa-history"></i> Bitácora de Alumnos
        </a>
        <a href="alumnos_por_grupo.php" class="nav-link active">
            <i class="fas fa-users"></i> Alumnos por grupo
        </a>
        <a href="admin_usuarios.php" class="nav-link">
            <i class="fas fa-users-cog"></i> Administradores
        </a>
    </div>
    
    <div class="main-content">
        <h1>Alumnos del Grupo <?php echo htmlspecialchars($nombre_grupo); ?> (<?php echo $tipo_grupo; ?>)</h1>
        
        <div class="card">
            <div class="card-header">
                <span>Lista de Alumnos (<?php echo count($alumnos); ?>)</span>
                <a href="imprimir_lista_grupo.php?grupo=<?php echo urlencode($grupo); ?>&tipo=<?php echo $tipo; ?>" class="action-btn" target="_blank">
                    <i class="fas fa-print"></i> Imprimir Lista
                </a>
            </div>
            
            <div class="grupo-info">
                <p><strong>Grupo:</strong> <?php echo htmlspecialchars($nombre_grupo); ?></p>
                <p><strong>Tipo:</strong> <?php echo $tipo_grupo; ?></p>
                <?php if ($tipo == 'ingles'): ?>
                    <?php 
                    // Obtener horario del grupo si es de inglés
                    try {
                        $stmt = $conn->prepare("
                            SELECT h.dias, h.horas, h.maestro 
                            FROM alumnos g 
                            JOIN horarios h ON g.horario_id = h.id 
                            WHERE g.id = ?
                        ");
                        $stmt->execute([$grupo]);
                        $horario = $stmt->fetch(PDO::FETCH_ASSOC);
                        
                        if ($horario) {
                            echo '<p><strong>Horario:</strong> ' . htmlspecialchars($horario['dias']) . ', ' . htmlspecialchars($horario['horas']) . '</p>';
                            echo '<p><strong>Maestro:</strong> ' . htmlspecialchars($horario['maestro']) . '</p>';
                        }
                    } catch(PDOException $e) {
                        // No mostrar error si falla la consulta del horario
                    }
                    ?>
                <?php endif; ?>
            </div>
            
            <?php if (!empty($error)): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
                <?php if (strpos($error, 'sin grupo asignado') !== false): ?>
                <div class="info-message">
                    <i class="fas fa-info-circle"></i> 
                    <a href="asignar_grupos.php" style="color: #2980b9; font-weight: bold;">
                        Ir a la herramienta de asignación de grupos
                    </a>
                </div>
                <?php endif; ?>
            <?php elseif (empty($alumnos)): ?>
                <div class="info-message">
                    <i class="fas fa-info-circle"></i> No hay alumnos registrados en este grupo.
                </div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Expediente</th>
                            <th>Nombre Completo</th>
                            <th>Correo</th>
                            <th>Semestre</th>
                            <th>Nivel Inglés</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($alumnos as $alumno): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($alumno['expediente']); ?></td>
                            <td><?php echo htmlspecialchars($alumno['apellidos'] . ' ' . htmlspecialchars($alumno['nombres'])); ?></td>
                            <td><?php echo htmlspecialchars($alumno['email']); ?></td>
                            <td><?php echo htmlspecialchars($alumno['semestre']); ?></td>
                            <td><?php echo htmlspecialchars($alumno['nivel_ingles'] ?? 'N/A'); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
    <!-- Botón de regresar -->
    <a href="alumnos_por_grupo.php" class="back-btn">
        <i class="fas fa-arrow-left"></i> Regresar
    </a>
</body>
</html>