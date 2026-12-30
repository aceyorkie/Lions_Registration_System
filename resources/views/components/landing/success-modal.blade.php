<x-modal id="success-dialog" title="Registration submitted" class="modal--success">
    <div class="success">
        <div class="success__icon" aria-hidden="true">
            <x-icon name="check" :size="36" />
        </div>

        <h2 class="success__title" id="success-dialog-title">Registration Submitted!</h2>
        <p class="success__text">
            Thank you, <strong data-summary="full_name">Participant</strong>. Your registration has been submitted successfully! Your payment is currently <strong>pending verification</strong>. The Lions Club organizers will review your submitted payment proof.
        </p>

        <dl class="summary">
            <div class="summary__row">
                <dt>Reference No.</dt>
                <dd data-summary="reference">—</dd>
            </div>
            <div class="summary__row">
                <dt>Payment Status</dt>
                <dd><span class="status-pill status-pill--pending">Pending Verification</span></dd>
            </div>
            <div class="summary__row">
                <dt>Email</dt>
                <dd data-summary="email">—</dd>
            </div>
            <div class="summary__row">
                <dt>Activity</dt>
                <dd data-summary="activity">—</dd>
            </div>
            <div class="summary__row">
                <dt>Club</dt>
                <dd data-summary="club">—</dd>
            </div>
            <div class="summary__row">
                <dt>Shirt Size</dt>
                <dd data-summary="shirt_display">—</dd>
            </div>
            <div class="summary__row">
                <dt>Proof of Payment</dt>
                <dd data-summary="payment_proof">—</dd>
            </div>
        </dl>

        <p class="success__note">
            <x-icon name="info" :size="16" />
            Your registration and payment proof have been saved. Once an Admin approves your payment, your confirmation email and unique event QR code will be sent to your email address.
        </p>

        <x-button variant="primary" size="lg" class="success__button" data-close-dialog>Done</x-button>
    </div>
</x-modal>
