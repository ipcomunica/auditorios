<?php

namespace App\Services;

use App\Models\Reserva;

class IntegracaoDivulgaService
{
    public function montarUrlDivulgacao(Reserva $reserva): string
    {
        $reserva->loadMissing(['auditorio', 'horarios']);

        $baseUrl = rtrim((string) config('auditorios.divulga_url', 'https://divulga.ipcomunica.ip.usp.br'), '/');
        $primeiro = $reserva->horarios->first();
        $ultimo = $reserva->horarios->last();
        $linksYt = $reserva->todosLinksYoutube();

        $resumo = $reserva->descricao_youtube
            ?: ($reserva->justificativa_transmissao ?: '');

        $params = array_filter([
            'origem' => 'auditorios',
            'protocolo' => $reserva->protocolo,
            'titulo' => $reserva->titulo,
            'local' => "Auditório {$reserva->auditorio->nome} ({$reserva->auditorio->bloco}) — IPUSP",
            'data_inicio' => $primeiro?->data?->toDateString(),
            'hora_inicio' => $primeiro?->horaInicioCurta(),
            'data_fim' => $ultimo?->data?->toDateString(),
            'hora_fim' => $ultimo?->horaFimCurta(),
            'link_acesso' => $linksYt[0] ?? null,
            'responsavel' => $reserva->responsavel_nome,
            'email' => $reserva->email_contato,
            'telefone' => $reserva->telefone,
            'departamento' => $reserva->departamentoExibicao(),
            'resumo' => $resumo !== '' ? mb_substr($resumo, 0, 800) : null,
        ], fn ($v) => $v !== null && $v !== '');

        return $baseUrl . '/divulgacao/nova?' . http_build_query($params);
    }
}
