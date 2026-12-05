<?php
/**
 * Protección de rutas: verifica que el usuario tenga una sesión activa.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['id_usuario'])) {
    header('Location: login.php');
    exit;
}
