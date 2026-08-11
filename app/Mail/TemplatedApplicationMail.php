<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TemplatedApplicationMail extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    /**
     * @param  list<array{path: string, name?: string, mime?: string}>  $fileAttachments
     */
    public function __construct(
        public string $emailSubject,
        public string $emailBody,
        public array $fileAttachments = [],
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->emailSubject,
        );
    }

    public function content(): Content
    {
        return new Content(
            htmlString: $this->emailBody,
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return collect($this->fileAttachments)
            ->filter(fn (array $item) => filled($item['path'] ?? null) && is_file($item['path']))
            ->map(function (array $item) {
                $attachment = Attachment::fromPath($item['path'])
                    ->as($item['name'] ?? basename($item['path']));

                if (! empty($item['mime'])) {
                    $attachment = $attachment->withMime($item['mime']);
                }

                return $attachment;
            })
            ->values()
            ->all();
    }
}
