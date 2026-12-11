<?php

namespace App\Services\ImportacionPagos\Exceptions;

use App\Services\ImportacionPagos\LectorCsvPagos;
use RuntimeException;

class ArchivoCsvInvalidoException extends RuntimeException
{
    public static function noSePuedeLeer(string $ruta): self
    {
        return new self("No se puede leer el archivo: {$ruta}");
    }

    public static function vacio(): self
    {
        return new self('El archivo está vacío.');
    }

    public static function encabezadoIncorrecto(array $recibido): self
    {
        return new self(sprintf(
            'El encabezado no es el esperado. Se esperaba: %s. Se recibió: %s.',
            implode(',', LectorCsvPagos::COLUMNAS),
            implode(',', $recibido),
        ));
    }

    public static function comillaSinCerrar(int $numeroLinea): self
    {
        return new self("La línea {$numeroLinea} tiene un salto de línea dentro de un campo. Probablemente hay una comilla sin cerrar.");
    }

    public static function noEstaEnUtf8(int $numeroLinea): self
    {
        return new self("El archivo no está en UTF-8 (línea {$numeroLinea}).");
    }
}
