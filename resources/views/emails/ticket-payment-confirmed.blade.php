{{--
    Laravel Mail Template: Ticket Payment Confirmation & Digital Ticket Delivery (Phase 7)
    Subject: Your Lions Club Ticket Payment is Confirmed!
    Note: Do NOT embed thousands of individual tickets inside the email body — provide a PDF attachment or secure download link.
--}}
@php
    $eventName = config('event.name', 'Lions Club Event');
    $name = data_get($assignment ?? [], 'participantName', 'Participant');
    $reference = data_get($assignment ?? [], 'id', 'ASN-2026-001');
    $range = data_get($assignment ?? [], 'range', '000001–001000');
    $quantity = data_get($assignment ?? [], 'quantity', 1000);
    $totalAmount = data_get($assignment ?? [], 'totalAmount', '₱100,000');
    $downloadUrl = data_get($assignment ?? [], 'downloadUrl', url('/ticket-payment/sample/pdf'));
    $portalUrl = data_get($assignment ?? [], 'portalUrl');
    $usePublicUrls = config('mail.default') === 'brevo';
    $logoPath = public_path('images/lions-logo.png');
    $logoSrc = (! $usePublicUrls && isset($message) && is_file($logoPath)) ? $message->embed($logoPath) : asset('images/lions-logo.png');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Your Lions Club Ticket Payment is Confirmed!</title>
</head>
<body style="margin:0;padding:24px 12px;background:#f4f7fc;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;color:#3d4866;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;margin:0 auto;background:#ffffff;border-radius:18px;overflow:hidden;border:1px solid #e6ecf5;">
        <tr>
            <td style="background:linear-gradient(135deg,#001f5c,#00338d,#1e63d6);padding:28px;text-align:center;color:#ffffff;">
                <img src="{{ $logoSrc }}" alt="Lions Club" width="54" height="54" style="display:block;margin:0 auto 10px;">
                <h1 style="margin:0;font-size:21px;font-weight:800;">Your Lions Club Ticket Payment is Confirmed!</h1>
                <p style="margin:6px 0 0;font-size:13.5px;color:rgba(255,255,255,0.85);">{{ $eventName }}</p>
            </td>
        </tr>
        <tr>
            <td style="padding:26px;">
                <p style="margin:0 0 12px;font-size:15.5px;font-weight:700;color:#0f1b3d;">Hello {{ $name }},</p>
                <p style="margin:0 0 18px;font-size:14px;line-height:1.6;">Your ticket payment has been verified! Your official digital tickets have been generated and match your assigned physical ticket numbers.</p>
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f8fafd;border:1px solid #e6ecf5;border-radius:12px;margin-bottom:20px;font-size:13.5px;">
                    <tr><td style="padding:10px 16px;color:#6e7894;">Reference Number</td><td align="right" style="padding:10px 16px;font-weight:700;color:#00338d;font-family:monospace;">{{ $reference }}</td></tr>
                    <tr><td style="padding:10px 16px;border-top:1px dashed #e6ecf5;color:#6e7894;">Assigned Ticket Range</td><td align="right" style="padding:10px 16px;border-top:1px dashed #e6ecf5;font-weight:700;color:#0f1b3d;font-family:monospace;">{{ $range }}</td></tr>
                    <tr><td style="padding:10px 16px;border-top:1px dashed #e6ecf5;color:#6e7894;">Total Tickets Purchased</td><td align="right" style="padding:10px 16px;border-top:1px dashed #e6ecf5;font-weight:700;color:#0f1b3d;">{{ number_format((int) $quantity) }}</td></tr>
                    <tr><td style="padding:10px 16px;border-top:1px dashed #e6ecf5;color:#6e7894;">Total Amount Paid</td><td align="right" style="padding:10px 16px;border-top:1px dashed #e6ecf5;font-weight:800;color:#14935a;font-size:16px;">{{ $totalAmount }}</td></tr>
                </table>
                <div style="text-align:center;margin:22px 0;">
                    <a href="{{ $downloadUrl }}" style="display:inline-block;padding:13px 26px;border-radius:999px;background:#00338d;color:#ffffff;font-weight:800;font-size:14.5px;text-decoration:none;">Download Digital Tickets (PDF)</a>
                    @if ($portalUrl)
                        <p style="margin:10px 0 0;font-size:12.5px;color:#6e7894;">
                            Or <a href="{{ $portalUrl }}" style="color:#00338d;font-weight:600;text-decoration:underline;">view your ticket assignment online</a>
                        </p>
                    @endif
                </div>
                <div style="padding:12px 14px;border-radius:12px;background:#fff6d9;border:1px solid #f2da8a;color:#664900;font-size:12.5px;line-height:1.5;">
                    <strong>Important:</strong> Keep your digital tickets accessible. Your digital copy and physical ticket represent the same official ticket entry.
                </div>
            </td>
        </tr>
        <tr>
            <td style="background:#001845;padding:16px;text-align:center;color:rgba(255,255,255,0.7);font-size:12px;">&copy; {{ date('Y') }} Lions Club · {{ $eventName }}</td>
        </tr>
    </table>
</body>
</html>
