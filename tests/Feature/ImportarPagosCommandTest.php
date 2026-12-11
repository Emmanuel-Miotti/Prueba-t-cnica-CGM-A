<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImportarPagosCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_importa_el_archivo_y_muestra_el_resumen(): void
    {
        $this->artisan('pagos:importar', ['archivo' => base_path('tests/Fixtures/pagos.csv')])
            ->expectsOutputToContain('Importación #1 del archivo pagos.csv')
            ->expectsOutputToContain('$ 12.450,00')
            ->expectsOutputToContain('Falta el documento del cliente.')
            ->assertSuccessful();

        $this->assertDatabaseCount('pagos', 5);
        $this->assertDatabaseCount('filas_rechazadas', 5);
    }

    public function test_un_archivo_que_no_existe_termina_con_error_y_no_guarda_nada(): void
    {
        $this->artisan('pagos:importar', ['archivo' => '/no/existe/pagos.csv'])
            ->expectsOutputToContain('No se pudo importar el archivo. No se puede leer el archivo')
            ->assertFailed();

        $this->assertDatabaseCount('importaciones', 0);
    }

    public function test_un_archivo_con_otro_encabezado_termina_con_error_y_no_guarda_nada(): void
    {
        $ruta = tempnam(sys_get_temp_dir(), 'pagos_');
        file_put_contents($ruta, "documento;fecha;monto\n45678901;2026-04-10;1500\n");

        try {
            $this->artisan('pagos:importar', ['archivo' => $ruta])
                ->expectsOutputToContain('El encabezado no es el esperado.')
                ->assertFailed();
        } finally {
            unlink($ruta);
        }

        $this->assertDatabaseCount('importaciones', 0);
    }
}
