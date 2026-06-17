<?php
/**
 * Controlador de Alta de Usuarios (crear_usuario.php)
 * * Gestiona la operación CREATE para nuevas credenciales administrativas.
 * Implementa validación estricta de privilegios (RBAC) y renderizado 
 * dinámico de dependencias relacionales (Roles y Departamentos).
 */

//1. CAPA DE AUTORIZACIÓN (RBAC Estricto)
session_start();
/**
 * Validación de Doble Candado:
 * Verifica simultáneamente la autenticación (sesión activa) y la 
 * autorización (Rol 1 = Administrador General). Si el visitante falla 
 * cualquiera de las dos comprobaciones, se aborta la carga del controlador.
 */
if (!isset($_SESSION['id_usuario']) || $_SESSION['id_rol'] != 1) {
    header("Location: dashboard.php");
    exit();
}

include '../context/conexion.php';
$error = "";

/**
 * ============================================================================
 * ESTADO 1: PROCESAMIENTO DE TRANSACCIÓN (Método POST)
 * ============================================================================
 * Ejecutado únicamente tras el envío del formulario.
 */
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nombre = $_POST['nombre_completo'];
    $email = $_POST['email'];
    $password_plana = $_POST['password'];
    $id_rol = $_POST['id_rol'];
    $id_departamento = $_POST['id_departamento'];

    /**
     * CRIPTOGRAFÍA DE CREDENCIALES (Zero Knowledge)
     * Se aplica hashing unidireccional a la contraseña temporal antes de que 
     * toque la base de datos, garantizando que el texto plano jamás sea persistido.
     */
    $password_hash = password_hash($password_plana, PASSWORD_DEFAULT);

    try {
        //Transacción segura mediante Sentencias Preparadas PDO
        $sql = "INSERT INTO Usuarios (nombre_completo, email, password_hash, id_rol, id_departamento) 
                VALUES (:nombre, :email, :password, :rol, :depto)";
        
        $stmt = $conexion->prepare($sql);
        $stmt->execute([
            ':nombre' => $nombre,
            ':email' => $email,
            ':password' => $password_hash,
            ':rol' => $id_rol,
            ':depto' => $id_departamento
        ]);

        // Redirección tras transacción exitosa
        header("Location: listar_usuarios.php");
        exit();

    } catch(PDOException $e) {
        /**
         * MANEJO DE INTEGRIDAD REFERENCIAL Y DUPLICIDAD
         * Intercepción del error 1062 (Duplicate entry) generado por la restricción 
         * UNIQUE de la columna 'email'. Proporciona retroalimentación controlada 
         * sin exponer excepciones de la base de datos a la vista.
         */
        if ($e->errorInfo[1] == 1062) {
            $error = "Ese correo electrónico ya está registrado. Por favor, ingresa uno distinto.";
        } else {
            $error = "Ocurrió un error inesperado al guardar el usuario: " . $e->getMessage();
        }
    }
}

/**
 * ============================================================================
 * ESTADO 2: POBLACIÓN DE INTERFAZ (Data-Driven UI)
 * ============================================================================
 * Extracción de diccionarios de datos (Tablas maestras) para construir
 * los elementos <select> de forma dinámica, previniendo valores 'hardcoded' 
 * y garantizando la escalabilidad del sistema.
 */
try {
    $stmtRoles = $conexion->query("SELECT * FROM Roles");
    $roles = $stmtRoles->fetchAll(PDO::FETCH_ASSOC);

    $stmtDeptos = $conexion->query("SELECT * FROM Departamentos");
    $departamentos = $stmtDeptos->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $error = "Error crítico al cargar catálogos de dependencias: " . $e->getMessage();
}

//2. RENDERIZADO DE LA VISTA
include '../templates/header.php';
?>

<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-dark text-white">
                    <h4 class="mb-0">Crear Nuevo Usuario</h4>
                </div>
                <div class="card-body p-4">
                    
                    <?php if ($error != ""): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>

                    <form action="crear_usuario.php" method="POST">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="nombre_completo" class="form-label fw-bold">Nombre Completo</label>
                                <input type="text" class="form-control" id="nombre_completo" name="nombre_completo" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label fw-bold">Correo Electrónico</label>
                                <input type="email" class="form-control" id="email" name="email" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label fw-bold">Contraseña Temporal</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                            <div class="form-text">El usuario podrá cambiarla más adelante.</div>
                        </div>

                        <div class="row mb-4">
                            <div class="col-md-6 mb-3">
                                <label for="id_rol" class="form-label fw-bold">Rol en el sistema</label>
                                <select class="form-select" id="id_rol" name="id_rol" required>
                                    <option value="">Selecciona un rol...</option>
                                    <!-- Dibujamos dinámicamente las opciones de la tabla Roles -->
                                    <?php foreach($roles as $rol): ?>
                                        <option value="<?php echo $rol['id_rol']; ?>">
                                            <?php echo $rol['nombre_rol']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="id_departamento" class="form-label fw-bold">Departamento</label>
                                <select class="form-select" id="id_departamento" name="id_departamento" required>
                                    <option value="">Selecciona un departamento...</option>
                                    <!-- Dibujamos dinámicamente las opciones de la tabla Departamentos -->
                                    <?php foreach($departamentos as $depto): ?>
                                        <option value="<?php echo $depto['id_departamento']; ?>">
                                            <?php echo $depto['nombre']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between">
                            <a href="listar_usuarios.php" class="btn btn-outline-secondary">Cancelar</a>
                            <button type="submit" class="btn btn-dark">Registrar Usuario</button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</div>

<?php
include '../templates/footer.php';
?>