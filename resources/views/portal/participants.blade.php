<x-portal.layout :title="$pageTitle" :subtitle="$pageSubtitle" :page="$activeNav" :admin-only="true">
    @push('scripts')
        <script>
            window.__PORTAL_PARTICIPANTS__ = @json($participantsPayload);
        </script>
        <script src="https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.min.js" defer></script>
    @endpush

    <div class="p-stack">
        {{-- Mini Summary Strip --}}
        <section class="p-grid p-grid--4 kpi-grid kpi-grid--4" aria-label="Participant Summary">
            <x-portal.kpi-card label="Total Participants" icon="users" tone="blue" key="part_total" />
            <x-portal.kpi-card label="Approved Payments" icon="check-circle" tone="green" key="part_approved" meta-key="part_qr_meta" />
            <x-portal.kpi-card label="Pending Payments" icon="clock" tone="amber" key="part_pending" meta="Requires manual review" />
            <x-portal.kpi-card label="Email Attention" icon="mail" tone="red" key="part_email_failed" meta="Failed / needs resend" />
        </section>

        {{-- Participants Table Card --}}
        <article class="p-card p-card--flush">
            <div class="p-card__head">
                <div>
                    <h2 class="p-card__title" id="part-table-heading">{{ $pageTitle }}</h2>
                </div>
                <div class="p-card__actions">
                    <button type="button" class="p-btn p-btn--ghost p-btn--sm" id="btn-export-participants">
                        <x-icon name="download" :size="16" />
                        Export CSV
                    </button>
                </div>
            </div>

            {{-- Search & Collapsible Advanced Filter Panel --}}
            <div class="p-toolbar tkt-toolbar-col">
                <div class="tkt-toolbar-row">
                    <div class="tkt-toolbar-left">
                        <div class="p-search" style="flex:1; min-width:220px; max-width:360px;">
                            <x-icon name="search" :size="16" />
                            <input type="search" id="part-search" placeholder="Search name, email, Reg ID, or QR token…">
                        </div>
                        <button type="button" class="p-btn p-btn--ghost p-btn--sm tkt-filter-toggle" id="btn-part-toggle-filters" aria-expanded="false" aria-controls="part-advanced-filters">
                            <x-icon name="sliders" :size="15" />
                            <span>Filters</span>
                            <span class="tkt-filter-badge" id="part-filter-count" hidden>0</span>
                        </button>
                    </div>
                </div>

                <div id="part-advanced-filters" class="tkt-adv-filters" hidden>
                    <div class="tkt-adv-filters__grid">
                        <div class="tkt-adv-filters__field">
                            <label for="part-filter-activity">Activity</label>
                            <select id="part-filter-activity" class="p-select p-select--compact" aria-label="Filter by activity">
                                <option value="">All Activities</option>
                            </select>
                        </div>
                        <div class="tkt-adv-filters__field">
                            <label for="part-filter-club">Club</label>
                            <select id="part-filter-club" class="p-select p-select--compact" aria-label="Filter by club">
                                <option value="">All Clubs</option>
                            </select>
                        </div>
                        <div class="tkt-adv-filters__field">
                            <label for="part-filter-status">Payment Status</label>
                            <select id="part-filter-status" class="p-select p-select--compact" aria-label="Filter by payment status">
                                <option value="">All Payment Status</option>
                                <option value="Pending">Pending</option>
                                <option value="Approved">Approved</option>
                                <option value="Rejected">Rejected</option>
                            </select>
                        </div>
                        <div class="tkt-adv-filters__field">
                            <label for="part-filter-email">Email Status</label>
                            <select id="part-filter-email" class="p-select p-select--compact" aria-label="Filter by email status">
                                <option value="">All Email Status</option>
                                <option value="Pending">Email: Pending</option>
                                <option value="Sent">Email: Sent</option>
                                <option value="Failed">Email: Failed</option>
                            </select>
                        </div>
                        <div class="tkt-adv-filters__field">
                            <label for="part-filter-shirt">Shirt Size</label>
                            <select id="part-filter-shirt" class="p-select p-select--compact" aria-label="Filter by shirt size">
                                <option value="">All Shirt Sizes</option>
                                <option value="male">All Male Fit</option>
                                <option value="female">All Female Fit</option>
                                <option value="XS">XS</option>
                                <option value="S">S</option>
                                <option value="M">M</option>
                                <option value="L">L</option>
                                <option value="XL">XL</option>
                                <option value="2XL">2XL</option>
                                <option value="3XL">3XL</option>
                            </select>
                        </div>
                        <div class="tkt-adv-filters__field">
                            <label for="part-filter-date">Registration Date</label>
                            <input type="date" id="part-filter-date" class="p-input p-input--compact" aria-label="Filter by registration date">
                        </div>
                    </div>
                    <div class="tkt-adv-filters__foot">
                        <button type="button" class="p-btn p-btn--ghost p-btn--sm" id="part-reset-filters">Reset Filters</button>
                    </div>
                </div>
            </div>

            @if ($mode === 'approved')
                {{-- Approved Participants Table --}}
                <div id="part-panel-approved">
                    <div class="p-table-wrap">
                        <table class="p-table">
                            <thead>
                                <tr>
                                    <th>Reg Reference</th>
                                    <th>Full Name</th>
                                    <th>Email Address</th>
                                    <th>Selected Activity</th>
                                    <th>Club</th>
                                    <th>Shirt Size</th>
                                    <th>Registration Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="approved-participants-tbody"></tbody>
                        </table>
                    </div>
                </div>
            @else
                {{-- Payment Verification Table --}}
                <div id="part-panel-verification">
                    <div class="p-table-wrap">
                        <table class="p-table">
                            <thead>
                                <tr>
                                    <th>Reg Reference</th>
                                    <th>Full Name</th>
                                    <th>Email Address</th>
                                    <th>Selected Activity</th>
                                    <th>Club</th>
                                    <th>Shirt Size</th>
                                    <th>Submission Date</th>
                                    <th>Payment Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="verification-participants-tbody"></tbody>
                        </table>
                    </div>
                </div>
            @endif
        </article>
    </div>

    {{-- Participant & Payment Review Modal (Clean Tabbed Layout) --}}
    <dialog id="payment-review-dialog" class="p-dialog p-dialog--lg" aria-labelledby="review-dialog-title">
        <div class="p-dialog__card review-modal">
            <div class="p-dialog__head review-modal__head">
                <div class="review-modal__identity">
                    <h2 id="review-dialog-title">Participant Review</h2>
                    <span class="review-modal__id" id="review-header-id">LC-2026-001</span>
                </div>
                <button type="button" class="p-icon-btn review-modal__close" aria-label="Close" data-close-dialog>
                    <x-icon name="x" :size="18" />
                </button>
            </div>

            {{-- Clean Underline Tab Navigation --}}
            <div class="review-modal__tabs-bar">
                <div class="review-underline-tabs" role="tablist" aria-label="Review sections">
                    <button type="button" class="review-underline-tab is-active" role="tab" aria-selected="true" data-review-tab="overview">Overview</button>
                    <button type="button" class="review-underline-tab" role="tab" aria-selected="false" data-review-tab="proof">Proof of Payment</button>
                    <button type="button" class="review-underline-tab" role="tab" aria-selected="false" data-review-tab="qr">QR &amp; Email</button>
                </div>
                <button type="button" class="p-btn p-btn--ghost p-btn--sm" id="btn-open-proof-viewer">
                    <x-icon name="eye" :size="15" />
                    View Proof of Payment
                </button>
            </div>

            {{-- Tab 1: Overview (Borderless 2-Column Participant & Payment Details) --}}
            <div class="review-panel" data-review-panel="overview">
                <div class="review-cols">
                    <section class="review-col">
                        <h3 class="review-col__title">Participant details</h3>
                        <dl class="detail-list review-detail-list" id="review-participant-info"></dl>
                    </section>

                    <section class="review-col">
                        <h3 class="review-col__title">Payment details</h3>
                        <dl class="detail-list review-detail-list" id="review-payment-info"></dl>
                    </section>
                </div>

                {{-- Compact Proof of Payment Strip --}}
                <div class="proof-strip">
                    <div class="proof-strip__left">
                        <span class="proof-strip__icon"><x-icon name="receipt" :size="18" /></span>
                        <div>
                            <strong class="proof-strip__title" id="review-receipt-file">receipt.png</strong>
                            <span class="p-help" id="review-receipt-meta">Submitted payment proof</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Tab 2: Proof of Payment (Dedicated Spacious Receipt Viewer) --}}
            <div class="review-panel" data-review-panel="proof" hidden>
                <div class="proof-card">
                    <div class="proof-card__bar">
                        <div>
                            <strong style="color:var(--ink); font-size:14px;">Submitted Proof of Payment</strong>
                            <p class="p-help" id="review-proof-sub">Verify the amount, reference number, and payer details before approving.</p>
                        </div>
                        <div style="display:flex; gap:8px; flex-wrap:wrap;">
                            <button type="button" class="p-btn p-btn--ghost p-btn--sm" data-view-proof-trigger>
                                <x-icon name="zoom-in" :size="15" />
                                Full Screen
                            </button>
                            <button type="button" class="p-btn p-btn--ghost p-btn--sm" id="btn-download-proof">
                                <x-icon name="download" :size="15" />
                                Download
                            </button>
                        </div>
                    </div>

                    <button type="button" class="proof-card__stage" data-view-proof-trigger aria-label="Enlarge proof of payment" id="review-proof-stage">
                        <img src="" alt="Uploaded proof of payment receipt" id="review-proof-img">
                        <span class="proof-card__zoom-hint">
                            <x-icon name="zoom-in" :size="14" />
                            Click to enlarge receipt
                        </span>
                    </button>
                    <div class="proof-card__stage" id="review-proof-pdf-stage" hidden style="flex-direction:column; gap:12px; padding:32px; cursor:default;">
                        <x-icon name="file-text" :size="40" />
                        <strong id="review-proof-pdf-name" style="color:var(--ink);">receipt.pdf</strong>
                        <p class="p-help">PDF payment proof uploaded. Open in a new tab or download to inspect.</p>
                        <a href="#" target="_blank" rel="noopener" class="p-btn p-btn--primary p-btn--sm" id="btn-open-proof-pdf">Open PDF Receipt</a>
                    </div>
                </div>
            </div>

            {{-- Tab 3: QR Code & Confirmation Email --}}
            <div class="review-panel" data-review-panel="qr" hidden>
                <div class="qr-confirm-panel" id="review-qr-panel" style="margin-top:0;" hidden>
                    <div class="qr-confirm-panel__code">
                        <div class="qr-box" id="review-qr-box" aria-label="Participant unique QR code"></div>
                        <span class="p-table__id" id="review-qr-token" style="font-size:11.5px;">LCQR-0000-0000-0000</span>
                    </div>

                    <div class="qr-confirm-panel__body">
                        <div class="qr-confirm-panel__head">
                            <div>
                                <h3 style="font-size:15px;">Official Event QR Code &amp; Confirmation Email</h3>
                                <p class="p-help" id="review-qr-meta">Unique non-PII verification token linked to this registration.</p>
                            </div>
                            <div style="display:flex; gap:6px; flex-wrap:wrap;" id="review-qr-badges"></div>
                        </div>

                        <p class="qr-confirm-panel__note" id="review-email-note"></p>

                        <div class="qr-confirm-panel__actions">
                            <button type="button" class="p-btn p-btn--ghost p-btn--sm" id="btn-open-qr-modal">
                                <x-icon name="qr-code" :size="15" />
                                View QR Code
                            </button>
                            <button type="button" class="p-btn p-btn--ghost p-btn--sm" id="btn-preview-email">
                                <x-icon name="mail" :size="15" />
                                Preview Email
                            </button>
                            <button type="button" class="p-btn p-btn--primary p-btn--sm" id="btn-resend-email">
                                <x-icon name="refresh" :size="15" />
                                Resend Confirmation Email
                            </button>
                        </div>
                    </div>
                </div>

                <div class="review-empty-qr" id="review-qr-empty">
                    <span class="scanner-verify-empty__icon">
                        <x-icon name="qr-code" :size="26" />
                    </span>
                    <strong>QR Code Not Generated Yet</strong>
                    <p>Approve this participant's payment below to generate their unique event QR code and prepare the confirmation email.</p>
                </div>
            </div>

            <div class="p-dialog__actions review-modal__foot">
                <span class="p-help" id="review-approval-hint">Review the proof of payment before approving.</span>
                <div style="display:flex; gap:8px; flex-wrap:wrap;">
                    <button type="button" class="p-btn p-btn--ghost" data-payment-action="Pending">Keep Pending</button>
                    <button type="button" class="p-btn p-btn--danger-soft" data-payment-action="Rejected">Reject</button>
                    <button type="button" class="p-btn p-btn--success" id="btn-approve-payment" data-payment-action="Approved">
                        <x-icon name="check-circle" :size="16" />
                        <span data-approve-label>Approve Payment</span>
                    </button>
                </div>
            </div>
        </div>
    </dialog>

    {{-- Full-Size Proof of Payment Lightbox Modal --}}
    <dialog id="proof-viewer-dialog" class="p-dialog p-dialog--lg" aria-labelledby="proof-viewer-title">
        <div class="p-dialog__card">
            <div class="p-dialog__head">
                <div>
                    <h2 id="proof-viewer-title">Proof of Payment</h2>
                    <p id="proof-viewer-sub">Transaction receipt preview</p>
                </div>
                <button type="button" class="p-icon-btn" aria-label="Close" data-close-dialog>
                    <x-icon name="x" :size="18" />
                </button>
            </div>

            <div class="proof-lightbox">
                <img src="" alt="Enlarged proof of payment receipt" id="proof-viewer-img">
            </div>

            <div class="p-dialog__actions" style="justify-content:space-between; align-items:center;">
                <span class="p-help" id="proof-viewer-meta">File: receipt.png</span>
                <div style="display:flex; gap:8px;">
                    <button type="button" class="p-btn p-btn--ghost" id="btn-lightbox-download-proof">
                        <x-icon name="download" :size="15" />
                        Download Receipt
                    </button>
                    <button type="button" class="p-btn p-btn--primary" data-close-dialog>Close</button>
                </div>
            </div>
        </div>
    </dialog>

    {{-- View / Download Participant QR Code Modal --}}
    <dialog id="qr-code-dialog" class="p-dialog" aria-labelledby="qr-modal-title">
        <div class="p-dialog__card">
            <div class="p-dialog__head">
                <div>
                    <h2 id="qr-modal-title">Participant Event QR Code</h2>
                    <p id="qr-modal-sub">Official venue entry and verification code</p>
                </div>
                <button type="button" class="p-icon-btn" aria-label="Close" data-close-dialog>
                    <x-icon name="x" :size="18" />
                </button>
            </div>

            <div class="qr-modal-stage">
                <div class="qr-box qr-box--lg" id="qr-modal-box"></div>
                <strong id="qr-modal-name" style="font-size:16px; color:var(--ink);">Participant</strong>
                <span class="p-table__id" id="qr-modal-token">LCQR-0000-0000-0000</span>
                <p class="p-help" style="max-width:360px;">
                    This QR code encodes only the participant's unique verification token and can be scanned directly in the QR Code Scanner module.
                </p>
            </div>

            <div class="p-dialog__actions">
                <button type="button" class="p-btn p-btn--ghost" data-close-dialog>Close</button>
                <button type="button" class="p-btn p-btn--primary" id="btn-download-qr-png">
                    <x-icon name="download" :size="16" />
                    Download PNG
                </button>
            </div>
        </div>
    </dialog>

    {{-- Confirmation Email Preview Modal (UI Prototype Preview of Laravel Blade Email) --}}
    <dialog id="email-preview-dialog" class="p-dialog p-dialog--lg" aria-labelledby="email-prev-title">
        <div class="p-dialog__card">
            <div class="p-dialog__head">
                <div>
                    <h2 id="email-prev-title">Confirmation Email Preview</h2>
                    <p id="email-prev-meta">Subject: Your Event Registration is Confirmed!</p>
                </div>
                <button type="button" class="p-icon-btn" aria-label="Close" data-close-dialog>
                    <x-icon name="x" :size="18" />
                </button>
            </div>

            <div class="p-banner p-banner--yellow" style="margin-bottom:16px; padding:10px 14px;">
                <div class="p-banner__left">
                    <x-icon name="info" :size="16" />
                    <span style="font-size:12.5px;"><strong>Live Email Template:</strong> Sent via Laravel Mail using <code>resources/views/emails/registration-confirmed.blade.php</code> with the participant's unique QR code attached.</span>
                </div>
            </div>

            <div class="email-preview-shell" id="email-preview-body"></div>

            <div class="p-dialog__actions">
                <button type="button" class="p-btn p-btn--ghost" data-close-dialog>Close Preview</button>
                <button type="button" class="p-btn p-btn--primary" id="btn-email-preview-resend">
                    <x-icon name="refresh" :size="16" />
                    Resend Confirmation Email
                </button>
            </div>
        </div>
    </dialog>

    {{-- Edit Participant Modal --}}
    <dialog id="edit-participant-dialog" class="p-dialog" aria-labelledby="edit-part-title">
        <div class="p-dialog__card">
            <div class="p-dialog__head">
                <div>
                    <h2 id="edit-part-title">Edit Participant Information</h2>
                    <p>Update participant registration details.</p>
                </div>
                <button type="button" class="p-icon-btn" aria-label="Close" data-close-dialog>
                    <x-icon name="x" :size="18" />
                </button>
            </div>
            <form id="edit-participant-form" class="p-form">
                <input type="hidden" name="id">
                <div class="p-field">
                    <label for="edit-part-name" class="p-label">Full Name</label>
                    <input id="edit-part-name" name="fullName" type="text" class="p-input" required>
                </div>
                <div class="p-form__row">
                    <div class="p-field">
                        <label for="edit-part-mobile" class="p-label">Mobile Number</label>
                        <input id="edit-part-mobile" name="mobileNumber" type="tel" class="p-input" placeholder="e.g. 0917 123 4567">
                    </div>
                    <div class="p-field">
                        <label for="edit-part-email" class="p-label">Email Address</label>
                        <input id="edit-part-email" name="email" type="email" class="p-input" required>
                    </div>
                </div>
                <div class="p-field">
                    <label for="edit-part-address" class="p-label">Address</label>
                    <textarea id="edit-part-address" name="address" class="p-textarea" required></textarea>
                </div>
                <div class="p-form__row">
                    <div class="p-field">
                        <label for="edit-part-activity" class="p-label">Selected Activity</label>
                        <select id="edit-part-activity" name="activityId" class="p-select" required></select>
                    </div>
                    <div class="p-field">
                        <label for="edit-part-club" class="p-label">Club</label>
                        <select id="edit-part-club" name="clubId" class="p-select" required></select>
                    </div>
                </div>
                <div class="p-form__row">
                    <div class="p-field">
                        <label for="edit-part-shirt-category" class="p-label">Shirt Fit</label>
                        <select id="edit-part-shirt-category" name="shirtCategory" class="p-select">
                            <option value="">Not specified</option>
                            <option value="male">Male</option>
                            <option value="female">Female</option>
                        </select>
                    </div>
                    <div class="p-field">
                        <label for="edit-part-shirt-size" class="p-label">Shirt Size</label>
                        <select id="edit-part-shirt-size" name="shirtSize" class="p-select">
                            <option value="">Select fit first</option>
                        </select>
                    </div>
                </div>
                <div class="p-dialog__actions">
                    <button type="button" class="p-btn p-btn--ghost" data-close-dialog>Cancel</button>
                    <button type="submit" class="p-btn p-btn--primary">Save Changes</button>
                </div>
            </form>
        </div>
    </dialog>
</x-portal.layout>
