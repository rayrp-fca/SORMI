<?php
session_start();
require 'conexion.php';

// Verificar si el usuario es administrador
if (!isset($_SESSION['es_admin']) || $_SESSION['es_admin'] !== true) {
    header("Location: admin_login.php");
    exit();
}

// Obtener estadísticas para el dashboard
try {
    // Total de registros en bitácora
    $stmt = $conn->query("SELECT COUNT(*) FROM bitacora_alumnos");
    $total_registros = $stmt->fetchColumn();
    
    // Últimos 5 registros
    $stmt = $conn->query("SELECT * FROM bitacora_alumnos ORDER BY fecha_registro DESC LIMIT 5");
    $ultimos_registros = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Conteo por tipo de acción
    $stmt = $conn->query("SELECT accion, COUNT(*) as cantidad FROM bitacora_alumnos GROUP BY accion");
    $acciones_count = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener grupos y conteo de alumnos
    $stmt = $conn->query("SELECT grupo, COUNT(*) as cantidad FROM alumnos GROUP BY grupo");
    $alumnos_por_grupo = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    $error = "Error al obtener datos: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Administración</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        :root {
            --primary-color: rgb(44, 78, 80);
            --secondary-color: rgb(35, 168, 178);
            --light-color: #ecf0f1;
            --dark-color: rgb(28, 105, 109);
            --success-color: #2ecc71;
            --danger-color: #e74c3c;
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
        }
        
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        
        .stat-card {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            padding: 1rem;
            text-align: center;
        }
        
        .stat-value {
            font-size: 2rem;
            font-weight: bold;
            color: var(--secondary-color);
        }
        
        .stat-label {
            color: #7f8c8d;
            font-size: 0.9rem;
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
        
        .badge {
            display: inline-block;
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: bold;
        }
        
        .badge-primary {
            background-color: var(--secondary-color);
            color: white;
        }
        
        .logout-btn {
            color: white;
            text-decoration: none;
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
        
        .nav-link i {
            margin-right: 0.5rem;
        }

        .grupos-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .grupo-card {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            padding: 1rem;
        }

        .grupo-header {
            font-weight: bold;
            margin-bottom: 0.5rem;
            color: var(--primary-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .print-btn {
            background-color: var(--secondary-color);
            color: white;
            border: none;
            padding: 0.3rem 0.6rem;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.8rem;
        }

        .print-btn:hover {
            background-color: var(--dark-color);
        }
    </style>
</head>
<body>
    <div class="header">
        <div>Panel de Administración</div>
        <div>
            <span>Bienvenido, <?php echo htmlspecialchars($_SESSION['admin_nombre'] ?? ''); ?></span>
            <a href="admin_logout.php" class="logout-btn" style="margin-left: 1rem;">
                <i class="fas fa-sign-out-alt"></i> Salir
            </a>
        </div>
    </div>
    
    <div class="sidebar">
        <a href="admin_dashboard.php" class="nav-link active">
            <i class="fas fa-tachometer-alt"></i> Dashboard
        </a>
        <a href="bitacora_alumnos.php" class="nav-link">
            <i class="fas fa-history"></i> Bitácora de Alumnos
        </a>
        <a href="alumnos_por_grupo.php" class="nav-link">
            <i class="fas fa-users"></i> Alumnos por Grupo
        </a>
        <a href="generar_listas.php" class="nav-link">
            <i class="fas fa-print"></i> Generar Listas
        </a>
        <a href="admin_usuarios.php" class="nav-link">
            <i class="fas fa-users-cog"></i> Administradores
        </a>
    </div>
    
    <div class="main-content">
        <h1>Dashboard</h1>
        
        <div class="stats-container">
            <div class="stat-card">
                <div class="stat-value"><?php echo number_format($total_registros); ?></div>
                <div class="stat-label">Registros en Bitácora</div>
            </div>
            
            <?php foreach ($acciones_count as $accion): ?>
            <div class="stat-card">
                <div class="stat-value"><?php echo number_format($accion['cantidad']); ?></div>
                <div class="stat-label"><?php echo htmlspecialchars($accion['accion'] ?? ''); ?></div>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="card">
            <div class="card-header">
                <i class="fas fa-users"></i> Alumnos por Grupo
            </div>
            <div class="grupos-container">
                <?php foreach ($alumnos_por_grupo as $grupo): ?>
                <div class="grupo-card">
                    <div class="grupo-header">
                        <span>Grupo <?php echo htmlspecialchars($grupo['grupo'] ?? 'N/A'); ?></span>
                        <span class="stat-value"><?php echo $grupo['cantidad']; ?> alumnos</span>
                    </div>
                    <a href="ver_grupo.php?grupo=<?php echo urlencode($grupo['grupo'] ?? ''); ?>" class="nav-link" style="padding: 0.5rem; color: var(--secondary-color);">
                        <i class="fas fa-eye"></i> Ver detalles
                    </a>
                    <a href="imprimir_lista.php?grupo=<?php echo urlencode($grupo['grupo'] ?? ''); ?>" class="nav-link" style="padding: 0.5rem; color: var(--secondary-color);" target="_blank">
                        <i class="fas fa-print"></i> Imprimir lista
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header">
                <i class="fas fa-clock"></i> Actividad Reciente
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Alumno</th>
                        <th>Acción</th>
                        <th>Detalles</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ultimos_registros as $registro): ?>
                    <tr>
                        <td><?php echo date('d/m/Y H:i', strtotime($registro['fecha_registro'] ?? '')); ?></td>
                        <td><?php echo htmlspecialchars($registro['nombre_completo'] ?? 'N/A'); ?></td>
                        <td>
                            <span class="badge badge-primary">
                                <?php echo htmlspecialchars($registro['accion'] ?? ''); ?>
                            </span>
                        </td>
                        <td>
                            <?php if (!empty($registro['detalles'])): ?>
                                <span title="<?php echo htmlspecialchars(substr($registro['detalles'], 0, 50) ?? ''); ?>...">
                                    <i class="fas fa-info-circle"></i>
                                </span>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>