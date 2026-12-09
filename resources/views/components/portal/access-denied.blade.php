@props(['module' => 'this module'])

<section class="denied-card" aria-labelledby="denied-title">
    <div class="denied-card__icon">
        <x-icon name="shield-alert" :size="32" />
    </div>
    <span class="p-badge p-badge--yellow">Restricted Module</span>
    <h2 id="denied-title">Access restricted to Administrators</h2>
    <p>
        Your current <strong>Council</strong> account does not have permission to access <strong>{{ $module }}</strong>.
        Council accounts have full access to the <strong>Clubs</strong> and <strong>Tickets</strong> modules, plus a tailored Dashboard Overview.
    </p>
    <div class="denied-card__actions">
        <a href="{{ route('portal.dashboard') }}" class="p-btn p-btn--primary">
            <x-icon name="layout-dashboard" :size="17" />
            Back to Dashboard
        </a>
        <a href="{{ route('portal.clubs') }}" class="p-btn p-btn--ghost">Manage Clubs</a>
        <a href="{{ route('portal.tickets') }}" class="p-btn p-btn--ghost">Manage Tickets</a>
    </div>
</section>
