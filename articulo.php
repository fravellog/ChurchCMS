<?php
/**
 * Controlador de Vista de Detalle (articulo.php)
 * * Renderiza la lectura completa de un contenido específico (Noticia o Evento).
 * Implementa validación de parámetros URL y consultas relacionales,
 * manteniendo la barrera estricta de visibilidad pública.
 */

//1. DEPENDENCIA DE DATOS
include 'components/context/conexion.php';

//2. VALIDACIÓN DE ENTRADA (Manejo de estado GET)
//Se asegura la existencia del parámetro 'id' en la URL para evitar errores fatales.
if (isset($_GET['id'])) {
    $id_contenido = $_GET['id'];

    try {
        /**
         * CAPA DE SEGURIDAD Y CONSULTA RELACIONAL
         * - INNER JOIN: Relaciona la tabla Contenidos con Usuarios para obtener el nombre del autor
         * sin comprometer otros datos sensibles del usuario.
         * - Sentencias Preparadas (PDO): Previene Inyección SQL a través del parámetro GET.
         * - Regla de Negocio: c.visibilidad = 1 asegura que los borradores no puedan ser
         * accedidos forzando manualmente un ID válido en la URL (Prevención de Forced Browsing).
         */
        $sql = "SELECT c.*, u.nombre_completo 
                FROM Contenidos c 
                INNER JOIN Usuarios u ON c.id_usuario = u.id_usuario 
                WHERE c.id_contenido = :id AND c.visibilidad = 1";
        
        $stmt = $conexion->prepare($sql);
        $stmt->execute([':id' => $id_contenido]);
        $articulo = $stmt->fetch(PDO::FETCH_ASSOC);

        //3. CONTROL DE ACCESO (Manejo de Errores 404 lógicos)
        //Si la consulta no devuelve resultados (el ID no existe o es un borrador oculto),
        //se expulsa al visitante a la página principal de forma silenciosa.
        if (!$articulo) {
            header("Location: index.php");
            exit();
        }

    } catch(PDOException $e) {
        //Intercepción de excepciones de la base de datos
        die("Error al cargar el artículo: " . $e->getMessage());
    }
} else {
    //Expulsión de seguridad si se intenta acceder al archivo directamente sin parámetros URL
    header("Location: index.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $articulo['titulo']; ?> - ChurchCMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">ChurchCMS</a>
        <div class="ms-auto">
            <a href="index.php" class="btn btn-outline-light btn-sm">Volver al Inicio</a>
        </div>
    </div>
</nav>

<div class="container mb-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow-sm border-0">
                <div class="card-body p-5">
                    
                    <div class="badge <?php echo $articulo['tipo_modulo'] == 'Evento' ? 'bg-success' : 'bg-primary'; ?> mb-3 fs-6">
                        <?php echo $articulo['tipo_modulo']; ?>
                    </div>
                    
                    <h1 class="fw-bold mb-3"><?php echo $articulo['titulo']; ?></h1>
                    
                    <div class="text-muted mb-4 pb-3 border-bottom">
                        <strong>Publicado por:</strong> <?php echo $articulo['nombre_completo']; ?> <br>
                        <strong>Fecha:</strong> <?php echo date('d/m/Y \a \l\a\s H:i', strtotime($articulo['fecha_publicacion'])); ?>
                        
                        <?php if($articulo['tipo_modulo'] == 'Evento'): ?>
                            <br><strong class="text-success">Fecha del Evento: <?php echo date('d/m/Y H:i', strtotime($articulo['fecha_evento'])); ?></strong>
                        <?php endif; ?>
                    </div>

                    <div class="fs-5" style="line-height: 1.8;">
                        <?php echo nl2br($articulo['cuerpo']); ?>
                    </div>

                </div>
            </div>
            
            <div class="mt-4 text-center">
                <a href="index.php" class="btn btn-secondary">← Volver a todas las publicaciones</a>
            </div>
            
        </div>
    </div>
</div>

</body>
</html>