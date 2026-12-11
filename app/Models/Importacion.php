<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('importaciones')]
#[Fillable([
    'nombre_archivo',
    'total_filas',
    'total_guardadas',
    'total_rechazadas',
    'total_duplicadas',
    'monto_total_centavos',
    'email_enviado_en',
    'error_email',
])]
class Importacion extends Model
{
    protected function casts(): array
    {
        return [
            'monto_total_centavos' => 'integer',
            'email_enviado_en' => 'datetime',
        ];
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class);
    }

    public function filasRechazadas(): HasMany
    {
        return $this->hasMany(FilaRechazada::class);
    }
}
