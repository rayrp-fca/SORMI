<?php
session_start();
require 'conexion.php';

// Verificar si el usuario es administrador
if (!isset($_SESSION['es_admin']) || !$_SESSION['es_admin']) {
    header("Location: login.php");
    exit();
}

// Procesar formulario de registro
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['registrar_alumno'])) {
    $expediente = $_POST['expediente'];
    $nombres = $_POST['nombres'];
    $apellidos = $_POST['apellidos'];
    $email = $_POST['email'];
    $carrera = $_POST['carrera'];
    $semestre = $_POST['semestre'];
    $nivel_ingles = $_POST['nivel_ingles'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    try {
        $stmt = $conn->prepare("INSERT INTO alumnos (expediente, nombres, apellidos, email, carrera, semestre, nivel_ingles, password) 
                              VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$expediente, $nombres, $apellidos, $email, $carrera, $semestre, $nivel_ingles, $password]);
        
        $mensaje_exito = "Alumno registrado correctamente";
    } catch(PDOException $e) {
        $mensaje_error = "Error al registrar alumno: " . $e->getMessage();
    }
}

// Obtener todos los alumnos registrados
try {
    $stmt = $conn->prepare("SELECT * FROM alumnos ORDER BY apellidos, nombres");
    $stmt->execute();
    $alumnos = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $mensaje_error = "Error al cargar los alumnos: " . $e->getMessage();
}

