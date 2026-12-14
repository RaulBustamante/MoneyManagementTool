<?php

namespace App\Mail;

use App\Services\Notices\Notice;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** The same words of the notice, for whoever has no device that receives them (AVI-05). */
final class NoticeMail extends Mailable
{
    public function __construct(
        public readonly Notice $notice,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->notice->title);
    }

    public function content(): Content
    {
        return new Content(text: 'mail.notice', with: ['body' => $this->notice->body, 'url' => rtrim((string) config('app.url'), '/').$this->notice->path]);
    }
}
