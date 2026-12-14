/**
 * Lions Club Management Portal — UI Interactions & Module Controllers (Phase 2)
 */
(() => {
    'use strict';

    const Store = window.LionsPortal;
    const Charts = window.LionsCharts;
    if (!Store) return;

    const $ = (sel, root = document) => root.querySelector(sel);
    const $$ = (sel, root = document) => [...root.querySelectorAll(sel)];
    const esc = Store.escapeHtml;
    const fmt = Store.formatNumber;

    /* ======================================================================
       REUSABLE TABLE PAGINATION HELPER
       ====================================================================== */
    const createPaginator = (tbodySelector, options = {}) => {
        const pageSizes = options.pageSizes || [5, 10, 25, 50];
        let pageSize = options.pageSize || pageSizes[0];
        let currentPage = 1;
        let lastItems = [];
        let lastRenderSlice = null;

        const getBar = () => {
            const tbody = typeof tbodySelector === 'string' ? $(tbodySelector) : tbodySelector;
            if (!tbody) return null;
            const wrap = tbody.closest('.p-table-wrap') || tbody.closest('table');
            if (!wrap || !wrap.parentElement) return null;
            let bar = wrap.nextElementSibling;
            if (!bar || !bar.classList.contains('p-pagination')) {
                bar = document.createElement('div');
                bar.className = 'p-pagination';
                bar.setAttribute('role', 'navigation');
                bar.setAttribute('aria-label', 'Table pagination');
                wrap.insertAdjacentElement('afterend', bar);
            }
            return bar;
        };

        const buildPageList = (page, totalPages) => {
            if (totalPages <= 7) {
                return Array.from({ length: totalPages }, (_, i) => i + 1);
            }
            const pages = [1];
            const start = Math.max(2, page - 1);
            const end = Math.min(totalPages - 1, page + 1);
            if (start > 2) pages.push('…');
            for (let i = start; i <= end; i++) pages.push(i);
            if (end < totalPages - 1) pages.push('…');
            pages.push(totalPages);
            return pages;
        };

        const draw = () => {
            if (!lastRenderSlice) return;
            const total = lastItems.length;
            const totalPages = Math.max(1, Math.ceil(total / pageSize));
            if (currentPage > totalPages) currentPage = totalPages;
            if (currentPage < 1) currentPage = 1;

            const startIdx = (currentPage - 1) * pageSize;
            const endIdx = Math.min(total, startIdx + pageSize);
            lastRenderSlice(lastItems.slice(startIdx, endIdx));

            const bar = getBar();
            if (!bar) return;

            const from = total === 0 ? 0 : startIdx + 1;
            const pageButtons = buildPageList(currentPage, totalPages).map((entry) => {
                if (entry === '…') {
                    return '<span class="p-page-ellipsis" aria-hidden="true">…</span>';
                }
                const active = entry === currentPage ? ' is-active' : '';
                const currentAttr = entry === currentPage ? ' aria-current="page"' : '';
                return `<button type="button" class="p-page-btn${active}" data-page="${entry}"${currentAttr}>${entry}</button>`;
            }).join('');

            const sizeOptions = pageSizes.map((s) => `<option value="${s}"${s === pageSize ? ' selected' : ''}>${s}</option>`).join('');

            bar.innerHTML = `
                <div class="p-pagination__left">
                    <label class="p-pagination__size">
                        <span>Rows</span>
                        <select data-page-size aria-label="Rows per page">${sizeOptions}</select>
                    </label>
                </div>
                <div class="p-pagination__controls">
                    <button type="button" class="p-page-btn" data-page="${currentPage - 1}"${currentPage <= 1 ? ' disabled' : ''}>Prev</button>
                    ${pageButtons}
                    <button type="button" class="p-page-btn" data-page="${currentPage + 1}"${currentPage >= totalPages ? ' disabled' : ''}>Next</button>
                </div>
            `;

            $$('[data-page]', bar).forEach((btn) => {
                btn.addEventListener('click', () => {
                    const next = Number(btn.dataset.page);
                    if (!Number.isNaN(next) && next >= 1 && next <= totalPages && next !== currentPage) {
                        currentPage = next;
                        draw();
                    }
                });
            });

            $('[data-page-size]', bar)?.addEventListener('change', (e) => {
                pageSize = Number(e.target.value) || pageSizes[0];
                currentPage = 1;
                draw();
            });
        };

        return {
            render: (items, renderSlice) => {
                lastItems = Array.isArray(items) ? items : [];
                lastRenderSlice = renderSlice;
                draw();
            },
            reset: () => {
                currentPage = 1;
            },
        };
    };

    /* ======================================================================
       SHARED DIALOGS, POPOVERS & SHELL CONTROLS
       ====================================================================== */
    const openDialog = (dialog) => {
        if (!dialog) return;
        if (!dialog.open) dialog.showModal();
    };
    const closeDialog = (dialog) => {
        if (dialog && dialog.open) dialog.close();
    };

    const bindDialogs = () => {
        $$('dialog').forEach((dialog) => {
            dialog.addEventListener('click', (e) => {
                if (e.target === dialog) closeDialog(dialog);
            });
            $$('[data-close-dialog]', dialog).forEach((btn) => {
                btn.addEventListener('click', () => closeDialog(dialog));
            });
        });
        $$('[data-open-dialog]').forEach((trigger) => {
            trigger.addEventListener('click', () => openDialog(document.getElementById(trigger.dataset.openDialog)));
        });
    };

    const initShell = (session) => {
        const shell = $('[data-portal-shell]');
        if (!shell) return;

        // Populate profile & role indicators
        const roleLabel = session.role === 'admin' ? 'Admin · Full Access' : `Council · ${session.council || 'Limited'}`;
        $$('[data-user-name]').forEach((el) => { el.textContent = session.name; });
        $$('[data-user-email]').forEach((el) => { el.textContent = session.email; });
        $$('[data-user-initials]').forEach((el) => { el.textContent = session.initials; });
        $$('[data-user-role-label]').forEach((el) => { el.textContent = roleLabel; });
        $$('[data-user-role-badge]').forEach((el) => {
            el.textContent = session.role === 'admin' ? 'Administrator' : 'Council User';
            el.className = `p-badge ${session.role === 'admin' ? 'p-badge--blue' : 'p-badge--yellow'}`;
        });

        // Mobile sidebar drawer
        $$('[data-sidebar-open]').forEach((btn) => btn.addEventListener('click', () => shell.classList.add('is-sidebar-open')));
        $$('[data-sidebar-close]').forEach((btn) => btn.addEventListener('click', () => shell.classList.remove('is-sidebar-open')));

        // Expandable sidebar menu groups
        $$('[data-sidebar-group-toggle]').forEach((toggleBtn) => {
            toggleBtn.addEventListener('click', () => {
                const key = toggleBtn.dataset.sidebarGroupToggle;
                const group = $(`[data-sidebar-group="${key}"]`);
                const submenu = $(`[data-sidebar-submenu="${key}"]`);
                if (!group || !submenu) return;
                const willOpen = submenu.hidden;
                submenu.hidden = !willOpen;
                group.classList.toggle('is-open', willOpen);
                toggleBtn.setAttribute('aria-expanded', String(willOpen));
            });
        });

        // Popovers (Notifications & Profile)
        const closeAllPopovers = () => {
            $$('[data-popover-panel]').forEach((p) => { p.hidden = true; });
            $$('[data-popover-trigger]').forEach((t) => t.setAttribute('aria-expanded', 'false'));
        };
        $$('[data-popover-trigger]').forEach((trigger) => {
            trigger.addEventListener('click', (e) => {
                e.stopPropagation();
                const name = trigger.dataset.popoverTrigger;
                const panel = $(`[data-popover-panel="${name}"]`);
                const willOpen = panel.hidden;
                closeAllPopovers();
                if (willOpen) {
                    panel.hidden = false;
                    trigger.setAttribute('aria-expanded', 'true');
                }
            });
        });
        document.addEventListener('click', (e) => {
            if (!e.target.closest('[data-popover]')) closeAllPopovers();
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeAllPopovers();
                shell.classList.remove('is-sidebar-open');
            }
        });

        // Database-backed Notifications (scoped per authenticated user & role on backend)
        const notifCsrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        let notifState = window.__PORTAL_NOTIFICATIONS__ || {
            notifications: [],
            unreadCount: 0,
            pendingPaymentsCount: 0,
            endpoints: {
                index: '/portal/notifications',
                markAllRead: '/portal/notifications/mark-all-read',
            },
        };
        let isLoadingNotifs = false;

        const renderNotifications = () => {
            const list = $('[data-notif-list]');
            const countEl = $('[data-notif-count]');
            const visible = Array.isArray(notifState.notifications) ? notifState.notifications : [];
            const unread = Number(notifState.unreadCount ?? visible.filter((n) => n.unread).length) || 0;

            if (countEl) {
                countEl.textContent = unread;
                countEl.hidden = unread === 0;
            }
            if (list) {
                list.innerHTML = visible.length
                    ? visible.map((n) => {
                        const stamp = n.timeAgo || n.createdAt || '';
                        const subline = [n.meta, stamp].filter(Boolean).join(' · ');
                        return `
                            <li class="notif-item${n.unread ? ' is-unread' : ''}" data-notif-id="${esc(n.id)}" data-notif-url="${esc(n.url || '')}" data-notif-read-url="${esc(n.markReadUrl || '')}" style="cursor:pointer;">
                                <span class="notif-item__dot"></span>
                                <div>
                                    <strong>${esc(n.title)}</strong>
                                    <span title="${esc(n.createdAt || '')}">${esc(subline)}</span>
                                </div>
                            </li>
                        `;
                    }).join('')
                    : '<li class="notif-empty">No notifications right now.</li>';

                $$('.notif-item[data-notif-id]', list).forEach((item) => {
                    item.addEventListener('click', async () => {
                        const readUrl = item.dataset.notifReadUrl;
                        const targetUrl = item.dataset.notifUrl;
                        const isUnreadItem = item.classList.contains('is-unread');

                        if (isUnreadItem && readUrl) {
                            try {
                                const res = await fetch(readUrl, {
                                    method: 'PATCH',
                                    headers: {
                                        Accept: 'application/json',
                                        'X-CSRF-TOKEN': notifCsrf,
                                        'X-Requested-With': 'XMLHttpRequest',
                                    },
                                });
                                if (res.ok) {
                                    const fresh = await res.json();
                                    if (fresh && Array.isArray(fresh.notifications)) {
                                        notifState = fresh;
                                        renderNotifications();
                                    }
                                }
                            } catch {
                                // Ignore transient failure
                            }
                        }

                        if (targetUrl) {
                            window.location.href = targetUrl;
                        }
                    });
                });
            }

            // Sidebar pending payments badge (Admin only, backed by database count)
            const pendingCount = Number(notifState.pendingPaymentsCount) || 0;
            const badge = $('[data-sidebar-badge="pending-payments"]');
            if (badge) {
                badge.textContent = pendingCount;
                badge.hidden = pendingCount === 0;
            }
        };

        const fetchNotifications = async () => {
            const url = notifState.endpoints?.index || '/portal/notifications';
            if (isLoadingNotifs) return;
            isLoadingNotifs = true;
            try {
                const response = await fetch(url, {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });
                if (response.ok) {
                    const fresh = await response.json();
                    if (fresh && Array.isArray(fresh.notifications)) {
                        notifState = fresh;
                        renderNotifications();
                    }
                }
            } catch {
                // Retain existing state on transient errors
            } finally {
                isLoadingNotifs = false;
            }
        };

        renderNotifications();

        $('[data-popover-trigger="notifications"]')?.addEventListener('click', () => {
            fetchNotifications();
        });

        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) fetchNotifications();
        });

        const markReadBtn = $('[data-notif-mark-read]');
        if (markReadBtn) {
            markReadBtn.addEventListener('click', async () => {
                const url = notifState.endpoints?.markAllRead || '/portal/notifications/mark-all-read';
                try {
                    const response = await fetch(url, {
                        method: 'POST',
                        headers: {
                            Accept: 'application/json',
                            'X-CSRF-TOKEN': notifCsrf,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    });
                    if (response.ok) {
                        const fresh = await response.json();
                        if (fresh && Array.isArray(fresh.notifications)) {
                            notifState = fresh;
                            renderNotifications();
                        }
                        Store.toast('All notifications marked as read.');
                    }
                } catch {
                    Store.toast('Unable to mark notifications as read right now.', 'error');
                }
            });
        }

        // Logout via Laravel session POST form
        $$('[data-portal-logout]').forEach((btn) => {
            btn.addEventListener('click', () => {
                Store.clearSession();
                const logoutForm = $('#portal-logout-form');
                if (logoutForm) {
                    logoutForm.submit();
                    return;
                }
                window.location.href = document.body.dataset.loginUrl;
            });
        });

        return { refreshChrome: renderNotifications };
    };

    /* ======================================================================
       PAGE: LOGIN (Centralized for Admin & Council — no role dropdown)
       ====================================================================== */
    const initLogin = () => {
        const form = $('#portal-login-form');
        const emailInput = $('#login-email');
        const passInput = $('#login-password');
        const errorBox = $('#login-error');
        const errorText = $('[data-login-error-text]');

        const togglePwd = $('[data-toggle-password]');
        if (togglePwd && passInput) {
            togglePwd.addEventListener('click', () => {
                const show = passInput.type === 'password';
                passInput.type = show ? 'text' : 'password';
                togglePwd.classList.toggle('is-visible', show);
            });
        }

        $$('[data-fill-demo]').forEach((card) => {
            card.addEventListener('click', () => {
                const role = card.dataset.fillDemo;
                emailInput.value = card.dataset.demoEmail || (role === 'admin' ? 'admin@lionsclub.org' : 'council.a@lionsclub.org');
                passInput.value = card.dataset.demoPassword || 'password123';
                errorBox.hidden = true;
                emailInput.focus();
                Store.toast(`Filled ${role === 'admin' ? 'Admin' : 'Council'} sample credentials. Click Sign In to continue.`);
            });
        });

        if (form) {
            form.addEventListener('submit', (e) => {
                const email = emailInput.value.trim();
                const pass = passInput.value;

                if (!email || !pass) {
                    e.preventDefault();
                    errorText.textContent = 'Please enter both your email address and password.';
                    errorBox.hidden = false;
                }
            });
        }

        const forgotForm = $('#forgot-password-form');
        if (forgotForm) {
            forgotForm.addEventListener('submit', (e) => {
                e.preventDefault();
                closeDialog($('#forgot-password-dialog'));
                forgotForm.reset();
                Store.toast('Demo: If this email exists, a reset link would be sent.', 'success');
            });
        }
    };

    /* ======================================================================
       PAGE: DASHBOARD OVERVIEW (Admin Full + Council Limited)
       ====================================================================== */
    const initDashboard = (session) => {
        const data = Store.loadData();
        const actMap = Object.fromEntries(data.activities.map((a) => [a.id, a.name]));
        const clubMap = Object.fromEntries(data.clubs.map((c) => [c.id, c.name]));

        const setKpi = (key, value) => {
            $$(`[data-kpi="${key}"]`).forEach((el) => { el.textContent = value; });
        };
        const setMeta = (key, value) => {
            $$(`[data-kpi-meta="${key}"]`).forEach((el) => { el.textContent = value; });
        };

        if (session.role === 'admin') {
            const totalReg = data.participants.length;
            const approved = data.participants.filter((p) => p.paymentStatus === 'Approved');
            const pending = data.participants.filter((p) => p.paymentStatus === 'Pending');
            const rejected = data.participants.filter((p) => p.paymentStatus === 'Rejected');

            const confirmedAmount = approved.reduce((s, p) => s + Number(p.payment?.amount || 0), 0);
            const tktStats = Store.computeTicketStats(data, 'admin');
            const totalTickets = tktStats.total;
            const assignedTickets = tktStats.assigned;
            const distributedTickets = tktStats.paid;
            const availableTickets = tktStats.available;

            setKpi('admin_total_reg', fmt(totalReg));
            setMeta('admin_total_reg_meta', `${data.clubs.length} clubs`);
            setKpi('admin_pending_reg', fmt(pending.length));
            setKpi('admin_approved_reg', fmt(approved.length));
            setMeta('admin_approved_pct', `${totalReg ? Math.round((approved.length / totalReg) * 100) : 0}% confirmed`);
            setKpi('admin_pending_pay', fmt(pending.length));
            setKpi('admin_confirmed_pay', fmt(approved.length));
            setMeta('admin_confirmed_amt', Store.formatCurrency(confirmedAmount));
            setKpi('admin_total_tickets', fmt(totalTickets));
            setKpi('admin_assigned_tickets', fmt(assignedTickets));
            setMeta('admin_assigned_pct', `${totalTickets ? Math.round((assignedTickets / totalTickets) * 100) : 0}% of pool`);
            setKpi('admin_available_tickets', fmt(availableTickets));
            setKpi('admin_promo_dist', fmt(distributedTickets));
            setKpi('admin_promo_pct', `${totalTickets ? Math.round((assignedTickets / totalTickets) * 100) : 0}%`);

            // Registration Trends by Date
            const dateCounts = {};
            data.participants.forEach((p) => {
                const label = p.registeredAt.slice(5); // MM-DD
                dateCounts[label] = (dateCounts[label] || 0) + 1;
            });
            const trendItems = Object.entries(dateCounts)
                .sort(([a], [b]) => a.localeCompare(b))
                .map(([label, value]) => ({ label, value }));

            const trendsEl = $('#admin-trends-chart');
            let trendMode = 'bar';
            const drawTrend = () => {
                if (trendMode === 'bar') {
                    Charts.renderBarChart(trendsEl, trendItems, { suffix: ' reg.', ariaLabel: 'Registration trends bar chart' });
                } else {
                    Charts.renderLineChart(trendsEl, trendItems, { ariaLabel: 'Registration trends line chart' });
                }
            };
            drawTrend();
            $$('[data-trend-mode]').forEach((tab) => {
                tab.addEventListener('click', () => {
                    $$('[data-trend-mode]').forEach((t) => t.classList.remove('is-active'));
                    tab.classList.add('is-active');
                    trendMode = tab.dataset.trendMode;
                    drawTrend();
                });
            });

            // Payment Status Doughnut
            Charts.renderDoughnutChart($('#admin-payment-chart'), [
                { label: 'Approved', value: approved.length, color: '#14935a' },
                { label: 'Pending', value: pending.length, color: '#ffc72c' },
                { label: 'Rejected', value: rejected.length, color: '#d23838' },
            ], 'Payments');

            // Activity Breakdown
            Charts.renderHorizontalBars($('#admin-activity-chart'), data.activities.map((a) => ({
                label: a.name,
                value: data.participants.filter((p) => p.activityId === a.id).length,
            })), 'blue');

            // Club Participation Breakdown
            Charts.renderHorizontalBars($('#admin-club-chart'), data.clubs.map((c) => ({
                label: c.name,
                value: data.participants.filter((p) => p.clubId === c.id).length,
            })), 'alternate');

            // Activity Feed
            const feedEl = $('#admin-activity-feed');
            if (feedEl) {
                feedEl.innerHTML = data.activityFeed.slice(0, 5).map((item) => `
                    <li class="feed-item">
                        <span class="feed-item__icon feed-item__icon--${item.tone || 'blue'}">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="m9 12 2 2 4-4"/></svg>
                        </span>
                        <div class="feed-item__body">
                            <p class="feed-item__text">${item.text}</p>
                            <span class="feed-item__time">${esc(item.time)}</span>
                        </div>
                    </li>
                `).join('');
            }

            // Recent Registrations Table (paginated)
            const recentEl = $('#admin-recent-table');
            if (recentEl) {
                const latest = [...data.participants].sort((a, b) => b.registeredAt.localeCompare(a.registeredAt));
                const recentPager = createPaginator('#admin-recent-table', { pageSize: 5 });
                recentPager.render(latest, (slice) => {
                    recentEl.innerHTML = slice.length
                        ? slice.map((p) => `
                            <tr>
                                <td><span class="p-table__id">${esc(p.id)}</span></td>
                                <td><span class="p-table__primary">${esc(p.fullName)}</span><span class="p-table__sub">${esc(p.email)}</span></td>
                                <td>${esc(actMap[p.activityId] || p.activityId)}</td>
                                <td>${esc(clubMap[p.clubId] || p.clubId)}</td>
                                <td>${Store.statusBadge(p.paymentStatus)}</td>
                            </tr>
                        `).join('')
                        : '<tr><td colspan="5" class="p-table__empty">No registrations yet.</td></tr>';
                });
            }
        } else {
            // COUNCIL OVERVIEW (No payment data or Admin-only analytics!)
            const councilName = session.council || 'District Council A';
            const tktStats = Store.computeTicketStats(data, 'council', councilName);
            const councilPool = tktStats.total;
            const subs = tktStats.scopedAssignments.filter((a) => a.assignmentStatus === 'Assigned');
            const subAssigned = tktStats.assigned;
            const subDistributed = tktStats.physicalReleased;
            const remaining = tktStats.available;
            const activeClubs = data.clubs.filter((c) => c.status === 'Active').length;

            setKpi('council_total_clubs', fmt(data.clubs.length));
            setMeta('council_active_clubs', `${activeClubs} active`);
            setKpi('council_assigned_tickets', fmt(councilPool));
            setKpi('council_distributed_tickets', fmt(subDistributed));
            setMeta('council_dist_pct', `${councilPool ? Math.round((subDistributed / councilPool) * 100) : 0}% released`);
            setKpi('council_remaining_tickets', fmt(remaining));
            setKpi('council_promo_pool', fmt(councilPool));
            setKpi('council_promo_rem', fmt(Math.max(0, councilPool - subAssigned)));

            Charts.renderBarChart($('#council-tickets-chart'), subs.map((s) => ({
                label: s.participantName.split(' ')[0],
                value: s.quantity,
            })), { suffix: ' tickets', ariaLabel: 'Council ticket assignments chart' });

            const clubsTbody = $('#council-clubs-table');
            if (clubsTbody) {
                const councilClubsPager = createPaginator('#council-clubs-table', { pageSize: 5 });
                councilClubsPager.render(data.clubs, (slice) => {
                    clubsTbody.innerHTML = slice.length
                        ? slice.map((c) => {
                            const count = data.participants.filter((p) => p.clubId === c.id).length;
                            return `
                                <tr>
                                    <td><span class="p-table__primary">${esc(c.name)}</span><span class="p-table__sub">${esc(c.id)}</span></td>
                                    <td>${esc(c.council || '—')}</td>
                                    <td class="p-table__num">${count}</td>
                                    <td>${Store.statusBadge(c.status)}</td>
                                </tr>
                            `;
                        }).join('')
                        : '<tr><td colspan="4" class="p-table__empty">No clubs found.</td></tr>';
                });
            }

            const tktTbody = $('#council-tickets-table');
            if (tktTbody) {
                const councilTktPager = createPaginator('#council-tickets-table', { pageSize: 5 });
                councilTktPager.render(subs, (slice) => {
                    tktTbody.innerHTML = slice.length
                        ? slice.map((s) => `
                            <tr>
                                <td><span class="p-table__primary">${esc(s.participantName)}</span><span class="p-table__sub">${esc(Store.formatTicketRange(s.startNumber, s.endNumber))}</span></td>
                                <td class="p-table__num">${fmt(s.quantity)}</td>
                                <td class="p-table__num">${fmt(s.physicalReleasedQty || 0)}</td>
                                <td>${Store.statusBadge(s.physicalStatus)}</td>
                            </tr>
                        `).join('')
                        : '<tr><td colspan="4" class="p-table__empty">No ticket assignments yet.</td></tr>';
                });
            }
        }
    };

    /* ======================================================================
       PAGE: QR CODE SCANNER (Admin Only — Activity-Based Participant Check-in)
       ====================================================================== */
    const initScanner = (session) => {
        const serverPayload = window.__PORTAL_SCANNER__ || null;
        const state = {
            activities: Array.isArray(serverPayload?.activities) ? serverPayload.activities : [],
            attendanceRecords: Array.isArray(serverPayload?.attendanceRecords) ? serverPayload.attendanceRecords : [],
            endpoints: serverPayload?.endpoints || {
                verify: '/portal/scanner/verify',
                checkIn: '/portal/scanner/check-in',
            },
        };
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        const apiPost = async (url, body) => {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify(body),
            });
            const payload = await response.json().catch(() => ({}));
            return { ok: response.ok, status: response.status, payload };
        };

        const overviewView = $('#scanner-overview-view');
        const activeView = $('#scanner-active-view');
        const actSelect = $('#chk-activity-select');
        const venueReadonly = $('#chk-selected-venue');
        const statusWrap = $('#chk-selected-status');
        const schedEl = $('#chk-selected-schedule');
        const countEl = $('#chk-selected-count');

        const video = $('#qr-video');
        const canvas = $('#qr-canvas');
        const ctx = canvas ? canvas.getContext('2d', { willReadFrequently: true }) : null;
        const viewport = $('#scanner-viewport');
        const stateBadge = $('#scanner-state-badge');
        const guideOverlay = $('#scanner-guide-overlay');
        const idleOverlay = $('#scanner-idle-overlay');
        const loadingOverlay = $('#scanner-loading-overlay');
        const errorOverlay = $('#scanner-error-overlay');
        const errorTitle = $('#scanner-error-title');
        const errorMsg = $('#scanner-error-msg');
        const guideCaption = $('#scanner-guide-caption');
        const btnStart = $('#btn-start-scanner');
        const btnStop = $('#btn-stop-scanner');
        const btnResume = $('#btn-resume-scanner');
        const btnScanNext = $('#btn-scan-next');
        const camSelect = $('#scanner-camera-select');
        const btnSwitchCam = $('#btn-switch-camera');

        let selectedActivityId = null;
        let activeParticipant = null;
        let activeQrToken = null;
        let isSubmittingCheckin = false;
        let mediaStream = null;
        let scannerState = 'idle'; // 'idle' | 'loading' | 'scanning' | 'paused' | 'error'
        let scanTimerId = null;
        let isDetectingFrame = false;
        let barcodeDetector = null;
        let availableCameras = [];
        let activeDeviceId = '';
        let lastDetectedRaw = '';
        let lastDetectedAt = 0;

        // Initialize native hardware BarcodeDetector when supported by the browser
        if ('BarcodeDetector' in window) {
            try {
                window.BarcodeDetector.getSupportedFormats().then((formats) => {
                    if (Array.isArray(formats) && formats.includes('qr_code')) {
                        barcodeDetector = new window.BarcodeDetector({ formats: ['qr_code'] });
                    }
                }).catch(() => { });
            } catch {
                barcodeDetector = null;
            }
        }

        const historyPager = createPaginator('#scanner-history-tbody', { pageSize: 5 });
        const activeLogPager = createPaginator('#scanner-log-tbody', { pageSize: 5 });

        const findActivity = (id) => state.activities.find((a) => String(a.id) === String(id));

        /* ---------- Multi-Activity Participant Attendance Modal ---------- */
        const openParticipantHistoryModal = (participantOrRef) => {
            let p = typeof participantOrRef === 'object' && participantOrRef ? participantOrRef : null;
            if (!p && typeof participantOrRef === 'string') {
                const matchingRecords = state.attendanceRecords.filter((r) => r.participantId === participantOrRef);
                const first = matchingRecords[0];
                if (!first) return;
                p = {
                    id: first.participantId,
                    fullName: first.participantName,
                    email: first.participantEmail || '—',
                    clubName: first.clubName || '—',
                    paymentStatus: first.paymentStatus || 'Approved',
                    qrToken: first.qrToken || '—',
                    attendances: matchingRecords,
                };
            }
            if (!p) return;

            const records = Array.isArray(p.attendances) && p.attendances.length
                ? p.attendances
                : state.attendanceRecords.filter((r) => r.participantId === p.id);

            $('#scanner-detail-title').textContent = p.fullName;
            $('#scanner-detail-sub').textContent = `Registration ${p.id} · Official attendance history`;
            $('#scanner-detail-body').innerHTML = `
                <div class="detail-row"><dt>Full Name</dt><dd>${esc(p.fullName)}</dd></div>
                <div class="detail-row"><dt>Registration ID</dt><dd class="p-table__id">${esc(p.id)}</dd></div>
                <div class="detail-row"><dt>Email Address</dt><dd>${esc(p.email || '—')}</dd></div>
                <div class="detail-row"><dt>Club</dt><dd>${esc(p.clubName || '—')}</dd></div>
                <div class="detail-row"><dt>Payment Status</dt><dd>${Store.statusBadge(p.paymentStatus || 'Approved')}</dd></div>
                <div class="detail-row"><dt>Unique Registration QR</dt><dd class="p-table__id">${esc(p.qrToken || 'Not Generated')}</dd></div>
            `;

            $('#scanner-detail-activities-tbody').innerHTML = records.length
                ? records.map((rec) => `
                    <tr>
                        <td><span class="p-table__primary">${esc(rec.activityName)}</span></td>
                        <td>${esc(rec.venue || 'Venue TBA')}</td>
                        <td>${Store.statusBadge(rec.status || 'Checked In')}</td>
                        <td>${esc(rec.date)} · ${esc(rec.time)}</td>
                    </tr>
                `).join('')
                : '<tr><td colspan="4" class="p-table__empty">No attendance records recorded yet.</td></tr>';

            openDialog($('#scanner-detail-dialog'));
        };

        /* ---------- VIEW A: Activity Overview, Selector & Attendance History ---------- */
        const syncSelectedActivityPreview = () => {
            if (!actSelect) return;
            const currentVal = actSelect.value || selectedActivityId || state.activities[0]?.id || '';
            actSelect.innerHTML = state.activities.length
                ? state.activities.map((act) => (
                    `<option value="${esc(act.id)}">${esc(act.name)} — ${esc(act.venue || 'Venue TBA')}</option>`
                )).join('')
                : '<option value="">No activities available</option>';

            if (currentVal && state.activities.some((a) => String(a.id) === String(currentVal))) {
                actSelect.value = String(currentVal);
            }
            const picked = findActivity(actSelect.value) || state.activities[0];
            if (picked) {
                if (venueReadonly) venueReadonly.value = picked.venue || 'Venue TBA';
                if (statusWrap) statusWrap.innerHTML = Store.statusBadge(picked.status || 'Active');
                if (schedEl) schedEl.textContent = picked.schedule || 'Schedule TBA';
                if (countEl) {
                    const expected = picked.expectedCount || 0;
                    const checkedIn = picked.checkedInCount || 0;
                    const rate = expected > 0 ? Math.min(100, Math.round((checkedIn / expected) * 100)) : 0;
                    countEl.textContent = `${fmt(checkedIn)} / ${fmt(expected)} checked in (${rate}%)`;
                }
            } else if (venueReadonly) {
                venueReadonly.value = '—';
            }
        };

        const syncHistoryFilters = () => {
            const actFilter = $('#chk-hist-activity');
            const venueFilter = $('#chk-hist-venue');
            if (actFilter) {
                const cur = actFilter.value;
                actFilter.innerHTML = '<option value="">All Activities</option>'
                    + state.activities.map((a) => `<option value="${esc(a.id)}">${esc(a.name)}</option>`).join('');
                actFilter.value = cur;
            }
            if (venueFilter) {
                const cur = venueFilter.value;
                const venues = [...new Set([
                    ...state.activities.map((a) => a.venue),
                    ...state.attendanceRecords.map((r) => r.venue),
                ].filter(Boolean))];
                venueFilter.innerHTML = '<option value="">All Venues</option>'
                    + venues.map((v) => `<option value="${esc(v)}">${esc(v)}</option>`).join('');
                venueFilter.value = cur;
            }
        };

        const renderAttendanceHistory = () => {
            const q = ($('#chk-hist-search')?.value || '').trim().toLowerCase();
            const actId = $('#chk-hist-activity')?.value || '';
            const venue = $('#chk-hist-venue')?.value || '';
            const date = $('#chk-hist-date')?.value || '';

            const records = state.attendanceRecords.filter((r) => {
                if (q && !(r.participantName.toLowerCase().includes(q) || r.participantId.toLowerCase().includes(q) || r.id.toLowerCase().includes(q))) {
                    return false;
                }
                if (actId && String(r.activityId) !== String(actId)) return false;
                if (venue && r.venue !== venue) return false;
                if (date && r.date !== date) return false;
                return true;
            });

            const tbody = $('#scanner-history-tbody');
            if (!tbody) return;
            historyPager.render(records, (slice) => {
                tbody.innerHTML = slice.length
                    ? slice.map((r) => `
                        <tr>
                            <td><span class="p-table__id">${esc(r.id)}</span></td>
                            <td>
                                <button type="button" class="p-link-btn" data-hist-participant="${esc(r.participantId)}">
                                    ${esc(r.participantName)}
                                </button>
                            </td>
                            <td><span class="p-table__id">${esc(r.participantId)}</span></td>
                            <td>${esc(r.activityName)}</td>
                            <td>${esc(r.venue)}</td>
                            <td style="white-space:nowrap;">${esc(r.date)}</td>
                            <td style="white-space:nowrap;">${esc(r.time)}</td>
                            <td>${Store.statusBadge(r.status)}</td>
                        </tr>
                    `).join('')
                    : '<tr><td colspan="8" class="p-table__empty">No attendance records match the current filters.</td></tr>';

                $$('[data-hist-participant]').forEach((btn) => {
                    btn.addEventListener('click', () => openParticipantHistoryModal(btn.dataset.histParticipant));
                });
            });
        };

        const renderOverview = () => {
            syncSelectedActivityPreview();
            syncHistoryFilters();
            renderAttendanceHistory();
        };

        /* ---------- VIEW B: Active Activity Header & Scoped Live Log ---------- */
        const renderActiveContext = () => {
            if (!selectedActivityId) return;
            const act = findActivity(selectedActivityId);
            if (!act) return;

            $('#active-scan-activity').textContent = act.name;
            $('#active-scan-venue').textContent = act.venue || 'Venue TBA';
            $('#active-scan-schedule').textContent = act.schedule || 'Schedule TBA';
            $('#active-scan-status').innerHTML = Store.statusBadge(act.status || 'Active');
            $('#active-log-title').textContent = `Checked-in Participants — ${act.name}`;

            const actRecords = state.attendanceRecords.filter((r) => String(r.activityId) === String(selectedActivityId));
            const tbody = $('#scanner-log-tbody');
            if (!tbody) return;
            activeLogPager.render(actRecords, (slice) => {
                tbody.innerHTML = slice.length
                    ? slice.map((r) => `
                        <tr>
                            <td><span class="p-table__id">${esc(r.id)}</span></td>
                            <td>
                                <button type="button" class="p-link-btn" data-active-participant="${esc(r.participantId)}">
                                    ${esc(r.participantName)}
                                </button>
                            </td>
                            <td><span class="p-table__id">${esc(r.participantId)}</span></td>
                            <td>${esc(r.venue)}</td>
                            <td style="white-space:nowrap;">${esc(r.date)}</td>
                            <td style="white-space:nowrap;">${esc(r.time)}</td>
                            <td>${Store.statusBadge(r.status)}</td>
                        </tr>
                    `).join('')
                    : '<tr><td colspan="7" class="p-table__empty">No participants checked in for this activity yet.</td></tr>';

                $$('[data-active-participant]').forEach((btn) => {
                    btn.addEventListener('click', () => openParticipantHistoryModal(btn.dataset.activeParticipant));
                });
            });
        };

        /* ---------- Camera Lifecycle & Live QR Detection (Preserved) ---------- */
        const setScannerUiState = (state, badgeText, badgeTone = 'muted') => {
            scannerState = state;
            if (viewport) viewport.dataset.state = state;
            if (stateBadge) {
                stateBadge.className = `p-badge p-badge--${badgeTone}`;
                stateBadge.textContent = badgeText;
            }

            if (idleOverlay) idleOverlay.hidden = state !== 'idle';
            if (loadingOverlay) loadingOverlay.hidden = state !== 'loading';
            if (errorOverlay) errorOverlay.hidden = state !== 'error';
            if (guideOverlay) guideOverlay.hidden = !(state === 'scanning' || state === 'paused');

            const isRunning = state === 'scanning' || state === 'paused';
            if (btnStart) {
                btnStart.hidden = isRunning;
                btnStart.disabled = state === 'loading';
            }
            if (btnStop) btnStop.hidden = !isRunning;
            if (btnResume) btnResume.hidden = state !== 'paused';

            if (state === 'scanning') {
                if (guideCaption) guideCaption.textContent = 'Hold QR code steady inside the frame';
            } else if (state === 'paused') {
                if (guideCaption) guideCaption.textContent = 'Confirm check-in or click Resume Scanning';
            }
        };

        const stopDetectionLoop = () => {
            if (scanTimerId) {
                window.clearTimeout(scanTimerId);
                scanTimerId = null;
            }
            isDetectingFrame = false;
        };

        const releaseStream = () => {
            stopDetectionLoop();
            if (mediaStream) {
                mediaStream.getTracks().forEach((track) => {
                    try { track.stop(); } catch { /* ignore */ }
                });
                mediaStream = null;
            }
            if (video) {
                try { video.pause(); } catch { /* ignore */ }
                video.srcObject = null;
            }
        };

        const stopCamera = () => {
            releaseStream();
            setScannerUiState('idle', 'Camera Inactive', 'muted');
        };

        const updateCameraDevices = async () => {
            if (!navigator.mediaDevices || !navigator.mediaDevices.enumerateDevices || !camSelect) return;
            try {
                const devices = await navigator.mediaDevices.enumerateDevices();
                availableCameras = devices.filter((d) => d.kind === 'videoinput');
                if (!availableCameras.length) {
                    camSelect.innerHTML = '<option value="">No camera found</option>';
                    camSelect.disabled = true;
                    if (btnSwitchCam) btnSwitchCam.hidden = true;
                    return;
                }
                const currentTrack = mediaStream?.getVideoTracks?.()[0];
                const trackDeviceId = currentTrack?.getSettings?.()?.deviceId || activeDeviceId;
                camSelect.innerHTML = availableCameras.map((cam, index) => {
                    const label = cam.label || `Camera ${index + 1}`;
                    const selected = cam.deviceId && cam.deviceId === trackDeviceId ? ' selected' : '';
                    return `<option value="${esc(cam.deviceId)}"${selected}>${esc(label)}</option>`;
                }).join('');
                camSelect.disabled = false;
                activeDeviceId = camSelect.value || trackDeviceId || availableCameras[0].deviceId;
                if (btnSwitchCam) btnSwitchCam.hidden = availableCameras.length < 2;
            } catch {
                // Ignore device enumeration errors
            }
        };

        const describeCameraError = (err) => {
            const name = err?.name || '';
            if (name === 'NotAllowedError' || name === 'PermissionDeniedError' || name === 'SecurityError') {
                return {
                    badge: 'Permission Denied',
                    title: 'Camera Permission Denied',
                    message: 'Camera access was blocked by your browser. Allow camera permission in your browser settings or use Manual Registration ID Search.',
                };
            }
            if (name === 'NotFoundError' || name === 'DevicesNotFoundError' || name === 'OverconstrainedError') {
                return {
                    badge: 'No Camera Detected',
                    title: 'No Camera Available',
                    message: 'No camera device was detected. Connect a camera or verify participants using Manual Registration ID Search.',
                };
            }
            if (name === 'NotReadableError' || name === 'TrackStartError') {
                return {
                    badge: 'Camera Busy',
                    title: 'Camera Currently In Use',
                    message: 'Another application or tab is using your camera. Close it and click Retry Camera.',
                };
            }
            return {
                badge: 'Camera Error',
                title: 'Camera Initialization Failed',
                message: 'Could not start the live camera preview. Check device settings or use Manual Registration ID Search.',
            };
        };

        const extractCandidateCode = (rawValue) => {
            const trimmed = String(rawValue || '').trim();
            if (!trimmed) return { validFormat: false, code: '' };

            if (trimmed.startsWith('{') && trimmed.endsWith('}')) {
                try {
                    const parsed = JSON.parse(trimmed);
                    const candidate = parsed.registration_id || parsed.registrationId || parsed.id || parsed.reference || parsed.code;
                    if (candidate && typeof candidate === 'string') {
                        return { validFormat: true, code: candidate.trim() };
                    }
                    return { validFormat: false, code: '' };
                } catch {
                    return { validFormat: false, code: '' };
                }
            }

            const tokenMatch = trimmed.match(/\b(LCQR-[A-Z0-9-]{6,28})\b/i);
            if (tokenMatch) return { validFormat: true, code: tokenMatch[1].toUpperCase(), isToken: true };

            const lcMatch = trimmed.match(/\b(LC-[A-Z0-9-]{3,24})\b/i);
            if (lcMatch) return { validFormat: true, code: lcMatch[1].toUpperCase(), isToken: false };

            if (/^https?:\/\//i.test(trimmed)) {
                try {
                    const url = new URL(trimmed);
                    const ref = url.searchParams.get('ref') || url.searchParams.get('id') || url.searchParams.get('code');
                    if (ref && /^[A-Za-z0-9_-]{3,32}$/.test(ref.trim())) {
                        return { validFormat: true, code: ref.trim() };
                    }
                } catch {
                    // Fall through
                }
                return { validFormat: false, code: '' };
            }

            if (/^[A-Za-z0-9_-]{3,32}$/.test(trimmed)) {
                return { validFormat: true, code: trimmed };
            }
            return { validFormat: false, code: '' };
        };

        const setBanner = (tone, title, desc) => {
            const banner = $('#scan-status-banner');
            if (!banner) return;
            banner.hidden = tone === 'idle';
            banner.className = `scan-status scan-status--${tone}`;
            $('#scan-status-title').textContent = title;
            $('#scan-status-desc').textContent = desc;
        };

        /* ---------- Activity-Scoped Backend QR Verification ---------- */
        const renderVerificationResult = (payload, scannedToken) => {
            const p = payload?.participant || null;
            const status = payload?.status || 'invalid';
            const title = payload?.title || 'Invalid QR Code';
            const message = payload?.message || 'Unable to verify QR code.';

            if (!p) {
                activeParticipant = null;
                activeQrToken = null;
                $('#scan-result-details').hidden = true;
                $('#scan-empty-hint').hidden = false;
                if (btnScanNext) btnScanNext.hidden = false;
                setBanner('invalid', title, message);
                Store.toast(message, 'danger');
                return;
            }

            activeParticipant = p;
            activeQrToken = scannedToken || p.qrToken || null;
            $('#scan-result-details').hidden = false;
            $('#scan-empty-hint').hidden = true;

            const initials = String(p.fullName || '')
                .split(/\s+/)
                .filter(Boolean)
                .slice(0, 2)
                .map((part) => part[0].toUpperCase())
                .join('');
            $('#scan-res-avatar').textContent = initials || '—';
            $('#scan-res-name').textContent = p.fullName;
            $('#scan-res-id').textContent = p.id;
            $('#scan-res-email').textContent = p.email;
            $('#scan-res-activities').textContent = p.activityName || '—';
            $('#scan-res-club').textContent = p.clubName || '—';
            $('#scan-res-payment').innerHTML = Store.statusBadge(p.paymentStatus);

            const prevRow = $('#scan-res-prev-row');
            const btnCheckIn = $('#btn-confirm-checkin');
            const isEligible = status === 'eligible';

            // Show a single primary action: Confirm when eligible, otherwise Scan Next
            if (btnCheckIn) {
                btnCheckIn.hidden = !isEligible;
                btnCheckIn.disabled = !isEligible;
            }
            if (btnScanNext) btnScanNext.hidden = isEligible;

            if (isEligible) {
                $('#scan-res-attendance').innerHTML = Store.statusBadge('Not Yet Checked In');
                if (prevRow) prevRow.hidden = true;
                setBanner('verified', title, message);
                return;
            }

            if (status === 'already_checked_in') {
                const ex = payload.existingCheckin;
                $('#scan-res-attendance').innerHTML = Store.statusBadge('Checked In');
                if (prevRow && ex) {
                    prevRow.hidden = false;
                    $('#scan-res-prev').textContent = `on ${ex.date} at ${ex.time}`;
                }
                setBanner('already', title, message);
                Store.toast(message, 'warning');
                return;
            }

            if (status === 'payment_not_approved') {
                $('#scan-res-attendance').innerHTML = Store.statusBadge('Not Yet Checked In');
                if (prevRow) prevRow.hidden = true;
                setBanner('pending', title, message);
                Store.toast(message, 'warning');
                return;
            }

            $('#scan-res-attendance').innerHTML = Store.statusBadge('Not Registered');
            if (prevRow) prevRow.hidden = true;
            setBanner('invalid', title, message);
            Store.toast(message, 'danger');
        };

        const verifyQrTokenWithServer = async (rawValue) => {
            if (!selectedActivityId) {
                Store.toast('Please select an activity before scanning.', 'warning');
                return;
            }

            const { validFormat, code, isToken } = extractCandidateCode(rawValue);
            const tokenToSend = validFormat && isToken ? code : String(rawValue || '').trim();

            setBanner('idle', 'Verifying QR Code…', 'Checking participant eligibility with the server.');

            try {
                const { payload } = await apiPost(state.endpoints.verify, {
                    activity_id: Number(selectedActivityId),
                    qr_token: tokenToSend,
                });
                renderVerificationResult(payload, tokenToSend);
            } catch {
                activeParticipant = null;
                activeQrToken = null;
                $('#scan-result-details').hidden = true;
                $('#scan-empty-hint').hidden = false;
                setBanner('invalid', 'Verification Error', 'Could not reach the server to verify this QR code.');
                Store.toast('Network error while verifying QR code.', 'danger');
            }
        };

        const pauseScannerForReview = () => {
            if (scannerState !== 'scanning') return;
            stopDetectionLoop();
            if (video && !video.paused) {
                try { video.pause(); } catch { /* ignore */ }
            }
            setScannerUiState('paused', 'Scan Paused', 'yellow');
        };

        const handleDecodedQr = (rawValue) => {
            const normalizedRaw = String(rawValue || '').trim();
            if (!normalizedRaw || !selectedActivityId) return false;

            const now = Date.now();
            if (normalizedRaw === lastDetectedRaw && now - lastDetectedAt < 4000) {
                return false;
            }
            lastDetectedRaw = normalizedRaw;
            lastDetectedAt = now;

            pauseScannerForReview();
            verifyQrTokenWithServer(normalizedRaw);
            return true;
        };

        const detectQrFromFrame = async () => {
            if (!video || video.readyState < 2 || !video.videoWidth || !video.videoHeight) return null;

            if (barcodeDetector) {
                try {
                    const codes = await barcodeDetector.detect(video);
                    if (codes && codes.length && codes[0].rawValue) return codes[0].rawValue;
                } catch {
                    // Fall back to jsQR
                }
            }

            if (typeof window.jsQR === 'function' && canvas && ctx) {
                const maxDim = 640;
                const scale = Math.min(1, maxDim / Math.max(video.videoWidth, video.videoHeight));
                const cw = Math.max(1, Math.floor(video.videoWidth * scale));
                const ch = Math.max(1, Math.floor(video.videoHeight * scale));
                canvas.width = cw;
                canvas.height = ch;
                ctx.drawImage(video, 0, 0, cw, ch);
                const imageData = ctx.getImageData(0, 0, cw, ch);
                const result = window.jsQR(imageData.data, cw, ch, { inversionAttempts: 'dontInvert' });
                if (result && result.data) return result.data;
            }
            return null;
        };

        const scheduleNextTick = () => {
            stopDetectionLoop();
            if (scannerState !== 'scanning') return;
            scanTimerId = window.setTimeout(async () => {
                if (scannerState !== 'scanning' || isDetectingFrame) {
                    scheduleNextTick();
                    return;
                }
                isDetectingFrame = true;
                try {
                    const rawValue = await detectQrFromFrame();
                    if (!rawValue) {
                        lastDetectedRaw = '';
                    } else if (scannerState === 'scanning') {
                        const accepted = handleDecodedQr(rawValue);
                        if (accepted) {
                            isDetectingFrame = false;
                            return;
                        }
                    }
                } catch {
                    // Ignore transient frame errors
                }
                isDetectingFrame = false;
                scheduleNextTick();
            }, 160);
        };

        const startCamera = async (preferredDeviceId = '') => {
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                if (errorTitle) errorTitle.textContent = 'Camera Not Supported';
                if (errorMsg) errorMsg.textContent = 'Your browser cannot access the camera here. Use Manual Registration ID Search below.';
                setScannerUiState('error', 'Camera Unsupported', 'red');
                return;
            }

            releaseStream();
            setScannerUiState('loading', 'Initializing Camera…', 'blue');

            const videoConstraint = preferredDeviceId
                ? { deviceId: { exact: preferredDeviceId }, width: { ideal: 1280 }, height: { ideal: 720 } }
                : { facingMode: { ideal: 'environment' }, width: { ideal: 1280 }, height: { ideal: 720 } };

            try {
                try {
                    mediaStream = await navigator.mediaDevices.getUserMedia({ video: videoConstraint, audio: false });
                } catch (firstErr) {
                    if (firstErr?.name === 'OverconstrainedError' || firstErr?.name === 'ConstraintNotSatisfiedError') {
                        mediaStream = await navigator.mediaDevices.getUserMedia({ video: true, audio: false });
                    } else {
                        throw firstErr;
                    }
                }

                if (!video) return;
                video.srcObject = mediaStream;
                await video.play();

                await updateCameraDevices();
                setScannerUiState('scanning', 'Scanner Active', 'green');
                scheduleNextTick();
            } catch (err) {
                releaseStream();
                const info = describeCameraError(err);
                if (errorTitle) errorTitle.textContent = info.title;
                if (errorMsg) errorMsg.textContent = info.message;
                setScannerUiState('error', info.badge, 'red');
            }
        };

        const resumeScanning = async () => {
            lastDetectedAt = Date.now();
            if (mediaStream && video) {
                try {
                    await video.play();
                    setScannerUiState('scanning', 'Scanner Active', 'green');
                    scheduleNextTick();
                    return;
                } catch {
                    // Stream may have ended
                }
            }
            startCamera(activeDeviceId);
        };

        /* ---------- Switching Between Overview & Active Scanner ---------- */
        const clearVerification = (shouldResume = false) => {
            activeParticipant = null;
            activeQrToken = null;
            if ($('#scanner-ref-input')) $('#scanner-ref-input').value = '';
            $('#scan-result-details').hidden = true;
            $('#scan-empty-hint').hidden = false;
            if (btnScanNext) btnScanNext.hidden = true;
            setBanner('idle', 'Ready to Scan', "Scan a participant's official registration QR code.");
            if (shouldResume && scannerState === 'paused') {
                resumeScanning();
            }
        };

        const openActivityScanner = (activityId) => {
            const act = findActivity(activityId);
            if (!act) {
                Store.toast('Please select an activity before opening the QR scanner.', 'warning');
                return;
            }
            selectedActivityId = String(act.id);
            if (actSelect) actSelect.value = selectedActivityId;
            if (overviewView) overviewView.hidden = true;
            if (activeView) activeView.hidden = false;
            activeLogPager.reset();
            clearVerification(false);
            renderActiveContext();
            window.scrollTo({ top: 0, behavior: 'smooth' });
            startCamera(activeDeviceId);
        };

        const returnToOverview = () => {
            stopCamera();
            clearVerification(false);
            if (activeView) activeView.hidden = true;
            if (overviewView) overviewView.hidden = false;
            renderOverview();
            window.scrollTo({ top: 0, behavior: 'smooth' });
        };

        /* ---------- Confirm Activity Check-in (Database-Backed) ---------- */
        const confirmActivityCheckin = async () => {
            if (!activeQrToken || !selectedActivityId || isSubmittingCheckin) return;

            isSubmittingCheckin = true;
            const btnCheckIn = $('#btn-confirm-checkin');
            if (btnCheckIn) btnCheckIn.disabled = true;

            try {
                const { ok, payload } = await apiPost(state.endpoints.checkIn, {
                    activity_id: Number(selectedActivityId),
                    qr_token: activeQrToken,
                });

                if (!ok) {
                    renderVerificationResult(payload, activeQrToken);
                    return;
                }

                const rec = payload.attendance;
                if (rec) {
                    state.attendanceRecords.unshift(rec);
                    const act = findActivity(selectedActivityId);
                    if (act) {
                        act.checkedInCount = (act.checkedInCount || 0) + 1;
                    }
                }
                if (payload.participant) {
                    activeParticipant = payload.participant;
                }

                $('#scan-res-attendance').innerHTML = Store.statusBadge('Checked In');
                const prevRow = $('#scan-res-prev-row');
                if (prevRow && rec) {
                    prevRow.hidden = false;
                    $('#scan-res-prev').textContent = `on ${rec.date} at ${rec.time}`;
                }
                setBanner(
                    'verified',
                    payload.title || 'Check-in Successful! Participant attendance has been recorded.',
                    payload.message || 'Attendance saved.',
                );

                if (btnCheckIn) btnCheckIn.hidden = true;
                if (btnScanNext) btnScanNext.hidden = false;

                renderActiveContext();
                Store.toast(payload.title || 'Check-in Successful!', 'success');
            } catch {
                if (btnCheckIn) btnCheckIn.disabled = false;
                Store.toast('Network error while recording attendance.', 'danger');
            } finally {
                isSubmittingCheckin = false;
            }
        };

        /* ---------- Event Listeners ---------- */
        actSelect?.addEventListener('change', () => syncSelectedActivityPreview());
        $('#btn-open-qr-scanner')?.addEventListener('click', () => {
            const chosenId = actSelect?.value;
            if (!chosenId) {
                Store.toast('Please select an activity first.', 'warning');
                return;
            }
            openActivityScanner(chosenId);
        });

        $('#btn-back-to-activities')?.addEventListener('click', returnToOverview);

        $$('[data-start-scanner]').forEach((btn) => {
            btn.addEventListener('click', () => startCamera(camSelect?.value || activeDeviceId));
        });
        btnStop?.addEventListener('click', stopCamera);
        btnResume?.addEventListener('click', resumeScanning);

        camSelect?.addEventListener('change', () => {
            activeDeviceId = camSelect.value;
            if (scannerState === 'scanning' || scannerState === 'paused') {
                startCamera(activeDeviceId);
            }
        });

        btnSwitchCam?.addEventListener('click', () => {
            if (availableCameras.length < 2) return;
            const currentIdx = availableCameras.findIndex((c) => c.deviceId === activeDeviceId);
            const nextCam = availableCameras[(currentIdx + 1) % availableCameras.length];
            if (nextCam) {
                activeDeviceId = nextCam.deviceId;
                if (camSelect) camSelect.value = activeDeviceId;
                startCamera(activeDeviceId);
            }
        });

        // Official QR Token Fallback Form (Strictly QR token — never accepts arbitrary participant details)
        $('#scanner-manual-form')?.addEventListener('submit', (e) => {
            e.preventDefault();
            if (!selectedActivityId) {
                Store.toast('Select an activity before verifying a QR code.', 'warning');
                return;
            }
            const val = ($('#scanner-ref-input').value || '').trim();
            if (!val) {
                Store.toast('Enter an official participant QR token (e.g. LCQR-XXXX-XXXX-XXXX).', 'warning');
                return;
            }
            if (scannerState === 'scanning') {
                pauseScannerForReview();
            }
            verifyQrTokenWithServer(val);
        });

        $('#scanner-clear-btn')?.addEventListener('click', () => clearVerification(true));
        btnScanNext?.addEventListener('click', () => clearVerification(true));
        $('#btn-confirm-checkin')?.addEventListener('click', confirmActivityCheckin);
        $('#btn-view-scanned-details')?.addEventListener('click', () => {
            if (activeParticipant) openParticipantHistoryModal(activeParticipant);
        });

        // Attendance History Search & Collapsible Advanced Filters
        const histFilterBtn = $('#btn-chk-hist-filters');
        const histAdvPanel = $('#chk-hist-adv-filters');
        const histFilterCount = $('#chk-hist-filter-count');
        const histFilterSelectors = ['#chk-hist-activity', '#chk-hist-venue', '#chk-hist-date'];

        const updateHistFilterBadge = () => {
            if (!histFilterCount) return;
            const active = histFilterSelectors.filter((sel) => Boolean($(sel)?.value)).length;
            histFilterCount.textContent = String(active);
            histFilterCount.hidden = active === 0;
        };

        histFilterBtn?.addEventListener('click', () => {
            if (!histAdvPanel) return;
            const willOpen = histAdvPanel.hidden;
            histAdvPanel.hidden = !willOpen;
            histFilterBtn.classList.toggle('is-open', willOpen);
            histFilterBtn.setAttribute('aria-expanded', String(willOpen));
        });

        const onHistFilter = () => {
            historyPager.reset();
            updateHistFilterBadge();
            renderAttendanceHistory();
        };
        ['#chk-hist-search', ...histFilterSelectors].forEach((sel) => {
            $(sel)?.addEventListener('input', onHistFilter);
            $(sel)?.addEventListener('change', onHistFilter);
        });
        $('#chk-hist-reset')?.addEventListener('click', () => {
            ['#chk-hist-search', ...histFilterSelectors].forEach((sel) => {
                const el = $(sel);
                if (el) el.value = '';
            });
            historyPager.reset();
            updateHistFilterBadge();
            renderAttendanceHistory();
        });
        updateHistFilterBadge();

        // Cleanly release camera hardware when leaving the scanner page
        window.addEventListener('pagehide', releaseStream);
        window.addEventListener('beforeunload', releaseStream);
        $$('.sidebar__link, .sidebar__sublink, [data-portal-logout]').forEach((link) => {
            link.addEventListener('click', releaseStream);
        });

        renderOverview();
    };

    /* ======================================================================
       PAGE: PARTICIPANTS MANAGEMENT (Admin Only — Database-Backed)
       ====================================================================== */
    const initParticipants = (chrome) => {
        const serverPayload = window.__PORTAL_PARTICIPANTS__ || null;
        const state = serverPayload
            ? {
                participants: Array.isArray(serverPayload.participants) ? serverPayload.participants : [],
                activities: Array.isArray(serverPayload.activities) ? serverPayload.activities : [],
                clubs: Array.isArray(serverPayload.clubs) ? serverPayload.clubs : [],
            }
            : null;
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        const getDataset = () => state || Store.loadData();
        const findParticipant = (id) => getDataset().participants.find((x) => x.id === id);
        const upsertParticipant = (updated) => {
            if (!state || !updated) return;
            const idx = state.participants.findIndex((x) => x.recordId === updated.recordId || x.id === updated.id);
            if (idx >= 0) {
                state.participants[idx] = updated;
            } else {
                state.participants.unshift(updated);
            }
        };

        const syncPendingSidebarBadge = () => {
            if (!state) {
                chrome.refreshChrome();
                return;
            }
            const pendingCount = state.participants.filter((p) => p.paymentStatus === 'Pending').length;
            const badge = $('[data-sidebar-badge="pending-payments"]');
            if (badge) {
                badge.textContent = pendingCount;
                badge.hidden = pendingCount === 0;
            }
        };

        const apiRequest = async (url, method, body = null) => {
            const response = await fetch(url, {
                method,
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: body ? JSON.stringify(body) : null,
            });
            const payload = await response.json().catch(() => ({}));
            return { ok: response.ok, status: response.status, payload };
        };

        let reviewingId = null;
        let qrModalParticipantId = null;
        let proofViewerParticipantId = null;
        let activeReviewTab = 'overview';
        let activePartTab = serverPayload?.mode === 'verification' ? 'verification' : 'approved';
        let isProcessingPayment = false;

        /** Build a crisp visual proof-of-payment receipt PNG (or return real uploaded preview URL). */
        const getProofImageUrl = (p) => {
            if (p.payment?.receiptImageUrl) {
                return p.payment.receiptImageUrl;
            }
            const pay = p.payment || { amount: 1500, method: 'Bank Transfer', reference: 'N/A', submittedAt: p.registeredAt, receiptFile: 'receipt.png' };
            const canvas = document.createElement('canvas');
            canvas.width = 680;
            canvas.height = 500;
            const ctx = canvas.getContext('2d');

            // Card background
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, 680, 500);

            // Blue brand header
            const grad = ctx.createLinearGradient(0, 0, 680, 120);
            grad.addColorStop(0, '#001f5c');
            grad.addColorStop(1, '#1e63d6');
            ctx.fillStyle = grad;
            ctx.fillRect(0, 0, 680, 118);

            // Header text
            ctx.fillStyle = '#ffc72c';
            ctx.font = '700 13px "Plus Jakarta Sans", system-ui, sans-serif';
            ctx.fillText('LIONS CLUB EVENT · PAYMENT RECEIPT (SAMPLE)', 36, 44);
            ctx.fillStyle = '#ffffff';
            ctx.font = '800 26px "Plus Jakarta Sans", system-ui, sans-serif';
            ctx.fillText(pay.method || 'Online Payment', 36, 82);

            // Amount pill
            ctx.fillStyle = '#f3f7fe';
            ctx.fillRect(36, 142, 608, 78);
            ctx.strokeStyle = '#c7d8f6';
            ctx.lineWidth = 1.5;
            ctx.strokeRect(36, 142, 608, 78);

            ctx.fillStyle = '#6e7894';
            ctx.font = '700 12px "Plus Jakarta Sans", system-ui, sans-serif';
            ctx.fillText('AMOUNT PAID', 56, 170);
            ctx.fillStyle = '#00338d';
            ctx.font = '800 28px "Plus Jakarta Sans", system-ui, sans-serif';
            ctx.fillText(Store.formatCurrency(pay.amount || 1500), 56, 204);

            // Status pill on right
            ctx.fillStyle = p.paymentStatus === 'Approved' ? '#e7f7ef' : (p.paymentStatus === 'Rejected' ? '#fdeeee' : '#fff5d6');
            ctx.fillRect(486, 166, 138, 30);
            ctx.fillStyle = p.paymentStatus === 'Approved' ? '#14935a' : (p.paymentStatus === 'Rejected' ? '#d23838' : '#b87400');
            ctx.font = '700 13px "Plus Jakarta Sans", system-ui, sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText((p.paymentStatus || 'Pending').toUpperCase(), 555, 186);
            ctx.textAlign = 'left';

            // Transaction rows
            const rows = [
                ['Payer Name', p.fullName],
                ['Registration ID', p.id],
                ['Reference Number', pay.reference || 'N/A'],
                ['Submitted Date', pay.submittedAt || p.registeredAt],
                ['Uploaded File', pay.receiptFile || 'receipt.png'],
            ];
            let y = 256;
            rows.forEach(([label, val], idx) => {
                ctx.fillStyle = '#6e7894';
                ctx.font = '600 14px "Plus Jakarta Sans", system-ui, sans-serif';
                ctx.fillText(label, 40, y);

                ctx.fillStyle = '#0f1b3d';
                ctx.font = '700 14px "Plus Jakarta Sans", system-ui, sans-serif';
                ctx.textAlign = 'right';
                ctx.fillText(String(val || '—'), 640, y);
                ctx.textAlign = 'left';

                if (idx < rows.length - 1) {
                    ctx.strokeStyle = '#e6ecf5';
                    ctx.beginPath();
                    ctx.moveTo(40, y + 14);
                    ctx.lineTo(640, y + 14);
                    ctx.stroke();
                }
                y += 42;
            });

            // Footer watermark
            ctx.fillStyle = '#6e7894';
            ctx.font = '500 12px "Plus Jakarta Sans", system-ui, sans-serif';
            ctx.fillText('Placeholder proof-of-payment preview · Replace with uploaded receipt file via Laravel Storage', 40, 474);

            return canvas.toDataURL('image/png');
        };

        const switchReviewTab = (tabName) => {
            activeReviewTab = tabName;
            $$('[data-review-tab]').forEach((t) => {
                const isActive = t.dataset.reviewTab === tabName;
                t.classList.toggle('is-active', isActive);
                t.setAttribute('aria-selected', String(isActive));
            });
            $$('[data-review-panel]').forEach((panel) => {
                panel.hidden = panel.dataset.reviewPanel !== tabName;
            });
        };

        $$('[data-review-tab]').forEach((tab) => {
            tab.addEventListener('click', () => switchReviewTab(tab.dataset.reviewTab));
        });

        /** Build a crisp scannable QR PNG data URL encoding ONLY the opaque token. */
        const createQrPngDataUrl = (token, pixelSize = 240) => {
            if (!token) return '';
            const canvas = document.createElement('canvas');
            canvas.width = pixelSize;
            canvas.height = pixelSize;
            const ctx = canvas.getContext('2d');
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, pixelSize, pixelSize);

            if (typeof window.qrcode === 'function') {
                const qr = window.qrcode(0, 'M');
                qr.addData(token);
                qr.make();
                const count = qr.getModuleCount();
                const quiet = 2;
                const cell = pixelSize / (count + quiet * 2);
                ctx.fillStyle = '#0f1b3d';
                for (let r = 0; r < count; r++) {
                    for (let c = 0; c < count; c++) {
                        if (qr.isDark(r, c)) {
                            ctx.fillRect(
                                Math.floor((c + quiet) * cell),
                                Math.floor((r + quiet) * cell),
                                Math.ceil(cell),
                                Math.ceil(cell),
                            );
                        }
                    }
                }
                return canvas.toDataURL('image/png');
            }

            // Deterministic offline fallback if CDN library hasn't loaded
            ctx.fillStyle = '#00338d';
            ctx.font = 'bold 14px monospace';
            ctx.textAlign = 'center';
            ctx.fillText(token, pixelSize / 2, pixelSize / 2);
            return canvas.toDataURL('image/png');
        };

        const renderQrInto = (container, token, size = 200) => {
            if (!container || !token) return;
            const dataUrl = createQrPngDataUrl(token, size);
            container.innerHTML = `<img src="${dataUrl}" alt="QR Code for ${esc(token)}" width="${size}" height="${size}">`;
        };

        const populateSelects = () => {
            const data = getDataset();
            const actOpts = data.activities.map((a) => `<option value="${esc(a.id)}">${esc(a.name)}</option>`).join('');
            const clubOpts = data.clubs.map((c) => `<option value="${esc(c.id)}">${esc(c.name)}</option>`).join('');

            $('#part-filter-activity').innerHTML = `<option value="">All Activities</option>${actOpts}`;
            $('#part-filter-club').innerHTML = `<option value="">All Clubs</option>${clubOpts}`;
            $('#edit-part-activity').innerHTML = actOpts;
            $('#edit-part-club').innerHTML = clubOpts;
        };

        const getFiltered = (tab = activePartTab) => {
            const data = getDataset();
            const q = ($('#part-search').value || '').trim().toLowerCase();
            const act = $('#part-filter-activity').value;
            const club = $('#part-filter-club').value;
            const status = $('#part-filter-status').value;
            const emailStatus = $('#part-filter-email')?.value || '';
            const date = $('#part-filter-date').value;

            return data.participants.filter((p) => {
                if (tab === 'approved') {
                    if (p.paymentStatus !== 'Approved') return false;
                } else {
                    const targetStatus = status === 'Rejected' ? 'Rejected' : 'Pending';
                    if (p.paymentStatus !== targetStatus) return false;
                }
                if (q && !(
                    p.fullName.toLowerCase().includes(q)
                    || p.email.toLowerCase().includes(q)
                    || p.id.toLowerCase().includes(q)
                    || (p.qr?.token || '').toLowerCase().includes(q)
                )) return false;
                if (act && p.activityId !== act) return false;
                if (club && p.clubId !== club) return false;
                if (emailStatus && (p.emailConfirmation?.status || 'Pending') !== emailStatus) return false;
                if (date && p.registeredAt !== date) return false;
                return true;
            });
        };

        const approvedPager = createPaginator('#approved-participants-tbody', { pageSize: 5 });
        const verificationPager = createPaginator('#verification-participants-tbody', { pageSize: 5 });

        const switchPartTab = (tabName) => {
            activePartTab = tabName === 'verification' ? 'verification' : 'approved';
            $$('[data-part-tab]').forEach((tabBtn) => {
                const isActive = tabBtn.dataset.partTab === activePartTab;
                tabBtn.classList.toggle('is-active', isActive);
                tabBtn.setAttribute('aria-selected', String(isActive));
            });
            $$('[data-part-panel]').forEach((panel) => {
                panel.hidden = panel.dataset.partPanel !== activePartTab;
            });
            const heading = $('#part-table-heading');
            const sub = $('#part-table-sub');
            if (heading) {
                heading.textContent = activePartTab === 'approved' ? 'Approved Participants' : 'Payment Verification';
            }
            if (sub) {
                sub.textContent = activePartTab === 'approved'
                    ? 'Participants with verified payments and issued event QR codes'
                    : 'Submitted registrations awaiting manual payment proof review';
            }
            approvedPager.reset();
            verificationPager.reset();
            render();
        };

        $$('[data-part-tab]').forEach((tabBtn) => {
            tabBtn.addEventListener('click', () => switchPartTab(tabBtn.dataset.partTab));
        });

        const render = () => {
            const data = getDataset();
            const actMap = Object.fromEntries(data.activities.map((a) => [a.id, a.name]));
            const clubMap = Object.fromEntries(data.clubs.map((c) => [c.id, c.name]));

            const approvedCount = data.participants.filter((p) => p.paymentStatus === 'Approved').length;
            const pendingCount = data.participants.filter((p) => p.paymentStatus === 'Pending').length;
            const qrReadyCount = data.participants.filter((p) => Boolean(p.qr?.token)).length;
            const failedEmailCount = data.participants.filter((p) => p.emailConfirmation?.status === 'Failed').length;

            $('[data-kpi="part_total"]').textContent = fmt(data.participants.length);
            $('[data-kpi="part_approved"]').textContent = fmt(approvedCount);
            const qrMetaEl = $('[data-kpi-meta="part_qr_meta"]');
            if (qrMetaEl) qrMetaEl.textContent = `${fmt(qrReadyCount)} QR generated`;
            $('[data-kpi="part_pending"]').textContent = fmt(pendingCount);
            const failedEl = $('[data-kpi="part_email_failed"]');
            if (failedEl) failedEl.textContent = fmt(failedEmailCount);
            const approvedTabBadge = $('#part-tab-approved-count');
            const verificationTabBadge = $('#part-tab-verification-count');
            if (approvedTabBadge) approvedTabBadge.textContent = fmt(approvedCount);
            if (verificationTabBadge) verificationTabBadge.textContent = fmt(pendingCount);
            syncPendingSidebarBadge();

            // Render Tab 1: Approved Participants
            const approvedRows = getFiltered('approved');
            const approvedTbody = $('#approved-participants-tbody');
            if (approvedTbody) {
                approvedPager.render(approvedRows, (slice) => {
                    approvedTbody.innerHTML = slice.length
                        ? slice.map((p) => `
                            <tr>
                                <td><span class="p-table__id">${esc(p.id)}</span></td>
                                <td><span class="p-table__primary">${esc(p.fullName)}</span></td>
                                <td><span class="p-table__sub" style="margin-top:0; font-size:13px;">${esc(p.email)}</span></td>
                                <td>${esc(p.activityName || actMap[p.activityId] || p.activityId)}</td>
                                <td>${esc(p.clubName || clubMap[p.clubId] || p.clubId)}</td>
                                <td style="white-space:nowrap;">${esc(p.registeredAt)}</td>
                                <td>
                                    <div class="p-table__actions">
                                        <button type="button" class="p-btn p-btn--ghost p-btn--sm" data-review-participant="${esc(p.id)}">View Details</button>
                                        <button type="button" class="p-icon-btn" title="Edit participant" aria-label="Edit ${esc(p.fullName)}" data-edit-participant="${esc(p.id)}">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/></svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        `).join('')
                        : '<tr><td colspan="7" class="p-table__empty">No approved participants match the current filters.</td></tr>';

                    $$('[data-review-participant]', approvedTbody).forEach((btn) => btn.addEventListener('click', () => openReview(btn.dataset.reviewParticipant)));
                    $$('[data-edit-participant]', approvedTbody).forEach((btn) => btn.addEventListener('click', () => openEdit(btn.dataset.editParticipant)));
                });
            }

            // Render Tab 2: Payment Verification
            const verificationRows = getFiltered('verification');
            const verificationTbody = $('#verification-participants-tbody');
            if (verificationTbody) {
                verificationPager.render(verificationRows, (slice) => {
                    verificationTbody.innerHTML = slice.length
                        ? slice.map((p) => {
                            const proofFile = p.payment?.receiptFile || 'receipt.png';
                            const submittedAt = p.payment?.submittedAt || p.registeredAt;
                            const isPending = p.paymentStatus === 'Pending';
                            return `
                                <tr>
                                    <td><span class="p-table__id">${esc(p.id)}</span></td>
                                    <td><span class="p-table__primary">${esc(p.fullName)}</span></td>
                                    <td><span class="p-table__sub" style="margin-top:0; font-size:13px;">${esc(p.email)}</span></td>
                                    <td>${esc(p.activityName || actMap[p.activityId] || p.activityId)}</td>
                                    <td>${esc(p.clubName || clubMap[p.clubId] || p.clubId)}</td>
                                    <td>
                                        <button type="button" class="p-link-btn" data-quick-proof="${esc(p.id)}">${esc(proofFile)}</button>
                                    </td>
                                    <td style="white-space:nowrap;">${esc(submittedAt)}</td>
                                    <td>${Store.statusBadge(p.paymentStatus)}</td>
                                    <td>
                                        <div class="p-table__actions">
                                            <button type="button" class="p-btn p-btn--ghost p-btn--sm" data-quick-proof="${esc(p.id)}">View Proof</button>
                                            ${isPending ? `<button type="button" class="p-btn p-btn--success p-btn--sm" data-inline-payment-action="Approved" data-participant-id="${esc(p.id)}">Approve</button>` : ''}
                                            ${isPending ? `<button type="button" class="p-btn p-btn--danger-soft p-btn--sm" data-inline-payment-action="Rejected" data-participant-id="${esc(p.id)}">Reject</button>` : ''}
                                            <button type="button" class="p-btn p-btn--ghost p-btn--sm" data-review-participant="${esc(p.id)}">Review</button>
                                        </div>
                                    </td>
                                </tr>
                            `;
                        }).join('')
                        : '<tr><td colspan="9" class="p-table__empty">No pending payments awaiting verification.</td></tr>';

                    $$('[data-quick-proof]', verificationTbody).forEach((btn) => btn.addEventListener('click', () => openProofViewer(btn.dataset.quickProof)));
                    $$('[data-review-participant]', verificationTbody).forEach((btn) => btn.addEventListener('click', () => openReview(btn.dataset.reviewParticipant)));
                    $$('[data-inline-payment-action]', verificationTbody).forEach((btn) => {
                        btn.addEventListener('click', () => submitPaymentDecision(btn.dataset.participantId, btn.dataset.inlinePaymentAction, { fromModal: false }));
                    });
                });
            }
        };

        const populateReviewModal = (p, data) => {
            const actMap = Object.fromEntries(data.activities.map((a) => [a.id, a.name]));
            const clubMap = Object.fromEntries(data.clubs.map((c) => [c.id, c.name]));
            const qrStatus = p.qr?.status || 'Not Generated';
            const emailStatus = p.emailConfirmation?.status || 'Pending';
            const pay = p.payment || { amount: 1500, method: 'Pending Submission', reference: 'N/A', submittedAt: p.registeredAt, receiptFile: 'no-receipt.png' };

            $('#review-dialog-title').textContent = p.fullName;
            $('#review-header-id').textContent = p.id;

            $('#review-participant-info').innerHTML = `
                <div class="detail-row"><dt>Email</dt><dd>${esc(p.email)}</dd></div>
                <div class="detail-row"><dt>Address</dt><dd>${esc(p.address)}</dd></div>
                <div class="detail-row"><dt>Activity</dt><dd>${esc(p.activityName || actMap[p.activityId] || p.activityId)}</dd></div>
                <div class="detail-row"><dt>Club</dt><dd>${esc(p.clubName || clubMap[p.clubId] || p.clubId)}</dd></div>
                <div class="detail-row"><dt>Registered</dt><dd>${esc(p.registeredAt)}</dd></div>
            `;

            $('#review-payment-info').innerHTML = `
                <div class="detail-row"><dt>Amount</dt><dd>${Store.formatCurrency(pay.amount)}</dd></div>
                <div class="detail-row"><dt>Method</dt><dd>${esc(pay.method)}</dd></div>
                <div class="detail-row"><dt>Reference No.</dt><dd class="p-table__id">${esc(pay.reference)}</dd></div>
                <div class="detail-row"><dt>Submitted</dt><dd>${esc(pay.submittedAt)}</dd></div>
                <div class="detail-row"><dt>Attendance</dt><dd>${Store.statusBadge(p.attendanceStatus)}</dd></div>
            `;

            const proofImgUrl = getProofImageUrl(p);
            const isPdf = Boolean(pay.isPdf);
            $('#review-receipt-file').textContent = pay.receiptFile || 'receipt.png';
            const receiptMeta = $('#review-receipt-meta');
            if (receiptMeta) {
                receiptMeta.textContent = `${Store.formatCurrency(pay.amount)} · ${pay.method} · Ref ${pay.reference}`;
            }
            const proofSub = $('#review-proof-sub');
            if (proofSub) {
                proofSub.textContent = `File: ${pay.receiptFile || 'receipt.png'} · Ref: ${pay.reference}`;
            }
            const proofStage = $('#review-proof-stage');
            const proofPdfStage = $('#review-proof-pdf-stage');
            const proofImg = $('#review-proof-img');
            if (isPdf) {
                if (proofStage) proofStage.hidden = true;
                if (proofPdfStage) proofPdfStage.hidden = false;
                const pdfName = $('#review-proof-pdf-name');
                const pdfLink = $('#btn-open-proof-pdf');
                if (pdfName) pdfName.textContent = pay.receiptFile || 'receipt.pdf';
                if (pdfLink) pdfLink.href = proofImgUrl;
            } else {
                if (proofStage) proofStage.hidden = false;
                if (proofPdfStage) proofPdfStage.hidden = true;
                if (proofImg) proofImg.src = proofImgUrl;
            }

            // Show Official QR Code & Email panel ONLY when Payment is Approved & QR token exists
            const qrPanel = $('#review-qr-panel');
            const qrEmpty = $('#review-qr-empty');
            const isApprovedWithQr = p.paymentStatus === 'Approved' && Boolean(p.qr?.token);
            if (qrPanel) qrPanel.hidden = !isApprovedWithQr;
            if (qrEmpty) qrEmpty.hidden = isApprovedWithQr;

            if (isApprovedWithQr) {
                renderQrInto($('#review-qr-box'), p.qr.token, 160);
                $('#review-qr-token').textContent = p.qr.token;
                $('#review-qr-meta').textContent = p.qr.generatedAt
                    ? `Generated ${p.qr.generatedAt} · Reused on email resend`
                    : 'Unique non-PII verification token linked to this registration.';
                $('#review-qr-badges').innerHTML = `${Store.statusBadge(qrStatus)} ${Store.statusBadge(emailStatus)}`;
                $('#review-email-note').textContent = p.emailConfirmation?.note
                    || (emailStatus === 'Failed'
                        ? 'Previous email delivery failed. Click Resend Confirmation Email to retry using the existing QR code.'
                        : (emailStatus === 'Sent'
                            ? `Confirmation email sent${p.emailConfirmation?.sentAt ? ` on ${p.emailConfirmation.sentAt}` : ''}.`
                            : 'Confirmation email is ready to be sent.'));
            }

            // Prevent duplicate approval clicks when already Approved
            const approveBtn = $('#btn-approve-payment');
            const approveLabel = approveBtn?.querySelector('[data-approve-label]');
            const hint = $('#review-approval-hint');
            if (approveBtn && approveLabel) {
                const alreadyApproved = p.paymentStatus === 'Approved';
                approveBtn.disabled = alreadyApproved;
                approveLabel.textContent = alreadyApproved ? 'Payment Approved' : 'Approve Payment';
                if (hint) {
                    hint.textContent = alreadyApproved
                        ? 'Payment approved. Check the QR & Email tab to view or resend.'
                        : 'Review the proof of payment before approving.';
                }
            }
        };

        const openProofViewer = (id) => {
            const p = findParticipant(id);
            if (!p) return;
            if (p.payment?.isPdf && p.payment?.receiptImageUrl) {
                window.open(p.payment.receiptImageUrl, '_blank', 'noopener');
                return;
            }
            proofViewerParticipantId = id;
            const pay = p.payment || { amount: 1500, method: 'Bank Transfer', reference: 'N/A', receiptFile: 'receipt.png' };
            $('#proof-viewer-title').textContent = `Proof of Payment — ${p.fullName}`;
            $('#proof-viewer-sub').textContent = `${p.id} · ${Store.formatCurrency(pay.amount)} via ${pay.method} (Ref: ${pay.reference})`;
            $('#proof-viewer-img').src = getProofImageUrl(p);
            $('#proof-viewer-meta').textContent = `File: ${pay.receiptFile || 'receipt.png'}`;
            openDialog($('#proof-viewer-dialog'));
        };

        const downloadProofImage = (id) => {
            const p = findParticipant(id);
            if (!p) return;
            const link = document.createElement('a');
            link.href = p.payment?.receiptDownloadUrl || getProofImageUrl(p);
            link.download = p.payment?.receiptFile || `${p.id}-proof-of-payment.png`;
            document.body.appendChild(link);
            link.click();
            link.remove();
            Store.toast(`Downloaded proof of payment for ${p.fullName}.`, 'success');
        };

        const openReview = (id) => {
            const data = getDataset();
            const p = findParticipant(id);
            if (!p) return;
            reviewingId = id;
            switchReviewTab('overview');
            populateReviewModal(p, data);
            openDialog($('#payment-review-dialog'));
        };

        $('#btn-open-proof-viewer')?.addEventListener('click', () => {
            if (reviewingId) openProofViewer(reviewingId);
        });
        $$('[data-view-proof-trigger]').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (reviewingId) openProofViewer(reviewingId);
            });
        });
        $('#btn-download-proof')?.addEventListener('click', () => {
            if (reviewingId) downloadProofImage(reviewingId);
        });
        $('#btn-lightbox-download-proof')?.addEventListener('click', () => {
            if (proofViewerParticipantId) downloadProofImage(proofViewerParticipantId);
        });

        const openQrModal = (id) => {
            const p = findParticipant(id);
            if (!p || !p.qr?.token) {
                Store.toast('QR code is only available after payment is approved.', 'warning');
                return;
            }
            qrModalParticipantId = id;
            $('#qr-modal-sub').textContent = `Registration ${p.id}`;
            $('#qr-modal-name').textContent = p.fullName;
            $('#qr-modal-token').textContent = p.qr.token;
            renderQrInto($('#qr-modal-box'), p.qr.token, 240);
            openDialog($('#qr-code-dialog'));
        };

        const openEmailPreview = (id) => {
            const data = getDataset();
            const p = findParticipant(id);
            if (!p || !p.qr?.token) return;
            const actMap = Object.fromEntries(data.activities.map((a) => [a.id, a.name]));
            const clubMap = Object.fromEntries(data.clubs.map((c) => [c.id, c.name]));
            const qrDataUrl = createQrPngDataUrl(p.qr.token, 200);

            $('#email-prev-meta').textContent = `To: ${p.email} · Subject: Your Event Registration is Confirmed!`;
            $('#email-preview-body').innerHTML = `
                <div class="email-card">
                    <div class="email-card__head">
                        <img src="/images/lions-logo.png" alt="Lions Clubs International">
                        <span class="p-badge p-badge--yellow p-badge--plain" style="margin-bottom:8px;">Payment Verified</span>
                        <h3>Your Event Registration is Confirmed!</h3>
                        <p style="font-size:13px; color:rgba(255,255,255,0.85); margin-top:4px;">Lions Club Event</p>
                    </div>
                    <div class="email-card__body">
                        <p><strong style="color:var(--ink);">Hello ${esc(p.fullName)},</strong><br>Your registration payment has been successfully verified by the Lions Club organizers. Your official event entry QR code is included below.</p>
                        <div class="p-card p-card--soft" style="padding:14px;">
                            <dl class="detail-list">
                                <div class="detail-row"><dt>Full Name</dt><dd>${esc(p.fullName)}</dd></div>
                                <div class="detail-row"><dt>Email Address</dt><dd>${esc(p.email)}</dd></div>
                                <div class="detail-row"><dt>Selected Activity</dt><dd>${esc(p.activityName || actMap[p.activityId] || p.activityId)}</dd></div>
                                <div class="detail-row"><dt>Club</dt><dd>${esc(p.clubName || clubMap[p.clubId] || p.clubId)}</dd></div>
                                <div class="detail-row"><dt>Reference Number</dt><dd class="p-table__id">${esc(p.id)}</dd></div>
                            </dl>
                        </div>
                        <div class="email-card__qr">
                            <strong style="color:var(--ink);">Official Event Entry QR Code</strong>
                            <span class="p-help">Present this QR code at the event venue for check-in scanning and verification.</span>
                            <img src="${qrDataUrl}" alt="Participant QR Code" width="176" height="176" style="border:1px solid var(--border); border-radius:12px; padding:6px;">
                            <span class="p-table__id">${esc(p.qr.token)}</span>
                            <span class="p-help">A downloadable PNG copy of this QR code is also attached to this email.</span>
                        </div>
                        <div class="email-card__reminder">
                            <strong>Reminder:</strong> Keep this QR code accessible on your mobile phone or bring a printed copy to the venue.
                        </div>
                        <p class="p-help">Organizer Contact: contact@example.com · +00 000 000 0000</p>
                    </div>
                    <div class="email-card__foot">&copy; ${new Date().getFullYear()} Lions Club Event Registration</div>
                </div>
            `;
            openDialog($('#email-preview-dialog'));
        };

        const triggerResendEmail = async (id) => {
            const p = findParticipant(id);
            if (!p || p.paymentStatus !== 'Approved' || !p.qr?.token) {
                Store.toast('Payment must be approved before resending a confirmation email.', 'warning');
                return;
            }
            if (!p.endpoints?.resendEmail) return;

            const resendBtns = [$('#btn-resend-email'), $('#btn-email-preview-resend')].filter(Boolean);
            resendBtns.forEach((b) => { b.disabled = true; });

            try {
                const { ok, payload } = await apiRequest(p.endpoints.resendEmail, 'POST');
                if (payload.participant) {
                    upsertParticipant(payload.participant);
                    if (reviewingId === id) {
                        populateReviewModal(payload.participant, getDataset());
                    }
                    render();
                }
                Store.toast(
                    payload.message || (ok ? 'Confirmation email resent.' : 'Failed to resend confirmation email.'),
                    ok ? 'success' : 'danger',
                );
            } catch {
                Store.toast('Network error while resending confirmation email.', 'danger');
            } finally {
                resendBtns.forEach((b) => { b.disabled = false; });
            }
        };

        $('#btn-open-qr-modal')?.addEventListener('click', () => {
            if (reviewingId) openQrModal(reviewingId);
        });
        $('#btn-preview-email')?.addEventListener('click', () => {
            if (reviewingId) openEmailPreview(reviewingId);
        });
        $('#btn-resend-email')?.addEventListener('click', () => {
            if (reviewingId) triggerResendEmail(reviewingId);
        });
        $('#btn-email-preview-resend')?.addEventListener('click', () => {
            if (reviewingId) triggerResendEmail(reviewingId);
        });
        $('#btn-download-qr-png')?.addEventListener('click', () => {
            const p = findParticipant(qrModalParticipantId);
            if (!p || !p.qr?.token) return;
            const link = document.createElement('a');
            link.href = createQrPngDataUrl(p.qr.token, 480);
            link.download = `${p.id}-qr-code.png`;
            document.body.appendChild(link);
            link.click();
            link.remove();
            Store.toast(`Downloaded ${p.id}-qr-code.png`, 'success');
        });

        const openEdit = (id) => {
            const p = findParticipant(id);
            if (!p) return;
            const form = $('#edit-participant-form');
            form.elements.id.value = p.id;
            form.elements.fullName.value = p.fullName;
            form.elements.email.value = p.email;
            form.elements.address.value = p.address;
            form.elements.activityId.value = p.activityId;
            form.elements.clubId.value = p.clubId;
            openDialog($('#edit-participant-dialog'));
        };

        const submitPaymentDecision = async (participantId, newStatus, { fromModal = true } = {}) => {
            if (!participantId || isProcessingPayment) return;
            const p = findParticipant(participantId);
            if (!p || !p.endpoints?.paymentStatus) return;

            if (newStatus === 'Approved' && p.paymentStatus === 'Approved') {
                Store.toast('Payment is already approved. Existing QR code preserved.', 'warning');
                return;
            }

            isProcessingPayment = true;
            const actionButtons = [
                ...$$('[data-payment-action]'),
                ...$$(`[data-inline-payment-action][data-participant-id="${CSS.escape(participantId)}"]`),
            ];
            actionButtons.forEach((b) => { b.disabled = true; });

            try {
                const { ok, payload } = await apiRequest(p.endpoints.paymentStatus, 'PATCH', { status: newStatus });

                if (!ok || !payload.participant) {
                    Store.toast(payload.message || 'Unable to update payment status.', 'danger');
                    return;
                }

                upsertParticipant(payload.participant);
                render();

                if (newStatus === 'Approved') {
                    if (fromModal && reviewingId === participantId) {
                        populateReviewModal(payload.participant, getDataset());
                        switchReviewTab('qr');
                    }
                    Store.toast(
                        payload.message || 'Payment approved and moved to Approved Participants.',
                        payload.email_delivered === false ? 'warning' : 'success',
                    );
                } else {
                    if (fromModal) {
                        closeDialog($('#payment-review-dialog'));
                    }
                    Store.toast(
                        payload.message || `Payment status updated to ${newStatus}.`,
                        newStatus === 'Rejected' ? 'danger' : 'default',
                    );
                }
            } catch {
                Store.toast('Network error while saving payment decision.', 'danger');
            } finally {
                isProcessingPayment = false;
                const current = findParticipant(participantId);
                actionButtons.forEach((b) => {
                    if (b.dataset.paymentAction === 'Approved' && current?.paymentStatus === 'Approved') {
                        b.disabled = true;
                    } else {
                        b.disabled = false;
                    }
                });
            }
        };

        $$('[data-payment-action]').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (reviewingId) {
                    submitPaymentDecision(reviewingId, btn.dataset.paymentAction, { fromModal: true });
                }
            });
        });

        $('#edit-participant-form')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const form = e.target;
            const p = findParticipant(form.elements.id.value);
            if (!p || !p.endpoints?.update) return;

            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) submitBtn.disabled = true;

            try {
                const { ok, payload } = await apiRequest(p.endpoints.update, 'PUT', {
                    full_name: form.elements.fullName.value.trim(),
                    email: form.elements.email.value.trim(),
                    address: form.elements.address.value.trim(),
                    activity: form.elements.activityId.value,
                    club: form.elements.clubId.value,
                });

                if (!ok || !payload.participant) {
                    Store.toast(payload.message || 'Failed to update participant details.', 'danger');
                    return;
                }

                upsertParticipant(payload.participant);
                closeDialog($('#edit-participant-dialog'));
                render();
                Store.toast('Participant details updated.', 'success');
            } catch {
                Store.toast('Network error while updating participant details.', 'danger');
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });

        const partFilterBtn = $('#btn-part-toggle-filters');
        const partAdvPanel = $('#part-advanced-filters');
        const partFilterCountEl = $('#part-filter-count');
        const partAdvSelectors = ['#part-filter-activity', '#part-filter-club', '#part-filter-status', '#part-filter-email', '#part-filter-date'];

        const updatePartFilterBadge = () => {
            if (!partFilterCountEl) return;
            const active = partAdvSelectors.filter((sel) => Boolean($(sel)?.value)).length;
            partFilterCountEl.textContent = String(active);
            partFilterCountEl.hidden = active === 0;
        };

        partFilterBtn?.addEventListener('click', () => {
            if (!partAdvPanel) return;
            const willOpen = partAdvPanel.hidden;
            partAdvPanel.hidden = !willOpen;
            partFilterBtn.classList.toggle('is-open', willOpen);
            partFilterBtn.setAttribute('aria-expanded', String(willOpen));
        });

        const onFilterChange = () => {
            approvedPager.reset();
            verificationPager.reset();
            updatePartFilterBadge();
            render();
        };

        ['#part-search', ...partAdvSelectors].forEach((sel) => {
            $(sel)?.addEventListener('input', onFilterChange);
            $(sel)?.addEventListener('change', onFilterChange);
        });

        $('#part-reset-filters')?.addEventListener('click', () => {
            $('#part-search').value = '';
            $('#part-filter-activity').value = '';
            $('#part-filter-club').value = '';
            $('#part-filter-status').value = '';
            if ($('#part-filter-email')) $('#part-filter-email').value = '';
            $('#part-filter-date').value = '';
            approvedPager.reset();
            verificationPager.reset();
            updatePartFilterBadge();
            render();
        });
        updatePartFilterBadge();

        $('#btn-export-participants')?.addEventListener('click', () => {
            const data = getDataset();
            const actMap = Object.fromEntries(data.activities.map((a) => [a.id, a.name]));
            const clubMap = Object.fromEntries(data.clubs.map((c) => [c.id, c.name]));
            const rows = getFiltered().map((p) => [
                p.id, p.fullName, p.email, p.address, p.activityName || actMap[p.activityId] || p.activityId, p.clubName || clubMap[p.clubId] || p.clubId, p.paymentStatus, p.qr?.status || 'Not Generated', p.qr?.token || '', p.emailConfirmation?.status || 'Pending', p.registeredAt,
            ]);
            Store.downloadCsv('lions-participants.csv', ['Registration ID', 'Full Name', 'Email', 'Address', 'Selected Activity', 'Club', 'Payment Status', 'QR Status', 'QR Token', 'Email Status', 'Registration Date'], rows);
            Store.toast(`Exported ${rows.length} participant records to CSV.`, 'success');
        });

        populateSelects();
        render();
    };



    /* ======================================================================
       PAGE: ACTIVITIES MANAGEMENT (Admin Only — Database-Backed)
       ====================================================================== */
    const initActivities = () => {
        const serverPayload = window.__PORTAL_ACTIVITIES__ || null;
        const state = serverPayload
            ? {
                activities: Array.isArray(serverPayload.activities) ? serverPayload.activities : [],
                storeUrl: serverPayload.storeUrl || '/portal/activities',
            }
            : null;
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        const getActivities = () => (state ? state.activities : Store.loadData().activities);
        const findActivity = (id) => getActivities().find((x) => x.id === id);
        const upsertActivity = (updated) => {
            if (!state || !updated) return;
            const idx = state.activities.findIndex((x) => x.recordId === updated.recordId || x.id === updated.id);
            if (idx >= 0) {
                state.activities[idx] = updated;
            } else {
                state.activities.push(updated);
            }
        };

        const apiRequest = async (url, method, body = null) => {
            const response = await fetch(url, {
                method,
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: body ? JSON.stringify(body) : null,
            });
            const payload = await response.json().catch(() => ({}));
            return { ok: response.ok, status: response.status, payload };
        };

        const firstValidationMessage = (payload, fallback) => {
            if (payload?.errors) {
                const first = Object.values(payload.errors)[0];
                if (Array.isArray(first) && first[0]) return first[0];
            }
            return payload?.message || fallback;
        };

        let pendingDeleteId = null;
        const activitiesPager = createPaginator('#activities-tbody', { pageSize: 5 });
        const actPartPager = createPaginator('#act-part-tbody', { pageSize: 5 });

        // Single floating 3-dot row menu (never clipped by table overflow)
        let openMenuActId = null;
        let openMenuBtn = null;
        const menuEl = document.createElement('div');
        menuEl.id = 'act-row-menu';
        menuEl.className = 'act-dropdown';
        menuEl.setAttribute('role', 'menu');
        menuEl.hidden = true;
        document.body.appendChild(menuEl);

        const closeRowMenu = () => {
            menuEl.hidden = true;
            if (openMenuBtn) openMenuBtn.setAttribute('aria-expanded', 'false');
            openMenuActId = null;
            openMenuBtn = null;
        };

        const openRowMenu = (actId, triggerBtn) => {
            if (openMenuActId === actId && !menuEl.hidden) {
                closeRowMenu();
                return;
            }
            const item = findActivity(actId);
            if (!item) return;

            if (openMenuBtn) openMenuBtn.setAttribute('aria-expanded', 'false');
            openMenuActId = actId;
            openMenuBtn = triggerBtn;
            triggerBtn.setAttribute('aria-expanded', 'true');

            const attendanceUrl = item.endpoints?.attendance || `/portal/activities/${encodeURIComponent(item.id)}/attendance`;
            menuEl.innerHTML = `
                <a href="${attendanceUrl}" class="act-dropdown__item" role="menuitem">
                    <svg class="icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><polyline points="16 11 18 13 22 9"/></svg>
                    <span>Attendance Monitoring</span>
                </a>
                <button type="button" class="act-dropdown__item" role="menuitem" data-menu-action="edit">
                    <svg class="icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/></svg>
                    <span>Edit Activity</span>
                </button>
                <button type="button" class="act-dropdown__item" role="menuitem" data-menu-action="toggle">
                    <svg class="icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
                    <span>${item.status === 'Active' ? 'Disable Activity' : 'Enable Activity'}</span>
                </button>
                <div class="act-dropdown__sep" role="separator"></div>
                <button type="button" class="act-dropdown__item act-dropdown__item--danger" role="menuitem" data-menu-action="delete">
                    <svg class="icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                    <span>Delete Activity</span>
                </button>
            `;

            menuEl.hidden = false;
            const rect = triggerBtn.getBoundingClientRect();
            const menuRect = menuEl.getBoundingClientRect();
            const left = Math.max(12, Math.min(window.innerWidth - menuRect.width - 12, rect.right - menuRect.width));
            const fitsBelow = rect.bottom + 6 + menuRect.height <= window.innerHeight - 12;
            const top = fitsBelow ? rect.bottom + 6 : Math.max(12, rect.top - menuRect.height - 6);
            menuEl.style.left = `${left}px`;
            menuEl.style.top = `${top}px`;
        };

        menuEl.addEventListener('click', async (e) => {
            const btn = e.target.closest('[data-menu-action]');
            if (!btn || !openMenuActId) return;
            const actId = openMenuActId;
            const action = btn.dataset.menuAction;
            closeRowMenu();

            const item = findActivity(actId);
            if (!item) return;

            if (action === 'toggle') {
                if (!item.endpoints?.status) return;
                try {
                    const { ok, payload } = await apiRequest(item.endpoints.status, 'PATCH');
                    if (!ok || !payload.activity) {
                        Store.toast(firstValidationMessage(payload, 'Unable to update activity status.'), 'danger');
                        return;
                    }
                    upsertActivity(payload.activity);
                    render();
                    Store.toast(payload.message || `${payload.activity.name} status updated.`, 'success');
                } catch {
                    Store.toast('Network error while updating activity status.', 'danger');
                }
            } else if (action === 'edit') {
                const form = $('#activity-form');
                $('#act-dialog-title').textContent = `Edit ${item.name}`;
                form.elements.id.value = item.id;
                form.elements.name.value = item.name;
                if (form.elements.venue) form.elements.venue.value = item.venue || '';
                if (form.elements.schedule) form.elements.schedule.value = item.schedule || '';
                form.elements.description.value = item.description;
                form.elements.availability.value = item.availability;
                form.elements.status.value = item.status;
                openDialog($('#activity-form-dialog'));
            } else if (action === 'delete') {
                pendingDeleteId = item.id;
                $('#act-del-msg').textContent = `Are you sure you want to delete "${item.name}" (${item.id})?`;
                openDialog($('#activity-delete-dialog'));
            }
        });

        document.addEventListener('click', (e) => {
            if (!menuEl.hidden && !menuEl.contains(e.target) && !e.target.closest('[data-act-menu]')) {
                closeRowMenu();
            }
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !menuEl.hidden) closeRowMenu();
        });
        window.addEventListener('scroll', closeRowMenu, true);
        window.addEventListener('resize', closeRowMenu);

        const render = () => {
            closeRowMenu();
            const activities = getActivities();
            const q = ($('#act-search').value || '').trim().toLowerCase();
            const status = $('#act-filter-status').value;

            const rows = activities.filter((a) => {
                if (q && !(a.name.toLowerCase().includes(q) || a.id.toLowerCase().includes(q) || a.description.toLowerCase().includes(q))) return false;
                if (status && a.status !== status) return false;
                return true;
            });

            const tbody = $('#activities-tbody');
            activitiesPager.render(rows, (slice) => {
                tbody.innerHTML = slice.length
                    ? slice.map((a) => {
                        const count = typeof a.participantsCount === 'number'
                            ? a.participantsCount
                            : (Array.isArray(a.participants) ? a.participants.length : 0);
                        return `
                            <tr>
                                <td><span class="p-table__id">${esc(a.id)}</span></td>
                                <td>
                                    <span class="p-table__primary">${esc(a.name)}</span>
                                    ${a.schedule ? `<span class="p-table__sub">${esc(a.schedule)}</span>` : ''}
                                </td>
                                <td>${esc(a.venue || 'Venue TBA')}</td>
                                <td><span class="act-desc-preview" title="${esc(a.description)}">${esc(a.description)}</span></td>
                                <td>
                                    <button type="button" class="p-link-btn" data-act-participants="${esc(a.id)}">${count} participant${count === 1 ? '' : 's'}</button>
                                </td>
                                <td>${Store.statusBadge(a.status)}</td>
                                <td>
                                    <button type="button" class="act-menu-btn" aria-label="Actions for ${esc(a.name)}" aria-haspopup="menu" aria-expanded="false" data-act-menu="${esc(a.id)}">
                                        <svg class="icon" width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="5" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="12" cy="19" r="1.8"/></svg>
                                    </button>
                                </td>
                            </tr>
                        `;
                    }).join('')
                    : '<tr><td colspan="7" class="p-table__empty">No activities found.</td></tr>';

                $$('[data-act-menu]').forEach((btn) => {
                    btn.addEventListener('click', (e) => {
                        e.stopPropagation();
                        openRowMenu(btn.dataset.actMenu, btn);
                    });
                });

                $$('[data-act-participants]').forEach((btn) => btn.addEventListener('click', () => {
                    const item = findActivity(btn.dataset.actParticipants);
                    if (!item) return;
                    const list = Array.isArray(item.participants) ? item.participants : [];
                    $('#act-part-title').textContent = `${item.name} — Registered Participants`;
                    $('#act-part-sub').textContent = `${list.length} total registered`;
                    actPartPager.reset();
                    actPartPager.render(list, (pSlice) => {
                        $('#act-part-tbody').innerHTML = pSlice.length
                            ? pSlice.map((p) => `
                                <tr>
                                    <td><span class="p-table__id">${esc(p.id)}</span></td>
                                    <td><span class="p-table__primary">${esc(p.fullName)}</span><span class="p-table__sub">${esc(p.email)}</span></td>
                                    <td>${esc(p.clubName || p.clubId || '—')}</td>
                                    <td>${Store.statusBadge(p.paymentStatus)}</td>
                                    <td>${esc(p.registeredAt)}</td>
                                </tr>
                            `).join('')
                            : '<tr><td colspan="5" class="p-table__empty">No participants registered for this activity yet.</td></tr>';
                    });
                    openDialog($('#activity-participants-dialog'));
                }));
            });
        };

        $('#btn-add-activity')?.addEventListener('click', () => {
            const form = $('#activity-form');
            form.reset();
            form.elements.id.value = '';
            $('#act-dialog-title').textContent = 'Add New Activity';
            openDialog($('#activity-form-dialog'));
        });

        $('#activity-form')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const form = e.target;
            const id = form.elements.id.value;
            const existing = id ? findActivity(id) : null;
            const url = existing?.endpoints?.update || state?.storeUrl || '/portal/activities';
            const method = existing ? 'PUT' : 'POST';

            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) submitBtn.disabled = true;

            try {
                const { ok, payload } = await apiRequest(url, method, {
                    name: form.elements.name.value.trim(),
                    venue: form.elements.venue?.value.trim() || '',
                    schedule: form.elements.schedule?.value.trim() || '',
                    description: form.elements.description.value.trim(),
                    availability: form.elements.availability.value,
                    status: form.elements.status.value,
                });

                if (!ok || !payload.activity) {
                    Store.toast(firstValidationMessage(payload, 'Unable to save activity. Please check your inputs.'), 'danger');
                    return;
                }

                upsertActivity(payload.activity);
                closeDialog($('#activity-form-dialog'));
                render();
                Store.toast(payload.message || 'Activity saved.', 'success');
            } catch {
                Store.toast('Network error while saving activity.', 'danger');
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });

        $('#btn-confirm-delete-activity')?.addEventListener('click', async () => {
            if (!pendingDeleteId) return;
            const item = findActivity(pendingDeleteId);
            if (!item?.endpoints?.destroy) return;

            const confirmBtn = $('#btn-confirm-delete-activity');
            if (confirmBtn) confirmBtn.disabled = true;

            try {
                const { ok, payload } = await apiRequest(item.endpoints.destroy, 'DELETE');
                if (!ok) {
                    Store.toast(firstValidationMessage(payload, 'Unable to delete activity.'), 'danger');
                    return;
                }
                if (state) {
                    state.activities = state.activities.filter((x) => x.id !== pendingDeleteId);
                }
                pendingDeleteId = null;
                closeDialog($('#activity-delete-dialog'));
                render();
                Store.toast(payload.message || 'Activity removed.', 'warning');
            } catch {
                Store.toast('Network error while deleting activity.', 'danger');
            } finally {
                if (confirmBtn) confirmBtn.disabled = false;
            }
        });

        const onActFilter = () => {
            activitiesPager.reset();
            render();
        };
        $('#act-search')?.addEventListener('input', onActFilter);
        $('#act-filter-status')?.addEventListener('change', onActFilter);
        render();
    };


    /* ======================================================================
       PAGE: ACTIVITY ATTENDANCE MONITORING (Admin Only — Database-Backed + Print)
       ====================================================================== */
    const initActivityAttendance = () => {
        const root = $('#att-mon-root');
        if (!root) return;
        const attPager = createPaginator('#att-mon-tbody', { pageSize: 10 });
        let state = window.__PORTAL_ACTIVITY_ATTENDANCE__ || null;
        let isRefreshing = false;

        const syncClubFilter = (rows) => {
            const select = $('#att-mon-filter-club');
            if (!select) return;
            const current = select.value;
            const clubs = [...new Set(rows.map((r) => r.clubName).filter(Boolean))].sort();
            select.innerHTML = `<option value="">All Clubs</option>${clubs.map((c) => `<option value="${esc(c)}">${esc(c)}</option>`).join('')}`;
            if (current && clubs.includes(current)) {
                select.value = current;
            }
        };

        const render = () => {
            if (!state || !state.activity) return;
            const act = state.activity;
            const rows = (Array.isArray(state.participants) ? state.participants : []).filter((r) => r.checkedIn);
            const summary = state.summary || {
                total: rows.length,
                checkedIn: rows.length,
                notAttended: 0,
            };

            syncClubFilter(rows);

            $('#att-mon-title').textContent = `${act.name} — Attendance Monitoring`;
            $('#att-mon-status').innerHTML = Store.statusBadge(act.status || 'Active');
            $('#att-mon-venue').textContent = act.venue || 'Venue TBA';
            $('#att-mon-schedule').textContent = act.schedule || 'Schedule TBA';
            $('#att-mon-table-sub').textContent = `Showing ${fmt(summary.checkedIn)} checked-in participant${summary.checkedIn === 1 ? '' : 's'} at ${act.venue || 'Venue TBA'}`;

            $('[data-kpi="att_total"]').textContent = fmt(summary.total);
            $('[data-kpi="att_checked_in"]').textContent = fmt(summary.checkedIn);
            $('[data-kpi="att_remaining"]').textContent = fmt(summary.notAttended);

            const q = ($('#att-mon-search')?.value || '').trim().toLowerCase();
            const clubFilter = $('#att-mon-filter-club')?.value || '';
            const filtered = rows.filter((r) => {
                if (clubFilter && r.clubName !== clubFilter) return false;
                if (q) {
                    const haystack = `${r.fullName} ${r.id} ${r.email} ${r.clubName || ''} ${r.venue || ''}`.toLowerCase();
                    if (!haystack.includes(q)) return false;
                }
                return true;
            });

            const tbody = $('#att-mon-tbody');
            attPager.render(filtered, (slice) => {
                tbody.innerHTML = slice.length
                    ? slice.map((r) => `
                        <tr>
                            <td>
                                <span class="p-table__primary">${esc(r.fullName)}</span>
                                <span class="p-table__sub">${esc(r.id)}${r.clubName ? ` · ${esc(r.clubName)}` : ''}</span>
                            </td>
                            <td>${esc(r.email)}</td>
                            <td>${esc(r.activityName || act.name)}</td>
                            <td>${esc(r.venue || act.venue || 'Venue TBA')}</td>
                            <td>${Store.statusBadge(r.attendanceStatus || 'Present')}</td>
                            <td style="white-space:nowrap;">${esc(r.checkinStamp || '—')}</td>
                        </tr>
                    `).join('')
                    : `<tr><td colspan="6" class="p-table__empty">${rows.length ? 'No checked-in participants match the current search or filter.' : 'No checked-in participants yet for this activity.'}</td></tr>`;
            });
        };

        const refreshAttendance = async (showFeedback = false) => {
            if (isRefreshing || !state?.refreshUrl) return;
            isRefreshing = true;
            const refreshBtn = $('#btn-refresh-attendance');
            if (refreshBtn) refreshBtn.disabled = true;

            try {
                const response = await fetch(state.refreshUrl, {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });
                if (response.ok) {
                    const fresh = await response.json();
                    if (fresh && fresh.activity) {
                        state = fresh;
                        render();
                        if (showFeedback) {
                            Store.toast('Attendance records refreshed from database.', 'success');
                        }
                    }
                }
            } catch {
                if (showFeedback) {
                    Store.toast('Unable to refresh attendance records right now.', 'error');
                }
            } finally {
                isRefreshing = false;
                if (refreshBtn) refreshBtn.disabled = false;
            }
        };

        $('#att-mon-search')?.addEventListener('input', () => { attPager.reset(); render(); });
        $('#att-mon-filter-club')?.addEventListener('change', () => { attPager.reset(); render(); });
        $('#btn-refresh-attendance')?.addEventListener('click', () => refreshAttendance(true));

        // Automatically sync when returning to this tab or periodically while visible
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) refreshAttendance(false);
        });
        window.setInterval(() => {
            if (!document.hidden) refreshAttendance(false);
        }, 15000);

        $('#btn-print-attendance')?.addEventListener('click', () => {
            if (!state || !state.activity) return;
            const act = state.activity;
            const rows = (Array.isArray(state.participants) ? state.participants : []).filter((r) => r.checkedIn);
            const summary = state.summary || { total: rows.length, checkedIn: rows.length, notAttended: 0 };

            const win = window.open('', '_blank', 'width=960,height=740');
            if (!win) {
                window.print();
                return;
            }
            const rowsHtml = rows.length
                ? rows.map((r, i) => `
                    <tr>
                        <td>${i + 1}</td>
                        <td><strong>${esc(r.fullName)}</strong><br><span style="color:#62738c;font-size:11px;font-family:monospace;">${esc(r.id)}</span></td>
                        <td>${esc(r.email)}</td>
                        <td>${esc(r.activityName || act.name)}</td>
                        <td>${esc(r.venue || act.venue || 'Venue TBA')}</td>
                        <td style="font-weight:700;color:#14935a;">${esc(r.attendanceStatus || 'Present')}</td>
                        <td>${esc(r.checkinStamp || '—')}</td>
                    </tr>
                `).join('')
                : '<tr><td colspan="7" style="text-align:center;padding:18px;color:#62738c;">No checked-in participants yet for this activity.</td></tr>';

            win.document.write(`<!doctype html><html><head><title>Attendance Sheet — ${esc(act.name)}</title><style>
                body{font-family:system-ui,-apple-system,sans-serif;padding:28px;color:#0f1b3d;margin:0;}
                .head{display:flex;align-items:center;justify-content:space-between;border-bottom:3px solid #00338d;padding-bottom:14px;margin-bottom:18px;}
                .brand{display:flex;align-items:center;gap:12px;}
                .brand h1{margin:0;font-size:20px;color:#00338d;} .brand p{margin:2px 0 0;font-size:12.5px;color:#556;}
                .summary{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-bottom:18px;}
                .stat{border:1px solid #d4deee;border-radius:10px;padding:10px 12px;background:#f8fafd;}
                .stat span{display:block;font-size:10.5px;text-transform:uppercase;color:#62738c;font-weight:700;}
                .stat strong{display:block;margin-top:2px;font-size:18px;color:#0f1b3d;}
                table{width:100%;border-collapse:collapse;font-size:12.5px;}
                th,td{padding:9px 10px;border-bottom:1px solid #e2e8f0;text-align:left;vertical-align:top;}
                th{background:#f4f7fc;font-size:11px;text-transform:uppercase;letter-spacing:.04em;color:#4a5875;}
                .foot{margin-top:22px;display:flex;justify-content:space-between;font-size:11.5px;color:#62738c;}
            </style></head><body>
                <div class="head">
                    <div class="brand">
                        <img src="/images/lions-logo.png" width="44" height="44" alt="Lions Club">
                        <div>
                            <h1>${esc(act.name)} — Attendance Monitoring</h1>
                            <p>${esc(act.venue || 'Venue TBA')} · ${esc(act.schedule || 'Schedule TBA')}</p>
                        </div>
                    </div>
                    <div style="text-align:right;font-size:12px;color:#556;">Printed: ${new Date().toLocaleString()}</div>
                </div>
                <div class="summary">
                    <div class="stat"><span>Total Participants</span><strong>${fmt(summary.total)}</strong></div>
                    <div class="stat"><span>Checked In</span><strong style="color:#14935a;">${fmt(summary.checkedIn)}</strong></div>
                    <div class="stat"><span>Not Checked In</span><strong>${fmt(summary.notAttended)}</strong></div>
                </div>
                <table>
                    <thead><tr><th>#</th><th>Participant</th><th>Email</th><th>Activity</th><th>Venue</th><th>Status</th><th>Check-in Time</th></tr></thead>
                    <tbody>${rowsHtml}</tbody>
                </table>
                <div class="foot"><span>Lions Club Event Registration System</span><span>Official Venue Attendance Sheet</span></div>
                <script>window.onload = function(){ window.print(); };</script>
            </body></html>`);
            win.document.close();
        });

        render();
    };

    /* ======================================================================
       PAGE: CLUB MANAGEMENT (Admin & Council — Database-Backed)
       ====================================================================== */
    const initClubs = (session) => {
        const serverPayload = window.__PORTAL_CLUBS__ || null;
        const state = serverPayload
            ? {
                clubs: Array.isArray(serverPayload.clubs) ? serverPayload.clubs : [],
                storeUrl: serverPayload.storeUrl || '/portal/clubs',
            }
            : null;
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        const getClubs = () => (state ? state.clubs : Store.loadData().clubs);
        const findClub = (id) => getClubs().find((x) => x.id === id);
        const upsertClub = (updated) => {
            if (!state || !updated) return;
            const idx = state.clubs.findIndex((x) => x.recordId === updated.recordId || x.id === updated.id);
            if (idx >= 0) {
                state.clubs[idx] = updated;
            } else {
                state.clubs.push(updated);
            }
        };

        const apiRequest = async (url, method, body = null) => {
            const response = await fetch(url, {
                method,
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: body ? JSON.stringify(body) : null,
            });
            const payload = await response.json().catch(() => ({}));
            return { ok: response.ok, status: response.status, payload };
        };

        const firstValidationMessage = (payload, fallback) => {
            if (payload?.errors) {
                const first = Object.values(payload.errors)[0];
                if (Array.isArray(first) && first[0]) return first[0];
            }
            return payload?.message || fallback;
        };

        let pendingDeleteId = null;
        const clubsPager = createPaginator('#clubs-tbody', { pageSize: 5 });
        const clubPartPager = createPaginator('#club-part-tbody', { pageSize: 5 });

        // Single floating 3-dot row menu (never clipped by table overflow)
        let openMenuClubId = null;
        let openMenuBtn = null;
        const menuEl = document.createElement('div');
        menuEl.id = 'club-row-menu';
        menuEl.className = 'act-dropdown';
        menuEl.setAttribute('role', 'menu');
        menuEl.hidden = true;
        document.body.appendChild(menuEl);

        const closeRowMenu = () => {
            menuEl.hidden = true;
            if (openMenuBtn) openMenuBtn.setAttribute('aria-expanded', 'false');
            openMenuClubId = null;
            openMenuBtn = null;
        };

        const openRowMenu = (clubId, triggerBtn) => {
            if (openMenuClubId === clubId && !menuEl.hidden) {
                closeRowMenu();
                return;
            }
            const item = findClub(clubId);
            if (!item) return;

            if (openMenuBtn) openMenuBtn.setAttribute('aria-expanded', 'false');
            openMenuClubId = clubId;
            openMenuBtn = triggerBtn;
            triggerBtn.setAttribute('aria-expanded', 'true');

            menuEl.innerHTML = `
                <button type="button" class="act-dropdown__item" role="menuitem" data-menu-action="edit">
                    <svg class="icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/></svg>
                    <span>Edit Club</span>
                </button>
                <button type="button" class="act-dropdown__item" role="menuitem" data-menu-action="toggle">
                    <svg class="icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
                    <span>${item.status === 'Active' ? 'Deactivate Club' : 'Activate Club'}</span>
                </button>
                <div class="act-dropdown__sep" role="separator"></div>
                <button type="button" class="act-dropdown__item act-dropdown__item--danger" role="menuitem" data-menu-action="delete">
                    <svg class="icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                    <span>Delete Club</span>
                </button>
            `;

            menuEl.hidden = false;
            const rect = triggerBtn.getBoundingClientRect();
            const menuRect = menuEl.getBoundingClientRect();
            const left = Math.max(12, Math.min(window.innerWidth - menuRect.width - 12, rect.right - menuRect.width));
            const fitsBelow = rect.bottom + 6 + menuRect.height <= window.innerHeight - 12;
            const top = fitsBelow ? rect.bottom + 6 : Math.max(12, rect.top - menuRect.height - 6);
            menuEl.style.left = `${left}px`;
            menuEl.style.top = `${top}px`;
        };

        menuEl.addEventListener('click', async (e) => {
            const btn = e.target.closest('[data-menu-action]');
            if (!btn || !openMenuClubId) return;
            const clubId = openMenuClubId;
            const action = btn.dataset.menuAction;
            closeRowMenu();

            const item = findClub(clubId);
            if (!item) return;

            if (action === 'toggle') {
                if (!item.endpoints?.status) return;
                try {
                    const { ok, payload } = await apiRequest(item.endpoints.status, 'PATCH');
                    if (!ok || !payload.club) {
                        Store.toast(firstValidationMessage(payload, 'Unable to update club status.'), 'danger');
                        return;
                    }
                    upsertClub(payload.club);
                    render();
                    Store.toast(payload.message || `${payload.club.name} is now ${payload.club.status}.`, 'success');
                } catch {
                    Store.toast('Network error while updating club status.', 'danger');
                }
            } else if (action === 'edit') {
                const form = $('#club-form');
                $('#club-dialog-title').textContent = `Edit ${item.name}`;
                form.elements.id.value = item.id;
                form.elements.name.value = item.name;
                form.elements.description.value = item.description || '';
                form.elements.council.value = item.council || '';
                form.elements.status.value = item.status;
                openDialog($('#club-form-dialog'));
            } else if (action === 'delete') {
                pendingDeleteId = item.id;
                $('#club-del-msg').textContent = `Are you sure you want to delete "${item.name}" (${item.id})?`;
                openDialog($('#club-delete-dialog'));
            }
        });

        document.addEventListener('click', (e) => {
            if (!menuEl.hidden && !menuEl.contains(e.target) && !e.target.closest('[data-club-menu]')) {
                closeRowMenu();
            }
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !menuEl.hidden) closeRowMenu();
        });
        window.addEventListener('scroll', closeRowMenu, true);
        window.addEventListener('resize', closeRowMenu);

        const render = () => {
            closeRowMenu();
            const clubs = getClubs();

            const q = ($('#club-search').value || '').trim().toLowerCase();
            const status = $('#club-filter-status').value;
            const council = $('#club-filter-council').value;

            const rows = clubs.filter((c) => {
                if (q && !(c.name.toLowerCase().includes(q) || c.id.toLowerCase().includes(q) || (c.council || '').toLowerCase().includes(q))) return false;
                if (status && c.status !== status) return false;
                if (council && c.council !== council) return false;
                return true;
            });

            const tbody = $('#clubs-tbody');
            clubsPager.render(rows, (slice) => {
                tbody.innerHTML = slice.length
                    ? slice.map((c) => {
                        const count = typeof c.participantsCount === 'number'
                            ? c.participantsCount
                            : (Array.isArray(c.participants) ? c.participants.length : 0);
                        return `
                            <tr>
                                <td><span class="p-table__id">${esc(c.id)}</span></td>
                                <td>
                                    <span class="p-table__primary">${esc(c.name)}</span>
                                    ${c.description ? `<span class="p-table__sub">${esc(c.description)}</span>` : ''}
                                </td>
                                <td>${esc(c.council || 'Unassigned')}</td>
                                <td>
                                    <button type="button" class="p-link-btn" data-club-participants="${esc(c.id)}">${count} participant${count === 1 ? '' : 's'}</button>
                                </td>
                                <td>${esc(c.createdAt)}</td>
                                <td>${Store.statusBadge(c.status)}</td>
                                <td>
                                    <button type="button" class="act-menu-btn" aria-label="Actions for ${esc(c.name)}" aria-haspopup="menu" aria-expanded="false" data-club-menu="${esc(c.id)}">
                                        <svg class="icon" width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="5" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="12" cy="19" r="1.8"/></svg>
                                    </button>
                                </td>
                            </tr>
                        `;
                    }).join('')
                    : '<tr><td colspan="7" class="p-table__empty">No clubs match your filter criteria.</td></tr>';

                $$('[data-club-menu]').forEach((btn) => {
                    btn.addEventListener('click', (e) => {
                        e.stopPropagation();
                        openRowMenu(btn.dataset.clubMenu, btn);
                    });
                });

                $$('[data-club-participants]').forEach((btn) => btn.addEventListener('click', () => {
                    const item = findClub(btn.dataset.clubParticipants);
                    if (!item) return;
                    const list = Array.isArray(item.participants) ? item.participants : [];
                    $('#club-part-title').textContent = `${item.name} — Registered Participants`;
                    $('#club-part-sub').textContent = `${list.length} participant${list.length === 1 ? '' : 's'} registered under this club`;
                    const isAdmin = session.role === 'admin';
                    clubPartPager.reset();
                    clubPartPager.render(list, (pSlice) => {
                        $('#club-part-tbody').innerHTML = pSlice.length
                            ? pSlice.map((p) => `
                                <tr>
                                    <td><span class="p-table__id">${esc(p.id)}</span></td>
                                    <td><span class="p-table__primary">${esc(p.fullName)}</span></td>
                                    <td>${esc(p.activityName || p.activityId || '—')}</td>
                                    ${isAdmin ? `<td>${Store.statusBadge(p.paymentStatus)}</td>` : ''}
                                    <td>${esc(p.registeredAt)}</td>
                                </tr>
                            `).join('')
                            : `<tr><td colspan="${isAdmin ? 5 : 4}" class="p-table__empty">No participants registered under this club yet.</td></tr>`;
                    });
                    openDialog($('#club-participants-dialog'));
                }));
            });
        };

        $('#btn-add-club')?.addEventListener('click', () => {
            const form = $('#club-form');
            form.reset();
            form.elements.id.value = '';
            if (session.role === 'council' && session.council) {
                form.elements.council.value = session.council;
            }
            $('#club-dialog-title').textContent = 'Add New Club';
            openDialog($('#club-form-dialog'));
        });

        $('#club-form')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const form = e.target;
            const id = form.elements.id.value;
            const existing = id ? findClub(id) : null;
            const url = existing?.endpoints?.update || state?.storeUrl || '/portal/clubs';
            const method = existing ? 'PUT' : 'POST';

            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) submitBtn.disabled = true;

            try {
                const { ok, payload } = await apiRequest(url, method, {
                    name: form.elements.name.value.trim(),
                    description: form.elements.description.value.trim(),
                    council: form.elements.council.value,
                    status: form.elements.status.value,
                });

                if (!ok || !payload.club) {
                    Store.toast(firstValidationMessage(payload, 'Unable to save club. Please check your inputs.'), 'danger');
                    return;
                }

                upsertClub(payload.club);
                closeDialog($('#club-form-dialog'));
                render();
                Store.toast(payload.message || 'Club saved.', 'success');
            } catch {
                Store.toast('Network error while saving club.', 'danger');
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });

        $('#btn-confirm-delete-club')?.addEventListener('click', async () => {
            if (!pendingDeleteId) return;
            const item = findClub(pendingDeleteId);
            if (!item?.endpoints?.destroy) return;

            const confirmBtn = $('#btn-confirm-delete-club');
            if (confirmBtn) confirmBtn.disabled = true;

            try {
                const { ok, payload } = await apiRequest(item.endpoints.destroy, 'DELETE');
                if (!ok) {
                    Store.toast(firstValidationMessage(payload, 'Unable to delete club.'), 'danger');
                    return;
                }
                if (state) {
                    state.clubs = state.clubs.filter((x) => x.id !== pendingDeleteId);
                }
                pendingDeleteId = null;
                closeDialog($('#club-delete-dialog'));
                render();
                Store.toast(payload.message || 'Club deleted.', 'warning');
            } catch {
                Store.toast('Network error while deleting club.', 'danger');
            } finally {
                if (confirmBtn) confirmBtn.disabled = false;
            }
        });

        const onClubFilter = () => {
            clubsPager.reset();
            render();
        };
        ['#club-search', '#club-filter-status', '#club-filter-council'].forEach((sel) => {
            $(sel)?.addEventListener('input', onClubFilter);
            $(sel)?.addEventListener('change', onClubFilter);
        });

        render();
    };



    /* ======================================================================
       PAGE: REPORTS & ANALYTICS (Admin Only — Database-Backed)
       ====================================================================== */
    const initReports = () => {
        let activeTab = 'activity';
        let state = window.__PORTAL_REPORTS__ || null;
        let isRefreshing = false;

        const getReportData = () => {
            if (state) return state;
            return {
                activities: [],
                clubs: [],
                participants: [],
                tickets: { totalPool: 30000, pricePerTicket: 100, councilRanges: [], individualAssignments: [] },
                refreshUrl: '/portal/reports',
            };
        };

        const syncFilterOptions = (data) => {
            const actSelect = $('#rep-activity');
            const clubSelect = $('#rep-club');
            if (actSelect) {
                const currentAct = actSelect.value;
                actSelect.innerHTML = `<option value="">All Activities</option>${data.activities.map((a) => `<option value="${esc(a.id)}">${esc(a.name)}</option>`).join('')}`;
                if (currentAct && data.activities.some((a) => String(a.id) === currentAct)) {
                    actSelect.value = currentAct;
                }
            }
            if (clubSelect) {
                const currentClub = clubSelect.value;
                clubSelect.innerHTML = `<option value="">All Clubs</option>${data.clubs.map((c) => `<option value="${esc(c.id)}">${esc(c.name)}</option>`).join('')}`;
                if (currentClub && data.clubs.some((c) => String(c.id) === currentClub)) {
                    clubSelect.value = currentClub;
                }
            }
        };

        const getFilteredParticipants = (data) => {
            const from = $('#rep-date-from').value;
            const to = $('#rep-date-to').value;
            const act = $('#rep-activity').value;
            const club = $('#rep-club').value;

            return data.participants.filter((p) => {
                if (from && p.registeredAt < from) return false;
                if (to && p.registeredAt > to) return false;
                if (act && String(p.activityId) !== act) return false;
                if (club && String(p.clubId) !== club) return false;
                return true;
            });
        };

        const getFilteredAssignments = (data) => {
            const from = $('#rep-date-from').value;
            const to = $('#rep-date-to').value;
            const all = data.tickets?.individualAssignments || [];

            return all.filter((t) => {
                if (from && t.assignedAt && t.assignedAt < from) return false;
                if (to && t.assignedAt && t.assignedAt > to) return false;
                return true;
            });
        };

        const reportsPager = createPaginator('#rep-table-body', { pageSize: 5 });

        const renderTable = (data, participants, assignments) => {
            const head = $('#rep-table-head');
            const body = $('#rep-table-body');

            if (activeTab === 'activity') {
                head.innerHTML = '<tr><th>Activity</th><th>Status</th><th>Total Participants</th><th>Approved</th><th>Pending</th><th>Share</th></tr>';
                const total = participants.length || 1;
                const actFilter = $('#rep-activity').value;
                const activityRows = actFilter
                    ? data.activities.filter((a) => String(a.id) === actFilter)
                    : data.activities;

                reportsPager.render(activityRows, (slice) => {
                    body.innerHTML = slice.length
                        ? slice.map((a) => {
                            const list = participants.filter((p) => String(p.activityId) === String(a.id));
                            const app = list.filter((p) => p.paymentStatus === 'Approved').length;
                            const pen = list.filter((p) => p.paymentStatus === 'Pending').length;
                            return `<tr><td><span class="p-table__primary">${esc(a.name)}</span></td><td>${Store.statusBadge(a.status)}</td><td class="p-table__num">${list.length}</td><td class="p-table__num">${app}</td><td class="p-table__num">${pen}</td><td>${Math.round((list.length / total) * 100)}%</td></tr>`;
                        }).join('')
                        : '<tr><td colspan="6" class="p-table__empty">No activity data available.</td></tr>';
                });
            } else if (activeTab === 'club') {
                head.innerHTML = '<tr><th>Club</th><th>Assigned Council</th><th>Participants</th><th>Approved</th><th>Pending</th></tr>';
                const clubFilter = $('#rep-club').value;
                const clubRows = clubFilter
                    ? data.clubs.filter((c) => String(c.id) === clubFilter)
                    : data.clubs;

                reportsPager.render(clubRows, (slice) => {
                    body.innerHTML = slice.length
                        ? slice.map((c) => {
                            const list = participants.filter((p) => String(p.clubId) === String(c.id));
                            return `<tr><td><span class="p-table__primary">${esc(c.name)}</span></td><td>${esc(c.council || '—')}</td><td class="p-table__num">${list.length}</td><td class="p-table__num">${list.filter((p) => p.paymentStatus === 'Approved').length}</td><td class="p-table__num">${list.filter((p) => p.paymentStatus === 'Pending').length}</td></tr>`;
                        }).join('')
                        : '<tr><td colspan="5" class="p-table__empty">No club data available.</td></tr>';
                });
            } else if (activeTab === 'payments') {
                head.innerHTML = '<tr><th>Status</th><th>Count</th><th>Total Amount</th><th>Share</th></tr>';
                const total = participants.length || 1;
                reportsPager.render(['Approved', 'Pending', 'Rejected'], (slice) => {
                    body.innerHTML = slice.map((st) => {
                        const list = participants.filter((p) => p.paymentStatus === st);
                        const amt = list.reduce((s, p) => s + Number(p.payment?.amount || 0), 0);
                        return `<tr><td>${Store.statusBadge(st)}</td><td class="p-table__num">${list.length}</td><td class="p-table__num">${Store.formatCurrency(amt)}</td><td>${Math.round((list.length / total) * 100)}%</td></tr>`;
                    }).join('');
                });
            } else {
                head.innerHTML = '<tr><th>Assignment Ref</th><th>Participant</th><th>Ticket Range</th><th>Qty</th><th>Total Amount</th><th>Payment Status</th><th>Physical Status</th></tr>';
                reportsPager.render(assignments, (slice) => {
                    body.innerHTML = slice.length
                        ? slice.map((t) => `
                            <tr>
                                <td><span class="p-table__id">${esc(t.id)}</span></td>
                                <td><span class="p-table__primary">${esc(t.participantName)}</span><span class="p-table__sub">${esc(t.council || 'Direct Admin')}</span></td>
                                <td><span class="p-table__id">${esc(Store.formatTicketRange(t.startNumber, t.endNumber))}</span></td>
                                <td class="p-table__num">${fmt(t.quantity)}</td>
                                <td class="p-table__num">${Store.formatCurrency(t.totalAmount)}</td>
                                <td>${Store.statusBadge(t.paymentStatus)}</td>
                                <td>${Store.statusBadge(t.physicalStatus)}</td>
                            </tr>
                        `).join('')
                        : '<tr><td colspan="7" class="p-table__empty">No ticket distribution records available.</td></tr>';
                });
            }
        };

        const render = () => {
            const data = getReportData();
            const list = getFilteredParticipants(data);
            const filteredAssignments = getFilteredAssignments(data);
            const approved = list.filter((p) => p.paymentStatus === 'Approved');
            const pending = list.filter((p) => p.paymentStatus === 'Pending');
            const rejected = list.filter((p) => p.paymentStatus === 'Rejected');
            const collected = approved.reduce((s, p) => s + Number(p.payment?.amount || 0), 0);
            const tktStats = Store.computeTicketStats(
                { tickets: { ...data.tickets, individualAssignments: filteredAssignments } },
                'admin',
            );
            const ticketsDist = tktStats.paid;

            $('[data-kpi="rep_total"]').textContent = fmt(list.length);
            $('[data-kpi="rep_approved"]').textContent = fmt(approved.length);
            $('[data-kpi="rep_pending"]').textContent = fmt(pending.length);
            $('[data-kpi="rep_collected"]').textContent = Store.formatCurrency(collected);
            $('[data-kpi="rep_tickets_dist"]').textContent = fmt(ticketsDist);

            const setRepMeta = (key, text) => {
                const el = $(`[data-kpi-meta="${key}"]`);
                if (el) el.textContent = text;
            };
            const approvalPct = list.length ? Math.round((approved.length / list.length) * 100) : 0;
            const ticketPct = tktStats.total ? Math.round((ticketsDist / tktStats.total) * 100) : 0;
            setRepMeta('rep_total_meta', `${data.clubs.length} clubs`);
            setRepMeta('rep_approved_meta', `${approvalPct}% confirmed`);
            setRepMeta('rep_pending_meta', pending.length ? 'Awaiting review' : 'All clear');
            setRepMeta('rep_tickets_meta', `${ticketPct}% of pool`);

            // Line chart (sort chronologically by full YYYY-MM-DD, label as MM-DD)
            const byDate = {};
            list.forEach((p) => {
                const d = p.registeredAt || '';
                if (d) byDate[d] = (byDate[d] || 0) + 1;
            });
            const lineItems = Object.entries(byDate)
                .sort(([a], [b]) => a.localeCompare(b))
                .map(([dateStr, value]) => ({ label: dateStr.slice(5), value }));
            Charts.renderLineChart($('#rep-line-chart'), lineItems, { ariaLabel: 'Registration trend line chart' });

            const peakVal = lineItems.length ? Math.max(...lineItems.map((i) => i.value)) : 0;
            const trendPeakEl = $('#rep-trend-peak');
            if (trendPeakEl) trendPeakEl.textContent = `Peak: ${peakVal}/day`;

            const rateEl = $('#rep-collection-rate');
            if (rateEl) rateEl.textContent = `${approvalPct}% approved`;

            // Payment Doughnut
            Charts.renderDoughnutChart($('#rep-payment-doughnut'), [
                { label: 'Approved', value: approved.length, color: '#14935a' },
                { label: 'Pending', value: pending.length, color: '#ffc72c' },
                { label: 'Rejected', value: rejected.length, color: '#d23838' },
            ], 'Payments');

            // Activity Bar
            Charts.renderBarChart($('#rep-activity-bar'), data.activities.map((a) => ({
                label: a.name,
                value: list.filter((p) => String(p.activityId) === String(a.id)).length,
            })), { suffix: ' reg.', ariaLabel: 'Activity participation bar chart' });

            // Club Horizontal Bars
            Charts.renderHorizontalBars($('#rep-club-bars'), data.clubs.map((c) => ({
                label: c.name,
                value: list.filter((p) => String(p.clubId) === String(c.id)).length,
            })), 'alternate');

            renderTable(data, list, filteredAssignments);
        };

        const refreshReports = async () => {
            const url = state?.refreshUrl || '/portal/reports';
            if (isRefreshing) return;
            isRefreshing = true;
            try {
                const response = await fetch(url, {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });
                if (response.ok) {
                    const fresh = await response.json();
                    if (fresh && Array.isArray(fresh.participants)) {
                        state = fresh;
                        syncFilterOptions(state);
                        render();
                    }
                }
            } catch {
                // Keep existing rendered report data on transient network errors
            } finally {
                isRefreshing = false;
            }
        };

        syncFilterOptions(getReportData());

        $$('[data-rep-tab]').forEach((tab) => {
            tab.addEventListener('click', () => {
                $$('[data-rep-tab]').forEach((t) => t.classList.remove('is-active'));
                tab.classList.add('is-active');
                activeTab = tab.dataset.repTab;
                reportsPager.reset();
                render();
            });
        });

        ['#rep-date-from', '#rep-date-to', '#rep-activity', '#rep-club'].forEach((sel) => {
            $(sel)?.addEventListener('change', () => {
                reportsPager.reset();
                render();
            });
        });

        $('#rep-reset')?.addEventListener('click', () => {
            $('#rep-date-from').value = '';
            $('#rep-date-to').value = '';
            $('#rep-activity').value = '';
            $('#rep-club').value = '';
            reportsPager.reset();
            render();
        });

        $('#btn-print-report')?.addEventListener('click', () => window.print());
        $('#btn-export-report')?.addEventListener('click', () => {
            const data = getReportData();
            const list = getFilteredParticipants(data);
            Store.downloadCsv(
                'lions-event-report.csv',
                ['Registration ID', 'Full Name', 'Activity', 'Club', 'Payment Status', 'Amount', 'Attendance Status', 'Registration Date'],
                list.map((p) => [p.id, p.fullName, p.activityName, p.clubName, p.paymentStatus, p.payment?.amount || 0, p.attendanceStatus || 'Not Yet Attended', p.registeredAt]),
            );
            Store.toast('Report exported to CSV.', 'success');
        });

        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) refreshReports();
        });

        render();
    };



    /* ======================================================================
       PAGE: TICKETS MANAGEMENT (30,000 Numbered Tickets — Admin & Council)
       ====================================================================== */
    const initTickets = (session) => {
        const isAdmin = session.role === 'admin';
        const councilName = session.council || 'District Council A';
        const actorLabel = `${session.name} (${isAdmin ? 'Admin' : 'Council'})`;
        let serverTickets = window.__PORTAL_TICKETS__ || null;
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        const loadTicketsData = () => (serverTickets ? { tickets: serverTickets } : Store.loadData());
        const ticketApi = async (url, method, body = null) => {
            const response = await fetch(url, {
                method,
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: body ? JSON.stringify(body) : null,
            });
            const payload = await response.json().catch(() => ({}));
            return { ok: response.ok, status: response.status, payload };
        };
        const firstTicketError = (payload, fallback) => {
            if (payload?.errors) {
                const first = Object.values(payload.errors)[0];
                if (Array.isArray(first) && first[0]) return first[0];
            }
            return payload?.message || fallback;
        };

        const assignmentsPager = createPaginator('#tickets-tbody', { pageSize: 5 });
        const councilsPager = createPaginator('#tickets-councils-tbody', { pageSize: 5 });
        const paymentsPager = createPaginator('#tickets-payments-tbody', { pageSize: 5 });
        const physicalPager = createPaginator('#tickets-physical-tbody', { pageSize: 5 });
        const historyPager = createPaginator('#tickets-history-tbody', { pageSize: 5 });

        let activeDetailId = null;
        let activeProofId = null;
        let activeEmailId = null;
        let activeCancelId = null;
        let activeDigitalId = null;
        let activeDigitalTicketNo = null;
        let activeDigitalPage = 1;
        const DIGITAL_PAGE_SIZE = 5;

        const nowStamp = () => new Date().toISOString().slice(0, 16).replace('T', ' ');
        const todayStamp = () => new Date().toISOString().slice(0, 10);

        const paymentUrlFor = (asn) => `${window.location.origin}/ticket-payment/${encodeURIComponent(asn.paymentToken)}`;
        const paymentPathFor = (asn) => `/ticket-payment/${encodeURIComponent(asn.paymentToken)}`;

        const copyToClipboard = (text) => {
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text)
                    .then(() => Store.toast('Payment link copied to clipboard.', 'success'))
                    .catch(() => Store.toast(text, 'default'));
            } else {
                Store.toast(text, 'default');
            }
        };

        const renderQrDataUrl = (text, cellSize = 4) => {
            if (typeof window.qrcode !== 'function') return '';
            try {
                const qr = window.qrcode(0, 'M');
                qr.addData(String(text));
                qr.make();
                return qr.createDataURL(cellSize, 2);
            } catch {
                return '';
            }
        };

        const buildMockReceiptImage = (asn) => {
            if (asn.paymentProof?.imageUrl) return asn.paymentProof.imageUrl;
            const canvas = document.createElement('canvas');
            canvas.width = 640;
            canvas.height = 420;
            const ctx = canvas.getContext('2d');
            ctx.fillStyle = '#f4f7fc';
            ctx.fillRect(0, 0, 640, 420);
            ctx.fillStyle = '#0d3b8e';
            ctx.fillRect(0, 0, 640, 82);
            ctx.fillStyle = '#ffc72c';
            ctx.fillRect(0, 82, 640, 6);
            ctx.fillStyle = '#ffffff';
            ctx.font = 'bold 22px system-ui, sans-serif';
            ctx.fillText('LIONS CLUB TICKET — PAYMENT RECEIPT (PREVIEW)', 28, 48);
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(28, 110, 584, 282);
            ctx.strokeStyle = '#d8e3f2';
            ctx.strokeRect(28, 110, 584, 282);
            const lines = [
                ['Assignment Ref:', asn.id],
                ['Participant:', asn.participantName],
                ['Ticket Range:', `${Store.formatTicketRange(asn.startNumber, asn.endNumber)} (${fmt(asn.quantity)} tickets)`],
                ['Amount Due:', Store.formatCurrency(asn.totalAmount)],
                ['Method:', asn.paymentProof?.method || 'Bank Transfer / E-Wallet'],
                ['Reference No.:', asn.paymentProof?.reference || 'N/A'],
                ['File Name:', asn.paymentProof?.fileName || 'receipt.png'],
                ['Submitted At:', asn.paymentProof?.submittedAt || '—'],
            ];
            let y = 150;
            lines.forEach(([k, v]) => {
                ctx.fillStyle = '#62738c';
                ctx.font = '600 14px system-ui, sans-serif';
                ctx.fillText(k, 52, y);
                ctx.fillStyle = '#12213b';
                ctx.font = '700 14px system-ui, sans-serif';
                ctx.fillText(String(v), 210, y);
                y += 30;
            });
            return canvas.toDataURL('image/png');
        };

        const getScopedAssignment = (data, id) => {
            const stats = Store.computeTicketStats(data, session.role, councilName);
            return stats.scopedAssignments.find((a) => a.id === id) || null;
        };

        const syncCouncilFilterOptions = (data) => {
            const sel = $('#tkt-filter-council');
            if (!sel || !isAdmin) return;
            const current = sel.value;
            const names = [...new Set((data.tickets.councilRanges || []).map((r) => r.council))];
            sel.innerHTML = '<option value="">All Councils</option><option value="direct">Direct Admin</option>'
                + names.map((n) => `<option value="${esc(n)}">${esc(n)}</option>`).join('');
            sel.value = current;
        };

        const computePrimaryStatus = (asn) => {
            if (asn.assignmentStatus === 'Cancelled') {
                return { label: 'Cancelled', tone: 'red' };
            }
            if (asn.paymentStatus === 'Unpaid') {
                return { label: 'Assigned – Unpaid', tone: 'yellow' };
            }
            if (asn.paymentStatus === 'Payment Submitted') {
                return { label: 'Payment Submitted', tone: 'blue' };
            }
            if (asn.paymentStatus === 'Rejected') {
                return { label: 'Payment Rejected', tone: 'red' };
            }
            const released = Number(asn.physicalReleasedQty || 0);
            if (released >= asn.quantity) {
                return { label: 'Paid – Fully Released', tone: 'green' };
            }
            if (released > 0) {
                return { label: 'Paid – Partially Released', tone: 'blue' };
            }
            return { label: 'Paid – Tickets Not Yet Released', tone: 'green' };
        };

        const primaryStatusBadge = (asn) => {
            const st = computePrimaryStatus(asn);
            return `<span class="p-badge p-badge--${st.tone}">${esc(st.label)}</span>`;
        };

        const SECTION_META = {
            assignments: {
                title: 'Assignments',
                sub: 'View and manage individual ticket assignments',
            },
            councils: {
                title: 'Council Allocations',
                sub: 'Manage numbered ticket ranges and payment approval permissions per Council',
            },
            payments: {
                title: 'Payment Verification',
                sub: 'Review submitted payment proofs and approve or reject ticket payments',
            },
            physical: {
                title: 'Physical Distribution',
                sub: 'Record and track full or partial physical ticket handovers',
            },
            history: {
                title: 'History',
                sub: 'Complete audit log of ticket allocations, payments, and physical releases',
            },
        };

        const render = () => {
            const data = loadTicketsData();
            const stats = Store.computeTicketStats(data, session.role, councilName);
            syncCouncilFilterOptions(data);

            // Scope Banner & KPI Cards (6 balanced cards per role)
            if (isAdmin) {
                $('[data-kpi="adm_tkt_total"]').textContent = fmt(stats.total);
                $('[data-kpi="adm_tkt_available"]').textContent = fmt(stats.available);
                $('[data-kpi="adm_tkt_assigned"]').textContent = fmt(stats.assigned);
                $('[data-kpi="adm_tkt_unpaid"]').textContent = fmt(stats.unpaid);
                $('[data-kpi="adm_tkt_paid"]').textContent = fmt(stats.paid);
                $('[data-kpi="adm_tkt_released"]').textContent = fmt(stats.physicalReleased);
            } else {
                const rangeText = stats.myRanges.length
                    ? stats.myRanges.map((r) => Store.formatTicketRange(r.startNumber, r.endNumber)).join(', ')
                    : 'No range allocated yet';
                const scopeBanner = $('#tickets-scope-banner');
                if (scopeBanner) {
                    scopeBanner.innerHTML = `<strong>${esc(councilName)} Allocation (${esc(rangeText)}):</strong> You manage <strong>${fmt(stats.total)}</strong> allocated tickets. Payment approval permission: <strong>${stats.canApprovePayments ? 'Granted by Admin' : 'Admin Only'}</strong>.`;
                }
                $('[data-kpi="ccl_tkt_total"]').textContent = fmt(stats.total);
                $('[data-kpi-meta="ccl_tkt_range_meta"]').textContent = rangeText;
                $('[data-kpi="ccl_tkt_available"]').textContent = fmt(stats.available);
                $('[data-kpi="ccl_tkt_assigned"]').textContent = fmt(stats.assigned);
                $('[data-kpi="ccl_tkt_unpaid"]').textContent = fmt(stats.unpaid);
                $('[data-kpi="ccl_tkt_paid"]').textContent = fmt(stats.paid);
                $('[data-kpi="ccl_tkt_released"]').textContent = fmt(stats.physicalReleased);
            }

            // SECTION 1: Individual Ticket Assignments (7 Focused Columns + 1 View Button)
            const q = ($('#tkt-search')?.value || '').trim().toLowerCase();
            const payFilter = $('#tkt-filter-payment')?.value || '';
            const physFilter = $('#tkt-filter-physical')?.value || '';
            const cclFilter = isAdmin ? ($('#tkt-filter-council')?.value || '') : '';
            const byFilter = $('#tkt-filter-assigned-by')?.value || '';
            const dateFilter = $('#tkt-filter-date')?.value || '';

            const filtered = stats.scopedAssignments.filter((a) => {
                if (q) {
                    const rangeStr = Store.formatTicketRange(a.startNumber, a.endNumber);
                    const qNum = /^\d+$/.test(q) ? parseInt(q, 10) : null;
                    const numHit = qNum !== null && qNum >= a.startNumber && qNum <= a.endNumber;
                    const textHit = a.participantName.toLowerCase().includes(q)
                        || a.email.toLowerCase().includes(q)
                        || a.id.toLowerCase().includes(q)
                        || rangeStr.includes(q);
                    if (!numHit && !textHit) return false;
                }
                if (payFilter && a.paymentStatus !== payFilter) return false;
                if (physFilter && a.physicalStatus !== physFilter) return false;
                if (cclFilter === 'direct' && a.council) return false;
                if (cclFilter && cclFilter !== 'direct' && a.council !== cclFilter) return false;
                if (byFilter && a.assignedByRole !== byFilter) return false;
                if (dateFilter && a.assignedAt !== dateFilter) return false;
                return true;
            });

            const tbody = $('#tickets-tbody');
            assignmentsPager.render(filtered, (slice) => {
                tbody.innerHTML = slice.length
                    ? slice.map((a) => {
                        const isCancelled = a.assignmentStatus === 'Cancelled';
                        return `
                            <tr${isCancelled ? ' style="opacity:0.6;"' : ''}>
                                <td>
                                    <span class="p-table__primary">${esc(a.participantName)}</span>
                                    <span class="p-table__sub">${esc(a.email)}</span>
                                </td>
                                <td>
                                    <span class="p-table__id">${esc(a.id)}</span>
                                    ${isCancelled ? `<div>${Store.statusBadge('Cancelled')}</div>` : ''}
                                </td>
                                <td><span class="p-table__id">${esc(Store.formatTicketRange(a.startNumber, a.endNumber))}</span></td>
                                <td class="p-table__num">${fmt(a.quantity)}</td>
                                <td class="p-table__num">${Store.formatCurrency(a.totalAmount)}</td>
                                <td>${Store.statusBadge(a.paymentStatus)}</td>
                                <td>
                                    <button type="button" class="p-btn p-btn--ghost p-btn--sm" data-view-asn="${esc(a.id)}">View</button>
                                </td>
                            </tr>
                        `;
                    }).join('')
                    : '<tr><td colspan="7" class="p-table__empty">No ticket assignments match the current filters.</td></tr>';

                $$('[data-view-asn]').forEach((b) => b.addEventListener('click', () => openDetailModal(b.dataset.viewAsn)));
            });

            // SECTION 2: Council Allocations (Admin Only — respects Search, Council, Date filters)
            if (isAdmin) {
                const cclTbody = $('#tickets-councils-tbody');
                const ranges = (data.tickets.councilRanges || []).filter((r) => {
                    if (q) {
                        const rangeStr = Store.formatTicketRange(r.startNumber, r.endNumber);
                        const qNum = /^\d+$/.test(q) ? parseInt(q, 10) : null;
                        const numHit = qNum !== null && qNum >= r.startNumber && qNum <= r.endNumber;
                        const textHit = r.council.toLowerCase().includes(q)
                            || r.id.toLowerCase().includes(q)
                            || rangeStr.includes(q)
                            || (r.notes || '').toLowerCase().includes(q);
                        if (!numHit && !textHit) return false;
                    }
                    if (cclFilter && cclFilter !== 'direct' && r.council !== cclFilter) return false;
                    if (dateFilter && r.allocatedAt !== dateFilter) return false;
                    return true;
                });
                const activeAsns = (data.tickets.individualAssignments || []).filter((a) => a.assignmentStatus === 'Assigned');
                councilsPager.render(ranges, (slice) => {
                    cclTbody.innerHTML = slice.length
                        ? slice.map((r) => {
                            const allocQty = r.endNumber - r.startNumber + 1;
                            const assignedInRange = activeAsns
                                .filter((a) => a.council === r.council && Store.rangesOverlap(a.startNumber, a.endNumber, r.startNumber, r.endNumber))
                                .reduce((s, a) => s + Number(a.quantity || 0), 0);
                            const avail = Math.max(0, allocQty - assignedInRange);
                            return `
                                <tr>
                                    <td><span class="p-table__id">${esc(r.id)}</span></td>
                                    <td>
                                        <span class="p-table__primary">${esc(r.council)}</span>
                                        ${r.notes ? `<span class="p-table__sub">${esc(r.notes)}</span>` : ''}
                                    </td>
                                    <td><span class="p-table__id">${esc(Store.formatTicketRange(r.startNumber, r.endNumber))}</span></td>
                                    <td class="p-table__num">${fmt(allocQty)}</td>
                                    <td class="p-table__num">${fmt(assignedInRange)}</td>
                                    <td class="p-table__num">${fmt(avail)}</td>
                                    <td>
                                        <button type="button" class="p-btn p-btn--sm ${r.canApprovePayments ? 'p-btn--success' : 'p-btn--ghost'}" data-toggle-ccl-approve="${esc(r.id)}">
                                            ${r.canApprovePayments ? 'Granted' : 'Admin Only'}
                                        </button>
                                    </td>
                                    <td>${esc(r.allocatedAt)}</td>
                                </tr>
                            `;
                        }).join('')
                        : '<tr><td colspan="8" class="p-table__empty">No council allocations yet.</td></tr>';

                    $$('[data-toggle-ccl-approve]').forEach((btn) => {
                        btn.addEventListener('click', async () => {
                            const d = loadTicketsData();
                            const row = d.tickets.councilRanges.find((x) => x.id === btn.dataset.toggleCclApprove);
                            if (!row?.endpoints?.toggleApproval) return;
                            btn.disabled = true;
                            try {
                                const { ok, payload } = await ticketApi(row.endpoints.toggleApproval, 'PATCH');
                                if (!ok) {
                                    Store.toast(firstTicketError(payload, 'Unable to update council permission.'), 'danger');
                                    return;
                                }
                                if (payload.tickets) serverTickets = payload.tickets;
                                render();
                                Store.toast(payload.message || 'Council permission updated.', 'success');
                            } catch {
                                Store.toast('Network error while updating council permission.', 'danger');
                            } finally {
                                btn.disabled = false;
                            }
                        });
                    });
                });
            }

            // SECTION 3: Payment Verification Queue (respects shared Search & Advanced Filters)
            const payQueue = filtered
                .filter((a) => a.assignmentStatus === 'Assigned')
                .sort((a, b) => {
                    const order = { 'Payment Submitted': 0, Rejected: 1, Unpaid: 2, Paid: 3 };
                    return (order[a.paymentStatus] ?? 9) - (order[b.paymentStatus] ?? 9);
                });
            const payTbody = $('#tickets-payments-tbody');
            paymentsPager.render(payQueue, (slice) => {
                payTbody.innerHTML = slice.length
                    ? slice.map((a) => {
                        const canReview = isAdmin || stats.canApprovePayments;
                        const hasProof = Boolean(a.paymentProof);
                        const needsReview = canReview && a.paymentStatus === 'Payment Submitted';
                        return `
                            <tr>
                                <td><span class="p-table__primary">${esc(a.participantName)}</span><span class="p-table__sub">${esc(a.email)}</span></td>
                                <td><span class="p-table__id">${esc(a.id)}</span></td>
                                <td><span class="p-table__id">${esc(Store.formatTicketRange(a.startNumber, a.endNumber))}</span></td>
                                <td class="p-table__num">${fmt(a.quantity)}</td>
                                <td class="p-table__num">${Store.formatCurrency(a.totalAmount)}</td>
                                <td>${esc(a.paymentProof?.submittedAt || 'Not submitted')}</td>
                                <td>${Store.statusBadge(a.paymentStatus)}</td>
                                <td>
                                    ${hasProof
                                ? `<button type="button" class="p-btn ${needsReview ? 'p-btn--primary' : 'p-btn--ghost'} p-btn--sm" data-proof-asn="${esc(a.id)}">${needsReview ? 'Review Proof' : 'View Proof'}</button>`
                                : '<span class="p-help">Awaiting upload</span>'}
                                </td>
                            </tr>
                        `;
                    }).join('')
                    : '<tr><td colspan="8" class="p-table__empty">No active ticket assignments to verify.</td></tr>';

                $$('[data-proof-asn]').forEach((b) => b.addEventListener('click', () => openProofModal(b.dataset.proofAsn)));
            });

            // SECTION 4: Physical Ticket Distribution Tracking (respects shared Search & Advanced Filters)
            const physRows = filtered.filter((a) => a.assignmentStatus === 'Assigned');
            const physTbody = $('#tickets-physical-tbody');
            physicalPager.render(physRows, (slice) => {
                physTbody.innerHTML = slice.length
                    ? slice.map((a) => {
                        const lastRel = (a.physicalReleases || [])[a.physicalReleases.length - 1];
                        const isPaid = a.paymentStatus === 'Paid';
                        const released = Number(a.physicalReleasedQty || 0);
                        const rem = Math.max(0, a.quantity - released);
                        return `
                            <tr>
                                <td><span class="p-table__primary">${esc(a.participantName)}</span><span class="p-table__sub">${esc(a.id)}</span></td>
                                <td><span class="p-table__id">${esc(Store.formatTicketRange(a.startNumber, a.endNumber))}</span></td>
                                <td class="p-table__num">${fmt(released)} / ${fmt(a.quantity)}<span class="p-table__sub">${fmt(rem)} remaining</span></td>
                                <td>${Store.statusBadge(a.paymentStatus)}</td>
                                <td>${Store.statusBadge(a.physicalStatus)}</td>
                                <td>${lastRel ? `<span class="p-table__primary" style="font-size:12.5px;">${esc(lastRel.releasedAt)}</span><span class="p-table__sub">${esc(lastRel.releasedBy)}</span>` : '—'}</td>
                                <td>
                                    ${isPaid && rem > 0
                                ? `<button type="button" class="p-btn p-btn--accent p-btn--sm" data-mark-released="${esc(a.id)}">Record Physical Distribution</button>`
                                : (isPaid
                                    ? `<button type="button" class="p-btn p-btn--ghost p-btn--sm" data-view-phys-asn="${esc(a.id)}">View Records</button>`
                                    : '<span class="p-help">Requires Paid status</span>')}
                                </td>
                            </tr>
                        `;
                    }).join('')
                    : '<tr><td colspan="7" class="p-table__empty">No assignments to track for physical release.</td></tr>';

                $$('[data-mark-released]').forEach((b) => b.addEventListener('click', () => openPhysicalModal(b.dataset.markReleased)));
                $$('[data-view-phys-asn]').forEach((b) => b.addEventListener('click', () => openDetailModal(b.dataset.viewPhysAsn)));
            });

            // SECTION 5: History (respects Search, Council, Date filters)
            const histList = (data.tickets.history || []).filter((h) => {
                if (!isAdmin && h.scope !== councilName) return false;
                if (q) {
                    const hay = `${h.action} ${h.target} ${h.by} ${h.notes || ''}`.toLowerCase();
                    if (!hay.includes(q)) return false;
                }
                if (cclFilter === 'direct' && h.scope !== 'admin') return false;
                if (cclFilter && cclFilter !== 'direct' && h.scope !== cclFilter) return false;
                if (dateFilter && !(h.time || '').startsWith(dateFilter)) return false;
                return true;
            });
            const histTbody = $('#tickets-history-tbody');
            historyPager.render(histList, (slice) => {
                histTbody.innerHTML = slice.length
                    ? slice.map((h) => `
                        <tr>
                            <td style="white-space:nowrap;">${esc(h.time)}</td>
                            <td><span class="p-badge p-badge--blue p-badge--plain">${esc(h.action)}</span></td>
                            <td><span class="p-table__primary">${esc(h.target)}</span></td>
                            <td class="p-table__num">${fmt(h.quantity)}</td>
                            <td>${esc(h.by)}</td>
                            <td>${esc(h.notes || '—')}</td>
                        </tr>
                    `).join('')
                    : '<tr><td colspan="6" class="p-table__empty">No ticket history yet.</td></tr>';
            });
        };

        // ---- Section Dropdown Navigation (Replaces Tabs; Admin-only option removed for Council) ----
        const sectionSelect = $('#ticket-section-select');
        if (sectionSelect) {
            if (!isAdmin) {
                sectionSelect.querySelector('option[value="councils"]')?.remove();
            }
            const switchSection = (target) => {
                const safeTarget = (!isAdmin && target === 'councils') ? 'assignments' : target;
                ['assignments', 'councils', 'payments', 'physical', 'history'].forEach((panel) => {
                    const el = $(`#ticket-panel-${panel}`);
                    if (el) el.hidden = panel !== safeTarget;
                });
                const meta = SECTION_META[safeTarget] || SECTION_META.assignments;
                $('#tkt-workspace-title').textContent = meta.title;
                $('#tkt-workspace-sub').textContent = meta.sub;
            };
            sectionSelect.addEventListener('change', () => switchSection(sectionSelect.value));
            switchSection(sectionSelect.value || 'assignments');
        }

        // ---- Advanced Filter Toggle & Live Count Badge ----
        const filterBtn = $('#btn-tkt-toggle-filters');
        const advPanel = $('#tkt-advanced-filters');
        const filterCountEl = $('#tkt-filter-count');
        const advSelectors = ['#tkt-filter-payment', '#tkt-filter-physical', '#tkt-filter-council', '#tkt-filter-assigned-by', '#tkt-filter-date'];

        const updateFilterBadge = () => {
            if (!filterCountEl) return;
            const active = advSelectors.filter((sel) => {
                if (sel === '#tkt-filter-council' && !isAdmin) return false;
                return Boolean($(sel)?.value);
            }).length;
            filterCountEl.textContent = String(active);
            filterCountEl.hidden = active === 0;
        };

        filterBtn?.addEventListener('click', () => {
            if (!advPanel) return;
            const willOpen = advPanel.hidden;
            advPanel.hidden = !willOpen;
            filterBtn.classList.toggle('is-open', willOpen);
            filterBtn.setAttribute('aria-expanded', String(willOpen));
        });

        // ---- Filters (applies across all sections and resets all pagers) ----
        const onFilter = () => {
            assignmentsPager.reset();
            councilsPager.reset();
            paymentsPager.reset();
            physicalPager.reset();
            historyPager.reset();
            updateFilterBadge();
            render();
        };
        ['#tkt-search', ...advSelectors].forEach((sel) => {
            $(sel)?.addEventListener('input', onFilter);
            $(sel)?.addEventListener('change', onFilter);
        });
        $('#tkt-reset-filters')?.addEventListener('click', () => {
            ['#tkt-search', ...advSelectors].forEach((sel) => {
                const el = $(sel);
                if (el) el.value = '';
            });
            assignmentsPager.reset();
            councilsPager.reset();
            paymentsPager.reset();
            physicalPager.reset();
            historyPager.reset();
            updateFilterBadge();
            render();
        });
        updateFilterBadge();

        // ---- MODAL 1: Allocate Ticket Range to Council (Admin Only) ----
        const updateCouncilCalc = () => {
            const s = parseInt($('#ccl-start').value, 10);
            const e = parseInt($('#ccl-end').value, 10);
            if (!Number.isNaN(s) && !Number.isNaN(e) && e >= s && s >= 1 && e <= 30000) {
                $('#ccl-calc-qty').textContent = fmt(e - s + 1);
                $('#ccl-calc-range').textContent = Store.formatTicketRange(s, e);
            } else {
                $('#ccl-calc-qty').textContent = '0';
                $('#ccl-calc-range').textContent = '—';
            }
        };
        $('#ccl-start')?.addEventListener('input', updateCouncilCalc);
        $('#ccl-end')?.addEventListener('input', updateCouncilCalc);

        $('#btn-open-allocate-council')?.addEventListener('click', () => {
            $('#allocate-council-form').reset();
            $('#ccl-error').hidden = true;
            updateCouncilCalc();
            openDialog($('#allocate-council-dialog'));
        });

        $('#allocate-council-form')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const form = e.target;
            const council = form.elements.council.value.trim();
            const start = parseInt(form.elements.startNumber.value, 10);
            const end = parseInt(form.elements.endNumber.value, 10);
            const canApprovePayments = form.elements.canApprovePayments.checked;
            const notes = form.elements.notes.value.trim();
            const err = $('#ccl-error');

            if (!council) {
                err.textContent = 'Please enter a Council name.';
                err.hidden = false;
                return;
            }
            if (Number.isNaN(start) || Number.isNaN(end) || start < 1 || end > 30000 || start > end) {
                err.textContent = 'Enter a valid ticket range between 000001 and 030000 (start ≤ end).';
                err.hidden = false;
                return;
            }

            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) submitBtn.disabled = true;
            err.hidden = true;

            try {
                const url = serverTickets?.endpoints?.storeAllocation || '/portal/tickets/council-allocations';
                const { ok, payload } = await ticketApi(url, 'POST', {
                    council,
                    start_number: start,
                    end_number: end,
                    can_approve_payments: canApprovePayments,
                    notes,
                });

                if (!ok) {
                    err.textContent = firstTicketError(payload, 'Unable to allocate ticket range.');
                    err.hidden = false;
                    return;
                }

                if (payload.tickets) serverTickets = payload.tickets;
                closeDialog($('#allocate-council-dialog'));
                render();
                Store.toast(payload.message || 'Council allocation saved.', 'success');
            } catch {
                err.textContent = 'Network error while saving council allocation.';
                err.hidden = false;
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });

        // ---- MODAL 2: Individual Ticket Assignment (3 Steps: Inputs → Confirm → Saved Link) ----
        let lastCreatedAssignmentId = null;

        const updateIndCalc = () => {
            const s = parseInt($('#ind-start').value, 10);
            const e = parseInt($('#ind-end').value, 10);
            const p = parseFloat($('#ind-price').value);
            if (!Number.isNaN(s) && !Number.isNaN(e) && e >= s && s >= 1 && e <= 30000) {
                const qty = e - s + 1;
                const total = Number.isNaN(p) || p < 0 ? 0 : qty * p;
                $('#ind-calc-qty').textContent = `${fmt(qty)} ticket${qty === 1 ? '' : 's'}`;
                $('#ind-calc-total').textContent = Store.formatCurrency(total);
            } else {
                $('#ind-calc-qty').textContent = '0 tickets';
                $('#ind-calc-total').textContent = Store.formatCurrency(0);
            }
        };
        ['#ind-start', '#ind-end', '#ind-price'].forEach((sel) => $(sel)?.addEventListener('input', updateIndCalc));

        const validateIndividualRange = (data, start, end) => {
            if (Number.isNaN(start) || Number.isNaN(end) || start < 1 || end > 30000 || start > end) {
                return { ok: false, error: 'Ticket range must be within 000001–030000 with Starting # ≤ Ending #.' };
            }
            const activeConflict = (data.tickets.individualAssignments || []).find(
                (a) => a.assignmentStatus === 'Assigned' && Store.rangesOverlap(start, end, a.startNumber, a.endNumber),
            );
            if (activeConflict) {
                return {
                    ok: false,
                    error: `Ticket range overlaps active assignment ${activeConflict.id} (${activeConflict.participantName}: ${Store.formatTicketRange(activeConflict.startNumber, activeConflict.endNumber)}).`,
                };
            }
            if (!isAdmin) {
                const myRanges = (data.tickets.councilRanges || []).filter((r) => r.council === councilName);
                const containing = myRanges.find((r) => start >= r.startNumber && end <= r.endNumber);
                if (!containing) {
                    const allowed = myRanges.map((r) => Store.formatTicketRange(r.startNumber, r.endNumber)).join(', ') || 'None';
                    return {
                        ok: false,
                        error: `Outside ${councilName}'s allocated range. Permitted range(s): ${allowed}.`,
                    };
                }
                return { ok: true, council: councilName };
            }
            // Admin: check if range falls completely inside one council's range, partially overlaps, or is direct admin
            const overlappingCouncils = (data.tickets.councilRanges || []).filter((r) => Store.rangesOverlap(start, end, r.startNumber, r.endNumber));
            if (overlappingCouncils.length === 0) {
                return { ok: true, council: null };
            }
            if (overlappingCouncils.length === 1 && start >= overlappingCouncils[0].startNumber && end <= overlappingCouncils[0].endNumber) {
                return { ok: true, council: overlappingCouncils[0].council };
            }
            return {
                ok: false,
                error: `Range spans across council boundaries (${overlappingCouncils.map((r) => `${r.council} ${Store.formatTicketRange(r.startNumber, r.endNumber)}`).join(', ')}). Keep assignment within a single council or unallocated pool.`,
            };
        };

        $('#btn-open-assign-individual')?.addEventListener('click', () => {
            const data = loadTicketsData();
            const stats = Store.computeTicketStats(data, session.role, councilName);
            const form = $('#assign-individual-form');
            form.reset();
            form.elements.pricePerTicket.value = data.tickets.defaultPricePerTicket || 100;
            $('#ind-step-1').hidden = false;
            $('#ind-step-2').hidden = true;
            $('#ind-step-3').hidden = true;
            $('#ind-error').hidden = true;
            if (!isAdmin) {
                const allowed = stats.myRanges.map((r) => Store.formatTicketRange(r.startNumber, r.endNumber)).join(', ') || 'None';
                $('#ind-range-hint').textContent = `${councilName} permitted range: ${allowed} (${fmt(stats.available)} tickets available)`;
            } else {
                $('#ind-range-hint').textContent = `Global inventory: 000001–030000 (${fmt(stats.available)} unallocated pool tickets available)`;
            }
            updateIndCalc();
            openDialog($('#assign-individual-dialog'));
        });

        $('#btn-ind-review')?.addEventListener('click', () => {
            const data = loadTicketsData();
            const form = $('#assign-individual-form');
            const name = form.elements.participantName.value.trim();
            const email = form.elements.email.value.trim();
            const contact = form.elements.contactNumber.value.trim();
            const start = parseInt(form.elements.startNumber.value, 10);
            const end = parseInt(form.elements.endNumber.value, 10);
            const price = parseFloat(form.elements.pricePerTicket.value);
            const err = $('#ind-error');

            if (!name || !email) {
                err.textContent = 'Participant Full Name and Email Address are required.';
                err.hidden = false;
                return;
            }
            if (Number.isNaN(price) || price <= 0) {
                err.textContent = 'Enter a valid Price Per Ticket greater than 0.';
                err.hidden = false;
                return;
            }
            const check = validateIndividualRange(data, start, end);
            if (!check.ok) {
                err.textContent = check.error;
                err.hidden = false;
                return;
            }

            err.hidden = true;
            const qty = end - start + 1;
            const total = qty * price;
            $('#ind-confirm-list').innerHTML = `
                <div class="detail-row"><dt>Participant</dt><dd>${esc(name)}</dd></div>
                <div class="detail-row"><dt>Email Address</dt><dd>${esc(email)}</dd></div>
                <div class="detail-row"><dt>Contact Number</dt><dd>${esc(contact || '—')}</dd></div>
                <div class="detail-row"><dt>Ticket Range</dt><dd><strong>${esc(Store.formatTicketRange(start, end))}</strong></dd></div>
                <div class="detail-row"><dt>Quantity</dt><dd>${fmt(qty)} tickets</dd></div>
                <div class="detail-row"><dt>Price Per Ticket</dt><dd>${Store.formatCurrency(price)}</dd></div>
                <div class="detail-row"><dt>Total Amount</dt><dd><strong>${Store.formatCurrency(total)}</strong></dd></div>
                <div class="detail-row"><dt>Allocation Scope</dt><dd>${esc(check.council || 'Direct Admin Pool')}</dd></div>
                <div class="detail-row"><dt>Assigned By</dt><dd>${esc(actorLabel)}</dd></div>
            `;
            $('#ind-step-1').hidden = true;
            $('#ind-step-2').hidden = false;
        });

        $('#btn-ind-back')?.addEventListener('click', () => {
            $('#ind-step-1').hidden = false;
            $('#ind-step-2').hidden = true;
        });

        $('#assign-individual-form')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const form = e.target;
            const name = form.elements.participantName.value.trim();
            const email = form.elements.email.value.trim();
            const contact = form.elements.contactNumber.value.trim();
            const start = parseInt(form.elements.startNumber.value, 10);
            const end = parseInt(form.elements.endNumber.value, 10);
            const price = parseFloat(form.elements.pricePerTicket.value);

            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) submitBtn.disabled = true;

            try {
                const url = serverTickets?.endpoints?.storeAssignment || '/portal/tickets/assignments';
                const { ok, payload } = await ticketApi(url, 'POST', {
                    participant_name: name,
                    email,
                    contact_number: contact,
                    start_number: start,
                    end_number: end,
                    price_per_ticket: price,
                });

                if (!ok || !payload.assignment) {
                    $('#ind-step-1').hidden = false;
                    $('#ind-step-2').hidden = true;
                    $('#ind-error').textContent = firstTicketError(payload, 'Unable to assign ticket range.');
                    $('#ind-error').hidden = false;
                    return;
                }

                if (payload.tickets) serverTickets = payload.tickets;
                render();

                const record = payload.assignment;
                lastCreatedAssignmentId = record.id;
                $('#ind-done-list').innerHTML = `
                    <div class="detail-row"><dt>Assignment Ref</dt><dd><strong>${esc(record.id)}</strong></dd></div>
                    <div class="detail-row"><dt>Participant</dt><dd>${esc(record.participantName)} (${esc(record.email)})</dd></div>
                    <div class="detail-row"><dt>Ticket Range</dt><dd><strong>${esc(Store.formatTicketRange(record.startNumber, record.endNumber))}</strong> (${fmt(record.quantity)} tickets)</dd></div>
                    <div class="detail-row"><dt>Total Amount</dt><dd><strong>${Store.formatCurrency(record.totalAmount)}</strong></dd></div>
                `;
                $('#ind-done-url').textContent = paymentPathFor(record);
                $('#btn-ind-open-link').href = paymentPathFor(record);
                $('#ind-step-2').hidden = true;
                $('#ind-step-3').hidden = false;
                Store.toast(payload.message || `Assigned ${fmt(record.quantity)} tickets to ${record.participantName}.`, 'success');
            } catch {
                $('#ind-step-1').hidden = false;
                $('#ind-step-2').hidden = true;
                $('#ind-error').textContent = 'Network error while saving ticket assignment.';
                $('#ind-error').hidden = false;
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });

        $('#btn-ind-copy-link')?.addEventListener('click', () => {
            const data = loadTicketsData();
            const asn = data.tickets.individualAssignments.find((a) => a.id === lastCreatedAssignmentId);
            if (asn) copyToClipboard(paymentUrlFor(asn));
        });

        $('#btn-ind-preview-email')?.addEventListener('click', () => {
            if (!lastCreatedAssignmentId) return;
            closeDialog($('#assign-individual-dialog'));
            openEmailModal(lastCreatedAssignmentId);
        });

        // ---- MODAL 3: Assignment Details (Clean Tabbed Layout) ----
        const setAsndetTab = (tabName) => {
            $$('[data-asndet-tab]').forEach((t) => {
                const active = t.dataset.asndetTab === tabName;
                t.classList.toggle('is-active', active);
                t.setAttribute('aria-selected', String(active));
            });
            $$('[data-asndet-panel]').forEach((p) => {
                p.hidden = p.dataset.asndetPanel !== tabName;
            });
        };

        $$('[data-asndet-tab]').forEach((tabBtn) => {
            tabBtn.addEventListener('click', () => setAsndetTab(tabBtn.dataset.asndetTab));
        });

        const openDetailModal = (id) => {
            const data = loadTicketsData();
            const asn = getScopedAssignment(data, id);
            if (!asn) return;
            activeDetailId = id;
            setAsndetTab('overview');

            $('#asndet-title').textContent = asn.participantName;
            $('#asndet-id').textContent = asn.id;

            $('#asndet-left').innerHTML = `
                <div class="detail-row"><dt>Email</dt><dd>${esc(asn.email)}</dd></div>
                <div class="detail-row"><dt>Contact</dt><dd>${esc(asn.contactNumber || '—')}</dd></div>
                <div class="detail-row"><dt>Ticket Range</dt><dd><strong>${esc(Store.formatTicketRange(asn.startNumber, asn.endNumber))}</strong> (${fmt(asn.quantity)} tickets)</dd></div>
                <div class="detail-row"><dt>Total Amount</dt><dd>${Store.formatCurrency(asn.pricePerTicket)} × ${fmt(asn.quantity)} = <strong>${Store.formatCurrency(asn.totalAmount)}</strong></dd></div>
                <div class="detail-row"><dt>Assigned By</dt><dd>${esc(asn.assignedBy)} · ${esc(asn.assignedAt)}</dd></div>
            `;

            const digitalInfo = asn.paymentStatus === 'Paid'
                ? `${asn.digitalTicketStatus} (${fmt(asn.quantity)} official entries ready)`
                : 'Available after payment approval';

            $('#asndet-right').innerHTML = `
                <div class="detail-row"><dt>Scope</dt><dd>${esc(asn.council || 'Direct Admin Pool')}</dd></div>
                <div class="detail-row"><dt>Proof Submitted</dt><dd>${esc(asn.paymentProof?.submittedAt || 'Not yet submitted')}</dd></div>
                <div class="detail-row"><dt>Reviewed By</dt><dd>${esc(asn.paymentReviewedBy ? `${asn.paymentReviewedBy} (${asn.paymentReviewedAt})` : 'Pending review')}</dd></div>
                <div class="detail-row"><dt>Digital Tickets</dt><dd>${esc(digitalInfo)}</dd></div>
            `;

            // Dedicated Physical Distribution section inside View modal
            const releasedQty = Number(asn.physicalReleasedQty || 0);
            const remQty = Math.max(0, asn.quantity - releasedQty);
            const isCancelled = asn.assignmentStatus === 'Cancelled';
            const isPaid = asn.paymentStatus === 'Paid';
            $('#asndet-phys-summary').textContent = isPaid
                ? `${fmt(releasedQty)} of ${fmt(asn.quantity)} paid tickets released · ${fmt(remQty)} remaining (${asn.physicalStatus})`
                : 'Physical tickets can only be released once payment is approved.';

            const releases = asn.physicalReleases || [];
            const physDetails = $('#asndet-phys-details');
            if (releases.length) {
                physDetails.hidden = false;
                $('#asndet-phys-count').textContent = fmt(releases.length);
                $('#asndet-phys-list').innerHTML = releases.map((r) => `
                    <li>
                        <strong>${esc(Store.formatTicketRange(r.startNumber, r.endNumber))}</strong> (${fmt(r.quantity)} tickets)
                        · ${esc(r.releasedAt)} by ${esc(r.releasedBy)}
                        ${r.notes ? `<div class="p-help">${esc(r.notes)}</div>` : ''}
                    </li>
                `).join('');
            } else {
                physDetails.hidden = true;
            }

            // Proof of Payment tab
            const proofCard = $('#asndet-proof-card');
            const proofEmpty = $('#asndet-proof-empty');
            if (asn.paymentProof) {
                if (proofCard) proofCard.hidden = false;
                if (proofEmpty) proofEmpty.hidden = true;
                const proofImg = $('#asndet-proof-img');
                if (proofImg) proofImg.src = buildMockReceiptImage(asn);
                const proofMeta = $('#asndet-proof-meta');
                if (proofMeta) {
                    proofMeta.textContent = `${asn.paymentProof.fileName || 'receipt'} · Submitted ${asn.paymentProof.submittedAt || ''}`;
                }
            } else {
                if (proofCard) proofCard.hidden = true;
                if (proofEmpty) proofEmpty.hidden = false;
            }

            $('#asndet-pay-url').textContent = paymentPathFor(asn);
            $('#btn-asndet-open').href = paymentPathFor(asn);

            const rejBox = $('#asndet-reject-box');
            if (asn.paymentStatus === 'Rejected' && asn.rejectionReason) {
                $('#asndet-reject-text').textContent = `Rejection reason: ${asn.rejectionReason}`;
                rejBox.hidden = false;
            } else {
                rejBox.hidden = true;
            }

            $('#btn-asndet-cancel').hidden = isCancelled || isPaid;
            $('#btn-asndet-digital').hidden = isCancelled || !isPaid;
            $('#btn-asndet-physical').hidden = isCancelled || !isPaid || remQty <= 0;

            openDialog($('#assignment-detail-dialog'));
        };

        $('#btn-asndet-copy')?.addEventListener('click', () => {
            const data = loadTicketsData();
            const asn = getScopedAssignment(data, activeDetailId);
            if (asn) copyToClipboard(paymentUrlFor(asn));
        });
        $('#btn-asndet-email')?.addEventListener('click', () => {
            if (!activeDetailId) return;
            closeDialog($('#assignment-detail-dialog'));
            openEmailModal(activeDetailId);
        });
        const openDetailProofLightbox = () => {
            if (!activeDetailId) return;
            closeDialog($('#assignment-detail-dialog'));
            openProofModal(activeDetailId);
        };
        $('#btn-asndet-proof-fullscreen')?.addEventListener('click', openDetailProofLightbox);
        $('#asndet-proof-stage')?.addEventListener('click', openDetailProofLightbox);
        $('#btn-asndet-digital')?.addEventListener('click', () => {
            if (!activeDetailId) return;
            closeDialog($('#assignment-detail-dialog'));
            openDigitalModal(activeDetailId);
        });
        $('#btn-asndet-physical')?.addEventListener('click', () => {
            if (!activeDetailId) return;
            closeDialog($('#assignment-detail-dialog'));
            openPhysicalModal(activeDetailId);
        });
        $('#btn-asndet-cancel')?.addEventListener('click', () => {
            if (!activeDetailId) return;
            closeDialog($('#assignment-detail-dialog'));
            openCancelModal(activeDetailId);
        });

        // ---- PAYMENT VERIFICATION (Approve, Reject, Proof Lightbox) ----
        const approveTicketPayment = async (id) => {
            const data = loadTicketsData();
            const asn = getScopedAssignment(data, id);
            if (!asn?.endpoints?.approve) return;

            try {
                const { ok, payload } = await ticketApi(asn.endpoints.approve, 'POST');
                if (!ok) {
                    Store.toast(firstTicketError(payload, 'Unable to approve payment.'), 'danger');
                    return;
                }
                if (payload.tickets) serverTickets = payload.tickets;
                render();
                Store.toast(payload.message || 'Payment approved and digital tickets generated.', 'success');
            } catch {
                Store.toast('Network error while approving ticket payment.', 'danger');
            }
        };

        const openProofModal = (id) => {
            const data = loadTicketsData();
            const stats = Store.computeTicketStats(data, session.role, councilName);
            const asn = getScopedAssignment(data, id);
            if (!asn || !asn.paymentProof) return;
            if (asn.paymentProof.isPdf && asn.paymentProof.imageUrl) {
                window.open(asn.paymentProof.imageUrl, '_blank', 'noopener');
            }
            activeProofId = id;

            $('#tkt-proof-title').textContent = `Payment Proof — ${asn.participantName}`;
            $('#tkt-proof-sub').textContent = `${asn.id} · Range ${Store.formatTicketRange(asn.startNumber, asn.endNumber)} · ${Store.formatCurrency(asn.totalAmount)}`;
            $('#tkt-proof-img').src = buildMockReceiptImage(asn);
            $('#tkt-proof-meta').textContent = `File: ${asn.paymentProof.fileName} · Submitted: ${asn.paymentProof.submittedAt}`;

            const canReview = (isAdmin || stats.canApprovePayments) && asn.paymentStatus === 'Payment Submitted';
            $('#btn-proof-approve').hidden = !canReview;
            $('#btn-proof-reject').hidden = !canReview;
            openDialog($('#ticket-proof-dialog'));
        };

        $('#btn-proof-approve')?.addEventListener('click', () => {
            if (!activeProofId) return;
            closeDialog($('#ticket-proof-dialog'));
            approveTicketPayment(activeProofId);
        });
        $('#btn-proof-reject')?.addEventListener('click', () => {
            if (!activeProofId) return;
            closeDialog($('#ticket-proof-dialog'));
            openRejectModal(activeProofId);
        });

        const openRejectModal = (id) => {
            const form = $('#reject-payment-form');
            form.reset();
            form.elements.id.value = id;
            openDialog($('#reject-payment-dialog'));
        };

        $('#reject-payment-form')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const data = loadTicketsData();
            const id = e.target.elements.id.value;
            const reason = e.target.elements.reason.value.trim();
            const asn = getScopedAssignment(data, id);
            if (!asn?.endpoints?.reject || !reason) return;

            const submitBtn = e.target.querySelector('button[type="submit"]');
            if (submitBtn) submitBtn.disabled = true;

            try {
                const { ok, payload } = await ticketApi(asn.endpoints.reject, 'POST', { reason });
                if (!ok) {
                    Store.toast(firstTicketError(payload, 'Unable to reject payment.'), 'danger');
                    return;
                }
                if (payload.tickets) serverTickets = payload.tickets;
                closeDialog($('#reject-payment-dialog'));
                render();
                Store.toast(payload.message || 'Payment rejected. Tickets remain reserved.', 'warning');
            } catch {
                Store.toast('Network error while rejecting ticket payment.', 'danger');
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });

        // ---- MODAL 6: Digital Tickets (Official Physical-Style Ticket + Perforated Stub) ----
        const renderFeaturedDigitalTicket = (asn, ticketNo) => {
            activeDigitalTicketNo = ticketNo;
            const formattedNo = Store.formatTicketNo(ticketNo);
            const code = Store.ticketVerificationCode(asn.id, ticketNo);
            const qrUrl = renderQrDataUrl(`${code}|${asn.id}|${formattedNo}`, 4);
            $('#dig-featured-card').innerHTML = `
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
                                <div><span>Ticket Holder</span><strong>${esc(asn.participantName)}</strong></div>
                                <div><span>Assignment Ref</span><strong style="font-family:monospace;">${esc(asn.id)}</strong></div>
                                <div><span>Event Date</span><strong>TBA (Official Event Date)</strong></div>
                            </div>
                        </div>
                    </div>
                    <div class="digital-ticket__stub">
                        <span class="digital-ticket__stub-title">Official Entry Stub</span>
                        <div class="digital-ticket__qr">
                            ${qrUrl ? `<img src="${qrUrl}" alt="QR for ticket #${esc(formattedNo)}">` : '<span class="p-help">QR Ready</span>'}
                        </div>
                        <strong class="digital-ticket__stub-no">#${esc(formattedNo)}</strong>
                        <code>${esc(code)}</code>
                        <span class="digital-ticket__stub-foot">Digital &amp; physical copy represent one official entry</span>
                    </div>
                </div>
            `;
        };

        const renderDigitalTicketTable = (asn) => {
            const total = asn.quantity;
            const totalPages = Math.max(1, Math.ceil(total / DIGITAL_PAGE_SIZE));
            activeDigitalPage = Math.max(1, Math.min(activeDigitalPage, totalPages));
            const startOffset = (activeDigitalPage - 1) * DIGITAL_PAGE_SIZE;
            const endOffset = Math.min(total - 1, startOffset + DIGITAL_PAGE_SIZE - 1);

            const tbody = $('#dig-tickets-tbody');
            const rowsHtml = [];
            for (let offset = startOffset; offset <= endOffset; offset++) {
                const tNo = asn.startNumber + offset;
                const code = Store.ticketVerificationCode(asn.id, tNo);
                const isSelected = tNo === activeDigitalTicketNo;
                rowsHtml.push(`
                    <tr${isSelected ? ' style="background:var(--blue-50);"' : ''}>
                        <td><span class="p-table__id">#${esc(Store.formatTicketNo(tNo))}</span></td>
                        <td><span class="p-table__primary">${esc(asn.participantName)}</span></td>
                        <td><code style="font-size:12px;">${esc(code)}</code></td>
                        <td>${Store.statusBadge('Paid')}</td>
                        <td><button type="button" class="p-btn p-btn--ghost p-btn--sm" data-pick-dig-tkt="${tNo}">Preview</button></td>
                    </tr>
                `);
            }
            tbody.innerHTML = rowsHtml.join('');
            $$('[data-pick-dig-tkt]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    renderFeaturedDigitalTicket(asn, parseInt(btn.dataset.pickDigTkt, 10));
                    renderDigitalTicketTable(asn);
                });
            });

            // Lightweight virtual pagination bar attached right after the table wrap
            const tableWrap = tbody.closest('.p-table-wrap');
            let pagerBar = tableWrap.nextElementSibling;
            if (!pagerBar || !pagerBar.classList.contains('p-pagination')) {
                pagerBar = document.createElement('div');
                pagerBar.className = 'p-pagination';
                tableWrap.after(pagerBar);
            }
            pagerBar.innerHTML = `
                <span class="p-pagination__info">Showing <strong>${fmt(startOffset + 1)}–${fmt(endOffset + 1)}</strong> of <strong>${fmt(total)}</strong> digital tickets (Page ${fmt(activeDigitalPage)} of ${fmt(totalPages)})</span>
                <div class="p-pagination__controls">
                    <button type="button" class="p-pagination__btn" id="dig-prev" ${activeDigitalPage <= 1 ? 'disabled' : ''}>Prev</button>
                    <button type="button" class="p-pagination__btn" id="dig-next" ${activeDigitalPage >= totalPages ? 'disabled' : ''}>Next</button>
                </div>
            `;
            $('#dig-prev')?.addEventListener('click', () => {
                activeDigitalPage -= 1;
                renderDigitalTicketTable(asn);
            });
            $('#dig-next')?.addEventListener('click', () => {
                activeDigitalPage += 1;
                renderDigitalTicketTable(asn);
            });
        };

        const openDigitalModal = (id) => {
            const data = loadTicketsData();
            const asn = getScopedAssignment(data, id);
            if (!asn || asn.paymentStatus !== 'Paid') {
                Store.toast('Official digital tickets are only generated after payment is approved.', 'warning');
                return;
            }
            activeDigitalId = id;
            activeDigitalPage = 1;
            $('#dig-tkt-title').textContent = `Digital Tickets — ${asn.participantName}`;
            $('#dig-tkt-sub').textContent = `${asn.id} · Range ${Store.formatTicketRange(asn.startNumber, asn.endNumber)} (${fmt(asn.quantity)} unique entries)`;
            $('#dig-jump-input').min = asn.startNumber;
            $('#dig-jump-input').max = asn.endNumber;
            $('#dig-jump-input').value = asn.startNumber;
            renderFeaturedDigitalTicket(asn, asn.startNumber);
            renderDigitalTicketTable(asn);
            openDialog($('#digital-tickets-dialog'));
        };

        $('#btn-dig-jump')?.addEventListener('click', () => {
            const data = loadTicketsData();
            const asn = getScopedAssignment(data, activeDigitalId);
            if (!asn) return;
            const target = parseInt($('#dig-jump-input').value, 10);
            if (Number.isNaN(target) || target < asn.startNumber || target > asn.endNumber) {
                Store.toast(`Enter a ticket number between ${Store.formatTicketNo(asn.startNumber)} and ${Store.formatTicketNo(asn.endNumber)}.`, 'warning');
                return;
            }
            activeDigitalPage = Math.floor((target - asn.startNumber) / DIGITAL_PAGE_SIZE) + 1;
            renderFeaturedDigitalTicket(asn, target);
            renderDigitalTicketTable(asn);
        });

        $('#btn-dig-download-one')?.addEventListener('click', () => {
            const data = loadTicketsData();
            const asn = getScopedAssignment(data, activeDigitalId);
            if (!asn || !activeDigitalTicketNo) return;
            const formattedNo = Store.formatTicketNo(activeDigitalTicketNo);
            const code = Store.ticketVerificationCode(asn.id, activeDigitalTicketNo);
            const canvas = document.createElement('canvas');
            canvas.width = 860;
            canvas.height = 320;
            const ctx = canvas.getContext('2d');

            // Crisp print-friendly white ticket with Lions blue border
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, 860, 320);
            ctx.strokeStyle = '#00338d';
            ctx.lineWidth = 4;
            ctx.strokeRect(2, 2, 856, 316);

            // Top Lions blue header strip + gold accent bar on main section
            ctx.fillStyle = '#00338d';
            ctx.fillRect(4, 4, 626, 68);
            ctx.fillStyle = '#ffc72c';
            ctx.fillRect(4, 72, 626, 6);

            ctx.fillStyle = '#ffffff';
            ctx.font = 'bold 20px system-ui, sans-serif';
            ctx.fillText('LIONS CLUB', 26, 34);
            ctx.fillStyle = '#dbe7ff';
            ctx.font = '500 13px system-ui, sans-serif';
            ctx.fillText('Lions Club Official Event', 26, 54);

            // Gold Official Ticket pill
            ctx.fillStyle = '#ffc72c';
            ctx.fillRect(468, 22, 142, 28);
            ctx.fillStyle = '#001845';
            ctx.font = 'bold 11px system-ui, sans-serif';
            ctx.fillText('OFFICIAL TICKET', 492, 40);

            // Main ticket body — prominent ticket number
            ctx.fillStyle = '#62738c';
            ctx.font = 'bold 11px system-ui, sans-serif';
            ctx.fillText('TICKET NUMBER', 26, 112);
            ctx.fillStyle = '#00276d';
            ctx.font = '900 44px ui-monospace, Menlo, monospace';
            ctx.fillText(`#${formattedNo}`, 26, 160);

            // Paid indicator
            ctx.fillStyle = '#e8f7ef';
            ctx.fillRect(430, 124, 180, 30);
            ctx.fillStyle = '#14935a';
            ctx.font = 'bold 12px system-ui, sans-serif';
            ctx.fillText('✓ PAYMENT CONFIRMED · PAID', 440, 143);

            // Divider & metadata
            ctx.strokeStyle = '#e2e8f0';
            ctx.lineWidth = 1;
            ctx.beginPath();
            ctx.moveTo(26, 184);
            ctx.lineTo(610, 184);
            ctx.stroke();

            ctx.fillStyle = '#62738c';
            ctx.font = 'bold 11px system-ui, sans-serif';
            ctx.fillText('TICKET HOLDER', 26, 212);
            ctx.fillText('ASSIGNMENT REF', 260, 212);
            ctx.fillText('EVENT DATE', 440, 212);

            ctx.fillStyle = '#0f1b3d';
            ctx.font = 'bold 15px system-ui, sans-serif';
            ctx.fillText(asn.participantName.slice(0, 26), 26, 236);
            ctx.font = 'bold 14px ui-monospace, Menlo, monospace';
            ctx.fillText(asn.id, 260, 236);
            ctx.font = 'bold 14px system-ui, sans-serif';
            ctx.fillText('TBA (Official Date)', 440, 236);

            ctx.fillStyle = '#62738c';
            ctx.font = '500 11.5px system-ui, sans-serif';
            ctx.fillText('Digital and physical tickets represent the same single official ticket entry.', 26, 288);

            // Right perforated stub
            ctx.fillStyle = '#f8fafd';
            ctx.fillRect(632, 4, 224, 312);
            ctx.strokeStyle = '#a3bfe8';
            ctx.lineWidth = 2;
            ctx.setLineDash([6, 5]);
            ctx.beginPath();
            ctx.moveTo(632, 4);
            ctx.lineTo(632, 316);
            ctx.stroke();
            ctx.setLineDash([]);

            ctx.fillStyle = '#00338d';
            ctx.font = 'bold 11px system-ui, sans-serif';
            ctx.fillText('OFFICIAL ENTRY STUB', 682, 34);
            ctx.fillStyle = '#00276d';
            ctx.font = 'bold 16px ui-monospace, Menlo, monospace';
            ctx.fillText(`#${formattedNo}`, 708, 228);
            ctx.fillStyle = '#62738c';
            ctx.font = 'bold 11px ui-monospace, Menlo, monospace';
            ctx.fillText(code, 672, 250);

            const qrUrl = renderQrDataUrl(`${code}|${asn.id}|${formattedNo}`, 4);
            const finishDownload = () => {
                const a = document.createElement('a');
                a.href = canvas.toDataURL('image/png');
                a.download = `lions-ticket-${formattedNo}.png`;
                a.click();
                Store.toast(`Downloaded digital ticket #${formattedNo}.`, 'success');
            };
            if (qrUrl) {
                const img = new Image();
                img.onload = () => {
                    ctx.fillStyle = '#ffffff';
                    ctx.fillRect(674, 52, 140, 140);
                    ctx.strokeStyle = '#dce5f2';
                    ctx.lineWidth = 1;
                    ctx.strokeRect(674, 52, 140, 140);
                    ctx.drawImage(img, 682, 60, 124, 124);
                    finishDownload();
                };
                img.onerror = finishDownload;
                img.src = qrUrl;
            } else {
                finishDownload();
            }
        });

        $('#btn-dig-print')?.addEventListener('click', () => {
            const data = loadTicketsData();
            const asn = getScopedAssignment(data, activeDigitalId);
            if (!asn) return;
            const maxPrint = Math.min(asn.quantity, 20);
            const cards = [];
            for (let i = 0; i < maxPrint; i++) {
                const tNo = asn.startNumber + i;
                const formattedNo = Store.formatTicketNo(tNo);
                const code = Store.ticketVerificationCode(asn.id, tNo);
                const qrUrl = renderQrDataUrl(`${code}|${asn.id}|${formattedNo}`, 3);
                cards.push(`<div class="ptkt">
                    <div class="ptkt-main">
                        <div class="ptkt-top">
                            <div><strong>LIONS CLUB</strong><span>Lions Club Official Event</span></div>
                            <span class="ptkt-pill">Official Ticket</span>
                        </div>
                        <div class="ptkt-body">
                            <div class="ptkt-hero">
                                <div><small>TICKET NUMBER</small><div class="ptkt-no">#${formattedNo}</div></div>
                                <span class="ptkt-paid">✓ PAID</span>
                            </div>
                            <div class="ptkt-meta">
                                <div><small>HOLDER</small><strong>${esc(asn.participantName)}</strong></div>
                                <div><small>REF</small><strong>${esc(asn.id)}</strong></div>
                                <div><small>EVENT DATE</small><strong>TBA</strong></div>
                            </div>
                        </div>
                    </div>
                    <div class="ptkt-stub">
                        ${qrUrl ? `<img src="${qrUrl}" width="84" height="84" alt="QR">` : ''}
                        <strong class="ptkt-stub-no">#${formattedNo}</strong>
                        <code>${esc(code)}</code>
                    </div>
                </div>`);
            }
            const win = window.open('', '_blank', 'width=860,height=740');
            if (!win) {
                Store.toast('Allow pop-ups to open the printable ticket sheet.', 'warning');
                return;
            }
            win.document.write(`<!doctype html><html><head><title>Printable Tickets — ${esc(asn.id)}</title><style>
                body{font-family:system-ui,-apple-system,sans-serif;padding:20px;color:#0f1b3d;}
                .ptkt{display:grid;grid-template-columns:1fr 150px;border:2px solid #00338d;border-radius:10px;overflow:hidden;margin-bottom:14px;page-break-inside:avoid;}
                .ptkt-top{background:#00338d;color:#fff;padding:8px 14px;border-bottom:3px solid #ffc72c;display:flex;justify-content:space-between;align-items:center;}
                .ptkt-top strong{display:block;font-size:13px;} .ptkt-top span{font-size:11px;opacity:.85;}
                .ptkt-pill{background:#ffc72c;color:#001845;font-size:10px;font-weight:800;padding:3px 8px;border-radius:999px;text-transform:uppercase;}
                .ptkt-body{padding:12px 14px;}
                .ptkt-hero{display:flex;justify-content:space-between;align-items:flex-end;border-bottom:1px solid #e2e8f0;padding-bottom:8px;margin-bottom:8px;}
                .ptkt-no{font-family:ui-monospace,Menlo,monospace;font-size:24px;font-weight:900;color:#00276d;}
                .ptkt-paid{background:#e8f7ef;color:#14935a;font-size:11px;font-weight:800;padding:3px 8px;border-radius:999px;}
                .ptkt-meta{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;font-size:12px;}
                small{display:block;font-size:9.5px;color:#62738c;font-weight:700;}
                .ptkt-stub{border-left:2px dashed #a3bfe8;background:#f8fafd;padding:10px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:4px;text-align:center;}
                .ptkt-stub-no{font-family:ui-monospace,Menlo,monospace;font-size:12px;color:#00276d;}
                .ptkt-stub code{font-size:9.5px;color:#62738c;}
            </style></head><body>
                <h2 style="margin:0 0 4px;color:#00338d;">Lions Club Tickets — ${esc(asn.participantName)}</h2>
                <p style="margin:0 0 16px;color:#556;font-size:12.5px;">Range: ${esc(Store.formatTicketRange(asn.startNumber, asn.endNumber))} (${fmt(asn.quantity)} total · showing first ${maxPrint} for print preview)</p>
                ${cards.join('')}
                <script>window.onload = function(){ window.print(); };</script>
            </body></html>`);
            win.document.close();
        });

        $('#btn-dig-download-all')?.addEventListener('click', () => {
            const data = loadTicketsData();
            const asn = getScopedAssignment(data, activeDigitalId);
            if (!asn) return;
            const rows = [];
            for (let tNo = asn.startNumber; tNo <= asn.endNumber; tNo++) {
                rows.push([
                    Store.formatTicketNo(tNo),
                    asn.participantName,
                    asn.id,
                    Store.ticketVerificationCode(asn.id, tNo),
                    asn.paymentStatus,
                ]);
            }
            Store.downloadCsv(
                `lions-digital-tickets-${asn.id}.csv`,
                ['Ticket Number', 'Holder', 'Assignment Ref', 'Verification Code', 'Payment Status'],
                rows,
            );
            Store.toast(`Exported ${fmt(rows.length)} digital ticket entries to CSV.`, 'success');
        });

        // ---- MODAL 7: Record Physical Distribution (Full & Partial Handover) ----
        const updatePhysCalc = () => {
            const s = parseInt($('#phys-start').value, 10);
            const e = parseInt($('#phys-end').value, 10);
            if (!Number.isNaN(s) && !Number.isNaN(e) && e >= s) {
                const qty = e - s + 1;
                $('#phys-calc-qty').textContent = `${fmt(qty)} ticket${qty === 1 ? '' : 's'} (${Store.formatTicketRange(s, e)})`;
            } else {
                $('#phys-calc-qty').textContent = '0 tickets';
            }
        };
        $('#phys-start')?.addEventListener('input', updatePhysCalc);
        $('#phys-end')?.addEventListener('input', updatePhysCalc);

        const openPhysicalModal = (id) => {
            const data = loadTicketsData();
            const asn = getScopedAssignment(data, id);
            if (!asn || asn.paymentStatus !== 'Paid') {
                Store.toast('Physical tickets can only be released for Paid assignments.', 'warning');
                return;
            }
            const releasedQty = Number(asn.physicalReleasedQty || 0);
            const rem = Math.max(0, asn.quantity - releasedQty);
            const form = $('#physical-release-form');
            form.reset();
            form.elements.id.value = asn.id;
            $('#phys-ro-name').textContent = asn.participantName;
            $('#phys-ro-ref').textContent = asn.id;
            $('#phys-ro-range').textContent = Store.formatTicketRange(asn.startNumber, asn.endNumber);
            $('#phys-ro-paid').textContent = fmt(asn.quantity);
            $('#phys-ro-prev').textContent = fmt(releasedQty);
            $('#phys-ro-rem').textContent = fmt(rem);

            // Suggest next unreleased start number
            const nextStart = (asn.physicalReleases || []).length
                ? Math.min(asn.endNumber, Math.max(...asn.physicalReleases.map((r) => r.endNumber)) + 1)
                : asn.startNumber;
            form.elements.startNumber.min = asn.startNumber;
            form.elements.startNumber.max = asn.endNumber;
            form.elements.endNumber.min = asn.startNumber;
            form.elements.endNumber.max = asn.endNumber;
            form.elements.startNumber.value = nextStart;
            form.elements.endNumber.value = asn.endNumber;
            form.elements.releaseDate.value = todayStamp();
            form.elements.releasedBy.value = actorLabel;
            $('#phys-error').hidden = true;
            updatePhysCalc();

            const histWrap = $('#phys-history-wrap');
            const histList = $('#phys-history-list');
            const releases = asn.physicalReleases || [];
            if (releases.length) {
                histWrap.hidden = false;
                $('#phys-history-count').textContent = fmt(releases.length);
                histList.innerHTML = releases.map((r) => `
                    <li>
                        <strong>${esc(Store.formatTicketRange(r.startNumber, r.endNumber))}</strong> (${fmt(r.quantity)} tickets) — ${esc(r.releasedAt)} by ${esc(r.releasedBy)}
                        ${r.notes ? `<div class="p-help">${esc(r.notes)}</div>` : ''}
                    </li>
                `).join('');
            } else {
                histWrap.hidden = true;
            }
            openDialog($('#physical-release-dialog'));
        };

        $('#physical-release-form')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const data = loadTicketsData();
            const form = e.target;
            const asn = getScopedAssignment(data, form.elements.id.value);
            const err = $('#phys-error');
            if (!asn?.endpoints?.physical || asn.paymentStatus !== 'Paid') {
                err.textContent = 'Only paid tickets can be physically released.';
                err.hidden = false;
                return;
            }

            const start = parseInt(form.elements.startNumber.value, 10);
            const end = parseInt(form.elements.endNumber.value, 10);
            const releaseDate = (form.elements.releaseDate.value || todayStamp()).trim();
            const notes = form.elements.notes.value.trim();

            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) submitBtn.disabled = true;
            err.hidden = true;

            try {
                const { ok, payload } = await ticketApi(asn.endpoints.physical, 'POST', {
                    start_number: start,
                    end_number: end,
                    release_date: releaseDate,
                    notes,
                });

                if (!ok) {
                    err.textContent = firstTicketError(payload, 'Unable to record physical distribution.');
                    err.hidden = false;
                    return;
                }

                if (payload.tickets) serverTickets = payload.tickets;
                closeDialog($('#physical-release-dialog'));
                render();
                Store.toast(payload.message || 'Physical distribution recorded.', 'success');
            } catch {
                err.textContent = 'Network error while recording physical distribution.';
                err.hidden = false;
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });

        // ---- MODAL 8: Email Preview & Resend ----
        const openEmailModal = (id) => {
            const data = loadTicketsData();
            const asn = getScopedAssignment(data, id);
            if (!asn) return;
            activeEmailId = id;

            const isPaid = asn.paymentStatus === 'Paid';
            const range = Store.formatTicketRange(asn.startNumber, asn.endNumber);
            const link = paymentUrlFor(asn);

            if (isPaid) {
                $('#tkt-email-title').textContent = 'Payment Confirmation & Digital Tickets Email';
                $('#tkt-email-meta').textContent = `To: ${asn.email} · Subject: Your Lions Club Ticket Payment is Confirmed!`;
                $('#tkt-email-body').innerHTML = `
                    <div style="background:#0d3b8e;color:#fff;padding:18px 20px;border-radius:10px 10px 0 0;">
                        <strong style="font-size:16px;">Lions Club Event Registration System</strong>
                        <div style="font-size:12.5px;opacity:0.85;">Ticket Payment Confirmation</div>
                    </div>
                    <div style="padding:18px 20px;border:1px solid var(--border);border-top:0;border-radius:0 0 10px 10px;background:#fff;font-size:13.5px;line-height:1.6;">
                        <p>Dear <strong>${esc(asn.participantName)}</strong>,</p>
                        <p>Your ticket payment has been verified and confirmed! Your digital tickets represent the same official ticket entries as your physical tickets.</p>
                        <dl class="detail-list" style="margin:12px 0;">
                            <div class="detail-row"><dt>Assignment Ref</dt><dd><strong>${esc(asn.id)}</strong></dd></div>
                            <div class="detail-row"><dt>Ticket Range</dt><dd><strong>${esc(range)}</strong></dd></div>
                            <div class="detail-row"><dt>Total Tickets</dt><dd>${fmt(asn.quantity)} tickets</dd></div>
                            <div class="detail-row"><dt>Total Amount Paid</dt><dd><strong>${Store.formatCurrency(asn.totalAmount)}</strong></dd></div>
                        </dl>
                        <p>Access or download your digital tickets securely using your dedicated link (individual tickets are not embedded directly inside the email body):</p>
                        <p><a href="${esc(paymentPathFor(asn))}" target="_blank" style="color:var(--blue-700);font-weight:700;">${esc(link)}</a></p>
                        <p class="p-help">Please keep your digital tickets accessible until the event.</p>
                    </div>
                `;
            } else {
                $('#tkt-email-title').textContent = 'Ticket Assignment & Payment Link Email';
                $('#tkt-email-meta').textContent = `To: ${asn.email} · Subject: Your Lions Club Ticket Assignment & Payment Link`;
                $('#tkt-email-body').innerHTML = `
                    <div style="background:#0d3b8e;color:#fff;padding:18px 20px;border-radius:10px 10px 0 0;">
                        <strong style="font-size:16px;">Lions Club Event Registration System</strong>
                        <div style="font-size:12.5px;opacity:0.85;">Ticket Assignment &amp; Payment Instructions</div>
                    </div>
                    <div style="padding:18px 20px;border:1px solid var(--border);border-top:0;border-radius:0 0 10px 10px;background:#fff;font-size:13.5px;line-height:1.6;">
                        <p>Dear <strong>${esc(asn.participantName)}</strong>,</p>
                        <p>Tickets have been assigned to you. Please complete your payment and upload your proof of payment using the unique link below (no account or login required):</p>
                        <dl class="detail-list" style="margin:12px 0;">
                            <div class="detail-row"><dt>Assignment Ref</dt><dd><strong>${esc(asn.id)}</strong></dd></div>
                            <div class="detail-row"><dt>Assigned Ticket Range</dt><dd><strong>${esc(range)}</strong></dd></div>
                            <div class="detail-row"><dt>Total Tickets</dt><dd>${fmt(asn.quantity)} tickets</dd></div>
                            <div class="detail-row"><dt>Total Amount Due</dt><dd><strong>${Store.formatCurrency(asn.totalAmount)}</strong></dd></div>
                        </dl>
                        <p><a href="${esc(paymentPathFor(asn))}" target="_blank" style="display:inline-block;padding:10px 16px;background:#0d3b8e;color:#fff;border-radius:8px;text-decoration:none;font-weight:700;">Open Payment Page</a></p>
                        <p class="p-help" style="word-break:break-all;">Direct link: ${esc(link)}</p>
                    </div>
                `;
            }

            openDialog($('#ticket-email-preview-dialog'));
        };

        $('#btn-tkt-resend-email')?.addEventListener('click', async () => {
            const data = loadTicketsData();
            const asn = getScopedAssignment(data, activeEmailId);
            if (!asn?.endpoints?.resendEmail) return;
            const btn = $('#btn-tkt-resend-email');
            if (btn) btn.disabled = true;
            try {
                const { ok, payload } = await ticketApi(asn.endpoints.resendEmail, 'POST');
                if (payload.tickets) serverTickets = payload.tickets;
                closeDialog($('#ticket-email-preview-dialog'));
                render();
                Store.toast(payload.message || (ok ? 'Email resent.' : 'Failed to resend email.'), ok ? 'success' : 'danger');
            } catch {
                Store.toast('Network error while resending email.', 'danger');
            } finally {
                if (btn) btn.disabled = false;
            }
        });

        // ---- MODAL 9: Cancel Assignment Confirmation ----
        const openCancelModal = (id) => {
            const data = loadTicketsData();
            const asn = getScopedAssignment(data, id);
            if (!asn) return;
            activeCancelId = id;
            $('#cancel-asn-msg').innerHTML = `Are you sure you want to cancel assignment <strong>${esc(asn.id)}</strong> for <strong>${esc(asn.participantName)}</strong>? Ticket numbers <strong>${esc(Store.formatTicketRange(asn.startNumber, asn.endNumber))}</strong> (${fmt(asn.quantity)} tickets) will be released back to available inventory.`;
            openDialog($('#cancel-assignment-dialog'));
        };

        $('#btn-confirm-cancel-asn')?.addEventListener('click', async () => {
            const data = loadTicketsData();
            const asn = getScopedAssignment(data, activeCancelId);
            if (!asn?.endpoints?.cancel || asn.paymentStatus === 'Paid') return;
            const btn = $('#btn-confirm-cancel-asn');
            if (btn) btn.disabled = true;
            try {
                const { ok, payload } = await ticketApi(asn.endpoints.cancel, 'POST');
                if (!ok) {
                    Store.toast(firstTicketError(payload, 'Unable to cancel assignment.'), 'danger');
                    return;
                }
                if (payload.tickets) serverTickets = payload.tickets;
                closeDialog($('#cancel-assignment-dialog'));
                render();
                Store.toast(payload.message || `Assignment ${asn.id} cancelled.`, 'warning');
            } catch {
                Store.toast('Network error while cancelling assignment.', 'danger');
            } finally {
                if (btn) btn.disabled = false;
            }
        });

        render();
    };



    /* ======================================================================
       PAGE: SETTINGS (Admin Only)
       ====================================================================== */
    const initSettings = () => {
        // Paginate static Role & Module Access Matrix table
        const matrixTbody = $('#settings-matrix-tbody');
        if (matrixTbody) {
            const allRows = [...matrixTbody.querySelectorAll('tr')];
            const matrixPager = createPaginator('#settings-matrix-tbody', { pageSize: 5 });
            matrixPager.render(allRows, (slice) => {
                matrixTbody.innerHTML = '';
                slice.forEach((tr) => matrixTbody.appendChild(tr));
            });
        }
    };

    /* ======================================================================
       BOOTSTRAP
       ====================================================================== */
    bindDialogs();
    const page = document.body.dataset.page;

    if (page === 'login') {
        initLogin();
        return;
    }

    const session = window.__PORTAL_USER__ || Store.getSession() || Store.DEMO_ACCOUNTS.admin;
    const chrome = initShell(session);

    // Do not run Admin-only module controllers if blocked for Council
    if (document.documentElement.dataset.portalBlocked === 'true') {
        return;
    }

    const controllers = {
        dashboard: () => initDashboard(session),
        scanner: () => initScanner(session),
        participants: () => initParticipants(chrome),
        'participants-approved': () => initParticipants(chrome),
        'participants-verification': () => initParticipants(chrome),
        activities: () => initActivities(),
        'activity-attendance': () => initActivityAttendance(),
        clubs: () => initClubs(session),
        reports: () => initReports(),
        tickets: () => initTickets(session),
        settings: () => initSettings(),
    };

    if (controllers[page]) {
        controllers[page]();
    }
})();
