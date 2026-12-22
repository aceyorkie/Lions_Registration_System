<?php

namespace App\Mail;

use App\Models\TicketAssignment;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TicketPaymentConfirmed extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public TicketAssignment $assignmentRecord,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your Lions Club Ticket Payment is Confirmed!',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.ticket-payment-confirmed',
            with: [
                'assignment' => [
                    'participantName' => $this->assignmentRecord->participant_name,
                    'id' => $this->assignmentRecord->reference,
                    'range' => $this->assignmentRecord->formattedRange(),
                    'quantity' => $this->assignmentRecord->quantity,
                    'council' => $this->assignmentRecord->council ?: 'Lions Club Organizers',
                    'totalAmount' => '₱'.number_format((float) $this->assignmentRecord->total_amount, 0),
                ],
            ],
        );
    }
}
