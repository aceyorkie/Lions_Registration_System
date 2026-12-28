@php
    $settings = app(\App\Services\SiteSettingsService::class);
    $eventDetails = $settings->eventDetails();
    $eventName = $eventDetails['name'] ?? config('event.name', 'Lions Club Event');
    $contactEmail = $eventDetails['contactEmail'] ?? config('event.contact.email', 'contact@example.com');

    $usePublicUrls = config('mail.default') === 'brevo';
    $logoPath = public_path('images/lions-logo.png');
    $logoSrc = (! $usePublicUrls && isset($message) && is_file($logoPath))
        ? $message->embed($logoPath)
        : asset('images/lions-logo.png');

    $isMainEvent = $scope === \App\Enums\ReminderScope::MainEvent;
    $badgeLabel = $scope->label().' · '.$reminderType->label();
    $summaryTargetLabel = $isMainEvent ? 'Event' : 'Activity';
    $summaryTargetValue = $isMainEvent ? $eventName : ($activity?->name ?? $participant->formattedActivities());
    $summarySchedule = $isMainEvent ? $eventDetails['displaySchedule'] : ($activity?->displaySchedule() ?? $eventDetails['displaySchedule']);
    $summaryVenue = $isMainEvent ? $eventDetails['venue'] : ($activity?->venue ?? $eventDetails['venue']);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $emailSubject }}</title>
</head>
<body style="margin:0;padding:0;background-color:#f4f7fc;font-family:'Plus Jakarta Sans',-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#3d4866;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#f4f7fc;padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:600px;background-color:#ffffff;border-radius:20px;overflow:hidden;border:1px solid #e6ecf5;">
                    <tr>
                        <td style="background:linear-gradient(135deg,#001f5c 0%,#00338d 65%,#1e63d6 100%);padding:30px 28px;text-align:center;">
                            <img src="{{ $logoSrc }}" alt="Lions Clubs International" width="60" height="60" style="display:block;margin:0 auto 12px;border:0;">
                            <div style="display:inline-block;padding:4px 12px;border-radius:999px;background-color:rgba(255,199,44,0.2);color:#ffd45c;font-size:11px;font-weight:700;letter-spacing:0.06em;text-transform:uppercase;margin-bottom:10px;">
                                {{ $badgeLabel }}
                            </div>
                            <h1 style="margin:0;color:#ffffff;font-size:22px;line-height:1.3;font-weight:800;">
                                {{ $heading }}
                            </h1>
                            <p style="margin:8px 0 0;color:rgba(255,255,255,0.85);font-size:14px;">
                                {{ $eventName }}
                            </p>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:28px;">
                            @foreach ($bodyLines as $line)
                                @if (trim($line) !== '')
                                    <p style="margin:0 0 14px;font-size:14.5px;line-height:1.65;color:#3d4866;">
                                        {{ $line }}
                                    </p>
                                @endif
                            @endforeach

                            @if (! empty($changeNotice))
                                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#fffbeb;border:1px solid #fde68a;border-radius:14px;margin-top:16px;">
                                    <tr>
                                        <td style="padding:14px 18px;font-size:13.5px;color:#78350f;">
                                            <p style="margin:0 0 8px;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:#92400e;">
                                                What Changed
                                            </p>
                                            @if (! empty($changeNotice['previous_schedule']) && $changeNotice['previous_schedule'] !== ($changeNotice['new_schedule'] ?? null))
                                                <p style="margin:0 0 4px;">
                                                    <strong>Schedule:</strong>
                                                    <span style="text-decoration:line-through;opacity:0.75;">{{ $changeNotice['previous_schedule'] }}</span>
                                                    &rarr; <strong>{{ $changeNotice['new_schedule'] }}</strong>
                                                </p>
                                            @endif
                                            @if (! empty($changeNotice['previous_venue']) && $changeNotice['previous_venue'] !== ($changeNotice['new_venue'] ?? null))
                                                <p style="margin:0;">
                                                    <strong>Venue:</strong>
                                                    <span style="text-decoration:line-through;opacity:0.75;">{{ $changeNotice['previous_venue'] }}</span>
                                                    &rarr; <strong>{{ $changeNotice['new_venue'] }}</strong>
                                                </p>
                                            @endif
                                        </td>
                                    </tr>
                                </table>
                            @endif

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#f8fafd;border:1px solid #e6ecf5;border-radius:14px;margin-top:20px;">
                                <tr>
                                    <td style="padding:16px 18px;">
                                        <p style="margin:0 0 10px;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:#00338d;">
                                            Event &amp; Registration Summary
                                        </p>
                                        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="font-size:13.5px;color:#3d4866;">
                                            <tr>
                                                <td style="padding:4px 0;color:#6c7896;width:40%;">Participant</td>
                                                <td style="padding:4px 0;font-weight:600;color:#0f1b3d;">{{ $participant->full_name }}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding:4px 0;color:#6c7896;">Reference</td>
                                                <td style="padding:4px 0;font-weight:600;color:#0f1b3d;">{{ $participant->reference }}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding:4px 0;color:#6c7896;">{{ $summaryTargetLabel }}</td>
                                                <td style="padding:4px 0;font-weight:600;color:#0f1b3d;">{{ $summaryTargetValue }}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding:4px 0;color:#6c7896;">Schedule</td>
                                                <td style="padding:4px 0;font-weight:600;color:#0f1b3d;">{{ $summarySchedule }}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding:4px 0;color:#6c7896;">Venue</td>
                                                <td style="padding:4px 0;font-weight:600;color:#0f1b3d;">{{ $summaryVenue }}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding:4px 0;color:#6c7896;">Payment Status</td>
                                                <td style="padding:4px 0;font-weight:600;color:#0f1b3d;">{{ $participant->payment_status->value }}</td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:18px 28px 24px;border-top:1px solid #e6ecf5;text-align:center;font-size:12px;color:#6c7896;">
                            <p style="margin:0 0 4px;">Need assistance? Contact {{ $contactEmail }}</p>
                            <p style="margin:0;">{{ $eventName }}</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
