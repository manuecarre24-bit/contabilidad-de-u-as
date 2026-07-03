<?php
/**
 * Configuración de conexión a la base de datos.
 * Ajusta estos valores si tu instalación de XAMPP usa credenciales distintas.
 */
define('DB_HOST', 'localhost');
define('DB_NAME', 'unas_studio');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Porcentaje fijo de reparto: 30% negocio / 70% trabajadora
define('PORCENTAJE_NEGOCIO', 30.00);

function conectarDB(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $opciones = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $opciones);
        } catch (PDOException $e) {
            die('Error de conexión a la base de datos. Verifica que MySQL esté corriendo en XAMPP y que la base "unas_studio" exista. Detalle: ' . $e->getMessage());
        }
    }
    return $pdo;
}
