<?php
/**
 * Controlador de la Vista Pública (index.php)
 * Este archivo actúa como el punto de entrada principal para los visitantes.
 * Ejecuta consultas de solo lectura (SELECT) aplicando reglas de negocio 
 * estrictas (visibilidad y filtros temporales) para proteger los borradores internos.
 */

//1. INICIALIZACIÓN Y DEPENDENCIA
//Se incluye el archivo de configuración PDO aislando la ruta crítica dentro del directorio 'components/context'
include 'components/context/conexion.php';

try {
    /**
     * BLOQUE 1: PROCESAMIENTO DE NOTICIAS
     * Regla de Negocio: Filtro estricto WHERE visibilidad = 1.
     * Garantiza que los visitantes jamás puedan acceder a contenidos marcados como borradores por el Staff.
     */
    $sqlNoticias = "SELECT * FROM Contenidos 
                    WHERE tipo_modulo = 'Noticia' AND visibilidad = 1 
                    ORDER BY fecha_publicacion DESC LIMIT 3";
    
    $stmtNoticias = $conexion->query($sqlNoticias);
    $noticias = $stmtNoticias->fetchAll(PDO::FETCH_ASSOC);

    /**
     * BLOQUE 2: PROCESAMIENTO DE EVENTOS (MOTOR TEMPORAL)
     * Lógica SQL: Se delega el cálculo de fechas al motor de base de datos utilizando NOW().
     * Esto filtra dinámicamente y oculta los eventos obsoletos (fecha_evento < NOW) 
     * sin necesidad de escribir algoritmos complejos de validación en PHP.
     */
    $sqlEventos = "SELECT * FROM Contenidos 
                   WHERE tipo_modulo = 'Evento' AND visibilidad = 1 
                   AND fecha_evento >= NOW() 
                   ORDER BY fecha_evento ASC LIMIT 3";
                   
    $stmtEventos = $conexion->query($sqlEventos);
    $eventos = $stmtEventos->fetchAll(PDO::FETCH_ASSOC);

} catch(PDOException $e) {
    //Intercepción de errores críticos de base de datos
    echo "Error de conexión: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iglesia Central - ChurchCMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .hero-section {
            background: linear-gradient(rgba(0,0,0,0.6), rgba(0,0,0,0.6)), url('https://images.unsplash.com/photo-1438232992991-995b7058bbb3?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80');
            background-size: cover;
            background-position: center;
            height: 400px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            text-align: center;
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand fw-bold" href="#">ChurchCMS</a>
        <div class="ms-auto">
            <a href="components/pages/login.php" class="btn btn-outline-light btn-sm">Acceso Staff</a>
        </div>
    </div>
</nav>

<header class="hero-section">
    <div class="container">
        <h1 class="display-3 fw-bold">Bienvenidos a nuestra comunidad</h1>
        <p class="lead">Fe, esperanza y amor en un solo lugar.</p>
    </div>
</header>

<main class="container my-5">
    
    <section class="mb-5">
        <h2 class="text-center mb-4 border-bottom pb-3">Próximas Actividades</h2>
        <div class="row g-4">
            <?php if(count($eventos) > 0): ?>
                <?php foreach($eventos as $evento): ?>
                    <div class="col-md-4">
                        <div class="card h-100 border-0 shadow-sm bg-light">
                            <div class="card-body">
                                <div class="badge bg-success mb-2">Evento</div>
                                <h5 class="card-title fw-bold"><?php echo $evento['titulo']; ?></h5>
                                <p class="text-muted mb-2">
                                    <small>📅 <?php echo date('d/m/Y H:i', strtotime($evento['fecha_evento'])); ?></small>
                                </p>
                                <p class="card-text text-secondary">
                                    <?php echo substr($evento['cuerpo'], 0, 100) . '...'; ?>
                                </p>
                                <a href="articulo.php?id=<?php echo $evento['id_contenido']; ?>" class="btn btn-sm btn-outline-primary mt-2">Leer evento completo</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="text-center text-muted">No hay eventos programados por ahora.</p>
            <?php endif; ?>
        </div>
    </section>

    <section>
        <h2 class="text-center mb-4 border-bottom pb-3">Últimas Noticias</h2>
        <div class="row g-4">
            <?php if(count($noticias) > 0): ?>
                <?php foreach($noticias as $noticia): ?>
                    <div class="col-md-4">
                        <div class="card h-100 border-0 shadow-sm">
                            <div class="card-body">
                                <div class="badge bg-primary mb-2">Noticia</div>
                                <h5 class="card-title fw-bold"><?php echo $noticia['titulo']; ?></h5>
                                <p class="card-text"><?php echo substr($noticia['cuerpo'], 0, 120) . '...'; ?></p>
                                <p class="text-muted small">Publicado el: <?php echo date('d/m/Y', strtotime($noticia['fecha_publicacion'])); ?></p>
                                <a href="articulo.php?id=<?php echo $noticia['id_contenido']; ?>" class="btn btn-sm btn-outline-primary mt-2">Leer noticia completa</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="text-center text-muted">No hay noticias recientes.</p>
            <?php endif; ?>
        </div>
    </section>

</main>

<footer class="bg-dark text-white py-4 mt-5">
    <div class="container text-center">
        <p class="mb-0">&copy; 2026 ChurchCMS - Proyecto de Práctica Profesional</p>
    </div>
</footer>

</body>
</html>