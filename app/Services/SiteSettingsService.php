<?php

namespace App\Services;

use App\Models\PaymentBankAccount;
use App\Models\SiteSetting;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

class SiteSettingsService
{
    private const string CACHE_KEY = 'lions_site_settings_v1';

    /**
     * Retrieve raw key => value settings stored in the database.
     *
     * @return array<string, string|null>
     */
    public function raw(): array
    {
        try {
            if (! Schema::hasTable('site_settings')) {
                return [];
            }

            /** @var array<string, string|null> $cached */
            $cached = Cache::rememberForever(self::CACHE_KEY, function (): array {
                return SiteSetting::query()
                    ->pluck('value', 'key')
                    ->all();
            });

            return $cached;
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * Save one or more setting keys and clear the cache.
     *
     * @param  array<string, string|int|float|null>  $values
     */
    public function setMany(array $values): void
    {
        foreach ($values as $key => $value) {
            SiteSetting::query()->updateOrCreate(
                ['key' => $key],
                ['value' => $value === null ? null : (string) $value],
            );
        }

        $this->clearCache();
        $this->applyToConfig();
    }

    public function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    public function registrationFee(): float
    {
        $raw = $this->raw();
        if (isset($raw['registration_fee']) && is_numeric($raw['registration_fee'])) {
            return max(0.0, (float) $raw['registration_fee']);
        }

        $fallback = (float) preg_replace('/[^0-9.]/', '', (string) config('event.payment.fee', '1500'));

        return $fallback > 0 ? $fallback : 1500.00;
    }

    public function formattedRegistrationFee(): string
    {
        return '₱'.number_format($this->registrationFee(), 2);
    }

    public function raffleTicketPrice(): float
    {
        $raw = $this->raw();
        if (isset($raw['raffle_ticket_price']) && is_numeric($raw['raffle_ticket_price']) && (float) $raw['raffle_ticket_price'] > 0) {
            return (float) $raw['raffle_ticket_price'];
        }

        return (float) config('event.tickets.default_price', 100.00);
    }

    /**
     * @return array{registrationFee: float, registrationFeeFormatted: string, registrationFeeNote: string, raffleTicketPrice: float}
     */
    public function pricing(): array
    {
        $raw = $this->raw();
        $fee = $this->registrationFee();
        $ticketPrice = $this->raffleTicketPrice();

        return [
            'registrationFee' => $fee,
            'registrationFeeFormatted' => '₱'.number_format($fee, 2),
            'registrationFeeNote' => $this->stringOrDefault($raw, 'registration_fee_note', (string) config('event.payment.fee_note', 'Per participant')),
            'raffleTicketPrice' => $ticketPrice,
        ];
    }

    /**
     * @return array{
     *     name: string,
     *     tagline: string,
     *     headlineBefore: string,
     *     headlineHighlight: string,
     *     headlineAfter: string,
     *     intro: string,
     *     date: string,
     *     venue: string,
     *     time: string,
     *     startsAt: string,
     *     isScheduleTba: bool,
     *     displaySchedule: string,
     *     contactEmail: string,
     *     contactPhone: string,
     *     contactAddress: string
     * }
     */
    public function eventDetails(): array
    {
        $raw = $this->raw();
        $defaults = $this->defaultDetailsMap();
        $date = $this->stringOrDefault($raw, 'event_date', $defaults['Date']);
        $time = $this->stringOrDefault($raw, 'event_time', $defaults['Time']);
        $startsAt = $this->resolveMainEventStartsAt($raw, $date, $time);
        $isTba = $this->isScheduleValueTba($date, $startsAt);

        return [
            'name' => $this->stringOrDefault($raw, 'event_name', (string) config('event.name', 'Lions Club Event')),
            'tagline' => $this->stringOrDefault($raw, 'event_tagline', (string) config('event.tagline', 'Serve together. Make an impact.')),
            'headlineBefore' => $this->stringOrDefault($raw, 'event_headline_before', (string) config('event.headline.before', '')),
            'headlineHighlight' => $this->stringOrDefault($raw, 'event_headline_highlight', (string) config('event.headline.highlight', '')),
            'headlineAfter' => $this->stringOrDefault($raw, 'event_headline_after', (string) config('event.headline.after', '')),
            'intro' => $this->stringOrDefault($raw, 'event_intro', (string) config('event.intro', '')),
            'date' => $date,
            'venue' => $this->stringOrDefault($raw, 'event_venue', $defaults['Venue']),
            'time' => $time,
            'startsAt' => $startsAt?->format('Y-m-d\TH:i') ?? '',
            'isScheduleTba' => $isTba,
            'displaySchedule' => $this->formatMainEventSchedule($date, $time, $startsAt),
            'contactEmail' => $this->stringOrDefault($raw, 'contact_email', (string) config('event.contact.email', 'contact@example.com')),
            'contactPhone' => $this->stringOrDefault($raw, 'contact_phone', (string) config('event.contact.phone', '')),
            'contactAddress' => $this->stringOrDefault($raw, 'contact_address', (string) config('event.contact.address', '')),
        ];
    }

    /**
     * Resolve the Main Event start timestamp from Settings > Event Details.
     * Prefers explicit `event_starts_at`; falls back to parsing `event_date` (+ `event_time`) when not TBA.
     */
    public function mainEventStartsAt(): ?Carbon
    {
        $raw = $this->raw();
        $defaults = $this->defaultDetailsMap();
        $date = trim($this->stringOrDefault($raw, 'event_date', $defaults['Date']));
        $time = trim($this->stringOrDefault($raw, 'event_time', $defaults['Time']));

        return $this->resolveMainEventStartsAt($raw, $date, $time);
    }

    /**
     * @param  array<string, string|null>  $raw
     */
    private function resolveMainEventStartsAt(array $raw, string $date, string $time): ?Carbon
    {
        $explicit = $this->parseDateTime($raw['event_starts_at'] ?? null);
        if ($explicit !== null) {
            return $explicit;
        }

        if ($this->isScheduleValueTba($date, null)) {
            return null;
        }

        $startTimePart = '';
        if ($time !== '' && ! $this->isScheduleValueTba($time, null)) {
            $parts = preg_split('/\s*(?:–|—|-|to)\s*/i', $time);
            $startTimePart = trim((string) ($parts[0] ?? ''));
        }

        if ($startTimePart !== '') {
            $combined = $this->parseDateTime($date.' '.$startTimePart);
            if ($combined !== null) {
                return $combined;
            }
        }

        return $this->parseDateTime($date);
    }

    /**
     * Determine whether the Main Event schedule in Settings > Event Details is still TBA.
     */
    public function isMainEventScheduleTba(): bool
    {
        $details = $this->eventDetails();

        return $details['isScheduleTba'];
    }

    /**
     * Human-readable Main Event schedule label for emails and UI.
     */
    public function mainEventDisplaySchedule(): string
    {
        $details = $this->eventDetails();

        return $details['displaySchedule'];
    }

    private function parseDateTime(mixed $value): ?Carbon
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse(trim($value));
        } catch (Throwable) {
            return null;
        }
    }

