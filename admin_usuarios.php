<?php
session_start();
require 'conexion.php';

// Verificar si el usuario es administrador
if (!isset($_SESSION['es_admin']) || $_SESSION['es_admin'] !== true) {
    header("Location: admin_login.php");
    exit();
}

// Procesar formulario para agregar nuevo administrador
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['agregar_admin'])) {
    $usuario = $_POST['usuario'] ?? '';
    $nombre = $_POST['nombre'] ?? '';
    $password = $_POST['password'] ?? '';
    
    if (!empty($usuario) && !empty($nombre) && !empty($password)) {
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        
        try {
            $stmt = $conn->prepare("INSERT INTO administradores 
                                  (usuario, password_hash, nombre_completo) 
                                  VALUES (?, ?, ?)");
            $stmt->execute([$usuario, $password_hash, $nombre]);
            
            $mensaje = "Administrador agregado correctamente";
        } catch(PDOException $e) {
            $error = "Error al agregar administrador: " . $e->getMessage();
        }
    } else {
        $error = "Todos los campos son requeridos";
    }
}

// Obtener lista de administradores
try {
    $stmt = $conn->query("SELECT id, usuario, nombre_completo, fecha_creacion, activo FROM administradores");
    $administradores = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $error = "Error al obtener administradores: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administrar Usuarios</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        :root {
            --primary-color:rgb(44, 78, 80);
            --secondary-color:rgb(35, 168, 178);
            --light-color: #ecf0f1;
            --dark-color:rgb(28, 105, 109);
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
    </style>
</head>
<body>
    <div class="header">
        <div>Panel de Administración</div>
        <div>
            <span>Bienvenido, <?php echo htmlspecialchars($_SESSION['admin_nombre']); ?></span>
            <a href="admin_logout.php" style="color: white; margin-left: 1rem;">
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
        <a href="admin_usuarios.php" class="nav-link active">
            <i class="fas fa-users-cog"></i> Administradores
        </a>
    </div>
    
    <div class="main-content">
        <h1>Administrar Usuarios</h1>
        
        <?php if (isset($mensaje)): ?>
            <div class="success"><?php echo htmlspecialchars($mensaje); ?></div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-header">
                <i class="fas fa-user-plus"></i> Agregar Nuevo Administrador
            </div>
            <form method="POST">
                <div class="form-group">
                    <label for="usuario">Usuario:</label>
                    <input type="text" id="usuario" name="usuario" required>
                </div>
                <div class="form-group">
                    <label for="nombre">Nombre Completo:</label>
                    <input type="text" id="nombre" name="nombre" required>
                </div>
                <div class="form-group">
                    <label for="password">Contraseña:</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <button type="submit" name="agregar_admin">
                    <i class="fas fa-save"></i> Guardar
                </button>
            </form>
        </div>
        
        <div class="card">
            <div class="card-header">
                <i class="fas fa-users"></i> Lista de Administradores
            </div>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Usuario</th>
                        <th>Nombre</th>
                        <th>Fecha Creación</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($administradores as $admin): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($admin['id']); ?></td>
                        <td><?php echo htmlspecialchars($admin['usuario']); ?></td>
                        <td><?php echo htmlspecialchars($admin['nombre_completo']); ?></td>
                        <td><?php echo date('d/m/Y', strtotime($admin['fecha_creacion'])); ?></td>
                        <td>
                            <?php if ($admin['activo']): ?>
                                <span class="status-active">Activo</span>
                            <?php else: ?>
                                <span class="status-inactive">Inactivo</span>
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