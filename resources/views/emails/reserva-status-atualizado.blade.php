<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Atualização de Status da Reserva</title>
</head>
<body style="font-family: Arial, sans-serif; color: #222; line-height: 1.5;">
    <h2 style="color: #00519D;">Reserva {{ $reserva->status->label() }} — {{ $reserva->protocolo }}</h2>

    <p>Olá, <strong>{{ $reserva->responsavel_nome }}</strong>,</p>

    <p>
        O status da sua reserva para <strong>{{ $reserva->titulo }}</strong>
        no auditório <strong>{{ $reserva->auditorio->nome }}</strong> foi atualizado para:
        <strong>{{ $reserva->status->label() }}</strong>.
    </p>

    @if ($reserva->status === \App\Enums\StatusReserva::Confirmada)
        <p style="background: #d4edda; border-left: 4px solid #28a745; padding: 10px;">
            <strong>Sua reserva está confirmada!</strong> Confira abaixo as datas, links de transmissão (se aplicável) e os termos para assinatura.
        </p>

        @php($links = $reserva->todosLinksYoutube())
        @if (!empty($links))
            <h3 style="color: #00519D;">Links de Transmissão (YouTube)</h3>
            <ul>
                @foreach ($links as $url)
                    <li><a href="{{ $url }}">{{ $url }}</a></li>
                @endforeach
            </ul>
        @elseif ($reserva->transmissao_link_excecao)
            <p><strong>Observação sobre transmissão:</strong> {{ $reserva->transmissao_excecao_motivo }}</p>
        @endif

        @if (!empty($urlDivulgacao))
            <div style="background: #e7f1ff; border-left: 4px solid #00519D; padding: 12px; margin: 14px 0;">
                <strong>Divulgação no IPComunica:</strong><br>
                Você marcou interesse em divulgar este evento. Clique abaixo para continuar o pedido no Sistema de Divulgação já pré-preenchido com os dados da reserva:<br>
                <a href="{{ $urlDivulgacao }}" style="display: inline-block; margin-top: 8px; padding: 8px 14px; background: #00519D; color: #fff; text-decoration: none; border-radius: 4px;">
                    Continuar pedido de divulgação no IPComunica
                </a>
            </div>
        @endif

        <h3 style="color: #00519D;">Termos para Impressão ou Assinatura Digital</h3>
        <ul>
            <li>
                <a href="{{ route('reservas.termo-responsabilidade', $reserva) }}">Abrir Termo de Responsabilidade preenchido (imprimir / salvar PDF para assinatura digital)</a>
            </li>
            @if ($reserva->possui_audiovisual)
                <li>
                    <a href="{{ url('/documentos/termo-cessao-imagem-ipusp.docx') }}">Baixar Termo de Cessão de Direito de Imagem (para assinatura dos palestrantes)</a>
                </li>
            @endif
        </ul>
    @endif

    @if ($reserva->status === \App\Enums\StatusReserva::Recusada && filled($reserva->motivo_recusa))
        <p style="background: #f8d7da; border-left: 4px solid #dc3545; padding: 10px;">
            <strong>Motivo da recusa:</strong><br>{{ $reserva->motivo_recusa }}
        </p>
    @endif

    @if (filled($reserva->observacao_equipe))
        <p><strong>Observações da equipe:</strong><br>{{ $reserva->observacao_equipe }}</p>
    @endif

    <h3>Datas e Horários</h3>
    <ul>
        @foreach ($reserva->horarios as $horario)
            <li>
                {{ $horario->resumoFormatado() }}
                @if (filled($horario->link_transmissao))
                    — <a href="{{ $horario->link_transmissao }}">Link da transmissão</a>
                @endif
            </li>
        @endforeach
    </ul>

    <p>
        <a href="{{ route('reservas.show', $reserva) }}">Ver detalhes completos no sistema</a>
    </p>
</body>
</html>
