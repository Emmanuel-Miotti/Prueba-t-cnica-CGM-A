<?php

namespace Tests\Feature;

use App\Mail\ResumenImportacionMail;
use App\Models\Importacion;
use App\Services\ImportacionPagos\ImportadorDePagos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class ResumenPorEmailTest extends TestCase
{
    use RefreshDatabase;

    public function test_envia_el_resumen_al_email_indicado_y_lo_registra(): void
    {
        Mail::fake();

        $this->artisan('pagos:importar', ['archivo' => $this->csvConsigna(), '--email' => 'tesoreria@example.com'])
            ->expectsOutputToContain('Resumen enviado por email a tesoreria@example.com.')
            ->assertSuccessful();

        Mail::assertSent(ResumenImportacionMail::class, function (ResumenImportacionMail $mail) {
            return $mail->hasTo('tesoreria@example.com') && $mail->importacion->total_guardadas === 5;
        });

        $importacion = Importacion::firstOrFail();
        $this->assertNotNull($importacion->email_enviado_en);
        $this->assertNull($importacion->error_email);
    }

    public function test_sin_la_opcion_usa_el_email_configurado(): void
    {
        Mail::fake();
        config(['pagos.email_notificacion' => 'administracion@example.com']);

        $this->artisan('pagos:importar', ['archivo' => $this->csvConsigna()])->assertSuccessful();

        Mail::assertSent(ResumenImportacionMail::class, fn (ResumenImportacionMail $mail) => $mail->hasTo('administracion@example.com'));
    }

    public function test_si_falla_el_email_la_importacion_igual_queda_guardada(): void
    {
        Mail::shouldReceive('to')->once()->andThrow(new TransportException('No se pudo conectar con el servidor SMTP.'));

        $this->artisan('pagos:importar', ['archivo' => $this->csvConsigna(), '--email' => 'tesoreria@example.com'])
            ->expectsOutputToContain('La importación quedó guardada, pero no se pudo enviar el email')
            ->assertSuccessful();

        $this->assertDatabaseCount('pagos', 5);

        $importacion = Importacion::firstOrFail();
        $this->assertNull($importacion->email_enviado_en);
        $this->assertSame('No se pudo conectar con el servidor SMTP.', $importacion->error_email);
    }

    public function test_sin_un_email_valido_no_importa_nada(): void
    {
        Mail::fake();
        config(['pagos.email_notificacion' => null]);

        $this->artisan('pagos:importar', ['archivo' => $this->csvConsigna()])
            ->expectsOutputToContain('Falta un email válido para enviar el resumen.')
            ->assertFailed();

        $this->artisan('pagos:importar', ['archivo' => $this->csvConsigna(), '--email' => 'no-es-un-email'])
            ->assertFailed();

        $this->assertDatabaseCount('importaciones', 0);
        Mail::assertNothingSent();
    }

    public function test_el_email_muestra_el_resumen_y_los_motivos_de_rechazo(): void
    {
        $importacion = $this->app->make(ImportadorDePagos::class)->importar($this->csvConsigna());

        $mail = new ResumenImportacionMail($importacion);

        $mail->assertHasSubject("Resumen de la importación de pagos #{$importacion->id} (pagos.csv)");
        $mail->assertSeeInHtml('$ 12.450,00');
        $mail->assertSeeInHtml('$ 8.200,00');
        $mail->assertSeeInHtml('Falta el documento del cliente.');
    }

    private function csvConsigna(): string
    {
        return base_path('tests/Fixtures/pagos.csv');
    }
}
