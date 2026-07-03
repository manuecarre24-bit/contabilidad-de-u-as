<?php
require_once 'config.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

$pdo = conectarDB();
$mensaje = '';
$error = '';

// ---- Guardar nueva venta ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'crear_venta') {
    $fecha          = $_POST['fecha'] ?? date('Y-m-d');
    $trabajadora_id = (int)($_POST['trabajadora_id'] ?? 0);
    $servicio       = trim($_POST['servicio'] ?? '');
    $precio_total   = (float)str_replace(',', '.', $_POST['precio_total'] ?? '0');
    $observaciones  = trim($_POST['observaciones'] ?? '');

    if ($trabajadora_id <= 0 || $servicio === '' || $precio_total <= 0) {
        $error = 'Completa la trabajadora, el servicio y un precio válido mayor a cero.';
    } else {
        // El cálculo del reparto SIEMPRE se hace en el servidor, nunca se confía en el navegador.
        $comision_negocio     = round($precio_total * (PORCENTAJE_NEGOCIO / 100), 2);
        $comision_trabajadora = round($precio_total - $comision_negocio, 2);

        $stmt = $pdo->prepare('INSERT INTO ventas (fecha, trabajadora_id, servicio, precio_total, porcentaje_negocio, comision_negocio, comision_trabajadora, observaciones, usuario_id)
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            $fecha, $trabajadora_id, $servicio, $precio_total,
            PORCENTAJE_NEGOCIO, $comision_negocio, $comision_trabajadora,
            $observaciones !== '' ? $observaciones : null,
            $_SESSION['usuario_id'],
        ]);
        $mensaje = 'Venta registrada: ' . money($comision_negocio) . ' para el negocio y ' . money($comision_trabajadora) . ' para la trabajadora.';
    }
}

// ---- Eliminar venta ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'eliminar_venta') {
    $id = (int)($_POST['id'] ?? 0);
    $stmt = $pdo->prepare('DELETE FROM ventas WHERE id = ?');
    $stmt->execute([$id]);
    $mensaje = 'Registro eliminado.';
}

// ---- Trabajadoras activas para el select ----
$trabajadoras = $pdo->query('SELECT * FROM trabajadoras WHERE activa = 1 ORDER BY nombre')->fetchAll();

// ---- Filtros de la tabla histórica ----
$filtro_desde = $_GET['desde'] ?? date('Y-m-01');
$filtro_hasta = $_GET['hasta'] ?? date('Y-m-d');
$filtro_trabajadora = (int)($_GET['trabajadora'] ?? 0);

$sql = 'SELECT v.*, t.nombre AS trabajadora_nombre, t.color_hex FROM ventas v
        JOIN trabajadoras t ON t.id = v.trabajadora_id
        WHERE v.fecha BETWEEN ? AND ?';
$params = [$filtro_desde, $filtro_hasta];
if ($filtro_trabajadora > 0) {
    $sql .= ' AND v.trabajadora_id = ?';
    $params[] = $filtro_trabajadora;
}
$sql .= ' ORDER BY v.fecha DESC, v.id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$ventas = $stmt->fetchAll();

$total_periodo = array_sum(array_column($ventas, 'precio_total'));
$negocio_periodo = array_sum(array_column($ventas, 'comision_negocio'));
$trabajadora_periodo = array_sum(array_column($ventas, 'comision_trabajadora'));

$pagina_actual = 'ventas';
$titulo_pagina = 'Ventas';
require_once 'includes/header.php';
?>

<div class="page-head">
  <div class="page-eyebrow">Módulo de ventas</div>
  <h1>Registrar servicio</h1>
  <p class="page-desc">Digita el precio pagado por el cliente: el reparto 30% negocio / 70% trabajadora se calcula solo, al instante.</p>
</div>

<?php if ($mensaje): ?><div class="alert alert-ok"><?= h($mensaje) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>

