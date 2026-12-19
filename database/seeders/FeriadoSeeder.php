<?php

namespace Database\Seeders;

use App\Models\Feriado;
use Illuminate\Database\Seeder;

class FeriadoSeeder extends Seeder
{
    public function run(): void
    {
        $feriados = [
            // Feriados nacionais / SP / USP 2026 (final do ano)
            '2026-12-25' => 'Natal',
            // Feriados nacionais / SP / USP 2027
            '2027-01-01' => 'Confraternização Universal',
            '2027-01-25' => 'Aniversário da Cidade de São Paulo',
            '2027-02-08' => 'Carnaval (ponto facultativo)',
            '2027-02-09' => 'Carnaval',
            '2027-02-10' => 'Quarta-feira de Cinzas (ponto facultativo)',
            '2027-03-26' => 'Sexta-feira Santa',
            '2027-04-21' => 'Tiradentes',
            '2027-05-01' => 'Dia do Trabalho',
            '2027-05-27' => 'Corpus Christi',
            '2027-05-28' => 'Suspensão de expediente (ponte Corpus Christi)',
            '2027-07-09' => 'Revolução Constitucionalista de 1932 (SP)',
            '2027-09-07' => 'Independência do Brasil',
            '2027-10-12' => 'Nossa Senhora Aparecida',
            '2027-10-28' => 'Dia do Servidor Público',
            '2027-11-02' => 'Finados',
            '2027-11-15' => 'Proclamação da República',
            '2027-11-20' => 'Dia da Consciência Negra',
            '2027-12-25' => 'Natal',
        ];

        foreach ($feriados as $data => $descricao) {
            $existente = Feriado::whereDate('data', $data)->first();
            if ($existente) {
                $existente->update(['descricao' => $descricao]);
            } else {
                Feriado::create([
                    'data' => $data,
                    'descricao' => $descricao,
                ]);
            }
        }
    }
}
