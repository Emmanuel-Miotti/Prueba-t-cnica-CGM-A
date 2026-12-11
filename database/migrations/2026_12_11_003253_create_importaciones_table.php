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
        Schema::create('importaciones', function (Blueprint $table) {
            $table->id();
            $table->string('nombre_archivo');
            $table->unsignedInteger('total_filas')->default(0);
            $table->unsignedInteger('total_guardadas')->default(0);
            $table->unsignedInteger('total_rechazadas')->default(0);
            $table->unsignedInteger('total_duplicadas')->default(0);
            $table->unsignedBigInteger('monto_total_centavos')->default(0);
            $table->timestamp('email_enviado_en')->nullable();
            $table->text('error_email')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('importaciones');
    }
};
