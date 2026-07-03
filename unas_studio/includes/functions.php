<?php
/** Formatea un número como pesos (ajusta el símbolo/local si lo necesitas). */
function money(float $valor): string
{
    return '$' . number_format($valor, 0, ',', '.');
}

function h(?string $valor): string
{
    return htmlspecialchars($valor ?? '', ENT_QUOTES, 'UTF-8');
}

/** Devuelve el nombre del mes en español a partir de su número (1-12). */
function nombreMes(int $mes): string
{
    $meses = [
        1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
        5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
        9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
    ];
    return $meses[$mes] ?? '';
}
