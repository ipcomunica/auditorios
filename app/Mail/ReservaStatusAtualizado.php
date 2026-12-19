<?php

namespace App\Mail;

use App\Enums\StatusReserva;
use App\Models\Configuracao;
use App\Models\Reserva;
use App\Services\IntegracaoDivulgaService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ReservaStatusAtualizado extends Mailable
{
    use Queueable, SerializesModels;

    public ?string $urlDivulgacao = null;

    public function __construct(
        public Reserva $reserva
    ) {
        $this->reserva->loadMissing(['auditorio', 'horarios']);

        if ($this->reserva->deseja_divulgacao && $this->reserva->status === StatusReserva::Confirmada) {
            $this->urlDivulgacao = app(IntegracaoDivulgaService::class)->montarUrlDivulgacao($this->reserva);
        }
    }

    public function envelope(): Envelope
    {
        $replyTo = Configuracao::valor('email_duvidas', 'coordep@usp.br');
        $statusLabel = $this->reserva->status->label();

        return new Envelope(
            subject: "[Reserva de Auditórios] Reserva {$statusLabel} — {$this->reserva->protocolo}",
            replyTo: [new Address($replyTo, 'Reserva de Auditórios')],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.reserva-status-atualizado',
        );
    }
}