// Procesar eliminación de alumno
if (isset($_GET['eliminar'])) {
    $id_eliminar = $_GET['eliminar'];
    
    try {
        // Primero eliminamos las relaciones en alumno_horario
        $conn->beginTransaction();
        
        $stmt = $conn->prepare("DELETE FROM alumno_horario WHERE alumno_id = ?");
        $stmt->execute([$id_eliminar]);
        
        // Luego eliminamos al alumno
        $stmt = $conn->prepare("DELETE FROM alumnos WHERE id = ?");
        $stmt->execute([$id_eliminar]);
        
        $conn->commit();
        
        header("Location: admin_alumnos.php?exito=Alumno+eliminado+correctamente");
        exit();
    } catch(PDOException $e) {
        $conn->rollBack();
        $mensaje_error = "Error al eliminar alumno: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administración de Alumnos - FCA UAQ</title>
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
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        
        .admin-header {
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
        
        /* Formulario de registro */
        .form-container {
            margin-bottom: 30px;
            padding: 20px;
            background-color: #f8f9fa;
            border-radius: 8px;
            border: 1px solid #dee2e6;
        }
        
        .form-title {
            font-size: 20px;
            color: rgb(2, 88, 112);
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid rgb(3, 93, 107);
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #555;
        }
        
        .form-group input, 
        .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 16px;
        }
        
        .form-row {
            display: flex;
            gap: 15px;
        }
        
        .form-row .form-group {
            flex: 1;
        }
        
        .submit-btn {
            background-color: #5cb85c;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            transition: background-color 0.3s;
        }
        
        .submit-btn:hover {
            background-color: #4cae4c;
        }
        
        /* Tabla de alumnos */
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
        
        .action-btn {
            padding: 5px 10px;
            border-radius: 4px;
            text-decoration: none;
            font-size: 14px;
            margin-right: 5px;
        }
        
        .edit-btn {
            background-color: #f0ad4e;
            color: white;
        }
        
        .edit-btn:hover {
            background-color: #ec971f;
        }
        
        .delete-btn {
            background-color: #d9534f;
            color: white;
        }
        
        .delete-btn:hover {
            background-color: #c9302c;
        }
        
        /* Mensajes */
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
        
        /* Responsive */
        @media (max-width: 768px) {
            .form-row {
                flex-direction: column;
                gap: 0;
            }
            
            table {
                display: block;
                overflow-x: auto;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="logos">
            <img src="img/logo_universidad.jpeg" alt="Logo Universidad" class="logo-img">
            <img src="img/logo_FCA.jpeg" alt="Logo FCA" class="logo-img">
        </div>
        <h1>FCA - Administración de Alumnos</h1>
    </div>
    
    <div class="container">
        <?php if (isset($_GET['exito'])): ?>
            <div class="success-message"><?php echo htmlspecialchars($_GET['exito']); ?></div>
        <?php endif; ?>
        
        <?php if (isset($mensaje_exito)): ?>
            <div class="success-message"><?php echo htmlspecialchars($mensaje_exito); ?></div>
        <?php endif; ?>
        
        <?php if (isset($mensaje_error)): ?>
            <div class="error-message"><?php echo htmlspecialchars($mensaje_error); ?></div>
        <?php endif; ?>
        
        <div class="admin-header">
            <div class="welcome-message">
                Panel de Administración
            </div>
            <a href="logout.php" class="logout-btn">Cerrar Sesión</a>
        </div>
        
        <!-- Formulario de registro de alumnos -->
        <div class="form-container">
            <div class="form-title">Registrar Nuevo Alumno</div>
            <form method="POST" action="">
                <div class="form-row">
                    <div class="form-group">
                        <label for="expediente">Número de Expediente</label>
                        <input type="text" id="expediente" name="expediente" required>
                    </div>
                    <div class="form-group">
                        <label for="nombres">Nombres</label>
                        <input type="text" id="nombres" name="nombres" required>
                    </div>
                    <div class="form-group">
                        <label for="apellidos">Apellidos</label>
                        <input type="text" id="apellidos" name="apellidos" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="email">Correo Electrónico</label>
                        <input type="email" id="email" name="email" required>
                    </div>
                    <div class="form-group">
                        <label for="carrera">Carrera</label>
                        <input type="text" id="carrera" name="carrera" required>
                    </div>
                    <div class="form-group">
                        <label for="semestre">Semestre</label>
                        <select id="semestre" name="semestre" required>
                            <option value="">Seleccionar</option>
                            <?php for ($i = 1; $i <= 8; $i++): ?>
                                <option value="<?php echo $i; ?>"><?php echo $i; ?>°</option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="nivel_ingles">Nivel de Inglés</label>
                        <select id="nivel_ingles" name="nivel_ingles" required>
                            <option value="0">Ninguno</option>
                            <?php for ($i = 1; $i <= 6; $i++): ?>
                                <option value="<?php echo $i; ?>">Nivel <?php echo $i; ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="password">Contraseña</label>
                        <input type="password" id="password" name="password" required>
                    </div>
                    <div class="form-group" style="align-self: flex-end;">
                        <button type="submit" name="registrar_alumno" class="submit-btn">Registrar Alumno</button>
                    </div>
                </div>
            </form>
        </div>
        
        <!-- Tabla de alumnos registrados -->
        <div class="form-title">Alumnos Registrados</div>
        <table>
            <thead>
                <tr>
                    <th>Expediente</th>
                    <th>Nombre Completo</th>
                    <th>Email</th>
                    <th>Carrera</th>
                    <th>Semestre</th>
                    <th>Nivel Inglés</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($alumnos)): ?>
                    <?php foreach ($alumnos as $alumno): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($alumno['expediente']); ?></td>
                            <td><?php echo htmlspecialchars($alumno['apellidos'] . ' ' . $alumno['nombres']); ?></td>
                            <td><?php echo htmlspecialchars($alumno['email']); ?></td>
                            <td><?php echo htmlspecialchars($alumno['carrera']); ?></td>
                            <td><?php echo htmlspecialchars($alumno['semestre']); ?>°</td>
                            <td><?php echo $alumno['nivel_ingles'] > 0 ? 'Nivel ' . htmlspecialchars($alumno['nivel_ingles']) : 'Ninguno'; ?></td>
                            <td>
                                <a href="editar_alumno.php?id=<?php echo $alumno['id']; ?>" class="action-btn edit-btn">
                                    <i class="fas fa-edit"></i> Editar
                                </a>
                                <a href="admin_alumnos.php?eliminar=<?php echo $alumno['id']; ?>" 
                                   class="action-btn delete-btn"
                                   onclick="return confirm('¿Estás seguro de querer eliminar este alumno?');">
                                    <i class="fas fa-trash-alt"></i> Eliminar
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" style="text-align: center;">No hay alumnos registrados</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>
</html>