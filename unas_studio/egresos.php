<?php
require_once 'config.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

$pdo = conectarDB();
$mensaje = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'crear_egreso') {
    $fecha         = $_POST['fecha'] ?? date('Y-m-d');
    $descripcion   = trim($_POST['descripcion'] ?? '');
    $valor         = (float)str_replace(',', '.', $_POST['valor'] ?? '0');
    $observaciones = trim($_POST['observaciones'] ?? '');

    if ($descripcion === '' || $valor <= 0) {
        $error = 'Completa la descripción y un valor válido mayor a cero.';
    } else {
        $stmt = $pdo->prepare('INSERT INTO egresos (fecha, descripcion, valor, observaciones, usuario_id) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$fecha, $descripcion, $valor, $observaciones !== '' ? $observaciones : null, $_SESSION['usuario_id']]);
        $mensaje = 'Egreso registrado por ' . money($valor) . '.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'eliminar_egreso') {
    $stmt = $pdo->prepare('DELETE FROM egresos WHERE id = ?');
    $stmt->execute([(int)($_POST['id'] ?? 0)]);
    $mensaje = 'Registro eliminado.';
}

$filtro_desde = $_GET['desde'] ?? date('Y-m-01');
$filtro_hasta = $_GET['hasta'] ?? date('Y-m-d');

$stmt = $pdo->prepare('SELECT * FROM egresos WHERE fecha BETWEEN ? AND ? ORDER BY fecha DESC, id DESC');
$stmt->execute([$filtro_desde, $filtro_hasta]);
$egresos = $stmt->fetchAll();
$total_periodo = array_sum(array_column($egresos, 'valor'));

$pagina_actual = 'egresos';
$titulo_pagina = 'Egresos';
require_once 'includes/header.php';
?>

<div class="page-head">
  <div class="page-eyebrow">Módulo de egresos</div>
  <h1>Compra de insumos</h1>
  <p class="page-desc">Registra aquí únicamente las compras del día a día (esmaltes, limas, algodón, etc.). Los gastos fijos mensuales van en su propio módulo.</p>
</div>

<?php if ($mensaje): ?><div class="alert alert-ok"><?= h($mensaje) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>

<div class="form-card">
  <div class="form-title">Nuevo egreso</div>
  <div class="form-title-sub">Insumos comprados hoy para la operación diaria.</div>
  <form method="POST">
    <input type="hidden" name="accion" value="crear_egreso">
    <div class="form-row">
      <div class="field">
        <label for="fecha">Fecha</label>
        <input type="date" id="fecha" name="fecha" value="<?= date('Y-m-d') ?>" required>
      </div>
      <div class="field" style="grid-column: span 2;">
        <label for="descripcion">Descripción</label>
        <input type="text" id="descripcion" name="descripcion" placeholder="Ej: Esmaltes semipermanentes x6" required>
      </div>
      <div class="field">
        <label for="valor">Valor</label>
        <input type="number" id="valor" name="valor" min="0" step="1000" placeholder="0" required>
      </div>
    </div>
    <div class="field">
      <label for="observaciones">Observaciones (opcional)</label>
      <input type="text" id="observaciones" name="observaciones" placeholder="Notas adicionales…">
    </div>
    <div class="form-actions">
      <button type="submit" class="btn btn-gold">Guardar egreso</button>
    </div>
  </form>
</div>

<div class="section-toolbar">
  <div>
    <div class="form-title" style="margin-bottom:2px;">Historial de egresos</div>
    <div class="form-title-sub">Total del periodo: <span class="numeric" style="color:var(--slate); font-weight:700;"><?= money($total_periodo) ?></span></div>
  </div>
  <form method="GET" class="filter-form">
    <div class="field"><label>Desde</label><input type="date" name="desde" value="<?= h($filtro_desde) ?>"></div>
    <div class="field"><label>Hasta</label><input type="date" name="hasta" value="<?= h($filtro_hasta) ?>"></div>
    <button type="submit" class="btn btn-ghost">Filtrar</button>
  </form>
</div>

<div class="table-card">
  <table>
    <thead>
      <tr>
        <th>Fecha</th>
        <th>Descripción</th>
        <th class="num">Valor</th>
        <th></th>
      </tr>
    </thead>
    <tbody>
      <?php if (!$egresos): ?>
        <tr><td colspan="4"><div class="empty-state"><strong>No hay egresos en este periodo</strong>Registra la primera compra de insumos arriba.</div></td></tr>
      <?php else: foreach ($egresos as $e): ?>
        <tr>
          <td><?= date('d/m/Y', strtotime($e['fecha'])) ?></td>
          <td><?= h($e['descripcion']) ?><?= $e['observaciones'] ? '<div style="color:var(--ink-soft); font-size:12px; margin-top:2px;">' . h($e['observaciones']) . '</div>' : '' ?></td>
          <td class="num numeric" style="color:var(--slate); font-weight:600;"><?= money($e['valor']) ?></td>
          <td class="num">
            <form method="POST" onsubmit="return confirm('¿Eliminar este egreso?');" style="display:inline;">
              <input type="hidden" name="accion" value="eliminar_egreso">
              <input type="hidden" name="id" value="<?= (int)$e['id'] ?>">
              <button type="submit" class="btn-danger-link" style="background:none; border:none; cursor:pointer; font-family:inherit;">Eliminar</button>
            </form>
          </td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>

<?php require_once 'includes/footer.php'; ?>
