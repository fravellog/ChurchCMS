<?php
/**
 * Controlador de Terminación de Sesión (cerrar_sesion.php)
 * Gestiona el ciclo de vida final del acceso al sistema.
 * Se encarga de purgar de manera segura los datos temporales del usuario 
 * en el servidor para prevenir vulnerabilidades de secuestro de sesión 
 * (Session Hijacking) en equipos compartidos.
 */

//1. CAPTURA DEL ESTADO
//Se inicializa el motor para poder apuntar a la sesión activa actual en la memoria.
session_start();

/**
 * 2. PURGA Y DESTRUCCIÓN TOTAL (Cierre Seguro)
 * - session_unset(): Libera (vacía) todas las variables globales registradas 
 * en el array $_SESSION durante el tiempo de ejecución.
 * - session_destroy(): Elimina físicamente el archivo temporal de la sesión 
 * almacenado en el servidor Apache, invalidando el token de forma permanente.
 */
session_unset();
session_destroy();

//3. REDIRECCIÓN DE SEGURIDAD
//Una vez destruido el acceso, se expulsa al usuario de la zona protegida 
//redirigiéndolo al portal público (index) y se aborta cualquier ejecución residual.
header("Location: ../../index.php");
exit();
?>