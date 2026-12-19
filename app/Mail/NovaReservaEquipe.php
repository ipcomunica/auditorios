<?php

namespace App\Mail;

use App\Models\Reserva;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NovaReservaEquipe extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Reserva $reserva,
        public bool $temConflitoPreReserva = false
    ) {
        $this->reserva->loadMissing(['auditorio', 'horarios']);
    }

    public function envelope(): Envelope
    {
        $prefixo = $this->reserva->status->label();

        return new Envelope(
            subject: "[Auditórios IPUSP] {$prefixo}: {$this->reserva->titulo} ({$this->reserva->protocolo})",
            replyTo: [new Address($this->reserva->email_contato, $this->reserva->responsavel_nome)],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.nova-reserva-equipe',
        );
    }
}
