<?php
/**
 * Controlador de Inserción de Datos (crear_contenido.php)
 * Gestiona la operación CREATE del ciclo CRUD.
 * Aplica el principio DRY al adaptar dinámicamente la captura de datos
 * y la interfaz (Noticia vs Evento) manteniendo una única transacción SQL.
 */

//1. BARRERA DE AUTENTICACIÓN
session_start();
if (!isset($_SESSION['id_usuario'])) {
    header("Location: login.php");
    exit();
}

include '../context/conexion.php';

//2. RECONOCIMIENTO DE CONTEXTO
$tipo_modulo = isset($_GET['tipo']) ? $_GET['tipo'] : 'Noticia';
$error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    //Captura de datos estándar del formulario (Input)
    $titulo = $_POST['titulo'];
    $cuerpo = $_POST['cuerpo'];
    $visibilidad = $_POST['visibilidad'];
    
    /**
     * 3. INYECCIÓN DE CONFIANZA (Seguridad de Autoría)
     * Regla de Negocio: La autoría y el departamento NO se capturan del formulario HTML
     * (donde un atacante podría manipular el DOM para suplantar identidad).
     * Se extraen directamente de la sesión encriptada del servidor, 
     * garantizando la integridad absoluta de la auditoría.
     */
    $id_usuario = $_SESSION['id_usuario'];
    $id_departamento = $_SESSION['id_departamento'];
    
    /**
     * 4. MUTACIÓN ESTRUCTURAL (Manejo de Nulos)
     * Lógica Condicional: Si el módulo es 'Evento', se captura la fecha específica. 
     * Si es 'Noticia', se fuerza un valor NULL explícito. Esto respeta la integridad 
     * referencial de la tabla sin generar errores de tipo de dato en MySQL.
     */
    $fecha_evento = null;
    if ($tipo_modulo == 'Evento' && isset($_POST['fecha_evento'])) {
        $fecha_evento = $_POST['fecha_evento'];
    }

    try {
        /**
         * 5. TRANSACCIÓN SEGURA (Capa de Persistencia)
         * Se utiliza PDO Prepare para prevenir Inyección SQL.
         * El motor PDO se encarga de parsear el NULL de $fecha_evento 
         * de forma nativa y segura cuando se trata de una Noticia.
         */
        $sql = "INSERT INTO Contenidos (titulo, cuerpo, tipo_modulo, visibilidad, id_usuario, id_departamento, fecha_evento) 
                VALUES (:titulo, :cuerpo, :tipo_modulo, :visibilidad, :id_usuario, :id_departamento, :fecha_evento)";
        
        $stmt = $conexion->prepare($sql);
        $stmt->execute([
            ':titulo' => $titulo,
            ':cuerpo' => $cuerpo,
            ':tipo_modulo' => $tipo_modulo,
            ':visibilidad' => $visibilidad,
            ':id_usuario' => $id_usuario,
            ':id_departamento' => $id_departamento,
            ':fecha_evento' => $fecha_evento 
        ]);

        //6. REDIRECCIÓN DE ESTADO
        //Retorno al panel de administración conservando el contexto visual
        header("Location: listar_contenidos.php?tipo=" . $tipo_modulo);
        exit();

    } catch(PDOException $e) {
        // Intercepción de violaciones de integridad en la base de datos
        $error = "Error al guardar: " . $e->getMessage();
    }
}

include '../templates/header.php';
?>

<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow-sm border-0">
                <div class="card-header <?php echo $tipo_modulo == 'Evento' ? 'bg-success' : 'bg-primary'; ?> text-white">
                    <h4 class="mb-0">Crear Nuev<?php echo $tipo_modulo == 'Noticia' ? 'a Noticia' : 'o Evento'; ?></h4>
                </div>
                <div class="card-body p-4">
                    
                    <?php if ($error != ""): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>

                    <form action="crear_contenido.php?tipo=<?php echo $tipo_modulo; ?>" method="POST">
                        
                        <div class="mb-3">
                            <label for="titulo" class="form-label fw-bold">Título del <?php echo $tipo_modulo == 'Noticia' ? 'aviso' : 'evento'; ?></label>
                            <input type="text" class="form-control" id="titulo" name="titulo" required>
                        </div>

                        <?php if ($tipo_modulo == 'Evento'): ?>
                        <div class="mb-3">
                            <label for="fecha_evento" class="form-label fw-bold">Fecha y Hora del Evento</label>
                            <input type="datetime-local" class="form-control" id="fecha_evento" name="fecha_evento" required>
                        </div>
                        <?php endif; ?>

                        <div class="mb-3">
                            <label for="cuerpo" class="form-label fw-bold">Cuerpo del mensaje</label>
                            <textarea class="form-control" id="cuerpo" name="cuerpo" rows="6" required></textarea>
                        </div>

                        <div class="mb-4">
                            <label for="visibilidad" class="form-label fw-bold">Visibilidad</label>
                            <select class="form-select" id="visibilidad" name="visibilidad">
                                <option value="1">Público (Todos lo pueden ver)</option>
                                <option value="0">Oculto (Solo borrador / privado)</option>
                            </select>
                        </div>

                        <div class="d-flex justify-content-between">
                            <a href="listar_contenidos.php?tipo=<?php echo $tipo_modulo; ?>" class="btn btn-outline-secondary">Cancelar</a>
                            <button type="submit" class="btn <?php echo $tipo_modulo == 'Evento' ? 'btn-success' : 'btn-primary'; ?>">Guardar <?php echo $tipo_modulo; ?></button>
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