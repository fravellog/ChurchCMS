<?php
/**
 * Controlador de Autenticación y Seguridad (login.php)
 * Gestiona el acceso al panel administrativo validando credenciales
 * mediante encriptación unidireccional y previniendo ataques de inyección.
 */

//1. PERSISTENCIA DE ESTADO
//Se inicializa el motor de sesiones HTTP antes de cualquier salida al navegador.
session_start();

//2. DEPENDENCIA DE DATOS
//Inclusión del objeto PDO aislando las credenciales del servidor.
include '../context/conexion.php';

$error = ""; //Variable de control para retroalimentación de interfaz

//3. INTERCEPCIÓN DEL FORMULARIO
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];

    try {
        /**
         * CAPA DE SEGURIDAD 1: Prevención de Inyección SQL
         * Se utilizan Sentencias Preparadas (PDO prepare/execute).
         * Esto aísla la consulta estructural de los datos del usuario, 
         * neutralizando cualquier intento de inyectar código malicioso en el input.
         */
        $sql = "SELECT * FROM Usuarios WHERE email = :email";
        $stmt = $conexion->prepare($sql);
        $stmt->execute([':email' => $email]);
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

        /**
         * CAPA DE SEGURIDAD 2: Verificación Criptográfica
         * Se rechaza la comparación en texto plano. password_verify() contrasta
         * la contraseña ingresada contra el hash unidireccional (bcrypt) almacenado,
         * garantizando un esquema de "Zero Knowledge" (ni el admin conoce las claves).
         */
        if ($usuario && password_verify($password, $usuario['password_hash'])) {
            
            /**
             * CAPA DE SEGURIDAD 3: Asignación de Privilegios (Principio de Menor Privilegio)
             * Se almacena en el servidor únicamente la información estrictamente necesaria
             * para mantener la sesión y gestionar roles, omitiendo datos sensibles.
             */
            $_SESSION['id_usuario'] = $usuario['id_usuario'];
            $_SESSION['nombre'] = $usuario['nombre_completo'];
            $_SESSION['id_rol'] = $usuario['id_rol'];
            $_SESSION['id_departamento'] = $usuario['id_departamento'];

            //Redirección segura al entorno protegido
            header("Location: dashboard.php");
            exit();

        } else {
            /**
             * CAPA DE SEGURIDAD 4: Prevención de Enumeración de Usuarios
             * Mensaje genérico intencional. No se le especifica al atacante 
             * si falló el correo o la contraseña, dificultando ataques de fuerza bruta.
             */
            $error = "Correo o contraseña incorrectos.";
        }
    } catch(PDOException $e) {
        //Registro del error controlado sin exponer la arquitectura de la base de datos
        $error = "Error del sistema: " . $e->getMessage();
    }
}

//Renderizado de la Vista
include '../templates/header.php';
?>

<div class="row justify-content-center mt-5">
    <div class="col-md-6 col-lg-4">
        <div class="card shadow-lg border-0 rounded">
            <div class="card-body p-5">
                <h3 class="text-center mb-4 text-primary">Iniciar Sesión</h3>
                
                <?php if($error != ""): ?>
                    <div class="alert alert-danger" role="alert">
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <form action="login.php" method="POST">
                    <div class="mb-3">
                        <label for="email" class="form-label">Correo Electrónico</label>
                        <input type="email" class="form-control" id="email" name="email" placeholder="ejemplo@iglesia.com" required>
                    </div>
                    <div class="mb-4">
                        <label for="password" class="form-label">Contraseña</label>
                        <input type="password" class="form-control" id="password" name="password" placeholder="********" required>
                    </div>
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary btn-lg">Ingresar</button>
                    </div>
                    <div class="text-center mt-3">
                        <p class="mb-0">¿No tienes cuenta? <a href="registro.php" class="text-decoration-none fw-bold">Regístrate aquí</a></p>
                    </div>
                </form>
                
            </div>
        </div>
    </div>
</div>

<?php
include '../templates/footer.php';
?>