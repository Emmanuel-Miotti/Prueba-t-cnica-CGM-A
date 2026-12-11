<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('filas_rechazadas')]
#[Fillable([
    'numero_linea',
    'datos_originales',
    'motivos',
])]
class FilaRechazada extends Model
{
    protected function casts(): array
    {
        return [
            'datos_originales' => 'array',
            'motivos' => 'array',
        ];
    }

    public function importacion(): BelongsTo
    {
        return $this->belongsTo(Importacion::class);
    }
}
