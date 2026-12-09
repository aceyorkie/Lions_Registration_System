/**
 * Public Ticket Payment Page (/ticket-payment/{reference})
 * Shows ONLY the matching participant's assignment (no account required).
 */
(() => {
    'use strict';

    const Store = window.LionsPortal;
    if (!Store) return;

    const $ = (sel, root = document) => root.querySelector(sel);
    const esc = Store.escapeHtml;
    const fmt = Store.formatNumber;

    const ref = (document.body.dataset.paymentRef || '').trim();
    const maxMb = Number(document.body.dataset.maxUploadMb) || 5;
    const maxBytes = maxMb * 1024 * 1024;
    const allowedExt = ['jpg', 'jpeg', 'png', 'pdf'];

    let selectedFile = null;
    let selectedDataUrl = null;

    // Dialog close handlers
    document.querySelectorAll('dialog').forEach((d) => {
        d.addEventListener('click', (e) => { if (e.target === d) d.close(); });
        d.querySelectorAll('[data-close-dialog]').forEach((b) => b.addEventListener('click', () => d.close()));
    });

    const findAssignment = (data) => {
        const list = data.tickets?.individualAssignments || [];
        const needle = ref.toLowerCase();
        return list.find(
            (a) => (a.paymentToken && a.paymentToken.toLowerCase() === needle) || a.id.toLowerCase() === needle,
        );
    };

    const renderPage = () => {
        const data = Store.loadData();
        const item = findAssignment(data);

        if (!item || item.assignmentStatus === 'Cancelled') {
            $('#tpay-not-found').hidden = false;
            $('#tpay-content').hidden = true;
            if (item && item.assignmentStatus === 'Cancelled') {
                $('#tpay-not-found-msg').textContent = `Assignment ${item.id} has been cancelled and is no longer accepting payment.`;
            }
            return;
        }

        $('#tpay-not-found').hidden = true;
        $('#tpay-content').hidden = false;

        $('#tpay-status-badge').innerHTML = Store.statusBadge(item.paymentStatus);
        $('#tpay-range-pill').textContent = Store.formatTicketRange(item.startNumber, item.endNumber);

        $('#tpay-participant-list').innerHTML = `
            <div class="detail-row"><dt>Full Name</dt><dd>${esc(item.participantName)}</dd></div>
            <div class="detail-row"><dt>Email Address</dt><dd>${esc(item.email)}</dd></div>
            <div class="detail-row"><dt>Assignment Reference</dt><dd class="p-table__id">${esc(item.id)}</dd></div>
            ${item.contactNumber ? `<div class="detail-row"><dt>Contact Number</dt><dd>${esc(item.contactNumber)}</dd></div>` : ''}
        `;

        $('#tpay-ticket-list').innerHTML = `
            <div class="detail-row"><dt>Starting Ticket Number</dt><dd class="p-table__id">${Store.formatTicketNo(item.startNumber)}</dd></div>
            <div class="detail-row"><dt>Ending Ticket Number</dt><dd class="p-table__id">${Store.formatTicketNo(item.endNumber)}</dd></div>
            <div class="detail-row"><dt>Total Ticket Quantity</dt><dd>${fmt(item.quantity)} tickets</dd></div>
            <div class="detail-row"><dt>Price Per Ticket</dt><dd>${Store.formatCurrency(item.pricePerTicket)} <span class="p-help">(placeholder)</span></dd></div>
            <div class="detail-row"><dt>Total Amount Due</dt><dd style="font-size:17px; color:var(--blue-700);">${Store.formatCurrency(item.totalAmount)}</dd></div>
        `;

        const banner = $('#tpay-status-banner');
        const bannerText = $('#tpay-status-text');
        const formPanel = $('#tpay-form-panel');
        const submittedPanel = $('#tpay-submitted-panel');
        const paidPanel = $('#tpay-paid-panel');

        formPanel.hidden = true;
        submittedPanel.hidden = true;
        paidPanel.hidden = true;
        banner.hidden = true;

        if (item.paymentStatus === 'Paid') {
            paidPanel.hidden = false;
            $('#tpay-paid-summary').innerHTML = `
                <div class="detail-row"><dt>Assignment Reference</dt><dd class="p-table__id">${esc(item.id)}</dd></div>
                <div class="detail-row"><dt>Ticket Range</dt><dd class="p-table__id">${Store.formatTicketRange(item.startNumber, item.endNumber)}</dd></div>
                <div class="detail-row"><dt>Total Paid</dt><dd>${Store.formatCurrency(item.totalAmount)}</dd></div>
                <div class="detail-row"><dt>Verified Date</dt><dd>${esc(item.paymentReviewedAt || '—')}</dd></div>
            `;
        } else if (item.paymentStatus === 'Payment Submitted') {
            submittedPanel.hidden = false;
            $('#tpay-submitted-summary').innerHTML = `
                <div class="detail-row"><dt>Submission Reference</dt><dd class="p-table__id">${esc(item.paymentProof?.reference || item.id)}</dd></div>
                <div class="detail-row"><dt>Uploaded Receipt</dt><dd>${esc(item.paymentProof?.fileName || 'receipt.png')}</dd></div>
                <div class="detail-row"><dt>Submitted At</dt><dd>${esc(item.paymentProof?.submittedAt || 'Just now')}</dd></div>
                <div class="detail-row"><dt>Status</dt><dd>${Store.statusBadge('Payment Submitted')}</dd></div>
            `;
        } else {
            formPanel.hidden = false;
            if (item.paymentStatus === 'Rejected') {
                banner.hidden = false;
                banner.className = 'p-banner p-banner--yellow';
                bannerText.innerHTML = `<strong>Previous Payment Rejected:</strong> ${esc(item.rejectionReason || 'Please upload a clearer proof of payment.')} Your ticket range remains reserved — please upload a new receipt below.`;
            }
        }
    };

    // File upload handling
    const fileInput = $('#tpay-proof-input');
    const dropzone = $('#tpay-dropzone');
    const preview = $('#tpay-file-preview');
    const thumb = $('#tpay-file-thumb');
    const errEl = $('#tpay-proof-error');

    const handleFile = (file) => {
        if (!file) return;
        const ext = (file.name.split('.').pop() || '').toLowerCase();
        if (!allowedExt.includes(ext)) {
            errEl.textContent = 'Unsupported format. Please upload JPG, JPEG, PNG, or PDF.';
            errEl.hidden = false;
            return;
        }
        if (file.size > maxBytes) {
            errEl.textContent = `File exceeds ${maxMb} MB maximum size.`;
            errEl.hidden = false;
            return;
        }
        errEl.hidden = true;
        selectedFile = file;
        selectedDataUrl = null;
        $('#tpay-file-name').textContent = file.name;
        $('#tpay-file-size').textContent = `${ext.toUpperCase()} · ${(file.size / 1024).toFixed(1)} KB`;
        dropzone.hidden = true;
        preview.hidden = false;

        if (file.type.startsWith('image/')) {
            const reader = new FileReader();
            reader.onload = () => {
                thumb.src = reader.result;
                thumb.hidden = false;
                // Keep small preview image for browser demo store
                if (file.size <= 350 * 1024) {
                    selectedDataUrl = reader.result;
                }
            };
            reader.readAsDataURL(file);
        } else {
            thumb.hidden = true;
        }
    };

    dropzone?.addEventListener('click', () => fileInput.click());
    dropzone?.addEventListener('keydown', (e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); fileInput.click(); } });
    fileInput?.addEventListener('change', () => { if (fileInput.files?.[0]) handleFile(fileInput.files[0]); });
    ['dragenter', 'dragover'].forEach((evt) => dropzone?.addEventListener(evt, (e) => { e.preventDefault(); dropzone.classList.add('is-dragover'); }));
    ['dragleave', 'drop'].forEach((evt) => dropzone?.addEventListener(evt, (e) => { e.preventDefault(); dropzone.classList.remove('is-dragover'); }));
    dropzone?.addEventListener('drop', (e) => { if (e.dataTransfer?.files?.[0]) handleFile(e.dataTransfer.files[0]); });

    $('#tpay-file-remove')?.addEventListener('click', () => {
        selectedFile = null;
        selectedDataUrl = null;
        fileInput.value = '';
        preview.hidden = true;
        dropzone.hidden = false;
    });

    $('#tpay-upload-form')?.addEventListener('submit', (e) => {
        e.preventDefault();
        const refNo = ($('#tpay-ref-no').value || '').trim();
        if (!refNo) {
            errEl.textContent = 'Please enter your transaction reference number.';
            errEl.hidden = false;
            $('#tpay-ref-no').focus();
            return;
        }
        if (!selectedFile) {
            errEl.textContent = 'Please upload your proof of payment (JPG, JPEG, PNG, or PDF).';
            errEl.hidden = false;
            return;
        }

        const data = Store.loadData();
        const item = findAssignment(data);
        if (!item || item.paymentStatus === 'Paid' || item.paymentStatus === 'Payment Submitted') {
            renderPage();
            return;
        }

        const now = new Date().toISOString().slice(0, 16).replace('T', ' ');
        item.paymentStatus = 'Payment Submitted';
        item.rejectionReason = null;
        item.paymentProof = {
            fileName: selectedFile.name,
            submittedAt: now,
            method: $('#tpay-method').value,
            reference: refNo,
            imageUrl: selectedDataUrl,
        };
        data.tickets.history.unshift({
            time: now,
            action: 'Payment Submitted',
            target: `${item.participantName} (${Store.formatTicketRange(item.startNumber, item.endNumber)})`,
            quantity: item.quantity,
            by: 'Participant (Payment Link)',
            scope: item.council || 'admin',
            notes: `Uploaded ${selectedFile.name} · Ref ${refNo}`,
        });
        Store.saveData(data);
        Store.toast('Payment proof submitted! Status is now Pending Verification.', 'success');
        renderPage();
    });

    $('#tpay-btn-preview-ticket')?.addEventListener('click', () => {
        const data = Store.loadData();
        const item = findAssignment(data);
        if (!item || item.paymentStatus !== 'Paid') return;
        const firstNo = item.startNumber;
        const formattedNo = Store.formatTicketNo(firstNo);
        const code = Store.ticketVerificationCode(item.id, firstNo);
        $('#tpay-ticket-card-wrap').innerHTML = `
            <div class="digital-ticket">
                <div class="digital-ticket__main">
                    <div class="digital-ticket__top">
                        <div class="digital-ticket__brand">
                            <img src="/images/lions-logo.png" alt="Lions Club logo">
                            <div>
                                <strong>LIONS CLUB</strong>
                                <span>Lions Club Official Event</span>
                            </div>
                        </div>
                        <span class="digital-ticket__label">Official Ticket</span>
                    </div>
                    <div class="digital-ticket__content">
                        <div class="digital-ticket__hero">
                            <div>
                                <span class="digital-ticket__num-label">Ticket Number</span>
                                <strong class="digital-ticket__no">#${esc(formattedNo)}</strong>
                            </div>
                            <span class="digital-ticket__paid-tag">✓ Payment Confirmed · Paid</span>
                        </div>
                        <div class="digital-ticket__meta">
                            <div><span>Ticket Holder</span><strong>${esc(item.participantName)}</strong></div>
                            <div><span>Assignment Ref</span><strong style="font-family:monospace;">${esc(item.id)}</strong></div>
                            <div><span>Event Date</span><strong>TBA (Official Event Date)</strong></div>
                        </div>
                    </div>
                </div>
                <div class="digital-ticket__stub">
                    <span class="digital-ticket__stub-title">Official Entry Stub</span>
                    <strong class="digital-ticket__stub-no">#${esc(formattedNo)}</strong>
                    <code>${esc(code)}</code>
                    <span class="digital-ticket__stub-foot">Digital &amp; physical copy represent one official entry</span>
                </div>
            </div>
        `;
        $('#tpay-ticket-dialog').showModal();
    });

    $('#tpay-btn-download-manifest')?.addEventListener('click', () => {
        const data = Store.loadData();
        const item = findAssignment(data);
        if (!item || item.paymentStatus !== 'Paid') return;
        const rows = [];
        const limit = Math.min(item.quantity, 10000);
        for (let i = 0; i < limit; i++) {
            const no = item.startNumber + i;
            rows.push([Store.formatTicketNo(no), item.participantName, item.id, Store.ticketVerificationCode(item.id, no), 'Paid']);
        }
        Store.downloadCsv(`${item.id}-digital-tickets.csv`, ['Ticket Number', 'Ticket Holder', 'Assignment Reference', 'Verification Code', 'Status'], rows);
        Store.toast(`Downloaded ${fmt(rows.length)} digital ticket entries.`, 'success');
    });

    renderPage();
})();
