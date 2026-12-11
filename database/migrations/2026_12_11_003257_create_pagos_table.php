<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pagos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('importacion_id')->constrained('importaciones');
            $table->string('documento_cliente', 20);
            $table->date('fecha_pago');
            $table->unsignedBigInteger('monto_centavos');
            $table->string('medio_pago', 20);
            $table->text('observaciones')->nullable();
            $table->unsignedInteger('numero_linea');
            $table->timestamps();

            $table->unique(
                ['documento_cliente', 'fecha_pago', 'monto_centavos', 'medio_pago'],
                'pagos_huella_unica'
            );
            $table->index('importacion_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pagos');
    }
};
