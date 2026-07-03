<?php
/**
 * Control de acceso: incluir este archivo al inicio de toda página protegida.
 * Si no hay sesión activa, redirige al login.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}

// Cierre de sesión por inactividad (60 minutos)
$tiempo_maximo = 3600;
if (isset($_SESSION['ultima_actividad']) && (time() - $_SESSION['ultima_actividad']) > $tiempo_maximo) {
    session_unset();
    session_destroy();
    header('Location: login.php?expirada=1');
    exit;
}
$_SESSION['ultima_actividad'] = time();
