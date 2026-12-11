<?php

namespace Tests\Feature;

use App\Enums\MedioPago;
use App\Models\FilaRechazada;
use App\Models\Pago;
use App\Services\ImportacionPagos\Exceptions\ArchivoCsvInvalidoException;
use App\Services\ImportacionPagos\ImportadorDePagos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImportadorDePagosTest extends TestCase
{
    use RefreshDatabase;

    private const ENCABEZADO = "documento_cliente,fecha_pago,monto,medio_pago,observaciones\n";

    private ImportadorDePagos $importador;

    private array $archivosTemporales = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->importador = $this->app->make(ImportadorDePagos::class);
    }

    protected function tearDown(): void
    {
        foreach ($this->archivosTemporales as $ruta) {
            @unlink($ruta);
        }

        parent::tearDown();
    }

    public function test_importa_el_csv_de_la_consigna(): void
    {
        $importacion = $this->importador->importar($this->csvConsigna());

        $this->assertSame('pagos.csv', $importacion->nombre_archivo);
        $this->assertSame(10, $importacion->total_filas);
        $this->assertSame(5, $importacion->total_guardadas);
        $this->assertSame(5, $importacion->total_rechazadas);
        $this->assertSame(0, $importacion->total_duplicadas);
        $this->assertSame(1245000, $importacion->monto_total_centavos);

        $this->assertDatabaseCount('pagos', 5);
        $this->assertDatabaseCount('filas_rechazadas', 5);
        $this->assertSame([2, 3, 9, 10, 11], Pago::orderBy('numero_linea')->pluck('numero_linea')->all());
        $this->assertSame([4, 5, 6, 7, 8], FilaRechazada::orderBy('numero_linea')->pluck('numero_linea')->all());
    }

    public function test_guarda_el_pago_normalizado_y_asociado_a_su_importacion(): void
    {
        $importacion = $this->importador->importar($this->csvConsigna());

        $pago = Pago::where('numero_linea', 2)->firstOrFail();

        $this->assertTrue($pago->importacion->is($importacion));
        $this->assertSame('45678901', $pago->documento_cliente);
        $this->assertSame('2026-04-10', $pago->fecha_pago);
        $this->assertSame(150000, $pago->monto_centavos);
        $this->assertSame(MedioPago::Transferencia, $pago->medio_pago);
    }

    public function test_guarda_la_fila_rechazada_tal_como_vino_y_con_su_motivo(): void
    {
        $this->importador->importar($this->csvConsigna());

        $rechazada = FilaRechazada::where('numero_linea', 4)->firstOrFail();

        $this->assertSame('', $rechazada->datos_originales['documento_cliente']);
        $this->assertSame('Documento faltante', $rechazada->datos_originales['observaciones']);
        $this->assertSame(['Falta el documento del cliente.'], $rechazada->motivos);
    }

    public function test_procesar_dos_veces_el_mismo_archivo_no_duplica_pagos(): void
    {
        $this->importador->importar($this->csvConsigna());
        $segunda = $this->importador->importar($this->csvConsigna());

        $this->assertSame(0, $segunda->total_guardadas);
        $this->assertSame(5, $segunda->total_duplicadas);
        $this->assertSame(5, $segunda->total_rechazadas);
        $this->assertSame(0, $segunda->monto_total_centavos);
        $this->assertDatabaseCount('pagos', 5);
        $this->assertDatabaseCount('importaciones', 2);
        $this->assertSame(5, $segunda->filasRechazadas()->where('motivos', 'like', '%Posible duplicado%')->count());
    }

    public function test_detecta_un_pago_repetido_dentro_del_mismo_archivo(): void
    {
        $ruta = $this->archivo(self::ENCABEZADO
            ."45678901,2026-04-10,1500,tarjeta,Primera vez\n"
            ."4.567.890-1,2026-04-10,1500.00, Tarjeta ,Misma fila con otro formato\n");

        $importacion = $this->importador->importar($ruta);

        $this->assertSame(1, $importacion->total_guardadas);
        $this->assertSame(1, $importacion->total_duplicadas);
        $this->assertSame([ImportadorDePagos::MOTIVO_DUPLICADO], FilaRechazada::where('numero_linea', 3)->firstOrFail()->motivos);
    }

    public function test_los_totales_siempre_cierran(): void
    {
        $this->importador->importar($this->csvConsigna());
        $importacion = $this->importador->importar($this->csvConsigna());

        $this->assertSame(
            $importacion->total_filas,
            $importacion->total_guardadas + $importacion->total_rechazadas + $importacion->total_duplicadas,
        );
        $this->assertSame($importacion->total_filas, $importacion->pagos()->count() + $importacion->filasRechazadas()->count());
    }

    public function test_resume_los_pagos_por_medio_de_pago_incluidos_los_que_quedan_en_cero(): void
    {
        $importacion = $this->importador->importar($this->csvConsigna());
        $repetida = $this->importador->importar($this->csvConsigna());

        $this->assertSame([
            'transferencia' => ['cantidad' => 2, 'monto_centavos' => 330000],
            'tarjeta' => ['cantidad' => 2, 'monto_centavos' => 820000],
            'efectivo' => ['cantidad' => 1, 'monto_centavos' => 95000],
        ], $importacion->resumenPorMedioPago());

        $this->assertSame([
            'transferencia' => ['cantidad' => 0, 'monto_centavos' => 0],
            'tarjeta' => ['cantidad' => 0, 'monto_centavos' => 0],
            'efectivo' => ['cantidad' => 0, 'monto_centavos' => 0],
        ], $repetida->resumenPorMedioPago());
    }

    public function test_si_el_archivo_falla_a_mitad_de_camino_no_queda_nada_guardado(): void
    {
        $ruta = $this->archivo(self::ENCABEZADO
            ."45678901,2026-04-10,1500,tarjeta,Esta fila se llega a guardar\n"
            ."38945612,2026-04-09,3200,efectivo,Fecha inv\xE1lida\n");

        try {
            $this->importador->importar($ruta);
            $this->fail('Se esperaba ArchivoCsvInvalidoException.');
        } catch (ArchivoCsvInvalidoException $e) {
            $this->assertSame('El archivo no está en UTF-8 (línea 3).', $e->getMessage());
        }

        $this->assertDatabaseCount('importaciones', 0);
        $this->assertDatabaseCount('pagos', 0);
        $this->assertDatabaseCount('filas_rechazadas', 0);
    }

    public function test_un_archivo_con_encabezado_incorrecto_no_crea_ninguna_importacion(): void
    {
        $ruta = $this->archivo("documento;fecha;monto\n45678901;2026-04-10;1500\n");

        $this->expectException(ArchivoCsvInvalidoException::class);

        try {
            $this->importador->importar($ruta);
        } finally {
            $this->assertDatabaseCount('importaciones', 0);
        }
    }

    private function csvConsigna(): string
    {
        return base_path('tests/Fixtures/pagos.csv');
    }

    private function archivo(string $contenido): string
    {
        $ruta = tempnam(sys_get_temp_dir(), 'pagos_');
        file_put_contents($ruta, $contenido);
        $this->archivosTemporales[] = $ruta;

        return $ruta;
    }
}
