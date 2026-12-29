<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RetencionDetalle extends Model
{
    use HasFactory;

    protected $table = 'retencion_detalles';

    protected $fillable = [
        'comprobante_id',
        'cod_sustento',
        'cod_doc_sustento',
        'num_doc_sustento',
        'fecha_emision_doc_sustento',
        'num_aut_doc_sustento',
        'pago_loc_ext',
        'total_sin_impuestos_sustento',
        'codigo_porcentaje_iva_sustento',
        'tarifa_iva_sustento',
        'valor_iva_sustento',
        'importe_total_sustento',
        'forma_pago_sustento',
        'codigo_impuesto',
        'codigo_retencion',
        'base_imponible',
        'porcentaje_retener',
        'valor_retenido',
    ];

    public function comprobante(): BelongsTo
    {
        return $this->belongsTo(Comprobante::class);
    }
}
