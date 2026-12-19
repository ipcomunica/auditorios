<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reserva_horarios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reserva_id')->constrained('reservas')->cascadeOnDelete();
            $table->date('data');
            $table->time('hora_inicio');
            $table->time('hora_fim');
            $table->string('link_transmissao', 255)->nullable();
            $table->timestamps();

            $table->index(['data', 'hora_inicio', 'hora_fim']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reserva_horarios');
    }
};
