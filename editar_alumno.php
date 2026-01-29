<?php
session_start();
require 'conexion.php';

// Verificar si el usuario es administrador
if (!isset($_SESSION['es_admin']) || !$_SESSION['es_admin']) {
    header("Location: login.php");
    exit();
}

// Obtener ID del alumno a editar
if (!isset($_GET['id'])) {
    header("Location: admin_alumnos.php");
    exit();
}

$alumno_id = $_GET['id'];

// Obtener datos del alumno
try {
    $stmt = $conn->prepare("SELECT * FROM alumnos WHERE id = ?");
    $stmt->execute([$alumno_id]);
    $alumno = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$alumno) {
        header("Location: admin_alumnos.php?error=Alumno+no+encontrado");
        exit();
    }
} catch(PDOException $e) {
    header("Location: admin_alumnos.php?error=Error+al+obtener+alumno");
    exit();
}

// Procesar formulario de edición
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['actualizar_alumno'])) {
    $expediente = $_POST['expediente'];
    $nombres = $_POST['nombres'];
    $apellidos = $_POST['apellidos'];
    $email = $_POST['email'];
    $carrera = $_POST['carrera'];
    $semestre = $_POST['semestre'];
    $nivel_ingles = $_POST['nivel_ingles'];
    
    // Actualizar contraseña solo si se proporcionó una nueva
    $actualizar_password = !empty($_POST['password']);
    $password = $actualizar_password ? password_hash($_POST['password'], PASSWORD_DEFAULT) : null;

    try {
        if ($actualizar_password) {
            $stmt = $conn->prepare("UPDATE alumnos SET expediente = ?, nombres = ?, apellidos = ?, email = ?, 
                                  carrera = ?, semestre = ?, nivel_ingles = ?, password = ? WHERE id = ?");
            $stmt->execute([$expediente, $nombres, $apellidos, $email, $carrera, $semestre, $nivel_ingles, $password, $alumno_id]);
        } else {
            $stmt = $conn->prepare("UPDATE alumnos SET expediente = ?, nombres = ?, apellidos = ?, email = ?, 
                                  carrera = ?, semestre = ?, nivel_ingles = ? WHERE id = ?");
            $stmt->execute([$expediente, $nombres, $apellidos, $email, $carrera, $semestre, $nivel_ingles, $alumno_id]);
        }
        
        header("Location: admin_alumnos.php?exito=Alumno+actualizado+correctamente");
        exit();
    } catch(PDOException $e) {
        $mensaje_error = "Error al actualizar alumno: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Alumno - FCA UAQ</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* Estilos similares a admin_alumnos.php */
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
            max-width: 800px;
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
        
        .back-btn {
            background-color: #6c757d;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            font-size: 14px;
            transition: background-color 0.3s;
        }
        
        .back-btn:hover {
            background-color: #5a6268;
        }
        
        /* Formulario de edición */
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
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="logos">
            <img src="img/logo_universidad.jpeg" alt="Logo Universidad" class="logo-img">
            <img src="img/logo_FCA.jpeg" alt="Logo FCA" class="logo-img">
        </div>
        <h1>FCA - Editar Alumno</h1>
    </div>
    
    <div class="container">
        <?php if (isset($mensaje_error)): ?>
            <div class="error-message"><?php echo htmlspecialchars($mensaje_error); ?></div>
        <?php endif; ?>
        
        <div class="admin-header">
            <div class="welcome-message">
                Editar información del alumno
            </div>
            <a href="admin_alumnos.php" class="back-btn">
                <i class="fas fa-arrow-left"></i> Regresar
            </a>
        </div>
        
        <!-- Formulario de edición -->
        <div class="form-container">
            <div class="form-title">Datos del Alumno</div>
            <form method="POST" action="">
                <div class="form-row">
                    <div class="form-group">
                        <label for="expediente">Número de Expediente</label>
                        <input type="text" id="expediente" name="expediente" 
                               value="<?php echo htmlspecialchars($alumno['expediente']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="nombres">Nombres</label>
                        <input type="text" id="nombres" name="nombres" 
                               value="<?php echo htmlspecialchars($alumno['nombres']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="apellidos">Apellidos</label>
                        <input type="text" id="apellidos" name="apellidos" 
                               value="<?php echo htmlspecialchars($alumno['apellidos']); ?>" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="email">Correo Electrónico</label>
                        <input type="email" id="email" name="email" 
                               value="<?php echo htmlspecialchars($alumno['email']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="carrera">Carrera</label>
                        <input type="text" id="carrera" name="carrera" 
                               value="<?php echo htmlspecialchars($alumno['carrera']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="semestre">Semestre</label>
                        <select id="semestre" name="semestre" required>
                            <?php for ($i = 1; $i <= 8; $i++): ?>
                                <option value="<?php echo $i; ?>" <?php echo $i == $alumno['semestre'] ? 'selected' : ''; ?>>
                                    <?php echo $i; ?>°
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="nivel_ingles">Nivel de Inglés</label>
                        <select id="nivel_ingles" name="nivel_ingles" required>
                            <option value="0" <?php echo $alumno['nivel_ingles'] == 0 ? 'selected' : ''; ?>>Ninguno</option>
                            <?php for ($i = 1; $i <= 6; $i++): ?>
                                <option value="<?php echo $i; ?>" <?php echo $i == $alumno['nivel_ingles'] ? 'selected' : ''; ?>>
                                    Nivel <?php echo $i; ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="password">Nueva Contraseña (dejar en blanco para no cambiar)</label>
                        <input type="password" id="password" name="password">
                    </div>
                </div>
                
                <div class="form-group" style="text-align: right;">
                    <button type="submit" name="actualizar_alumno" class="submit-btn">
                        <i class="fas fa-save"></i> Actualizar Alumno
                    </button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>