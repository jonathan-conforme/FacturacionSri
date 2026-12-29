<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ConceptoRetencion extends Model
{
    protected $table = 'concepto_retencions';

    protected $fillable = [
        'codigo_impuesto',
        'codigo_retencion',
        'descripcion',
        'porcentaje',
        'es_autorretencion',
        'activo',
    ];

    protected $casts = [
        'porcentaje' => 'decimal:2',
        'es_autorretencion' => 'boolean',
        'activo' => 'boolean',
    ];

    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('activo', true)->orderBy('codigo_retencion');
    }
}