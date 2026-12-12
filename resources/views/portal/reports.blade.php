<x-portal.layout title="Reports & Analytics" subtitle="Comprehensive event participation, payment collection, and ticket distribution reports" page="reports" :admin-only="true">
    @push('scripts')
        <script>
            window.__PORTAL_REPORTS__ = @json($reportsPayload);
        </script>
    @endpush

    <div class="p-stack">
        {{-- Report Filters Bar --}}
        <section class="p-card rep-filters-card" aria-label="Report Filters">
            <div class="rep-filters-bar">
                <div class="rep-filters-bar__fields">
                    <div class="p-field" style="gap:5px;">
                        <label for="rep-date-from" class="p-help" style="font-weight:700;">From Date</label>
                        <input id="rep-date-from" type="date" class="p-input p-input--compact">
                    </div>
                    <div class="p-field" style="gap:5px;">
                        <label for="rep-date-to" class="p-help" style="font-weight:700;">To Date</label>
                        <input id="rep-date-to" type="date" class="p-input p-input--compact">
                    </div>
                    <div class="p-field" style="gap:5px;">
                        <label for="rep-activity" class="p-help" style="font-weight:700;">Activity</label>
                        <select id="rep-activity" class="p-select p-select--compact">
                            <option value="">All Activities</option>
                        </select>
                    </div>
                    <div class="p-field" style="gap:5px;">
                        <label for="rep-club" class="p-help" style="font-weight:700;">Club</label>
                        <select id="rep-club" class="p-select p-select--compact">
                            <option value="">All Clubs</option>
                        </select>
                    </div>
                    <button type="button" class="p-btn p-btn--ghost p-btn--sm" id="rep-reset">Reset</button>
                </div>

                <div class="rep-filters-bar__actions">
                    <button type="button" class="p-btn p-btn--ghost p-btn--sm" id="btn-print-report">
                        <x-icon name="printer" :size="16" />
                        Print
                    </button>
                    <button type="button" class="p-btn p-btn--primary p-btn--sm" id="btn-export-report">
                        <x-icon name="download" :size="16" />
                        Export Report CSV
                    </button>
                </div>
            </div>
        </section>

        {{-- Summary KPI Cards (Balanced 3 + 2 Bento Grid) --}}
        <section class="rep-kpi-grid" aria-label="Report Summary">
            <x-portal.kpi-card label="Total Participants" icon="users" tone="blue" key="rep_total" meta-key="rep_total_meta" />
            <x-portal.kpi-card label="Approved Payments" icon="check-circle" tone="green" key="rep_approved" meta-key="rep_approved_meta" />
            <x-portal.kpi-card label="Pending Payments" icon="clock" tone="amber" key="rep_pending" meta-key="rep_pending_meta" />
            <x-portal.kpi-card label="Collected Amount" icon="receipt" tone="blue" key="rep_collected" meta="Confirmed" />
            <x-portal.kpi-card label="Tickets Distributed" icon="ticket" tone="yellow" key="rep_tickets_dist" meta-key="rep_tickets_meta" />
        </section>

        {{-- Line + Doughnut Charts (Balanced Side-by-Side Analytics Row) --}}
        <section class="rep-charts-row" aria-label="Registration and Payment Analytics">
            <article class="p-card rep-chart-card">
                <div class="p-card__head">
                    <div>
                        <h2 class="p-card__title">Registration Summary Trend</h2>
                        <p class="p-card__sub">Daily participant sign-ups across the selected period</p>
                    </div>
                    <span class="p-badge p-badge--blue p-badge--plain" id="rep-trend-peak">Peak: 0/day</span>
                </div>
                <div class="rep-chart-stage">
                    <div class="chart-box" id="rep-line-chart"></div>
                </div>
            </article>

            <article class="p-card rep-chart-card">
                <div class="p-card__head">
                    <div>
                        <h2 class="p-card__title">Payment Collection Summary</h2>
                        <p class="p-card__sub">Approved, pending, and rejected breakdown</p>
                    </div>
                    <span class="p-badge p-badge--green p-badge--plain" id="rep-collection-rate">0% approved</span>
                </div>
                <div class="rep-doughnut-stage" id="rep-payment-doughnut"></div>
            </article>
        </section>

        {{-- Activity Bar + Club Participation + Ticket Distribution --}}
        <section class="p-grid p-grid--2">
            <article class="p-card">
                <div class="p-card__head">
                    <div>
                        <h2 class="p-card__title">Activity Participation Report</h2>
                        <p class="p-card__sub">Registrations grouped by selected activity</p>
                    </div>
                </div>
                <div class="chart-box" id="rep-activity-bar"></div>
            </article>

            <article class="p-card">
                <div class="p-card__head">
                    <div>
                        <h2 class="p-card__title">Club Participation Report</h2>
                        <p class="p-card__sub">Share of participants per Lions Club</p>
                    </div>
                </div>
                <div id="rep-club-bars"></div>
            </article>
        </section>

        {{-- Detailed Report Tables with Tabs --}}
        <article class="p-card p-card--flush">
            <div class="p-card__head">
                <div>
                    <h2 class="p-card__title">Detailed Report Breakdown</h2>
                    <p class="p-card__sub">Switch between participation, payment, and ticket summaries</p>
                </div>
                <div class="p-tabs" role="tablist">
                    <button type="button" class="p-tab is-active" data-rep-tab="activity">By Activity</button>
                    <button type="button" class="p-tab" data-rep-tab="club">By Club</button>
                    <button type="button" class="p-tab" data-rep-tab="payments">Payments</button>
                    <button type="button" class="p-tab" data-rep-tab="tickets">Ticket Distribution</button>
                </div>
            </div>
            <div class="p-table-wrap">
                <table class="p-table">
                    <thead id="rep-table-head"></thead>
                    <tbody id="rep-table-body"></tbody>
                </table>
            </div>
        </article>
    </div>
</x-portal.layout>
