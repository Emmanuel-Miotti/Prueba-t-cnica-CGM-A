<?php

namespace Tests\Unit;

use App\Services\ImportacionPagos\Exceptions\ArchivoCsvInvalidoException;
use App\Services\ImportacionPagos\LectorCsvPagos;
use PHPUnit\Framework\TestCase;

class LectorCsvPagosTest extends TestCase
{
    private const ENCABEZADO = "documento_cliente,fecha_pago,monto,medio_pago,observaciones\n";

    private LectorCsvPagos $lector;

    private array $archivosTemporales = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->lector = new LectorCsvPagos;
    }

    protected function tearDown(): void
    {
        foreach ($this->archivosTemporales as $ruta) {
            @unlink($ruta);
        }

        parent::tearDown();
    }

    public function test_lee_el_csv_de_la_consigna_con_el_numero_de_linea_de_cada_fila(): void
    {
        $filas = iterator_to_array($this->lector->leerFilas(__DIR__.'/../Fixtures/pagos.csv'));

        $this->assertSame(range(2, 11), array_keys($filas));
        $this->assertSame([
            'documento_cliente' => '45678901',
            'fecha_pago' => '2026-04-10',
            'monto' => '1500',
            'medio_pago' => 'transferencia',
            'observaciones' => 'Pago en fecha',
        ], $filas[2]);
        $this->assertSame('', $filas[4]['documento_cliente']);
        $this->assertSame('Pago alto', $filas[11]['observaciones']);
    }

    public function test_quita_el_bom_que_agrega_excel(): void
    {
        $ruta = $this->archivo("\xEF\xBB\xBF".self::ENCABEZADO."45678901,2026-04-10,1500,tarjeta,\n");

        $filas = iterator_to_array($this->lector->leerFilas($ruta));

        $this->assertCount(1, $filas);
    }

    public function test_acepta_saltos_de_linea_de_windows(): void
    {
        $ruta = $this->archivo(str_replace("\n", "\r\n", self::ENCABEZADO)."45678901,2026-04-10,1500,tarjeta,Pago\r\n");

        $filas = iterator_to_array($this->lector->leerFilas($ruta));

        $this->assertSame('Pago', $filas[2]['observaciones']);
    }

    public function test_ignora_lineas_en_blanco_y_filas_vacias_sin_perder_el_numero_de_linea(): void
    {
        $ruta = $this->archivo(self::ENCABEZADO
            ."45678901,2026-04-10,1500,tarjeta,\n"
            ."\n"
            .",,,,\n"
            ."   \n"
            ."38945612,2026-04-09,3200,efectivo,\n");

        $filas = iterator_to_array($this->lector->leerFilas($ruta));

        $this->assertSame([2, 6], array_keys($filas));
    }

    public function test_acepta_el_encabezado_con_mayusculas_y_espacios(): void
    {
        $ruta = $this->archivo(" Documento_Cliente ,FECHA_PAGO,Monto,Medio_Pago,Observaciones\n45678901,2026-04-10,1500,tarjeta,\n");

        $this->assertCount(1, iterator_to_array($this->lector->leerFilas($ruta)));
    }

    public function test_respeta_las_comas_dentro_de_un_campo_entre_comillas(): void
    {
        $ruta = $this->archivo(self::ENCABEZADO."45678901,2026-04-10,1500,tarjeta,\"Pago parcial, resto en mayo\"\n");

        $filas = iterator_to_array($this->lector->leerFilas($ruta));

        $this->assertSame('Pago parcial, resto en mayo', $filas[2]['observaciones']);
    }

    public function test_entrega_tal_cual_una_fila_con_otra_cantidad_de_columnas(): void
    {
        $ruta = $this->archivo(self::ENCABEZADO."45678901,2026-04-10,1500\n");

        $filas = iterator_to_array($this->lector->leerFilas($ruta));

        $this->assertSame(['45678901', '2026-04-10', '1500'], $filas[2]);
    }

    public function test_un_archivo_con_solo_el_encabezado_no_tiene_filas(): void
    {
        $ruta = $this->archivo(self::ENCABEZADO);

        $this->assertSame([], iterator_to_array($this->lector->leerFilas($ruta)));
    }

    public function test_rechaza_un_archivo_que_no_existe(): void
    {
        $this->expectException(ArchivoCsvInvalidoException::class);
        $this->expectExceptionMessage('No se puede leer el archivo');

        iterator_to_array($this->lector->leerFilas('/no/existe/pagos.csv'));
    }

    public function test_rechaza_un_archivo_vacio(): void
    {
        $this->expectException(ArchivoCsvInvalidoException::class);
        $this->expectExceptionMessage('El archivo está vacío.');

        iterator_to_array($this->lector->leerFilas($this->archivo('')));
    }

    public function test_rechaza_un_encabezado_separado_con_punto_y_coma(): void
    {
        $ruta = $this->archivo("documento_cliente;fecha_pago;monto;medio_pago;observaciones\n");

        $this->expectException(ArchivoCsvInvalidoException::class);
        $this->expectExceptionMessage('El encabezado no es el esperado.');

        iterator_to_array($this->lector->leerFilas($ruta));
    }

    public function test_rechaza_un_archivo_que_no_esta_en_utf8(): void
    {
        $ruta = $this->archivo(self::ENCABEZADO."45678901,2026-04-10,1500,tarjeta,Fecha inv\xE1lida\n");

        $this->expectException(ArchivoCsvInvalidoException::class);
        $this->expectExceptionMessage('El archivo no está en UTF-8 (línea 2).');

        iterator_to_array($this->lector->leerFilas($ruta));
    }

    public function test_rechaza_un_archivo_con_una_comilla_sin_cerrar(): void
    {
        $ruta = $this->archivo(self::ENCABEZADO
            ."45678901,2026-04-10,1500,tarjeta,\"comilla sin cerrar\n"
            ."38945612,2026-04-09,3200,efectivo,\n");

        $this->expectException(ArchivoCsvInvalidoException::class);
        $this->expectExceptionMessage('La línea 2 tiene un salto de línea dentro de un campo.');

        iterator_to_array($this->lector->leerFilas($ruta));
    }

    private function archivo(string $contenido): string
    {
        $ruta = tempnam(sys_get_temp_dir(), 'pagos_');
        file_put_contents($ruta, $contenido);
        $this->archivosTemporales[] = $ruta;

        return $ruta;
    }
}
