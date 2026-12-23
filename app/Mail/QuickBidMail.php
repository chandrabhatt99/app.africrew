<?php

namespace App\Mail;

use App\Models\Professional;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class QuickBidMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Professional $crew,
        public string $recipientName,
        public string $gigTitle,
        public ?string $pitchNote,
        public string $profileUrl
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "AfriCrew Pitch: {$this->crew->full_name} for {$this->gigTitle}",
            replyTo: [$this->crew->email],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.quick-bid',
            with: [
                'crew' => $this->crew,
                'recipientName' => $this->recipientName,
                'gigTitle' => $this->gigTitle,
                'pitchNote' => $this->pitchNote,
                'profileUrl' => $this->profileUrl,
            ],
        );
    }
}
