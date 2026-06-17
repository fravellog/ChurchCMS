<?php
/**
 * Controlador de Listado Dinámico (listar_contenidos.php)
 * Renderiza la tabla de administración (DataGrid) para las operaciones CRUD.
 * Implementa el principio DRY utilizando un único archivo para gestionar 
 * múltiples entidades (Noticias y Eventos) basándose en el pase de parámetros GET.
 */

//1. BARRERA DE AUTENTICACIÓN
session_start();
if (!isset($_SESSION['id_usuario'])) {
    header("Location: login.php");
    exit();
}

include '../context/conexion.php';

/**
 * 2. RECONOCIMIENTO DE CONTEXTO (Enrutamiento Dinámico)
 * Se captura la variable 'tipo' enviada por la URL (GET).
 * Si no se proporciona un tipo (acceso directo), el sistema aplica 'Noticia' 
 * como valor por defecto (Fallback) para evitar errores fatales en la consulta SQL.
 */
$tipo_modulo = isset($_GET['tipo']) ? $_GET['tipo'] : 'Noticia';

try {
    /**
     * 3. EXTRACCIÓN RELACIONAL DE DATOS
     * - Se utiliza un INNER JOIN para relacionar al autor (Usuarios) con su publicación.
     * - Se aplica un filtro dinámico (WHERE tipo_modulo = :tipo) a través de sentencias 
     * preparadas PDO para evitar Inyección SQL por manipulación de la URL.
     * - Ordenamiento descendente para garantizar que lo más reciente aparezca primero en el panel.
     */
    $sql = "SELECT c.id_contenido, c.titulo, c.fecha_publicacion, c.fecha_evento, c.visibilidad, u.nombre_completo 
            FROM Contenidos c 
            INNER JOIN Usuarios u ON c.id_usuario = u.id_usuario 
            WHERE c.tipo_modulo = :tipo 
            ORDER BY c.fecha_publicacion DESC";
            
    $stmt = $conexion->prepare($sql);
    $stmt->execute([':tipo' => $tipo_modulo]);
    
    $contenidos = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    //Intercepción de fallos en la persistencia de datos
    $error = "Error al cargar los datos: " . $e->getMessage();
}

include '../templates/header.php';
?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="text-primary">Gestión de <?php echo $tipo_modulo == 'Noticia' ? 'Noticias' : 'Eventos'; ?></h2>
        
        <a href="crear_contenido.php?tipo=<?php echo $tipo_modulo; ?>" class="btn btn-primary">
            + Nuev<?php echo $tipo_modulo == 'Noticia' ? 'a Noticia' : 'o Evento'; ?>
        </a>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Título</th>
                            <th>Autor</th>
                            
                            <?php if($tipo_modulo == 'Evento'): ?>
                                <th>Fecha del Evento</th>
                            <?php endif; ?>
                            
                            <th>Fecha de Publicación</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($contenidos) > 0): ?>
                            <?php foreach ($contenidos as $item): ?>
                                <tr>
                                    <td><?php echo $item['id_contenido']; ?></td>
                                    <td class="fw-bold"><?php echo $item['titulo']; ?></td>
                                    <td><?php echo $item['nombre_completo']; ?></td>
                                    
                                    <?php if($tipo_modulo == 'Evento'): ?>
                                        <td class="text-success fw-bold">
                                            <?php echo $item['fecha_evento'] ? date('d/m/Y H:i', strtotime($item['fecha_evento'])) : 'Sin definir'; ?>
                                        </td>
                                    <?php endif; ?>

                                    <td><?php echo date('d/m/Y H:i', strtotime($item['fecha_publicacion'])); ?></td>
                                    <td>
                                        <?php if ($item['visibilidad'] == 1): ?>
                                            <span class="badge bg-success">Público</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Oculto</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="editar_contenido.php?id=<?php echo $item['id_contenido']; ?>" class="btn btn-sm btn-outline-primary">Editar</a>
                                        <a href="eliminar_contenido.php?id=<?php echo $item['id_contenido']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('¿Estás seguro de que deseas eliminar este registro?');">Borrar</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="<?php echo $tipo_modulo == 'Evento' ? '7' : '6'; ?>" class="text-center text-muted py-4">
                                    No hay <?php echo strtolower($tipo_modulo); ?>s publicad<?php echo $tipo_modulo == 'Noticia' ? 'a' : 'o'; ?>s todavía.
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