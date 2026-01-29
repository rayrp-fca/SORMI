<?php
session_start();
require 'conexion.php';

if (!isset($_SESSION['es_admin']) || $_SESSION['es_admin'] !== true) {
    header("Location: admin_login.php");
    exit();
}

// Inicializar variables
$error = null;
$grupos_ingles = [];
$grupos_talleres = [];
$grupos_deportes = [];

// Obtener todos los grupos únicos
try {
    // Verificar si la tabla alumnos existe
    $stmt = $conn->query("SHOW TABLES LIKE 'alumnos'");
    if ($stmt->rowCount() === 0) {
        $error = "La tabla 'alumnos' no existe en la base de datos.";
    } else {
        // Obtener grupos de inglés
        $stmt = $conn->query("SELECT DISTINCT grupo FROM alumnos WHERE grupo IS NOT NULL AND grupo != '' ORDER BY grupo");
        $grupos_ingles = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Obtener grupos de talleres
        $stmt = $conn->query("SELECT DISTINCT grupo_taller FROM alumnos WHERE grupo_taller IS NOT NULL AND grupo_taller != '' ORDER BY grupo_taller");
        $grupos_talleres = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Obtener grupos de deportes
        $stmt = $conn->query("SELECT DISTINCT grupo_deportes FROM alumnos WHERE grupo_deportes IS NOT NULL AND grupo_deportes != '' ORDER BY grupo_deportes");
        $grupos_deportes = $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
} catch(PDOException $e) {
    $error = "Error al obtener datos: " . $e->getMessage();
}

// Procesar el formulario de generación de listas
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $grupoSeleccionado = $_POST['grupo'] ?? '';
    $tipoGrupo = $_POST['tipo_grupo'] ?? 'ingles';
    
    if (!empty($grupoSeleccionado)) {
        header("Location: imprimir_lista_grupo.php?grupo=" . urlencode($grupoSeleccionado) . "&tipo=" . urlencode($tipoGrupo));
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Generar Listas de Alumnos</title>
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
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: bold;
            color: var(--primary-color);
        }
        
        select {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 1rem;
            max-width: 400px;
        }
        
        .btn {
            background-color: var(--secondary-color);
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 4px;
            cursor: pointer;
            font-size: 1rem;
            font-weight: bold;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: background-color 0.3s;
        }
        
        .btn:hover {
            background-color: var(--dark-color);
        }
        
        .error-message {
            color: var(--danger-color);
            background-color: #fadbd8;
            padding: 1rem;
            border-radius: 4px;
            margin-bottom: 1.5rem;
            border-left: 4px solid var(--danger-color);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .info-message {
            color: #2980b9;
            background-color: #d6eaf8;
            padding: 1rem;
            border-radius: 4px;
            margin-bottom: 1.5rem;
            border-left: 4px solid #2980b9;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .tabs {
            display: flex;
            margin-bottom: 1.5rem;
            border-bottom: 1px solid #ddd;
        }
        
        .tab {
            padding: 0.75rem 1.5rem;
            cursor: pointer;
            border-bottom: 3px solid transparent;
            transition: all 0.3s;
            font-weight: 500;
        }
        
        .tab:hover {
            background-color: rgba(0,0,0,0.05);
        }
        
        .tab.active {
            border-bottom-color: var(--secondary-color);
            font-weight: bold;
            color: var(--secondary-color);
        }
        
        .tab-content {
            display: none;
            padding: 1rem 0;
        }
        
        .tab-content.active {
            display: block;
        }
        
        .logout-btn {
            color: white;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .nav-link {
            display: flex;
            align-items: center;
            gap: 10px;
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
            width: 20px;
            text-align: center;
        }
        
        .back-btn {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background-color: #FFD700;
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
            <a href="admin_logout.php" class="logout-btn">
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
        <a href="alumnos_por_grupo.php" class="nav-link">
            <i class="fas fa-users"></i> Alumnos por Grupo
        </a>
        <a href="generar_listas.php" class="nav-link active">
            <i class="fas fa-print"></i> Generar Listas
        </a>
        <a href="admin_usuarios.php" class="nav-link">
            <i class="fas fa-users-cog"></i> Administradores
        </a>
    </div>
    
    <div class="main-content">
        <h1>Generar Listas de Alumnos</h1>
        
        <div class="card">
            <div class="card-header">
                <i class="fas fa-print"></i> Seleccionar Grupo
            </div>
            
            <?php if (!empty($error)): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php elseif (empty($grupos_ingles) && empty($grupos_talleres) && empty($grupos_deportes)): ?>
                <div class="info-message">
                    <i class="fas fa-info-circle"></i> No se encontraron grupos registrados en la base de datos.
                </div>
            <?php else: ?>
                <div class="tabs">
                    <div class="tab active" data-tab="ingles">Inglés</div>
                    <div class="tab" data-tab="taller">Talleres</div>
                    <div class="tab" data-tab="deporte">Deportes</div>
                </div>
                
                <form method="POST" action="generar_listas.php">
                    <input type="hidden" name="tipo_grupo" id="tipo_grupo" value="ingles">
                    
                    <div class="tab-content active" id="tab-ingles">
                        <div class="form-group">
                            <label for="grupo_ingles">Seleccione un grupo de inglés:</label>
                            <select id="grupo_ingles" name="grupo" required>
                                <option value="">-- Seleccione --</option>
                                <?php foreach ($grupos_ingles as $grupo): ?>
                                <option value="<?php echo htmlspecialchars($grupo); ?>">Grupo <?php echo htmlspecialchars($grupo); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="tab-content" id="tab-taller">
                        <div class="form-group">
                            <label for="grupo_taller">Seleccione un grupo de taller:</label>
                            <select id="grupo_taller" name="grupo" required disabled>
                                <option value="">-- Seleccione --</option>
                                <?php foreach ($grupos_talleres as $grupo): ?>
                                <option value="<?php echo htmlspecialchars($grupo); ?>">Grupo <?php echo htmlspecialchars($grupo); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="tab-content" id="tab-deporte">
                        <div class="form-group">
                            <label for="grupo_deporte">Seleccione un grupo de deportes:</label>
                            <select id="grupo_deporte" name="grupo" required disabled>
                                <option value="">-- Seleccione --</option>
                                <?php foreach ($grupos_deportes as $grupo): ?>
                                <option value="<?php echo htmlspecialchars($grupo); ?>">Grupo <?php echo htmlspecialchars($grupo); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn">
                        <i class="fas fa-print"></i> Generar Lista
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>
    
    <a href="admin_dashboard.php" class="back-btn">
        <i class="fas fa-arrow-left"></i> Regresar
    </a>

    <script>
        // Manejar el cambio de pestañas
        document.querySelectorAll('.tab').forEach(tab => {
            tab.addEventListener('click', () => {
                // Remover clase active de todas las pestañas y contenidos
                document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
                document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
                
                // Agregar clase active a la pestaña clickeada
                tab.classList.add('active');
                
                // Activar el contenido correspondiente
                const tabId = tab.getAttribute('data-tab');
                document.getElementById(`tab-${tabId}`).classList.add('active');
                
                // Habilitar el select correspondiente y actualizar el tipo de grupo
                document.getElementById('tipo_grupo').value = tabId;
                document.getElementById(`grupo_${tabId}`).disabled = false;
                
                // Deshabilitar los otros selects
                ['ingles', 'taller', 'deporte'].forEach(t => {
                    if (t !== tabId) {
                        document.getElementById(`grupo_${t}`).disabled = true;
                    }
                });
            });
        });
    </script>
</body>
</html>