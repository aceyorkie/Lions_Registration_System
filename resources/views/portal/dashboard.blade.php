<x-portal.layout title="Dashboard Overview" subtitle="Real-time event snapshot and management summary" page="dashboard">
    {{-- ================================================================
         ADMIN DASHBOARD OVERVIEW (Full Access)
         ================================================================ --}}
    <div class="p-stack" data-role="admin">
        {{-- 8 Required Admin KPI Cards --}}
        <section class="p-grid p-grid--4" aria-label="Registration and Payment Statistics">
            <x-portal.kpi-card label="Total Registrations" icon="users" tone="blue" key="admin_total_reg" meta-key="admin_total_reg_meta" />
            <x-portal.kpi-card label="Pending Registrations" icon="clock" tone="amber" key="admin_pending_reg" meta="Awaiting review" />
            <x-portal.kpi-card label="Approved Participants" icon="check-circle" tone="green" key="admin_approved_reg" meta-key="admin_approved_pct" />
            <x-portal.kpi-card label="Pending Payments" icon="credit-card" tone="yellow" key="admin_pending_pay" meta="Manual review" />
            <x-portal.kpi-card label="Confirmed Payments" icon="receipt" tone="green" key="admin_confirmed_pay" meta-key="admin_confirmed_amt" />
            <x-portal.kpi-card label="Total Tickets" icon="ticket" tone="blue" key="admin_total_tickets" meta="Event pool" />
            <x-portal.kpi-card label="Assigned Tickets" icon="layers" tone="yellow" key="admin_assigned_tickets" meta-key="admin_assigned_pct" />
            <x-portal.kpi-card label="Available Tickets" icon="sparkles" tone="blue" key="admin_available_tickets" meta="Unassigned" />
        </section>

        {{-- Primary Chart Row (Invo.-inspired bar chart + featured Lions Blue card) --}}
        <section class="p-grid p-grid--main-side">
            <article class="p-card">
                <div class="p-card__head">
                    <div>
                        <h2 class="p-card__title">Participant Registration Trends</h2>
                        <p class="p-card__sub">Daily registrations submitted across all Lions Clubs</p>
                    </div>
                    <div class="p-tabs" role="tablist" aria-label="Trend view">
                        <button type="button" class="p-tab is-active" data-trend-mode="bar">Bar</button>
                        <button type="button" class="p-tab" data-trend-mode="line">Line</button>
                    </div>
                </div>
                <div class="chart-box" id="admin-trends-chart"></div>
            </article>

            <aside class="promo-card">
                <span class="promo-card__pill">Ticket Allocation Summary</span>
                <div>
                    <h3>Monitor &amp; distribute event ticket pools</h3>
                    <p style="margin-top: 8px;">Track allocations across councils and individuals, with automatic safeguards against over-allocation.</p>
                </div>
                <div class="promo-card__stats">
                    <div class="promo-card__stat">
                        <span>Distributed</span>
                        <strong data-kpi="admin_promo_dist">0</strong>
                    </div>
                    <div class="promo-card__stat">
                        <span>Pool Used</span>
                        <strong data-kpi="admin_promo_pct">0%</strong>
                    </div>
                </div>
                <div style="display:flex; gap:10px; flex-wrap:wrap;">
                    <a href="{{ route('portal.tickets') }}" class="p-btn p-btn--white" style="flex:1;">Manage Tickets</a>
                    <a href="{{ route('portal.scanner') }}" class="p-btn p-btn--accent">QR Scanner</a>
                </div>
            </aside>
        </section>

        {{-- Breakdown Charts Row --}}
        <section class="p-grid p-grid--3">
            <article class="p-card">
                <div class="p-card__head">
                    <div>
                        <h2 class="p-card__title">Payment Status</h2>
                        <p class="p-card__sub">Distribution of submitted payments</p>
                    </div>
                </div>
                <div id="admin-payment-chart"></div>
            </article>

            <article class="p-card">
                <div class="p-card__head">
                    <div>
                        <h2 class="p-card__title">Activity Breakdown</h2>
                        <p class="p-card__sub">Participants per event activity</p>
                    </div>
                </div>
                <div id="admin-activity-chart"></div>
            </article>

            <article class="p-card">
                <div class="p-card__head">
                    <div>
                        <h2 class="p-card__title">Club Participation</h2>
                        <p class="p-card__sub">Registrations across active clubs</p>
                    </div>
                </div>
                <div id="admin-club-chart"></div>
            </article>
        </section>

        {{-- Bottom Row (Invo.-inspired Activity Feed + Recent Registrations Table) --}}
        <section class="p-grid p-grid--side-main">
            <article class="p-card">
                <div class="p-card__head">
                    <div>
                        <h2 class="p-card__title">Recent Activity</h2>
                        <p class="p-card__sub">Latest portal actions &amp; updates</p>
                    </div>
                </div>
                <ul class="feed-list" id="admin-activity-feed"></ul>
            </article>

            <article class="p-card p-card--flush">
                <div class="p-card__head">
                    <div>
                        <h2 class="p-card__title">Recent Registrations</h2>
                        <p class="p-card__sub">Latest participants awaiting or confirmed for the event</p>
                    </div>
                    <a href="{{ route('portal.participants') }}" class="p-btn p-btn--ghost p-btn--sm">View All</a>
                </div>
                <div class="p-table-wrap">
                    <table class="p-table">
                        <thead>
                            <tr>
                                <th>Reg ID</th>
                                <th>Participant</th>
                                <th>Activity</th>
                                <th>Club</th>
                                <th>Payment</th>
                            </tr>
                        </thead>
                        <tbody id="admin-recent-table"></tbody>
                    </table>
                </div>
            </article>
        </section>
    </div>

    {{-- ================================================================
         COUNCIL DASHBOARD OVERVIEW (Limited to Clubs & Tickets only)
         ================================================================ --}}
    <div class="p-stack" data-role="council">
        <div class="p-banner">
            <div class="p-banner__left">
                <x-icon name="shield" :size="18" />
                <span>Signed in as <strong>District Council A</strong>. You have full management access to the <strong>Clubs</strong> and <strong>Tickets</strong> modules.</span>
            </div>
            <div style="display:flex; gap:8px;">
                <a href="{{ route('portal.clubs') }}" class="p-btn p-btn--ghost p-btn--sm">Manage Clubs</a>
                <a href="{{ route('portal.tickets') }}" class="p-btn p-btn--primary p-btn--sm">Manage Tickets</a>
            </div>
        </div>

        {{-- 4 Council KPI Cards --}}
        <section class="p-grid p-grid--4" aria-label="Council Summary Statistics">
            <x-portal.kpi-card label="Total Clubs" icon="building" tone="blue" key="council_total_clubs" meta-key="council_active_clubs" />
            <x-portal.kpi-card label="Total Assigned Tickets" icon="ticket" tone="blue" key="council_assigned_tickets" meta="Council allocation" />
            <x-portal.kpi-card label="Distributed Tickets" icon="check-circle" tone="green" key="council_distributed_tickets" meta-key="council_dist_pct" />
            <x-portal.kpi-card label="Remaining Tickets" icon="sparkles" tone="yellow" key="council_remaining_tickets" meta="Available to assign" />
        </section>

        {{-- Council Charts + Promo Card --}}
        <section class="p-grid p-grid--main-side">
            <article class="p-card">
                <div class="p-card__head">
                    <div>
                        <h2 class="p-card__title">Council Ticket Distribution</h2>
                        <p class="p-card__sub">Assigned vs distributed tickets across your recipients</p>
                    </div>
                    <a href="{{ route('portal.tickets') }}" class="p-btn p-btn--ghost p-btn--sm">Open Tickets</a>
                </div>
                <div class="chart-box" id="council-tickets-chart"></div>
            </article>

            <aside class="promo-card">
                <span class="promo-card__pill">District Council A Pool</span>
                <div>
                    <h3>Manage your council ticket allocation</h3>
                    <p style="margin-top: 8px;">Assign portions of your council allocation to club coordinators or individuals and record distributions cleanly.</p>
                </div>
                <div class="promo-card__stats">
                    <div class="promo-card__stat">
                        <span>Allocated Pool</span>
                        <strong data-kpi="council_promo_pool">0</strong>
                    </div>
                    <div class="promo-card__stat">
                        <span>Remaining</span>
                        <strong data-kpi="council_promo_rem">0</strong>
                    </div>
                </div>
                <a href="{{ route('portal.tickets') }}" class="p-btn p-btn--white p-btn--full">Assign &amp; Record Tickets</a>
            </aside>
        </section>

        {{-- Council Summaries Row --}}
        <section class="p-grid p-grid--2">
            <article class="p-card p-card--flush">
                <div class="p-card__head">
                    <div>
                        <h2 class="p-card__title">Managed Clubs Summary</h2>
                        <p class="p-card__sub">Overview of Lions Clubs and status</p>
                    </div>
                    <a href="{{ route('portal.clubs') }}" class="p-btn p-btn--ghost p-btn--sm">Manage Clubs</a>
                </div>
                <div class="p-table-wrap">
                    <table class="p-table">
                        <thead>
                            <tr>
                                <th>Club</th>
                                <th>Council</th>
                                <th>Participants</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody id="council-clubs-table"></tbody>
                    </table>
                </div>
            </article>

            <article class="p-card p-card--flush">
                <div class="p-card__head">
                    <div>
                        <h2 class="p-card__title">Recent Ticket Assignments</h2>
                        <p class="p-card__sub">Latest ticket distributions from your council allocation</p>
                    </div>
                    <a href="{{ route('portal.tickets') }}" class="p-btn p-btn--ghost p-btn--sm">View All</a>
                </div>
                <div class="p-table-wrap">
                    <table class="p-table">
                        <thead>
                            <tr>
                                <th>Recipient</th>
                                <th>Assigned</th>
                                <th>Distributed</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody id="council-tickets-table"></tbody>
                    </table>
                </div>
            </article>
        </section>
    </div>
</x-portal.layout>
