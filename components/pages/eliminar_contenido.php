<?php
/**
 * Controlador de Eliminación Física (eliminar_contenido.php)
 * Gestiona la operación DELETE del ciclo CRUD.
 * Ejecuta un "Borrado Físico" (Hard Delete) directo en la base de datos,
 * eliminando permanentemente el registro de la tabla Contenidos.
 */

//1. BARRERA DE AUTENTICACIÓN
session_start();
if (!isset($_SESSION['id_usuario'])) {
    header("Location: login.php");
    exit();
}

include '../context/conexion.php';

/**
 * 2. INTERCEPCIÓN DE PARÁMETROS (Validación GET)
 * Se asegura de que exista un objetivo a eliminar. Si un usuario accede
 * directamente a este archivo sin un ID, la lógica lo ignora.
 */
if (isset($_GET['id'])) {
    $id_contenido = $_GET['id'];

    try {
        /**
         * 3. TRANSACCIÓN DE DESTRUCCIÓN (Hard Delete)
         * El uso de Sentencias Preparadas (:id) con PDO es absolutamente crítico aquí.
         * Previene que un atacante inyecte código malicioso en la URL (como "1 OR 1=1")
         * que podría resultar en el vaciado completo de la tabla.
         */
        $sql = "DELETE FROM Contenidos WHERE id_contenido = :id";
        $stmt = $conexion->prepare($sql);
        $stmt->execute([':id' => $id_contenido]);
        
    } catch(PDOException $e) {
        /**
         * 4. MANEJO SILENCIOSO DE EXCEPCIONES (Exception Swallowing)
         * Si el borrado falla (ej. por restricciones internas del motor MySQL),
         * el bloque catch intercepta el error fatal pero no detiene la ejecución.
         * Esto evita exponer rutas o metadatos del servidor al usuario final.
         */
    }
}

//5. REDIRECCIÓN DE RETORNO
//Concluya con éxito o no la transacción, se expulsa al usuario 
//de vuelta a la tabla general de contenidos inmediatamente.
header("Location: listar_contenidos.php");
exit();
?>