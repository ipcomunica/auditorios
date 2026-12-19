<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservas', function (Blueprint $table) {
            $table->id();
            $table->string('protocolo', 40)->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('auditorio_id')->constrained('auditorios');
            $table->string('status', 32)->default('pre_reserva')->index();

            // Responsável e contato
            $table->string('responsavel_nome', 180);
            $table->string('responsavel_nusp', 30);
            $table->string('departamento', 120);
            $table->string('departamento_outro', 180)->nullable();
            $table->string('telefone', 50);
            $table->string('email_contato', 180);

            // Detalhes do evento
            $table->string('titulo', 255);
            $table->string('finalidade', 160);
            $table->string('finalidade_outro', 180)->nullable();
            $table->boolean('outra_instituicao')->default(false);
            $table->string('outra_instituicao_nome', 255)->nullable();
            $table->string('inscricao_tipo', 30)->default('gratuita'); // gratuita|paga|sem_inscricao
            $table->text('pago_detalhes')->nullable();
            $table->unsignedInteger('publico_estimado');
            $table->boolean('uso_vao_livre')->default(false);
            $table->boolean('coffee_break')->default(false);
            $table->json('recursos')->nullable();
            $table->string('recursos_outros', 255)->nullable();
            $table->text('observacoes_horario')->nullable();
            $table->string('programacao_path', 255)->nullable();
            $table->boolean('deseja_divulgacao')->default(false);

            // Audiovisual / YouTube
            $table->boolean('possui_audiovisual')->default(false);
            $table->string('tipo_audiovisual', 30)->nullable(); // transmissao|gravacao|transmissao_gravacao
            $table->text('justificativa_transmissao')->nullable();
            $table->text('descricao_youtube')->nullable();
            $table->string('thumbnail_path', 255)->nullable();
            $table->text('outras_infos_youtube')->nullable();

            // Termos e validação suave
            $table->boolean('aceite_normas')->default(false);
            $table->boolean('aceite_termos_imagem')->default(false);
            $table->timestamp('aceite_termos_em')->nullable();
            $table->json('alertas_regra')->nullable();
            $table->text('justificativa_excecao')->nullable();

            // Triagem da equipe
            $table->text('links_transmissao')->nullable();
            $table->boolean('transmissao_link_excecao')->default(false);
            $table->string('transmissao_excecao_motivo', 255)->nullable();
            $table->text('motivo_recusa')->nullable();
            $table->text('observacao_equipe')->nullable();
            $table->foreignId('decidido_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decidido_em')->nullable();

            $table->timestamps();

            $table->index(['auditorio_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservas');
    }
};
