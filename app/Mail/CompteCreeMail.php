<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CompteCreeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly User $utilisateur)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Votre compte Quincaillerie Pro Bénin a été créé',
        );
    }

    public function content(): Content
    {
        return new Content(
            htmlString: sprintf(
                '<p>Bonjour <strong>%s</strong>,</p><p>Votre compte employé (%s) a été créé avec l\'adresse <strong>%s</strong>.</p><p>Vous pouvez maintenant vous connecter à l\'application.</p>',
                e($this->utilisateur->nom),
                e($this->utilisateur->role?->libelle ?? 'Employé'),
                e($this->utilisateur->email)
            ),
        );
    }
}
