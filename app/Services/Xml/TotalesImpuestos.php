<?php

namespace App\Services\Xml;

use Illuminate\Support\Collection;

/**
 * Agrupa las líneas por impuesto y tarifa para el nodo <totalConImpuestos>.
 */
class TotalesImpuestos
{
    public static function agrupar(Collection $detalles): Collection
    {
        return $detalles
            ->groupBy(fn ($d) => $d->codigo_impuesto.'-'.$d->codigo_porcentaje)
            ->map(fn (Collection $grupo) => [
                'codigo' => (string) $grupo->first()->codigo_impuesto,
                'codigoPorcentaje' => (string) $grupo->first()->codigo_porcentaje,
                'baseImponible' => number_format($grupo->sum(fn ($d) => (float) $d->base_imponible), 2, '.', ''),
                'valor' => number_format($grupo->sum(fn ($d) => (float) $d->valor_impuesto), 2, '.', ''),
            ])
            ->values();
    }
}
