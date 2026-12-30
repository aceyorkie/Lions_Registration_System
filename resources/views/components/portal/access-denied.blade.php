@props(['module' => 'this module'])

@php
    $isScanner = auth()->user()?->isScanner() ?? false;
@endphp

<section class="denied-card" aria-labelledby="denied-title">
    <div class="denied-card__icon">
        <x-icon name="shield-alert" :size="32" />
    </div>
    <span class="p-badge p-badge--yellow">Restricted Module</span>
    <h2 id="denied-title">Access restricted to Administrators</h2>
    @if ($isScanner)
        <p>
            Your current <strong>Scanner</strong> account does not have permission to access <strong>{{ $module }}</strong>.
            Scanner accounts are restricted to scanning attendance for their assigned activity only.
        </p>
        <div class="denied-card__actions">
            <a href="{{ route('portal.scanner') }}" class="p-btn p-btn--primary">Open QR Code Scanner</a>
        </div>
    @else
        <p>
            Your current <strong>Council</strong> account does not have permission to access <strong>{{ $module }}</strong>.
            Council accounts have full access to the <strong>Clubs</strong> and <strong>Tickets</strong> modules.
        </p>
        <div class="denied-card__actions">
            <a href="{{ route('portal.clubs') }}" class="p-btn p-btn--primary">Manage Clubs</a>
            <a href="{{ route('portal.tickets') }}" class="p-btn p-btn--ghost">Manage Tickets</a>
        </div>
    @endif
</section>
