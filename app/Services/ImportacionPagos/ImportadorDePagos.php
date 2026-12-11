<?php

namespace App\Services\ImportacionPagos;

use App\Models\Importacion;
use App\Models\Pago;
use Illuminate\Support\Facades\DB;

class ImportadorDePagos
{
    public const MOTIVO_DUPLICADO = 'Posible duplicado: ya existe un pago con el mismo documento, fecha, monto y medio de pago.';

    public function __construct(
        private readonly LectorCsvPagos $lector,
        private readonly ValidadorFilaPago $validador,
    ) {
    }

    public function importar(string $ruta): Importacion
    {
        return DB::transaction(function () use ($ruta) {
            $importacion = Importacion::create(['nombre_archivo' => basename($ruta)]);

            $totales = [
                'total_filas' => 0,
                'total_guardadas' => 0,
                'total_rechazadas' => 0,
                'total_duplicadas' => 0,
                'monto_total_centavos' => 0,
            ];

            foreach ($this->lector->leerFilas($ruta) as $numeroLinea => $fila) {
                $totales['total_filas']++;

                $resultado = $this->validador->validar($fila);

                if (! $resultado->esValida()) {
                    $this->rechazar($importacion, $numeroLinea, $fila, $resultado->motivos);
                    $totales['total_rechazadas']++;

                    continue;
                }

                if ($this->yaExiste($resultado->datos)) {
                    $this->rechazar($importacion, $numeroLinea, $fila, [self::MOTIVO_DUPLICADO]);
                    $totales['total_duplicadas']++;

                    continue;
                }

                $importacion->pagos()->create([...$resultado->datos, 'numero_linea' => $numeroLinea]);
                $totales['total_guardadas']++;
                $totales['monto_total_centavos'] += $resultado->datos['monto_centavos'];
            }

            $importacion->update($totales);

            return $importacion;
        });
    }

    private function yaExiste(array $datos): bool
    {
        return Pago::query()
            ->where('documento_cliente', $datos['documento_cliente'])
            ->where('fecha_pago', $datos['fecha_pago'])
            ->where('monto_centavos', $datos['monto_centavos'])
            ->where('medio_pago', $datos['medio_pago'])
            ->exists();
    }

    private function rechazar(Importacion $importacion, int $numeroLinea, array $fila, array $motivos): void
    {
        $importacion->filasRechazadas()->create([
            'numero_linea' => $numeroLinea,
            'datos_originales' => $fila,
            'motivos' => $motivos,
        ]);
    }
}
