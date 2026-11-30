<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Carbon;

/** The email to RFP@gunpaytech.com with everything the visitor entered. */
class SubmissionReceived extends Mailable
{
    use Queueable;

    public function __construct(
        public string $title,
        public string $subjectLine,
        public array $sections,
        public Carbon $submittedAt,
        public string $replyToEmail,
        public ?string $replyToName = null,
        public ?array $statement = null,
        public ?array $consent = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->subjectLine,
            replyTo: [new Address($this->replyToEmail, $this->replyToName)],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.submission',
            text: 'mail.submission-text',
            with: ['when' => $this->submittedAt->format('l, F j, Y \a\t g:i A T')],
        );
    }
}
