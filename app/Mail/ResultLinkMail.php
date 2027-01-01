<?php

namespace App\Mail;

use App\Models\ResponseSession;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ResultLinkMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(private ResponseSession $session) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Hasil kuesioner preferensi cara belajar');
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.result-link', with: [
            'url' => route('result.show', $this->session->result_token),
            'title' => $this->session->questionnaire->title,
        ]);
    }
}
