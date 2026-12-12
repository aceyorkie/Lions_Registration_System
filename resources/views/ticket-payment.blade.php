@php
    $payment = config('event.payment');
    $maxUploadMb = $payment['max_upload_mb'] ?? 5;
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#00338D">
    <title>Ticket Payment · {{ config('event.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/lions-logo.png') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/portal.css') }}?v={{ file_exists(public_path('css/portal.css')) ? filemtime(public_path('css/portal.css')) : time() }}">
    <script src="https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.min.js" defer></script>
</head>
<body class="tpay-body" data-payment-ref="{{ $reference }}" data-max-upload-mb="{{ $maxUploadMb }}">
    <header class="tpay-header">
        <div class="tpay-container tpay-header__inner">
            <a href="{{ route('home') }}" class="sidebar__brand">
                <img src="{{ asset('images/lions-logo.png') }}" alt="Lions Clubs International logo" width="40" height="40">
                <div class="sidebar__brand-text">
                    <strong>Lions Club</strong>
                    <span>Ticket Payment</span>
                </div>
            </a>
            <a href="{{ route('home') }}" class="p-btn p-btn--ghost p-btn--sm">
                <x-icon name="arrow-left" :size="15" />
                Event Website
            </a>
        </div>
    </header>

    <main class="tpay-container tpay-main">
        {{-- Not Found / Cancelled State --}}
        <section class="denied-card" id="tpay-not-found" hidden>
            <div class="denied-card__icon">
                <x-icon name="alert-circle" :size="30" />
            </div>
            <span class="p-badge p-badge--red">Link Unavailable</span>
            <h1 style="font-size:22px;">Ticket Assignment Not Found</h1>
            <p id="tpay-not-found-msg">
                We could not locate a ticket assignment for reference <code>{{ $reference }}</code>. Please check the link from your assignment email or contact the Lions Club organizers.
            </p>
            <a href="{{ route('home') }}" class="p-btn p-btn--primary">Back to Event Website</a>
        </section>

        {{-- Valid Assignment View --}}
        <div class="p-stack" id="tpay-content" hidden>
            {{-- Dynamic Status Banner --}}
            <div class="p-banner" id="tpay-status-banner" hidden>
                <div class="p-banner__left">
                    <x-icon name="info" :size="18" />
                    <span id="tpay-status-text"></span>
                </div>
            </div>

            <div class="tpay-grid">
                {{-- Left: Participant Info + Ticket Assignment Summary --}}
                <div class="p-stack">
                    <article class="p-card">
                        <div class="p-card__head">
                            <div>
                                <h1 class="p-card__title" style="font-size:18px;">Participant Information</h1>
                                <p class="p-card__sub">Verify your details before submitting payment</p>
                            </div>
                            <span id="tpay-status-badge"></span>
                        </div>
                        <dl class="detail-list" id="tpay-participant-list"></dl>
                    </article>

                    <article class="p-card">
                        <div class="p-card__head">
                            <div>
                                <h2 class="p-card__title">Ticket Assignment</h2>
                                <p class="p-card__sub">Your assigned Lions Club ticket numbers</p>
                            </div>
                            <span class="p-badge p-badge--blue p-badge--plain" id="tpay-range-pill">000001–000001</span>
                        </div>
                        <dl class="detail-list" id="tpay-ticket-list"></dl>
                    </article>
                </div>

                {{-- Right: Payment Instructions & Upload Proof (or Submitted / Paid state) --}}
                <article class="p-card" id="tpay-payment-card">
                    <div class="p-card__head">
                        <div>
                            <h2 class="p-card__title">Payment Information</h2>
                            <p class="p-card__sub">Complete payment via bank transfer or QR code, then upload your proof of payment</p>
                        </div>
                    </div>

                    {{-- Submitted / Pending Verification State --}}
                    <div id="tpay-submitted-panel" hidden>
                        <div class="tpay-state-box tpay-state-box--blue">
                            <span class="tpay-state-box__icon"><x-icon name="clock" :size="26" /></span>
                            <h3>Payment Submitted · Pending Verification</h3>
                            <p>Thank you! Your proof of payment has been received and is now awaiting manual verification by the Lions Club organizers.</p>
                            <dl class="detail-list" id="tpay-submitted-summary" style="width:100%; margin-top:12px;"></dl>
                        </div>
                    </div>

                    {{-- Paid / Confirmed State --}}
                    <div id="tpay-paid-panel" hidden>
                        <div class="tpay-state-box tpay-state-box--green">
                            <span class="tpay-state-box__icon"><x-icon name="check-circle" :size="26" /></span>
                            <h3>Payment Confirmed!</h3>
                            <p>Your ticket payment has been verified and your digital tickets are ready.</p>
                            <dl class="detail-list" id="tpay-paid-summary" style="width:100%; margin-top:12px;"></dl>
                            <div style="display:flex; gap:10px; flex-wrap:wrap; margin-top:14px;">
                                <a href="{{ $pdfDownloadUrl }}" class="p-btn p-btn--primary" id="tpay-btn-download-pdf">
                                    <x-icon name="download" :size="16" />
                                    Download Digital Tickets (PDF)
                                </a>
                                <button type="button" class="p-btn p-btn--ghost" id="tpay-btn-preview-ticket">
                                    <x-icon name="ticket" :size="16" />
                                    Preview Sample Digital Ticket
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- Active Payment Form (Shown when Unpaid or Rejected) --}}
                    <div id="tpay-form-panel">
                        <div class="p-grid p-grid--2" style="gap:14px; margin-bottom:18px;">
                            <div class="p-card p-card--soft" style="padding:16px;">
                                <h3 style="font-size:13.5px; color:var(--blue-700); margin-bottom:10px;">Bank Transfer (Placeholder)</h3>
                                <dl class="detail-list">
                                    <div class="detail-row"><dt>Account Name</dt><dd>{{ $payment['account_name'] }}</dd></div>
                                    <div class="detail-row"><dt>Bank Name</dt><dd>{{ $payment['bank_name'] }}</dd></div>
                                    <div class="detail-row"><dt>Account No.</dt><dd class="p-table__id">{{ $payment['account_number'] }}</dd></div>
                                </dl>
                            </div>
                            <div class="p-card p-card--soft" style="padding:16px; text-align:center; display:flex; flex-direction:column; align-items:center; gap:8px;">
                                <h3 style="font-size:13.5px; color:var(--blue-700);">Payment QR Code</h3>
                                <img src="{{ asset($payment['qr_image']) }}" alt="Placeholder payment QR code" width="112" height="112" style="border-radius:10px; border:1px solid var(--border); background:#fff; padding:4px;">
                                <span class="p-help">Scan using your banking or e-wallet app</span>
                            </div>
                        </div>

                        <form id="tpay-upload-form" class="p-form" novalidate>
                            <div class="p-form__row">
                                <div class="p-field">
                                    <label for="tpay-method" class="p-label">Payment Method</label>
                                    <select id="tpay-method" name="method" class="p-select">
                                        <option value="Bank Transfer">Bank Transfer</option>
                                        <option value="GCash / E-Wallet">GCash / E-Wallet</option>
                                        <option value="Over-the-Counter">Over-the-Counter</option>
                                    </select>
                                </div>
                                <div class="p-field">
                                    <label for="tpay-ref-no" class="p-label">Transaction Reference No.</label>
                                    <input id="tpay-ref-no" name="reference" type="text" class="p-input" placeholder="e.g. BT-9910482" required>
                                </div>
                            </div>

                            <div class="p-field">
                                <label for="tpay-proof-input" class="p-label">Upload Proof of Payment <span style="color:var(--red);">*</span></label>
                                <input id="tpay-proof-input" type="file" class="p-skip-link" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf">
                                <div class="tpay-dropzone" id="tpay-dropzone" tabindex="0" role="button">
                                    <x-icon name="upload" :size="24" />
                                    <strong>Drag &amp; drop your receipt or click to browse</strong>
                                    <span class="p-help">Accepted: JPG, JPEG, PNG, PDF · Max {{ $maxUploadMb }} MB</span>
                                </div>
                                <div class="tpay-file-preview" id="tpay-file-preview" hidden>
                                    <img id="tpay-file-thumb" src="" alt="Receipt preview" hidden>
                                    <div style="flex:1; min-width:0;">
                                        <strong id="tpay-file-name" style="display:block; color:var(--ink); word-break:break-all;">receipt.png</strong>
                                        <span class="p-help" id="tpay-file-size">0 KB</span>
                                    </div>
                                    <button type="button" class="p-btn p-btn--ghost p-btn--sm" id="tpay-file-remove">Remove</button>
                                </div>
                                <span class="p-field-error" id="tpay-proof-error" hidden></span>
                            </div>

                            <button type="submit" class="p-btn p-btn--accent p-btn--lg p-btn--full" id="tpay-submit-btn">
                                <x-icon name="check-circle" :size="17" />
                                Submit Payment Proof
                            </button>
                            <p class="p-help" style="text-align:center;">
                                Your proof of payment will be stored securely for verification by the Lions Club organizers.
                            </p>
                        </form>
                    </div>
                </article>
            </div>
        </div>
    </main>

    {{-- Sample Digital Ticket Preview Modal for Paid Participant --}}
    <dialog id="tpay-ticket-dialog" class="p-dialog" aria-labelledby="tpay-tkt-title">
        <div class="p-dialog__card">
            <div class="p-dialog__head">
                <div>
                    <h2 id="tpay-tkt-title">Digital Ticket Preview</h2>
                    <p>Official digital copy matching your physical ticket</p>
                </div>
                <button type="button" class="p-icon-btn" aria-label="Close" data-close-dialog>
                    <x-icon name="x" :size="18" />
                </button>
            </div>
            <div id="tpay-ticket-card-wrap"></div>
            <div class="p-dialog__actions">
                <button type="button" class="p-btn p-btn--primary" data-close-dialog>Close</button>
            </div>
        </div>
    </dialog>

    <div class="p-toasts" id="portal-toasts" aria-live="polite"></div>

    @php
        $ticketPaymentConfig = [
            'assignment' => $assignmentPayload,
            'submitUrl' => $submitUrl,
            'pdfDownloadUrl' => $pdfDownloadUrl,
        ];
    @endphp
    <script>
        window.__TICKET_PAYMENT__ = @json($ticketPaymentConfig);
    </script>
    <script src="{{ asset('js/portal-store.js') }}?v={{ file_exists(public_path('js/portal-store.js')) ? filemtime(public_path('js/portal-store.js')) : time() }}"></script>
    <script src="{{ asset('js/ticket-payment.js') }}?v={{ file_exists(public_path('js/ticket-payment.js')) ? filemtime(public_path('js/ticket-payment.js')) : time() }}"></script>
</body>
</html>
