<?php

namespace App\Services\Sri;

use App\Models\Emisor;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

/**
 * Secuencial y clave de acceso, iguales para todos los tipos de comprobante.
 */
class NumeracionSri
{
    public function __construct(private SriService $sri) {}

    /** Recibe la consulta ya filtrada por emisor, tipo, establecimiento y punto. */
    public function siguienteSecuencial(Builder $serie): string
    {
        $ultimo = (int) $serie->lockForUpdate()->max('secuencial');

        return str_pad((string) ($ultimo + 1), 9, '0', STR_PAD_LEFT);
    }

    public function claveAcceso(
        Emisor $emisor,
        string $tipoComprobante,
        mixed $fechaEmision,
        string $establecimiento,
        string $puntoEmision,
        string $secuencial
    ): string {
        return $this->sri->generarClaveAcceso(
            Carbon::parse($fechaEmision)->format('dmY'),
            $tipoComprobante,
            $emisor->ruc,
            (string) ($emisor->ambiente ?? '1'),
            $establecimiento,
            $puntoEmision,
            $secuencial,
            str_pad((string) random_int(1, 99999999), 8, '0', STR_PAD_LEFT)
        );
    }
}
