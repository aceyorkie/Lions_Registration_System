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
            markReveal('.raffle__stage', 'left', 0);
            markReveal('.raffle__panel', 'right', 80);
            markReveal('.raffle__stat', 'up', 70);
            markReveal('.activities__grid', 'up', 0);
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

    /* ---------- Activities horizontal navigation (left / right arrows) ---------- */
    const activitiesTrack = document.querySelector('[data-activities-grid]');
    const activitiesPrevBtn = document.querySelector('[data-activities-prev]');
    const activitiesNextBtn = document.querySelector('[data-activities-next]');
    const activitiesCounter = document.querySelector('[data-activities-counter]');

    if (activitiesTrack && activitiesPrevBtn && activitiesNextBtn) {
        const cards = [...activitiesTrack.querySelectorAll('.activity-card')];
        const pad2 = (n) => String(n).padStart(2, '0');

        const getMetrics = () => {
            const first = cards[0];
            if (!first) {
                return { step: activitiesTrack.clientWidth || 1, gap: 0, visibleCount: 1 };
            }
            const styles = window.getComputedStyle(activitiesTrack);
            const gap = parseFloat(styles.columnGap || styles.gap || '0') || 0;
            const second = cards[1];
            const step = second
                ? Math.max(1, second.offsetLeft - first.offsetLeft)
                : Math.max(1, first.offsetWidth + gap);
            const visibleCount = Math.max(1, Math.min(cards.length, Math.round((activitiesTrack.clientWidth + gap) / step)));
            return { step, gap, visibleCount };
        };

        const syncControls = () => {
            const maxScroll = Math.max(0, activitiesTrack.scrollWidth - activitiesTrack.clientWidth);
            const { step, visibleCount } = getMetrics();

            activitiesPrevBtn.disabled = activitiesTrack.scrollLeft <= 2;
            activitiesNextBtn.disabled = activitiesTrack.scrollLeft >= maxScroll - 2;

            if (activitiesCounter && cards.length > 0) {
                const firstIdx = Math.min(
                    Math.max(0, cards.length - visibleCount),
                    Math.max(0, Math.round(activitiesTrack.scrollLeft / step)),
                );
                const lastIdx = Math.min(cards.length - 1, firstIdx + visibleCount - 1);
                activitiesCounter.textContent = visibleCount === 1
                    ? `${pad2(firstIdx + 1)} / ${pad2(cards.length)}`
                    : `${pad2(firstIdx + 1)}–${pad2(lastIdx + 1)} / ${pad2(cards.length)}`;
            }
        };

        const scrollByStep = (direction) => {
            const { step } = getMetrics();
            activitiesTrack.scrollBy({
                left: direction * step,
                behavior: prefersReducedMotion ? 'auto' : 'smooth',
            });
        };

        activitiesPrevBtn.addEventListener('click', () => scrollByStep(-1));
        activitiesNextBtn.addEventListener('click', () => scrollByStep(1));

        let scrollRaf = 0;
        activitiesTrack.addEventListener('scroll', () => {
            if (scrollRaf) return;
            scrollRaf = window.requestAnimationFrame(() => {
                scrollRaf = 0;
                syncControls();
            });
        }, { passive: true });

        window.addEventListener('resize', syncControls, { passive: true });
        syncControls();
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
    const MOBILE_PATTERN = /^[0-9+\-\s()]{7,25}$/;
    const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'pdf'];
    const ALLOWED_MIMES = ['image/jpeg', 'image/png', 'application/pdf'];
    const MAX_UPLOAD_MB = Number(form.dataset.maxUploadMb) || 5;
    const MAX_UPLOAD_BYTES = MAX_UPLOAD_MB * 1024 * 1024;

    /* ---------- Copy bank account number ---------- */
    form.querySelectorAll('[data-copy-account]').forEach((copyBtn) => {
        const accountNumberEl = copyBtn.closest('.pay-details__acct')?.querySelector('[data-account-number]');
        if (!accountNumberEl) return;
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
    });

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

    /* ---------- Cascading Philippine Address Dropdowns (Region → Province → City/Municipality) ---------- */
    const phLocations = window.__PH_LOCATIONS__ || {};
    const regionSelect = form.querySelector('[data-ph-region]');
    const provinceSelect = form.querySelector('[data-ph-province]');
    const citySelect = form.querySelector('[data-ph-city]');

    const populateSelect = (selectEl, items, placeholder) => {
        if (!selectEl) return;
        selectEl.innerHTML = '';
        const placeholderOpt = document.createElement('option');
        placeholderOpt.value = '';
        placeholderOpt.disabled = true;
        placeholderOpt.selected = true;
        placeholderOpt.textContent = placeholder;
        selectEl.appendChild(placeholderOpt);

        items.forEach((name) => {
            const opt = document.createElement('option');
            opt.value = name;
            opt.textContent = name;
            selectEl.appendChild(opt);
        });
        selectEl.disabled = items.length === 0;
    };

    const clearFieldValidationState = (name) => {
        touched.delete(name);
        const wrapper = form.querySelector(`[data-field="${name}"]`);
        const input = form.elements[name];
        const errorEl = document.getElementById(`${name}-error`);
        if (wrapper) wrapper.classList.remove('is-valid', 'is-invalid');
        if (input) input.removeAttribute('aria-invalid');
        if (errorEl) errorEl.textContent = '';
    };

    const resetLocationDropdowns = () => {
        populateSelect(provinceSelect, [], 'Select region first');
        populateSelect(citySelect, [], 'Select province first');
    };

    if (regionSelect && provinceSelect && citySelect) {
        regionSelect.addEventListener('change', () => {
            const region = regionSelect.value;
            const provinces = region && phLocations[region] ? Object.keys(phLocations[region]) : [];
            populateSelect(provinceSelect, provinces, provinces.length ? 'Select your province' : 'Select region first');
            populateSelect(citySelect, [], 'Select province first');
            clearFieldValidationState('province');
            clearFieldValidationState('city');
        });

        provinceSelect.addEventListener('change', () => {
            const region = regionSelect.value;
            const province = provinceSelect.value;
            const cities = region && province && phLocations[region]?.[province] ? phLocations[region][province] : [];
            populateSelect(citySelect, cities, cities.length ? 'Select your city / municipality' : 'Select province first');
            clearFieldValidationState('city');
        });
    }

    const getSelectedShirtCategory = () => form.querySelector('[data-shirt-category-input]:checked')?.value || '';
    const getSelectedShirtCategoryLabel = () => form.querySelector('[data-shirt-category-input]:checked')?.dataset?.shirtCategoryLabel || '';
    const getSelectedShirtSize = () => form.querySelector('[data-shirt-size-input]:checked:not(:disabled)')?.value || '';

    /** Validation rules: each returns an error message or an empty string. */
    const rules = {
        full_name: (value) => {
            if (!value.trim()) return 'Please enter your full name.';
            if (value.trim().length < 2) return 'Your name must be at least 2 characters.';
            return '';
        },
        mobile_number: (value) => {
            if (!value.trim()) return 'Please enter your mobile number.';
            if (!MOBILE_PATTERN.test(value.trim())) return 'Please enter a valid mobile number (e.g. 0917 123 4567).';
            return '';
        },
        email: (value) => {
            if (!value.trim()) return 'Please enter your email address.';
            if (!EMAIL_PATTERN.test(value.trim())) return 'Please enter a valid email address (e.g. name@example.com).';
            return '';
        },
        region: (value) => (value ? '' : 'Please select your region.'),
        province: (value) => (value ? '' : 'Please select your province.'),
        city: (value) => (value ? '' : 'Please select your city or municipality.'),
        barangay: (value) => (value.trim().length <= 120 ? '' : 'Barangay must not exceed 120 characters.'),
        club: (value) => (value ? '' : 'Please select your club.'),
        shirt_category: () => (getSelectedShirtCategory() ? '' : 'Please select Male or Female shirt fit.'),
        shirt_size: () => {
            if (!getSelectedShirtCategory()) return 'Please select Male or Female shirt fit first.';
            return getSelectedShirtSize() ? '' : 'Please select your shirt size.';
        },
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
        const value = name === 'shirt_category'
            ? getSelectedShirtCategory()
            : (name === 'shirt_size' ? getSelectedShirtSize() : (input?.value ?? ''));
        const message = rules[name](value, input);

        if (wrapper) {
            wrapper.classList.toggle('is-invalid', Boolean(message));
            wrapper.classList.toggle('is-valid', !message);
        }
        if (input instanceof Element) {
            input.setAttribute('aria-invalid', String(Boolean(message)));
        }
        if (errorEl) {
            errorEl.textContent = message;
        }

        return !message;
    };

    Object.keys(rules).forEach((name) => {
        if (name === 'shirt_category' || name === 'shirt_size') {
            return;
        }
        const input = form.elements[name];
        if (!input || !(input instanceof Element) || input.type === 'file') {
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

    /* ---------- Shirt category & size selection (category-locked) ---------- */
    const shirtCategoryInputs = [...form.querySelectorAll('[data-shirt-category-input]')];
    const shirtCards = [...form.querySelectorAll('[data-shirt-card]')];
    const shirtSizeGroups = [...form.querySelectorAll('[data-shirt-size-group]')];
    const shirtSizePrompt = form.querySelector('[data-shirt-size-prompt]');
    const shirtSizeHint = form.querySelector('[data-shirt-size-hint]');
    const shirtPreviewDialog = document.getElementById('shirt-preview-dialog');
    const shirtModalImg = shirtPreviewDialog?.querySelector('[data-shirt-modal-img]');
    const shirtModalTitle = shirtPreviewDialog?.querySelector('[data-shirt-modal-title]');
    const shirtModalSub = shirtPreviewDialog?.querySelector('[data-shirt-modal-sub]');
    let activeShirtCategory = '';

    const syncShirtSizePanels = ({ clearSelectionOnChange = false } = {}) => {
        const selectedCategory = getSelectedShirtCategory();
        const categoryChanged = clearSelectionOnChange && activeShirtCategory !== selectedCategory;
        activeShirtCategory = selectedCategory;

        shirtCards.forEach((card) => {
            card.classList.toggle('is-selected', card.dataset.shirtCard === selectedCategory);
        });

        if (shirtSizePrompt) {
            shirtSizePrompt.hidden = Boolean(selectedCategory);
        }

        if (shirtSizeHint) {
            const label = getSelectedShirtCategoryLabel();
            shirtSizeHint.textContent = label
                ? `Showing ${label} Fit sizes (chest × length)`
                : 'Choose Male or Female fit above first';
        }

        shirtSizeGroups.forEach((group) => {
            const isMatch = Boolean(selectedCategory) && group.dataset.shirtSizeGroup === selectedCategory;
            group.hidden = !isMatch;
            group.querySelectorAll('[data-shirt-size-input]').forEach((radio) => {
                radio.disabled = !isMatch;
                if (!isMatch || categoryChanged) {
                    radio.checked = false;
                }
            });
        });

        if (categoryChanged) {
            clearFieldValidationState('shirt_size');
        }
    };

    const resetShirtSelection = () => {
        activeShirtCategory = '';
        shirtCategoryInputs.forEach((radio) => { radio.checked = false; });
        syncShirtSizePanels({ clearSelectionOnChange: true });
    };

    shirtCategoryInputs.forEach((radio) => {
        radio.addEventListener('change', () => {
            syncShirtSizePanels({ clearSelectionOnChange: true });
            touched.add('shirt_category');
            validateField('shirt_category');
        });
    });

    form.querySelectorAll('[data-shirt-size-input]').forEach((radio) => {
        radio.addEventListener('change', () => {
            touched.add('shirt_size');
            validateField('shirt_size');
        });
    });

    form.querySelectorAll('[data-shirt-preview]').forEach((btn) => {
        btn.addEventListener('click', (event) => {
            event.preventDefault();
            event.stopPropagation();
            if (!shirtPreviewDialog) return;
            if (shirtModalImg) {
                shirtModalImg.src = btn.dataset.shirtPreviewSrc || '';
                shirtModalImg.alt = btn.dataset.shirtPreviewTitle || 'Event shirt mockup preview';
            }
            if (shirtModalTitle) {
                shirtModalTitle.textContent = btn.dataset.shirtPreviewTitle || 'Official Event Shirt';
            }
            if (shirtModalSub) {
                shirtModalSub.textContent = btn.dataset.shirtPreviewSub || '';
            }
            openDialog(shirtPreviewDialog);
        });
    });

    syncShirtSizePanels();

    /* ---------- Four-step flow: Details → Activities (Optional) → Shirt Size → Payment ---------- */
    const STEP_FIELDS = {
        1: ['full_name', 'mobile_number', 'email', 'region', 'province', 'city', 'barangay', 'club', 'terms'],
        2: [],
        3: ['shirt_category', 'shirt_size'],
        4: ['payment_proof'],
    };
    const STEP_LABELS = {
        1: 'Step 1 of 4: Participant Information',
        2: 'Step 2 of 4: Selected Activities (Optional)',
        3: 'Step 3 of 4: Event Shirt Selection',
        4: 'Step 4 of 4: Payment Information',
    };
    const stepPanels = [...form.querySelectorAll('[data-form-step]')];
    const stepperItems = [...document.querySelectorAll('[data-stepper-item]')];
    const stepperLines = [...document.querySelectorAll('[data-stepper-line]')];
    const stepAnnouncer = document.querySelector('[data-step-announcer]');
    const registerCard = form.closest('.register__card');
    let currentStep = 1;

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
        stepperLines.forEach((line) => {
            const lineStep = Number(line.dataset.stepperLine);
            line.classList.toggle('is-filled', step > lineStep);
        });
        if (stepAnnouncer) {
            stepAnnouncer.textContent = STEP_LABELS[step] || '';
        }
        if (scroll && registerCard) {
            const top = registerCard.getBoundingClientRect().top + window.scrollY - 90;
            if (window.scrollY > top) {
                window.scrollTo({ top, behavior: 'smooth' });
            }
        }
        if (focus) {
            const target = step === 1
                ? form.elements.full_name
                : form.querySelector(`[data-form-step="${step}"] .form-section__legend`);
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
        (STEP_FIELDS[step] || []).forEach((name) => {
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
        if (name === 'shirt_category') {
            const target = form.querySelector('[data-shirt-category-input]');
            target?.focus();
            form.querySelector('[data-field="shirt_category"]')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        }
        if (name === 'shirt_size') {
            const target = form.querySelector('[data-shirt-size-input]:not(:disabled)')
                || form.querySelector('[data-shirt-category-input]');
            target?.focus();
            form.querySelector('[data-field="shirt_size"]')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        }
        const el = form.elements[name];
        if (el instanceof HTMLElement) {
            el.focus();
        }
    };

    const advanceStep = () => {
        if (currentStep === 1) {
            const firstInvalid = validateStep(1);
            if (firstInvalid) {
                focusField(firstInvalid);
                return;
            }
            goToStep(2);
            return;
        }
        if (currentStep === 2) {
            goToStep(3);
            return;
        }
        if (currentStep === 3) {
            const firstInvalid = validateStep(3);
            if (firstInvalid) {
                focusField(firstInvalid);
                return;
            }
            goToStep(4);
        }
    };

    form.querySelectorAll('[data-step-next]').forEach((btn) => btn.addEventListener('click', advanceStep));
    form.querySelectorAll('[data-step-skip]').forEach((btn) => btn.addEventListener('click', () => goToStep(3)));
    form.querySelectorAll('[data-step-back]').forEach((btn) => btn.addEventListener('click', () => goToStep(Math.max(1, currentStep - 1))));

    /* Activity cards pre-select the matching activity checkbox in the form. */
    document.querySelectorAll('[data-select-activity]').forEach((link) => {
        link.addEventListener('click', () => {
            const targetId = String(link.dataset.selectActivity || '');
            const checkbox = form.querySelector(`[data-activity-checkbox][value="${CSS.escape(targetId)}"]`);
            if (checkbox) {
                checkbox.checked = true;
            }
            if (currentStep !== 1) {
                goToStep(1, { focus: false, scroll: false });
            }
        });
    });

    const submitButton = form.querySelector('[data-submit-button]');
    const backButtons = [...form.querySelectorAll('[data-step-back]')];
    const successDialog = document.getElementById('success-dialog');
    let isSubmitting = false;

    const showServerFieldError = (name, message) => {
        const input = form.elements[name];
        const wrapper = form.querySelector(`[data-field="${name}"]`);
        const errorEl = document.getElementById(`${name}-error`);
        if (wrapper) {
            wrapper.classList.add('is-invalid');
            wrapper.classList.remove('is-valid');
        }
        if (input instanceof Element) {
            input.setAttribute('aria-invalid', 'true');
        }
        if (errorEl) {
            errorEl.textContent = message;
        }
    };

    const resetSubmittingState = () => {
        submitButton.disabled = false;
        backButtons.forEach((btn) => { btn.disabled = false; });
        submitButton.classList.remove('is-loading');
        submitButton.removeAttribute('aria-busy');
        submitButton.querySelector('.btn__label').textContent = 'Submit Registration';
        isSubmitting = false;
    };

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        if (isSubmitting) {
            return;
        }

        // Pressing Enter on Steps 1–3 advances to the next step.
        if (currentStep < 4) {
            advanceStep();
            return;
        }

        // Re-check Step 1 (Details), Step 3 (Shirt Size), then Step 4 (Payment).
        const invalidStep1 = validateStep(1);
        if (invalidStep1) {
            goToStep(1, { focus: false });
            focusField(invalidStep1);
            return;
        }
        const invalidStep3 = validateStep(3);
        if (invalidStep3) {
            goToStep(3, { focus: false });
            focusField(invalidStep3);
            return;
        }
        const invalidStep4 = validateStep(4);
        if (invalidStep4) {
            focusField(invalidStep4);
            return;
        }

        isSubmitting = true;
        submitButton.disabled = true;
        backButtons.forEach((btn) => { btn.disabled = true; });
        submitButton.classList.add('is-loading');
        submitButton.setAttribute('aria-busy', 'true');
        submitButton.querySelector('.btn__label').textContent = 'Submitting…';

        try {
            const formData = new FormData(form);
            if (selectedProofFile) {
                formData.set('payment_proof', selectedProofFile, selectedProofFile.name);
            }

            const response = await fetch(form.getAttribute('action') || '/register', {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: formData,
            });

            const payload = await response.json().catch(() => ({}));

            if (response.status === 422 && payload.errors) {
                let firstErrorField = null;
                let targetErrorStep = 4;

                Object.entries(payload.errors).forEach(([field, messages]) => {
                    const baseField = field.startsWith('activities') ? 'activities' : field;
                    const msg = Array.isArray(messages) ? messages[0] : String(messages);
                    showServerFieldError(baseField, msg);
                    if (!firstErrorField) {
                        firstErrorField = baseField;
                    }
                    if (STEP_FIELDS[1].includes(baseField)) {
                        targetErrorStep = 1;
                    } else if (baseField === 'activities' && targetErrorStep > 2) {
                        targetErrorStep = 2;
                    } else if (STEP_FIELDS[3].includes(baseField) && targetErrorStep > 3) {
                        targetErrorStep = 3;
                    }
                });

                resetSubmittingState();

                if (targetErrorStep !== currentStep) {
                    goToStep(targetErrorStep, { focus: false });
                }
                if (firstErrorField) {
                    focusField(firstErrorField);
                }
                return;
            }

            if (!response.ok || !payload.registration) {
                throw new Error(payload.message || 'Unable to submit registration right now. Please try again.');
            }

            const summary = payload.registration;

            Object.entries(summary).forEach(([key, value]) => {
                successDialog.querySelectorAll(`[data-summary="${key}"]`).forEach((el) => {
                    el.textContent = value;
                });
            });

            resetSubmittingState();

            form.reset();
            resetLocationDropdowns();
            resetShirtSelection();
            clearProofFile(false);
            touched.clear();
            form.querySelectorAll('[data-field]').forEach((field) => field.classList.remove('is-valid', 'is-invalid'));
            form.querySelectorAll('[aria-invalid]').forEach((input) => input.removeAttribute('aria-invalid'));
            goToStep(1, { focus: false, scroll: false });

            openDialog(successDialog);
        } catch (error) {
            resetSubmittingState();
            showServerFieldError('payment_proof', error.message || 'Submission failed. Please try again.');
            focusField('payment_proof');
        }
    });

    /* ---------- Mobile registration guide toggle ---------- */
    const guideToggle = document.querySelector('[data-register-guide-toggle]');
    const guidePanel = document.querySelector('[data-register-guide-panel]');

    if (guideToggle && guidePanel) {
        guideToggle.addEventListener('click', () => {
            const isExpanded = guideToggle.getAttribute('aria-expanded') === 'true';
            guideToggle.setAttribute('aria-expanded', String(!isExpanded));
            guidePanel.classList.toggle('is-open', !isExpanded);
        });
    }
})();
