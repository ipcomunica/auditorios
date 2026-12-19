<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Nova Solicitação de Auditório</title>
</head>
<body style="font-family: Arial, sans-serif; color: #222; line-height: 1.5;">
    <h2 style="color: #00519D;">Nova Solicitação — {{ $reserva->protocolo }} ({{ $reserva->status->label() }})</h2>

    @if ($temConflitoPreReserva)
        <p style="background: #fff3cd; border-left: 4px solid #ffc107; padding: 10px;">
            <strong>ALERTA DE CONFLITO:</strong> há outra pré-reserva em análise no mesmo auditório e horário.
        </p>
    @endif

    @if (!empty($reserva->alertas_regra))
        <div style="background: #f8d7da; border-left: 4px solid #dc3545; padding: 10px; margin-bottom: 12px;">
            <strong>Violações de norma detectadas (Recusa Automática):</strong>
            <ul>
                @foreach ($reserva->alertas_regra as $alerta)
                    <li>{{ $alerta }}</li>
                @endforeach
            </ul>
            @if (filled($reserva->justificativa_excecao))
                <p><strong>Justificativa do solicitante:</strong> {{ $reserva->justificativa_excecao }}</p>
            @endif
        </div>
    @endif

    <table cellpadding="5" cellspacing="0">
        <tr><td><strong>Solicitante:</strong></td><td>{{ $reserva->responsavel_nome }} (NUSP {{ $reserva->responsavel_nusp }}) — {{ $reserva->email_contato }} / {{ $reserva->telefone }}</td></tr>
        <tr><td><strong>Departamento:</strong></td><td>{{ $reserva->departamentoExibicao() }}</td></tr>
        <tr><td><strong>Auditório:</strong></td><td>{{ $reserva->auditorio->nome }}</td></tr>
        <tr><td><strong>Evento:</strong></td><td>{{ $reserva->titulo }}</td></tr>
        <tr><td><strong>Público estimado:</strong></td><td>{{ $reserva->publico_estimado }}</td></tr>
        <tr><td><strong>Audiovisual:</strong></td><td>{{ $reserva->tipoAudiovisualExibicao() }}</td></tr>
        <tr><td><strong>Divulgação IPComunica:</strong></td><td>{{ $reserva->deseja_divulgacao ? 'Sim' : 'Não' }}</td></tr>
    </table>

    <h3>Datas e Horários</h3>
    <ul>
        @foreach ($reserva->horarios as $horario)
            <li>{{ $horario->resumoFormatado() }}</li>
        @endforeach
    </ul>

    <p>
        <a href="{{ route('reservas.show', $reserva) }}">Abrir reserva para triagem</a>
    </p>
</body>
</html>
