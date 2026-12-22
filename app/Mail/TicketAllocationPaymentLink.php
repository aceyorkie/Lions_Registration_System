<?php

namespace App\Mail;

use App\Models\TicketAllocation;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TicketAllocationPaymentLink extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public TicketAllocation $allocationRecord,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Action Required: Complete Payment for Your Allocated Lions Club Tickets',
        );
    }

    public function content(): Content
    {
        $recipientName = $this->allocationRecord->councilMember?->name ?: $this->allocationRecord->council;

        return new Content(
            view: 'emails.ticket-assignment-payment-link',
            with: [
                'assignment' => [
                    'participantName' => $recipientName,
                    'id' => $this->allocationRecord->allocation_code,
                    'range' => $this->allocationRecord->formattedRange(),
                    'quantity' => $this->allocationRecord->quantity,
                    'totalAmount' => '₱'.number_format((float) $this->allocationRecord->total_amount, 0),
                    'paymentDeadline' => $this->allocationRecord->payment_deadline?->format('F j, Y'),
                    'paymentUrl' => route('ticket.allocation.payment', ['reference' => $this->allocationRecord->payment_token]),
                ],
            ],
        );
    }
}
