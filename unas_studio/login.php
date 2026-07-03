<?php
require_once 'config.php';
require_once 'includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Si ya hay sesión activa, ir directo al dashboard.
if (!empty($_SESSION['usuario_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario_ingresado = trim($_POST['usuario'] ?? '');
    $clave_ingresada   = $_POST['clave'] ?? '';

    if ($usuario_ingresado === '' || $clave_ingresada === '') {
        $error = 'Ingresa tu usuario y contraseña.';
    } else {
        $pdo = conectarDB();
        $stmt = $pdo->prepare('SELECT id, nombre_usuario, password_hash, nombre_completo FROM usuarios WHERE nombre_usuario = ? LIMIT 1');
        $stmt->execute([$usuario_ingresado]);
        $usuario = $stmt->fetch();

        if ($usuario && password_verify($clave_ingresada, $usuario['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['usuario_id']       = $usuario['id'];
            $_SESSION['nombre_completo']  = $usuario['nombre_completo'];
            $_SESSION['ultima_actividad'] = time();
            header('Location: index.php');
            exit;
        }
        $error = 'Usuario o contraseña incorrectos.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Ingresar · Estudio de Uñas</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="login-wrap">
  <div class="login-card">
    <div class="login-mark"></div>
    <h1>Estudio de Uñas</h1>
    <p class="login-sub">Panel de administración — acceso restringido</p>

    <?php if ($error): ?>
      <div class="alert alert-error"><?= h($error) ?></div>
    <?php elseif (isset($_GET['expirada'])): ?>
      <div class="alert alert-error">Tu sesión expiró por inactividad. Ingresa de nuevo.</div>
    <?php endif; ?>

    <form method="POST" autocomplete="off">
      <div class="field">
        <label for="usuario">Usuario</label>
        <input type="text" id="usuario" name="usuario" required autofocus>
      </div>
      <div class="field">
        <label for="clave">Contraseña</label>
        <input type="password" id="clave" name="clave" required>
      </div>
      <button type="submit" class="btn btn-primary">Ingresar</button>
    </form>
  </div>
</div>
</body>
</html>
