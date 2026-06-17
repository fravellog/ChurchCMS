<?php
/**
 * Panel de Control Administrativo (dashboard.php)
 * Vista principal del entorno seguro (Backend).
 * Implementa la barrera arquitectónica de sesiones y renderiza 
 * módulos dinámicos basándose en la jerarquía de privilegios del usuario.
 */

//1. INICIALIZACIÓN DE ENTORNO
//Habilita la lectura de la memoria temporal del servidor.
session_start();

/**
 * 2. BARRERA DE AUTENTICACIÓN (Protección de Rutas)
 * Se verifica estrictamente la existencia del token de sesión 'id_usuario'.
 * Si un visitante anónimo intenta realizar "Forced Browsing" ingresando directamente 
 * a esta URL, el sistema aborta la ejecución (exit) y lo expulsa hacia el login.
 */
if (!isset($_SESSION['id_usuario'])) {
    header("Location: login.php");
    exit(); 
}

//3. RENDERIZADO DE INTERFAZ PROTEGIDA
include '../templates/header.php';
?>

<div class="row mt-4">
    <div class="col-12">
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <h2 class="text-primary">¡Bienvenido, <?php echo $_SESSION['nombre']; ?>!</h2>
                <p class="lead text-muted">
                    Has ingresado al panel de administración de ChurchCMS. 
                    Desde aquí podrás gestionar el contenido de tu departamento.
                </p>
                <hr>
                
                <div class="row mt-4">
                    <div class="col-md-4 mb-3">
                        <div class="card bg-light border-0 text-center p-3 h-100">
                            <h4 class="text-dark">Noticias</h4>
                            <p>Publica los últimos avisos.</p>
                            <a href="listar_contenidos.php?tipo=Noticia" class="btn btn-outline-primary mt-auto">Gestionar</a>
                        </div>
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <div class="card bg-light border-0 text-center p-3 h-100">
                            <h4 class="text-dark">Eventos</h4>
                            <p>Agenda las próximas actividades.</p>
                            <a href="listar_contenidos.php?tipo=Evento" class="btn btn-outline-success mt-auto">Gestionar</a>
                        </div>
                    </div>

                    <?php 
                    /**
                     * CONTROL DE ACCESO BASADO EN ROLES (RBAC)
                     * Regla de Negocio: Se restringe el módulo de gestión de cuentas.
                     * Solo el Administrador General (Rol 1) tiene el privilegio de renderizar 
                     * esta tarjeta y acceder a la administración de usuarios.
                     */
                    if ($_SESSION['id_rol'] == 1): 
                    ?>
                    <div class="col-md-4 mb-3">
                        <div class="card bg-dark text-white border-0 text-center p-3 h-100">
                            <h4>Usuarios</h4>
                            <p>Administra los accesos al sistema.</p>
                            <a href="listar_usuarios.php" class="btn btn-light mt-auto">Gestionar Accesos</a>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </div>
</div>

<?php
// 4. Traemos el pie de página
include '../templates/footer.php';
?>