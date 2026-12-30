<x-portal.layout :title="$pageTitle ?? 'QR Code Scanner'" :subtitle="$pageSubtitle ?? 'Activity-based participant verification and venue attendance check-in'" :page="$activeNav ?? 'scanner'" :admin-only="false">
    @push('scripts')
        <script>
            window.__PORTAL_SCANNER__ = @json($scannerPayload);
        </script>
        <script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.min.js" defer></script>
    @endpush

    <div class="p-stack">
        @if (($isActivityLocked ?? false) && empty($assignedActivity))
            <section class="p-card" id="scanner-unassigned-notice" role="alert">
                <div class="p-card__head" style="margin-bottom:8px;">
                    <div>
                        <h2 class="p-card__title">No Activity Assigned</h2>
                        <p class="p-card__sub">Your Scanner account does not currently have an assigned activity.</p>
                    </div>
                    <span class="p-badge p-badge--red">Unassigned</span>
                </div>
                <p style="font-size:14px; color:var(--muted); margin:0;">
                    Please contact an Administrator to assign an activity to your account in Portal Settings before scanning participant QR codes.
                </p>
            </section>
        @endif

        {{-- ================================================================
             VIEW A: ACTIVITY CHECK-IN OVERVIEW & SELECTION (Admin View)
             ================================================================ --}}
        <div id="scanner-overview-view" class="p-stack" @if ($isActivityLocked ?? false) hidden @endif>
            {{-- Attendance Mode & Venue Selection Bar --}}
            <section class="p-card chk-selector-card" aria-label="Attendance Mode and Venue Selection">
                <div class="p-card__head" style="margin-bottom:14px;">
                    <h2 class="p-card__title" id="chk-selector-heading">{{ ($mode ?? 'activity') === 'main_venue' ? 'Main Venue General Check-in' : 'Select Activity & Venue for Check-in' }}</h2>
                    <span id="chk-selected-status"></span>
                </div>

                <div class="chk-selector-grid">
                    <div class="p-field" style="gap:5px;" id="chk-activity-field">
                        <label for="chk-activity-select" class="p-label">Activity</label>
                        <select id="chk-activity-select" class="p-select" aria-label="Select activity for check-in"></select>
                    </div>

                    <div class="p-field" style="gap:5px;" id="chk-main-venue-field" hidden>
                        <label for="chk-main-venue-mode" class="p-label">Attendance Mode</label>
                        <div class="chk-venue-readonly">
                            <x-icon name="check-circle" :size="16" />
                            <input id="chk-main-venue-mode" type="text" readonly value="General Event Check-in (No Activity Required)" aria-label="Main Venue attendance mode">
                        </div>
                    </div>

                    <div class="p-field" style="gap:5px;">
                        <label for="chk-selected-venue" class="p-label">Assigned Venue</label>
                        <div class="chk-venue-readonly">
                            <x-icon name="map-pin" :size="16" />
                            <input id="chk-selected-venue" type="text" readonly value="—" aria-label="Assigned venue">
                        </div>
                    </div>

                    <div class="chk-selector-action">
                        <button type="button" class="p-btn p-btn--primary" id="btn-open-qr-scanner">
                            <x-icon name="qr-code" :size="17" />
                            Open QR Scanner
                        </button>
                    </div>
                </div>
            </section>

            {{-- Attendance History Table (Search, Activity/Venue/Date Filters, Pagination) --}}
            <article class="p-card p-card--flush" id="scanner-history-card">
                <div class="p-card__head">
                    <div>
                        <h2 class="p-card__title">Attendance History</h2>
                        <p class="p-card__sub">Independent check-in records across all activities and venues (click a participant to view their full multi-activity history)</p>
                    </div>
                </div>

                <div class="p-toolbar tkt-toolbar-col">
                    <div class="tkt-toolbar-row">
                        <div class="tkt-toolbar-left">
                            <div class="p-search" style="flex:1; min-width:220px; max-width:340px;">
                                <x-icon name="search" :size="16" />
                                <input type="search" id="chk-hist-search" placeholder="Search participant name or Reg ID…">
                            </div>
                            <button type="button" class="p-btn p-btn--ghost p-btn--sm tkt-filter-toggle" id="btn-chk-hist-filters" aria-expanded="false" aria-controls="chk-hist-adv-filters">
                                <x-icon name="sliders" :size="15" />
                                <span>Filters</span>
                                <span class="tkt-filter-badge" id="chk-hist-filter-count" hidden>0</span>
                            </button>
                        </div>
                    </div>

                    <div id="chk-hist-adv-filters" class="tkt-adv-filters" hidden>
                        <div class="tkt-adv-filters__grid">
                            <div class="tkt-adv-filters__field">
                                <label for="chk-hist-type">Attendance Type</label>
                                <select id="chk-hist-type" class="p-select p-select--compact" aria-label="Filter attendance by type">
                                    <option value="">All Types</option>
                                    <option value="main_venue">Main Venue</option>
                                    <option value="activity">Activity</option>
                                </select>
                            </div>
                            <div class="tkt-adv-filters__field">
                                <label for="chk-hist-activity">Activity</label>
                                <select id="chk-hist-activity" class="p-select p-select--compact" aria-label="Filter attendance by activity">
                                    <option value="">All Activities</option>
                                </select>
                            </div>
                            <div class="tkt-adv-filters__field">
                                <label for="chk-hist-venue">Venue</label>
                                <select id="chk-hist-venue" class="p-select p-select--compact" aria-label="Filter attendance by venue">
                                    <option value="">All Venues</option>
                                </select>
                            </div>
                            <div class="tkt-adv-filters__field">
                                <label for="chk-hist-date">Check-in Date</label>
                                <input type="date" id="chk-hist-date" class="p-input p-input--compact" aria-label="Filter attendance by date">
                            </div>
                        </div>
                        <div class="tkt-adv-filters__foot">
                            <button type="button" class="p-btn p-btn--ghost p-btn--sm" id="chk-hist-reset">Reset Filters</button>
                        </div>
                    </div>
                </div>

                <div class="p-table-wrap">
                    <table class="p-table">
                        <thead>
                            <tr>
                                <th>Check-in ID</th>
                                <th>Participant Name</th>
                                <th>Registration ID</th>
                                <th>Type / Activity</th>
                                <th>Venue</th>
                                <th>Check-in Date</th>
                                <th>Check-in Time</th>
                                <th>Check-in Status</th>
                            </tr>
                        </thead>
                        <tbody id="scanner-history-tbody"></tbody>
                    </table>
                </div>
            </article>
        </div>

        {{-- ================================================================
             VIEW B: ACTIVE ACTIVITY QR CODE SCANNER WORKSPACE
             ================================================================ --}}
        <div id="scanner-active-view" class="p-stack" @if (! (($isActivityLocked ?? false) && ! empty($assignedActivity))) hidden @endif>
            {{-- Active Activity & Venue Context Header --}}
            <section class="p-card chk-active-bar" aria-label="Active Activity Check-in Context">
                <div class="chk-active-bar__top">
                    <div class="chk-active-bar__left">
                        <div class="chk-active-bar__title-wrap">
                            <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                                @if ($isActivityLocked ?? false)
                                    <span class="p-badge p-badge--blue">{{ ($assignedScope ?? null) === 'main_venue' ? 'Assigned Check-in' : 'Assigned Activity' }}</span>
                                @endif
                                <h2 class="p-card__title" id="active-scan-activity" style="font-size:18px;">{{ $assignedActivity['name'] ?? '—' }}</h2>
                                <span id="active-scan-status"></span>
                            </div>
                            <div class="chk-active-bar__meta">
                                <span><x-icon name="map-pin" :size="14" /> <strong id="active-scan-venue">{{ $assignedActivity['venue'] ?? '—' }}</strong></span>
                                <span><x-icon name="clock" :size="14" /> <span id="active-scan-schedule">{{ $assignedActivity['schedule'] ?? '—' }}</span></span>
                            </div>
                        </div>
                    </div>

                    @if (! ($isActivityLocked ?? false))
                        <button type="button" class="p-btn p-btn--ghost p-btn--sm" id="btn-back-to-activities">
                            <x-icon name="arrow-left" :size="15" />
                            Back to Activity Selection
                        </button>
                    @endif
                </div>
            </section>

            {{-- Main Live Camera Scanner & Participant Verification Grid --}}
            <div class="scanner-layout">
                {{-- Left: Live Camera QR Scanner Card --}}
                <article class="p-card scanner-card">
                    <div class="p-card__head">
                        <div class="scanner-title-row">
                            <h2 class="p-card__title">Live Camera Scanner</h2>
                            <span class="scanner-info-tip">
                                <button type="button" class="scanner-info-tip__btn" aria-label="Scanning instructions" aria-describedby="scanner-info-tooltip">
                                    <x-icon name="info" :size="16" />
                                </button>
                                <span class="scanner-info-tip__bubble" id="scanner-info-tooltip" role="tooltip">
                                    Position the QR code 15–25 cm from the camera in good lighting. Detection pauses automatically while you review and confirm each check-in.
                                </span>
                            </span>
                        </div>
                        <span class="p-badge p-badge--muted" id="scanner-state-badge" aria-live="polite">Camera Inactive</span>
                    </div>

                    {{-- Live Camera Viewport --}}
                    <div class="scanner-stage" id="scanner-viewport" data-state="idle">
                        <video id="qr-video" class="scanner-video" playsinline muted></video>
                        <canvas id="qr-canvas" hidden></canvas>

                        {{-- Active Camera Guide Overlay --}}
                        <div class="scanner-guide" id="scanner-guide-overlay" hidden>
                            <div class="scanner-frame" id="scanner-frame">
                                <span class="scanner-frame__corner scanner-frame__corner--tl"></span>
                                <span class="scanner-frame__corner scanner-frame__corner--tr"></span>
                                <span class="scanner-frame__corner scanner-frame__corner--bl"></span>
                                <span class="scanner-frame__corner scanner-frame__corner--br"></span>
                                <span class="scanner-frame__laser" id="scanner-laser" aria-hidden="true"></span>
                            </div>

                            <p class="scanner-guide__caption" id="scanner-guide-caption">
                                Hold QR code steady inside the frame
                            </p>
                        </div>

                        {{-- Idle State --}}
                        <div class="scanner-overlay" id="scanner-idle-overlay">
                            <span class="scanner-overlay__icon">
                                <x-icon name="camera" :size="30" />
                            </span>
                            <h3 class="scanner-overlay__title">Camera Scanner Ready</h3>
                            <p class="scanner-overlay__text">
                                Start the scanner to activate your device camera and detect participant registration QR codes automatically.
                            </p>
                            <button type="button" class="p-btn p-btn--accent" data-start-scanner>
                                <x-icon name="camera" :size="17" />
                                Start Scanner
                            </button>
                        </div>

                        {{-- Loading State --}}
                        <div class="scanner-overlay" id="scanner-loading-overlay" hidden role="status" aria-live="polite">
                            <span class="scanner-spinner" aria-hidden="true"></span>
                            <h3 class="scanner-overlay__title">Initializing Camera…</h3>
                            <p class="scanner-overlay__text">
                                Requesting camera access. Please click <strong>Allow</strong> if your browser prompts for permission.
                            </p>
                        </div>

                        {{-- Camera Permission / Device Error State --}}
                        <div class="scanner-overlay scanner-overlay--error" id="scanner-error-overlay" hidden role="alert">
                            <span class="scanner-overlay__icon scanner-overlay__icon--error">
                                <x-icon name="camera-off" :size="28" />
                            </span>
                            <h3 class="scanner-overlay__title" id="scanner-error-title">Camera Unavailable</h3>
                            <p class="scanner-overlay__text" id="scanner-error-msg">
                                Unable to access a camera on this device. Check browser permissions or use Manual Registration Lookup.
                            </p>
                            <button type="button" class="p-btn p-btn--white p-btn--sm" data-start-scanner>
                                <x-icon name="refresh" :size="15" />
                                Retry Camera
                            </button>
                        </div>
                    </div>

                    {{-- Scanner Controls Bar --}}
                    <div class="scanner-controls">
                        <div class="scanner-controls__primary">
                            <button type="button" class="p-btn p-btn--primary" id="btn-start-scanner" data-start-scanner>
                                <x-icon name="play" :size="15" />
                                Start Scanner
                            </button>
                            <button type="button" class="p-btn p-btn--danger-soft" id="btn-stop-scanner" hidden>
                                <x-icon name="square" :size="14" />
                                Stop Scanner
                            </button>
                            <button type="button" class="p-btn p-btn--accent" id="btn-resume-scanner" hidden>
                                <x-icon name="scan" :size="16" />
                                Resume Scanning
                            </button>
                        </div>

                        <div class="scanner-controls__camera">
                            <label for="scanner-camera-select" class="p-skip-link">Select camera</label>
                            <select id="scanner-camera-select" class="p-select p-select--compact scanner-cam-select" aria-label="Select camera device" disabled>
                                <option value="">Default Camera</option>
                            </select>
                            <button type="button" class="p-icon-btn" id="btn-switch-camera" title="Switch camera" aria-label="Switch camera" hidden>
                                <x-icon name="switch-camera" :size="17" />
                            </button>
                        </div>
                    </div>
                </article>

                {{-- Right: Activity-Scoped Participant Verification Card --}}
                <article class="p-card scanner-verify-card">
                    <div class="p-card__head">
                        <h2 class="p-card__title">Participant Verification</h2>
                        <button type="button" class="p-btn p-btn--ghost p-btn--sm" id="scanner-clear-btn">Reset</button>
                    </div>

                    {{-- Validation Status Banner (Hidden when idle; shown only on scan/lookup results) --}}
                    <div id="scan-status-banner" class="scan-status scan-status--idle" role="status" aria-live="polite" hidden>
                        <strong id="scan-status-title"></strong>
                        <p id="scan-status-desc"></p>
                    </div>

                    {{-- Scanned Participant Details Panel --}}
                    <div id="scan-result-details" class="scan-result" hidden>
                        {{-- Participant Identity Header --}}
                        <div class="scan-person">
                            <span class="scan-person__avatar" id="scan-res-avatar" aria-hidden="true">—</span>
                            <div class="scan-person__info">
                                <strong class="scan-person__name" id="scan-res-name">—</strong>
                                <span class="scan-person__id" id="scan-res-id">—</span>
                            </div>
                            <span class="scan-person__status" id="scan-res-attendance"></span>
                        </div>

                        <dl class="scan-facts">
                            <div class="scan-facts__row">
                                <dt>Email</dt>
                                <dd id="scan-res-email">—</dd>
                            </div>
                            <div class="scan-facts__row">
                                <dt>Activity</dt>
                                <dd id="scan-res-activities">—</dd>
                            </div>
                            <div class="scan-facts__row">
                                <dt>Club</dt>
                                <dd id="scan-res-club">—</dd>
                            </div>
                            <div class="scan-facts__row">
                                <dt>Payment</dt>
                                <dd id="scan-res-payment">—</dd>
                            </div>
                        </dl>

                        <p class="scan-prev" id="scan-res-prev-row" hidden>
                            <x-icon name="clock" :size="14" />
                            <span>Checked in <span id="scan-res-prev">—</span></span>
                        </p>

                        <div class="scanner-verify-actions">
                            <button type="button" class="p-btn p-btn--primary scan-action-main" id="btn-confirm-checkin">
                                <x-icon name="check-circle" :size="17" />
                                Confirm Check-in
                            </button>
                            <button type="button" class="p-btn p-btn--accent scan-action-main" id="btn-scan-next" hidden>
                                <x-icon name="camera" :size="16" />
                                Scan Next Participant
                            </button>
                            <button type="button" class="p-link-btn scan-action-link" id="btn-view-scanned-details">
                                <x-icon name="eye" :size="15" />
                                View attendance history
                            </button>
                        </div>
                    </div>

                    <div id="scan-empty-hint" class="scanner-verify-empty">
                        <span class="scanner-verify-empty__icon">
                            <x-icon name="qr-code" :size="28" />
                        </span>
                        <strong>Awaiting Participant QR Code</strong>
                        <p>Scan a participant's QR code with the camera, or enter the token below.</p>
                    </div>

                    {{-- Official QR Token Fallback Verification --}}
                    <form id="scanner-manual-form" class="scanner-manual">
                        <label for="scanner-ref-input" class="scanner-manual__label">Can't scan? Enter QR token</label>
                        <div class="scanner-manual__row">
                            <input
                                id="scanner-ref-input"
                                type="text"
                                class="p-input"
                                placeholder="e.g. LCQR-4A9F-82B1-C7D3"
                                autocomplete="off"
                            >
                            <button type="submit" class="p-btn p-btn--ghost">
                                <x-icon name="search" :size="16" />
                                Verify
                            </button>
                        </div>
                    </form>
                </article>
            </div>

            {{-- Live Check-ins Table for Selected Activity Only --}}
            <article class="p-card p-card--flush">
                <div class="p-card__head">
                    <div>
                        <h2 class="p-card__title" id="active-log-title">Checked-in Participants — Selected Activity</h2>
                        <p class="p-card__sub">Attendance records recorded for this activity and venue</p>
                    </div>
                </div>
                <div class="p-table-wrap">
                    <table class="p-table">
                        <thead>
                            <tr>
                                <th>Check-in ID</th>
                                <th>Participant Name</th>
                                <th>Registration ID</th>
                                <th>Venue</th>
                                <th>Check-in Date</th>
                                <th>Check-in Time</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody id="scanner-log-tbody"></tbody>
                    </table>
                </div>
            </article>
        </div>
    </div>

    {{-- Participant Multi-Activity Attendance History Modal --}}
    <dialog id="scanner-detail-dialog" class="p-dialog p-dialog--lg" aria-labelledby="scanner-detail-title">
        <div class="p-dialog__card">
            <div class="p-dialog__head">
                <div>
                    <h2 id="scanner-detail-title">Participant Attendance Record</h2>
                    <p id="scanner-detail-sub">One unique QR code across independent activity check-ins</p>
                </div>
                <button type="button" class="p-icon-btn" aria-label="Close" data-close-dialog>
                    <x-icon name="x" :size="18" />
                </button>
            </div>

            <dl class="detail-list" id="scanner-detail-body"></dl>

            <div style="margin-top:18px;">
                <h3 class="review-col__title" style="margin-bottom:10px;">Activity Attendance Breakdown</h3>
                <div class="p-table-wrap" style="border:1px solid var(--border); border-radius:12px;">
                    <table class="p-table">
                        <thead>
                            <tr>
                                <th>Activity</th>
                                <th>Venue</th>
                                <th>Attendance</th>
                                <th>Check-in Time</th>
                            </tr>
                        </thead>
                        <tbody id="scanner-detail-activities-tbody"></tbody>
                    </table>
                </div>
            </div>

            <div class="p-dialog__actions">
                <button type="button" class="p-btn p-btn--primary" data-close-dialog>Close</button>
            </div>
        </div>
    </dialog>
</x-portal.layout>
