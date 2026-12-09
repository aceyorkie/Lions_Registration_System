<x-portal.layout title="QR Code Scanner" subtitle="Scan participant QR codes to verify registration and record attendance." page="scanner" :admin-only="true">
    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.min.js" defer></script>
    @endpush

    <div class="p-stack">

        {{-- Main Scanner & Participant Verification Grid --}}
        <div class="scanner-layout">
            {{-- Left: Live Camera QR Scanner Card --}}
            <article class="p-card scanner-card">
                <div class="p-card__head">
                    <div>
                        <h2 class="p-card__title">Live Camera Scanner</h2>
                        <p class="p-card__sub">Align the participant's QR code within the scanning guide</p>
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

                    {{-- Idle State (Before Camera Starts / After Stopped) --}}
                    <div class="scanner-overlay" id="scanner-idle-overlay">
                        <span class="scanner-overlay__icon">
                            <x-icon name="camera" :size="30" />
                        </span>
                        <h3 class="scanner-overlay__title">Camera Scanner Ready</h3>
                        <p class="scanner-overlay__text">
                            Start the scanner to activate your device camera and detect participant QR codes automatically.
                        </p>
                        <button type="button" class="p-btn p-btn--accent" data-start-scanner>
                            <x-icon name="camera" :size="17" />
                            Start Scanner
                        </button>
                    </div>

                    {{-- Loading / Initializing State --}}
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
                            Unable to access a camera on this device. Check browser permissions and try again.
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

                {{-- Concise Scanning Instructions --}}
                <div class="scanner-instructions">
                    <x-icon name="info" :size="16" />
                    <span>Position the QR code 15–25 cm from the camera in good lighting. Detection pauses automatically while you review and confirm each check-in.</span>
                </div>
            </article>

            {{-- Right: Participant Verification & Check-in Card --}}
            <article class="p-card scanner-verify-card">
                <div class="p-card__head">
                    <div>
                        <h2 class="p-card__title">Participant Verification</h2>
                        <p class="p-card__sub">Registration status and attendance confirmation</p>
                    </div>
                    <button type="button" class="p-btn p-btn--ghost p-btn--sm" id="scanner-clear-btn">Reset</button>
                </div>

                {{-- Scanned Participant Details Panel --}}
                <div id="scan-result-details" hidden>
                    <dl class="detail-list">
                        <div class="detail-row">
                            <dt>Participant Name</dt>
                            <dd id="scan-res-name">—</dd>
                        </div>
                        <div class="detail-row">
                            <dt>Registration ID</dt>
                            <dd class="p-table__id" id="scan-res-id">—</dd>
                        </div>
                        <div class="detail-row">
                            <dt>Selected Activity</dt>
                            <dd id="scan-res-activity">—</dd>
                        </div>
                        <div class="detail-row">
                            <dt>Club</dt>
                            <dd id="scan-res-club">—</dd>
                        </div>
                        <div class="detail-row">
                            <dt>Payment Status</dt>
                            <dd id="scan-res-payment">—</dd>
                        </div>
                        <div class="detail-row">
                            <dt>Attendance Status</dt>
                            <dd id="scan-res-attendance">—</dd>
                        </div>
                    </dl>

                    <div class="scanner-verify-actions">
                        <button type="button" class="p-btn p-btn--primary" id="btn-confirm-checkin">
                            <x-icon name="check-circle" :size="17" />
                            Confirm Participant Check-in
                        </button>
                        <button type="button" class="p-btn p-btn--accent" id="btn-mark-attended">
                            <x-icon name="award" :size="17" />
                            Mark as Attended
                        </button>
                        <button type="button" class="p-btn p-btn--ghost" id="btn-view-scanned-details">
                            <x-icon name="eye" :size="17" />
                            View Details
                        </button>
                        <button type="button" class="p-btn p-btn--ghost" id="btn-scan-next" hidden>
                            <x-icon name="camera" :size="16" />
                            Scan Next
                        </button>
                    </div>
                </div>

                <div id="scan-empty-hint" class="scanner-verify-empty">
                    <span class="scanner-verify-empty__icon">
                        <x-icon name="qr-code" :size="28" />
                    </span>
                    <strong>No Participant Selected</strong>
                    <p>Point the camera at a participant's QR code to load their registration record and confirm check-in.</p>
                </div>

                {{-- Secondary Manual Reference Lookup (Fallback for unreadable badges) --}}
                <form id="scanner-manual-form" class="scanner-manual">
                    <label for="scanner-ref-input" class="p-label">Manual Registration Lookup</label>
                    <div class="scanner-manual__row">
                        <input
                            id="scanner-ref-input"
                            type="text"
                            class="p-input"
                            placeholder="e.g. LC-2026-001 or participant name"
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

        {{-- Recent Check-ins Log --}}
        <article class="p-card p-card--flush">
            <div class="p-card__head">
                <div>
                    <h2 class="p-card__title">Recent Check-ins</h2>
                    <p class="p-card__sub">Latest participant verifications and attendance updates</p>
                </div>
            </div>
            <div class="p-table-wrap">
                <table class="p-table">
                    <thead>
                        <tr>
                            <th>Time</th>
                            <th>Registration ID</th>
                            <th>Participant</th>
                            <th>Activity</th>
                            <th>Scan Status</th>
                            <th>Attendance</th>
                        </tr>
                    </thead>
                    <tbody id="scanner-log-tbody"></tbody>
                </table>
            </div>
        </article>
    </div>

    {{-- Scanned Participant Full Detail Modal --}}
    <dialog id="scanner-detail-dialog" class="p-dialog" aria-labelledby="scanner-detail-title">
        <div class="p-dialog__card">
            <div class="p-dialog__head">
                <div>
                    <h2 id="scanner-detail-title">Participant Details</h2>
                    <p id="scanner-detail-sub">Complete registration record</p>
                </div>
                <button type="button" class="p-icon-btn" aria-label="Close" data-close-dialog>
                    <x-icon name="x" :size="18" />
                </button>
            </div>
            <dl class="detail-list" id="scanner-detail-body"></dl>
            <div class="p-dialog__actions">
                <button type="button" class="p-btn p-btn--primary" data-close-dialog>Close</button>
            </div>
        </div>
    </dialog>
</x-portal.layout>
