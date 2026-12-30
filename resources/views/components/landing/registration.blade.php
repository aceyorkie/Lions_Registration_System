@props([
    'activities' => collect(),
    'clubs' => collect(),
])

@php
    $steps = [
        ['title' => 'Fill in your details', 'text' => 'Provide your name, email and complete address.'],
        ['title' => 'Choose activities', 'text' => 'Optionally select one or more event activities to join.'],
        ['title' => 'Select your shirt size', 'text' => 'Preview the official Male or Female shirt mockup and pick your size.'],
        ['title' => 'Pay & upload receipt', 'text' => 'Settle the fee via bank transfer or QR code and attach your proof of payment.'],
    ];
    $payment = config('event.payment');
    $shirtsConfig = config('event.shirts', []);
    $shirtCategories = [
        \App\Enums\ShirtCategory::Male->value => [
            'value' => \App\Enums\ShirtCategory::Male->value,
            'label' => $shirtsConfig['male']['label'] ?? 'Male Fit',
            'shortLabel' => \App\Enums\ShirtCategory::Male->label(),
            'fit' => $shirtsConfig['male']['fit'] ?? 'Classic straight cut',
            'mockup' => asset($shirtsConfig['male']['mockup'] ?? 'images/shirt-mockup-male.jpg'),
            'sizes' => \App\Enums\ShirtCategory::Male->sizeSpecs(),
        ],
        \App\Enums\ShirtCategory::Female->value => [
            'value' => \App\Enums\ShirtCategory::Female->value,
            'label' => $shirtsConfig['female']['label'] ?? 'Female Fit',
            'shortLabel' => \App\Enums\ShirtCategory::Female->label(),
            'fit' => $shirtsConfig['female']['fit'] ?? 'Tailored contoured cut',
            'mockup' => asset($shirtsConfig['female']['mockup'] ?? 'images/shirt-mockup-female.jpg'),
            'sizes' => \App\Enums\ShirtCategory::Female->sizeSpecs(),
        ],
    ];
    $maxUploadMb = $payment['max_upload_mb'] ?? 5;
    $activityOptions = $activities->map(fn ($activity): array => [
        'value' => (string) $activity->id,
        'name' => $activity->name,
    ])->values()->all();
    $clubOptions = $clubs->map(fn ($club): array => [
        'value' => (string) $club->id,
        'name' => $club->name,
    ])->values()->all();
    $phLocations = \App\Support\PhilippineLocations::all();
    $regionOptions = array_map(
        fn (string $region): array => ['value' => $region, 'name' => $region],
        array_keys($phLocations),
    );
@endphp

