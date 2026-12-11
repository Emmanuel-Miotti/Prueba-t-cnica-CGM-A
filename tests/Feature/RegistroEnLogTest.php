<?php

namespace Tests\Feature;

use App\Services\ImportacionPagos\Exceptions\ArchivoCsvInvalidoException;
use App\Services\ImportacionPagos\ImportadorDePagos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Mockery;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class RegistroEnLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_registra_el_inicio_y_el_final_con_los_totales(): void
    {
        Log::spy();

        $this->app->make(ImportadorDePagos::class)->importar(base_path('tests/Fixtures/pagos.csv'));

        Log::shouldHaveReceived('info')->with('Inicio de la importación de pagos.', Mockery::any())->once();
        Log::shouldHaveReceived('info')->with('Importación de pagos terminada.', Mockery::on(
            fn (array $contexto) => $contexto['total_guardadas'] === 5
                && $contexto['total_rechazadas'] === 5
                && $contexto['monto_total_centavos'] === 1245000
        ))->once();
    }

    public function test_registra_un_aviso_cuando_rechaza_el_archivo(): void
    {
        Log::spy();

        try {
            $this->app->make(ImportadorDePagos::class)->importar('/no/existe/pagos.csv');
        } catch (ArchivoCsvInvalidoException) {
        }

        Log::shouldHaveReceived('warning')->with('Archivo de pagos rechazado. No se guardó nada.', Mockery::on(
            fn (array $contexto) => str_contains($contexto['motivo'], 'No se puede leer el archivo')
        ))->once();
        Log::shouldNotHaveReceived('info', ['Importación de pagos terminada.', Mockery::any()]);
    }

    public function test_registra_un_error_cuando_falla_el_email(): void
    {
        Log::spy();
        Mail::shouldReceive('to')->andThrow(new TransportException('No se pudo conectar con el servidor SMTP.'));

        $this->artisan('pagos:importar', ['archivo' => base_path('tests/Fixtures/pagos.csv')])->assertSuccessful();

        Log::shouldHaveReceived('error')->with('No se pudo enviar el email con el resumen de la importación.', Mockery::on(
            fn (array $contexto) => $contexto['error'] === 'No se pudo conectar con el servidor SMTP.'
        ))->once();
    }
}
