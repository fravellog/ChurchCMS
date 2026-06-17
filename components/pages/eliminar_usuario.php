<?php
/**
 * Controlador de Eliminación de Accesos (eliminar_usuario.php)
 * * Gestiona la operación DELETE para las credenciales del sistema.
 * Implementa validaciones estrictas de servidor contra el auto-bloqueo 
 * y maneja las restricciones de llaves foráneas para proteger la base de datos.
 */

// 1. CAPA DE AUTORIZACIÓN (RBAC Estricto Nivel 2)
session_start();
if (!isset($_SESSION['id_usuario']) || $_SESSION['id_rol'] != 1) {
    header("Location: dashboard.php");
    exit();
}

include '../context/conexion.php';

/**
 * 2. INTERCEPCIÓN DE PARÁMETROS Y BARRERA LÓGICA
 */
if (isset($_GET['id'])) {
    $id_eliminar = $_GET['id'];

    /**
     * CAPA DE SEGURIDAD 3: Prevención de Auto-Bloqueo del Servidor
     * Validacion Server-Side (Backend): Aunque el botón de eliminación está oculto 
     * en la vista HTML, esta regla previene el "Forced Browsing". Si el Administrador 
     * intenta forzar su propio ID a través de la URL, la transacción se aborta 
     * para evitar que el sistema quede sin administradores activos.
     */
    if ($id_eliminar == $_SESSION['id_usuario']) {
        header("Location: listar_usuarios.php");
        exit();
    }

    try {
        // Transacción de Destrucción Física (Hard Delete) con prevención de SQL Inyection
        $sql = "DELETE FROM Usuarios WHERE id_usuario = :id";
        $stmt = $conexion->prepare($sql);
        $stmt->execute([':id' => $id_eliminar]);
        
    } catch(PDOException $e) {
        /**
         * 3. MANEJO DE INTEGRIDAD REFERENCIAL (Exception Swallowing)
         * Intercepción del error MySQL 1451 (Foreign Key Constraint Failure).
         * Regla de Negocio: La base de datos impide borrar físicamente a un usuario 
         * si éste tiene registros "hijos" en la tabla Contenidos (noticias o eventos).
         * Este bloque atrapa la excepción fatal para evitar la caída de la aplicación, 
         * degradando la interfaz de forma controlada y silenciosa.
         */
        if ($e->errorInfo[1] == 1451) {
            // (Pendiente escalar a UI): Registrar mensaje flash en sesión 
            // notificando la restricción de registros dependientes.
        }
    }
}

// 4. REDIRECCIÓN DE ESTADO
header("Location: listar_usuarios.php");
exit();
?>