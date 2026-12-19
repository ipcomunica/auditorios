<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auditorios', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 120);
            $table->string('slug', 80)->unique();
            $table->string('bloco', 160);
            $table->unsignedInteger('capacidade');
            $table->string('cor_hex', 7)->default('#1a73e8');
            $table->boolean('tem_vao_livre')->default(false);
            $table->boolean('tem_copa')->default(false);
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auditorios');
    }
};
