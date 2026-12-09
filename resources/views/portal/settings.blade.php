<x-portal.layout title="Portal Settings" subtitle="Portal role permissions and module access overview" page="settings" :admin-only="true">
    <div class="p-stack">
        {{-- Role & Access Matrix --}}
        <article class="p-card p-card--flush">
            <div class="p-card__head">
                <div>
                    <h2 class="p-card__title">Role &amp; Module Access Matrix</h2>
                    <p class="p-card__sub">Centralized portal permissions enforced for Admin and Council roles</p>
                </div>
            </div>
            <div class="p-table-wrap">
                <table class="p-table">
                    <thead>
                        <tr>
                            <th>Module</th>
                            <th>Admin</th>
                            <th>Council</th>
                            <th>Notes</th>
                        </tr>
                    </thead>
                    <tbody id="settings-matrix-tbody">
                        <tr>
                            <td><span class="p-table__primary">Dashboard Overview</span></td>
                            <td><span class="p-badge p-badge--green">Full Access</span></td>
                            <td><span class="p-badge p-badge--blue">Tailored Overview</span></td>
                            <td>Council sees Clubs &amp; Tickets KPIs only; no payment data</td>
                        </tr>
                        <tr>
                            <td><span class="p-table__primary">QR Code Scanner</span></td>
                            <td><span class="p-badge p-badge--green">Full Access</span></td>
                            <td><span class="p-badge p-badge--red">No Access</span></td>
                            <td>Admin-only event verification &amp; check-in</td>
                        </tr>
                        <tr>
                            <td><span class="p-table__primary">Participants Management</span></td>
                            <td><span class="p-badge p-badge--green">Full Access</span></td>
                            <td><span class="p-badge p-badge--red">No Access</span></td>
                            <td>Admin-only registration &amp; manual payment approval</td>
                        </tr>
                        <tr>
                            <td><span class="p-table__primary">Activities Management</span></td>
                            <td><span class="p-badge p-badge--green">Full Access</span></td>
                            <td><span class="p-badge p-badge--red">No Access</span></td>
                            <td>Syncs to Phase 1 public activity dropdown</td>
                        </tr>
                        <tr>
                            <td><span class="p-table__primary">Club Management</span></td>
                            <td><span class="p-badge p-badge--green">Full Access</span></td>
                            <td><span class="p-badge p-badge--green">Full Access</span></td>
                            <td>Both roles can add, edit, activate/deactivate &amp; delete clubs</td>
                        </tr>
                        <tr>
                            <td><span class="p-table__primary">Reports &amp; Analytics</span></td>
                            <td><span class="p-badge p-badge--green">Full Access</span></td>
                            <td><span class="p-badge p-badge--red">No Access</span></td>
                            <td>Admin-only event &amp; financial analytics</td>
                        </tr>
                        <tr>
                            <td><span class="p-table__primary">Tickets Management</span></td>
                            <td><span class="p-badge p-badge--green">Full Organization Pool</span></td>
                            <td><span class="p-badge p-badge--green">Full Scoped Allocation</span></td>
                            <td>Council manages &amp; distributes within its assigned allocation</td>
                        </tr>
                        <tr>
                            <td><span class="p-table__primary">Settings</span></td>
                            <td><span class="p-badge p-badge--green">Full Access</span></td>
                            <td><span class="p-badge p-badge--red">No Access</span></td>
                            <td>Portal settings &amp; role permissions</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </article>
    </div>
</x-portal.layout>