    private function isScheduleValueTba(string $label, ?Carbon $startsAt): bool
    {
        if ($startsAt !== null) {
            return false;
        }

        $normalized = trim($label);

        return $normalized === ''
            || preg_match('/^(tba|tbd|to be announced|schedule tba|date tba)$/i', $normalized) === 1;
    }

    private function formatMainEventSchedule(string $date, string $time, ?Carbon $startsAt): string
    {
        $dateTba = $this->isScheduleValueTba($date, null);
        $timeTba = $this->isScheduleValueTba($time, null);

        if (! $dateTba && ! $timeTba) {
            return trim($date).' · '.trim($time);
        }

        if (! $dateTba) {
            return trim($date);
        }

        if ($startsAt !== null) {
            return $startsAt->format('F j, Y · g:i A');
        }

        return 'To be announced';
    }

    /**
     * @return array{registrationTerms: string, privacyPolicy: string, isPublished: bool}
     */
    public function legal(): array
    {
        $raw = $this->raw();
        $defaultTerms = 'The official registration terms will be published here once they are finalised by the event organisers.';
        $defaultPrivacy = 'The official privacy policy describing how participant information is collected, used and stored will be published here.';

        $terms = $this->stringOrDefault($raw, 'registration_terms', $defaultTerms);
        $privacy = $this->stringOrDefault($raw, 'privacy_policy', $defaultPrivacy);
        $isPublished = array_key_exists('registration_terms', $raw) || array_key_exists('privacy_policy', $raw);

        return [
            'registrationTerms' => $terms,
            'privacyPolicy' => $privacy,
            'isPublished' => $isPublished,
        ];
    }

