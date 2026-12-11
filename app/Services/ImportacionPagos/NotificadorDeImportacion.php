<?php

namespace App\Services\ImportacionPagos;

use App\Mail\ResumenImportacionMail;
use App\Models\Importacion;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class NotificadorDeImportacion
{
    /**
     * Envía el resumen por email. Se llama después del commit: si el envío falla,
     * la importación queda guardada y el error se registra en la propia importación.
     */
    public function notificar(Importacion $importacion, string $email): bool
    {
        try {
            Mail::to($email)->send(new ResumenImportacionMail($importacion));
        } catch (Throwable $e) {
            Log::error('No se pudo enviar el email con el resumen de la importación.', [
                'importacion_id' => $importacion->id,
                'email' => $email,
                'error' => $e->getMessage(),
            ]);

            $importacion->update(['error_email' => $e->getMessage()]);

            return false;
        }

        $importacion->update(['email_enviado_en' => now(), 'error_email' => null]);

        Log::info('Resumen de la importación enviado por email.', [
            'importacion_id' => $importacion->id,
            'email' => $email,
        ]);

        return true;
    }
}
