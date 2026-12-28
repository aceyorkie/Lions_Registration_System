<x-portal.layout title="Activities Management" subtitle="Manage event activities displayed on the public registration page" page="activities" :admin-only="true">
    @push('scripts')
        <script>
            window.__PORTAL_ACTIVITIES__ = @json($activitiesPayload);
        </script>
    @endpush

    <div class="p-stack">
        <article class="p-card p-card--flush">
            <div class="p-card__head">
                <div>
                    <h2 class="p-card__title">Event Activities</h2>
                </div>
                <button type="button" class="p-btn p-btn--primary" id="btn-add-activity">
                    <x-icon name="plus" :size="17" />
                    Add New Activity
                </button>
            </div>

            <div class="p-toolbar">
                <div class="p-filters">
                    <div class="p-search">
                        <x-icon name="search" :size="16" />
                        <input type="search" id="act-search" placeholder="Search activity ID or name…">
                    </div>
                    <select id="act-filter-status" class="p-select p-select--compact" aria-label="Filter by status">
                        <option value="">All Status</option>
                        <option value="Active">Active</option>
                        <option value="Disabled">Disabled</option>
                    </select>
                </div>
            </div>

            <div class="p-table-wrap">
                <table class="p-table">
                    <thead>
                        <tr>
                            <th>Activity ID</th>
                            <th>Activity Name</th>
                            <th>Assigned Venue</th>
                            <th>Description</th>
                            <th>Registered Participants</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="activities-tbody"></tbody>
                </table>
            </div>
        </article>
    </div>

    {{-- Add / Edit Activity Modal --}}
    <dialog id="activity-form-dialog" class="p-dialog" aria-labelledby="act-dialog-title">
        <div class="p-dialog__card">
            <div class="p-dialog__head">
                <div>
                    <h2 id="act-dialog-title">Add New Activity</h2>
                    <p>Configure activity details for event registration.</p>
                </div>
                <button type="button" class="p-icon-btn" aria-label="Close" data-close-dialog>
                    <x-icon name="x" :size="18" />
                </button>
            </div>

            <form id="activity-form" class="p-form">
                <input type="hidden" name="id">
                <div class="p-field">
                    <label for="act-name" class="p-label">Activity Name</label>
                    <input id="act-name" name="name" type="text" class="p-input" placeholder="e.g. Medical Mission" required>
                </div>
                <div class="p-form__row">
                    <div class="p-field">
                        <label for="act-venue" class="p-label">Assigned Venue</label>
                        <input id="act-venue" name="venue" type="text" class="p-input" placeholder="e.g. Venue A – Main Hall" required>
                    </div>
                    <div class="p-field">
                        <label for="act-schedule" class="p-label">Scheduled Date &amp; Time</label>
                        <input id="act-schedule" name="schedule" type="text" class="p-input" placeholder="e.g. 2026-12-12 · 08:00 AM – 12:00 PM (leave blank for TBA)">
                    </div>
                </div>
                <div class="p-field">
                    <label for="act-desc" class="p-label">Description</label>
                    <textarea id="act-desc" name="description" class="p-textarea" placeholder="Brief description shown to participants" required></textarea>
                </div>
                <div class="p-form__row">
                    <div class="p-field">
                        <label for="act-avail" class="p-label">Registration Availability</label>
                        <select id="act-avail" name="availability" class="p-select">
                            <option value="Open">Open</option>
                            <option value="Limited Slots">Limited Slots</option>
                            <option value="Closed">Closed</option>
                        </select>
                    </div>
                    <div class="p-field">
                        <label for="act-status" class="p-label">Status</label>
                        <select id="act-status" name="status" class="p-select">
                            <option value="Active">Active</option>
                            <option value="Disabled">Disabled</option>
                        </select>
                    </div>
                </div>
                <div class="p-dialog__actions">
                    <button type="button" class="p-btn p-btn--ghost" data-close-dialog>Cancel</button>
                    <button type="submit" class="p-btn p-btn--primary">Save Activity</button>
                </div>
            </form>
        </div>
    </dialog>

    {{-- Activity Registered Participants Modal --}}
    <dialog id="activity-participants-dialog" class="p-dialog p-dialog--lg" aria-labelledby="act-part-title">
        <div class="p-dialog__card">
            <div class="p-dialog__head">
                <div>
                    <h2 id="act-part-title">Registered Participants</h2>
                    <p id="act-part-sub">Participants registered for this activity</p>
                </div>
                <button type="button" class="p-icon-btn" aria-label="Close" data-close-dialog>
                    <x-icon name="x" :size="18" />
                </button>
            </div>
            <div class="p-table-wrap">
                <table class="p-table">
                    <thead>
                        <tr>
                            <th>Reg ID</th>
                            <th>Full Name</th>
                            <th>Club</th>
                            <th>Payment Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody id="act-part-tbody"></tbody>
                </table>
            </div>
            <div class="p-dialog__actions">
                <button type="button" class="p-btn p-btn--primary" data-close-dialog>Close</button>
            </div>
        </div>
    </dialog>

    {{-- Delete Activity Confirm Modal --}}
    <dialog id="activity-delete-dialog" class="p-dialog" aria-labelledby="act-del-title">
        <div class="p-dialog__card">
            <div class="p-dialog__head">
                <div>
                    <h2 id="act-del-title">Delete Activity</h2>
                    <p>This action permanently removes the activity from the database.</p>
                </div>
                <button type="button" class="p-icon-btn" aria-label="Close" data-close-dialog>
                    <x-icon name="x" :size="18" />
                </button>
            </div>
            <p id="act-del-msg" style="font-size:14px; color:var(--body);"></p>
            <div class="p-dialog__actions">
                <button type="button" class="p-btn p-btn--ghost" data-close-dialog>Cancel</button>
                <button type="button" class="p-btn p-btn--danger" id="btn-confirm-delete-activity">Delete Activity</button>
            </div>
        </div>
    </dialog>
</x-portal.layout>
