<x-portal.layout title="Tickets Management" subtitle="Manage tickets, assignments, payments, digital tickets, and physical release" page="tickets" :admin-only="false">
    @push('scripts')
        <script>
            window.__PORTAL_TICKETS__ = @json($ticketsPayload);
        </script>
        <script src="https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.min.js" defer></script>
    @endpush

    <div class="p-stack">
        {{-- Admin Summary KPI Cards (6 Balanced Cards) --}}
        <section class="tkt-kpi-grid tkt-kpi-grid--6" data-role="admin" aria-label="Admin Ticket Summary">
            <x-portal.kpi-card label="Total Tickets" icon="ticket" tone="blue" key="adm_tkt_total" meta="000001–030000" />
            <x-portal.kpi-card label="Available Tickets" icon="sparkles" tone="blue" key="adm_tkt_available" meta="Unallocated pool" />
            <x-portal.kpi-card label="Assigned Tickets" icon="users" tone="blue" key="adm_tkt_assigned" meta="To individuals" />
            <x-portal.kpi-card label="Unpaid Tickets" icon="clock" tone="amber" key="adm_tkt_unpaid" meta="Pending payment" />
            <x-portal.kpi-card label="Paid Tickets" icon="check-circle" tone="green" key="adm_tkt_paid" meta="Confirmed entries" />
            <x-portal.kpi-card label="Physical Released" icon="award" tone="green" key="adm_tkt_released" meta="Handed over" />
        </section>

        {{-- Council Summary KPI Cards (6 Balanced Cards — Scoped to Own Allocation Only) --}}
        <section class="tkt-kpi-grid tkt-kpi-grid--6" data-role="council" aria-label="Council Ticket Summary">
            <x-portal.kpi-card label="Total Allocated Tickets" icon="ticket" tone="blue" key="ccl_tkt_total" meta-key="ccl_tkt_range_meta" />
            <x-portal.kpi-card label="Available Tickets" icon="sparkles" tone="blue" key="ccl_tkt_available" meta="Ready to assign" />
            <x-portal.kpi-card label="Assigned Tickets" icon="users" tone="yellow" key="ccl_tkt_assigned" meta="To individuals" />
            <x-portal.kpi-card label="Unpaid Tickets" icon="clock" tone="amber" key="ccl_tkt_unpaid" meta="Awaiting payment" />
            <x-portal.kpi-card label="Paid Tickets" icon="check-circle" tone="green" key="ccl_tkt_paid" meta="Confirmed entries" />
            <x-portal.kpi-card label="Physical Released" icon="award" tone="green" key="ccl_tkt_released" meta="Handed over" />
        </section>

        {{-- Main Management Workspace with Section Dropdown & Primary Actions --}}
        <article class="p-card p-card--flush">
            <div class="p-card__head tkt-workspace-head">
                <div>
                    <h2 class="p-card__title" id="tkt-workspace-title">Assignments</h2>
                    <p class="p-card__sub" id="tkt-workspace-sub">View and manage individual ticket assignments</p>
                </div>
                <div class="tkt-workspace-controls">
                    <div class="tkt-section-picker">
                        <select id="ticket-section-select" class="p-select p-select--compact" aria-label="Ticket Management Section">
                            <option value="assignments" selected>Assignments</option>
                            <option value="councils" data-role="admin">Council Allocations</option>
                            <option value="payments">Payment Verification</option>
                            <option value="physical">Physical Distribution</option>
                            <option value="history">History</option>
                        </select>
                    </div>
                </div>
            </div>

            {{-- Shared Section Toolbar: Search + Collapsible Advanced Filters + Primary Actions --}}
            <div class="p-toolbar tkt-toolbar-col">
                <div class="tkt-toolbar-row">
                    <div class="tkt-toolbar-left">
                        <div class="p-search" style="flex:1; min-width:220px; max-width:340px;">
                            <x-icon name="search" :size="16" />
                            <input type="search" id="tkt-search" placeholder="Search participant, ref, or ticket #…">
                        </div>
                        <button type="button" class="p-btn p-btn--ghost p-btn--sm tkt-filter-toggle" id="btn-tkt-toggle-filters" aria-expanded="false" aria-controls="tkt-advanced-filters">
                            <x-icon name="sliders" :size="15" />
                            <span>Filters</span>
                            <span class="tkt-filter-badge" id="tkt-filter-count" hidden>0</span>
                        </button>
                    </div>
                    <div class="tkt-action-group">
                        <button type="button" class="p-btn p-btn--ghost p-btn--sm" id="btn-open-allocate-council" data-role="admin">
                            <x-icon name="layers" :size="15" />
                            Allocate to Council
                        </button>
                        <button type="button" class="p-btn p-btn--primary p-btn--sm" id="btn-open-assign-individual">
                            <x-icon name="plus" :size="16" />
                            Assign to Individual
                        </button>
                    </div>
                </div>

                <div id="tkt-advanced-filters" class="tkt-adv-filters" hidden>
                    <div class="tkt-adv-filters__grid">
                        <div class="tkt-adv-filters__field">
                            <label for="tkt-filter-payment">Payment Status</label>
                            <select id="tkt-filter-payment" class="p-select p-select--compact" aria-label="Filter by payment status">
                                <option value="">All Payments</option>
                                <option value="Unpaid">Unpaid</option>
                                <option value="Payment Submitted">Payment Submitted</option>
                                <option value="Paid">Paid</option>
                                <option value="Rejected">Rejected</option>
                            </select>
                        </div>
                        <div class="tkt-adv-filters__field">
                            <label for="tkt-filter-physical">Physical Distribution</label>
                            <select id="tkt-filter-physical" class="p-select p-select--compact" aria-label="Filter by physical distribution">
                                <option value="">All Physical</option>
                                <option value="Not Yet Released">Not Yet Released</option>
                                <option value="Partially Released">Partially Released</option>
                                <option value="Released">Released</option>
                            </select>
                        </div>
                        <div class="tkt-adv-filters__field" data-role="admin">
                            <label for="tkt-filter-council">Council</label>
                            <select id="tkt-filter-council" class="p-select p-select--compact" aria-label="Filter by council">
                                <option value="">All Councils</option>
                                <option value="direct">Direct Admin</option>
                                <option value="District Council A">District Council A</option>
                                <option value="District Council B">District Council B</option>
                                <option value="District Council C">District Council C</option>
                            </select>
                        </div>
                        <div class="tkt-adv-filters__field">
                            <label for="tkt-filter-assigned-by">Assigned By</label>
                            <select id="tkt-filter-assigned-by" class="p-select p-select--compact" aria-label="Filter by assigned by">
                                <option value="">All Assigners</option>
                                <option value="admin">Admin</option>
                                <option value="council">Council</option>
                            </select>
                        </div>
                        <div class="tkt-adv-filters__field">
                            <label for="tkt-filter-date">Date</label>
                            <input type="date" id="tkt-filter-date" class="p-input p-input--compact" aria-label="Filter by date">
                        </div>
                    </div>
                    <div class="tkt-adv-filters__foot">
                        <button type="button" class="p-btn p-btn--ghost p-btn--sm" id="tkt-reset-filters">Reset Filters</button>
                    </div>
                </div>
            </div>

            {{-- SECTION 1: Individual Ticket Assignments (7 Focused Columns + Pagination) --}}
            <div id="ticket-panel-assignments">

                <div class="p-table-wrap">
                    <table class="p-table">
                        <thead>
                            <tr>
                                <th>Participant</th>
                                <th>Assignment Reference</th>
                                <th>Ticket Range</th>
                                <th>Quantity</th>
                                <th>Total Amount</th>
                                <th>Payment Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="tickets-tbody"></tbody>
                    </table>
                </div>
            </div>

            {{-- SECTION 2: Council Allocations (Admin Only) --}}
            <div id="ticket-panel-councils" hidden data-role="admin">
                <div class="p-table-wrap">
                    <table class="p-table">
                        <thead>
                            <tr>
                                <th>Allocation ID</th>
                                <th>Council</th>
                                <th>Ticket Range</th>
                                <th>Allocated Qty</th>
                                <th>Assigned Qty</th>
                                <th>Available Qty</th>
                                <th>Payment Approval</th>
                                <th>Allocated Date</th>
                            </tr>
                        </thead>
                        <tbody id="tickets-councils-tbody"></tbody>
                    </table>
                </div>
            </div>

            {{-- SECTION 3: Payment Verification --}}
            <div id="ticket-panel-payments" hidden>
                <div class="p-table-wrap">
                    <table class="p-table">
                        <thead>
                            <tr>
                                <th>Participant</th>
                                <th>Assignment Ref</th>
                                <th>Ticket Range</th>
                                <th>Qty</th>
                                <th>Total Amount</th>
                                <th>Date Submitted</th>
                                <th>Payment Status</th>
                                <th>Proof &amp; Actions</th>
                            </tr>
                        </thead>
                        <tbody id="tickets-payments-tbody"></tbody>
                    </table>
                </div>
            </div>

            {{-- SECTION 4: Physical Ticket Distribution Tracking --}}
            <div id="ticket-panel-physical" hidden>
                <div class="p-table-wrap">
                    <table class="p-table">
                        <thead>
                            <tr>
                                <th>Participant</th>
                                <th>Ticket Range</th>
                                <th>Released / Paid</th>
                                <th>Payment Status</th>
                                <th>Physical Status</th>
                                <th>Last Release</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody id="tickets-physical-tbody"></tbody>
                    </table>
                </div>
            </div>

            {{-- SECTION 5: Complete Assignment & Distribution History --}}
            <div id="ticket-panel-history" hidden>
                <div class="p-table-wrap">
                    <table class="p-table">
                        <thead>
                            <tr>
                                <th>Date &amp; Time</th>
                                <th>Action</th>
                                <th>Target &amp; Range</th>
                                <th>Quantity</th>
                                <th>Performed By</th>
                                <th>Notes</th>
                            </tr>
                        </thead>
                        <tbody id="tickets-history-tbody"></tbody>
                    </table>
                </div>
            </div>
        </article>
    </div>

    {{-- ====================================================================
         MODAL 1: Allocate Ticket Range to Council (Admin Only)
         ==================================================================== --}}
    <dialog id="allocate-council-dialog" class="p-dialog" aria-labelledby="alloc-ccl-title">
        <div class="p-dialog__card">
            <div class="p-dialog__head">
                <div>
                    <h2 id="alloc-ccl-title">Allocate Ticket Range to Council</h2>
                    <p>Assign a non-overlapping ticket number range within 000001–030000.</p>
                </div>
                <button type="button" class="p-icon-btn" aria-label="Close" data-close-dialog><x-icon name="x" :size="18" /></button>
            </div>
            <form id="allocate-council-form" class="p-form">
                <div class="p-field">
                    <label for="ccl-name" class="p-label">Council Name</label>
                    <input id="ccl-name" name="council" type="text" class="p-input" placeholder="e.g. District Council D" required>
                </div>
                <div class="p-form__row">
                    <div class="p-field">
                        <label for="ccl-start" class="p-label">Starting Ticket Number</label>
                        <input id="ccl-start" name="startNumber" type="number" min="1" max="30000" class="p-input" placeholder="e.g. 17001" required>
                    </div>
                    <div class="p-field">
                        <label for="ccl-end" class="p-label">Ending Ticket Number</label>
                        <input id="ccl-end" name="endNumber" type="number" min="1" max="30000" class="p-input" placeholder="e.g. 20000" required>
                    </div>
                </div>
                <div class="p-banner" style="padding:10px 14px;">
                    <span style="font-size:13px;">Calculated Quantity: <strong id="ccl-calc-qty">0</strong> tickets (<span id="ccl-calc-range">—</span>)</span>
                </div>
                <label class="p-check">
                    <input type="checkbox" name="canApprovePayments" checked>
                    <span>Grant this Council permission to approve/reject ticket payments within its range</span>
                </label>
                <div class="p-field">
                    <label for="ccl-notes" class="p-label">Allocation Notes</label>
                    <input id="ccl-notes" name="notes" type="text" class="p-input" placeholder="Optional allocation note">
                </div>
                <span class="p-field-error" id="ccl-error" hidden></span>
                <div class="p-dialog__actions">
                    <button type="button" class="p-btn p-btn--ghost" data-close-dialog>Cancel</button>
                    <button type="submit" class="p-btn p-btn--primary">Save Council Allocation</button>
                </div>
            </form>
        </div>
    </dialog>

    {{-- ====================================================================
         MODAL 2: Individual Ticket Assignment (3-Step: Inputs → Confirm → Link)
         ==================================================================== --}}
    <dialog id="assign-individual-dialog" class="p-dialog" aria-labelledby="assign-ind-title">
        <div class="p-dialog__card">
            <div class="p-dialog__head">
                <div>
                    <h2 id="assign-ind-title">Assign Tickets to Individual</h2>
                    <p id="assign-ind-sub">The participant personally owns and pays for the assigned ticket range.</p>
                </div>
                <button type="button" class="p-icon-btn" aria-label="Close" data-close-dialog><x-icon name="x" :size="18" /></button>
            </div>

            <form id="assign-individual-form" class="p-form">
                {{-- Step 1: Form Inputs --}}
                <div id="ind-step-1" class="p-form">
                    <div class="p-banner" style="padding:10px 14px;">
                        <span style="font-size:12.5px;" id="ind-range-hint">Permitted range: 000001–030000</span>
                    </div>

                    <div class="p-field">
                        <label for="ind-name" class="p-label">Participant's Full Name <span style="color:var(--red);">*</span></label>
                        <input id="ind-name" name="participantName" type="text" class="p-input" placeholder="e.g. Ace Mendoza" required>
                    </div>
                    <div class="p-form__row">
                        <div class="p-field">
                            <label for="ind-email" class="p-label">Email Address <span style="color:var(--red);">*</span></label>
                            <input id="ind-email" name="email" type="email" class="p-input" placeholder="participant@example.com" required>
                        </div>
                        <div class="p-field">
                            <label for="ind-contact" class="p-label">Contact Number <span class="p-help">(optional)</span></label>
                            <input id="ind-contact" name="contactNumber" type="text" class="p-input" placeholder="+63 9XX XXX XXXX">
                        </div>
                    </div>

                    <div class="p-form__row">
                        <div class="p-field">
                            <label for="ind-start" class="p-label">Starting Ticket Number <span style="color:var(--red);">*</span></label>
                            <input id="ind-start" name="startNumber" type="number" min="1" max="30000" class="p-input" required>
                        </div>
                        <div class="p-field">
                            <label for="ind-end" class="p-label">Ending Ticket Number <span style="color:var(--red);">*</span></label>
                            <input id="ind-end" name="endNumber" type="number" min="1" max="30000" class="p-input" required>
                        </div>
                    </div>

                    <div class="p-form__row">
                        <div class="p-field">
                            <label for="ind-price" class="p-label">Price Per Ticket (Placeholder)</label>
                            <input id="ind-price" name="pricePerTicket" type="number" min="1" step="1" value="100" class="p-input" required>
                        </div>
                        <div class="p-field">
                            <label class="p-label">Calculated Summary</label>
                            <div class="tkt-calc-pill">
                                <strong id="ind-calc-qty">0 tickets</strong>
                                <span id="ind-calc-total">₱0</span>
                            </div>
                        </div>
                    </div>

                    <span class="p-field-error" id="ind-error" hidden></span>

                    <div class="p-dialog__actions">
                        <button type="button" class="p-btn p-btn--ghost" data-close-dialog>Cancel</button>
                        <button type="button" class="p-btn p-btn--primary" id="btn-ind-review">
                            Review Assignment
                            <x-icon name="arrow-right" :size="15" />
                        </button>
                    </div>
                </div>

                {{-- Step 2: Explicit Confirmation --}}
                <div id="ind-step-2" class="p-form" hidden>
                    <div class="p-confirm-box">
                        <strong style="color:var(--blue-900); font-size:15px;">Confirm Individual Ticket Assignment</strong>
                        <p class="p-help" style="color:var(--blue-800);">These ticket numbers will be reserved exclusively for this participant and removed from available inventory.</p>
                        <dl class="detail-list" id="ind-confirm-list"></dl>
                    </div>
                    <div class="p-dialog__actions">
                        <button type="button" class="p-btn p-btn--ghost" id="btn-ind-back">
                            <x-icon name="arrow-left" :size="15" />
                            Back &amp; Edit
                        </button>
                        <button type="submit" class="p-btn p-btn--accent">
                            <x-icon name="check-circle" :size="16" />
                            Confirm &amp; Generate Payment Link
                        </button>
                    </div>
                </div>

                {{-- Step 3: Post-Save Confirmation & Unique Payment Link --}}
                <div id="ind-step-3" class="p-form" hidden>
                    <div class="tpay-state-box tpay-state-box--green">
                        <span class="tpay-state-box__icon"><x-icon name="check-circle" :size="24" /></span>
                        <h3>Tickets Assigned &amp; Payment Link Ready</h3>
                        <p>Share or preview the payment link email below. No account is required for the participant to submit payment proof.</p>
                        <dl class="detail-list" id="ind-done-list" style="width:100%; margin-top:8px;"></dl>
                        <div class="tkt-link-box" style="width:100%; margin-top:10px;">
                            <code id="ind-done-url">/ticket-payment/...</code>
                            <button type="button" class="p-btn p-btn--ghost p-btn--sm" id="btn-ind-copy-link">Copy Link</button>
                            <a href="#" target="_blank" class="p-btn p-btn--primary p-btn--sm" id="btn-ind-open-link">Open Page</a>
                        </div>
                    </div>
                    <div class="p-dialog__actions">
                        <button type="button" class="p-btn p-btn--ghost" id="btn-ind-preview-email">
                            <x-icon name="mail" :size="15" />
                            Preview Payment Link Email
                        </button>
                        <button type="button" class="p-btn p-btn--primary" data-close-dialog>Done</button>
                    </div>
                </div>
            </form>
        </div>
    </dialog>

    {{-- ====================================================================
         MODAL 3: Assignment Details (Clean Tabbed Layout matching Participant Review)
         ==================================================================== --}}
    <dialog id="assignment-detail-dialog" class="p-dialog p-dialog--lg" aria-labelledby="asndet-title">
        <div class="p-dialog__card review-modal">
            <div class="p-dialog__head review-modal__head">
                <div class="review-modal__identity">
                    <h2 id="asndet-title">Assignment Details</h2>
                    <span class="review-modal__id" id="asndet-id">ASN-2026-001</span>
                </div>
                <button type="button" class="p-icon-btn review-modal__close" aria-label="Close" data-close-dialog>
                    <x-icon name="x" :size="18" />
                </button>
            </div>

            {{-- Clean Underline Tab Navigation --}}
            <div class="review-modal__tabs-bar">
                <div class="review-underline-tabs" role="tablist" aria-label="Assignment detail sections">
                    <button type="button" class="review-underline-tab is-active" role="tab" aria-selected="true" data-asndet-tab="overview">Overview</button>
                    <button type="button" class="review-underline-tab" role="tab" aria-selected="false" data-asndet-tab="physical">Physical Distribution</button>
                    <button type="button" class="review-underline-tab" role="tab" aria-selected="false" data-asndet-tab="proof">Proof of Payment</button>
                </div>
            </div>

            {{-- Tab 1: Overview (Borderless 2-Column Participant & Payment Details) --}}
            <div class="review-panel" data-asndet-panel="overview">
                <div class="review-cols">
                    <section class="review-col">
                        <h3 class="review-col__title">Participant &amp; ticket range</h3>
                        <dl class="detail-list review-detail-list" id="asndet-left"></dl>
                    </section>

                    <section class="review-col">
                        <h3 class="review-col__title">Payment &amp; digital access</h3>
                        <dl class="detail-list review-detail-list" id="asndet-right"></dl>
                    </section>
                </div>

                <div class="tkt-link-box" style="margin-top:16px;">
                    <span class="p-help" style="font-weight:700;">Payment Link:</span>
                    <code id="asndet-pay-url" style="flex:1;">/ticket-payment/...</code>
                    <button type="button" class="p-btn p-btn--ghost p-btn--sm" id="btn-asndet-copy">Copy</button>
                    <a href="#" target="_blank" class="p-btn p-btn--ghost p-btn--sm" id="btn-asndet-open">Open</a>
                </div>

                <div id="asndet-reject-box" class="p-alert p-alert--danger" style="margin-top:12px; margin-bottom:0;" hidden>
                    <x-icon name="alert-circle" :size="17" />
                    <span id="asndet-reject-text"></span>
                </div>
            </div>

            {{-- Tab 2: Physical Ticket Distribution --}}
            <div class="review-panel" data-asndet-panel="physical" hidden>
                <div class="tkt-phys-panel" style="margin-top:0;">
                    <div class="tkt-phys-panel__head">
                        <div>
                            <h3 class="review-box__title" style="margin-bottom:2px;">Physical Ticket Distribution</h3>
                            <p class="p-help" id="asndet-phys-summary">0 of 0 paid tickets physically released</p>
                        </div>
                        <button type="button" class="p-btn p-btn--accent p-btn--sm" id="btn-asndet-physical" hidden>
                            <x-icon name="check-circle" :size="15" />
                            Record Physical Distribution
                        </button>
                    </div>
                    <details id="asndet-phys-details" class="tkt-phys-details" open hidden>
                        <summary>View previous release records (<span id="asndet-phys-count">0</span>)</summary>
                        <ul id="asndet-phys-list" class="tkt-phys-list"></ul>
                    </details>
                </div>
            </div>

            {{-- Tab 3: Proof of Payment --}}
            <div class="review-panel" data-asndet-panel="proof" hidden>
                <div class="proof-card" id="asndet-proof-card" hidden>
                    <div class="proof-card__bar">
                        <div>
                            <strong style="color:var(--ink); font-size:14px;">Submitted Proof of Payment</strong>
                            <p class="p-help" id="asndet-proof-meta">Inspect submitted transaction receipt</p>
                        </div>
                        <button type="button" class="p-btn p-btn--ghost p-btn--sm" id="btn-asndet-proof-fullscreen">
                            <x-icon name="zoom-in" :size="15" />
                            Full Screen
                        </button>
                    </div>
                    <button type="button" class="proof-card__stage" id="asndet-proof-stage" aria-label="Enlarge proof of payment">
                        <img src="" alt="Submitted ticket payment proof" id="asndet-proof-img">
                        <span class="proof-card__zoom-hint">
                            <x-icon name="zoom-in" :size="14" />
                            Click to enlarge receipt
                        </span>
                    </button>
                </div>

                <div class="review-empty-qr" id="asndet-proof-empty">
                    <span class="scanner-verify-empty__icon">
                        <x-icon name="receipt" :size="26" />
                    </span>
                    <strong>No Proof of Payment Yet</strong>
                    <p>The participant has not uploaded a payment receipt yet. Share the payment link from the Overview tab so they can submit proof.</p>
                </div>
            </div>

            <div class="p-dialog__actions review-modal__foot">
                <div style="display:flex; gap:8px; flex-wrap:wrap;">
                    <button type="button" class="p-btn p-btn--ghost p-btn--sm" id="btn-asndet-email">
                        <x-icon name="mail" :size="15" />
                        Preview / Resend Email
                    </button>
                    <button type="button" class="p-btn p-btn--danger-soft p-btn--sm" id="btn-asndet-cancel">Cancel Assignment</button>
                </div>
                <div style="display:flex; gap:8px; flex-wrap:wrap;">
                    <button type="button" class="p-btn p-btn--primary p-btn--sm" id="btn-asndet-digital" hidden>
                        <x-icon name="ticket" :size="15" />
                        View Digital Tickets
                    </button>
                    <button type="button" class="p-btn p-btn--ghost p-btn--sm" data-close-dialog>Close</button>
                </div>
            </div>
        </div>
    </dialog>

    {{-- ====================================================================
         MODAL 4: Reject Payment (Requires Reason; Keeps Tickets Reserved)
         ==================================================================== --}}
    <dialog id="reject-payment-dialog" class="p-dialog" aria-labelledby="rej-pay-title">
        <div class="p-dialog__card">
            <div class="p-dialog__head">
                <div>
                    <h2 id="rej-pay-title">Reject Payment Proof</h2>
                    <p>Tickets remain reserved so the participant can re-upload proof via the same payment link.</p>
                </div>
                <button type="button" class="p-icon-btn" aria-label="Close" data-close-dialog><x-icon name="x" :size="18" /></button>
            </div>
            <form id="reject-payment-form" class="p-form">
                <input type="hidden" name="id">
                <div class="p-field">
                    <label for="rej-reason" class="p-label">Rejection Reason <span style="color:var(--red);">*</span></label>
                    <textarea id="rej-reason" name="reason" class="p-textarea" placeholder="Explain what needs to be corrected (e.g. unclear receipt, amount mismatch)…" required></textarea>
                </div>
                <div class="p-dialog__actions">
                    <button type="button" class="p-btn p-btn--ghost" data-close-dialog>Cancel</button>
                    <button type="submit" class="p-btn p-btn--danger">Reject Payment</button>
                </div>
            </form>
        </div>
    </dialog>

    {{-- ====================================================================
         MODAL 5: Proof of Payment Lightbox (with Approve / Reject shortcuts)
         ==================================================================== --}}
    <dialog id="ticket-proof-dialog" class="p-dialog p-dialog--lg" aria-labelledby="tkt-proof-title">
        <div class="p-dialog__card">
            <div class="p-dialog__head">
                <div>
                    <h2 id="tkt-proof-title">Ticket Payment Proof</h2>
                    <p id="tkt-proof-sub">Inspect submitted transaction receipt</p>
                </div>
                <button type="button" class="p-icon-btn" aria-label="Close" data-close-dialog><x-icon name="x" :size="18" /></button>
            </div>
            <div class="proof-lightbox">
                <img src="" alt="Submitted ticket payment proof" id="tkt-proof-img">
            </div>
            <div class="p-dialog__actions" style="justify-content:space-between; align-items:center;">
                <span class="p-help" id="tkt-proof-meta"></span>
                <div style="display:flex; gap:8px; flex-wrap:wrap;">
                    <button type="button" class="p-btn p-btn--danger-soft" id="btn-proof-reject" hidden>Reject</button>
                    <button type="button" class="p-btn p-btn--success" id="btn-proof-approve" hidden>
                        <x-icon name="check-circle" :size="15" />
                        Approve Payment
                    </button>
                    <button type="button" class="p-btn p-btn--ghost" data-close-dialog>Close</button>
                </div>
            </div>
        </div>
    </dialog>

    {{-- ====================================================================
         MODAL 6: Digital Tickets Preview, Print & Download
         ==================================================================== --}}
    <dialog id="digital-tickets-dialog" class="p-dialog p-dialog--lg" aria-labelledby="dig-tkt-title">
        <div class="p-dialog__card">
            <div class="p-dialog__head">
                <div>
                    <h2 id="dig-tkt-title">Digital Tickets</h2>
                    <p id="dig-tkt-sub">Official digital entries matching physical ticket numbers</p>
                </div>
                <button type="button" class="p-icon-btn" aria-label="Close" data-close-dialog><x-icon name="x" :size="18" /></button>
            </div>

            <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap; margin-bottom:16px;">
                <div style="display:flex; align-items:center; gap:8px;">
                    <label for="dig-jump-input" class="p-help" style="font-weight:700;">Jump to Ticket #:</label>
                    <input id="dig-jump-input" type="number" class="p-input p-input--compact" style="width:120px;" placeholder="000001">
                    <button type="button" class="p-btn p-btn--ghost p-btn--sm" id="btn-dig-jump">Go</button>
                </div>
                <div style="display:flex; gap:8px; flex-wrap:wrap;">
                    <button type="button" class="p-btn p-btn--ghost p-btn--sm" id="btn-dig-download-one">
                        <x-icon name="download" :size="14" />
                        Download Current PNG
                    </button>
                    <button type="button" class="p-btn p-btn--ghost p-btn--sm" id="btn-dig-print">
                        <x-icon name="printer" :size="14" />
                        Printable Sheet / PDF
                    </button>
                    <button type="button" class="p-btn p-btn--primary p-btn--sm" id="btn-dig-download-all">
                        <x-icon name="download" :size="14" />
                        Export All (CSV)
                    </button>
                </div>
            </div>

            {{-- Featured Official Digital Ticket --}}
            <div id="dig-featured-card" style="margin-bottom:16px;"></div>

            {{-- Paginated Individual Ticket Entries (Handles 10,000+ tickets smoothly) --}}
            <div class="p-card p-card--flush" style="box-shadow:none;">
                <div class="p-table-wrap">
                    <table class="p-table">
                        <thead>
                            <tr>
                                <th>Ticket #</th>
                                <th>Holder</th>
                                <th>Verification Code</th>
                                <th>Status</th>
                                <th>Preview</th>
                            </tr>
                        </thead>
                        <tbody id="dig-tickets-tbody"></tbody>
                    </table>
                </div>
            </div>

            <div class="p-dialog__actions">
                <span class="p-help" style="margin-right:auto;">Digital and physical tickets represent the same single official ticket entry.</span>
                <button type="button" class="p-btn p-btn--primary" data-close-dialog>Close</button>
            </div>
        </div>
    </dialog>

    {{-- ====================================================================
         MODAL 7: Record Physical Distribution (Full & Partial Handover)
         ==================================================================== --}}
    <dialog id="physical-release-dialog" class="p-dialog" aria-labelledby="phys-rel-title">
        <div class="p-dialog__card">
            <div class="p-dialog__head">
                <div>
                    <h2 id="phys-rel-title">Record Physical Distribution</h2>
                    <p id="phys-rel-sub">Record physical tickets handed over to the participant.</p>
                </div>
                <button type="button" class="p-icon-btn" aria-label="Close" data-close-dialog><x-icon name="x" :size="18" /></button>
            </div>

            <form id="physical-release-form" class="p-form">
                <input type="hidden" name="id">

                {{-- Read-only Assignment & Paid Balance Summary --}}
                <div class="tkt-phys-summary-grid">
                    <div><span>Participant Name</span><strong id="phys-ro-name">—</strong></div>
                    <div><span>Assignment Reference</span><strong id="phys-ro-ref" style="font-family:monospace;">—</strong></div>
                    <div><span>Paid Ticket Range</span><strong id="phys-ro-range" style="font-family:monospace;">—</strong></div>
                    <div><span>Total Paid Tickets</span><strong id="phys-ro-paid">0</strong></div>
                    <div><span>Previously Released</span><strong id="phys-ro-prev">0</strong></div>
                    <div><span>Remaining to Release</span><strong id="phys-ro-rem" style="color:var(--blue-700);">0</strong></div>
                </div>

                <div class="p-form__row">
                    <div class="p-field">
                        <label for="phys-start" class="p-label">Starting Ticket Number <span style="color:var(--red);">*</span></label>
                        <input id="phys-start" name="startNumber" type="number" class="p-input" required>
                    </div>
                    <div class="p-field">
                        <label for="phys-end" class="p-label">Ending Ticket Number <span style="color:var(--red);">*</span></label>
                        <input id="phys-end" name="endNumber" type="number" class="p-input" required>
                    </div>
                </div>

                <div class="tkt-calc-pill">
                    <span>Quantity to Release</span>
                    <strong id="phys-calc-qty">0 tickets</strong>
                </div>

                <div class="p-form__row">
                    <div class="p-field">
                        <label for="phys-date" class="p-label">Date of Release <span style="color:var(--red);">*</span></label>
                        <input id="phys-date" name="releaseDate" type="date" class="p-input" required>
                    </div>
                    <div class="p-field">
                        <label for="phys-by" class="p-label">Released By</label>
                        <input id="phys-by" name="releasedBy" type="text" class="p-input" readonly>
                    </div>
                </div>

                <div class="p-field">
                    <label for="phys-notes" class="p-label">Optional Remarks</label>
                    <input id="phys-notes" name="notes" type="text" class="p-input" placeholder="e.g. Handed over to participant at Lions Office">
                </div>
                <span class="p-field-error" id="phys-error" hidden></span>

                <details id="phys-history-wrap" class="tkt-phys-details" hidden>
                    <summary>Previous physical release records (<span id="phys-history-count">0</span>)</summary>
                    <ul id="phys-history-list" class="tkt-phys-list"></ul>
                </details>

                <div class="p-dialog__actions">
                    <button type="button" class="p-btn p-btn--ghost" data-close-dialog>Cancel</button>
                    <button type="submit" class="p-btn p-btn--accent">
                        <x-icon name="check-circle" :size="16" />
                        Save Physical Distribution
                    </button>
                </div>
            </form>
        </div>
    </dialog>

    {{-- ====================================================================
         MODAL 8: Ticket Email Preview & Resend
         ==================================================================== --}}
    <dialog id="ticket-email-preview-dialog" class="p-dialog p-dialog--lg" aria-labelledby="tkt-email-title">
        <div class="p-dialog__card">
            <div class="p-dialog__head">
                <div>
                    <h2 id="tkt-email-title">Ticket Email Preview</h2>
                    <p id="tkt-email-meta">Subject: ...</p>
                </div>
                <button type="button" class="p-icon-btn" aria-label="Close" data-close-dialog><x-icon name="x" :size="18" /></button>
            </div>
            <div class="email-preview-shell" id="tkt-email-body"></div>
            <div class="p-dialog__actions">
                <button type="button" class="p-btn p-btn--ghost" data-close-dialog>Close</button>
                <button type="button" class="p-btn p-btn--primary" id="btn-tkt-resend-email">
                    <x-icon name="refresh" :size="15" />
                    Resend Email (No Duplicate Tickets)
                </button>
            </div>
        </div>
    </dialog>

    {{-- ====================================================================
         MODAL 9: Cancel Assignment Confirmation
         ==================================================================== --}}
    <dialog id="cancel-assignment-dialog" class="p-dialog" aria-labelledby="cancel-asn-title">
        <div class="p-dialog__card">
            <div class="p-dialog__head">
                <div>
                    <h2 id="cancel-asn-title">Cancel Ticket Assignment</h2>
                    <p>Confirm releasing these ticket numbers back to available inventory.</p>
                </div>
                <button type="button" class="p-icon-btn" aria-label="Close" data-close-dialog><x-icon name="x" :size="18" /></button>
            </div>
            <p id="cancel-asn-msg" style="font-size:14px; color:var(--body);"></p>
            <div class="p-dialog__actions">
                <button type="button" class="p-btn p-btn--ghost" data-close-dialog>Keep Assignment</button>
                <button type="button" class="p-btn p-btn--danger" id="btn-confirm-cancel-asn">Cancel &amp; Release Tickets</button>
            </div>
        </div>
    </dialog>
</x-portal.layout>
