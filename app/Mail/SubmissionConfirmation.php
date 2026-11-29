<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Short "we got your request" note to the visitor. It deliberately repeats
 * none of what they entered, so it can't be used to send arbitrary content.
 */
class SubmissionConfirmation extends Mailable
{
    use Queueable;

    public function __construct(public string $requestType) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'We received your request – Gun Pay Tech',
            replyTo: [new Address(config('forms.recipient'), 'Gun Pay Tech')],
        );
    }

    public function content(): Content
    {
        return new Content(view: 'mail.confirmation', text: 'mail.confirmation-text');
    }
}
