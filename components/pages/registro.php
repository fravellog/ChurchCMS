<?php
/**
 * Controlador de Registro Público (registro.php)
 * Gestiona la creación de nuevas cuentas desde la vista pública.
 * Implementa el patrón de "Registro Silencioso" para prevenir la escalada 
 * de privilegios y garantiza la encriptación unidireccional de credenciales.
 */

//1. CONTROL DE ACCESO
session_start();
//Validación arquitectónica: Si existe una sesión activa, se bloquea el acceso
//al formulario de registro y se redirige al panel de control para evitar duplicidades.
if (isset($_SESSION['id_usuario'])) {
    header("Location: dashboard.php");
    exit();
}

//2. DEPENDENCIA DE DATOS
include '../context/conexion.php'; 

$error = "";
$exito = "";

//3. PROCESAMIENTO DEL FORMULARIO
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nombre = $_POST['nombre_completo'];
    $email = $_POST['email'];
    $password_plana = $_POST['password'];
    
    /**
     * CAPA DE SEGURIDAD 1: Prevención de Escalada de Privilegios
     * Se asigna el ID de Rol (2 = Feligrés) y Departamento (1 = General) 
     * de forma inmutable desde el backend (Registro Silencioso). 
     * Esto impide que un usuario malintencionado altere el formulario HTML 
     * para autoasignarse permisos de Administrador.
     */
    $id_rol_feligres = 2; 
    $id_departamento_generico = 1; 

    /**
     * CAPA DE SEGURIDAD 2: Encriptación Unidireccional (Hashing)
     * La contraseña plana jamás transita hacia la base de datos.
     * Se aplica el algoritmo bcrypt (PASSWORD_DEFAULT) generando un hash 
     * con salting automático que la hace invulnerable a ataques de diccionario.
     */
    $password_hash = password_hash($password_plana, PASSWORD_DEFAULT);

    try {
        /**
         * CAPA DE SEGURIDAD 3: Prevención de Inyección SQL
         * Al igual que en la autenticación, se utilizan Sentencias Preparadas (PDO).
         */
        $sql = "INSERT INTO Usuarios (nombre_completo, email, password_hash, id_rol, id_departamento) 
                VALUES (:nombre, :email, :password, :rol, :depto)";
        
        $stmt = $conexion->prepare($sql);
        $stmt->execute([
            ':nombre' => $nombre,
            ':email' => $email,
            ':password' => $password_hash,
            ':rol' => $id_rol_feligres,
            ':depto' => $id_departamento_generico
        ]);

        $exito = "¡Cuenta creada con éxito! Ahora puedes iniciar sesión.";

    } catch(PDOException $e) {
        /**
         * MANEJO DE EXCEPCIONES: Control de Duplicidad
         * Se intercepta específicamente el código de error SQL 1062 (Duplicate entry)
         * para gestionar el intento de registro con un correo ya existente,
         * proporcionando un feedback amigable sin exponer la consulta fallida.
         */
        if ($e->errorInfo[1] == 1062) {
            $error = "Ese correo ya está registrado en nuestro sistema.";
        } else {
            //Registro genérico para otros errores de persistencia
            $error = "Error al registrar: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro - ChurchCMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center" style="height: 100vh;">

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card shadow border-0">
                <div class="card-body p-5">
                    <h3 class="text-center mb-4 text-primary">Crear Cuenta</h3>
                    
                    <?php if ($error != ""): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>

                    <?php if ($exito != ""): ?>
                        <div class="alert alert-success">
                            <?php echo $exito; ?> <br>
                            <a href="login.php" class="alert-link">Ir al Login</a>
                        </div>
                    <?php endif; ?>

                    <form action="registro.php" method="POST">
                        <div class="mb-3">
                            <label for="nombre_completo" class="form-label fw-bold">Nombre Completo</label>
                            <input type="text" class="form-control" id="nombre_completo" name="nombre_completo" required>
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label fw-bold">Correo Electrónico</label>
                            <input type="email" class="form-control" id="email" name="email" required>
                        </div>
                        <div class="mb-4">
                            <label for="password" class="form-label fw-bold">Contraseña</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 mb-3">Registrarme</button>
                    </form>
                    
                    <div class="text-center mt-3">
                        <p class="mb-0">¿Ya tienes una cuenta? <a href="login.php" class="text-decoration-none fw-bold">Inicia sesión aquí</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>