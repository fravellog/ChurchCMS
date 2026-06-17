<?php
/**
 * Controlador de Gestión de Cuentas (listar_usuarios.php)
 * Vista exclusiva para el rol de Administrador.
 * Renderiza el DataGrid de accesos al sistema, aplicando normalización 
 * relacional y barreras estrictas contra la escalada de privilegios.
 */

//1. CAPA DE AUTENTICACIÓN (Nivel 1)
session_start();
if (!isset($_SESSION['id_usuario'])) {
    header("Location: login.php");
    exit();
}

/**
 * 2. CAPA DE AUTORIZACIÓN RBAC (Nivel 2 - Protección de Ruta)
 * Regla de Negocio: Se implementa un Control de Acceso Basado en Roles estricto.
 * Si un usuario autenticado (ej. Feligrés) intenta acceder a este controlador 
 * mediante "Forced Browsing" (digitando la URL directa), la ejecución se aborta 
 * inmediatamente y se le expulsa de regreso a su panel permitido.
 */
if ($_SESSION['id_rol'] != 1) {
    header("Location: dashboard.php");
    exit();
}

include '../context/conexion.php';

try {
    /**
     * 3. EXTRACCIÓN Y NORMALIZACIÓN DE DATOS
     * Se ejecuta una consulta con Doble INNER JOIN.
     * Esta arquitectura relacional permite mantener la tabla Usuarios ligera (guardando solo IDs),
     * mientras la vista ensambla dinámicamente los valores literales (nombre del rol y departamento)
     * solicitándolos a sus respectivas tablas maestras en tiempo de ejecución.
     */
    $sql = "SELECT u.id_usuario, u.nombre_completo, u.email, r.nombre_rol, d.nombre as nombre_departamento 
            FROM Usuarios u 
            INNER JOIN Roles r ON u.id_rol = r.id_rol 
            INNER JOIN Departamentos d ON u.id_departamento = d.id_departamento 
            ORDER BY u.id_usuario ASC";
            
    $stmt = $conexion->prepare($sql);
    $stmt->execute();
    
    $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    //Intercepción de fallos en la persistencia de datos
    $error = "Error crítico al cargar la matriz de usuarios: " . $e->getMessage();
}

//4. RENDERIZADO DE INTERFAZ
include '../templates/header.php';
?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="text-dark">Gestión de Usuarios</h2>
        <!-- Botón para crear nuevo usuario -->
        <a href="crear_usuario.php" class="btn btn-dark">
            + Nuevo Usuario
        </a>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Nombre Completo</th>
                            <th>Correo Electrónico</th>
                            <th>Rol</th>
                            <th>Departamento</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($usuarios) > 0): ?>
                            <?php foreach ($usuarios as $usuario): ?>
                                <tr>
                                    <td><?php echo $usuario['id_usuario']; ?></td>
                                    <td class="fw-bold"><?php echo $usuario['nombre_completo']; ?></td>
                                    <td><?php echo $usuario['email']; ?></td>
                                    <td><span class="badge bg-secondary"><?php echo $usuario['nombre_rol']; ?></span></td>
                                    <td><?php echo $usuario['nombre_departamento']; ?></td>
                                    <td>
                                        <a href="editar_usuario.php?id=<?php echo $usuario['id_usuario']; ?>" class="btn btn-sm btn-outline-primary">Editar</a>
                                        
                                        <!-- Evitamos que el usuario actual se borre a sí mismo -->
                                        <?php if ($usuario['id_usuario'] != $_SESSION['id_usuario']): ?>
                                            <a href="eliminar_usuario.php?id=<?php echo $usuario['id_usuario']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('¿Seguro que deseas eliminar este usuario?');">Borrar</a>
                                        <?php else: ?>
                                            <span class="text-muted small ms-2">(Tú)</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">
                                    No hay usuarios registrados.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
        </div>
    </div>
</div>

<?php
include '../templates/footer.php';
?>