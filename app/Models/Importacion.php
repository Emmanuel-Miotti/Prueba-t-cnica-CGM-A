<?php

namespace App\Models;

use App\Enums\MedioPago;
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

    /**
     * Cantidad de pagos y monto guardado por cada medio de pago, incluidos los que quedaron en cero.
     *
     * @return array<string, array{cantidad: int, monto_centavos: int}>
     */
    public function resumenPorMedioPago(): array
    {
        $totales = $this->pagos()
            ->toBase()
            ->selectRaw('medio_pago, count(*) as cantidad, sum(monto_centavos) as monto_centavos')
            ->groupBy('medio_pago')
            ->get()
            ->keyBy('medio_pago');

        $resumen = [];

        foreach (MedioPago::cases() as $medio) {
            $fila = $totales->get($medio->value);

            $resumen[$medio->value] = [
                'cantidad' => (int) ($fila->cantidad ?? 0),
                'monto_centavos' => (int) ($fila->monto_centavos ?? 0),
            ];
        }

        return $resumen;
    }
}
