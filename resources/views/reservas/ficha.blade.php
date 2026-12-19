<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Ficha Técnica da Reserva — {{ $reserva->protocolo }}</title>
    <style>
        body {
            font-family: Arial, Helvetica, sans-serif;
            color: #111;
            max-width: 820px;
            margin: 20px auto;
            padding: 0 18px;
            line-height: 1.45;
            font-size: 13px;
        }
        .toolbar {
            background: #f4f6f9;
            border: 1px solid #d0d7de;
            padding: 10px 14px;
            margin-bottom: 18px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-radius: 6px;
        }
        .btn {
            background: #00519D;
            color: #fff;
            border: none;
            padding: 7px 14px;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            font-size: 13px;
        }
        .btn-sec { background: #6c757d; }
        .header {
            border-bottom: 2px solid #00519D;
            padding-bottom: 8px;
            margin-bottom: 14px;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
        }
        h1 { font-size: 18px; margin: 0; color: #00519D; }
        .badge {
            display: inline-block;
            padding: 3px 8px;
            border: 1px solid #333;
            border-radius: 4px;
            font-weight: bold;
            font-size: 12px;
        }
        h2 {
            font-size: 14px;
            background: #eef3f8;
            padding: 5px 8px;
            margin: 14px 0 8px 0;
            border-left: 4px solid #00519D;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        th, td {
            border: 1px solid #bbb;
            padding: 5px 8px;
            text-align: left;
            vertical-align: top;
        }
        th { background: #f8f9fa; width: 28%; }
        @media print {
            .toolbar { display: none !important; }
            body { margin: 0; padding: 0; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div><strong>Ficha Técnica — Uso Interno / Equipe Audiovisual</strong></div>
        <div>
            <button type="button" class="btn" onclick="window.print()">Imprimir / Salvar PDF</button>
            <a href="{{ route('reservas.show', $reserva) }}" class="btn btn-sec">Voltar</a>
        </div>
    </div>

    <div class="header">
        <div>
            <h1>Ficha da Reserva — {{ $reserva->protocolo }}</h1>
            <div>Instituto de Psicologia — USP · Setor Audiovisual / IPComunica</div>
        </div>
        <div class="badge">{{ $reserva->status->label() }}</div>
    </div>

    <h2>1. Espaço, Datas e Horários</h2>
    <table>
        <tr><th>Auditório</th><td><strong>{{ $reserva->auditorio->nome }}</strong> — {{ $reserva->auditorio->bloco }} (Lotação: {{ $reserva->auditorio->capacidade }} lugares)</td></tr>
        <tr><th>Evento</th><td><strong>{{ $reserva->titulo }}</strong></td></tr>
        <tr><th>Finalidade</th><td>{{ $reserva->finalidadeExibicao() }}</td></tr>
        <tr><th>Público Estimado</th><td>{{ $reserva->publico_estimado }} pessoas · Inscrições: {{ $reserva->inscricaoExibicao() }}</td></tr>
        <tr><th>Apoio</th><td>Vão Livre: <strong>{{ $reserva->uso_vao_livre ? 'Sim' : 'Não' }}</strong> · Coffee-break/Copa: <strong>{{ $reserva->coffee_break ? 'Sim' : 'Não' }}</strong> · Divulgação IPComunica: <strong>{{ $reserva->deseja_divulgacao ? 'Sim' : 'Não' }}</strong></td></tr>
    </table>

    <table>
        <thead>
            <tr>
                <th style="width: 18%;">Data</th>
                <th style="width: 18%;">Horário</th>
                <th>Link de Transmissão (YouTube)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($reserva->horarios as $h)
                <tr>
                    <td>{{ $h->data->format('d/m/Y') }}</td>
                    <td>{{ $h->horaInicioCurta() }} – {{ $h->horaFimCurta() }}</td>
                    <td>{{ $h->link_transmissao ?: '—' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if (filled($reserva->observacoes_horario))
        <p><strong>Observações de horário / intervalos:</strong> {{ $reserva->observacoes_horario }}</p>
    @endif

    <h2>2. Recursos Técnicos e Audiovisual</h2>
    <table>
        <tr><th>Recursos Solicitados</th><td>{{ !empty($reserva->recursos) ? implode(', ', $reserva->recursos) : 'Nenhum selecionado' }}</td></tr>
        @if (filled($reserva->recursos_outros))
            <tr><th>Outros Recursos</th><td>{{ $reserva->recursos_outros }}</td></tr>
        @endif
        <tr><th>Transmissão / Gravação</th><td><strong>{{ $reserva->tipoAudiovisualExibicao() }}</strong></td></tr>
        @if (filled($reserva->links_transmissao))
            <tr><th>Links Gerais / Playlist</th><td style="white-space: pre-line;">{{ $reserva->links_transmissao }}</td></tr>
        @endif
        @if ($reserva->transmissao_link_excecao)
            <tr><th>Exceção de Link YT</th><td>{{ $reserva->transmissao_excecao_motivo }}</td></tr>
        @endif
        @if (filled($reserva->outras_infos_youtube))
            <tr><th>Outras Infos YouTube</th><td>{{ $reserva->outras_infos_youtube }}</td></tr>
        @endif
    </table>

    <h2>3. Responsável e Observações da Equipe</h2>
    <table>
        <tr><th>Responsável</th><td>{{ $reserva->responsavel_nome }} (Nº USP: {{ $reserva->responsavel_nusp }})</td></tr>
        <tr><th>Departamento / Setor</th><td>{{ $reserva->departamentoExibicao() }}</td></tr>
        <tr><th>Contato</th><td>{{ $reserva->email_contato }} · {{ $reserva->telefone }}</td></tr>
        @if ($reserva->outra_instituicao)
            <tr><th>Instituição Parceira</th><td>{{ $reserva->outra_instituicao_nome }}</td></tr>
        @endif
        @if (filled($reserva->observacao_equipe))
            <tr><th>Observação da Equipe</th><td>{{ $reserva->observacao_equipe }}</td></tr>
        @endif
    </table>

    <div style="margin-top: 16px; font-size: 11px; color: #555; text-align: right;">
        Emitido em {{ now()->format('d/m/Y H:i') }} — Sistema de Reserva de Auditórios
    </div>
</body>
</html>
