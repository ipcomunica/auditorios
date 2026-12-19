<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Solicitação Recusada Automaticamente</title>
</head>
<body style="font-family: Arial, sans-serif; color: #222; line-height: 1.5;">
    <h2 style="color: #b02a37;">Solicitação Recusada Automaticamente — {{ $reserva->protocolo }}</h2>

    <p>Olá, <strong>{{ $reserva->responsavel_nome }}</strong>,</p>

    <p>
        Sua solicitação para o evento <strong>{{ $reserva->titulo }}</strong> no auditório
        <strong>{{ $reserva->auditorio->nome }}</strong> foi registrada com o status
        <strong>Recusada Automaticamente</strong> por não atender aos seguintes requisitos das normas vigentes:
    </p>

    <ul style="background: #f8d7da; border-left: 4px solid #dc3545; padding: 12px 24px;">
        @foreach ($reserva->alertas_regra ?? [] as $alerta)
            <li>{{ $alerta }}</li>
        @endforeach
    </ul>

    @if (filled($reserva->justificativa_excecao))
        <p><strong>Justificativa informada por você:</strong><br>{{ $reserva->justificativa_excecao }}</p>
    @endif

    <p>
        Caso você já tenha alinhado uma autorização excepcional com o setor responsável ou deseje justificar o pedido,
        responda a este e-mail informando o protocolo <strong>{{ $reserva->protocolo }}</strong>.
        A equipe poderá reavaliar e alterar o status manualmente, se autorizado.
    </p>

    <p>
        <a href="{{ route('reservas.show', $reserva) }}">Visualizar solicitação no sistema</a>
    </p>
</body>
</html>
