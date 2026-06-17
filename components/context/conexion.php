<?php
/**
 * Núcleo de Conexión a Base de Datos (conexion.php)
 * Gestiona la capa de persistencia del sistema utilizando la interfaz genérica PDO (PHP Data Objects).
 * Se prioriza PDO sobre funciones tradicionales (como mysqli) por su compatibilidad 
 * con múltiples motores de bases de datos y su soporte nativo para Sentencias Preparadas.
 */

//1. VARIABLES DE ENTORNO
//Configuración orientada al entorno de desarrollo local.
//En un paso a producción real, estas credenciales deberían aislarse en variables de entorno (ej. archivo .env).
$servidor = "localhost"; 
$usuario = "root";       
$password = "";          
$base_datos = "church_cms_db"; 

try {
    /**
     * 2. INSTANCIACIÓN DEL OBJETO PDO (DSN - Data Source Name)
     * Regla Arquitectónica: Se inyecta explícitamente el parámetro 'charset=utf8mb4'.
     * Esto asegura una codificación Unicode completa de extremo a extremo, previniendo 
     * la corrupción de datos al insertar o leer caracteres especiales y emojis en las publicaciones.
     */
    $conexion = new PDO("mysql:host=$servidor;dbname=$base_datos;charset=utf8mb4", $usuario, $password);
    
    /**
     * 3. CONFIGURACIÓN DE ATRIBUTOS (Metodología Fail-Fast)
     * Se configura el motor para arrojar excepciones (ERRMODE_EXCEPTION) estrictas.
     * Esto evita que el sistema "falle silenciosamente" si hay un error en una consulta SQL,
     * deteniendo la ejecución antes de causar inconsistencias en los datos.
     */
    $conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
} catch(PDOException $e) {
    /**
     * 4. MANEJO DE EXCEPCIONES FATALES
     * Si el servidor de base de datos se cae o rechaza las credenciales, 
     * se intercepta el error y se detiene la carga completa (die) para evitar 
     * fugas de información sobre la estructura de directorios del servidor Apache.
     */
    die("Error crítico de persistencia: " . $e->getMessage());
}
?>