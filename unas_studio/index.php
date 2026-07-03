<?php
require_once 'config.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

$pdo = conectarDB();

// ---- Ventas de hoy ----
$stmt = $pdo->prepare('SELECT COALESCE(SUM(precio_total),0) total, COALESCE(SUM(comision_negocio),0) negocio, COALESCE(SUM(comision_trabajadora),0) trabajadoras, COUNT(*) cantidad FROM ventas WHERE fecha = CURDATE()');
$stmt->execute();
$hoy_ventas = $stmt->fetch();

// ---- Egresos de hoy ----
$stmt = $pdo->prepare('SELECT COALESCE(SUM(valor),0) total FROM egresos WHERE fecha = CURDATE()');
$stmt->execute();
$hoy_egresos = $stmt->fetch();

// ---- Resumen del mes actual ----
$stmt = $pdo->prepare('SELECT COALESCE(SUM(precio_total),0) total, COALESCE(SUM(comision_negocio),0) negocio, COALESCE(SUM(comision_trabajadora),0) trabajadoras FROM ventas WHERE MONTH(fecha) = MONTH(CURDATE()) AND YEAR(fecha) = YEAR(CURDATE())');
$stmt->execute();
$mes_ventas = $stmt->fetch();

$stmt = $pdo->prepare('SELECT COALESCE(SUM(valor),0) total FROM egresos WHERE MONTH(fecha) = MONTH(CURDATE()) AND YEAR(fecha) = YEAR(CURDATE())');
$stmt->execute();
$mes_egresos = $stmt->fetch();

$stmt = $pdo->prepare('SELECT COALESCE(SUM(valor),0) total FROM costos_fijos WHERE mes = MONTH(CURDATE()) AND anio = YEAR(CURDATE())');
$stmt->execute();
$mes_costos_fijos = $stmt->fetch();

$utilidad_neta_mes = $mes_ventas['negocio'] - $mes_egresos['total'] - $mes_costos_fijos['total'];

// ---- Últimas 6 ventas ----
$stmt = $pdo->prepare('SELECT v.*, t.nombre AS trabajadora_nombre, t.color_hex FROM ventas v JOIN trabajadoras t ON t.id = v.trabajadora_id ORDER BY v.fecha DESC, v.id DESC LIMIT 6');
$stmt->execute();
$ultimas_ventas = $stmt->fetchAll();

$pagina_actual = 'dashboard';
$titulo_pagina = 'Dashboard';
require_once 'includes/header.php';

$porc_negocio_hoy = $hoy_ventas['total'] > 0 ? ($hoy_ventas['negocio'] / $hoy_ventas['total'] * 100) : 30;
$porc_trab_hoy    = 100 - $porc_negocio_hoy;
?>

<div class="page-head">
  <div class="page-eyebrow"><?= date('l, d \d\e F \d\e Y') ?></div>
  <h1>Resumen del negocio</h1>
  <p class="page-desc">Ventas del día, gastos de insumos y la utilidad real del mes, calculados automáticamente.</p>
</div>

<div class="grid grid-3" style="margin-bottom:22px;">
  <div class="card stat-card negocio">
    <div class="stat-label">Ventas de hoy</div>
    <div class="stat-value"><?= money($hoy_ventas['total']) ?></div>
    <div class="stat-sub"><?= (int)$hoy_ventas['cantidad'] ?> servicio(s) registrados</div>
    <div class="split-bar">
      <div class="split-negocio" style="width: <?= $porc_negocio_hoy ?>%"></div>
      <div class="split-trabajadora" style="width: <?= $porc_trab_hoy ?>%"></div>
    </div>
    <div class="split-legend">
      <span class="l-negocio">Negocio <?= money($hoy_ventas['negocio']) ?></span>
      <span class="l-trab">Trabajadoras <?= money($hoy_ventas['trabajadoras']) ?></span>
    </div>
  </div>

  <div class="card stat-card egresos">
    <div class="stat-label">Egresos de hoy</div>
    <div class="stat-value"><?= money($hoy_egresos['total']) ?></div>
    <div class="stat-sub">Compra de insumos del día</div>
  </div>

  <div class="card stat-card neto">
    <div class="stat-label">Utilidad neta — <?= nombreMes((int)date('n')) ?></div>
    <div class="stat-value"><?= money($utilidad_neta_mes) ?></div>
    <div class="stat-sub">Comisión del negocio − egresos − costos fijos del mes</div>
  </div>
</div>

<div class="grid grid-2" style="align-items:start;">
  <div class="table-card">
    <table>
      <thead>
        <tr>
          <th colspan="3" style="background:var(--surface); border-bottom:1px solid var(--border); font-size:13px; text-transform:none; color:var(--ink); padding:16px 16px 10px;">Últimos servicios registrados</th>
        </tr>
        <tr>
          <th>Fecha</th>
          <th>Trabajadora</th>
          <th class="num">Total</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$ultimas_ventas): ?>
          <tr><td colspan="3"><div class="empty-state"><strong>Aún no hay ventas</strong>Registra el primer servicio en el módulo de Ventas.</div></td></tr>
        <?php else: foreach ($ultimas_ventas as $v): ?>
          <tr>
            <td><?= date('d/m/Y', strtotime($v['fecha'])) ?></td>
            <td>
              <span class="swatch">
                <span class="dot" style="background:<?= h($v['color_hex']) ?>"></span>
                <?= h($v['trabajadora_nombre']) ?>
              </span>
            </td>
            <td class="num numeric"><?= money($v['precio_total']) ?></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>

  <div class="card">
    <div class="form-title">Reparto del mes</div>
    <div class="form-title-sub">Cómo se ha dividido el dinero de las ventas en <?= nombreMes((int)date('n')) ?></div>
    <div class="calc-preview" style="margin-top:16px;">
      <div class="calc-chip negocio">
        <div class="lbl">Negocio (30%)</div>
        <div class="val"><?= money($mes_ventas['negocio']) ?></div>
      </div>
      <div class="calc-chip trab">
        <div class="lbl">Trabajadoras (70%)</div>
        <div class="val"><?= money($mes_ventas['trabajadoras']) ?></div>
      </div>
    </div>
    <div style="margin-top:18px; font-size:13px; color:var(--ink-soft); line-height:1.7;">
      <div style="display:flex; justify-content:space-between;"><span>Ventas totales del mes</span><span class="numeric"><?= money($mes_ventas['total']) ?></span></div>
      <div style="display:flex; justify-content:space-between;"><span>Egresos (insumos) del mes</span><span class="numeric">− <?= money($mes_egresos['total']) ?></span></div>
      <div style="display:flex; justify-content:space-between;"><span>Costos fijos del mes</span><span class="numeric">− <?= money($mes_costos_fijos['total']) ?></span></div>
      <div style="display:flex; justify-content:space-between; margin-top:8px; padding-top:8px; border-top:1px solid var(--border); font-weight:700; color:var(--ink);"><span>Utilidad neta</span><span class="numeric"><?= money($utilidad_neta_mes) ?></span></div>
    </div>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
