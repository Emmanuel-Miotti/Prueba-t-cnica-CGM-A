<?php

namespace Tests\Unit;

use App\Enums\MedioPago;
use App\Services\ImportacionPagos\ValidadorFilaPago;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ValidadorFilaPagoTest extends TestCase
{
    private const MONTO_INVALIDO = 'El monto debe ser un número positivo, con punto decimal y hasta 2 decimales.';

    private const FECHA_INVALIDA = 'La fecha de pago no es válida (formato esperado: AAAA-MM-DD).';

    private ValidadorFilaPago $validador;

    protected function setUp(): void
    {
        parent::setUp();

        $this->validador = new ValidadorFilaPago();
    }

    public function test_una_fila_correcta_devuelve_los_datos_listos_para_guardar(): void
    {
        $resultado = $this->validador->validar($this->fila());

        $this->assertTrue($resultado->esValida());
        $this->assertSame([
            'documento_cliente' => '45678901',
            'fecha_pago' => '2026-04-10',
            'monto_centavos' => 150000,
            'medio_pago' => MedioPago::Transferencia,
            'observaciones' => 'Pago en fecha',
        ], $resultado->datos);
    }

    public function test_normaliza_espacios_mayusculas_puntos_y_guion(): void
    {
        $resultado = $this->validador->validar($this->fila([
            'documento_cliente' => ' 4.567.890-1 ',
            'monto' => ' 1500.5 ',
            'medio_pago' => ' Tarjeta ',
            'observaciones' => '   ',
        ]));

        $this->assertTrue($resultado->esValida());
        $this->assertSame('45678901', $resultado->datos['documento_cliente']);
        $this->assertSame(150050, $resultado->datos['monto_centavos']);
        $this->assertSame(MedioPago::Tarjeta, $resultado->datos['medio_pago']);
        $this->assertNull($resultado->datos['observaciones']);
    }

    #[DataProvider('montosValidos')]
    public function test_convierte_el_monto_a_centavos_sin_perder_precision(string $monto, int $centavos): void
    {
        $resultado = $this->validador->validar($this->fila(['monto' => $monto]));

        $this->assertSame($centavos, $resultado->datos['monto_centavos']);
    }

    public static function montosValidos(): array
    {
        return [
            'entero' => ['1500', 150000],
            'un decimal' => ['1500.5', 150050],
            'dos decimales' => ['1500.05', 150005],
            'solo centavos' => ['0.05', 5],
            'caso donde float da 28' => ['0.29', 29],
        ];
    }

    #[DataProvider('filasInvalidas')]
    public function test_rechaza_la_fila_con_el_motivo_correspondiente(array $cambios, string $motivo): void
    {
        $resultado = $this->validador->validar($this->fila($cambios));

        $this->assertFalse($resultado->esValida());
        $this->assertSame([$motivo], $resultado->motivos);
        $this->assertSame([], $resultado->datos);
    }

    public static function filasInvalidas(): array
    {
        return [
            'documento vacío (CSV línea 4)' => [['documento_cliente' => ''], 'Falta el documento del cliente.'],
            'documento corto' => [['documento_cliente' => '12345'], 'El documento debe tener 7 u 8 dígitos.'],
            'documento con letras' => [['documento_cliente' => 'AB123456'], 'El documento debe tener 7 u 8 dígitos.'],
            'fecha inexistente (CSV línea 5)' => [['fecha_pago' => '2026-14-01'], self::FECHA_INVALIDA],
            '30 de febrero' => [['fecha_pago' => '2026-02-30'], self::FECHA_INVALIDA],
            'fecha con barras' => [['fecha_pago' => '10/04/2026'], self::FECHA_INVALIDA],
            'monto negativo (CSV línea 6)' => [['monto' => '-500'], self::MONTO_INVALIDO],
            'monto no numérico (CSV línea 7)' => [['monto' => 'abc'], self::MONTO_INVALIDO],
            'monto con coma decimal' => [['monto' => '1500,50'], self::MONTO_INVALIDO],
            'monto con tres decimales' => [['monto' => '1.500'], self::MONTO_INVALIDO],
            'monto en notación científica' => [['monto' => '1e3'], self::MONTO_INVALIDO],
            'monto cero' => [['monto' => '0.00'], 'El monto debe ser mayor a 0.'],
            'medio de pago vacío (CSV línea 8)' => [['medio_pago' => ''], 'Falta el medio de pago.'],
            'medio de pago desconocido' => [['medio_pago' => 'cheque'], 'El medio de pago no es válido (se acepta transferencia, tarjeta o efectivo).'],
        ];
    }

    public function test_usa_la_hora_de_montevideo_para_decidir_si_la_fecha_es_futura(): void
    {
        $this->travelTo(Carbon::parse('2026-04-10 23:30:00', 'America/Montevideo'));

        $deHoy = $this->validador->validar($this->fila(['fecha_pago' => '2026-04-10']));
        $deManana = $this->validador->validar($this->fila(['fecha_pago' => '2026-04-11']));

        $this->assertTrue($deHoy->esValida());
        $this->assertSame(['La fecha de pago no puede ser futura.'], $deManana->motivos);
    }

    public function test_rechaza_una_fila_con_columnas_de_menos_o_de_mas(): void
    {
        $deMenos = $this->validador->validar(['45678901', '2026-04-10', '1500', 'transferencia']);
        $deMas = $this->validador->validar(['45678901', '2026-04-10', '1500', 'transferencia', 'Pago', 'extra']);

        $this->assertSame(['La fila tiene 4 columnas y se esperaban 5.'], $deMenos->motivos);
        $this->assertSame(['La fila tiene 6 columnas y se esperaban 5.'], $deMas->motivos);
    }

    public function test_informa_todos_los_errores_de_la_fila_y_no_solo_el_primero(): void
    {
        $resultado = $this->validador->validar($this->fila([
            'documento_cliente' => '',
            'monto' => 'abc',
            'medio_pago' => 'cheque',
        ]));

        $this->assertCount(3, $resultado->motivos);
    }

    private function fila(array $cambios = []): array
    {
        return array_merge([
            'documento_cliente' => '45678901',
            'fecha_pago' => '2026-04-10',
            'monto' => '1500',
            'medio_pago' => 'transferencia',
            'observaciones' => 'Pago en fecha',
        ], $cambios);
    }
}
