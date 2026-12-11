<?php

namespace App\Console\Commands;

use App\Models\Importacion;
use App\Services\ImportacionPagos\Exceptions\ArchivoCsvInvalidoException;
use App\Services\ImportacionPagos\ImportadorDePagos;
use App\Services\ImportacionPagos\NotificadorDeImportacion;
use App\Support\Monto;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('pagos:importar
    {archivo : Ruta del archivo CSV con los pagos}
    {--email= : Email que recibe el resumen (si no se indica, se usa PAGOS_EMAIL_NOTIFICACION)}')]
#[Description('Importa un archivo CSV de pagos: guarda los válidos, registra los rechazados y envía el resumen por email')]
class ImportarPagosCommand extends Command
{
    private const MAXIMO_RECHAZADAS_EN_PANTALLA = 20;

    public function handle(ImportadorDePagos $importador, NotificadorDeImportacion $notificador): int
    {
        $email = $this->option('email') ?: config('pagos.email_notificacion');

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Falta un email válido para enviar el resumen. Indicalo con --email= o en PAGOS_EMAIL_NOTIFICACION.');

            return self::FAILURE;
        }

        try {
            $importacion = $importador->importar($this->argument('archivo'));
        } catch (ArchivoCsvInvalidoException $e) {
            $this->error("No se pudo importar el archivo. {$e->getMessage()}");

            return self::FAILURE;
        }

        $this->mostrarResumen($importacion);

        if ($notificador->notificar($importacion, $email)) {
            $this->info("Resumen enviado por email a {$email}.");
        } else {
            $this->warn("La importación quedó guardada, pero no se pudo enviar el email: {$importacion->error_email}");
        }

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
