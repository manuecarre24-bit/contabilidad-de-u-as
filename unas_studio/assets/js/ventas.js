// Vista previa en vivo del reparto 30% negocio / 70% trabajadora.
// El valor real y definitivo siempre se recalcula en el servidor (ventas.php)
// antes de guardar, así que esto es solo una ayuda visual para quien digita.
(function () {
  const PORCENTAJE_NEGOCIO = 0.30;

  const inputPrecio = document.getElementById('precio_total');
  const elNegocio = document.getElementById('calc-negocio');
  const elTrabajadora = document.getElementById('calc-trabajadora');

  if (!inputPrecio) return;

  function formatoMoneda(valor) {
    return '$' + Math.round(valor).toLocaleString('es-CO');
  }

  function actualizar() {
    const precio = parseFloat(inputPrecio.value) || 0;
    const negocio = precio * PORCENTAJE_NEGOCIO;
    const trabajadora = precio - negocio;
    elNegocio.textContent = formatoMoneda(negocio);
    elTrabajadora.textContent = formatoMoneda(trabajadora);
  }

  inputPrecio.addEventListener('input', actualizar);
  actualizar();
})();
