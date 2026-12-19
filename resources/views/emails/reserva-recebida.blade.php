<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Pré-Reserva Recebida</title>
</head>
<body style="font-family: Arial, sans-serif; color: #222; line-height: 1.5;">
    <h2 style="color: #00519D;">Pré-Reserva Recebida — Auditórios IPUSP</h2>

    <p>Olá, <strong>{{ $reserva->responsavel_nome }}</strong>,</p>

    <p>
        Sua solicitação de pré-reserva foi registrada sob o protocolo
        <strong>{{ $reserva->protocolo }}</strong> e aguarda análise da equipe responsável.
    </p>

    @if ($temConflitoPreReserva)
        <p style="background: #fff3cd; border-left: 4px solid #ffc107; padding: 10px;">
            <strong>Atenção:</strong> existe outra pré-reserva ainda em análise em horário coincidente.
            A equipe avaliará a prioridade entre os pedidos antes da confirmação.
        </p>
    @endif

    <table cellpadding="6" cellspacing="0" style="border-collapse: collapse; width: 100%; max-width: 640px;">
        <tr><td><strong>Evento:</strong></td><td>{{ $reserva->titulo }}</td></tr>
        <tr><td><strong>Auditório:</strong></td><td>{{ $reserva->auditorio->nome }} ({{ $reserva->auditorio->bloco }})</td></tr>
        <tr><td><strong>Departamento / Setor:</strong></td><td>{{ $reserva->departamentoExibicao() }}</td></tr>
        <tr><td><strong>Público estimado:</strong></td><td>{{ $reserva->publico_estimado }} pessoas</td></tr>
        <tr><td><strong>Audiovisual (YouTube):</strong></td><td>{{ $reserva->tipoAudiovisualExibicao() }}</td></tr>
    </table>

    <h3 style="color: #00519D;">Datas e horários solicitados</h3>
    <ul>
        @foreach ($reserva->horarios as $horario)
            <li>{{ $horario->resumoFormatado() }}</li>
        @endforeach
    </ul>

    <h3 style="color: #00519D;">Documentos e Acompanhamento</h3>
    <p>Acesse os links abaixo (autenticados no sistema) para acompanhar a reserva, imprimir ou salvar em PDF para assinatura digital:</p>
    <ul>
        <li>
            <a href="{{ route('reservas.show', $reserva) }}">Acompanhar detalhes da reserva ({{ $reserva->protocolo }})</a>
        </li>
        <li>
            <a href="{{ route('reservas.termo-responsabilidade', $reserva) }}">Termo de Responsabilidade preenchido (imprimir / salvar PDF para assinatura digital)</a>
        </li>
        <li>
            <a href="{{ url('/documentos/termo-cessao-imagem-ipusp.docx') }}">Termo de Autorização e Cessão de Direito de Imagem (modelo em branco para palestrantes)</a>
        </li>
    </ul>

    <p style="font-size: 12px; color: #666;">
        Lembrete: cancelamentos devem ser comunicados com pelo menos 24 horas de antecedência.
        Em caso de dúvidas, responda a este e-mail.
    </p>
</body>
</html>
