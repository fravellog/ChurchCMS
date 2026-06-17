<?php
/**
 * Controlador de Modificación de Credenciales (editar_usuario.php)
 * * Gestiona la operación UPDATE para los accesos del sistema.
 * Implementa el patrón de "Controlador de Doble Estado" junto con 
 * Criptografía Condicional y sincronización de sesiones en tiempo de ejecución.
 */

// 1. CAPA DE AUTORIZACIÓN (RBAC Estricto Nivel 2)
session_start();
if (!isset($_SESSION['id_usuario']) || $_SESSION['id_rol'] != 1) {
    header("Location: dashboard.php");
    exit();
}

include '../context/conexion.php';
$error = "";

/**
 * ============================================================================
 * ESTADO 1: PROCESAMIENTO DE MUTACIÓN (Método POST)
 * ============================================================================
 */
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_editar = $_POST['id_usuario'];
    $nombre = $_POST['nombre_completo'];
    $email = $_POST['email'];
    $password_nueva = $_POST['password'];
    $id_rol = $_POST['id_rol'];
    $id_departamento = $_POST['id_departamento'];

    try {
        /**
         * LÓGICA DE CRIPTOGRAFÍA CONDICIONAL (Patrón de Omisión)
         * Se evalúa el input de la contraseña. Si está vacío, se aplica una consulta
         * SQL que omite la columna password_hash, preservando la credencial intacta.
         * Si contiene datos, se aplica hashing y se sobreescribe la credencial.
         */
        if (empty($password_nueva)) {
            $sql = "UPDATE Usuarios 
                    SET nombre_completo = :nombre, email = :email, id_rol = :rol, id_departamento = :depto 
                    WHERE id_usuario = :id";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([
                ':nombre' => $nombre, ':email' => $email, ':rol' => $id_rol, ':depto' => $id_departamento, ':id' => $id_editar
            ]);
        } else {
            $password_hash = password_hash($password_nueva, PASSWORD_DEFAULT);
            $sql = "UPDATE Usuarios 
                    SET nombre_completo = :nombre, email = :email, password_hash = :password, id_rol = :rol, id_departamento = :depto 
                    WHERE id_usuario = :id";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([
                ':nombre' => $nombre, ':email' => $email, ':password' => $password_hash, ':rol' => $id_rol, ':depto' => $id_departamento, ':id' => $id_editar
            ]);
        }

        /**
         * SINCRONIZACIÓN DE ESTADO ACTIVO (Session Sync)
         * Si el Administrador modifica su propio perfil, la variable de sesión 
         * se actualiza en memoria RAM. Esto asegura que la interfaz gráfica (Navbar) 
         * refleje los cambios inmediatamente sin requerir un re-login.
         */
        if ($id_editar == $_SESSION['id_usuario']) {
            $_SESSION['nombre'] = $nombre;
        }

        // Redirección de estado
        header("Location: listar_usuarios.php");
        exit();

    } catch(PDOException $e) {
        // Intercepción de violación de restricción UNIQUE (Correos duplicados)
        if ($e->errorInfo[1] == 1062) {
            $error = "Ese correo ya está registrado por otra persona.";
        } else {
            $error = "Error al actualizar la entidad: " . $e->getMessage();
        }
    }
}

/**
 * ============================================================================
 * ESTADO 2: POBLACIÓN DE INTERFAZ (Método GET)
 * ============================================================================
 */
if (isset($_GET['id'])) {
    $id_editar = $_GET['id'];
    
    try {
        // Extracción de estado actual del usuario
        $stmtUser = $conexion->prepare("SELECT * FROM Usuarios WHERE id_usuario = :id");
        $stmtUser->execute([':id' => $id_editar]);
        $usuario_editar = $stmtUser->fetch(PDO::FETCH_ASSOC);

        // Control lógido de registros huérfanos/inexistentes
        if (!$usuario_editar) die("Error crítico: Credencial no encontrada en el sistema.");

        // Extracción Data-Driven para los elementos <select>
        $roles = $conexion->query("SELECT * FROM Roles")->fetchAll(PDO::FETCH_ASSOC);
        $departamentos = $conexion->query("SELECT * FROM Departamentos")->fetchAll(PDO::FETCH_ASSOC);

    } catch(PDOException $e) {
        $error = "Error de persistencia al cargar dependencias: " . $e->getMessage();
    }
} else {
    // Protección contra Forced Browsing
    header("Location: listar_usuarios.php");
    exit();
}

// 3. RENDERIZADO DE VISTA
include '../templates/header.php';
?>

<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-warning text-dark">
                    <h4 class="mb-0">Editar Usuario</h4>
                </div>
                <div class="card-body p-4">
                    
                    <?php if ($error != ""): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>

                    <form action="editar_usuario.php?id=<?php echo $id_editar; ?>" method="POST">
                        
                        <input type="hidden" name="id_usuario" value="<?php echo $usuario_editar['id_usuario']; ?>">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="nombre_completo" class="form-label fw-bold">Nombre Completo</label>
                                <input type="text" class="form-control" id="nombre_completo" name="nombre_completo" required value="<?php echo $usuario_editar['nombre_completo']; ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label fw-bold">Correo Electrónico</label>
                                <input type="email" class="form-control" id="email" name="email" required value="<?php echo $usuario_editar['email']; ?>">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label fw-bold">Nueva Contraseña (Opcional)</label>
                            <input type="password" class="form-control" id="password" name="password" placeholder="Deja en blanco para conservar la actual">
                        </div>

                        <div class="row mb-4">
                            <div class="col-md-6 mb-3">
                                <label for="id_rol" class="form-label fw-bold">Rol en el sistema</label>
                                <select class="form-select" id="id_rol" name="id_rol" required>
                                    <?php foreach($roles as $rol): ?>
                                        <option value="<?php echo $rol['id_rol']; ?>" <?php if($usuario_editar['id_rol'] == $rol['id_rol']) echo 'selected'; ?>>
                                            <?php echo $rol['nombre_rol']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="id_departamento" class="form-label fw-bold">Departamento</label>
                                <select class="form-select" id="id_departamento" name="id_departamento" required>
                                    <?php foreach($departamentos as $depto): ?>
                                        <option value="<?php echo $depto['id_departamento']; ?>" <?php if($usuario_editar['id_departamento'] == $depto['id_departamento']) echo 'selected'; ?>>
                                            <?php echo $depto['nombre']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between">
                            <a href="listar_usuarios.php" class="btn btn-outline-secondary">Cancelar</a>
                            <button type="submit" class="btn btn-warning text-dark">Guardar Cambios</button>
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