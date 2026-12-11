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
        Schema::create('filas_rechazadas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('importacion_id')->constrained('importaciones');
            $table->unsignedInteger('numero_linea');
            $table->json('datos_originales');
            $table->json('motivos');
            $table->timestamps();

            $table->index('importacion_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('filas_rechazadas');
    }
};
