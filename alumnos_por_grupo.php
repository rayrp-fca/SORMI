<?php
session_start();
require 'conexion.php';

// Verificar si el usuario es administrador
if (!isset($_SESSION['es_admin']) || $_SESSION['es_admin'] !== true) {
    header("Location: admin_login.php");
    exit();
}

// Inicializar variables
$error = null;
$grupos = [];

// Obtener todos los grupos únicos y sus conteos
try {
    // Primero verificar si la tabla alumnos existe
    $stmt = $conn->query("SHOW TABLES LIKE 'alumnos'");
    if ($stmt->rowCount() === 0) {
        $error = "La tabla 'alumnos' no existe en la base de datos.";
    } else {
        // Verificar si la columna grupo existe
        $stmt = $conn->query("SHOW COLUMNS FROM alumnos LIKE 'grupo'");
        if ($stmt->rowCount() === 0) {
            $error = "La columna 'grupo' no existe en la tabla 'alumnos'.";
        } else {
            // Si existe, obtener los grupos
            $stmt = $conn->query("SELECT grupo, COUNT(*) as cantidad FROM alumnos GROUP BY grupo ORDER BY grupo");
            $grupos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    }
} catch(PDOException $e) {
    $error = "Error al obtener datos: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alumnos por Grupo</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        :root {
            --primary-color: rgb(44, 78, 80);
            --secondary-color: rgb(35, 168, 178);
            --light-color: #ecf0f1;
            --dark-color: rgb(28, 105, 109);
            --success-color: #2ecc71;
            --danger-color: #e74c3c;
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
        
        .grupo-actions {
            display: flex;
            gap: 0.5rem;
        }
        
        .action-btn {
            color: white;
            background-color: var(--secondary-color);
            border: none;
            padding: 0.3rem 0.6rem;
            border-radius: 4px;
            text-decoration: none;
            font-size: 0.8rem;
            cursor: pointer;
        }
        
        .action-btn:hover {
            background-color: var(--dark-color);
        }
        
        .error-message {
            color: var(--danger-color);
            background-color: #fadbd8;
            padding: 1rem;
            border-radius: 4px;
            margin-bottom: 1rem;
            border-left: 4px solid var(--danger-color);
        }
        
        .info-message {
            color: #2980b9;
            background-color: #d6eaf8;
            padding: 1rem;
            border-radius: 4px;
            margin-bottom: 1rem;
            border-left: 4px solid #2980b9;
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
            <span>Bienvenido, <?php echo isset($_SESSION['admin_nombre']) ? htmlspecialchars($_SESSION['admin_nombre']) : 'Administrador'; ?></span>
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
        <h1>Alumnos por Grupo</h1>
        
        <div class="card">
            <div class="card-header">
                <i class="fas fa-layer-group"></i> Grupos Disponibles de Inglés
            </div>
            
            <?php if (!empty($error)): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                </div>
                <div class="info-message">
                    <i class="fas fa-info-circle"></i> Verifique que la tabla 'alumnos' y la columna 'grupo' existan en la base de datos.
                </div>
            <?php elseif (empty($grupos)): ?>
                <div class="info-message">
                    <i class="fas fa-info-circle"></i> No se encontraron grupos registrados en la base de datos.
                </div>
            <?php else: ?>
                <div class="grupos-container">
                    <?php foreach ($grupos as $grupo): ?>
                    <div class="grupo-card">
                        <div class="grupo-header">
                            <span>Grupo <?php echo isset($grupo['grupo']) ? htmlspecialchars($grupo['grupo']) : 'N/A'; ?></span>
                            <span><?php echo isset($grupo['cantidad']) ? htmlspecialchars($grupo['cantidad']) : '0'; ?> alumnos</span>
                        </div>
                        <div class="grupo-actions">
                            <a href="ver_grupo.php?grupo=<?php echo isset($grupo['grupo']) ? urlencode($grupo['grupo']) : ''; ?>" class="action-btn">
                                <i class="fas fa-eye"></i> Ver alumnos
                            </a>
                            <a href="imprimir_lista.php?grupo=<?php echo isset($grupo['grupo']) ? urlencode($grupo['grupo']) : ''; ?>" class="action-btn" target="_blank">
                                <i class="fas fa-print"></i> Imprimir lista
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <!-- Botón de regresar -->
    <a href="admin_dashboard.php" class="back-btn">
        <i class="fas fa-arrow-left"></i> Regresar
    </a>
</body>
</html>