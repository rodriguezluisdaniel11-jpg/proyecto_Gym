<?php
defined('APP_ACTIVE') or die('Access denied!');

/* Configuración de la conexión a MySQL (valores por defecto de XAMPP). */
class config {
    public static string $dbhost    = 'localhost';
    public static string $dbuser    = 'root';
    public static string $dbpass    = '';          // En XAMPP root no trae contraseña
    public static string $dbname    = 'gym_plus';
    public static string $dbcharset = 'utf8mb4';

    // true = muestra el detalle técnico de los errores 500 (solo para depurar)
    public static bool $debug = false;
}
