<?php

namespace App\Services\ImportacionPagos;

use App\Services\ImportacionPagos\Exceptions\ArchivoCsvInvalidoException;
use Generator;

class LectorCsvPagos
{
    public const COLUMNAS = ['documento_cliente', 'fecha_pago', 'monto', 'medio_pago', 'observaciones'];

    private const BOM_UTF8 = "\xEF\xBB\xBF";

    /**
     * Entrega las filas de a una. La clave es el número de línea en el archivo (el encabezado es la 1).
     * Si una fila no tiene la cantidad de columnas esperada, se entrega tal cual vino.
     */
    public function leerFilas(string $ruta): Generator
    {
        if (! is_file($ruta) || ! is_readable($ruta)) {
            throw ArchivoCsvInvalidoException::noSePuedeLeer($ruta);
        }

        $archivo = fopen($ruta, 'r');

        try {
            $this->validarEncabezado($archivo);

            $numeroLinea = 1;

            while (($valores = fgetcsv($archivo, escape: '')) !== false) {
                $numeroLinea++;

                $this->verificarUtf8($valores, $numeroLinea);
                $this->verificarSinSaltosDeLinea($valores, $numeroLinea);

                if ($this->estaVacia($valores)) {
                    continue;
                }

                yield $numeroLinea => count($valores) === count(self::COLUMNAS)
                    ? array_combine(self::COLUMNAS, $valores)
                    : $valores;
            }
        } finally {
            fclose($archivo);
        }
    }

    /**
     * @param  resource  $archivo
     */
    private function validarEncabezado($archivo): void
    {
        $encabezado = fgetcsv($archivo, escape: '');

        if ($encabezado === false) {
            throw ArchivoCsvInvalidoException::vacio();
        }

        $this->verificarUtf8($encabezado, 1);

        $encabezado[0] = $this->quitarBom((string) $encabezado[0]);
        $encabezado = array_map(fn ($columna) => mb_strtolower(trim((string) $columna)), $encabezado);

        if ($encabezado !== self::COLUMNAS) {
            throw ArchivoCsvInvalidoException::encabezadoIncorrecto($encabezado);
        }
    }

    private function quitarBom(string $texto): string
    {
        return str_starts_with($texto, self::BOM_UTF8) ? substr($texto, strlen(self::BOM_UTF8)) : $texto;
    }

    private function verificarUtf8(array $valores, int $numeroLinea): void
    {
        foreach ($valores as $valor) {
            if ($valor !== null && ! mb_check_encoding($valor, 'UTF-8')) {
                throw ArchivoCsvInvalidoException::noEstaEnUtf8($numeroLinea);
            }
        }
    }

    /**
     * Ningún campo de este archivo tiene saltos de línea. Si aparece uno, casi seguro hay una comilla
     * sin cerrar que hizo que fgetcsv juntara varias filas en un solo campo.
     */
    private function verificarSinSaltosDeLinea(array $valores, int $numeroLinea): void
    {
        foreach ($valores as $valor) {
            if ($valor !== null && strpbrk($valor, "\r\n") !== false) {
                throw ArchivoCsvInvalidoException::comillaSinCerrar($numeroLinea);
            }
        }
    }

    private function estaVacia(array $valores): bool
    {
        foreach ($valores as $valor) {
            if (trim((string) $valor) !== '') {
                return false;
            }
        }

        return true;
    }
}
