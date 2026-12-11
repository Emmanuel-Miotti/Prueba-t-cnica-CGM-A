<?php

namespace App\Models;

use App\Enums\MedioPago;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('pagos')]
#[Fillable([
    'documento_cliente',
    'fecha_pago',
    'monto_centavos',
    'medio_pago',
    'observaciones',
    'numero_linea',
])]
class Pago extends Model
{
    protected function casts(): array
    {
        return [
            'monto_centavos' => 'integer',
            'medio_pago' => MedioPago::class,
        ];
    }

    public function importacion(): BelongsTo
    {
        return $this->belongsTo(Importacion::class);
    }
}
