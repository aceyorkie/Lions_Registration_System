<x-portal.layout title="Attendance Monitoring" subtitle="View registered participants, check-in status, and print official attendance sheets" page="activity-attendance" :admin-only="true">
    @push('scripts')
        <script>
            window.__PORTAL_ACTIVITY_ATTENDANCE__ = @json($attendancePayload);
        </script>
    @endpush

    <div class="p-stack" id="att-mon-root" data-activity-id="{{ $activityId }}">
        {{-- Top Activity Context Bar --}}
        <section class="p-card chk-active-bar" aria-label="Activity Attendance Context">
            <div class="chk-active-bar__top">
                <div class="chk-active-bar__left">
                    <div class="chk-active-bar__title-wrap">
                        <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                            <h2 class="p-card__title" id="att-mon-title" style="font-size:19px;">{{ $activity->name }} — Attendance Monitoring</h2>
                            <span id="att-mon-status"></span>
                        </div>
                        <div class="chk-active-bar__meta">
                            <span><x-icon name="map-pin" :size="14" /> <strong id="att-mon-venue">{{ $activity->venue }}</strong></span>
                            <span><x-icon name="clock" :size="14" /> <span id="att-mon-schedule">{{ $activity->schedule ?? 'Schedule TBA' }}</span></span>
                        </div>
                    </div>
                </div>

                <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                    <a href="{{ route('portal.activities') }}" class="p-btn p-btn--ghost p-btn--sm">
                        <x-icon name="arrow-left" :size="15" />
                        Back to Activities
                    </a>
                    <button type="button" class="p-btn p-btn--ghost p-btn--sm" id="btn-refresh-attendance">
                        <x-icon name="refresh" :size="15" />
                        Refresh
                    </button>
                    <button type="button" class="p-btn p-btn--primary p-btn--sm" id="btn-print-attendance">
                        <x-icon name="printer" :size="15" />
                        Print Attendance
                    </button>
                </div>
            </div>
        </section>

        {{-- 3 Clean Attendance Summary KPI Cards --}}
        <section class="p-grid p-grid--3" aria-label="Activity Attendance Summary">
            <x-portal.kpi-card label="Total Participants" icon="users" tone="blue" key="att_total" meta="Registered" />
            <x-portal.kpi-card label="Checked In" icon="check-circle" tone="green" key="att_checked_in" meta="Verified at venue" />
            <x-portal.kpi-card label="Not Checked In" icon="clock" tone="amber" key="att_remaining" meta="Pending arrival" />
        </section>

        {{-- Participant Attendance Details Table --}}
        <article class="p-card p-card--flush">
            <div class="p-card__head">
                <div>
                    <h2 class="p-card__title">Participant Attendance List</h2>
                    <p class="p-card__sub" id="att-mon-table-sub">Complete attendance details for this activity</p>
                </div>
            </div>

            <div class="p-toolbar tkt-toolbar-col">
                <div class="tkt-toolbar-row">
                    <div class="tkt-toolbar-left">
                        <div class="p-search" style="flex:1; min-width:220px; max-width:340px;">
                            <x-icon name="search" :size="16" />
                            <input type="search" id="att-mon-search" placeholder="Search checked-in name, Reg ID, or email…">
                        </div>
                        <select id="att-mon-filter-club" class="p-select p-select--compact" aria-label="Filter by club">
                            <option value="">All Clubs</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="p-table-wrap">
                <table class="p-table">
                    <thead>
                        <tr>
                            <th>Participant Name</th>
                            <th>Email Address</th>
                            <th>Registered Activity</th>
                            <th>Assigned Venue</th>
                            <th>Attendance Status</th>
                            <th>Check-in Date &amp; Time</th>
                        </tr>
                    </thead>
                    <tbody id="att-mon-tbody"></tbody>
                </table>
            </div>
        </article>
    </div>
</x-portal.layout>
