<?php
require_once 'config.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

$pdo = conectarDB();
$mensaje = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'crear_costo') {
    $mes           = (int)($_POST['mes'] ?? date('n'));
    $anio          = (int)($_POST['anio'] ?? date('Y'));
    $concepto      = trim($_POST['concepto'] ?? '');
    $valor         = (float)str_replace(',', '.', $_POST['valor'] ?? '0');
    $observaciones = trim($_POST['observaciones'] ?? '');

    if ($concepto === '' || $valor <= 0 || $mes < 1 || $mes > 12) {
        $error = 'Completa el concepto, el mes y un valor válido mayor a cero.';
    } else {
        $stmt = $pdo->prepare('INSERT INTO costos_fijos (mes, anio, concepto, valor, observaciones, usuario_id) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([$mes, $anio, $concepto, $valor, $observaciones !== '' ? $observaciones : null, $_SESSION['usuario_id']]);
        $mensaje = 'Costo fijo registrado: ' . h($concepto) . ' por ' . money($valor) . '.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'eliminar_costo') {
    $stmt = $pdo->prepare('DELETE FROM costos_fijos WHERE id = ?');
    $stmt->execute([(int)($_POST['id'] ?? 0)]);
    $mensaje = 'Registro eliminado.';
}

$mes_sel  = (int)($_GET['mes'] ?? date('n'));
$anio_sel = (int)($_GET['anio'] ?? date('Y'));

// ---- Costos fijos del mes seleccionado ----
$stmt = $pdo->prepare('SELECT * FROM costos_fijos WHERE mes = ? AND anio = ? ORDER BY id DESC');
$stmt->execute([$mes_sel, $anio_sel]);
$costos = $stmt->fetchAll();
$total_costos_fijos = array_sum(array_column($costos, 'valor'));

// ---- Comisión del negocio y egresos variables del mismo mes, para la utilidad neta ----
$stmt = $pdo->prepare("SELECT COALESCE(SUM(comision_negocio),0) total FROM ventas WHERE MONTH(fecha)=? AND YEAR(fecha)=?");
$stmt->execute([$mes_sel, $anio_sel]);
$comision_negocio_mes = (float)$stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COALESCE(SUM(valor),0) total FROM egresos WHERE MONTH(fecha)=? AND YEAR(fecha)=?");
$stmt->execute([$mes_sel, $anio_sel]);
$egresos_mes = (float)$stmt->fetchColumn();

$utilidad_neta = $comision_negocio_mes - $egresos_mes - $total_costos_fijos;

$pagina_actual = 'costos';
$titulo_pagina = 'Costos fijos';
require_once 'includes/header.php';
?>

<div class="page-head">
  <div class="page-eyebrow">Módulo de costos fijos</div>
  <h1>Gastos mensuales del negocio</h1>
  <p class="page-desc">Arriendo, recibo de luz y otros costos que no dependen de las ventas diarias. Se usan para calcular la utilidad neta real del mes.</p>
</div>

<?php if ($mensaje): ?><div class="alert alert-ok"><?= h($mensaje) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>

<div class="form-card">
  <div class="form-title">Nuevo costo fijo</div>
  <div class="form-title-sub">Ej: arriendo del local, recibo de energía, internet, etc.</div>
  <form method="POST">
    <input type="hidden" name="accion" value="crear_costo">
    <div class="form-row">
      <div class="field">
        <label for="mes">Mes</label>
        <select id="mes" name="mes" required>
          <?php for ($m = 1; $m <= 12; $m++): ?>
            <option value="<?= $m ?>" <?= $m === (int)date('n') ? 'selected' : '' ?>><?= nombreMes($m) ?></option>
          <?php endfor; ?>
        </select>
      </div>
      <div class="field">
        <label for="anio">Año</label>
        <input type="number" id="anio" name="anio" value="<?= date('Y') ?>" min="2020" max="2100" required>
      </div>
      <div class="field" style="grid-column: span 2;">
        <label for="concepto">Concepto</label>
        <input type="text" id="concepto" name="concepto" placeholder="Ej: Arriendo del local" required>
      </div>
      <div class="field">
        <label for="valor">Valor</label>
        <input type="number" id="valor" name="valor" min="0" step="1000" placeholder="0" required>
      </div>
    </div>
    <div class="field">
      <label for="observaciones">Observaciones (opcional)</label>
      <input type="text" id="observaciones" name="observaciones">
    </div>
    <div class="form-actions">
      <button type="submit" class="btn btn-gold">Guardar costo fijo</button>
    </div>
  </form>
</div>

<div class="section-toolbar">
  <div>
    <div class="form-title" style="margin-bottom:2px;">Costos fijos de <?= nombreMes($mes_sel) ?> <?= $anio_sel ?></div>
    <div class="form-title-sub">Total: <span class="numeric" style="color:var(--slate); font-weight:700;"><?= money($total_costos_fijos) ?></span></div>
  </div>
  <form method="GET" class="filter-form">
    <div class="field">
      <label>Mes</label>
      <select name="mes">
        <?php for ($m = 1; $m <= 12; $m++): ?>
          <option value="<?= $m ?>" <?= $m === $mes_sel ? 'selected' : '' ?>><?= nombreMes($m) ?></option>
        <?php endfor; ?>
      </select>
    </div>
    <div class="field">
      <label>Año</label>
      <input type="number" name="anio" value="<?= $anio_sel ?>" min="2020" max="2100" style="width:90px;">
    </div>
    <button type="submit" class="btn btn-ghost">Ver mes</button>
  </form>
</div>

<div class="grid grid-2" style="align-items:start; margin-bottom:22px;">
  <div class="table-card">
    <table>
      <thead>
        <tr><th>Concepto</th><th class="num">Valor</th><th></th></tr>
      </thead>
      <tbody>
        <?php if (!$costos): ?>
          <tr><td colspan="3"><div class="empty-state"><strong>Sin costos fijos este mes</strong>Registra el arriendo o los servicios arriba.</div></td></tr>
        <?php else: foreach ($costos as $c): ?>
          <tr>
            <td><?= h($c['concepto']) ?><?= $c['observaciones'] ? '<div style="color:var(--ink-soft); font-size:12px; margin-top:2px;">' . h($c['observaciones']) . '</div>' : '' ?></td>
            <td class="num numeric" style="color:var(--slate); font-weight:600;"><?= money($c['valor']) ?></td>
            <td class="num">
              <form method="POST" onsubmit="return confirm('¿Eliminar este costo fijo?');" style="display:inline;">
                <input type="hidden" name="accion" value="eliminar_costo">
                <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                <button type="submit" class="btn-danger-link" style="background:none; border:none; cursor:pointer; font-family:inherit;">Eliminar</button>
              </form>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>

  <div class="card">
    <div class="form-title">Utilidad neta — <?= nombreMes($mes_sel) ?> <?= $anio_sel ?></div>
    <div class="form-title-sub">La ganancia real, libre de todo gasto.</div>
    <div style="margin-top:18px; font-size:13.5px; color:var(--ink-soft); line-height:1.9;">
      <div style="display:flex; justify-content:space-between;"><span>Comisión del negocio (30% de ventas)</span><span class="numeric" style="color:var(--ink);"><?= money($comision_negocio_mes) ?></span></div>
      <div style="display:flex; justify-content:space-between;"><span>Egresos variables (insumos)</span><span class="numeric" style="color:var(--ink);">− <?= money($egresos_mes) ?></span></div>
      <div style="display:flex; justify-content:space-between;"><span>Costos fijos (arriendo, servicios)</span><span class="numeric" style="color:var(--ink);">− <?= money($total_costos_fijos) ?></span></div>
      <div style="display:flex; justify-content:space-between; margin-top:10px; padding-top:10px; border-top:1px solid var(--border); font-weight:700; font-size:16px; color:<?= $utilidad_neta >= 0 ? 'var(--plum)' : 'var(--danger)' ?>;">
        <span>Utilidad neta</span><span class="numeric"><?= money($utilidad_neta) ?></span>
      </div>
    </div>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
