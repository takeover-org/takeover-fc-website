<?php

namespace App\Mail;

use App\Models\Enquiry;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** To the person who wrote in: we have it, and what happens next. */
class EnquiryAcknowledged extends Mailable
{
    public function __construct(public Enquiry $enquiry) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address($this->enquiry->routed_to, 'Takeover Creatives FC')],
            subject: 'We have your message · Takeover Creatives FC',
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.enquiry-acknowledged', with: [
            'firstName' => str($this->enquiry->name)->before(' ')->toString(),
        ]);
    }
}
