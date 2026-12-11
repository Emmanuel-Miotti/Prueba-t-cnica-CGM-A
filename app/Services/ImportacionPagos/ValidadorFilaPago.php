<?php

namespace App\Services\ImportacionPagos;

use App\Enums\MedioPago;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ValidadorFilaPago
{
    public function validar(array $fila): ResultadoValidacion
    {
        if (count($fila) !== count(LectorCsvPagos::COLUMNAS)) {
            return ResultadoValidacion::invalida([
                sprintf('La fila tiene %d columnas y se esperaban %d.', count($fila), count(LectorCsvPagos::COLUMNAS)),
            ]);
        }

        $normalizada = $this->normalizar($fila);

        $validator = Validator::make($normalizada, $this->reglas(), $this->mensajes());

        if ($validator->fails()) {
            return ResultadoValidacion::invalida($validator->errors()->all());
        }

        return ResultadoValidacion::valida([
            'documento_cliente' => $normalizada['documento_cliente'],
            'fecha_pago' => $normalizada['fecha_pago'],
            'monto_centavos' => $this->aCentavos($normalizada['monto']),
            'medio_pago' => MedioPago::from($normalizada['medio_pago']),
            'observaciones' => $normalizada['observaciones'] !== '' ? $normalizada['observaciones'] : null,
        ]);
    }

    private function normalizar(array $fila): array
    {
        $texto = fn (string $columna): string => trim((string) ($fila[$columna] ?? ''));

        return [
            'documento_cliente' => str_replace(['.', '-', ' '], '', $texto('documento_cliente')),
            'fecha_pago' => $texto('fecha_pago'),
            'monto' => $texto('monto'),
            'medio_pago' => mb_strtolower($texto('medio_pago')),
            'observaciones' => $texto('observaciones'),
        ];
    }

    private function reglas(): array
    {
        return [
            'documento_cliente' => ['bail', 'required', 'digits_between:7,8'],
            'fecha_pago' => ['bail', 'required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'monto' => ['bail', 'required', 'regex:/^\d{1,10}(\.\d{1,2})?$/', 'not_regex:/^0+(\.0+)?$/'],
            'medio_pago' => ['bail', 'required', Rule::in(array_column(MedioPago::cases(), 'value'))],
            'observaciones' => ['nullable', 'max:1000'],
        ];
    }

    private function mensajes(): array
    {
        return [
            'documento_cliente.required' => 'Falta el documento del cliente.',
            'documento_cliente.digits_between' => 'El documento debe tener 7 u 8 dígitos.',
            'fecha_pago.required' => 'Falta la fecha de pago.',
            'fecha_pago.date_format' => 'La fecha de pago no es válida (formato esperado: AAAA-MM-DD).',
            'fecha_pago.before_or_equal' => 'La fecha de pago no puede ser futura.',
            'monto.required' => 'Falta el monto.',
            'monto.regex' => 'El monto debe ser un número positivo, con punto decimal y hasta 2 decimales.',
            'monto.not_regex' => 'El monto debe ser mayor a 0.',
            'medio_pago.required' => 'Falta el medio de pago.',
            'medio_pago.in' => 'El medio de pago no es válido (se acepta transferencia, tarjeta o efectivo).',
            'observaciones.max' => 'Las observaciones no pueden superar los 1000 caracteres.',
        ];
    }

    private function aCentavos(string $monto): int
    {
        [$pesos, $decimales] = array_pad(explode('.', $monto, 2), 2, '');

        return (int) $pesos * 100 + (int) str_pad($decimales, 2, '0');
    }
}
