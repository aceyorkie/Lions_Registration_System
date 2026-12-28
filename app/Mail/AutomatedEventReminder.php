<?php

namespace App\Mail;

use App\Enums\ReminderScope;
use App\Enums\ReminderType;
use App\Models\Activity;
use App\Models\Participant;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AutomatedEventReminder extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  list<string>  $bodyLines
     * @param  array{previous_schedule?: ?string, previous_venue?: ?string, new_schedule?: ?string, new_venue?: ?string}|null  $changeNotice
     */
    public function __construct(
        public ReminderScope $scope,
        public ReminderType $reminderType,
        public Participant $participant,
        public string $emailSubject,
        public string $heading,
        public array $bodyLines,
        public ?Activity $activity = null,
        public ?array $changeNotice = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->emailSubject,
        );
    }

    public function content(): Content
    {
        $this->participant->loadMissing(['club', 'activities', 'activity']);

        return new Content(
            view: 'emails.automated-reminder',
            with: [
                'scope' => $this->scope,
                'reminderType' => $this->reminderType,
                'participant' => $this->participant,
                'activity' => $this->activity,
                'emailSubject' => $this->emailSubject,
                'heading' => $this->heading,
                'bodyLines' => $this->bodyLines,
                'changeNotice' => $this->changeNotice,
            ],
        );
    }
}
