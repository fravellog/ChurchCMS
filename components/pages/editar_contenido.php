<?php
/**
 * Controlador de Modificación de Datos (editar_contenido.php)
 * * Gestiona la operación UPDATE del ciclo CRUD.
 * Implementa el patrón de "Controlador de Doble Estado", manejando tanto 
 * la renderización del formulario pre-poblado (GET) como la transacción 
 * de actualización en la base de datos (POST) en un mismo entorno.
 */

//1. BARRERA DE AUTENTICACIÓN
session_start();
if (!isset($_SESSION['id_usuario'])) {
    header("Location: login.php");
    exit();
}

include '../context/conexion.php';
$error = "";

/**
 * ============================================================================
 * ESTADO 1: EL ESCRITOR (Procesamiento de Mutación - Método POST)
 * ============================================================================
 * Se ejecuta únicamente cuando el usuario envía el formulario.
 * Captura los datos mutados y actualiza la persistencia.
 */
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    //Recuperación de estado a través de campos ocultos (Hidden Inputs)
    $id_contenido = $_POST['id_contenido'];
    $tipo_modulo = $_POST['tipo_modulo']; 
    
    //Captura de datos mutables
    $titulo = $_POST['titulo'];
    $cuerpo = $_POST['cuerpo'];
    $visibilidad = $_POST['visibilidad'];
    
    /**
     * MANTENIMIENTO DE INTEGRIDAD REFERENCIAL
     * Al igual que en la creación, se verifica el tipo de módulo para decidir
     * si se actualiza la fecha temporal o se fuerza a NULL.
     */
    $fecha_evento = null;
    if ($tipo_modulo == 'Evento' && isset($_POST['fecha_evento'])) {
        $fecha_evento = $_POST['fecha_evento'];
    }

    try {
        /**
         * TRANSACCIÓN UPDATE SEGURA
         * La actualización está estrictamente limitada por la cláusula WHERE id_contenido.
         * Se utilizan Sentencias Preparadas (PDO) para evitar sobreescrituras maliciosas.
         */
        $sql = "UPDATE Contenidos 
                SET titulo = :titulo, cuerpo = :cuerpo, visibilidad = :visibilidad, fecha_evento = :fecha_evento 
                WHERE id_contenido = :id";
                
        $stmt = $conexion->prepare($sql);
        $stmt->execute([
            ':titulo' => $titulo,
            ':cuerpo' => $cuerpo,
            ':visibilidad' => $visibilidad,
            ':fecha_evento' => $fecha_evento,
            ':id' => $id_contenido
        ]);
        
        // Redirección contextual tras una actualización exitosa
        header("Location: listar_contenidos.php?tipo=" . $tipo_modulo);
        exit();
        
    } catch(PDOException $e) {
        $error = "Error al actualizar: " . $e->getMessage();
    }
}

/**
 * ============================================================================
 * ESTADO 2: EL LECTOR (Población de Interfaz - Método GET)
 * ============================================================================
 * Se ejecuta cuando el usuario hace clic en "Editar" desde la tabla.
 * Extrae los datos actuales para rellenar los inputs del formulario.
 */
if (isset($_GET['id'])) {
    $id_contenido = $_GET['id'];
    
    try {
        //Extracción directa por Clave Primaria
        $sql = "SELECT * FROM Contenidos WHERE id_contenido = :id";
        $stmt = $conexion->prepare($sql);
        $stmt->execute([':id' => $id_contenido]);
        $contenido = $stmt->fetch(PDO::FETCH_ASSOC);

        //Control de Excepciones Lógicas: Evita editar registros inexistentes
        if (!$contenido) die("Error crítico: Registro de contenido no encontrado.");
        
    } catch(PDOException $e) {
        $error = "Error al cargar los datos de origen: " . $e->getMessage();
    }
} else {
    //Barrera contra acceso directo sin parámetros (Forced Browsing)
    header("Location: dashboard.php");
    exit();
}

//3. RENDERIZADO DE LA VISTA
include '../templates/header.php';
?>

<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow-sm border-0">
                <div class="card-header <?php echo $contenido['tipo_modulo'] == 'Evento' ? 'bg-success bg-opacity-75' : 'bg-warning'; ?> text-dark">
                    <h4 class="mb-0 text-white">Editar <?php echo $contenido['tipo_modulo']; ?></h4>
                </div>
                <div class="card-body p-4">
                    
                    <?php if ($error != ""): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>

                    <form action="editar_contenido.php" method="POST">
                        
                        <input type="hidden" name="id_contenido" value="<?php echo $contenido['id_contenido']; ?>">
                        <input type="hidden" name="tipo_modulo" value="<?php echo $contenido['tipo_modulo']; ?>">
                        
                        <div class="mb-3">
                            <label for="titulo" class="form-label fw-bold">Título</label>
                            <input type="text" class="form-control" id="titulo" name="titulo" required value="<?php echo $contenido['titulo']; ?>">
                        </div>

                        <?php if ($contenido['tipo_modulo'] == 'Evento'): ?>
                        <div class="mb-3">
                            <label for="fecha_evento" class="form-label fw-bold">Fecha y Hora del Evento</label>
                            <input type="datetime-local" class="form-control" id="fecha_evento" name="fecha_evento" required 
                                   value="<?php echo $contenido['fecha_evento'] ? date('Y-m-d\TH:i', strtotime($contenido['fecha_evento'])) : ''; ?>">
                        </div>
                        <?php endif; ?>

                        <div class="mb-3">
                            <label for="cuerpo" class="form-label fw-bold">Cuerpo del mensaje</label>
                            <textarea class="form-control" id="cuerpo" name="cuerpo" rows="6" required><?php echo $contenido['cuerpo']; ?></textarea>
                        </div>

                        <div class="mb-4">
                            <label for="visibilidad" class="form-label fw-bold">Visibilidad</label>
                            <select class="form-select" id="visibilidad" name="visibilidad">
                                <option value="1" <?php if($contenido['visibilidad'] == 1) echo 'selected'; ?>>Público (Todos lo pueden ver)</option>
                                <option value="0" <?php if($contenido['visibilidad'] == 0) echo 'selected'; ?>>Oculto (Solo borrador / privado)</option>
                            </select>
                        </div>

                        <div class="d-flex justify-content-between">
                            <a href="listar_contenidos.php?tipo=<?php echo $contenido['tipo_modulo']; ?>" class="btn btn-outline-secondary">Cancelar</a>
                            <button type="submit" class="btn <?php echo $contenido['tipo_modulo'] == 'Evento' ? 'btn-success' : 'btn-warning text-dark'; ?>">Guardar Cambios</button>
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