<?php

namespace App\Mail;

use App\Services\Site;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Un seul modèle pour tous les e-mails de commande et de For You. */
class ShopMail extends Mailable
{
    /**
     * @param  array<string, string>  $facts  Libellé => valeur
     * @param  array<int, array{0: string, 1: string, 2: string}>  $lines  Article, détail, prix
     */
    public function __construct(
        public string $title,
        public string $text,
        public array $facts,
        public array $lines,
        public string $button,
        public string $url,
    ) {}

    public function envelope(): Envelope
    {
        $contact = app(Site::class)->get('contact_email');

        return new Envelope(replyTo: $contact ? [new Address($contact, 'Be Collection')] : [], subject: $this->title);
    }

    public function content(): Content
    {
        $site = app(Site::class);

        return new Content(view: 'mail.shop', text: 'mail.shop-text', with: [
            'contact' => array_filter([$site->get('contact_phone'), $site->get('contact_email')]),
        ]);
    }
}
