<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Termo de Responsabilidade — {{ $reserva->protocolo }}</title>
    <style>
        body {
            font-family: "Times New Roman", Georgia, serif;
            color: #111;
            max-width: 780px;
            margin: 24px auto;
            padding: 0 20px;
            line-height: 1.5;
            font-size: 14px;
        }
        .toolbar {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            border: 1px solid #d0d7de;
            padding: 12px 16px;
            margin-bottom: 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-radius: 6px;
        }
        .btn {
            background: #00519D;
            color: #fff;
            border: none;
            padding: 8px 14px;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            font-size: 13px;
        }
        .btn-sec {
            background: #6c757d;
        }
        h1 {
            text-align: center;
            font-size: 18px;
            margin-bottom: 4px;
            text-transform: uppercase;
        }
        .subtitulo {
            text-align: center;
            font-size: 13px;
            margin-bottom: 20px;
            color: #333;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 14px 0;
        }
        th, td {
            border: 1px solid #444;
            padding: 6px 8px;
            text-align: left;
            vertical-align: top;
        }
        th {
            background: #f2f2f2;
            width: 28%;
        }
        .assinatura {
            margin-top: 48px;
            text-align: center;
        }
        .linha-ass {
            border-top: 1px solid #111;
            width: 360px;
            margin: 0 auto 6px auto;
        }
        @media print {
            .toolbar { display: none !important; }
            body { margin: 0; padding: 0; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div>
            <strong>Dica:</strong> use <em>Imprimir → Salvar como PDF</em> para assinar digitalmente (Assinador USP / Gov.br).
        </div>
        <div>
            <button type="button" class="btn" onclick="window.print()">Imprimir / Salvar PDF</button>
            <a href="{{ route('reservas.show', $reserva) }}" class="btn btn-sec">Voltar</a>
        </div>
    </div>

    <h1>Termo de Responsabilidade — Uso de Auditório</h1>
    <div class="subtitulo">
        Instituto de Psicologia da Universidade de São Paulo (IPUSP)<br>
        Protocolo: <strong>{{ $reserva->protocolo }}</strong> · Status: <strong>{{ $reserva->status->label() }}</strong>
    </div>

    <table>
        <tr><th>Responsável pela Reserva</th><td>{{ $reserva->responsavel_nome }} (Nº USP: {{ $reserva->responsavel_nusp }})</td></tr>
        <tr><th>Departamento / Setor</th><td>{{ $reserva->departamentoExibicao() }}</td></tr>
        <tr><th>Contato</th><td>{{ $reserva->email_contato }} · {{ $reserva->telefone }}</td></tr>
        <tr><th>Auditório</th><td>{{ $reserva->auditorio->nome }} — {{ $reserva->auditorio->bloco }} (Lotação: {{ $reserva->auditorio->capacidade }} lugares)</td></tr>
        <tr><th>Evento</th><td>{{ $reserva->titulo }}</td></tr>
        <tr><th>Finalidade</th><td>{{ $reserva->finalidadeExibicao() }}</td></tr>
        <tr><th>Público Estimado</th><td>{{ $reserva->publico_estimado }} pessoas</td></tr>
        <tr>
            <th>Datas e Horários</th>
            <td>
                @foreach ($reserva->horarios as $h)
                    <div>{{ $h->resumoFormatado() }}</div>
                @endforeach
            </td>
        </tr>
        <tr><th>Recursos / Audiovisual</th><td>{{ !empty($reserva->recursos) ? implode(', ', $reserva->recursos) : 'Padrão' }} · AV: {{ $reserva->tipoAudiovisualExibicao() }}</td></tr>
    </table>

    <p>
        Declaro estar ciente e de acordo com as normas vigentes para utilização dos auditórios do Instituto de Psicologia da USP, comprometendo-me a:
    </p>
    <ol>
        <li>Zelar pela conservação das instalações físicas, mobiliário e equipamentos disponibilizados, respeitando rigorosamente a lotação máxima do espaço;</li>
        <li>Cumprir os horários agendados de início e encerramento do evento e comunicar eventuais cancelamentos com antecedência mínima de 24 horas;</li>
        <li>Não consumir alimentos ou bebidas no interior do auditório (restritos ao Vão Livre/Copa quando autorizados);</li>
        <li>Nos eventos com transmissão ao vivo e/ou gravação, providenciar e manter sob guarda a coleta dos Termos de Autorização e Cessão de Direito de Imagem dos participantes e respeitar direitos autorais de mídias exibidas.</li>
    </ol>

    <p style="margin-top: 24px;">
        São Paulo, _____ de ________________________ de {{ now()->format('Y') }}.
    </p>

    <div class="assinatura">
        <div class="linha-ass"></div>
        <div><strong>{{ $reserva->responsavel_nome }}</strong></div>
        <div>Nº USP: {{ $reserva->responsavel_nusp }}</div>
    </div>
</body>
</html>
