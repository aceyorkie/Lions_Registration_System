<x-portal.layout title="Club Management" subtitle="Manage Lions Clubs, status, and participating members" page="clubs" :admin-only="false">
    <div class="p-stack">

        {{-- Mini KPI Strip --}}
        <section class="p-grid p-grid--3" aria-label="Club Statistics">
            <x-portal.kpi-card label="Total Clubs" icon="building" tone="blue" key="clubs_total" />
            <x-portal.kpi-card label="Active Clubs" icon="check-circle" tone="green" key="clubs_active" />
            <x-portal.kpi-card label="Inactive Clubs" icon="clock" tone="yellow" key="clubs_inactive" />
        </section>

        {{-- Clubs Table Card --}}
        <article class="p-card p-card--flush">
            <div class="p-card__head">
                <div>
                    <h2 class="p-card__title">Lions Club Directory</h2>
                    <p class="p-card__sub">View, add, edit, activate/deactivate, or remove club records</p>
                </div>
                <button type="button" class="p-btn p-btn--primary" id="btn-add-club">
                    <x-icon name="plus" :size="17" />
                    Add New Club
                </button>
            </div>

            <div class="p-toolbar">
                <div class="p-filters">
                    <div class="p-search">
                        <x-icon name="search" :size="16" />
                        <input type="search" id="club-search" placeholder="Search club ID, name, or council…">
                    </div>
                    <select id="club-filter-status" class="p-select p-select--compact" aria-label="Filter by status">
                        <option value="">All Status</option>
                        <option value="Active">Active</option>
                        <option value="Inactive">Inactive</option>
                    </select>
                    <select id="club-filter-council" class="p-select p-select--compact" aria-label="Filter by assigned council">
                        <option value="">All Councils</option>
                        <option value="District Council A">District Council A</option>
                        <option value="District Council B">District Council B</option>
                        <option value="District Council C">District Council C</option>
                    </select>
                </div>
            </div>

            <div class="p-table-wrap">
                <table class="p-table">
                    <thead>
                        <tr>
                            <th>Club ID</th>
                            <th>Club Name</th>
                            <th>Assigned Council</th>
                            <th>Registered Participants</th>
                            <th>Date Created</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="clubs-tbody"></tbody>
                </table>
            </div>
        </article>
    </div>

    {{-- Add / Edit Club Modal --}}
    <dialog id="club-form-dialog" class="p-dialog" aria-labelledby="club-dialog-title">
        <div class="p-dialog__card">
            <div class="p-dialog__head">
                <div>
                    <h2 id="club-dialog-title">Add New Club</h2>
                    <p>Create or update a Lions Club record.</p>
                </div>
                <button type="button" class="p-icon-btn" aria-label="Close" data-close-dialog>
                    <x-icon name="x" :size="18" />
                </button>
            </div>

            <form id="club-form" class="p-form">
                <input type="hidden" name="id">
                <div class="p-field">
                    <label for="club-name" class="p-label">Club Name</label>
                    <input id="club-name" name="name" type="text" class="p-input" placeholder="e.g. Club F" required>
                </div>
                <div class="p-field">
                    <label for="club-desc" class="p-label">Club Description <span style="font-weight:500; color:var(--muted);">(optional)</span></label>
                    <textarea id="club-desc" name="description" class="p-textarea" placeholder="Optional notes or club overview"></textarea>
                </div>
                <div class="p-form__row">
                    <div class="p-field">
                        <label for="club-council" class="p-label">Assigned Council <span style="font-weight:500; color:var(--muted);">(optional)</span></label>
                        <select id="club-council" name="council" class="p-select">
                            <option value="">Unassigned</option>
                            <option value="District Council A">District Council A</option>
                            <option value="District Council B">District Council B</option>
                            <option value="District Council C">District Council C</option>
                        </select>
                    </div>
                    <div class="p-field">
                        <label for="club-status" class="p-label">Club Status</label>
                        <select id="club-status" name="status" class="p-select">
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="p-dialog__actions">
                    <button type="button" class="p-btn p-btn--ghost" data-close-dialog>Cancel</button>
                    <button type="submit" class="p-btn p-btn--primary">Save Club</button>
                </div>
            </form>
        </div>
    </dialog>

    {{-- Club Registered Participants Modal --}}
    <dialog id="club-participants-dialog" class="p-dialog p-dialog--lg" aria-labelledby="club-part-title">
        <div class="p-dialog__card">
            <div class="p-dialog__head">
                <div>
                    <h2 id="club-part-title">Club Participants</h2>
                    <p id="club-part-sub">Participants registered under this club</p>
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
                            <th>Selected Activity</th>
                            <th data-role="admin">Payment Status</th>
                            <th>Registration Date</th>
                        </tr>
                    </thead>
                    <tbody id="club-part-tbody"></tbody>
                </table>
            </div>
            <div class="p-dialog__actions">
                <button type="button" class="p-btn p-btn--primary" data-close-dialog>Close</button>
            </div>
        </div>
    </dialog>

    {{-- Delete Club Confirmation Modal --}}
    <dialog id="club-delete-dialog" class="p-dialog" aria-labelledby="club-del-title">
        <div class="p-dialog__card">
            <div class="p-dialog__head">
                <div>
                    <h2 id="club-del-title">Delete Club</h2>
                    <p>Confirm removal of this club record.</p>
                </div>
                <button type="button" class="p-icon-btn" aria-label="Close" data-close-dialog>
                    <x-icon name="x" :size="18" />
                </button>
            </div>
            <p id="club-del-msg" style="font-size:14px; color:var(--body);"></p>
            <div class="p-dialog__actions">
                <button type="button" class="p-btn p-btn--ghost" data-close-dialog>Cancel</button>
                <button type="button" class="p-btn p-btn--danger" id="btn-confirm-delete-club">Delete Club</button>
            </div>
        </div>
    </dialog>
</x-portal.layout>
