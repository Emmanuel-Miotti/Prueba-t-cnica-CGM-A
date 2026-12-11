<?php

namespace App\Console\Commands;

use App\Models\Importacion;
use App\Services\ImportacionPagos\Exceptions\ArchivoCsvInvalidoException;
use App\Services\ImportacionPagos\ImportadorDePagos;
use App\Support\Monto;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('pagos:importar {archivo : Ruta del archivo CSV con los pagos}')]
#[Description('Importa un archivo CSV de pagos: guarda los válidos y registra los rechazados con su motivo')]
class ImportarPagosCommand extends Command
{
    private const MAXIMO_RECHAZADAS_EN_PANTALLA = 20;

    public function handle(ImportadorDePagos $importador): int
    {
        try {
            $importacion = $importador->importar($this->argument('archivo'));
        } catch (ArchivoCsvInvalidoException $e) {
            $this->error("No se pudo importar el archivo. {$e->getMessage()}");

            return self::FAILURE;
        }

        $this->mostrarResumen($importacion);

        return self::SUCCESS;
    }

    private function mostrarResumen(Importacion $importacion): void
    {
        $this->info("Importación #{$importacion->id} del archivo {$importacion->nombre_archivo}");

        $this->table(['Resumen', 'Valor'], [
            ['Filas leídas', $importacion->total_filas],
            ['Pagos guardados', $importacion->total_guardadas],
            ['Filas rechazadas', $importacion->total_rechazadas],
            ['Posibles duplicados', $importacion->total_duplicadas],
            ['Monto guardado', Monto::formatear($importacion->monto_total_centavos)],
        ]);

        $porMedio = [];

        foreach ($importacion->resumenPorMedioPago() as $medio => $totales) {
            $porMedio[] = [ucfirst($medio), $totales['cantidad'], Monto::formatear($totales['monto_centavos'])];
        }

        $this->table(['Medio de pago', 'Pagos', 'Monto'], $porMedio);

        $this->mostrarRechazadas($importacion);
    }

    private function mostrarRechazadas(Importacion $importacion): void
    {
        $cantidad = $importacion->filasRechazadas()->count();

        if ($cantidad === 0) {
            return;
        }

        $filas = $importacion->filasRechazadas()
            ->orderBy('numero_linea')
            ->limit(self::MAXIMO_RECHAZADAS_EN_PANTALLA)
            ->get()
            ->map(fn ($fila) => [$fila->numero_linea, implode(' ', $fila->motivos)])
            ->all();

        $this->table(['Línea', 'Motivo del rechazo'], $filas);

        if ($cantidad > self::MAXIMO_RECHAZADAS_EN_PANTALLA) {
            $resto = $cantidad - self::MAXIMO_RECHAZADAS_EN_PANTALLA;
            $this->line("... y {$resto} filas rechazadas más (están en la tabla filas_rechazadas).");
        }
    }
}
