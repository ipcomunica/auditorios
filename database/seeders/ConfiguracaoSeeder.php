<?php

namespace Database\Seeders;

use App\Models\Configuracao;
use Illuminate\Database\Seeder;

class ConfiguracaoSeeder extends Seeder
{
    public function run(): void
    {
        $padroes = [
            'antecedencia_minima_dias' => [
                'valor' => '8',
                'descricao' => 'Antecedência mínima em dias corridos para pré-reserva sem recusa automática (tolerância institucional para 10 dias).',
            ],
            'antecedencia_maxima_dias' => [
                'valor' => '365',
                'descricao' => 'Antecedência máxima em dias corridos para solicitação de reserva.',
            ],
            'hora_abertura' => [
                'valor' => '08:00',
                'descricao' => 'Horário inicial regular de funcionamento dos auditórios.',
            ],
            'hora_fechamento' => [
                'valor' => '18:00',
                'descricao' => 'Horário final regular de funcionamento dos auditórios.',
            ],
            'email_equipe' => [
                'valor' => 'audiovisual.ip@usp.br',
                'descricao' => 'E-mail da equipe audiovisual/aprovação que recebe notificações e cópias (BCC).',
            ],
            'email_duvidas' => [
                'valor' => 'coordep@usp.br',
                'descricao' => 'E-mail de resposta (Reply-To) para dúvidas e solicitações de exceção.',
            ],
        ];

        foreach ($padroes as $chave => $dados) {
            Configuracao::firstOrCreate(
                ['chave' => $chave],
                $dados
            );
        }
    }
}