<div class="form-card">
  <div class="form-title">Nuevo servicio</div>
  <div class="form-title-sub">Todos los campos son obligatorios, salvo las observaciones.</div>

  <form method="POST" id="form-venta">
    <input type="hidden" name="accion" value="crear_venta">
    <div class="form-row">
      <div class="field">
        <label for="fecha">Fecha</label>
        <input type="date" id="fecha" name="fecha" value="<?= date('Y-m-d') ?>" required>
      </div>
      <div class="field">
        <label for="trabajadora_id">Trabajadora</label>
        <select id="trabajadora_id" name="trabajadora_id" required>
          <option value="">Selecciona…</option>
          <?php foreach ($trabajadoras as $t): ?>
            <option value="<?= (int)$t['id'] ?>"><?= h($t['nombre']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label for="servicio">Servicio realizado</label>
        <input type="text" id="servicio" name="servicio" placeholder="Ej: Semipermanente + diseño" required>
      </div>
      <div class="field">
        <label for="precio_total">Precio pagado por el cliente</label>
        <input type="number" id="precio_total" name="precio_total" min="0" step="1000" placeholder="0" required>
      </div>
    </div>

    <div class="calc-preview">
      <div class="calc-chip negocio">
        <div class="lbl">Negocio (30%)</div>
        <div class="val" id="calc-negocio">$0</div>
      </div>
      <div class="calc-chip trab">
        <div class="lbl">Trabajadora (70%)</div>
        <div class="val" id="calc-trabajadora">$0</div>
      </div>
    </div>

    <div class="field" style="margin-top:14px;">
      <label for="observaciones">Observaciones (opcional)</label>
      <input type="text" id="observaciones" name="observaciones" placeholder="Notas adicionales…">
    </div>

    <div class="form-actions">
      <button type="submit" class="btn btn-gold">Guardar venta</button>
    </div>
  </form>
</div>

<div class="section-toolbar">
  <div>
    <div class="form-title" style="margin-bottom:2px;">Historial de ventas</div>
    <div class="form-title-sub">
      Periodo: <?= money($total_periodo) ?> totales ·
      <span style="color:var(--plum);">Negocio <?= money($negocio_periodo) ?></span> ·
      <span style="color:#9C7C29;">Trabajadoras <?= money($trabajadora_periodo) ?></span>
    </div>
  </div>
  <form method="GET" class="filter-form">
    <div class="field">
      <label>Desde</label>
      <input type="date" name="desde" value="<?= h($filtro_desde) ?>">
    </div>
    <div class="field">
      <label>Hasta</label>
      <input type="date" name="hasta" value="<?= h($filtro_hasta) ?>">
    </div>
    <div class="field">
      <label>Trabajadora</label>
      <select name="trabajadora">
        <option value="0">Todas</option>
        <?php foreach ($trabajadoras as $t): ?>
          <option value="<?= (int)$t['id'] ?>" <?= $filtro_trabajadora === (int)$t['id'] ? 'selected' : '' ?>><?= h($t['nombre']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <button type="submit" class="btn btn-ghost">Filtrar</button>
  </form>
</div>

<div class="table-card">
  <table>
    <thead>
      <tr>
        <th>Fecha</th>
        <th>Trabajadora</th>
        <th>Servicio</th>
        <th class="num">Total</th>
        <th class="num">Negocio</th>
        <th class="num">Trabajadora</th>
        <th></th>
      </tr>
    </thead>
    <tbody>
      <?php if (!$ventas): ?>
        <tr><td colspan="7"><div class="empty-state"><strong>No hay ventas en este periodo</strong>Ajusta el filtro o registra un nuevo servicio arriba.</div></td></tr>
      <?php else: foreach ($ventas as $v): ?>
        <tr>
          <td><?= date('d/m/Y', strtotime($v['fecha'])) ?></td>
          <td>
            <span class="swatch">
              <span class="dot" style="background:<?= h($v['color_hex']) ?>"></span>
              <?= h($v['trabajadora_nombre']) ?>
            </span>
          </td>
          <td><?= h($v['servicio']) ?><?= $v['observaciones'] ? '<div style="color:var(--ink-soft); font-size:12px; margin-top:2px;">' . h($v['observaciones']) . '</div>' : '' ?></td>
          <td class="num numeric"><?= money($v['precio_total']) ?></td>
          <td class="num numeric" style="color:var(--plum);"><?= money($v['comision_negocio']) ?></td>
          <td class="num numeric" style="color:#9C7C29;"><?= money($v['comision_trabajadora']) ?></td>
          <td class="num">
            <form method="POST" onsubmit="return confirm('¿Eliminar este registro de venta?');" style="display:inline;">
              <input type="hidden" name="accion" value="eliminar_venta">
              <input type="hidden" name="id" value="<?= (int)$v['id'] ?>">
              <button type="submit" class="btn-danger-link" style="background:none; border:none; cursor:pointer; font-family:inherit;">Eliminar</button>
            </form>
          </td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>

<script src="assets/js/ventas.js"></script>

<?php require_once 'includes/footer.php'; ?>
