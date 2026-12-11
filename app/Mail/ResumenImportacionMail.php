<?php

namespace App\Mail;

use App\Models\Importacion;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ResumenImportacionMail extends Mailable
{
    use Queueable, SerializesModels;

    public const MAXIMO_RECHAZADAS = 50;

    public function __construct(public Importacion $importacion)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Resumen de la importación de pagos #{$this->importacion->id} ({$this->importacion->nombre_archivo})",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.resumen-importacion',
            with: [
                'porMedioDePago' => $this->importacion->resumenPorMedioPago(),
                'cantidadRechazadas' => $this->importacion->filasRechazadas()->count(),
                'filasRechazadas' => $this->importacion->filasRechazadas()
                    ->orderBy('numero_linea')
                    ->limit(self::MAXIMO_RECHAZADAS)
                    ->get(),
            ],
        );
    }
}
