<?php

namespace Database\Seeders;

use App\Models\Auditorio;
use Illuminate\Database\Seeder;

class AuditorioSeeder extends Seeder
{
    public function run(): void
    {
        Auditorio::updateOrCreate(
            ['slug' => 'carolina-bori'],
            [
                'nome' => 'Carolina Bori',
                'bloco' => 'Bloco G — Ed. Prof. Dr. César Ades',
                'capacidade' => 190,
                'cor_hex' => '#1a73e8',
                'tem_vao_livre' => true,
                'tem_copa' => true,
                'ativo' => true,
            ]
        );

        Auditorio::updateOrCreate(
            ['slug' => 'aurora-furtado'],
            [
                'nome' => 'Aurora Furtado',
                'bloco' => 'Bloco B — Sala 20',
                'capacidade' => 90,
                'cor_hex' => '#0f9d58',
                'tem_vao_livre' => false,
                'tem_copa' => false,
                'ativo' => true,
            ]
        );
    }
}
