{{--
    Laravel Mail Confirmation Template (Ready for future Mailable integration)
    Subject: Your Event Registration is Confirmed!

    Expected variables when sent via Laravel Mail:
      - $participant (array|object: full_name, email, reference, activity, club, qr_token)
      - $qrImageSrc  (string: CID embedded PNG or data URI)
--}}
@php
    $eventName = config('event.name', 'Lions Club Event');
    $contact = config('event.contact', [
        'email' => 'contact@example.com',
        'phone' => '+00 000 000 0000',
        'address' => 'Placeholder address, City, Country',
    ]);
    $fullName = data_get($participant ?? [], 'full_name', 'Participant Name');
    $email = data_get($participant ?? [], 'email', 'participant@example.com');
    $mobileNumber = data_get($participant ?? [], 'mobile_number');
    $address = data_get($participant ?? [], 'address');
    $activity = data_get($participant ?? [], 'activity', 'Activity A');
    $club = data_get($participant ?? [], 'club', 'Club A');
    $shirtSize = data_get($participant ?? [], 'shirt_size');
    $reference = data_get($participant ?? [], 'reference', 'LC-2026-001');
    $qrToken = data_get($participant ?? [], 'qr_token', 'LCQR-0000-0000-0000');

    $mailMessage = isset($message) && $message instanceof \Illuminate\Mail\Message ? $message : null;
    $logoSrc = \App\Support\EmailMedia::logoSrc($mailMessage);
    $resolvedQrSrc = \App\Support\EmailMedia::qrSrc(
        message: $mailMessage,
        qrPngBinary: $qrPngBinary ?? null,
        qrPublicUrl: $qrPublicUrl ?? null,
        reference: (string) $reference,
        fallbackDataUri: $qrImageSrc ?? null,
    );
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Your Event Registration is Confirmed!</title>
</head>
<body style="margin:0;padding:0;background-color:#f4f7fc;font-family:'Plus Jakarta Sans',-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#3d4866;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#f4f7fc;padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:600px;background-color:#ffffff;border-radius:20px;overflow:hidden;border:1px solid #e6ecf5;">
                    {{-- Header --}}
                    <tr>
                        <td style="background:linear-gradient(135deg,#001f5c 0%,#00338d 65%,#1e63d6 100%);padding:30px 28px;text-align:center;">
                            <img src="{{ $logoSrc }}" alt="Lions Clubs International" width="60" height="60" style="display:block;margin:0 auto 12px;border:0;">
                            <div style="display:inline-block;padding:4px 12px;border-radius:999px;background-color:rgba(255,199,44,0.2);color:#ffd45c;font-size:11px;font-weight:700;letter-spacing:0.06em;text-transform:uppercase;margin-bottom:10px;">
                                Payment Verified
                            </div>
                            <h1 style="margin:0;color:#ffffff;font-size:23px;line-height:1.25;font-weight:800;">
                                Your Event Registration is Confirmed!
                            </h1>
                            <p style="margin:8px 0 0;color:rgba(255,255,255,0.85);font-size:14px;">
                                {{ $eventName }}
                            </p>
                        </td>
                    </tr>

                    {{-- Body --}}
                    <tr>
                        <td style="padding:28px;">
                            <p style="margin:0 0 12px;font-size:16px;color:#0f1b3d;font-weight:700;">
                                Hello {{ $fullName }},
                            </p>
                            <p style="margin:0 0 22px;font-size:14.5px;line-height:1.6;color:#3d4866;">
                                Great news! Your registration payment has been successfully verified by the Lions Club organizers. Your official participant entry QR code is ready below.
                            </p>

                            {{-- Registration Details --}}
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#f8fafd;border:1px solid #e6ecf5;border-radius:14px;margin-bottom:22px;">
                                <tr>
                                    <td style="padding:16px 18px;">
                                        <p style="margin:0 0 12px;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:#00338d;">
                                            Registration Details
                                        </p>
                                        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="font-size:13.5px;">
                                            <tr>
                                                <td style="padding:6px 0;color:#6e7894;">Full Name</td>
                                                <td align="right" style="padding:6px 0;color:#0f1b3d;font-weight:700;">{{ $fullName }}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding:6px 0;border-top:1px dashed #e6ecf5;color:#6e7894;">Email Address</td>
                                                <td align="right" style="padding:6px 0;border-top:1px dashed #e6ecf5;color:#0f1b3d;font-weight:600;">{{ $email }}</td>
                                            </tr>
                                            @if (filled($mobileNumber))
                                                <tr>
                                                    <td style="padding:6px 0;border-top:1px dashed #e6ecf5;color:#6e7894;">Mobile Number</td>
                                                    <td align="right" style="padding:6px 0;border-top:1px dashed #e6ecf5;color:#0f1b3d;font-weight:600;">{{ $mobileNumber }}</td>
                                                </tr>
                                            @endif
                                            @if (filled($address))
                                                <tr>
                                                    <td style="padding:6px 0;border-top:1px dashed #e6ecf5;color:#6e7894;">Address</td>
                                                    <td align="right" style="padding:6px 0;border-top:1px dashed #e6ecf5;color:#0f1b3d;font-weight:600;">{{ $address }}</td>
                                                </tr>
                                            @endif
                                            <tr>
                                                <td style="padding:6px 0;border-top:1px dashed #e6ecf5;color:#6e7894;">Selected Activity</td>
                                                <td align="right" style="padding:6px 0;border-top:1px dashed #e6ecf5;color:#0f1b3d;font-weight:700;">{{ $activity }}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding:6px 0;border-top:1px dashed #e6ecf5;color:#6e7894;">Club</td>
                                                <td align="right" style="padding:6px 0;border-top:1px dashed #e6ecf5;color:#0f1b3d;font-weight:700;">{{ $club }}</td>
                                            </tr>
                                            @if (filled($shirtSize) && $shirtSize !== 'Not specified')
                                                <tr>
                                                    <td style="padding:6px 0;border-top:1px dashed #e6ecf5;color:#6e7894;">Shirt Size</td>
                                                    <td align="right" style="padding:6px 0;border-top:1px dashed #e6ecf5;color:#0f1b3d;font-weight:700;">{{ $shirtSize }}</td>
                                                </tr>
                                            @endif
                                            <tr>
                                                <td style="padding:6px 0;border-top:1px dashed #e6ecf5;color:#6e7894;">Reference Number</td>
                                                <td align="right" style="padding:6px 0;border-top:1px dashed #e6ecf5;color:#00338d;font-weight:800;font-family:monospace;">{{ $reference }}</td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>

                            {{-- Embedded QR Code --}}
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#ffffff;border:2px solid #e6ecf5;border-radius:16px;margin-bottom:22px;text-align:center;">
                                <tr>
                                    <td style="padding:22px 18px;">
                                        <p style="margin:0 0 6px;font-size:14px;font-weight:800;color:#0f1b3d;">
                                            Your Official Event Entry QR Code
                                        </p>
                                        <p style="margin:0 0 16px;font-size:12.5px;color:#6e7894;">
                                            Present this QR code at the event venue for check-in scanning and verification.
                                        </p>
                                        @if (! empty($resolvedQrSrc))
                                            <img src="{{ $resolvedQrSrc }}" alt="Participant Event QR Code" width="196" height="196" style="display:block;margin:0 auto 12px;border:1px solid #e6ecf5;border-radius:12px;padding:8px;background-color:#ffffff;">
                                        @endif
                                        <div style="display:inline-block;padding:6px 14px;border-radius:999px;background-color:#f3f7fe;color:#00338d;font-size:12px;font-weight:700;font-family:monospace;">
                                            Token: {{ $qrToken }}
                                        </div>
                                        <p style="margin:12px 0 0;font-size:12px;color:#6e7894;">
                                            A downloadable PNG copy of this QR code is also attached to this email.
                                        </p>
                                    </td>
                                </tr>
                            </table>

                            {{-- Reminder Box --}}
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#fff6d9;border:1px solid #f2da8a;border-radius:12px;margin-bottom:20px;">
                                <tr>
                                    <td style="padding:14px 16px;font-size:13px;line-height:1.55;color:#664900;">
                                        <strong>Event Day Reminder:</strong> Please keep this QR code accessible on your mobile phone or bring a printed copy to the venue for fast check-in.
                                    </td>
                                </tr>
                            </table>

                            {{-- Organizer Contact --}}
                            <p style="margin:0;font-size:12.5px;line-height:1.6;color:#6e7894;">
                                Questions about your registration? Contact the event organizers:<br>
                                <strong style="color:#0f1b3d;">Email:</strong> {{ $contact['email'] }} &nbsp;·&nbsp;
                                <strong style="color:#0f1b3d;">Phone:</strong> {{ $contact['phone'] }}<br>
                                <strong style="color:#0f1b3d;">Address:</strong> {{ $contact['address'] }}
                            </p>
                        </td>
                    </tr>

                    {{-- Footer --}}
                    <tr>
                        <td style="background-color:#001845;padding:18px 24px;text-align:center;color:rgba(255,255,255,0.7);font-size:12px;">
                            &copy; {{ date('Y') }} Lions Club · {{ $eventName }}
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