<section class="section section--tinted register" id="register" aria-labelledby="register-title">
    <div class="container register__inner">
        <aside class="register__aside">
            <div class="register__aside-glow" aria-hidden="true"></div>
            <div class="register__aside-head">
                <img src="{{ asset('images/lions-logo.png') }}" alt="Lions Clubs International logo" class="register__logo" width="72" height="72">
                <div class="register__aside-heading">
                    <span class="eyebrow eyebrow--on-dark">Registration</span>
                    <h2 class="register__title" id="register-title">Secure your spot at the <span class="text-accent">{{ config('event.name') }}</span></h2>
                </div>
            </div>
            <p class="register__lead">Complete your details, pay via bank transfer or QR code, and upload your receipt. Fields marked with <span class="text-accent">*</span> are required.</p>

            <button
                type="button"
                class="register__guide-toggle"
                aria-expanded="false"
                aria-controls="register-guide-panel"
                data-register-guide-toggle
            >
                <span class="register__guide-toggle-label">
                    <x-icon name="info" :size="16" />
                    <span>How registration works &amp; payment info</span>
                </span>
                <x-icon name="chevron-down" :size="16" class="register__guide-chevron" />
            </button>

            <div class="register__guide-panel" id="register-guide-panel" data-register-guide-panel>
                <ol class="steps">
                    @foreach ($steps as $step)
                        <li class="steps__item">
                            <span class="steps__number">{{ $loop->iteration }}</span>
                            <div>
                                <p class="steps__title">{{ $step['title'] }}</p>
                                <p class="steps__text">{{ $step['text'] }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>

                <p class="register__note">
                    <x-icon name="shield" :size="16" />
                    Payments are verified manually by the Lions Club organizers before approval.
                </p>
            </div>
        </aside>

        <div class="register__card">
            <div class="register__card-head">
                <h3 class="register__card-title">Participant Registration</h3>
                <p class="register__card-text">Four quick steps: your details, optional activities, shirt size, then payment.</p>
            </div>

            {{-- Step progress indicator --}}
            <ol class="stepper" aria-label="Registration progress" data-stepper>
                <li class="stepper__item is-current" data-stepper-item="1" aria-current="step">
                    <span class="stepper__dot">
                        <span class="stepper__num">1</span>
                        <x-icon name="check" :size="14" class="stepper__check" />
                    </span>
                    <span class="stepper__text">
                        <span class="stepper__kicker">Step 1</span>
                        <span class="stepper__label">Details</span>
                    </span>
                </li>
                <li class="stepper__line" data-stepper-line="1" aria-hidden="true"><span class="stepper__line-fill"></span></li>
                <li class="stepper__item" data-stepper-item="2">
                    <span class="stepper__dot">
                        <span class="stepper__num">2</span>
                        <x-icon name="check" :size="14" class="stepper__check" />
                    </span>
                    <span class="stepper__text">
                        <span class="stepper__kicker">Step 2</span>
                        <span class="stepper__label">Activities</span>
                    </span>
                </li>
                <li class="stepper__line" data-stepper-line="2" aria-hidden="true"><span class="stepper__line-fill"></span></li>
                <li class="stepper__item" data-stepper-item="3">
                    <span class="stepper__dot">
                        <span class="stepper__num">3</span>
                        <x-icon name="check" :size="14" class="stepper__check" />
                    </span>
                    <span class="stepper__text">
                        <span class="stepper__kicker">Step 3</span>
                        <span class="stepper__label">Shirt Size</span>
                    </span>
                </li>
                <li class="stepper__line" data-stepper-line="3" aria-hidden="true"><span class="stepper__line-fill"></span></li>
                <li class="stepper__item" data-stepper-item="4">
                    <span class="stepper__dot">
                        <span class="stepper__num">4</span>
                        <x-icon name="check" :size="14" class="stepper__check" />
                    </span>
                    <span class="stepper__text">
                        <span class="stepper__kicker">Step 4</span>
                        <span class="stepper__label">Payment</span>
                    </span>
                </li>
            </ol>
            <p class="sr-only" aria-live="polite" data-step-announcer>Step 1 of 4: Participant Information</p>

            <form
                class="form"
                id="registration-form"
                method="POST"
                action="{{ route('registration.store') }}"
                enctype="multipart/form-data"
                novalidate
                data-registration-form
                data-max-upload-mb="{{ $maxUploadMb }}"
            >
                @csrf
                {{-- ================= STEP 1: PARTICIPANT DETAILS ================= --}}
                <div class="form-step is-active" data-form-step="1" role="group" aria-labelledby="step1-title">
                <fieldset class="form-section">
                    <legend class="form-section__legend" id="step1-title">
                        <span class="form-section__num">1</span>
                        Participant Information
                    </legend>
                    <p class="form-section__desc">Provide your personal, contact, address, and club details below.</p>

                    <div class="form-section__body">
                        <x-form.input
                            name="full_name"
                            label="Full Name"
                            placeholder="Enter your full name"
                            icon="user"
                            autocomplete="name"
                            minlength="2"
                        />

                        {{-- Contact Information --}}
                        <div class="form__row">
                            <x-form.input
                                name="mobile_number"
                                type="tel"
                                label="Mobile Number"
                                placeholder="e.g. 0917 123 4567"
                                icon="phone"
                                autocomplete="tel"
                                minlength="7"
                                maxlength="25"
                            />

                            <x-form.input
                                name="email"
                                type="email"
                                label="Email Address"
                                placeholder="Enter your email address"
                                icon="mail"
                                autocomplete="email"
                            />
                        </div>

                        {{-- Address Information --}}
                        <div class="form__row">
                            <x-form.select
                                name="region"
                                label="Region"
                                placeholder="Select your region"
                                icon="map-pin"
                                :options="$regionOptions"
                                data-ph-region
                            />

                            <x-form.select
                                name="province"
                                label="Province"
                                placeholder="Select region first"
                                icon="map-pin"
                                :options="[]"
                                data-ph-province
                                disabled
                            />
                        </div>

                        <div class="form__row">
                            <x-form.select
                                name="city"
                                label="City / Municipality"
                                placeholder="Select province first"
                                icon="home"
                                :options="[]"
                                data-ph-city
                                disabled
                            />

                            <x-form.input
                                name="barangay"
                                label="Barangay (Optional)"
                                placeholder="e.g. Brgy. Poblacion"
                                icon="home"
                                :required="false"
                                maxlength="120"
                            />
                        </div>

                        {{-- Club Information --}}
                        <x-form.select
                            name="club"
                            label="Club"
                            placeholder="Select your club"
                            icon="users"
                            :options="$clubOptions"
                        />
                    </div>
                </fieldset>

                {{-- Confirmation --}}
                <fieldset class="form-section form-section--confirm">
                    <legend class="form-section__legend">
                        <span class="form-section__num"><x-icon name="check" :size="12" /></span>
                        Confirmation
                    </legend>

                    <div class="form-section__body">
                        <x-form.checkbox name="terms">
                            I agree to the
                            <button type="button" class="link-button" data-open-dialog="terms-dialog">Registration Terms</button>
                            and
                            <button type="button" class="link-button" data-open-dialog="terms-dialog">Privacy Policy</button>.
                        </x-form.checkbox>
                    </div>
                </fieldset>

                <div class="form-step__actions">
                    <x-button type="button" size="lg" variant="primary" icon="arrow-right" class="form__submit" data-step-next>
                        Continue to Activities
                    </x-button>
                </div>
                </div>

                {{-- ================= STEP 2: SELECTED ACTIVITIES (OPTIONAL) ================= --}}
                <div class="form-step" data-form-step="2" role="group" aria-labelledby="step2-title" hidden>
                <fieldset class="form-section">
                    <legend class="form-section__legend" id="step2-title">
                        <span class="form-section__num">2</span>
                        Selected Activities
                        <span class="field__optional">(Optional)</span>
                    </legend>
                    <p class="form-section__desc">Choose one or more event activities you plan to attend, or skip this step to proceed to shirt size selection.</p>

                    <div class="form-section__body">
                        <div class="field" data-field="activities">
                            @if (count($activityOptions) > 0)
                                <div class="activity-checks" role="group" aria-label="Selected Activities">
                                    @foreach ($activityOptions as $option)
                                        <label class="activity-check">
                                            <input
                                                type="checkbox"
                                                name="activities[]"
                                                value="{{ $option['value'] }}"
                                                class="activity-check__input"
                                                data-activity-checkbox
                                                data-activity-label="{{ $option['name'] }}"
                                            >
                                            <span class="activity-check__box" aria-hidden="true">
                                                <x-icon name="check" :size="13" />
                                            </span>
                                            <span class="activity-check__name">{{ $option['name'] }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            @else
                                <p class="activity-checks__empty">No active activities available right now. You may skip this step and continue to shirt size selection.</p>
                            @endif

                            <p id="activities-error" class="field__error" aria-live="polite"></p>
                        </div>
                    </div>
                </fieldset>

                <div class="form-step__actions form-step__actions--step2">
                    <button type="button" class="btn btn--ghost btn--lg form-step__back" data-step-back>
                        <x-icon name="arrow-left" :size="16" />
                        <span class="btn__label">Back to Details</span>
                    </button>
                    <div class="form-step__actions-right">
                        <button type="button" class="btn btn--ghost btn--lg" data-step-skip>
                            <span class="btn__label">Skip</span>
                        </button>
                        <x-button type="button" size="lg" variant="primary" icon="arrow-right" class="form__submit" data-step-next>
                            Continue to Shirt Size
                        </x-button>
                    </div>
                </div>
                </div>

                {{-- ================= STEP 3: SHIRT SIZE SELECTION ================= --}}
                <div class="form-step" data-form-step="3" role="group" aria-labelledby="step3-title" hidden>
                <fieldset class="form-section" aria-describedby="shirt-section-desc">
                    <legend class="form-section__legend" id="step3-title">
                        <span class="form-section__num">3</span>
                        Event Shirt Selection
                    </legend>
                    <p id="shirt-section-desc" class="form-section__desc">
                        Preview the official event shirt design, choose your fit category (Male or Female), then select your shirt size.
                    </p>

                    <div class="form-section__body">
                        {{-- Shirt Fit Category & Mockups --}}
                        <div class="field" data-field="shirt_category">
                            <span class="field__label" id="shirt-category-label">
                                Select Fit &amp; Preview Design
                                <span class="field__required" aria-hidden="true">*</span>
                                <span class="sr-only">(required)</span>
                            </span>

                            <div class="shirt-mockups" role="radiogroup" aria-labelledby="shirt-category-label">
                                @foreach ($shirtCategories as $catKey => $cat)
                                    <div class="shirt-card" data-shirt-card="{{ $cat['value'] }}">
                                        <label class="shirt-card__select">
                                            <input
                                                type="radio"
                                                name="shirt_category"
                                                value="{{ $cat['value'] }}"
                                                class="shirt-card__radio"
                                                data-shirt-category-input
                                                data-shirt-category-label="{{ $cat['shortLabel'] }}"
                                                required
                                            >
                                            <div class="shirt-card__media">
                                                <img
                                                    src="{{ $cat['mockup'] }}"
                                                    alt="{{ $cat['label'] }} Lions Club official event shirt mockup"
                                                    class="shirt-card__img"
                                                    width="360"
                                                    height="240"
                                                    loading="lazy"
                                                >
                                                <span class="shirt-card__check" aria-hidden="true">
                                                    <x-icon name="check" :size="14" />
                                                </span>
                                            </div>
                                            <div class="shirt-card__info">
                                                <strong class="shirt-card__title">{{ $cat['label'] }}</strong>
                                                <span class="shirt-card__fit">{{ $cat['fit'] }}</span>
                                            </div>
                                        </label>
                                        <button
                                            type="button"
                                            class="shirt-card__zoom"
                                            data-shirt-preview
                                            data-shirt-preview-src="{{ $cat['mockup'] }}"
                                            data-shirt-preview-title="{{ $cat['label'] }} — Official Event Shirt"
                                            data-shirt-preview-sub="{{ $cat['fit'] }}"
                                            aria-label="Enlarge {{ $cat['label'] }} shirt mockup"
                                        >
                                            <x-icon name="zoom-in" :size="13" />
                                            Preview
                                        </button>
                                    </div>
                                @endforeach
                            </div>

                            <p id="shirt_category-error" class="field__error" aria-live="polite"></p>
                        </div>

                        {{-- Category-Locked Size Selection --}}
                        <div class="field" data-field="shirt_size">
                            <div class="shirt-sizes-head">
                                <span class="field__label" id="shirt-size-label">
                                    Select Your Size
                                    <span class="field__required" aria-hidden="true">*</span>
                                    <span class="sr-only">(required)</span>
                                </span>
                                <span class="shirt-sizes-head__hint" data-shirt-size-hint>Choose Male or Female fit above first</span>
                            </div>

                            <div class="shirt-sizes-prompt" data-shirt-size-prompt>
                                <x-icon name="info" :size="16" />
                                <span>Select <strong>Male Fit</strong> or <strong>Female Fit</strong> above to view and pick your size.</span>
                            </div>

                            @foreach ($shirtCategories as $catKey => $cat)
                                <div
                                    class="shirt-sizes"
                                    role="radiogroup"
                                    aria-label="{{ $cat['label'] }} shirt sizes"
                                    data-shirt-size-group="{{ $cat['value'] }}"
                                    hidden
                                >
                                    @foreach ($cat['sizes'] as $spec)
                                        <label class="shirt-size-opt">
                                            <input
                                                type="radio"
                                                name="shirt_size"
                                                value="{{ $spec['size'] }}"
                                                class="shirt-size-opt__input"
                                                data-shirt-size-input="{{ $cat['value'] }}"
                                                disabled
                                            >
                                            <span class="shirt-size-opt__box">
                                                <strong class="shirt-size-opt__code">{{ $spec['size'] }}</strong>
                                                <span class="shirt-size-opt__dims">{{ $spec['chest'] }} &times; {{ $spec['length'] }}</span>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            @endforeach

                            <p id="shirt_size-error" class="field__error" aria-live="polite"></p>
                        </div>
                    </div>
                </fieldset>

                <div class="form-step__actions form-step__actions--split">
                    <button type="button" class="btn btn--ghost btn--lg form-step__back" data-step-back>
                        <x-icon name="arrow-left" :size="16" />
                        <span class="btn__label">Back to Activities</span>
                    </button>
                    <x-button type="button" size="lg" variant="primary" icon="arrow-right" class="form__submit" data-step-next>
                        Continue to Payment
                    </x-button>
                </div>
                </div>

                {{-- ================= STEP 4: PAYMENT ================= --}}
                <div class="form-step" data-form-step="4" role="group" aria-labelledby="step4-title" hidden>
                <fieldset class="form-section" aria-describedby="payment-section-desc">
                    <legend class="form-section__legend" id="step4-title">
                        <span class="form-section__num">4</span>
                        Payment Information
                    </legend>

                    <p id="payment-section-desc" class="form-section__desc">
                        Pay your registration fee using either Bank Transfer or QR Code below, then keep a copy of your receipt.
                    </p>

                    {{-- Registration Fee Banner --}}
                    <div class="pay-fee">
                        <div class="pay-fee__left">
                            <span class="pay-fee__icon" aria-hidden="true">
                                <x-icon name="credit-card" :size="20" />
                            </span>
                            <div>
                                <span class="pay-fee__label">Registration Fee</span>
                                <strong class="pay-fee__amount">{{ $payment['fee'] }}</strong>
                            </div>
                        </div>
                        <span class="pay-tag">{{ $payment['fee_note'] }}</span>
                    </div>

                    {{-- Visually separated Bank Transfer & QR Payment Cards --}}
                    @php
                        $bankAccounts = $payment['bank_accounts'] ?? [[
                            'account_name' => $payment['account_name'] ?? 'Lions Club',
                            'bank_name' => $payment['bank_name'] ?? 'Bank Name',
                            'account_number' => $payment['account_number'] ?? 'XXXX-XXXX-XXXX',
                        ]];
                        $qrImageUrl = $payment['qr_url'] ?? asset($payment['qr_image'] ?? 'images/payment-qr-placeholder.svg');
                    @endphp
                    <div class="pay-grid">
                        <div class="pay-card">
                            <div class="pay-card__head">
                                <span class="pay-card__icon"><x-icon name="building" :size="18" /></span>
                                <div>
                                    <h4 class="pay-card__title">Bank Transfer</h4>
                                    <p class="pay-card__sub">Direct deposit or online transfer</p>
                                </div>
                            </div>

                            @foreach ($bankAccounts as $account)
                                <dl class="pay-details" @if (! $loop->first) style="margin-top:14px; padding-top:14px; border-top:1px solid var(--border, #e2e8f0);" @endif>
                                    <div class="pay-details__row">
                                        <dt>Account Name</dt>
                                        <dd>{{ $account['account_name'] }}</dd>
                                    </div>
                                    <div class="pay-details__row">
                                        <dt>Bank Name</dt>
                                        <dd>{{ $account['bank_name'] }}</dd>
                                    </div>
                                    <div class="pay-details__row">
                                        <dt>Account Number</dt>
                                        <dd class="pay-details__acct">
                                            <span data-account-number>{{ $account['account_number'] }}</span>
                                            <button type="button" class="pay-copy" data-copy-account aria-label="Copy account number">
                                                <x-icon name="copy" :size="14" />
                                                <span data-copy-label>Copy</span>
                                            </button>
                                        </dd>
                                    </div>
                                </dl>
                            @endforeach
                        </div>

                        <div class="pay-card pay-card--qr">
                            <div class="pay-card__head">
                                <span class="pay-card__icon pay-card__icon--accent"><x-icon name="qr-code" :size="18" /></span>
                                <div>
                                    <h4 class="pay-card__title">QR Code Payment</h4>
                                    <p class="pay-card__sub">Bank app or e-wallet</p>
                                </div>
                            </div>

                            <button
                                type="button"
                                class="pay-qr-trigger"
                                data-open-dialog="qr-preview-dialog"
                                aria-label="Enlarge Lions Club payment QR code"
                            >
                                <img
                                    src="{{ $qrImageUrl }}"
                                    alt="Lions Club payment QR code"
                                    class="pay-qr-img"
                                    width="148"
                                    height="148"
                                >
                                <span class="pay-qr-zoom">
                                    <x-icon name="zoom-in" :size="14" />
                                    Enlarge QR Code
                                </span>
                            </button>

                            <p class="pay-qr-note">
                                Scan the QR code using your supported banking or e-wallet application.
                            </p>
                        </div>
                    </div>
                </fieldset>

                {{-- Proof of Payment --}}
                <fieldset class="form-section">
                    <legend class="form-section__legend">
                        <span class="form-section__num"><x-icon name="upload" :size="12" /></span>
                        Proof of Payment
                    </legend>

                    <div class="field" data-field="payment_proof">
                        <label for="payment_proof" class="field__label">
                            Upload Proof of Payment
                            <span class="field__required" aria-hidden="true">*</span>
                            <span class="sr-only">(required)</span>
                        </label>

                        <p class="upload-instruction">
                            After completing your payment, upload a screenshot or copy of your transaction receipt as proof of payment.
                        </p>

                        <input
                            id="payment_proof"
                            name="payment_proof"
                            type="file"
                            class="sr-only"
                            accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf"
                            required
                            aria-describedby="payment_proof-hint payment_proof-error"
                            data-proof-input
                        >

                        {{-- Drag-and-drop Upload Area --}}
                        <div class="upload-zone" tabindex="0" role="button" aria-label="Upload proof of payment" data-upload-zone>
                            <span class="upload-zone__icon" aria-hidden="true">
                                <x-icon name="upload" :size="24" />
                            </span>
                            <p class="upload-zone__title">Drag &amp; drop your receipt here</p>
                            <p class="upload-zone__or">or click below to choose a file from your device</p>
                            <button type="button" class="btn btn--ghost btn--sm upload-zone__browse" data-proof-browse>
                                Browse File
                            </button>
                            <p id="payment_proof-hint" class="upload-zone__meta">
                                Accepted formats: <strong>JPG, JPEG, PNG, PDF</strong> · Max upload size: <strong>{{ $maxUploadMb }} MB</strong>
                            </p>
                        </div>

                        {{-- Selected File Preview Card (Temporary Front-End Preview) --}}
                        <div class="upload-preview" hidden data-upload-preview>
                            <div class="upload-preview__media" data-proof-media>
                                <img src="" alt="Uploaded payment receipt preview" class="upload-preview__img" hidden data-proof-thumb>
                                <span class="upload-preview__pdf" hidden data-proof-pdf>
                                    <x-icon name="file-text" :size="28" />
                                    <span>PDF</span>
                                </span>
                            </div>

                            <div class="upload-preview__info">
                                <div class="upload-preview__head">
                                    <strong class="upload-preview__name" data-proof-name>receipt.png</strong>
                                    <span class="upload-preview__badge">
                                        <x-icon name="check-circle" :size="14" />
                                        Ready to submit
                                    </span>
                                </div>
                                <p class="upload-preview__meta" data-proof-meta>0 KB</p>
                                <p class="upload-preview__note">This receipt will be uploaded securely when you submit your registration.</p>

                                <div class="upload-preview__actions">
                                    <button type="button" class="upload-action" hidden data-proof-view>
                                        <x-icon name="eye" :size="14" />
                                        Preview
                                    </button>
                                    <button type="button" class="upload-action" data-proof-replace>
                                        <x-icon name="upload" :size="14" />
                                        Replace File
                                    </button>
                                    <button type="button" class="upload-action upload-action--danger" data-proof-remove>
                                        <x-icon name="trash" :size="14" />
                                        Remove
                                    </button>
                                </div>
                            </div>
                        </div>

                        <p id="payment_proof-error" class="field__error" aria-live="polite"></p>
                    </div>
                </fieldset>

                <div class="form-step__actions form-step__actions--split">
                    <button type="button" class="btn btn--ghost btn--lg form-step__back" data-step-back>
                        <x-icon name="arrow-left" :size="16" />
                        <span class="btn__label">Back to Shirt Size</span>
                    </button>
                    <x-button type="submit" size="lg" variant="accent" icon="arrow-right" class="form__submit" data-submit-button>
                        Submit Registration
                    </x-button>
                </div>

                <p class="form__footnote">Your information and uploaded receipt will be reviewed manually by Lions Club organizers.</p>
                </div>
            </form>
        </div>
    </div>

    {{-- Enlarge Payment QR Code Modal --}}
    <x-modal id="qr-preview-dialog" title="Lions Club Payment QR Code" class="modal--qr">
        <div class="qr-modal">
            <span class="eyebrow">QR Code Payment</span>
            <h2 class="qr-modal__title" id="qr-preview-dialog-title">Scan to Pay Registration Fee</h2>
            <p class="qr-modal__sub">Scan this QR code using your supported banking or e-wallet application.</p>

            <div class="qr-modal__frame">
                <img
                    src="{{ $payment['qr_url'] ?? asset($payment['qr_image'] ?? 'images/payment-qr-placeholder.svg') }}"
                    alt="Enlarged Lions Club payment QR code"
                    width="260"
                    height="260"
                >
            </div>

            <dl class="summary">
                <div class="summary__row">
                    <dt>Registration Fee</dt>
                    <dd>{{ $payment['fee'] }} <span class="qr-modal__muted">({{ $payment['fee_note'] }})</span></dd>
                </div>
                <div class="summary__row">
                    <dt>Account Name</dt>
                    <dd>{{ $payment['account_name'] }}</dd>
                </div>
            </dl>

            <x-button variant="primary" size="md" class="success__button" data-close-dialog>Close Preview</x-button>
        </div>
    </x-modal>

    {{-- Enlarged Shirt Mockup Modal --}}
    <x-modal id="shirt-preview-dialog" title="Official Event Shirt Preview" class="modal--shirt">
        <div class="qr-modal">
            <span class="eyebrow">Event Shirt</span>
            <h2 class="qr-modal__title" id="shirt-preview-dialog-title" data-shirt-modal-title>Official Event Shirt</h2>
            <p class="qr-modal__sub" data-shirt-modal-sub>Official Lions Club event shirt design</p>
            <div class="shirt-modal__frame">
                <img src="" alt="Enlarged event shirt mockup" data-shirt-modal-img>
            </div>
            <x-button variant="primary" size="md" class="success__button" data-close-dialog>Close Preview</x-button>
        </div>
    </x-modal>

    {{-- Enlarged Uploaded Receipt Image Modal --}}
    <x-modal id="receipt-preview-dialog" title="Payment Receipt Preview" class="modal--qr">
        <div class="qr-modal">
            <h2 class="qr-modal__title" id="receipt-preview-dialog-title">Receipt Preview</h2>
            <p class="qr-modal__sub" data-receipt-modal-name>Selected receipt image</p>
            <div class="receipt-modal__frame">
                <img src="" alt="Full preview of uploaded payment receipt" data-receipt-modal-img>
            </div>
            <x-button variant="primary" size="md" class="success__button" data-close-dialog>Close Preview</x-button>
        </div>
    </x-modal>

    <script>
        window.__PH_LOCATIONS__ = @json($phLocations);
    </script>
</section>
