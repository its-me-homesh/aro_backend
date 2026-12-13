<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CommonMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public string $messageBody;

    protected string $customSubject;

    public function __construct(string $subject, string $messageBody)
    {
        $this->customSubject = $subject;
        $this->messageBody = $messageBody;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->customSubject,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'mails.common_mail',
            with: [
                'messageBody' => $this->messageBody,
                'subject' => $this->customSubject, // pass subject to view if needed
            ]
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
