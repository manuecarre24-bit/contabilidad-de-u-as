<?php
// Espera opcionalmente que $pagina_actual esté definido antes de incluir este archivo.
$pagina_actual = $pagina_actual ?? '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= isset($titulo_pagina) ? h($titulo_pagina) . ' · ' : '' ?>Estudio de Uñas</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="app">
  <aside class="sidebar">
    <div class="brand"><span class="login-mark"></span> Estudio</div>
    <div class="brand-sub">Administración</div>

    <nav class="nav-group">
      <a href="index.php" class="nav-link <?= $pagina_actual === 'dashboard' ? 'active' : '' ?>"><span class="dot"></span> Dashboard</a>
      <a href="ventas.php" class="nav-link <?= $pagina_actual === 'ventas' ? 'active' : '' ?>"><span class="dot"></span> Ventas</a>
      <a href="egresos.php" class="nav-link <?= $pagina_actual === 'egresos' ? 'active' : '' ?>"><span class="dot"></span> Egresos</a>
      <a href="costos_fijos.php" class="nav-link <?= $pagina_actual === 'costos' ? 'active' : '' ?>"><span class="dot"></span> Costos fijos</a>
    </nav>

    <div class="sidebar-footer">
      <div class="sidebar-user">Hola, <?= h($_SESSION['nombre_completo'] ?? 'Administrador') ?></div>
      <a href="logout.php" class="logout-link">Cerrar sesión →</a>
    </div>
  </aside>

  <main class="main">