    /**
     * @return list<array{id: int|null, bank_name: string, account_name: string, account_number: string}>
     */
    public function activeBankAccounts(): array
    {
        try {
            if (Schema::hasTable('payment_bank_accounts')) {
                $accounts = PaymentBankAccount::query()
                    ->active()
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->get();

                if ($accounts->isNotEmpty()) {
                    return $accounts->map(fn (PaymentBankAccount $account): array => [
                        'id' => $account->id,
                        'bank_name' => $account->bank_name,
                        'account_name' => $account->account_name,
                        'account_number' => $account->account_number,
                    ])->values()->all();
                }
            }
        } catch (Throwable) {
            // Fall through to config fallback
        }

        return [[
            'id' => null,
            'bank_name' => (string) config('event.payment.bank_name', 'Bank Name'),
            'account_name' => (string) config('event.payment.account_name', 'Lions Club'),
            'account_number' => (string) config('event.payment.account_number', 'XXXX-XXXX-XXXX'),
        ]];
    }

    public function paymentQrPath(): ?string
    {
        $raw = $this->raw();
        $path = trim((string) ($raw['payment_qr_path'] ?? ''));

        if ($path !== '' && Storage::disk('local')->exists($path)) {
            return $path;
        }

        return null;
    }

    public function paymentQrUrl(): string
    {
        $path = $this->paymentQrPath();
        if ($path !== null) {
            $raw = $this->raw();
            $version = $raw['payment_qr_updated_at'] ?? '1';

            return route('payment.qr-image', ['v' => $version]);
        }

        return asset((string) config('event.payment.qr_image', 'images/payment-qr-placeholder.svg'));
    }

    /**
     * Hydrate Laravel's runtime `config('event.*')` with the latest database values
     * so all existing landing pages, emails, controllers, and payment instructions stay in sync.
     */
    public function applyToConfig(): void
    {
        $raw = $this->raw();
        $bankAccounts = $this->activeBankAccounts();
        $primaryBank = $bankAccounts[0];
        $pricing = $this->pricing();
        $legal = $this->legal();
        $details = $this->eventDetails();

        config([
            'event.name' => $details['name'],
            'event.tagline' => $details['tagline'],
            'event.headline' => [
                'before' => $details['headlineBefore'],
                'highlight' => $details['headlineHighlight'],
                'after' => $details['headlineAfter'],
            ],
            'event.intro' => $details['intro'],
            'event.details' => [
                ['icon' => 'calendar', 'label' => 'Date', 'value' => $details['date']],
                ['icon' => 'map-pin', 'label' => 'Venue', 'value' => $details['venue']],
                ['icon' => 'clock', 'label' => 'Time', 'value' => $details['time']],
            ],
            'event.contact' => [
                'email' => $details['contactEmail'],
                'phone' => $details['contactPhone'],
                'address' => $details['contactAddress'],
            ],
            'event.payment.fee' => $pricing['registrationFeeFormatted'],
            'event.payment.fee_numeric' => $pricing['registrationFee'],
            'event.payment.fee_note' => $pricing['registrationFeeNote'],
            'event.payment.account_name' => $primaryBank['account_name'],
            'event.payment.bank_name' => $primaryBank['bank_name'],
            'event.payment.account_number' => $primaryBank['account_number'],
            'event.payment.bank_accounts' => $bankAccounts,
            'event.payment.qr_url' => $this->paymentQrUrl(),
            'event.payment.has_custom_qr' => $this->paymentQrPath() !== null,
            'event.tickets.default_price' => $pricing['raffleTicketPrice'],
            'event.legal' => [
                'registration_terms' => $legal['registrationTerms'],
                'privacy_policy' => $legal['privacyPolicy'],
                'is_published' => $legal['isPublished'],
            ],
        ]);
    }

    /**
     * @param  array<string, string|null>  $raw
     */
    private function stringOrDefault(array $raw, string $key, string $default): string
    {
        if (array_key_exists($key, $raw) && $raw[$key] !== null && trim($raw[$key]) !== '') {
            return trim($raw[$key]);
        }

        return $default;
    }

    /**
     * @return array{Date: string, Venue: string, Time: string}
     */
    private function defaultDetailsMap(): array
    {
        $map = [
            'Date' => 'To be announced',
            'Venue' => 'To be announced',
            'Time' => 'To be announced',
        ];

        foreach ((array) config('event.details', []) as $item) {
            if (is_array($item) && isset($item['label'], $item['value']) && array_key_exists($item['label'], $map)) {
                $map[$item['label']] = (string) $item['value'];
            }
        }

        return $map;
    }
}
