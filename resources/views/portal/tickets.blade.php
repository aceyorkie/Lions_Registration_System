@php
    $defaultTicketPrice = (float) config('event.tickets.default_price', 100);
@endphp

<x-portal.layout title="Tickets Management" subtitle="Manage Council Member ticket allocations and payment verification" page="tickets" :admin-only="false">
    @push('scripts')
        <script>
            window.__PORTAL_TICKETS__ = @json($ticketsPayload);
        </script>
    @endpush

    <div class="p-stack">
        {{-- Admin Summary KPI Cards (5 Balanced Cards) --}}
        <section class="tkt-kpi-grid kpi-grid kpi-grid--5" data-role="admin" aria-label="Admin Ticket Summary">
            <x-portal.kpi-card label="Total Tickets" icon="ticket" tone="blue" key="adm_tkt_total" meta="000001–030000" />
            <x-portal.kpi-card label="Available Tickets" icon="sparkles" tone="blue" key="adm_tkt_available" meta="Unallocated pool" />
            <x-portal.kpi-card label="Allocated Tickets" icon="users" tone="blue" key="adm_tkt_allocated" meta="To Council Members" />
            <x-portal.kpi-card label="Unpaid / Pending" icon="clock" tone="amber" key="adm_tkt_unpaid" meta="Awaiting payment" />
            <x-portal.kpi-card label="Paid Tickets" icon="check-circle" tone="green" key="adm_tkt_paid" meta="Verified allocations" />
        </section>

        {{-- ================================================================
             COUNCIL MEMBER SIMPLIFIED TICKETS DASHBOARD (Own Allocation & Payment Only)
             ================================================================ --}}
        <div class="p-stack" data-role="council" id="council-tickets-dashboard">
            {{-- 4 Focused Council KPI Cards --}}
            <section class="p-grid p-grid--4 kpi-grid kpi-grid--4" aria-label="Council Ticket Allocation Summary">
                <x-portal.kpi-card label="Total Tickets Allocated" icon="ticket" tone="blue" key="ccl_tkt_total" meta="Assigned to you" />
                <x-portal.kpi-card label="Ticket Number Range" icon="layers" tone="blue" key="ccl_tkt_range" meta="Official raffle range" />
                <x-portal.kpi-card label="Total Amount Due" icon="receipt" tone="yellow" key="ccl_tkt_amount" meta="Allocation balance" />
                <x-portal.kpi-card label="Payment Status" icon="check-circle" tone="green" key="ccl_tkt_status" meta-key="ccl_tkt_deadline_meta" />
            </section>

            {{-- Council Allocation & Payment Submission Table --}}
            <article class="p-card p-card--flush">
                <div class="p-card__head">
                    <div>
                        <h2 class="p-card__title">My Ticket Allocations &amp; Payment</h2>
                        <p class="p-card__sub">View your allocated ticket numbers, payment deadline, and submit proof of payment</p>
                    </div>
                </div>
                <div class="p-table-wrap">
                    <table class="p-table">
                        <thead>
                            <tr>
                                <th>Allocation ID</th>
                                <th>Ticket Number Range</th>
                                <th>Total Tickets</th>
                                <th>Total Amount Due</th>
                                <th>Date of Allocation</th>
                                <th>Payment Deadline</th>
                                <th>Payment Status</th>
                                <th>Submit Payment Proof</th>
                            </tr>
                        </thead>
                        <tbody id="council-allocations-tbody"></tbody>
                    </table>
                </div>
            </article>

            {{-- Council Payment History --}}
            <article class="p-card p-card--flush">
                <div class="p-card__head">
                    <div>
                        <h2 class="p-card__title">Payment History</h2>
                        <p class="p-card__sub">Allocation and payment activity recorded for your account</p>
                    </div>
                </div>
                <div class="p-table-wrap">
                    <table class="p-table">
                        <thead>
                            <tr>
                                <th>Date &amp; Time</th>
                                <th>Action</th>
                                <th>Ticket Range</th>
                                <th>Quantity</th>
                                <th>Notes</th>
                            </tr>
                        </thead>
                        <tbody id="council-payment-history-tbody"></tbody>
                    </table>
                </div>
            </article>
        </div>

        {{-- ================================================================
             ADMIN TICKET MANAGEMENT WORKSPACE
             ================================================================ --}}
        <article class="p-card p-card--flush" data-role="admin">
            <div class="p-card__head tkt-workspace-head">
                <div>
                    <h2 class="p-card__title" id="tkt-workspace-title">Council Allocations</h2>
                    <p class="p-card__sub" id="tkt-workspace-sub">Allocate ticket ranges to Council Members and track payment status</p>
                </div>
                <div class="tkt-workspace-controls">
                    <div class="tkt-section-picker">
                        <select id="ticket-section-select" class="p-select p-select--compact" aria-label="Ticket Management Section">
                            <option value="councils" selected>Council Allocations</option>
                            <option value="payments">Payment Verification</option>
                            <option value="history">History</option>
                        </select>
                    </div>
                </div>
            </div>

            {{-- Shared Section Toolbar --}}
            <div class="p-toolbar tkt-toolbar-col">
                <div class="tkt-toolbar-row">
                    <div class="tkt-toolbar-left">
                        <div class="p-search" style="flex:1; min-width:220px; max-width:340px;">
                            <x-icon name="search" :size="16" />
                            <input type="search" id="tkt-search" placeholder="Search council member, ref, or ticket #…">
                        </div>
                        <button type="button" class="p-btn p-btn--ghost p-btn--sm tkt-filter-toggle" id="btn-tkt-toggle-filters" aria-expanded="false" aria-controls="tkt-advanced-filters">
                            <x-icon name="sliders" :size="15" />
                            <span>Filters</span>
                            <span class="tkt-filter-badge" id="tkt-filter-count" hidden>0</span>
                        </button>
                    </div>
                    <div class="tkt-action-group">
                        <button type="button" class="p-btn p-btn--primary p-btn--sm" id="btn-open-allocate-council" data-role="admin">
                            <x-icon name="layers" :size="15" />
                            Allocate to Council Member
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
                            <label for="tkt-filter-date">Allocated Date</label>
                            <input type="date" id="tkt-filter-date" class="p-input p-input--compact" aria-label="Filter by date">
                        </div>
                    </div>
                    <div class="tkt-adv-filters__foot">
                        <button type="button" class="p-btn p-btn--ghost p-btn--sm" id="tkt-reset-filters">Reset Filters</button>
                    </div>
                </div>
            </div>

            {{-- SECTION 1: Council Member Allocations --}}
            <div id="ticket-panel-councils">
                <div class="p-table-wrap">
                    <table class="p-table">
                        <thead>
                            <tr>
                                <th>Allocation ID</th>
                                <th>Council Member</th>
                                <th>Ticket Range</th>
                                <th>Allocated Qty</th>
                                <th>Amount Due</th>
                                <th>Payment Deadline</th>
                                <th>Payment Status</th>
                                <th>Actions</th>
                                <th>Allocated Date</th>
                            </tr>
                        </thead>
                        <tbody id="tickets-councils-tbody"></tbody>
                    </table>
                </div>
            </div>

            {{-- SECTION 2: Payment Verification (Council Member Proofs) --}}
            <div id="ticket-panel-payments" hidden>
                <div class="p-table-wrap">
                    <table class="p-table">
                        <thead>
                            <tr>
                                <th>Council Member</th>
                                <th>Allocation ID</th>
                                <th>Ticket Range</th>
                                <th>Qty</th>
                                <th>Amount Due</th>
                                <th>Date Submitted</th>
                                <th>Payment Status</th>
                                <th>Proof &amp; Actions</th>
                            </tr>
                        </thead>
                        <tbody id="tickets-payments-tbody"></tbody>
                    </table>
                </div>
            </div>

            {{-- SECTION 3: Allocation & Payment History --}}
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
         MODAL 1: Allocate Ticket Range to Council Member (Admin Only)
         ==================================================================== --}}
    <dialog id="allocate-council-dialog" class="p-dialog" aria-labelledby="alloc-ccl-title">
        <div class="p-dialog__card">
            <div class="p-dialog__head">
                <div>
                    <h2 id="alloc-ccl-title">Allocate Ticket Range to Council Member</h2>
                    <p>Ticket numbers are allocated sequentially starting from the next available number (000001–030000). A payment notification email will be sent automatically to the selected Council Member.</p>
                </div>
                <button type="button" class="p-icon-btn" aria-label="Close" data-close-dialog><x-icon name="x" :size="18" /></button>
            </div>
            <form id="allocate-council-form" class="p-form">
                <div class="p-field">
                    <label for="ccl-member" class="p-label">Council Member</label>
                    <select id="ccl-member" name="councilUserId" class="p-select" required>
                        <option value="">Select a Council Member…</option>
                    </select>
                    <span class="p-help" id="ccl-member-help">Manage Council Member accounts under Portal Settings → Users &amp; Roles.</span>
                </div>
                <div class="p-field">
                    <label for="ccl-quantity" class="p-label">Number of Tickets</label>
                    <input id="ccl-quantity" name="quantity" type="number" min="1" max="30000" step="1" class="p-input" placeholder="e.g. 20" required>
                    <span class="p-help" id="ccl-remaining-help">Next sequential ticket starts at 000001.</span>
                </div>
                <div class="p-form__row">
                    <div class="p-field">
                        <label for="ccl-start" class="p-label">Starting Ticket Number</label>
                        <input id="ccl-start" name="startNumber" type="text" class="p-input p-input--readonly" value="000001" readonly aria-readonly="true" tabindex="-1">
                    </div>
                    <div class="p-field">
                        <label for="ccl-end" class="p-label">Ending Ticket Number</label>
                        <input id="ccl-end" name="endNumber" type="text" class="p-input p-input--readonly" value="—" readonly aria-readonly="true" tabindex="-1">
                    </div>
                </div>
                <div class="p-banner" style="padding:10px 14px;">
                    <span style="font-size:13px;">Sequential Allocation: <strong id="ccl-calc-qty">0</strong> tickets (<span id="ccl-calc-range">—</span>)</span>
                </div>
                <div class="p-form__row">
                    <div class="p-field">
                        <label for="ccl-price" class="p-label">Price Per Ticket (₱)</label>
                        <input id="ccl-price" name="pricePerTicket" type="number" min="1" step="0.01" value="{{ $defaultTicketPrice }}" class="p-input" required>
                    </div>
                    <div class="p-field">
                        <label for="ccl-deadline" class="p-label">Payment Deadline</label>
                        <input id="ccl-deadline" name="paymentDeadline" type="date" class="p-input">
                    </div>
                </div>
                <div class="p-field">
                    <label for="ccl-notes" class="p-label">Allocation Notes</label>
                    <input id="ccl-notes" name="notes" type="text" class="p-input" placeholder="Optional allocation note">
                </div>
                <span class="p-field-error" id="ccl-error" hidden></span>
                <div class="p-dialog__actions">
                    <button type="button" class="p-btn p-btn--ghost" data-close-dialog>Cancel</button>
                    <button type="submit" class="p-btn p-btn--primary">Save Ticket Allocation</button>
                </div>
            </form>
        </div>
    </dialog>

    {{-- ====================================================================
         MODAL 2: Reject Payment Proof (Requires Reason)
         ==================================================================== --}}
    <dialog id="reject-payment-dialog" class="p-dialog" aria-labelledby="rej-pay-title">
        <div class="p-dialog__card">
            <div class="p-dialog__head">
                <div>
                    <h2 id="rej-pay-title">Reject Payment Proof</h2>
                    <p>Tickets remain allocated so the Council Member can re-upload proof via the same payment link.</p>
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
         MODAL 3: Proof of Payment Lightbox (with Approve / Reject shortcuts)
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
</x-portal.layout>
