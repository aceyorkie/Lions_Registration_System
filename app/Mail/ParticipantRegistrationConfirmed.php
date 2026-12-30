<?php

namespace App\Mail;

use App\Models\Participant;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

class ParticipantRegistrationConfirmed extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     */
    public function __construct(
        public Participant $participantRecord,
        public string $qrPngBinary,
    ) {}

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your Event Registration is Confirmed!',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        $this->participantRecord->loadMissing(['activities', 'activity', 'club']);

        return new Content(
            view: 'emails.registration-confirmed',
            with: [
                'participant' => [
                    'full_name' => $this->participantRecord->full_name,
                    'email' => $this->participantRecord->email,
                    'mobile_number' => $this->participantRecord->mobile_number,
                    'address' => $this->participantRecord->formattedAddress(),
                    'activity' => $this->participantRecord->formattedActivities(),
                    'club' => $this->participantRecord->club?->name ?? 'Unavailable Club',
                    'shirt_size' => $this->participantRecord->formattedShirtSize(),
                    'reference' => $this->participantRecord->reference,
                    'qr_token' => $this->participantRecord->qr_token,
                ],
                'qrPngBinary' => $this->qrPngBinary,
                'qrImageSrc' => 'data:image/png;base64,'.base64_encode($this->qrPngBinary),
                'qrPublicUrl' => URL::signedRoute('registration.qr', ['participant' => $this->participantRecord]),
            ],
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [
            Attachment::fromData(
                fn (): string => $this->qrPngBinary,
                $this->participantRecord->reference.'-qr-code.png',
            )->withMime('image/png'),
        ];
    }
}
