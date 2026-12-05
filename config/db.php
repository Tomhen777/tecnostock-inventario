<?php
/**
 * Configuración de conexión a la base de datos MySQL mediante PDO.
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'tecnostock_db');
define('DB_USER', 'root');
define('DB_PASS', ''); // En XAMPP por defecto la contraseña de root está vacía
define('DB_CHARSET', 'utf8mb4');

function getDBConnection(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // En producción no se debe mostrar el detalle técnico; aquí ayuda en desarrollo local
            die("Error de conexión a la base de datos: " . htmlspecialchars($e->getMessage()));
        }
    }

    return $pdo;
}
