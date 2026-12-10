/**
 * Lions Club Event Registration — front-end interactions (Phase 1, UI only).
 * No data is sent or stored; the form demonstrates validation and confirmation.
 */
(() => {
    'use strict';

    /* ---------- Navbar: scroll state, mobile menu, active link ---------- */
    const navbar = document.querySelector('[data-navbar]');
    const toggle = document.querySelector('[data-nav-toggle]');

    const setMenuOpen = (isOpen) => {
        navbar.classList.toggle('is-open', isOpen);
        toggle.setAttribute('aria-expanded', String(isOpen));
        toggle.setAttribute('aria-label', isOpen ? 'Close menu' : 'Open menu');
    };

    if (navbar && toggle) {
        toggle.addEventListener('click', () => setMenuOpen(!navbar.classList.contains('is-open')));

        document.querySelectorAll('[data-nav-link]').forEach((link) => {
            link.addEventListener('click', () => setMenuOpen(false));
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && navbar.classList.contains('is-open')) {
                setMenuOpen(false);
                toggle.focus();
            }
        });

        const onScroll = () => navbar.classList.toggle('is-scrolled', window.scrollY > 8);
        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });
    }

    const navLinks = [...document.querySelectorAll('.navbar__link')];
    if ('IntersectionObserver' in window && navLinks.length) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) {
                    return;
                }
                navLinks.forEach((link) => {
                    link.classList.toggle('is-active', link.getAttribute('href') === `#${entry.target.id}`);
                });
            });
        }, { rootMargin: '-45% 0px -50% 0px' });

        navLinks.forEach((link) => {
            const section = document.querySelector(link.getAttribute('href'));
            if (section) {
                observer.observe(section);
            }
        });
    }

    /* ---------- Scroll Progress Bar & Smooth Scroll-Reveal Animations ---------- */
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (!prefersReducedMotion) {
        // 1. Subtle top scroll-progress bar
        const progressBar = document.createElement('div');
        progressBar.className = 'scroll-progress';
        progressBar.setAttribute('aria-hidden', 'true');
        document.body.prepend(progressBar);

        const updateProgress = () => {
            const maxScroll = document.documentElement.scrollHeight - window.innerHeight;
            const ratio = maxScroll > 0 ? Math.min(1, Math.max(0, window.scrollY / maxScroll)) : 0;
            progressBar.style.transform = `scaleX(${ratio.toFixed(4)})`;
        };
        updateProgress();
        window.addEventListener('scroll', updateProgress, { passive: true });
        window.addEventListener('resize', updateProgress, { passive: true });

        // 2. Staggered scroll-reveal on landing sections & cards
        if ('IntersectionObserver' in window) {
            document.documentElement.classList.add('has-scroll-anim');

            const markReveal = (selector, direction = 'up', staggerMs = 0) => {
                document.querySelectorAll(selector).forEach((el, idx) => {
                    if (el.hasAttribute('data-scroll-reveal')) return;
                    el.setAttribute('data-scroll-reveal', direction);
                    if (staggerMs > 0) {
                        el.style.setProperty('--reveal-delay', `${Math.min(idx, 6) * staggerMs}ms`);
                    }
                });
            };

            markReveal('.section-head', 'up', 0);
            markReveal('.about__copy', 'left', 0);
            markReveal('.about__visual', 'right', 80);
            markReveal('.about__list li', 'up', 75);
            markReveal('.highlight-card', 'up', 90);
            markReveal('.activity-card', 'up', 85);
            markReveal('.register__intro, .reg-card', 'up', 90);
            markReveal('.footer__grid > *', 'up', 70);

            const revealObserver = new IntersectionObserver((entries, obs) => {
                entries.forEach((entry) => {
                    if (!entry.isIntersecting) return;
                    entry.target.classList.add('is-revealed');
                    obs.unobserve(entry.target);
                });
            }, {
                threshold: 0.12,
                rootMargin: '0px 0px -48px 0px',
            });

            document.querySelectorAll('[data-scroll-reveal]').forEach((el) => {
                revealObserver.observe(el);
            });
        }

        // 3. Subtle hero floating-card parallax while scrolling through hero
        const heroSection = document.querySelector('.hero');
        const floatCards = [...document.querySelectorAll('.hero .float-card')];
        if (heroSection && floatCards.length) {
            let ticking = false;
            const applyParallax = () => {
                ticking = false;
                const scrollY = window.scrollY;
                if (scrollY > heroSection.offsetHeight + 120) return;
                floatCards.forEach((card, idx) => {
                    const speed = idx % 2 === 0 ? -0.06 : 0.05;
                    card.style.translate = `0 ${(scrollY * speed).toFixed(1)}px`;
                });
            };
            window.addEventListener('scroll', () => {
                if (!ticking) {
                    ticking = true;
                    window.requestAnimationFrame(applyParallax);
                }
            }, { passive: true });
        }
    }

    /* ---------- Dialogs (native <dialog>) ---------- */
    const openDialog = (dialog) => {
        if (!dialog) {
            return;
        }
        dialog.showModal();
        document.body.style.overflow = 'hidden';
    };

    document.querySelectorAll('dialog').forEach((dialog) => {
        dialog.addEventListener('close', () => {
            document.body.style.overflow = '';
        });
        // Close when clicking the backdrop.
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) {
                dialog.close();
            }
        });
        dialog.querySelectorAll('[data-close-dialog]').forEach((button) => {
            button.addEventListener('click', () => dialog.close());
        });
    });

    document.querySelectorAll('[data-open-dialog]').forEach((trigger) => {
        trigger.addEventListener('click', () => openDialog(document.getElementById(trigger.dataset.openDialog)));
    });

    /* ---------- Registration form ---------- */
    const form = document.querySelector('[data-registration-form]');
    if (!form) {
        return;
    }

    const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
    const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'pdf'];
    const ALLOWED_MIMES = ['image/jpeg', 'image/png', 'application/pdf'];
    const MAX_UPLOAD_MB = Number(form.dataset.maxUploadMb) || 5;
    const MAX_UPLOAD_BYTES = MAX_UPLOAD_MB * 1024 * 1024;

    /* ---------- Copy bank account number ---------- */
    const copyBtn = form.querySelector('[data-copy-account]');
    const accountNumberEl = form.querySelector('[data-account-number]');
    if (copyBtn && accountNumberEl) {
        copyBtn.addEventListener('click', () => {
            const text = accountNumberEl.textContent.trim();
            const label = copyBtn.querySelector('[data-copy-label]');
            const showCopied = () => {
                copyBtn.classList.add('is-copied');
                if (label) label.textContent = 'Copied!';
                window.setTimeout(() => {
                    copyBtn.classList.remove('is-copied');
                    if (label) label.textContent = 'Copy';
                }, 1800);
            };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(showCopied).catch(showCopied);
            } else {
                showCopied();
            }
        });
    }

    /* ---------- Proof of Payment upload & temporary preview ---------- */
    const proofInput = form.querySelector('[data-proof-input]');
    const uploadZone = form.querySelector('[data-upload-zone]');
    const uploadPreview = form.querySelector('[data-upload-preview]');
    const proofThumb = form.querySelector('[data-proof-thumb]');
    const proofPdf = form.querySelector('[data-proof-pdf]');
    const proofNameEl = form.querySelector('[data-proof-name]');
    const proofMetaEl = form.querySelector('[data-proof-meta]');
    const proofBrowseBtn = form.querySelector('[data-proof-browse]');
    const proofViewBtn = form.querySelector('[data-proof-view]');
    const proofReplaceBtn = form.querySelector('[data-proof-replace]');
    const proofRemoveBtn = form.querySelector('[data-proof-remove]');
    const receiptDialog = document.getElementById('receipt-preview-dialog');
    const receiptModalImg = receiptDialog?.querySelector('[data-receipt-modal-img]');
    const receiptModalName = receiptDialog?.querySelector('[data-receipt-modal-name]');

    let selectedProofFile = null;
    let proofErrorOverride = '';
    let previewObjectUrl = null;

    const formatBytes = (bytes) => {
        if (bytes < 1024) return `${bytes} B`;
        if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
        return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
    };

    const revokePreviewUrl = () => {
        if (previewObjectUrl) {
            URL.revokeObjectURL(previewObjectUrl);
            previewObjectUrl = null;
        }
    };

    const clearProofFile = (revalidate = false) => {
        revokePreviewUrl();
        selectedProofFile = null;
        proofErrorOverride = '';
        if (proofInput) proofInput.value = '';
        if (uploadPreview) uploadPreview.hidden = true;
        if (uploadZone) uploadZone.hidden = false;
        if (proofThumb) {
            proofThumb.src = '';
            proofThumb.hidden = true;
        }
        if (proofPdf) proofPdf.hidden = true;
        if (proofViewBtn) proofViewBtn.hidden = true;
        if (revalidate) {
            touched.add('payment_proof');
            validateField('payment_proof');
        }
    };

    const handleProofFile = (file) => {
        if (!file) {
            return;
        }
        const ext = (file.name.split('.').pop() || '').toLowerCase();
        const validExt = ALLOWED_EXTENSIONS.includes(ext);
        const validMime = !file.type || ALLOWED_MIMES.includes(file.type);

        if (!validExt || !validMime) {
            clearProofFile(false);
            proofErrorOverride = 'Unsupported file format. Please upload a JPG, JPEG, PNG, or PDF file.';
            touched.add('payment_proof');
            validateField('payment_proof');
            return;
        }

        if (file.size > MAX_UPLOAD_BYTES) {
            clearProofFile(false);
            proofErrorOverride = `File exceeds the ${MAX_UPLOAD_MB} MB maximum upload size. Please choose a smaller file.`;
            touched.add('payment_proof');
            validateField('payment_proof');
            return;
        }

        revokePreviewUrl();
        selectedProofFile = file;
        proofErrorOverride = '';

        const isImage = file.type.startsWith('image/') || ['jpg', 'jpeg', 'png'].includes(ext);
        if (proofNameEl) proofNameEl.textContent = file.name;
        if (proofMetaEl) proofMetaEl.textContent = `${ext.toUpperCase()} · ${formatBytes(file.size)}`;

        if (isImage) {
            previewObjectUrl = URL.createObjectURL(file);
            if (proofThumb) {
                proofThumb.src = previewObjectUrl;
                proofThumb.hidden = false;
            }
            if (proofPdf) proofPdf.hidden = true;
            if (proofViewBtn) proofViewBtn.hidden = false;
        } else {
            if (proofThumb) {
                proofThumb.src = '';
                proofThumb.hidden = true;
            }
            if (proofPdf) proofPdf.hidden = false;
            if (proofViewBtn) proofViewBtn.hidden = true;
        }

        if (uploadZone) uploadZone.hidden = true;
        if (uploadPreview) uploadPreview.hidden = false;
        touched.add('payment_proof');
        validateField('payment_proof');
    };

    const openReceiptLightbox = () => {
        if (!previewObjectUrl || !receiptDialog || !receiptModalImg) return;
        receiptModalImg.src = previewObjectUrl;
        if (receiptModalName && selectedProofFile) {
            receiptModalName.textContent = selectedProofFile.name;
        }
        openDialog(receiptDialog);
    };

    if (proofInput && uploadZone) {
        proofBrowseBtn?.addEventListener('click', (e) => {
            e.stopPropagation();
            proofInput.click();
        });
        proofReplaceBtn?.addEventListener('click', () => proofInput.click());
        proofRemoveBtn?.addEventListener('click', () => clearProofFile(true));
        proofViewBtn?.addEventListener('click', openReceiptLightbox);
        proofThumb?.addEventListener('click', openReceiptLightbox);

        uploadZone.addEventListener('click', () => proofInput.click());
        uploadZone.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                proofInput.click();
            }
        });

        proofInput.addEventListener('change', () => {
            const file = proofInput.files && proofInput.files[0];
            if (file) {
                handleProofFile(file);
            }
        });

        ['dragenter', 'dragover'].forEach((evt) => {
            uploadZone.addEventListener(evt, (e) => {
                e.preventDefault();
                e.stopPropagation();
                uploadZone.classList.add('is-dragover');
            });
        });

        ['dragleave', 'drop'].forEach((evt) => {
            uploadZone.addEventListener(evt, (e) => {
                e.preventDefault();
                e.stopPropagation();
                uploadZone.classList.remove('is-dragover');
            });
        });

        uploadZone.addEventListener('drop', (e) => {
            const file = e.dataTransfer?.files?.[0];
            if (file) {
                handleProofFile(file);
            }
        });
    }

    /** Validation rules: each returns an error message or an empty string. */
    const rules = {
        full_name: (value) => {
            if (!value.trim()) return 'Please enter your full name.';
            if (value.trim().length < 2) return 'Your name must be at least 2 characters.';
            return '';
        },
        email: (value) => {
            if (!value.trim()) return 'Please enter your email address.';
            if (!EMAIL_PATTERN.test(value.trim())) return 'Please enter a valid email address (e.g. name@example.com).';
            return '';
        },
        address: (value) => {
            if (!value.trim()) return 'Please enter your complete address.';
            if (value.trim().length < 5) return 'Please provide a more complete address.';
            return '';
        },
        activity: (value) => (value ? '' : 'Please select an activity.'),
        club: (value) => (value ? '' : 'Please select your club.'),
        payment_proof: () => {
            if (proofErrorOverride) return proofErrorOverride;
            if (!selectedProofFile) return 'Please upload your proof of payment (JPG, JPEG, PNG, or PDF).';
            return '';
        },
        terms: (_value, input) => (input.checked ? '' : 'You must agree to the Registration Terms and Privacy Policy.'),
    };

    const touched = new Set();

    const validateField = (name) => {
        const input = form.elements[name];
        const wrapper = form.querySelector(`[data-field="${name}"]`);
        const errorEl = document.getElementById(`${name}-error`);
        const message = rules[name](input.value, input);

        wrapper.classList.toggle('is-invalid', Boolean(message));
        wrapper.classList.toggle('is-valid', !message);
        input.setAttribute('aria-invalid', String(Boolean(message)));
        errorEl.textContent = message;

        return !message;
    };

    Object.keys(rules).forEach((name) => {
        const input = form.elements[name];
        if (!input || input.type === 'file') {
            return;
        }
        const isChoice = input.tagName === 'SELECT' || input.type === 'checkbox';

        // Validate on blur first; afterwards give live feedback while typing.
        input.addEventListener('blur', () => {
            if (input.value || isChoice) {
                touched.add(name);
            }
            if (touched.has(name)) {
                validateField(name);
            }
        });
        input.addEventListener(isChoice ? 'change' : 'input', () => {
            if (isChoice) {
                touched.add(name);
            }
            if (touched.has(name)) {
                validateField(name);
            }
        });
    });

    /* Sync active activities & clubs from Phase 2 mock store when present (demo integration). */
    const PORTAL_DATA_KEY = 'lions_portal_data_v1';
    try {
        const rawPortal = localStorage.getItem(PORTAL_DATA_KEY);
        if (rawPortal) {
            const portalData = JSON.parse(rawPortal);
            const actSelect = form.elements.activity;
            const clubSelect = form.elements.club;

            if (Array.isArray(portalData.activities) && actSelect) {
                const activeActs = portalData.activities.filter((a) => a.status === 'Active');
                if (activeActs.length) {
                    actSelect.innerHTML = '<option value="" disabled selected>Select an activity</option>'
                        + activeActs.map((a) => `<option value="${a.slug || a.id}">${a.name}</option>`).join('');
                }
            }
            if (Array.isArray(portalData.clubs) && clubSelect) {
                const activeClubs = portalData.clubs.filter((c) => c.status === 'Active');
                if (activeClubs.length) {
                    clubSelect.innerHTML = '<option value="" disabled selected>Select your club</option>'
                        + activeClubs.map((c) => `<option value="${c.slug || c.id}">${c.name}</option>`).join('');
                }
            }
        }
    } catch {
        // Ignore if localStorage is unavailable
    }

    /* ---------- Two-step flow: Details → Payment ---------- */
    const STEP_FIELDS = {
        1: ['full_name', 'email', 'address', 'activity', 'club'],
        2: ['payment_proof', 'terms'],
    };
    const stepPanels = [...form.querySelectorAll('[data-form-step]')];
    const stepperItems = [...document.querySelectorAll('[data-stepper-item]')];
    const stepper = document.querySelector('[data-stepper]');
    const stepAnnouncer = document.querySelector('[data-step-announcer]');
    const registerCard = form.closest('.register__card');
    let currentStep = 1;

    const updateStepSummary = () => {
        const nameEl = form.querySelector('[data-step-summary-name]');
        const metaEl = form.querySelector('[data-step-summary-meta]');
        if (nameEl) nameEl.textContent = form.elements.full_name.value.trim() || '—';
        if (metaEl) {
            const act = form.elements.activity.selectedIndex > 0 ? form.elements.activity.options[form.elements.activity.selectedIndex].text : '';
            const club = form.elements.club.selectedIndex > 0 ? form.elements.club.options[form.elements.club.selectedIndex].text : '';
            metaEl.textContent = [form.elements.email.value.trim(), act, club].filter(Boolean).join(' · ');
        }
    };

    const goToStep = (step, { focus = true, scroll = true } = {}) => {
        currentStep = step;
        stepPanels.forEach((panel) => {
            const isActive = Number(panel.dataset.formStep) === step;
            panel.hidden = !isActive;
            panel.classList.toggle('is-active', isActive);
        });
        stepperItems.forEach((item) => {
            const itemStep = Number(item.dataset.stepperItem);
            item.classList.toggle('is-current', itemStep === step);
            item.classList.toggle('is-complete', itemStep < step);
            if (itemStep === step) {
                item.setAttribute('aria-current', 'step');
            } else {
                item.removeAttribute('aria-current');
            }
        });
        stepper?.classList.toggle('is-step-2', step === 2);
        if (stepAnnouncer) {
            stepAnnouncer.textContent = step === 1 ? 'Step 1 of 2: Participant Information' : 'Step 2 of 2: Payment Information';
        }
        if (step === 2) {
            updateStepSummary();
        }
        if (scroll && registerCard) {
            const top = registerCard.getBoundingClientRect().top + window.scrollY - 90;
            if (window.scrollY > top) {
                window.scrollTo({ top, behavior: 'smooth' });
            }
        }
        if (focus) {
            const target = step === 1 ? form.elements.full_name : form.querySelector('[data-form-step="2"] .form-section__legend');
            window.setTimeout(() => {
                if (target) {
                    if (!target.matches('input, select, textarea, button')) target.setAttribute('tabindex', '-1');
                    target.focus({ preventScroll: true });
                }
            }, 50);
        }
    };

    /** Validates the given step's fields; returns the first invalid field name or null. */
    const validateStep = (step) => {
        let firstInvalid = null;
        STEP_FIELDS[step].forEach((name) => {
            touched.add(name);
            if (!validateField(name) && !firstInvalid) {
                firstInvalid = name;
            }
        });
        return firstInvalid;
    };

    const focusField = (name) => {
        if (name === 'payment_proof' && uploadZone) {
            uploadZone.focus({ preventScroll: true });
            uploadZone.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        }
        form.elements[name]?.focus();
    };

    const continueToPayment = () => {
        const firstInvalid = validateStep(1);
        if (firstInvalid) {
            focusField(firstInvalid);
            return;
        }
        goToStep(2);
    };

    form.querySelectorAll('[data-step-next]').forEach((btn) => btn.addEventListener('click', continueToPayment));
    form.querySelectorAll('[data-step-back]').forEach((btn) => btn.addEventListener('click', () => goToStep(1)));

    /* Activity cards pre-select the matching activity in the form. */
    document.querySelectorAll('[data-select-activity]').forEach((link) => {
        link.addEventListener('click', () => {
            form.elements.activity.value = link.dataset.selectActivity;
            touched.add('activity');
            validateField('activity');
            if (currentStep !== 1) {
                goToStep(1, { focus: false, scroll: false });
            }
            updateStepSummary();
        });
    });

    const selectedText = (select) => select.options[select.selectedIndex]?.text ?? '';
    const makeReference = () => `LC-${Date.now().toString(36).slice(-4).toUpperCase()}${Math.floor(Math.random() * 900 + 100)}`;

    const submitButton = form.querySelector('[data-submit-button]');
    const backButtons = [...form.querySelectorAll('[data-step-back]')];
    const successDialog = document.getElementById('success-dialog');
    let isSubmitting = false;

    form.addEventListener('submit', (event) => {
        event.preventDefault();

        if (isSubmitting) {
            return;
        }

        // Pressing Enter on Step 1 behaves like "Continue to Payment".
        if (currentStep === 1) {
            continueToPayment();
            return;
        }

        // Re-check Step 1 in case data was changed, then Step 2.
        const invalidStep1 = validateStep(1);
        if (invalidStep1) {
            goToStep(1, { focus: false });
            focusField(invalidStep1);
            return;
        }
        const invalidStep2 = validateStep(2);
        if (invalidStep2) {
            focusField(invalidStep2);
            return;
        }

        // Simulated submission (front-end demo only).
        isSubmitting = true;
        submitButton.disabled = true;
        backButtons.forEach((btn) => { btn.disabled = true; });
        submitButton.classList.add('is-loading');
        submitButton.setAttribute('aria-busy', 'true');
        submitButton.querySelector('.btn__label').textContent = 'Submitting…';

        window.setTimeout(() => {
            const uploadedFileName = selectedProofFile ? selectedProofFile.name : 'receipt-uploaded.png';
            const summary = {
                full_name: form.elements.full_name.value.trim(),
                email: form.elements.email.value.trim(),
                address: form.elements.address.value.trim(),
                activity_val: form.elements.activity.value,
                club_val: form.elements.club.value,
                activity: selectedText(form.elements.activity),
                club: selectedText(form.elements.club),
                payment_proof: uploadedFileName,
                reference: makeReference(),
            };

            // Sync newly submitted participant to Phase 2 mock store (UI demo only).
            try {
                const rawPortal = localStorage.getItem(PORTAL_DATA_KEY);
                if (rawPortal) {
                    const portalData = JSON.parse(rawPortal);
                    const matchedAct = (portalData.activities || []).find((a) => a.slug === summary.activity_val || a.id === summary.activity_val || a.name === summary.activity);
                    const matchedClub = (portalData.clubs || []).find((c) => c.slug === summary.club_val || c.id === summary.club_val || c.name === summary.club);
                    const today = new Date().toISOString().slice(0, 10);
                    portalData.participants = portalData.participants || [];
                    portalData.participants.unshift({
                        id: summary.reference,
                        fullName: summary.full_name,
                        email: summary.email,
                        address: summary.address,
                        activityId: matchedAct ? matchedAct.id : 'ACT-001',
                        clubId: matchedClub ? matchedClub.id : 'CLB-001',
                        paymentStatus: 'Pending',
                        attendanceStatus: 'Not Checked In',
                        registeredAt: today,
                        payment: {
                            amount: 1500,
                            method: 'Bank Transfer / QR Code',
                            reference: `PAY-${summary.reference}`,
                            submittedAt: `${today} (Web)`,
                            receiptFile: uploadedFileName,
                        },
                    });
                    localStorage.setItem(PORTAL_DATA_KEY, JSON.stringify(portalData));
                }
            } catch {
                // Ignore demo sync errors
            }

            Object.entries(summary).forEach(([key, value]) => {
                successDialog.querySelectorAll(`[data-summary="${key}"]`).forEach((el) => {
                    el.textContent = value;
                });
            });

            submitButton.disabled = false;
            backButtons.forEach((btn) => { btn.disabled = false; });
            submitButton.classList.remove('is-loading');
            submitButton.removeAttribute('aria-busy');
            submitButton.querySelector('.btn__label').textContent = 'Submit Registration';
            isSubmitting = false;

            form.reset();
            clearProofFile(false);
            touched.clear();
            form.querySelectorAll('[data-field]').forEach((field) => field.classList.remove('is-valid', 'is-invalid'));
            form.querySelectorAll('[aria-invalid]').forEach((input) => input.removeAttribute('aria-invalid'));
            goToStep(1, { focus: false, scroll: false });

            openDialog(successDialog);
        }, 900);
    });
})();
