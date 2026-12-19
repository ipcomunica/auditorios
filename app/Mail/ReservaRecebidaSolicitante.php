<?php

namespace App\Mail;

use App\Models\Configuracao;
use App\Models\Reserva;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ReservaRecebidaSolicitante extends Mailable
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
        $replyTo = Configuracao::valor('email_duvidas', 'coordep@usp.br');

        return new Envelope(
            subject: "[Auditórios IPUSP] Pré-Reserva Recebida — {$this->reserva->protocolo}",
            replyTo: [new Address($replyTo, 'Reserva de Auditórios — IPUSP')],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.reserva-recebida',
        );
    }
}
