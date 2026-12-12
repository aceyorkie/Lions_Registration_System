<?php

namespace App\Mail;

use App\Models\TicketAssignment;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TicketAssignmentPaymentLink extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public TicketAssignment $assignmentRecord,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Action Required: Complete Payment for Your Lions Club Tickets',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.ticket-assignment-payment-link',
            with: [
                'assignment' => [
                    'participantName' => $this->assignmentRecord->participant_name,
                    'id' => $this->assignmentRecord->reference,
                    'range' => $this->assignmentRecord->formattedRange(),
                    'quantity' => $this->assignmentRecord->quantity,
                    'totalAmount' => '₱'.number_format((float) $this->assignmentRecord->total_amount, 0),
                    'paymentUrl' => route('ticket.payment', ['reference' => $this->assignmentRecord->payment_token]),
                ],
            ],
        );
    }
}
