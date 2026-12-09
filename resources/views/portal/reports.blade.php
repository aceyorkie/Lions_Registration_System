<x-portal.layout title="Reports & Analytics" subtitle="Comprehensive event participation, payment collection, and ticket distribution reports" page="reports" :admin-only="true">
    <div class="p-stack">
        {{-- Report Filters Bar --}}
        <section class="p-card" style="padding:18px 22px;" aria-label="Report Filters">
            <div style="display:flex; align-items:flex-end; justify-content:space-between; gap:14px; flex-wrap:wrap;">
                <div class="p-filters">
                    <div class="p-field" style="gap:4px;">
                        <label for="rep-date-from" class="p-help" style="font-weight:700;">From Date</label>
                        <input id="rep-date-from" type="date" class="p-input p-input--compact">
                    </div>
                    <div class="p-field" style="gap:4px;">
                        <label for="rep-date-to" class="p-help" style="font-weight:700;">To Date</label>
                        <input id="rep-date-to" type="date" class="p-input p-input--compact">
                    </div>
                    <div class="p-field" style="gap:4px;">
                        <label for="rep-activity" class="p-help" style="font-weight:700;">Activity</label>
                        <select id="rep-activity" class="p-select p-select--compact">
                            <option value="">All Activities</option>
                        </select>
                    </div>
                    <div class="p-field" style="gap:4px;">
                        <label for="rep-club" class="p-help" style="font-weight:700;">Club</label>
                        <select id="rep-club" class="p-select p-select--compact">
                            <option value="">All Clubs</option>
                        </select>
                    </div>
                    <button type="button" class="p-btn p-btn--ghost p-btn--sm" id="rep-reset" style="align-self:flex-end;">Reset</button>
                </div>

                <div style="display:flex; gap:8px; flex-wrap:wrap;">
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

        {{-- Summary KPI Cards --}}
        <section class="p-grid p-grid--5" aria-label="Report Summary">
            <x-portal.kpi-card label="Total Participants" icon="users" tone="blue" key="rep_total" />
            <x-portal.kpi-card label="Approved Payments" icon="check-circle" tone="green" key="rep_approved" />
            <x-portal.kpi-card label="Pending Payments" icon="clock" tone="amber" key="rep_pending" />
            <x-portal.kpi-card label="Collected Amount" icon="receipt" tone="blue" key="rep_collected" meta="Confirmed" />
            <x-portal.kpi-card label="Tickets Distributed" icon="ticket" tone="yellow" key="rep_tickets_dist" />
        </section>

        {{-- Line + Doughnut Charts --}}
        <section class="p-grid p-grid--main-side">
            <article class="p-card">
                <div class="p-card__head">
                    <div>
                        <h2 class="p-card__title">Registration Summary Trend</h2>
                        <p class="p-card__sub">Cumulative &amp; daily participant sign-ups for the selected period</p>
                    </div>
                </div>
                <div class="chart-box" id="rep-line-chart"></div>
            </article>

            <article class="p-card">
                <div class="p-card__head">
                    <div>
                        <h2 class="p-card__title">Payment Collection Summary</h2>
                        <p class="p-card__sub">Approved, pending, and rejected breakdown</p>
                    </div>
                </div>
                <div id="rep-payment-doughnut"></div>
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
