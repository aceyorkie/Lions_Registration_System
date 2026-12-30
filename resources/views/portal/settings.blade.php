<x-portal.layout title="Portal Settings" subtitle="Manage users, pricing, event details, banking information, and legal policies" page="settings" :admin-only="true">
    @push('scripts')
        <script>
            window.__PORTAL_SETTINGS__ = @json($settingsPayload);
        </script>
    @endpush

    <div class="settings-layout">
        {{-- Left Vertical Settings Navigation (Desktop) / Collapsible Section Picker (Mobile) --}}
        <div class="settings-nav-wrap" data-settings-nav-wrap>
            <button
                type="button"
                class="settings-nav-trigger"
                aria-expanded="false"
                aria-controls="settings-nav-list"
                data-settings-nav-toggle
            >
                <span class="settings-nav-trigger__left">
                    <span class="settings-nav-trigger__icon" aria-hidden="true">
                        <x-icon name="sliders" :size="16" />
                    </span>
                    <span class="settings-nav-trigger__text">
                        <span class="settings-nav-trigger__kicker">Settings Section</span>
                        <strong class="settings-nav-trigger__current" data-settings-nav-current>Users &amp; Roles</strong>
                    </span>
                </span>
                <x-icon name="chevron-down" :size="18" class="settings-nav-trigger__chevron" />
            </button>

            <nav class="settings-nav" id="settings-nav-list" role="tablist" aria-label="Settings sections" aria-orientation="vertical">
                <button type="button" class="settings-nav__item is-active" role="tab" aria-selected="true" data-settings-tab="users">
                    <span class="settings-nav__label">Users &amp; Roles</span>
                </button>
                <button type="button" class="settings-nav__item" role="tab" aria-selected="false" data-settings-tab="pricing">
                    <span class="settings-nav__label">Pricing</span>
                </button>
                <button type="button" class="settings-nav__item" role="tab" aria-selected="false" data-settings-tab="event">
                    <span class="settings-nav__label">Event Details</span>
                </button>
                <button type="button" class="settings-nav__item" role="tab" aria-selected="false" data-settings-tab="payment">
                    <span class="settings-nav__label">Banking &amp; Payment</span>
                </button>
                <button type="button" class="settings-nav__item" role="tab" aria-selected="false" data-settings-tab="legal">
                    <span class="settings-nav__label">Terms &amp; Privacy</span>
                </button>
            </nav>
        </div>

        {{-- Right Content Area --}}
        <div class="settings-content">

        {{-- ================================================================
             TAB 1: ROLES & USER MANAGEMENT
             ================================================================ --}}
        <div class="p-stack" data-settings-panel="users">
            <article class="p-card p-card--flush">
                <div class="p-card__head">
                    <div>
                        <h2 class="p-card__title">Portal Users &amp; Roles</h2>
                        <p class="p-card__sub">Add, edit, activate, or deactivate Admin, Council, and Scanner accounts</p>
                    </div>
                    <button type="button" class="p-btn p-btn--primary" id="btn-add-user">
                        <x-icon name="plus" :size="16" />
                        Add User
                    </button>
                </div>

                <div class="p-toolbar">
                    <div class="p-filters">
                        <div class="p-search">
                            <x-icon name="search" :size="16" />
                            <input type="search" id="settings-user-search" placeholder="Search name, email, or council…">
                        </div>
                        <select id="settings-user-filter-role" class="p-select p-select--compact" aria-label="Filter by role">
                            <option value="">All Roles</option>
                            <option value="admin">Admin</option>
                            <option value="council">Council Member</option>
                            <option value="scanner">Scanner</option>
                        </select>
                        <select id="settings-user-filter-status" class="p-select p-select--compact" aria-label="Filter by status">
                            <option value="">All Status</option>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>

                <div class="p-table-wrap">
                    <table class="p-table">
                        <thead>
                            <tr>
                                <th>Full Name</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Date Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="settings-users-tbody"></tbody>
                    </table>
                </div>
            </article>

            {{-- Role & Access Matrix --}}
            <article class="p-card p-card--flush">
                <div class="p-card__head">
                    <div>
                        <h2 class="p-card__title">Role &amp; Module Access Matrix</h2>
                        <p class="p-card__sub">Centralized portal permissions enforced for Admin, Council, and Scanner roles</p>
                    </div>
                </div>
                <div class="p-table-wrap">
                    <table class="p-table">
                        <thead>
                            <tr>
                                <th>Module</th>
                                <th>Admin</th>
                                <th>Council</th>
                                <th>Scanner</th>
                                <th>Notes</th>
                            </tr>
                        </thead>
                        <tbody id="settings-matrix-tbody">
                            <tr>
                                <td><span class="p-table__primary">Participants Management</span></td>
                                <td><span class="p-badge p-badge--green">Full Access</span></td>
                                <td><span class="p-badge p-badge--red">No Access</span></td>
                                <td><span class="p-badge p-badge--red">No Access</span></td>
                                <td>Admin-only registration review &amp; manual payment approval</td>
                            </tr>
                            <tr>
                                <td><span class="p-table__primary">QR Code Scanner</span></td>
                                <td><span class="p-badge p-badge--green">Full Access</span></td>
                                <td><span class="p-badge p-badge--red">No Access</span></td>
                                <td><span class="p-badge p-badge--blue">Assigned Check-in Only</span></td>
                                <td>Admin scans Main Venue &amp; all activities; Scanner scans assigned Main Venue or Activity only</td>
                            </tr>
                            <tr>
                                <td><span class="p-table__primary">Activities Management</span></td>
                                <td><span class="p-badge p-badge--green">Full Access</span></td>
                                <td><span class="p-badge p-badge--red">No Access</span></td>
                                <td><span class="p-badge p-badge--red">No Access</span></td>
                                <td>Syncs to public landing page &amp; registration activities</td>
                            </tr>
                            <tr>
                                <td><span class="p-table__primary">Club Management</span></td>
                                <td><span class="p-badge p-badge--green">Add &amp; Manage</span></td>
                                <td><span class="p-badge p-badge--blue">View &amp; Manage</span></td>
                                <td><span class="p-badge p-badge--red">No Access</span></td>
                                <td>Admin registers new clubs; Council views &amp; updates directory</td>
                            </tr>
                            <tr>
                                <td><span class="p-table__primary">Tickets Management</span></td>
                                <td><span class="p-badge p-badge--green">Full Organization Pool</span></td>
                                <td><span class="p-badge p-badge--blue">Own Allocation &amp; Payment</span></td>
                                <td><span class="p-badge p-badge--red">No Access</span></td>
                                <td>Admin allocates ranges &amp; verifies payments; Council views allocation &amp; submits proof</td>
                            </tr>
                            <tr>
                                <td><span class="p-table__primary">Reports &amp; Analytics</span></td>
                                <td><span class="p-badge p-badge--green">Full Access</span></td>
                                <td><span class="p-badge p-badge--red">No Access</span></td>
                                <td><span class="p-badge p-badge--red">No Access</span></td>
                                <td>Admin-only event &amp; financial analytics</td>
                            </tr>
                            <tr>
                                <td><span class="p-table__primary">Portal Settings (CMS)</span></td>
                                <td><span class="p-badge p-badge--green">Full Access</span></td>
                                <td><span class="p-badge p-badge--red">No Access</span></td>
                                <td><span class="p-badge p-badge--red">No Access</span></td>
                                <td>Users, pricing, event details, banking &amp; legal policies</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </article>
        </div>

        {{-- ================================================================
             TAB 2: PRICING MANAGEMENT
             ================================================================ --}}
        <div class="p-stack" data-settings-panel="pricing" hidden>
            <article class="p-card">
                <div class="p-card__head">
                    <div>
                        <h2 class="p-card__title">Pricing Management</h2>
                        <p class="p-card__sub">Update official registration fees and raffle ticket prices</p>
                    </div>
                </div>

                <div class="p-banner" style="margin-bottom:18px;">
                    <div class="p-banner__left">
                        <x-icon name="info" :size="17" />
                        <span>Updated prices automatically apply to new registrations, payment instructions, and new ticket allocations. Existing historical transaction amounts are preserved.</span>
                    </div>
                </div>

                <form id="settings-pricing-form" class="p-form">
                    <div class="p-form__row">
                        <div class="p-field">
                            <label for="set-reg-fee" class="p-label">Registration Fee (₱)</label>
                            <input id="set-reg-fee" name="registration_fee" type="number" min="0" max="1000000" step="0.01" class="p-input" required>
                            <span class="p-help">Displayed in registration Step 3 and saved on new participant registrations.</span>
                        </div>
                        <div class="p-field">
                            <label for="set-reg-fee-note" class="p-label">Registration Fee Label / Note</label>
                            <input id="set-reg-fee-note" name="registration_fee_note" type="text" maxlength="120" class="p-input" placeholder="e.g. Per participant · Inclusive of kit">
                            <span class="p-help">Short badge shown beside the registration fee.</span>
                        </div>
                    </div>

                    <div class="p-form__row">
                        <div class="p-field">
                            <label for="set-ticket-price" class="p-label">Raffle Ticket Price (₱)</label>
                            <input id="set-ticket-price" name="raffle_ticket_price" type="number" min="1" max="1000000" step="0.01" class="p-input" required>
                            <span class="p-help">Default price per ticket when allocating ticket ranges to Councils.</span>
                        </div>
                    </div>

                    <div class="p-dialog__actions" style="justify-content:flex-end; padding-top:8px;">
                        <button type="submit" class="p-btn p-btn--primary">Save Pricing</button>
                    </div>
                </form>
            </article>
        </div>

        {{-- ================================================================
             TAB 3: EVENT DETAILS MANAGEMENT
             ================================================================ --}}
        <div class="settings-event-split" data-settings-panel="event" hidden>
            {{-- Left: Event Details Editor --}}
            <article class="p-card">
                <div class="p-card__head">
                    <div>
                        <h2 class="p-card__title">Event Details Management</h2>
                        <p class="p-card__sub">Changes publish immediately to the public landing page hero, about section, footer, and confirmation emails</p>
                    </div>
                </div>

                <form id="settings-event-form" class="settings-event-form">
                    {{-- Section 1: Event Identity & Hero Banner --}}
                    <section class="settings-section">
                        <div class="settings-section__head">
                            <span class="settings-section__icon"><x-icon name="sparkles" :size="16" /></span>
                            <div>
                                <h3 class="settings-section__title">Event Identity &amp; Hero Banner</h3>
                                <p class="settings-section__sub">Controls the official event title, hero headline, and introduction shown at the top of the landing page.</p>
                            </div>
                        </div>

                        <div class="p-form">
                            <div class="p-field">
                                <label for="set-event-name" class="p-label">Event Name</label>
                                <input id="set-event-name" name="event_name" type="text" maxlength="160" class="p-input" placeholder="e.g. Lions Club Event" required>
                            </div>

                            <div class="p-field">
                                <label for="set-headline-before" class="p-label">District/club — Top Line</label>
                                <input id="set-headline-before" name="event_headline_before" type="text" maxlength="255" class="p-input" required>
                            </div>

                            <div class="p-form__row">
                                <div class="p-field">
                                    <label for="set-headline-highlight" class="p-label">Event Title — Main Highlight</label>
                                    <input id="set-headline-highlight" name="event_headline_highlight" type="text" maxlength="255" class="p-input" required>
                                </div>
                                <div class="p-field">
                                    <label for="set-headline-after" class="p-label">Title/Others — Bottom Line</label>
                                    <input id="set-headline-after" name="event_headline_after" type="text" maxlength="255" class="p-input">
                                </div>
                            </div>

                            <div class="p-field">
                                <label for="set-event-intro" class="p-label">Event Description / Intro</label>
                                <textarea id="set-event-intro" name="event_intro" rows="3" maxlength="1500" class="p-textarea" required></textarea>
                            </div>
                        </div>
                    </section>

                    {{-- Section 2: Schedule & Venue --}}
                    <section class="settings-section">
                        <div class="settings-section__head">
                            <span class="settings-section__icon"><x-icon name="calendar" :size="16" /></span>
                            <div>
                                <h3 class="settings-section__title">Schedule &amp; Venue</h3>
                                <p class="settings-section__sub">Displayed on the landing page event cards, about section, and main venue attendance scanner.</p>
                            </div>
                        </div>

                        <div class="settings-grid-3">
                            <div class="p-field">
                                <label for="set-event-date" class="p-label">Event Date</label>
                                <input id="set-event-date" name="event_date" type="text" maxlength="160" class="p-input" placeholder="e.g. April 25, 2026" required>
                            </div>
                            <div class="p-field">
                                <label for="set-event-time" class="p-label">Event Time</label>
                                <input id="set-event-time" name="event_time" type="text" maxlength="160" class="p-input" placeholder="e.g. 8:00 AM – 5:00 PM" required>
                            </div>
                            <div class="p-field">
                                <label for="set-event-venue" class="p-label">Event Venue</label>
                                <input id="set-event-venue" name="event_venue" type="text" maxlength="255" class="p-input" placeholder="e.g. Grand Convention Hall, Manila" required>
                            </div>
                        </div>
                        <p class="p-muted" style="margin:10px 0 0;font-size:12px;">Automated Main Event reminders use Event Date and Event Time directly. Enter "To be announced" while TBA.</p>
                    </section>

                    {{-- Section 3: Organizer Contact Information --}}
                    <section class="settings-section">
                        <div class="settings-section__head">
                            <span class="settings-section__icon"><x-icon name="mail" :size="16" /></span>
                            <div>
                                <h3 class="settings-section__title">Organizer Contact Information</h3>
                                <p class="settings-section__sub">Shown in the public website footer and participant confirmation emails.</p>
                            </div>
                        </div>

                        <div class="p-form">
                            <div class="p-form__row">
                                <div class="p-field">
                                    <label for="set-contact-email" class="p-label">Contact Email</label>
                                    <input id="set-contact-email" name="contact_email" type="email" maxlength="255" class="p-input" placeholder="e.g. secretariat@lionsclub.org">
                                </div>
                                <div class="p-field">
                                    <label for="set-contact-phone" class="p-label">Contact Phone</label>
                                    <input id="set-contact-phone" name="contact_phone" type="text" maxlength="80" class="p-input" placeholder="e.g. +63 917 000 0000">
                                </div>
                            </div>

                            <div class="p-field">
                                <label for="set-contact-address" class="p-label">Organizer Address</label>
                                <input id="set-contact-address" name="contact_address" type="text" maxlength="255" class="p-input" placeholder="e.g. District 301-E Office, Davao City">
                            </div>
                        </div>
                    </section>

                    <div class="settings-form-footer">
                        <span class="p-help">All updates publish live without requiring manual file edits.</span>
                        <button type="submit" class="p-btn p-btn--primary">Save Event Details</button>
                    </div>
                </form>
            </article>

            {{-- Right: Sticky Live Landing Page Hero Preview --}}
            <aside class="settings-preview-pane" aria-label="Live landing page hero preview">
                <article class="p-card p-card--flush settings-preview-card">
                    <div class="settings-preview-chrome">
                        <div class="settings-preview-chrome__dots" aria-hidden="true">
                            <span></span><span></span><span></span>
                        </div>
                        <span class="settings-preview-chrome__title">Live Hero Preview</span>
                        <a href="{{ route('home') }}" target="_blank" rel="noopener" class="settings-preview-chrome__link">
                            Open Site
                            <x-icon name="arrow-right" :size="12" />
                        </a>
                    </div>

                    <div class="hero-live-preview">
                        <div class="hero-live-preview__glow" aria-hidden="true"></div>
                        <div class="hero-live-preview__grid" aria-hidden="true"></div>
                        <div class="hero-live-preview__watermark" aria-hidden="true">
                            <img src="{{ asset('images/lions-logo.png') }}" alt="">
                        </div>

                        <div class="hero-live-preview__inner">
                            <span class="hero-live-preview__pill">
                                <span class="hero-live-preview__dot" aria-hidden="true"></span>
                                Registration is now open
                            </span>

                            <div class="hero-live-preview__title">
                                <span class="hero-live-preview__sub">
                                    <img src="{{ asset('images/lions-logo.png') }}" alt="" width="24" height="24">
                                    <span id="preview-headline-before">—</span>
                                </span>
                                <span class="hero-live-preview__highlight" id="preview-headline-highlight">—</span>
                                <span class="hero-live-preview__sub2" id="preview-headline-after">—</span>
                            </div>

                            <p class="hero-live-preview__intro" id="preview-event-intro">—</p>

                            <div class="hero-live-preview__actions" aria-hidden="true">
                                <span class="hero-live-preview__btn hero-live-preview__btn--accent">
                                    Register Now
                                    <x-icon name="arrow-right" :size="13" />
                                </span>
                                <span class="hero-live-preview__btn hero-live-preview__btn--ghost">
                                    Learn more
                                </span>
                            </div>

                            <div class="hero-live-preview__stage">
                                <div class="hero-live-preview__arc" aria-hidden="true"></div>
                                <div class="hero-live-preview__emblem">
                                    <img src="{{ asset('images/lions-logo.png') }}" alt="" width="88" height="88">
                                </div>
                                <div class="hero-live-preview__cards">
                                    <div class="hero-live-preview__card">
                                        <span class="hero-live-preview__card-icon hero-live-preview__card-icon--blue">
                                            <x-icon name="calendar" :size="14" />
                                        </span>
                                        <span class="hero-live-preview__card-text">
                                            <span class="hero-live-preview__card-label">Date</span>
                                            <strong class="hero-live-preview__card-val" id="preview-event-date">To be announced</strong>
                                        </span>
                                    </div>
                                    <div class="hero-live-preview__card">
                                        <span class="hero-live-preview__card-icon hero-live-preview__card-icon--yellow">
                                            <x-icon name="map-pin" :size="14" />
                                        </span>
                                        <span class="hero-live-preview__card-text">
                                            <span class="hero-live-preview__card-label">Venue</span>
                                            <strong class="hero-live-preview__card-val" id="preview-event-venue">To be announced</strong>
                                        </span>
                                    </div>
                                    <div class="hero-live-preview__card">
                                        <span class="hero-live-preview__card-icon hero-live-preview__card-icon--blue">
                                            <x-icon name="clock" :size="14" />
                                        </span>
                                        <span class="hero-live-preview__card-text">
                                            <span class="hero-live-preview__card-label">Time</span>
                                            <strong class="hero-live-preview__card-val" id="preview-event-time">To be announced</strong>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </article>
            </aside>
        </div>

        {{-- ================================================================
             TAB 4: BANKING & PAYMENT MANAGEMENT
             ================================================================ --}}
        <div class="p-stack" data-settings-panel="payment" hidden>
            {{-- Payment QR Code Card --}}
            <article class="p-card">
                <div class="p-card__head">
                    <div>
                        <h2 class="p-card__title">Payment QR Code</h2>
                        <p class="p-card__sub">Upload or replace the official payment QR code displayed on registration and ticket payment pages</p>
                    </div>
                </div>

                <div class="settings-qr-layout">
                    <div class="settings-qr-preview">
                        <img id="settings-qr-preview" src="" alt="Current payment QR code">
                    </div>

                    <form id="settings-qr-form" class="p-form settings-qr-form">
                        <div class="p-field">
                            <label for="set-qr-file" class="p-label">Upload New Payment QR Code</label>
                            <input id="set-qr-file" name="qr_image" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" class="p-input" required>
                            <span class="p-help">Accepted formats: JPG, JPEG, PNG, WEBP · Max 5 MB. Replaces the current QR code immediately.</span>
                        </div>
                        <div class="settings-qr-actions">
                            <button type="submit" class="p-btn p-btn--primary">
                                <x-icon name="upload" :size="15" />
                                Upload QR Code
                            </button>
                            <span id="settings-qr-status" class="p-help"></span>
                        </div>
                    </form>
                </div>
            </article>

            {{-- Bank Accounts Card --}}
            <article class="p-card p-card--flush">
                <div class="p-card__head">
                    <div>
                        <h2 class="p-card__title">Bank Accounts</h2>
                        <p class="p-card__sub">Active bank accounts automatically appear in registration Step 3 and Council payment instructions</p>
                    </div>
                    <button type="button" class="p-btn p-btn--primary" id="btn-add-bank-account">
                        <x-icon name="plus" :size="16" />
                        Add Bank Account
                    </button>
                </div>

                <div class="p-table-wrap">
                    <table class="p-table">
                        <thead>
                            <tr>
                                <th>Bank Name</th>
                                <th>Account Name</th>
                                <th>Account Number</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="settings-banks-tbody"></tbody>
                    </table>
                </div>
            </article>
        </div>

        {{-- ================================================================
             TAB 5: PRIVACY POLICY & TERMS AND CONDITIONS
             ================================================================ --}}
        <div class="p-stack" data-settings-panel="legal" hidden>
            <article class="p-card">
                <div class="p-card__head">
                    <div>
                        <h2 class="p-card__title">Privacy Policy &amp; Terms and Conditions</h2>
                        <p class="p-card__sub">Published automatically in Step 1 of the participant registration form and footer dialog</p>
                    </div>
                </div>

                <form id="settings-legal-form" class="p-form">
                    <div class="p-field">
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;margin-bottom:6px;">
                            <label for="set-terms" class="p-label" style="margin:0;">Registration Terms &amp; Conditions</label>
                            <div style="display:flex;align-items:center;gap:6px;">
                                <button type="button" class="p-btn p-btn--ghost p-btn--sm" data-legal-bold="set-terms" title="Make selected text bold (Ctrl/Cmd + B)" style="font-weight:800;min-width:34px;">
                                    B
                                </button>
                                <button type="button" class="p-btn p-btn--ghost p-btn--sm" data-legal-preview-toggle="set-terms" aria-pressed="false">
                                    Preview
                                </button>
                            </div>
                        </div>
                        <textarea id="set-terms" name="registration_terms" rows="8" class="p-textarea" required placeholder="Enter the official Registration Terms &amp; Conditions..."></textarea>
                        <div id="set-terms-preview" class="p-card" style="padding:14px 16px;background:#f8fafd;border:1px solid #e6ecf5;font-size:14px;line-height:1.65;color:#3d4866;" hidden></div>
                        <span class="p-help">Highlight words and click <strong>B</strong> (or press Ctrl/Cmd + B) to make them <strong>bold</strong> using <code>**text**</code>. Use blank lines to separate paragraphs.</span>
                    </div>

                    <div class="p-field">
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;margin-bottom:6px;">
                            <label for="set-privacy" class="p-label" style="margin:0;">Privacy Policy</label>
                            <div style="display:flex;align-items:center;gap:6px;">
                                <button type="button" class="p-btn p-btn--ghost p-btn--sm" data-legal-bold="set-privacy" title="Make selected text bold (Ctrl/Cmd + B)" style="font-weight:800;min-width:34px;">
                                    B
                                </button>
                                <button type="button" class="p-btn p-btn--ghost p-btn--sm" data-legal-preview-toggle="set-privacy" aria-pressed="false">
                                    Preview
                                </button>
                            </div>
                        </div>
                        <textarea id="set-privacy" name="privacy_policy" rows="8" class="p-textarea" required placeholder="Enter the official Privacy Policy..."></textarea>
                        <div id="set-privacy-preview" class="p-card" style="padding:14px 16px;background:#f8fafd;border:1px solid #e6ecf5;font-size:14px;line-height:1.65;color:#3d4866;" hidden></div>
                        <span class="p-help">Describes how participant registration and payment information is collected and stored. Supports <strong>**bold**</strong> formatting.</span>
                    </div>

                    <div class="p-dialog__actions" style="justify-content:flex-end; padding-top:8px;">
                        <button type="submit" class="p-btn p-btn--primary">Publish Legal Policies</button>
                    </div>
                </form>
            </article>
        </div>
        </div>
    </div>

    {{-- ====================================================================
         MODAL 1: Add / Edit Portal User
         ==================================================================== --}}
    <dialog id="settings-user-dialog" class="p-dialog" aria-labelledby="settings-user-dialog-title">
        <div class="p-dialog__card">
            <div class="p-dialog__head">
                <div>
                    <h2 id="settings-user-dialog-title">Add Portal User</h2>
                    <p id="settings-user-dialog-sub">Create a new Admin, Council, or Scanner portal account.</p>
                </div>
                <button type="button" class="p-icon-btn" aria-label="Close" data-close-dialog>
                    <x-icon name="x" :size="18" />
                </button>
            </div>

            <form id="settings-user-form" class="p-form">
                <input type="hidden" name="id">
                <div class="p-field">
                    <label for="su-name" class="p-label">Full Name</label>
                    <input id="su-name" name="name" type="text" class="p-input" placeholder="e.g. Maria Clara Santos" required>
                </div>
                <div class="p-field">
                    <label for="su-email" class="p-label">Email Address</label>
                    <input id="su-email" name="email" type="email" class="p-input" placeholder="e.g. council.d@lionsclub.org" required>
                </div>
                <div class="p-form__row">
                    <div class="p-field">
                        <label for="su-role" class="p-label">Role</label>
                        <select id="su-role" name="role" class="p-select" required>
                            <option value="council">Council Member</option>
                            <option value="scanner">Scanner</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <div class="p-field">
                        <label for="su-status" class="p-label">Account Status</label>
                        <select id="su-status" name="status" class="p-select" required>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="p-field" id="su-activity-field" hidden>
                    <label for="su-activity" class="p-label">Assign Check-in / Activity <span style="color:var(--red);">*</span></label>
                    <select id="su-activity" name="assigned_activity_id" class="p-select">
                        <option value="">Select Main Venue or an activity…</option>
                    </select>
                    <span class="p-help">Assign Main Venue General Check-in or a specific activity. This Scanner account can only scan attendance for this assignment.</span>
                </div>
                <div class="p-field">
                    <label for="su-password" class="p-label">Password <span id="su-password-hint" style="font-weight:500; color:var(--muted);">(min. 8 characters)</span></label>
                    <input id="su-password" name="password" type="password" minlength="8" class="p-input" autocomplete="new-password">
                </div>
                <div class="p-dialog__actions">
                    <button type="button" class="p-btn p-btn--ghost" data-close-dialog>Cancel</button>
                    <button type="submit" class="p-btn p-btn--primary">Save User</button>
                </div>
            </form>
        </div>
    </dialog>

    {{-- ====================================================================
         MODAL 2: Add / Edit Bank Account
         ==================================================================== --}}
    <dialog id="settings-bank-dialog" class="p-dialog" aria-labelledby="settings-bank-dialog-title">
        <div class="p-dialog__card">
            <div class="p-dialog__head">
                <div>
                    <h2 id="settings-bank-dialog-title">Add Bank Account</h2>
                    <p>Bank details shown on registration and ticket payment instructions.</p>
                </div>
                <button type="button" class="p-icon-btn" aria-label="Close" data-close-dialog>
                    <x-icon name="x" :size="18" />
                </button>
            </div>

            <form id="settings-bank-form" class="p-form">
                <input type="hidden" name="id">
                <div class="p-field">
                    <label for="sb-bank-name" class="p-label">Bank Name</label>
                    <input id="sb-bank-name" name="bank_name" type="text" class="p-input" placeholder="e.g. BDO Unibank" required>
                </div>
                <div class="p-field">
                    <label for="sb-account-name" class="p-label">Account Name</label>
                    <input id="sb-account-name" name="account_name" type="text" class="p-input" placeholder="e.g. Lions Club International District 301-E" required>
                </div>
                <div class="p-field">
                    <label for="sb-account-number" class="p-label">Account Number</label>
                    <input id="sb-account-number" name="account_number" type="text" class="p-input" placeholder="e.g. 0012-3456-7890" required>
                </div>
                <label class="p-check">
                    <input type="checkbox" id="sb-is-active" name="is_active" checked>
                    <span>Active (visible on public payment instructions)</span>
                </label>
                <div class="p-dialog__actions">
                    <button type="button" class="p-btn p-btn--ghost" data-close-dialog>Cancel</button>
                    <button type="submit" class="p-btn p-btn--primary">Save Bank Account</button>
                </div>
            </form>
        </div>
    </dialog>

    {{-- ====================================================================
         MODAL 3: Delete Bank Account Confirmation
         ==================================================================== --}}
    <dialog id="settings-bank-delete-dialog" class="p-dialog" aria-labelledby="settings-bank-del-title">
        <div class="p-dialog__card">
            <div class="p-dialog__head">
                <div>
                    <h2 id="settings-bank-del-title">Remove Bank Account</h2>
                    <p>Confirm removal of this bank account from payment instructions.</p>
                </div>
                <button type="button" class="p-icon-btn" aria-label="Close" data-close-dialog>
                    <x-icon name="x" :size="18" />
                </button>
            </div>
            <p id="settings-bank-del-msg" style="font-size:14px; color:var(--body);"></p>
            <div class="p-dialog__actions">
                <button type="button" class="p-btn p-btn--ghost" data-close-dialog>Cancel</button>
                <button type="button" class="p-btn p-btn--danger" id="btn-confirm-delete-bank">Remove Account</button>
            </div>
        </div>
    </dialog>
</x-portal.layout>
