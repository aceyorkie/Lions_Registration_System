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
    const portalPath = (path) => `${document.body?.dataset?.portalPrefix || ''}${path}`;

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
        const roleLabel = session.role === 'admin'
            ? 'Admin · Full Access'
            : (session.role === 'scanner'
                ? `Scanner · ${session.assignedActivityName || 'Unassigned'}`
                : `Council · ${session.council || 'Limited'}`);
        const roleBadgeText = session.role === 'admin'
            ? 'Administrator'
            : (session.role === 'scanner' ? 'Scanner' : 'Council User');
        const roleBadgeClass = session.role === 'admin'
            ? 'p-badge--blue'
            : (session.role === 'scanner' ? 'p-badge--green' : 'p-badge--yellow');
        $$('[data-user-name]').forEach((el) => { el.textContent = session.name; });
        $$('[data-user-email]').forEach((el) => { el.textContent = session.email; });
        $$('[data-user-initials]').forEach((el) => { el.textContent = session.initials; });
        $$('[data-user-role-label]').forEach((el) => { el.textContent = roleLabel; });
        $$('[data-user-role-badge]').forEach((el) => {
            el.textContent = roleBadgeText;
            el.className = `p-badge ${roleBadgeClass}`;
        });

        // Mobile sidebar drawer
        $$('[data-sidebar-open]').forEach((btn) => btn.addEventListener('click', () => shell.classList.add('is-sidebar-open')));
        $$('[data-sidebar-close]').forEach((btn) => btn.addEventListener('click', () => shell.classList.remove('is-sidebar-open')));

        // Desktop collapsible sidebar with persistent state + tooltips
        const SIDEBAR_STORAGE_KEY = 'lions_portal_sidebar_collapsed';
        const collapseBtn = $('[data-sidebar-collapse-toggle]');
        const isSidebarCollapsed = () => document.documentElement.dataset.sidebarCollapsed === 'true' && window.innerWidth > 960;

        const tooltipEl = document.createElement('div');
        tooltipEl.className = 'sidebar-tooltip';
        tooltipEl.setAttribute('role', 'tooltip');
        document.body.appendChild(tooltipEl);

        const hideSidebarTooltip = () => {
            tooltipEl.classList.remove('is-visible');
        };

        const showSidebarTooltip = (target) => {
            if (!isSidebarCollapsed()) return;
            const text = target.dataset.sidebarTooltip;
            if (!text) return;
            tooltipEl.textContent = text;
            const rect = target.getBoundingClientRect();
            tooltipEl.style.left = `${rect.right + 12}px`;
            tooltipEl.style.top = `${rect.top + rect.height / 2 - tooltipEl.offsetHeight / 2}px`;
            tooltipEl.classList.add('is-visible');
        };

        const applySidebarCollapsed = (collapsed) => {
            if (collapsed) {
                document.documentElement.dataset.sidebarCollapsed = 'true';
            } else {
                delete document.documentElement.dataset.sidebarCollapsed;
            }
            if (collapseBtn) {
                collapseBtn.setAttribute('aria-expanded', String(!collapsed));
                const label = collapsed ? 'Expand sidebar' : 'Collapse sidebar';
                collapseBtn.setAttribute('aria-label', label);
                collapseBtn.setAttribute('title', label);
            }
            hideSidebarTooltip();
            try {
                localStorage.setItem(SIDEBAR_STORAGE_KEY, collapsed ? '1' : '0');
            } catch {}
        };

        // Sync initial button attributes with restored state
        if (collapseBtn) {
            const initialCollapsed = document.documentElement.dataset.sidebarCollapsed === 'true';
            collapseBtn.setAttribute('aria-expanded', String(!initialCollapsed));
            const initialLabel = initialCollapsed ? 'Expand sidebar' : 'Collapse sidebar';
            collapseBtn.setAttribute('aria-label', initialLabel);
            collapseBtn.setAttribute('title', initialLabel);

            collapseBtn.addEventListener('click', () => {
                applySidebarCollapsed(document.documentElement.dataset.sidebarCollapsed !== 'true');
            });
        }

        $$('[data-sidebar-tooltip]').forEach((item) => {
            item.addEventListener('mouseenter', () => showSidebarTooltip(item));
            item.addEventListener('mouseleave', hideSidebarTooltip);
            item.addEventListener('focus', () => showSidebarTooltip(item));
            item.addEventListener('blur', hideSidebarTooltip);
        });
        window.addEventListener('scroll', hideSidebarTooltip, true);
        window.addEventListener('resize', hideSidebarTooltip);

        // Expandable sidebar menu groups
        $$('[data-sidebar-group-toggle]').forEach((toggleBtn) => {
            toggleBtn.addEventListener('click', () => {
                const key = toggleBtn.dataset.sidebarGroupToggle;
                const group = $(`[data-sidebar-group="${key}"]`);
                const submenu = $(`[data-sidebar-submenu="${key}"]`);
                if (!group || !submenu) return;
                if (isSidebarCollapsed()) {
                    applySidebarCollapsed(false);
                    submenu.hidden = false;
                    group.classList.add('is-open');
                    toggleBtn.setAttribute('aria-expanded', 'true');
                    return;
                }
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
                index: portalPath('/notifications'),
                markAllRead: portalPath('/notifications/mark-all-read'),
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

        const hasNotificationBell = Boolean($('[data-popover-trigger="notifications"]'));

        const fetchNotifications = async () => {
            if (!hasNotificationBell || session.role === 'scanner') return;
            const url = notifState.endpoints?.index || portalPath('/notifications');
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

        if (hasNotificationBell && session.role !== 'scanner') {
            renderNotifications();

            $('[data-popover-trigger="notifications"]')?.addEventListener('click', () => {
                fetchNotifications();
            });

            document.addEventListener('visibilitychange', () => {
                if (!document.hidden) fetchNotifications();
            });
        }

        const markReadBtn = $('[data-notif-mark-read]');
        if (markReadBtn) {
            markReadBtn.addEventListener('click', async () => {
                const url = notifState.endpoints?.markAllRead || portalPath('/notifications/mark-all-read');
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
        const isActivityLocked = Boolean(serverPayload?.isActivityLocked);
        const assignedScope = serverPayload?.assignedScope || null;
        const assignedActivity = serverPayload?.assignedActivity || null;
        const state = {
            mainVenue: serverPayload?.mainVenue || {
                name: 'Main Venue Attendance',
                venue: 'Main Event Venue',
                schedule: 'Main Event Check-in',
                status: 'Active',
                expectedCount: 0,
                checkedInCount: 0,
            },
            activities: Array.isArray(serverPayload?.activities) ? serverPayload.activities : [],
            attendanceRecords: Array.isArray(serverPayload?.attendanceRecords) ? serverPayload.attendanceRecords : [],
            endpoints: serverPayload?.endpoints || {
                verify: portalPath('/scanner/verify'),
                checkIn: portalPath('/scanner/check-in'),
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

        let activeMode = serverPayload?.mode === 'main_venue' ? 'main_venue' : 'activity'; // 'main_venue' | 'activity'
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
                        <td><span class="p-table__primary">${esc(rec.activityName)}</span> <span class="p-badge ${rec.attendanceType === 'main_venue' ? 'p-badge--blue' : 'p-badge--muted'}" style="margin-left:6px;">${esc(rec.attendanceTypeLabel || (rec.attendanceType === 'main_venue' ? 'Main Venue' : 'Activity'))}</span></td>
                        <td>${esc(rec.venue || 'Venue TBA')}</td>
                        <td>${Store.statusBadge(rec.status || 'Checked In')}</td>
                        <td>${esc(rec.date)} · ${esc(rec.time)}</td>
                    </tr>
                `).join('')
                : '<tr><td colspan="4" class="p-table__empty">No attendance records recorded yet.</td></tr>';

            openDialog($('#scanner-detail-dialog'));
        };

        /* ---------- VIEW A: Attendance Mode, Activity Selector & History ---------- */
        const syncSelectedActivityPreview = () => {
            const actField = $('#chk-activity-field');
            const mainField = $('#chk-main-venue-field');
            const heading = $('#chk-selector-heading');

            $$('[data-scanner-mode]').forEach((tab) => {
                const isSelected = tab.dataset.scannerMode === activeMode;
                tab.classList.toggle('is-active', isSelected);
                tab.setAttribute('aria-selected', String(isSelected));
            });

            if (actField) actField.hidden = activeMode === 'main_venue';
            if (mainField) mainField.hidden = activeMode !== 'main_venue';

            if (activeMode === 'main_venue') {
                if (heading) heading.textContent = 'Main Venue General Check-in';
                if (venueReadonly) venueReadonly.value = state.mainVenue.venue || 'Main Event Venue';
                if (statusWrap) statusWrap.innerHTML = Store.statusBadge('Active');
                if (schedEl) schedEl.textContent = state.mainVenue.schedule || 'Main Event Check-in';
                return;
            }

            if (heading) heading.textContent = 'Select Activity & Venue for Check-in';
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
            const typeFilter = $('#chk-hist-type')?.value || '';
            const actId = $('#chk-hist-activity')?.value || '';
            const venue = $('#chk-hist-venue')?.value || '';
            const date = $('#chk-hist-date')?.value || '';

            const records = state.attendanceRecords.filter((r) => {
                if ((r.attendanceType || 'activity') !== activeMode) return false;
                if (q && !(r.participantName.toLowerCase().includes(q) || r.participantId.toLowerCase().includes(q) || r.id.toLowerCase().includes(q))) {
                    return false;
                }
                if (typeFilter && (r.attendanceType || 'activity') !== typeFilter) return false;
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
                            <td>
                                ${r.attendanceType === 'main_venue'
                                    ? '<span class="p-badge p-badge--blue">Main Venue</span>'
                                    : esc(r.activityName)}
                            </td>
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

        /* ---------- VIEW B: Active Scanner Context & Scoped Live Log ---------- */
        const renderActiveContext = () => {
            let scopedRecords = [];
            if (activeMode === 'main_venue') {
                $('#active-scan-activity').textContent = state.mainVenue.name || 'Main Venue Attendance';
                $('#active-scan-venue').textContent = state.mainVenue.venue || 'Main Event Venue';
                $('#active-scan-schedule').textContent = state.mainVenue.schedule || 'Main Event Check-in';
                $('#active-scan-status').innerHTML = '<span class="p-badge p-badge--blue">Main Venue</span>';
                $('#active-log-title').textContent = 'Checked-in Participants — Main Venue';
                scopedRecords = state.attendanceRecords.filter((r) => r.attendanceType === 'main_venue');
            } else {
                if (!selectedActivityId) return;
                const act = findActivity(selectedActivityId);
                if (!act) return;

                $('#active-scan-activity').textContent = act.name;
                $('#active-scan-venue').textContent = act.venue || 'Venue TBA';
                $('#active-scan-schedule').textContent = act.schedule || 'Schedule TBA';
                $('#active-scan-status').innerHTML = Store.statusBadge(act.status || 'Active');
                $('#active-log-title').textContent = `Checked-in Participants — ${act.name}`;
                scopedRecords = state.attendanceRecords.filter((r) => r.attendanceType !== 'main_venue' && String(r.activityId) === String(selectedActivityId));
            }

            const tbody = $('#scanner-log-tbody');
            if (!tbody) return;
            activeLogPager.render(scopedRecords, (slice) => {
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
                    : `<tr><td colspan="7" class="p-table__empty">${activeMode === 'main_venue' ? 'No participants checked in at the Main Venue yet.' : 'No participants checked in for this activity yet.'}</td></tr>`;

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
            if (activeMode === 'activity' && !selectedActivityId) {
                Store.toast('Please select an activity before scanning.', 'warning');
                return;
            }

            const { validFormat, code, isToken } = extractCandidateCode(rawValue);
            const tokenToSend = validFormat && isToken ? code : String(rawValue || '').trim();

            setBanner('idle', 'Verifying QR Code…', 'Checking participant eligibility with the server.');

            try {
                const body = {
                    attendance_type: activeMode,
                    qr_token: tokenToSend,
                };
                if (activeMode === 'activity') {
                    body.activity_id = Number(selectedActivityId);
                }
                const { payload } = await apiPost(state.endpoints.verify, body);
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
            if (!normalizedRaw || (activeMode === 'activity' && !selectedActivityId)) return false;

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

        const openMainVenueScanner = () => {
            if (isActivityLocked) return;
            activeMode = 'main_venue';
            selectedActivityId = null;
            if (overviewView) overviewView.hidden = true;
            if (activeView) activeView.hidden = false;
            activeLogPager.reset();
            clearVerification(false);
            renderActiveContext();
            window.scrollTo({ top: 0, behavior: 'smooth' });
            startCamera(activeDeviceId);
        };

        const openActivityScanner = (activityId) => {
            const targetId = isActivityLocked && assignedActivity ? assignedActivity.id : activityId;
            const act = findActivity(targetId);
            if (!act) {
                Store.toast('Please select an activity before opening the QR scanner.', 'warning');
                return;
            }
            activeMode = 'activity';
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
            if (isActivityLocked) return;
            stopCamera();
            clearVerification(false);
            if (activeView) activeView.hidden = true;
            if (overviewView) overviewView.hidden = false;
            renderOverview();
            window.scrollTo({ top: 0, behavior: 'smooth' });
        };

        /* ---------- Confirm Main Venue or Activity Check-in (Database-Backed) ---------- */
        const confirmActivityCheckin = async () => {
            if (!activeQrToken || (activeMode === 'activity' && !selectedActivityId) || isSubmittingCheckin) return;

            isSubmittingCheckin = true;
            const btnCheckIn = $('#btn-confirm-checkin');
            if (btnCheckIn) btnCheckIn.disabled = true;

            try {
                const body = {
                    attendance_type: activeMode,
                    qr_token: activeQrToken,
                };
                if (activeMode === 'activity') {
                    body.activity_id = Number(selectedActivityId);
                }
                const { ok, payload } = await apiPost(state.endpoints.checkIn, body);

                if (!ok) {
                    renderVerificationResult(payload, activeQrToken);
                    return;
                }

                const rec = payload.attendance;
                if (rec) {
                    state.attendanceRecords.unshift(rec);
                    if (activeMode === 'main_venue') {
                        state.mainVenue.checkedInCount = (state.mainVenue.checkedInCount || 0) + 1;
                    } else {
                        const act = findActivity(selectedActivityId);
                        if (act) {
                            act.checkedInCount = (act.checkedInCount || 0) + 1;
                        }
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
        $$('[data-scanner-mode]').forEach((tab) => {
            tab.addEventListener('click', () => {
                activeMode = tab.dataset.scannerMode === 'main_venue' ? 'main_venue' : 'activity';
                syncSelectedActivityPreview();
            });
        });

        actSelect?.addEventListener('change', () => syncSelectedActivityPreview());
        $('#btn-open-qr-scanner')?.addEventListener('click', () => {
            if (activeMode === 'main_venue') {
                openMainVenueScanner();
                return;
            }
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
            if (activeMode === 'activity' && !selectedActivityId) {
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
        const histFilterSelectors = ['#chk-hist-type', '#chk-hist-activity', '#chk-hist-venue', '#chk-hist-date'];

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

        if (isActivityLocked) {
            if (overviewView) overviewView.hidden = true;
            if (assignedScope === 'main_venue') {
                activeMode = 'main_venue';
                selectedActivityId = null;
                if (activeView) activeView.hidden = false;
                activeLogPager.reset();
                clearVerification(false);
                renderActiveContext();
            } else if (assignedActivity) {
                activeMode = 'activity';
                selectedActivityId = String(assignedActivity.id);
                if (activeView) activeView.hidden = false;
                activeLogPager.reset();
                clearVerification(false);
                renderActiveContext();
            } else if (activeView) {
                activeView.hidden = true;
            }
        } else {
            renderOverview();
        }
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

        const shirtSizesByCategory = serverPayload?.shirtSizesByCategory || {
            male: ['S', 'M', 'L', 'XL', '2XL', '3XL'],
            female: ['XS', 'S', 'M', 'L', 'XL', '2XL', '3XL'],
        };

        const populateEditShirtSizes = (category, selectedSize = '') => {
            const sizeSel = $('#edit-part-shirt-size');
            if (!sizeSel) return;
            const sizes = category && Array.isArray(shirtSizesByCategory[category]) ? shirtSizesByCategory[category] : [];
            if (!sizes.length) {
                sizeSel.innerHTML = '<option value="">Select fit first</option>';
                sizeSel.disabled = true;
                return;
            }
            sizeSel.disabled = false;
            sizeSel.innerHTML = `<option value="">Select size</option>${sizes.map((s) => `<option value="${esc(s)}">${esc(s)}</option>`).join('')}`;
            sizeSel.value = sizes.includes(selectedSize) ? selectedSize : '';
        };

        $('#edit-part-shirt-category')?.addEventListener('change', (e) => {
            populateEditShirtSizes(e.target.value, '');
        });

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
            const shirtFilter = $('#part-filter-shirt')?.value || '';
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
                    || (p.shirtDisplay || '').toLowerCase().includes(q)
                )) return false;
                if (act && !(Array.isArray(p.activityIds) ? p.activityIds.map(String).includes(String(act)) : String(p.activityId) === String(act))) return false;
                if (club && p.clubId !== club) return false;
                if (emailStatus && (p.emailConfirmation?.status || 'Pending') !== emailStatus) return false;
                if (shirtFilter) {
                    if (shirtFilter === 'male' || shirtFilter === 'female') {
                        if (p.shirtCategory !== shirtFilter) return false;
                    } else if (p.shirtSize !== shirtFilter) {
                        return false;
                    }
                }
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
                                <td style="white-space:nowrap;">${p.shirtSize ? `<span class="p-badge p-badge--blue">${esc(p.shirtDisplay || p.shirtSize)}</span>` : '—'}</td>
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
                        : '<tr><td colspan="8" class="p-table__empty">No approved participants match the current filters.</td></tr>';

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
                            const submittedAt = p.payment?.submittedAt || p.registeredAt;
                            return `
                                <tr>
                                    <td><span class="p-table__id">${esc(p.id)}</span></td>
                                    <td><span class="p-table__primary">${esc(p.fullName)}</span></td>
                                    <td><span class="p-table__sub" style="margin-top:0; font-size:13px;">${esc(p.email)}</span></td>
                                    <td>${esc(p.activityName || actMap[p.activityId] || p.activityId)}</td>
                                    <td>${esc(p.clubName || clubMap[p.clubId] || p.clubId)}</td>
                                    <td style="white-space:nowrap;">${p.shirtSize ? `<span class="p-badge p-badge--blue">${esc(p.shirtDisplay || p.shirtSize)}</span>` : '—'}</td>
                                    <td style="white-space:nowrap;">${esc(submittedAt)}</td>
                                    <td>${Store.statusBadge(p.paymentStatus)}</td>
                                    <td>
                                        <div class="p-table__actions">
                                            <button type="button" class="p-btn p-btn--ghost p-btn--sm" data-review-participant="${esc(p.id)}">Review</button>
                                        </div>
                                    </td>
                                </tr>
                            `;
                        }).join('')
                        : '<tr><td colspan="9" class="p-table__empty">No pending payments awaiting verification.</td></tr>';

                    $$('[data-review-participant]', verificationTbody).forEach((btn) => btn.addEventListener('click', () => openReview(btn.dataset.reviewParticipant)));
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
                ${p.mobileNumber ? `<div class="detail-row"><dt>Mobile Number</dt><dd>${esc(p.mobileNumber)}</dd></div>` : ''}
                ${p.region ? `<div class="detail-row"><dt>Region</dt><dd>${esc(p.region)}</dd></div>` : ''}
                ${p.province ? `<div class="detail-row"><dt>Province</dt><dd>${esc(p.province)}</dd></div>` : ''}
                ${p.city ? `<div class="detail-row"><dt>City / Municipality</dt><dd>${esc(p.city)}</dd></div>` : ''}
                ${p.barangay ? `<div class="detail-row"><dt>Barangay</dt><dd>${esc(p.barangay)}</dd></div>` : ''}
                ${!p.region ? `<div class="detail-row"><dt>Address</dt><dd>${esc(p.address)}</dd></div>` : ''}
                <div class="detail-row"><dt>Activity</dt><dd>${esc(p.activityName || actMap[p.activityId] || p.activityId)}</dd></div>
                <div class="detail-row"><dt>Club</dt><dd>${esc(p.clubName || clubMap[p.clubId] || p.clubId)}</dd></div>
                <div class="detail-row"><dt>Shirt Size</dt><dd>${esc(p.shirtDisplay || 'Not specified')}</dd></div>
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
                                ${p.shirtSize ? `<div class="detail-row"><dt>Shirt Size</dt><dd>${esc(p.shirtDisplay || p.shirtSize)}</dd></div>` : ''}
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
            if (form.elements.mobileNumber) form.elements.mobileNumber.value = p.mobileNumber || '';
            form.elements.email.value = p.email;
            form.elements.address.value = p.address;
            form.elements.activityId.value = p.activityId;
            form.elements.clubId.value = p.clubId;
            if (form.elements.shirtCategory) {
                form.elements.shirtCategory.value = p.shirtCategory || '';
                populateEditShirtSizes(p.shirtCategory || '', p.shirtSize || '');
            }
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
                const payloadBody = {
                    full_name: form.elements.fullName.value.trim(),
                    mobile_number: form.elements.mobileNumber ? form.elements.mobileNumber.value.trim() : '',
                    email: form.elements.email.value.trim(),
                    address: form.elements.address.value.trim(),
                    activity: form.elements.activityId.value,
                    club: form.elements.clubId.value,
                };
                if (form.elements.shirtCategory) {
                    payloadBody.shirt_category = form.elements.shirtCategory.value || null;
                    payloadBody.shirt_size = form.elements.shirtSize ? (form.elements.shirtSize.value || null) : null;
                }
                const { ok, payload } = await apiRequest(p.endpoints.update, 'PUT', payloadBody);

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
        const partAdvSelectors = ['#part-filter-activity', '#part-filter-club', '#part-filter-status', '#part-filter-email', '#part-filter-shirt', '#part-filter-date'];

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
            if ($('#part-filter-shirt')) $('#part-filter-shirt').value = '';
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
                p.id, p.fullName, p.mobileNumber || '', p.email, p.region || '', p.province || '', p.city || '', p.barangay || '', p.address, p.activityName || actMap[p.activityId] || p.activityId, p.clubName || clubMap[p.clubId] || p.clubId, p.shirtCategoryLabel || '', p.shirtSize || '', p.paymentStatus, p.qr?.status || 'Not Generated', p.qr?.token || '', p.emailConfirmation?.status || 'Pending', p.registeredAt,
            ]);
            Store.downloadCsv('lions-participants.csv', ['Registration ID', 'Full Name', 'Mobile Number', 'Email', 'Region', 'Province', 'City / Municipality', 'Barangay', 'Address', 'Selected Activity', 'Club', 'Shirt Fit', 'Shirt Size', 'Payment Status', 'QR Status', 'QR Token', 'Email Status', 'Registration Date'], rows);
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
                storeUrl: serverPayload.storeUrl || portalPath('/activities'),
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

            const attendanceUrl = item.endpoints?.attendance || portalPath(`/activities/${encodeURIComponent(item.id)}/attendance`);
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
            const url = existing?.endpoints?.update || state?.storeUrl || portalPath('/activities');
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
                canCreate: Boolean(serverPayload.canCreate),
                storeUrl: serverPayload.storeUrl || null,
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
                const councilSel = form.elements.council;
                if (item.council && ![...councilSel.options].some((o) => o.value === item.council)) {
                    const opt = document.createElement('option');
                    opt.value = item.council;
                    opt.textContent = item.council;
                    councilSel.appendChild(opt);
                }
                councilSel.value = item.council || '';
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
            if (!state?.canCreate) return;
            const form = $('#club-form');
            form.reset();
            form.elements.id.value = '';
            $('#club-dialog-title').textContent = 'Add New Club';
            openDialog($('#club-form-dialog'));
        });

        $('#club-form')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const form = e.target;
            const id = form.elements.id.value;
            const existing = id ? findClub(id) : null;
            if (!existing && (!state?.canCreate || !state?.storeUrl)) {
                Store.toast('Only Admin accounts can add new clubs.', 'danger');
                return;
            }
            const url = existing?.endpoints?.update || state?.storeUrl;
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
                refreshUrl: portalPath('/reports'),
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
                if (act && !(Array.isArray(p.activityIds) ? p.activityIds.map(String).includes(String(act)) : String(p.activityId) === String(act))) return false;
                if (club && String(p.clubId) !== club) return false;
                return true;
            });
        };

        const getFilteredAllocations = (data) => {
            const from = $('#rep-date-from').value;
            const to = $('#rep-date-to').value;
            const all = data.tickets?.councilRanges || [];

            return all.filter((t) => {
                if (from && t.allocatedAt && t.allocatedAt < from) return false;
                if (to && t.allocatedAt && t.allocatedAt > to) return false;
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
                            const list = participants.filter((p) => (Array.isArray(p.activityIds) ? p.activityIds.map(String).includes(String(a.id)) : String(p.activityId) === String(a.id)));
                            const app = list.filter((p) => p.paymentStatus === 'Approved').length;
                            const pen = list.filter((p) => p.paymentStatus === 'Pending').length;
                            return `<tr><td><span class="p-table__primary">${esc(a.name)}</span></td><td>${Store.statusBadge(a.status)}</td><td class="p-table__num">${list.length}</td><td class="p-table__num">${app}</td><td class="p-table__num">${pen}</td><td>${Math.round((list.length / total) * 100)}%</td></tr>`;
                        }).join('')
                        : '<tr><td colspan="6" class="p-table__empty">No activity data available.</td></tr>';
                });
            } else if (activeTab === 'club') {
                head.innerHTML = '<tr><th>Club</th><th>Council Member</th><th>Participants</th><th>Approved</th><th>Pending</th></tr>';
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
                head.innerHTML = '<tr><th>Allocation ID</th><th>Council Member</th><th>Ticket Range</th><th>Qty</th><th>Total Amount</th><th>Payment Deadline</th><th>Payment Status</th></tr>';
                reportsPager.render(assignments, (slice) => {
                    body.innerHTML = slice.length
                        ? slice.map((t) => `
                            <tr>
                                <td><span class="p-table__id">${esc(t.id)}</span></td>
                                <td><span class="p-table__primary">${esc(t.council)}</span>${t.councilEmail ? `<span class="p-table__sub">${esc(t.councilEmail)}</span>` : ''}</td>
                                <td><span class="p-table__id">${esc(Store.formatTicketRange(t.startNumber, t.endNumber))}</span></td>
                                <td class="p-table__num">${fmt(t.quantity)}</td>
                                <td class="p-table__num">${Store.formatCurrency(t.totalAmount)}</td>
                                <td>${esc(t.paymentDeadline || '—')}</td>
                                <td>${Store.statusBadge(t.paymentStatus)}</td>
                            </tr>
                        `).join('')
                        : '<tr><td colspan="7" class="p-table__empty">No ticket allocation records available.</td></tr>';
                });
            }
        };

        const render = () => {
            const data = getReportData();
            const list = getFilteredParticipants(data);
            const filteredAllocations = getFilteredAllocations(data);
            const approved = list.filter((p) => p.paymentStatus === 'Approved');
            const pending = list.filter((p) => p.paymentStatus === 'Pending');
            const rejected = list.filter((p) => p.paymentStatus === 'Rejected');
            const collected = approved.reduce((s, p) => s + Number(p.payment?.amount || 0), 0);
            const totalPool = Number(data.tickets?.totalPool || 30000);
            const ticketsDist = filteredAllocations
                .filter((a) => a.paymentStatus === 'Paid')
                .reduce((s, a) => s + Number(a.quantity || 0), 0);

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
            const ticketPct = totalPool ? Math.round((ticketsDist / totalPool) * 100) : 0;
            setRepMeta('rep_total_meta', `${data.clubs.length} clubs`);
            setRepMeta('rep_approved_meta', `${approvalPct}% confirmed`);
            setRepMeta('rep_pending_meta', pending.length ? 'Awaiting review' : 'All clear');
            setRepMeta('rep_tickets_meta', `${ticketPct}% of pool`);

            // Activity Bar
            Charts.renderBarChart($('#rep-activity-bar'), data.activities.map((a) => ({
                label: a.name,
                value: list.filter((p) => (Array.isArray(p.activityIds) ? p.activityIds.map(String).includes(String(a.id)) : String(p.activityId) === String(a.id))).length,
            })), { suffix: ' reg.', ariaLabel: 'Activity participation bar chart' });

            // Club Horizontal Bars
            Charts.renderHorizontalBars($('#rep-club-bars'), data.clubs.map((c) => ({
                label: c.name,
                value: list.filter((p) => String(p.clubId) === String(c.id)).length,
            })), 'alternate');

            renderTable(data, list, filteredAllocations);
        };

        const refreshReports = async () => {
            const url = state?.refreshUrl || portalPath('/reports');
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

        const updateRepFilterCount = () => {
            const count = ['#rep-date-from', '#rep-date-to', '#rep-activity', '#rep-club']
                .filter((sel) => Boolean($(sel)?.value))
                .length;
            const badge = $('#rep-filter-count');
            if (badge) {
                badge.textContent = String(count);
                badge.hidden = count === 0;
            }
        };

        const repToggleBtn = $('#btn-rep-toggle-filters');
        const repFieldsPanel = $('#rep-filters-fields');
        if (repToggleBtn && repFieldsPanel) {
            repToggleBtn.addEventListener('click', () => {
                const isOpen = repFieldsPanel.classList.toggle('is-open');
                repToggleBtn.classList.toggle('is-open', isOpen);
                repToggleBtn.setAttribute('aria-expanded', String(isOpen));
            });
        }

        document.querySelector('[data-rep-print-proxy]')?.addEventListener('click', () => {
            $('#btn-print-report')?.click();
        });
        document.querySelector('[data-rep-export-proxy]')?.addEventListener('click', () => {
            $('#btn-export-report')?.click();
        });

        ['#rep-date-from', '#rep-date-to', '#rep-activity', '#rep-club'].forEach((sel) => {
            $(sel)?.addEventListener('change', () => {
                updateRepFilterCount();
                reportsPager.reset();
                render();
            });
        });

        $('#rep-reset')?.addEventListener('click', () => {
            $('#rep-date-from').value = '';
            $('#rep-date-to').value = '';
            $('#rep-activity').value = '';
            $('#rep-club').value = '';
            updateRepFilterCount();
            reportsPager.reset();
            render();
        });

        updateRepFilterCount();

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

        let activeTab = 'councils';
        let activeProofAllocationId = null;

        const councilsPager = createPaginator('#tickets-councils-tbody', { pageSize: 8 });
        const paymentsPager = createPaginator('#tickets-payments-tbody', { pageSize: 8 });
        const historyPager = createPaginator('#tickets-history-tbody', { pageSize: 10 });

        const SECTION_META = {
            councils: {
                title: 'Council Allocations',
                sub: 'Allocate ticket ranges to Council Members and track payment status',
            },
            payments: {
                title: 'Payment Verification',
                sub: 'Review submitted Council Member payment proofs and approve or reject payments',
            },
            history: {
                title: 'Ticket History',
                sub: 'Complete audit log of ticket allocations and payment decisions',
            },
        };

        const syncSectionHeader = () => {
            const meta = SECTION_META[activeTab] || SECTION_META.councils;
            const titleEl = $('#tkt-workspace-title');
            const subEl = $('#tkt-workspace-sub');
            if (titleEl) titleEl.textContent = meta.title;
            if (subEl) subEl.textContent = meta.sub;
            const selectEl = $('#ticket-section-select');
            if (selectEl && selectEl.value !== activeTab) selectEl.value = activeTab;
        };

        const updateFilterCount = () => {
            const count = [$('#tkt-filter-payment')?.value, $('#tkt-filter-date')?.value].filter(Boolean).length;
            const badge = $('#tkt-filter-count');
            if (badge) {
                badge.textContent = String(count);
                badge.hidden = count === 0;
            }
        };

        const setKpi = (key, value) => {
            const el = $(`[data-kpi="${key}"]`);
            if (el) el.textContent = value;
        };

        const renderReceiptCanvas = (title, amount, method, ref, dateStr, fileName) => {
            const canvas = document.createElement('canvas');
            canvas.width = 700;
            canvas.height = 420;
            const ctx = canvas.getContext('2d');
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, 700, 420);
            ctx.fillStyle = '#00338d';
            ctx.fillRect(0, 0, 700, 88);
            ctx.fillStyle = '#ffc72c';
            ctx.fillRect(0, 84, 700, 5);
            ctx.fillStyle = '#ffffff';
            ctx.font = 'bold 22px sans-serif';
            ctx.fillText('LIONS CLUB — TICKET PAYMENT RECEIPT', 36, 48);
            ctx.font = '13px sans-serif';
            ctx.fillStyle = '#c7d8f6';
            ctx.fillText(`Uploaded File: ${fileName || 'receipt.png'}`, 36, 70);
            ctx.fillStyle = '#0f1b3d';
            ctx.font = 'bold 30px sans-serif';
            ctx.fillText(Store.formatCurrency(amount || 0), 36, 152);
            ctx.font = '15px sans-serif';
            ctx.fillStyle = '#3d4866';
            ctx.fillText(`Council Member: ${title}`, 36, 200);
            ctx.fillText(`Payment Method: ${method || 'Bank Transfer'}`, 36, 232);
            ctx.fillText(`Reference No.: ${ref || 'N/A'}`, 36, 264);
            ctx.fillText(`Submitted At: ${dateStr || '—'}`, 36, 296);
            return canvas.toDataURL('image/png');
        };

        const openProofModal = (alloc) => {
            if (!alloc || !alloc.paymentProof) return;
            activeProofAllocationId = alloc.id;
            const proof = alloc.paymentProof;
            $('#tkt-proof-title').textContent = `Payment Proof · ${alloc.id}`;
            $('#tkt-proof-sub').textContent = `${alloc.council} · ${Store.formatTicketRange(alloc.startNumber, alloc.endNumber)} (${Store.formatCurrency(alloc.totalAmount)})`;
            $('#tkt-proof-meta').textContent = `${proof.method || 'Bank Transfer'} · Ref ${proof.reference || alloc.id} · Submitted ${proof.submittedAt || '—'}`;
            const img = $('#tkt-proof-img');
            if (img) {
                img.src = proof.imageUrl && !proof.isPdf
                    ? proof.imageUrl
                    : renderReceiptCanvas(alloc.council, alloc.totalAmount, proof.method, proof.reference, proof.submittedAt, proof.fileName);
            }
            const canDecide = isAdmin && alloc.paymentStatus !== 'Paid';
            const approveBtn = $('#btn-proof-approve');
            const rejectBtn = $('#btn-proof-reject');
            if (approveBtn) approveBtn.hidden = !canDecide;
            if (rejectBtn) rejectBtn.hidden = !canDecide;
            openDialog($('#ticket-proof-dialog'));
        };

        const approveAllocation = async (alloc, btn = null) => {
            if (!alloc?.endpoints?.approve) return;
            if (btn) btn.disabled = true;
            try {
                const { ok, payload } = await ticketApi(alloc.endpoints.approve, 'POST');
                if (!ok) {
                    Store.toast(firstTicketError(payload, 'Unable to approve payment.'), 'danger');
                    return;
                }
                if (payload.tickets) serverTickets = payload.tickets;
                closeDialog($('#ticket-proof-dialog'));
                render();
                Store.toast(payload.message || 'Payment approved.', 'success');
            } catch {
                Store.toast('Network error while approving payment.', 'danger');
            } finally {
                if (btn) btn.disabled = false;
            }
        };

        const openRejectModal = (alloc) => {
            if (!alloc) return;
            const form = $('#reject-payment-form');
            if (!form) return;
            form.reset();
            form.elements.id.value = alloc.id;
            closeDialog($('#ticket-proof-dialog'));
            openDialog($('#reject-payment-dialog'));
        };

        const render = () => {
            const data = loadTicketsData();
            const allAllocations = data.tickets.councilRanges || [];
            const totalPool = Number(data.tickets.totalPool || 30000);

            if (!isAdmin) {
                const totalTickets = allAllocations.reduce((sum, r) => sum + Number(r.quantity || (r.endNumber - r.startNumber + 1)), 0);
                const totalDue = allAllocations.reduce((sum, r) => sum + Number(r.totalAmount || 0), 0);
                const rangeText = allAllocations.length
                    ? allAllocations.map((r) => Store.formatTicketRange(r.startNumber, r.endNumber)).join(', ')
                    : 'Not yet allocated';

                const allPaid = allAllocations.length > 0 && allAllocations.every((r) => r.paymentStatus === 'Paid');
                const anySubmitted = allAllocations.some((r) => r.paymentStatus === 'Payment Submitted');
                const anyRejected = allAllocations.some((r) => r.paymentStatus === 'Rejected');
                const overallStatus = !allAllocations.length
                    ? 'No Allocation'
                    : (allPaid ? 'Paid' : (anySubmitted ? 'Pending Review' : (anyRejected ? 'Rejected' : 'Unpaid')));

                const nextDeadline = allAllocations
                    .filter((r) => r.paymentStatus !== 'Paid' && r.paymentDeadline)
                    .map((r) => r.paymentDeadline)
                    .sort()[0] || null;

                setKpi('ccl_tkt_total', fmt(totalTickets));
                setKpi('ccl_tkt_range', rangeText);
                setKpi('ccl_tkt_amount', Store.formatCurrency(totalDue));
                setKpi('ccl_tkt_status', overallStatus);

                const deadlineMeta = $('[data-kpi-meta="ccl_tkt_deadline_meta"]');
                if (deadlineMeta) {
                    deadlineMeta.textContent = allPaid
                        ? 'All allocations verified'
                        : (nextDeadline ? `Due by ${nextDeadline}` : 'No deadline set');
                }

                const cclDashTbody = $('#council-allocations-tbody');
                if (cclDashTbody) {
                    cclDashTbody.innerHTML = allAllocations.length
                        ? allAllocations.map((r) => {
                            const qty = Number(r.quantity || (r.endNumber - r.startNumber + 1));
                            const amt = Number(r.totalAmount || (qty * (r.pricePerTicket || 100)));
                            const payStatus = r.paymentStatus || 'Unpaid';
                            let actionCell = '<span class="p-help">—</span>';
                            if (payStatus === 'Paid') {
                                actionCell = '<span class="p-badge p-badge--green">Payment Verified</span>';
                            } else if (payStatus === 'Payment Submitted') {
                                actionCell = '<span class="p-badge p-badge--blue">Awaiting Admin Verification</span>';
                            } else if (r.paymentUrl) {
                                const btnLabel = payStatus === 'Rejected' ? 'Re-submit Payment Proof' : 'Submit Payment Proof';
                                actionCell = `<a href="${esc(r.paymentUrl)}" target="_blank" class="p-btn p-btn--primary p-btn--sm">${btnLabel}</a>`;
                            }
                            return `
                                <tr>
                                    <td><span class="p-table__id">${esc(r.id)}</span></td>
                                    <td><span class="p-table__id">${esc(Store.formatTicketRange(r.startNumber, r.endNumber))}</span></td>
                                    <td class="p-table__num">${fmt(qty)}</td>
                                    <td class="p-table__num">${Store.formatCurrency(amt)}</td>
                                    <td>${esc(r.allocatedAt || '—')}</td>
                                    <td>${r.paymentDeadline ? `<span class="p-table__id">${esc(r.paymentDeadline)}</span>` : '<span class="p-help">Not set</span>'}</td>
                                    <td>
                                        ${Store.statusBadge(payStatus)}
                                        ${r.rejectionReason && payStatus === 'Rejected' ? `<div class="p-table__sub" style="color:var(--red);">${esc(r.rejectionReason)}</div>` : ''}
                                    </td>
                                    <td>${actionCell}</td>
                                </tr>
                            `;
                        }).join('')
                        : '<tr><td colspan="8" class="p-table__empty">No ticket allocations have been assigned to your account yet.</td></tr>';
                }

                const cclHistTbody = $('#council-payment-history-tbody');
                if (cclHistTbody) {
                    const history = data.tickets.history || [];
                    cclHistTbody.innerHTML = history.length
                        ? history.slice(0, 50).map((h) => `
                            <tr>
                                <td><span class="p-table__id">${esc(h.time || '—')}</span></td>
                                <td><span class="p-table__primary">${esc(h.action || '—')}</span></td>
                                <td>${esc(h.target || '—')}</td>
                                <td class="p-table__num">${fmt(h.quantity || 0)}</td>
                                <td><span class="p-help">${esc(h.notes || '—')}</span></td>
                            </tr>
                        `).join('')
                        : '<tr><td colspan="5" class="p-table__empty">No payment or allocation history recorded yet.</td></tr>';
                }
                return;
            }

            // Admin KPI calculations directly from TicketAllocation records
            const allocatedQty = allAllocations.reduce((s, r) => s + Number(r.quantity || (r.endNumber - r.startNumber + 1)), 0);
            const paidQty = allAllocations
                .filter((r) => r.paymentStatus === 'Paid')
                .reduce((s, r) => s + Number(r.quantity || (r.endNumber - r.startNumber + 1)), 0);
            const unpaidQty = Math.max(0, allocatedQty - paidQty);
            const availableQty = typeof data.tickets.remainingTickets === 'number'
                ? Math.max(0, data.tickets.remainingTickets)
                : Math.max(0, totalPool - allocatedQty);

            setKpi('adm_tkt_total', fmt(totalPool));
            setKpi('adm_tkt_available', fmt(availableQty));
            setKpi('adm_tkt_allocated', fmt(allocatedQty));
            setKpi('adm_tkt_unpaid', fmt(unpaidQty));
            setKpi('adm_tkt_paid', fmt(paidQty));

            const q = ($('#tkt-search')?.value || '').trim().toLowerCase();
            const payFilter = $('#tkt-filter-payment')?.value || '';
            const dateFilter = $('#tkt-filter-date')?.value || '';

            const filterAllocation = (r) => {
                if (q) {
                    const range = Store.formatTicketRange(r.startNumber, r.endNumber).toLowerCase();
                    const hay = `${r.id} ${r.council} ${r.councilEmail || ''} ${range}`.toLowerCase();
                    if (!hay.includes(q)) return false;
                }
                if (payFilter && (r.paymentStatus || 'Unpaid') !== payFilter) return false;
                if (dateFilter && r.allocatedAt !== dateFilter) return false;
                return true;
            };

            const filteredAllocations = allAllocations.filter(filterAllocation);

            // Toggle panels
            $('#ticket-panel-councils').hidden = activeTab !== 'councils';
            $('#ticket-panel-payments').hidden = activeTab !== 'payments';
            $('#ticket-panel-history').hidden = activeTab !== 'history';
            syncSectionHeader();

            if (activeTab === 'councils') {
                const tbody = $('#tickets-councils-tbody');
                councilsPager.render(filteredAllocations, (slice) => {
                    tbody.innerHTML = slice.length
                        ? slice.map((r) => {
                            const qty = Number(r.quantity || (r.endNumber - r.startNumber + 1));
                            const amt = Number(r.totalAmount || (qty * (r.pricePerTicket || 100)));
                            const payStatus = r.paymentStatus || 'Unpaid';
                            const actions = [];
                            if (r.paymentProof) {
                                actions.push(`<button type="button" class="p-btn p-btn--ghost p-btn--sm" data-view-alloc-proof="${esc(r.id)}">View Proof</button>`);
                            }
                            if (payStatus !== 'Paid') {
                                actions.push(`<button type="button" class="p-btn p-btn--success p-btn--sm" data-approve-alloc="${esc(r.id)}">Approve</button>`);
                                if (r.paymentProof || payStatus === 'Payment Submitted') {
                                    actions.push(`<button type="button" class="p-btn p-btn--danger-soft p-btn--sm" data-reject-alloc="${esc(r.id)}">Reject</button>`);
                                }
                            }
                            return `
                                <tr>
                                    <td><span class="p-table__id">${esc(r.id)}</span></td>
                                    <td>
                                        <span class="p-table__primary">${esc(r.council)}</span>
                                        ${r.councilEmail ? `<span class="p-table__sub">${esc(r.councilEmail)}</span>` : ''}
                                    </td>
                                    <td><span class="p-table__id">${esc(Store.formatTicketRange(r.startNumber, r.endNumber))}</span></td>
                                    <td class="p-table__num">${fmt(qty)}</td>
                                    <td class="p-table__num">${Store.formatCurrency(amt)}</td>
                                    <td>${r.paymentDeadline ? `<span class="p-table__id">${esc(r.paymentDeadline)}</span>` : '<span class="p-help">Not set</span>'}</td>
                                    <td>${Store.statusBadge(payStatus)}</td>
                                    <td>
                                        <div style="display:flex; gap:6px; flex-wrap:wrap;">
                                            ${actions.length ? actions.join('') : '<span class="p-help">Verified</span>'}
                                        </div>
                                    </td>
                                    <td>${esc(r.allocatedAt || '—')}</td>
                                </tr>
                            `;
                        }).join('')
                        : '<tr><td colspan="9" class="p-table__empty">No Council Member ticket allocations found.</td></tr>';

                    $$('[data-view-alloc-proof]').forEach((btn) => btn.addEventListener('click', () => {
                        const row = allAllocations.find((x) => x.id === btn.dataset.viewAllocProof);
                        if (row) openProofModal(row);
                    }));
                    $$('[data-approve-alloc]').forEach((btn) => btn.addEventListener('click', () => {
                        const row = allAllocations.find((x) => x.id === btn.dataset.approveAlloc);
                        if (row) approveAllocation(row, btn);
                    }));
                    $$('[data-reject-alloc]').forEach((btn) => btn.addEventListener('click', () => {
                        const row = allAllocations.find((x) => x.id === btn.dataset.rejectAlloc);
                        if (row) openRejectModal(row);
                    }));
                });
            } else if (activeTab === 'payments') {
                const pendingRows = filteredAllocations.filter((r) => r.paymentStatus === 'Payment Submitted' || r.paymentStatus === 'Rejected' || Boolean(r.paymentProof));
                const tbody = $('#tickets-payments-tbody');
                paymentsPager.render(pendingRows, (slice) => {
                    tbody.innerHTML = slice.length
                        ? slice.map((r) => {
                            const qty = Number(r.quantity || (r.endNumber - r.startNumber + 1));
                            const amt = Number(r.totalAmount || (qty * (r.pricePerTicket || 100)));
                            const payStatus = r.paymentStatus || 'Unpaid';
                            return `
                                <tr>
                                    <td>
                                        <span class="p-table__primary">${esc(r.council)}</span>
                                        ${r.councilEmail ? `<span class="p-table__sub">${esc(r.councilEmail)}</span>` : ''}
                                    </td>
                                    <td><span class="p-table__id">${esc(r.id)}</span></td>
                                    <td><span class="p-table__id">${esc(Store.formatTicketRange(r.startNumber, r.endNumber))}</span></td>
                                    <td class="p-table__num">${fmt(qty)}</td>
                                    <td class="p-table__num">${Store.formatCurrency(amt)}</td>
                                    <td>${esc(r.paymentProof?.submittedAt || '—')}</td>
                                    <td>${Store.statusBadge(payStatus)}</td>
                                    <td>
                                        <div style="display:flex; gap:6px; flex-wrap:wrap;">
                                            ${r.paymentProof ? `<button type="button" class="p-btn p-btn--ghost p-btn--sm" data-view-alloc-proof="${esc(r.id)}">View Proof</button>` : ''}
                                            ${payStatus !== 'Paid' ? `<button type="button" class="p-btn p-btn--success p-btn--sm" data-approve-alloc="${esc(r.id)}">Approve</button>` : ''}
                                            ${payStatus !== 'Paid' ? `<button type="button" class="p-btn p-btn--danger-soft p-btn--sm" data-reject-alloc="${esc(r.id)}">Reject</button>` : ''}
                                        </div>
                                    </td>
                                </tr>
                            `;
                        }).join('')
                        : '<tr><td colspan="8" class="p-table__empty">No Council Member payment proofs awaiting verification.</td></tr>';

                    $$('[data-view-alloc-proof]').forEach((btn) => btn.addEventListener('click', () => {
                        const row = allAllocations.find((x) => x.id === btn.dataset.viewAllocProof);
                        if (row) openProofModal(row);
                    }));
                    $$('[data-approve-alloc]').forEach((btn) => btn.addEventListener('click', () => {
                        const row = allAllocations.find((x) => x.id === btn.dataset.approveAlloc);
                        if (row) approveAllocation(row, btn);
                    }));
                    $$('[data-reject-alloc]').forEach((btn) => btn.addEventListener('click', () => {
                        const row = allAllocations.find((x) => x.id === btn.dataset.rejectAlloc);
                        if (row) openRejectModal(row);
                    }));
                });
            } else {
                const hist = (data.tickets.history || []).filter((h) => {
                    if (!q) return true;
                    return `${h.action} ${h.target} ${h.by} ${h.notes}`.toLowerCase().includes(q);
                });
                const tbody = $('#tickets-history-tbody');
                historyPager.render(hist, (slice) => {
                    tbody.innerHTML = slice.length
                        ? slice.map((h) => `
                            <tr>
                                <td><span class="p-table__id">${esc(h.time || '—')}</span></td>
                                <td><span class="p-table__primary">${esc(h.action || '—')}</span></td>
                                <td>${esc(h.target || '—')}</td>
                                <td class="p-table__num">${fmt(h.quantity || 0)}</td>
                                <td>${esc(h.by || '—')}</td>
                                <td><span class="p-help">${esc(h.notes || '—')}</span></td>
                            </tr>
                        `).join('')
                        : '<tr><td colspan="6" class="p-table__empty">No ticket activity recorded yet.</td></tr>';
                });
            }
        };

        // Section switcher & filters
        $('#ticket-section-select')?.addEventListener('change', (e) => {
            activeTab = e.target.value;
            councilsPager.reset();
            paymentsPager.reset();
            historyPager.reset();
            render();
        });

        $('#btn-tkt-toggle-filters')?.addEventListener('click', (e) => {
            const panel = $('#tkt-advanced-filters');
            if (!panel) return;
            const open = panel.hidden;
            panel.hidden = !open;
            e.currentTarget.setAttribute('aria-expanded', String(open));
        });

        $('#tkt-reset-filters')?.addEventListener('click', () => {
            if ($('#tkt-search')) $('#tkt-search').value = '';
            if ($('#tkt-filter-payment')) $('#tkt-filter-payment').value = '';
            if ($('#tkt-filter-date')) $('#tkt-filter-date').value = '';
            updateFilterCount();
            render();
        });

        ['#tkt-search', '#tkt-filter-payment', '#tkt-filter-date'].forEach((sel) => {
            $(sel)?.addEventListener('input', () => { updateFilterCount(); render(); });
            $(sel)?.addEventListener('change', () => { updateFilterCount(); render(); });
        });

        // Proof lightbox shortcuts
        $('#btn-proof-approve')?.addEventListener('click', (e) => {
            const alloc = (loadTicketsData().tickets.councilRanges || []).find((x) => x.id === activeProofAllocationId);
            if (alloc) approveAllocation(alloc, e.currentTarget);
        });
        $('#btn-proof-reject')?.addEventListener('click', () => {
            const alloc = (loadTicketsData().tickets.councilRanges || []).find((x) => x.id === activeProofAllocationId);
            if (alloc) openRejectModal(alloc);
        });

        // Reject payment form
        $('#reject-payment-form')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const form = e.target;
            const id = form.elements.id.value;
            const reason = form.elements.reason.value.trim();
            const alloc = (loadTicketsData().tickets.councilRanges || []).find((x) => x.id === id);
            if (!alloc?.endpoints?.reject) return;

            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) submitBtn.disabled = true;
            try {
                const { ok, payload } = await ticketApi(alloc.endpoints.reject, 'POST', { reason });
                if (!ok) {
                    Store.toast(firstTicketError(payload, 'Unable to reject payment.'), 'danger');
                    return;
                }
                if (payload.tickets) serverTickets = payload.tickets;
                closeDialog($('#reject-payment-dialog'));
                render();
                Store.toast(payload.message || 'Payment rejected.', 'warning');
            } catch {
                Store.toast('Network error while rejecting payment.', 'danger');
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });

        // Allocate to Council Member modal (strictly sequential allocation)
        const getNextSequentialInfo = () => {
            const data = loadTicketsData();
            const totalPool = Number(data.tickets.maxNumber || data.tickets.totalPool || 30000);
            const allAllocations = data.tickets.councilRanges || [];
            const derivedNext = allAllocations.reduce((max, r) => Math.max(max, Number(r.endNumber || 0)), 0) + 1;
            const nextStart = Number(data.tickets.nextAvailableNumber || derivedNext);
            const remaining = typeof data.tickets.remainingTickets === 'number'
                ? Math.max(0, data.tickets.remainingTickets)
                : Math.max(0, totalPool - nextStart + 1);
            return { totalPool, nextStart, remaining };
        };

        const updateCouncilCalc = () => {
            const { totalPool, nextStart, remaining } = getNextSequentialInfo();
            const startInput = $('#ccl-start');
            const endInput = $('#ccl-end');
            const qtyInput = $('#ccl-quantity');
            const remainingHelp = $('#ccl-remaining-help');
            const submitBtn = $('#allocate-council-form button[type="submit"]');

            if (startInput) {
                startInput.value = remaining > 0 ? Store.formatTicketNo(nextStart) : 'Pool Exhausted';
            }

            if (qtyInput) {
                qtyInput.max = String(Math.max(1, remaining));
                qtyInput.disabled = remaining <= 0;
            }

            if (submitBtn) {
                submitBtn.disabled = remaining <= 0;
            }

            if (remainingHelp) {
                remainingHelp.textContent = remaining > 0
                    ? `Next sequential ticket starts at ${Store.formatTicketNo(nextStart)} · ${fmt(remaining)} tickets remaining.`
                    : `All ${fmt(totalPool)} tickets (${Store.formatTicketRange(1, totalPool)}) have been allocated.`;
            }

            const qty = parseInt(qtyInput?.value || '', 10);
            if (remaining > 0 && !Number.isNaN(qty) && qty >= 1 && qty <= remaining) {
                const end = nextStart + qty - 1;
                if (endInput) endInput.value = Store.formatTicketNo(end);
                $('#ccl-calc-qty').textContent = fmt(qty);
                $('#ccl-calc-range').textContent = Store.formatTicketRange(nextStart, end);
            } else {
                if (endInput) endInput.value = '—';
                $('#ccl-calc-qty').textContent = '0';
                $('#ccl-calc-range').textContent = '—';
            }
        };

        const refreshTicketsFromServer = async () => {
            const indexUrl = serverTickets?.endpoints?.index;
            if (!indexUrl) return;
            try {
                const { ok, payload } = await ticketApi(indexUrl, 'GET');
                if (ok && payload?.tickets) {
                    serverTickets = payload.tickets;
                    render();
                    updateCouncilCalc();
                }
            } catch {
                // Keep cached payload if background sync fails
            }
        };

        $('#ccl-quantity')?.addEventListener('input', updateCouncilCalc);

        $('#btn-open-allocate-council')?.addEventListener('click', () => {
            const form = $('#allocate-council-form');
            form.reset();
            const memberSelect = $('#ccl-member');
            const members = Array.isArray(serverTickets?.councilMembers) ? serverTickets.councilMembers : [];
            if (memberSelect) {
                memberSelect.innerHTML = members.length
                    ? `<option value="">Select a Council Member…</option>${members.map((m) => `<option value="${m.id}">${esc(m.name)} (${esc(m.email)})</option>`).join('')}`
                    : '<option value="">No active Council Members found — add one in Settings</option>';
            }
            if (form.elements.pricePerTicket && serverTickets?.defaultPricePerTicket) {
                form.elements.pricePerTicket.value = serverTickets.defaultPricePerTicket;
            }
            $('#ccl-error').hidden = true;
            updateCouncilCalc();
            openDialog($('#allocate-council-dialog'));
            refreshTicketsFromServer();
        });

        $('#allocate-council-form')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const form = e.target;
            const councilUserId = parseInt(form.elements.councilUserId?.value || '', 10);
            const quantity = parseInt(form.elements.quantity?.value || '', 10);
            const notes = form.elements.notes.value.trim();
            const err = $('#ccl-error');
            const { nextStart, remaining } = getNextSequentialInfo();

            if (Number.isNaN(councilUserId) || councilUserId <= 0) {
                err.textContent = 'Please select a Council Member.';
                err.hidden = false;
                return;
            }
            if (remaining <= 0) {
                err.textContent = 'All tickets in the pool have already been allocated.';
                err.hidden = false;
                return;
            }
            if (Number.isNaN(quantity) || quantity < 1 || quantity > remaining) {
                err.textContent = `Enter a valid ticket quantity between 1 and ${fmt(remaining)} (starting at ${Store.formatTicketNo(nextStart)}).`;
                err.hidden = false;
                return;
            }

            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) submitBtn.disabled = true;
            err.hidden = true;

            try {
                const pricePerTicket = parseFloat(form.elements.pricePerTicket?.value || '100') || 100;
                const paymentDeadline = (form.elements.paymentDeadline?.value || '').trim() || null;
                const url = serverTickets?.endpoints?.storeAllocation || portalPath('/tickets/council-allocations');
                const { ok, payload } = await ticketApi(url, 'POST', {
                    council_user_id: councilUserId,
                    quantity,
                    price_per_ticket: pricePerTicket,
                    payment_deadline: paymentDeadline,
                    notes,
                });

                if (!ok) {
                    err.textContent = firstTicketError(payload, 'Unable to allocate ticket range.');
                    err.hidden = false;
                    await refreshTicketsFromServer();
                    return;
                }

                if (payload.tickets) serverTickets = payload.tickets;
                closeDialog($('#allocate-council-dialog'));
                render();
                Store.toast(payload.message || 'Ticket allocation saved.', 'success');
            } catch {
                err.textContent = 'Network error while saving ticket allocation.';
                err.hidden = false;
            } finally {
                if (submitBtn) submitBtn.disabled = getNextSequentialInfo().remaining <= 0;
            }
        });

        updateFilterCount();
        render();
    };



    /* ======================================================================
       PAGE: SETTINGS CMS (Admin Only — Database-Backed)
       ====================================================================== */
    const initSettings = () => {
        const payload = window.__PORTAL_SETTINGS__ || null;
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        const apiRequest = async (url, method, body = null, isFormData = false) => {
            const headers = {
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            };
            if (!isFormData) {
                headers['Content-Type'] = 'application/json';
            }
            const response = await fetch(url, {
                method,
                headers,
                body: body ? (isFormData ? body : JSON.stringify(body)) : null,
            });
            const data = await response.json().catch(() => ({}));
            return { ok: response.ok, status: response.status, data };
        };

        const firstError = (data, fallback) => {
            if (data?.errors) {
                const first = Object.values(data.errors)[0];
                if (Array.isArray(first) && first[0]) return first[0];
            }
            return data?.message || fallback;
        };

        // Tab switching
        const tabs = $$('[data-settings-tab]');
        const panels = $$('[data-settings-panel]');
        const navWrap = $('[data-settings-nav-wrap]');
        const navToggle = $('[data-settings-nav-toggle]');
        const navCurrent = $('[data-settings-nav-current]');

        const closeMobileNav = () => {
            if (!navWrap || !navToggle) return;
            navWrap.classList.remove('is-open');
            navToggle.setAttribute('aria-expanded', 'false');
        };

        if (navToggle && navWrap) {
            navToggle.addEventListener('click', () => {
                const isOpen = navWrap.classList.toggle('is-open');
                navToggle.setAttribute('aria-expanded', String(isOpen));
            });
        }

        const activateTab = (key) => {
            tabs.forEach((btn) => {
                const active = btn.dataset.settingsTab === key;
                btn.classList.toggle('is-active', active);
                btn.setAttribute('aria-selected', String(active));
                if (active && navCurrent) {
                    navCurrent.textContent = btn.textContent.trim();
                }
            });
            panels.forEach((panel) => {
                panel.hidden = panel.dataset.settingsPanel !== key;
            });
            closeMobileNav();
        };
        tabs.forEach((btn) => btn.addEventListener('click', () => activateTab(btn.dataset.settingsTab)));

        // Paginate Role & Module Access Matrix table
        const matrixTbody = $('#settings-matrix-tbody');
        if (matrixTbody) {
            const allRows = [...matrixTbody.querySelectorAll('tr')];
            const matrixPager = createPaginator('#settings-matrix-tbody', { pageSize: 5 });
            matrixPager.render(allRows, (slice) => {
                matrixTbody.innerHTML = '';
                slice.forEach((tr) => matrixTbody.appendChild(tr));
            });
        }

        if (!payload) return;

        const state = {
            users: Array.isArray(payload.users) ? payload.users : [],
            activities: Array.isArray(payload.activities) ? payload.activities : [],
            pricing: payload.pricing || {},
            legal: payload.legal || {},
            eventDetails: payload.eventDetails || {},
            bankAccounts: Array.isArray(payload.bankAccounts) ? payload.bankAccounts : [],
            paymentQr: payload.paymentQr || {},
            endpoints: payload.endpoints || {},
        };

        /* ---------- 1. Roles & User Management ---------- */
        const usersPager = createPaginator('#settings-users-tbody', { pageSize: 8 });
        const userActivityField = $('#su-activity-field');
        const userActivitySelect = $('#su-activity');
        const userRoleSelect = $('#su-role');

        const populateScannerActivities = (selectedValue = '') => {
            if (!userActivitySelect) return;
            const mainVenueOpt = '<option value="main_venue">Main Venue General Check-in (Main Event)</option>';
            const opts = state.activities.map((a) => (
                `<option value="${esc(a.id)}">${esc(a.name)}${a.venue ? ` — ${esc(a.venue)}` : ''}</option>`
            )).join('');
            userActivitySelect.innerHTML = `<option value="">Select Main Venue or an activity…</option>${mainVenueOpt}${opts}`;
            if (selectedValue === 'main_venue') {
                userActivitySelect.value = 'main_venue';
            } else if (selectedValue && state.activities.some((a) => String(a.id) === String(selectedValue))) {
                userActivitySelect.value = String(selectedValue);
            } else {
                userActivitySelect.value = '';
            }
        };

        const syncUserRoleFields = (selectedActivityId = null) => {
            const isScannerRole = userRoleSelect?.value === 'scanner';
            if (userActivityField) {
                userActivityField.hidden = !isScannerRole;
            }
            if (userActivitySelect) {
                userActivitySelect.required = isScannerRole;
                if (isScannerRole) {
                    if (selectedActivityId !== null) {
                        populateScannerActivities(selectedActivityId);
                    }
                } else {
                    userActivitySelect.value = '';
                }
            }
        };

        populateScannerActivities();
        userRoleSelect?.addEventListener('change', () => syncUserRoleFields());

        const renderUsers = () => {
            const tbody = $('#settings-users-tbody');
            if (!tbody) return;
            const q = ($('#settings-user-search')?.value || '').trim().toLowerCase();
            const roleFilter = $('#settings-user-filter-role')?.value || '';
            const statusFilter = $('#settings-user-filter-status')?.value || '';

            const rows = state.users.filter((u) => {
                if (q && !(
                    u.name.toLowerCase().includes(q)
                    || u.email.toLowerCase().includes(q)
                    || (u.assignedActivityName || '').toLowerCase().includes(q)
                )) return false;
                if (roleFilter && u.role !== roleFilter) return false;
                if (statusFilter && u.status !== statusFilter) return false;
                return true;
            });

            usersPager.render(rows, (slice) => {
                tbody.innerHTML = slice.length
                    ? slice.map((u) => `
                        <tr>
                            <td>
                                <span class="p-table__primary">${esc(u.name)}${u.isSelf ? ' <span class="p-badge p-badge--blue" style="margin-left:6px;">You</span>' : ''}</span>
                                <span class="p-table__sub">${esc(u.email)}</span>
                            </td>
                            <td>
                                <span class="p-badge ${u.role === 'admin' ? 'p-badge--blue' : (u.role === 'scanner' ? 'p-badge--green' : 'p-badge--yellow')}">${esc(u.role === 'council' ? 'Council Member' : u.roleLabel)}</span>
                                ${u.role === 'scanner' && u.assignedActivityName ? `<span class="p-table__sub">${esc(u.assignedActivityName)}</span>` : ''}
                            </td>
                            <td><span class="p-badge ${u.status === 'active' ? 'p-badge--green' : 'p-badge--red'}">${esc(u.statusLabel)}</span></td>
                            <td>${esc(u.createdAt || '—')}</td>
                            <td>
                                <div style="display:flex; gap:6px; flex-wrap:wrap;">
                                    <button type="button" class="p-btn p-btn--ghost p-btn--sm" data-edit-user="${u.id}">Edit</button>
                                    ${u.isSelf ? '' : `<button type="button" class="p-btn p-btn--ghost p-btn--sm" data-toggle-user="${u.id}">${u.status === 'active' ? 'Deactivate' : 'Activate'}</button>`}
                                </div>
                            </td>
                        </tr>
                    `).join('')
                    : '<tr><td colspan="5" class="p-table__empty">No users match your filter criteria.</td></tr>';

                $$('[data-edit-user]').forEach((btn) => btn.addEventListener('click', () => {
                    const user = state.users.find((x) => String(x.id) === btn.dataset.editUser);
                    if (!user) return;
                    const form = $('#settings-user-form');
                    form.reset();
                    form.elements.id.value = String(user.id);
                    form.elements.name.value = user.name;
                    form.elements.email.value = user.email;
                    form.elements.role.value = user.role;
                    form.elements.status.value = user.status;
                    form.elements.password.value = '';
                    form.elements.password.required = false;
                    syncUserRoleFields(user.scannerAssignmentValue || (user.assignedActivityId ? String(user.assignedActivityId) : ''));
                    $('#settings-user-dialog-title').textContent = `Edit ${user.name}`;
                    $('#settings-user-dialog-sub').textContent = 'Update account details, role, or status. Leave password blank to keep current password.';
                    $('#su-password-hint').textContent = '(leave blank to keep current)';
                    openDialog($('#settings-user-dialog'));
                }));

                $$('[data-toggle-user]').forEach((btn) => btn.addEventListener('click', async () => {
                    const user = state.users.find((x) => String(x.id) === btn.dataset.toggleUser);
                    if (!user?.endpoints?.status) return;
                    btn.disabled = true;
                    try {
                        const { ok, data } = await apiRequest(user.endpoints.status, 'PATCH');
                        if (!ok || !data.user) {
                            Store.toast(firstError(data, 'Unable to update user status.'), 'danger');
                            return;
                        }
                        const idx = state.users.findIndex((x) => x.id === data.user.id);
                        if (idx >= 0) state.users[idx] = data.user;
                        renderUsers();
                        Store.toast(data.message || 'User status updated.', 'success');
                    } catch {
                        Store.toast('Network error while updating user status.', 'danger');
                    } finally {
                        btn.disabled = false;
                    }
                }));
            });
        };

        $('#btn-add-user')?.addEventListener('click', () => {
            const form = $('#settings-user-form');
            form.reset();
            form.elements.id.value = '';
            form.elements.role.value = 'council';
            form.elements.status.value = 'active';
            form.elements.password.required = true;
            syncUserRoleFields('');
            $('#settings-user-dialog-title').textContent = 'Add Portal User';
            $('#settings-user-dialog-sub').textContent = 'Create a new Admin, Council Member, or Scanner portal account.';
            $('#su-password-hint').textContent = '(min. 8 characters)';
            openDialog($('#settings-user-dialog'));
        });

        $('#settings-user-form')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const form = e.target;
            const id = form.elements.id.value;
            const existing = id ? state.users.find((x) => String(x.id) === id) : null;
            const url = existing?.endpoints?.update || state.endpoints.storeUser;
            const method = existing ? 'PUT' : 'POST';
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) submitBtn.disabled = true;

            try {
                const body = {
                    name: form.elements.name.value.trim(),
                    email: form.elements.email.value.trim(),
                    role: form.elements.role.value,
                    status: form.elements.status.value,
                };
                if (body.role === 'scanner') {
                    const selectedAssignment = form.elements.assigned_activity_id?.value || '';
                    if (selectedAssignment === 'main_venue') {
                        body.scanner_scope = 'main_venue';
                        body.assigned_activity_id = 'main_venue';
                    } else {
                        body.scanner_scope = selectedAssignment ? 'activity' : null;
                        body.assigned_activity_id = selectedAssignment ? Number(selectedAssignment) : null;
                    }
                }
                if (form.elements.password.value) {
                    body.password = form.elements.password.value;
                }
                const { ok, data } = await apiRequest(url, method, body);
                if (!ok || !data.user) {
                    Store.toast(firstError(data, 'Unable to save user.'), 'danger');
                    return;
                }
                const idx = state.users.findIndex((x) => x.id === data.user.id);
                if (idx >= 0) {
                    state.users[idx] = data.user;
                } else {
                    state.users.push(data.user);
                }
                closeDialog($('#settings-user-dialog'));
                renderUsers();
                Store.toast(data.message || 'User saved.', 'success');
            } catch {
                Store.toast('Network error while saving user.', 'danger');
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });

        ['#settings-user-search', '#settings-user-filter-role', '#settings-user-filter-status'].forEach((sel) => {
            $(sel)?.addEventListener('input', () => { usersPager.reset(); renderUsers(); });
            $(sel)?.addEventListener('change', () => { usersPager.reset(); renderUsers(); });
        });
        renderUsers();

        /* ---------- 2. Pricing Management ---------- */
        const pricingForm = $('#settings-pricing-form');
        if (pricingForm) {
            pricingForm.elements.registration_fee.value = state.pricing.registrationFee ?? 1500;
            pricingForm.elements.registration_fee_note.value = state.pricing.registrationFeeNote ?? '';
            pricingForm.elements.raffle_ticket_price.value = state.pricing.raffleTicketPrice ?? 100;

            pricingForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                const submitBtn = pricingForm.querySelector('button[type="submit"]');
                if (submitBtn) submitBtn.disabled = true;
                try {
                    const { ok, data } = await apiRequest(state.endpoints.updatePricing, 'PUT', {
                        registration_fee: Number(pricingForm.elements.registration_fee.value),
                        registration_fee_note: pricingForm.elements.registration_fee_note.value.trim(),
                        raffle_ticket_price: Number(pricingForm.elements.raffle_ticket_price.value),
                    });
                    if (!ok) {
                        Store.toast(firstError(data, 'Unable to update pricing.'), 'danger');
                        return;
                    }
                    state.pricing = data.pricing || state.pricing;
                    Store.toast(data.message || 'Pricing updated.', 'success');
                } catch {
                    Store.toast('Network error while updating pricing.', 'danger');
                } finally {
                    if (submitBtn) submitBtn.disabled = false;
                }
            });
        }

        /* ---------- 3. Event Details Management ---------- */
        const eventForm = $('#settings-event-form');
        if (eventForm) {
            eventForm.elements.event_name.value = state.eventDetails.name || '';
            eventForm.elements.event_headline_before.value = state.eventDetails.headlineBefore || '';
            eventForm.elements.event_headline_highlight.value = state.eventDetails.headlineHighlight || '';
            eventForm.elements.event_headline_after.value = state.eventDetails.headlineAfter || '';
            eventForm.elements.event_intro.value = state.eventDetails.intro || '';
            eventForm.elements.event_date.value = state.eventDetails.date || '';
            eventForm.elements.event_time.value = state.eventDetails.time || '';
            eventForm.elements.event_venue.value = state.eventDetails.venue || '';
            eventForm.elements.contact_email.value = state.eventDetails.contactEmail || '';
            eventForm.elements.contact_phone.value = state.eventDetails.contactPhone || '';
            eventForm.elements.contact_address.value = state.eventDetails.contactAddress || '';

            const syncHeroPreview = () => {
                const beforeEl = $('#preview-headline-before');
                const highlightEl = $('#preview-headline-highlight');
                const afterEl = $('#preview-headline-after');
                const introEl = $('#preview-event-intro');
                const dateEl = $('#preview-event-date');
                const venueEl = $('#preview-event-venue');
                const timeEl = $('#preview-event-time');

                const afterText = eventForm.elements.event_headline_after.value.trim();
                if (beforeEl) beforeEl.textContent = eventForm.elements.event_headline_before.value.trim() || '—';
                if (highlightEl) highlightEl.textContent = eventForm.elements.event_headline_highlight.value.trim() || '—';
                if (afterEl) {
                    afterEl.textContent = afterText;
                    afterEl.hidden = !afterText;
                }
                if (introEl) introEl.textContent = eventForm.elements.event_intro.value.trim() || '';
                if (dateEl) dateEl.textContent = eventForm.elements.event_date.value.trim() || 'To be announced';
                if (venueEl) venueEl.textContent = eventForm.elements.event_venue.value.trim() || 'To be announced';
                if (timeEl) timeEl.textContent = eventForm.elements.event_time.value.trim() || 'To be announced';
            };
            syncHeroPreview();
            [
                'event_headline_before',
                'event_headline_highlight',
                'event_headline_after',
                'event_intro',
                'event_date',
                'event_venue',
                'event_time',
            ].forEach((fieldName) => {
                eventForm.elements[fieldName]?.addEventListener('input', syncHeroPreview);
            });

            eventForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                const submitBtn = eventForm.querySelector('button[type="submit"]');
                if (submitBtn) submitBtn.disabled = true;
                try {
                    const { ok, data } = await apiRequest(state.endpoints.updateEventDetails, 'PUT', {
                        event_name: eventForm.elements.event_name.value.trim(),
                        event_headline_before: eventForm.elements.event_headline_before.value.trim(),
                        event_headline_highlight: eventForm.elements.event_headline_highlight.value.trim(),
                        event_headline_after: eventForm.elements.event_headline_after.value.trim(),
                        event_intro: eventForm.elements.event_intro.value.trim(),
                        event_date: eventForm.elements.event_date.value.trim(),
                        event_time: eventForm.elements.event_time.value.trim(),
                        event_venue: eventForm.elements.event_venue.value.trim(),
                        contact_email: eventForm.elements.contact_email.value.trim(),
                        contact_phone: eventForm.elements.contact_phone.value.trim(),
                        contact_address: eventForm.elements.contact_address.value.trim(),
                    });
                    if (!ok) {
                        Store.toast(firstError(data, 'Unable to update event details.'), 'danger');
                        return;
                    }
                    state.eventDetails = data.eventDetails || state.eventDetails;
                    Store.toast(data.message || 'Event details updated.', 'success');
                } catch {
                    Store.toast('Network error while updating event details.', 'danger');
                } finally {
                    if (submitBtn) submitBtn.disabled = false;
                }
            });
        }

        /* ---------- 4. Banking & Payment Management ---------- */
        const qrPreview = $('#settings-qr-preview');
        const qrStatus = $('#settings-qr-status');
        const syncQrPreview = () => {
            if (qrPreview && state.paymentQr.url) {
                qrPreview.src = state.paymentQr.url;
            }
            if (qrStatus) {
                qrStatus.textContent = state.paymentQr.hasCustom ? 'Custom QR code active' : 'Using default placeholder QR';
            }
        };
        syncQrPreview();

        $('#settings-qr-form')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const fileInput = $('#set-qr-file');
            const file = fileInput?.files?.[0];
            if (!file) {
                Store.toast('Please choose a QR code image to upload.', 'danger');
                return;
            }
            const submitBtn = e.target.querySelector('button[type="submit"]');
            if (submitBtn) submitBtn.disabled = true;
            try {
                const fd = new FormData();
                fd.append('qr_image', file);
                const { ok, data } = await apiRequest(state.endpoints.uploadPaymentQr, 'POST', fd, true);
                if (!ok || !data.paymentQr) {
                    Store.toast(firstError(data, 'Unable to upload payment QR code.'), 'danger');
                    return;
                }
                state.paymentQr = data.paymentQr;
                fileInput.value = '';
                syncQrPreview();
                Store.toast(data.message || 'Payment QR code updated.', 'success');
            } catch {
                Store.toast('Network error while uploading payment QR code.', 'danger');
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });

        let pendingDeleteBankId = null;
        const renderBankAccounts = () => {
            const tbody = $('#settings-banks-tbody');
            if (!tbody) return;
            tbody.innerHTML = state.bankAccounts.length
                ? state.bankAccounts.map((b) => `
                    <tr>
                        <td><span class="p-table__primary">${esc(b.bankName)}</span></td>
                        <td>${esc(b.accountName)}</td>
                        <td><span class="p-table__id">${esc(b.accountNumber)}</span></td>
                        <td><span class="p-badge ${b.isActive ? 'p-badge--green' : 'p-badge--red'}">${b.isActive ? 'Active' : 'Inactive'}</span></td>
                        <td>
                            <div style="display:flex; gap:6px;">
                                <button type="button" class="p-btn p-btn--ghost p-btn--sm" data-edit-bank="${b.id}">Edit</button>
                                <button type="button" class="p-btn p-btn--ghost p-btn--sm" style="color:var(--red);" data-delete-bank="${b.id}">Remove</button>
                            </div>
                        </td>
                    </tr>
                `).join('')
                : '<tr><td colspan="5" class="p-table__empty">No custom bank accounts added yet. Add a bank account to replace the default placeholder details.</td></tr>';

            $$('[data-edit-bank]').forEach((btn) => btn.addEventListener('click', () => {
                const acct = state.bankAccounts.find((x) => String(x.id) === btn.dataset.editBank);
                if (!acct) return;
                const form = $('#settings-bank-form');
                form.reset();
                form.elements.id.value = String(acct.id);
                form.elements.bank_name.value = acct.bankName;
                form.elements.account_name.value = acct.accountName;
                form.elements.account_number.value = acct.accountNumber;
                form.elements.is_active.checked = Boolean(acct.isActive);
                $('#settings-bank-dialog-title').textContent = 'Edit Bank Account';
                openDialog($('#settings-bank-dialog'));
            }));

            $$('[data-delete-bank]').forEach((btn) => btn.addEventListener('click', () => {
                const acct = state.bankAccounts.find((x) => String(x.id) === btn.dataset.deleteBank);
                if (!acct) return;
                pendingDeleteBankId = acct.id;
                $('#settings-bank-del-msg').textContent = `Remove "${acct.bankName}" (${acct.accountNumber}) from payment instructions?`;
                openDialog($('#settings-bank-delete-dialog'));
            }));
        };
        renderBankAccounts();

        $('#btn-add-bank-account')?.addEventListener('click', () => {
            const form = $('#settings-bank-form');
            form.reset();
            form.elements.id.value = '';
            form.elements.is_active.checked = true;
            $('#settings-bank-dialog-title').textContent = 'Add Bank Account';
            openDialog($('#settings-bank-dialog'));
        });

        $('#settings-bank-form')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const form = e.target;
            const id = form.elements.id.value;
            const existing = id ? state.bankAccounts.find((x) => String(x.id) === id) : null;
            const url = existing?.endpoints?.update || state.endpoints.storeBankAccount;
            const method = existing ? 'PUT' : 'POST';
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) submitBtn.disabled = true;

            try {
                const { ok, data } = await apiRequest(url, method, {
                    bank_name: form.elements.bank_name.value.trim(),
                    account_name: form.elements.account_name.value.trim(),
                    account_number: form.elements.account_number.value.trim(),
                    is_active: form.elements.is_active.checked,
                });
                if (!ok || !data.bankAccount) {
                    Store.toast(firstError(data, 'Unable to save bank account.'), 'danger');
                    return;
                }
                const idx = state.bankAccounts.findIndex((x) => x.id === data.bankAccount.id);
                if (idx >= 0) {
                    state.bankAccounts[idx] = data.bankAccount;
                } else {
                    state.bankAccounts.push(data.bankAccount);
                }
                closeDialog($('#settings-bank-dialog'));
                renderBankAccounts();
                Store.toast(data.message || 'Bank account saved.', 'success');
            } catch {
                Store.toast('Network error while saving bank account.', 'danger');
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });

        $('#btn-confirm-delete-bank')?.addEventListener('click', async () => {
            if (!pendingDeleteBankId) return;
            const acct = state.bankAccounts.find((x) => x.id === pendingDeleteBankId);
            if (!acct?.endpoints?.destroy) return;
            const btn = $('#btn-confirm-delete-bank');
            if (btn) btn.disabled = true;
            try {
                const { ok, data } = await apiRequest(acct.endpoints.destroy, 'DELETE');
                if (!ok) {
                    Store.toast(firstError(data, 'Unable to remove bank account.'), 'danger');
                    return;
                }
                state.bankAccounts = state.bankAccounts.filter((x) => x.id !== acct.id);
                pendingDeleteBankId = null;
                closeDialog($('#settings-bank-delete-dialog'));
                renderBankAccounts();
                Store.toast(data.message || 'Bank account removed.', 'success');
            } catch {
                Store.toast('Network error while removing bank account.', 'danger');
            } finally {
                if (btn) btn.disabled = false;
            }
        });

        /* ---------- 5. Privacy Policy & Terms and Conditions ---------- */
        const legalForm = $('#settings-legal-form');
        if (legalForm) {
            legalForm.elements.registration_terms.value = state.legal.registrationTerms || '';
            legalForm.elements.privacy_policy.value = state.legal.privacyPolicy || '';

            const renderLegalPreviewHtml = (rawText) => {
                const escaped = String(rawText || '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;');
                const paragraphs = escaped.trim().split(/\r?\n\s*\r?\n/).filter(Boolean);
                if (!paragraphs.length) {
                    return '<p style="margin:0;color:#6c7896;">Nothing to preview yet.</p>';
                }
                return paragraphs
                    .map((p) => {
                        const formatted = p
                            .replace(/\*\*(.+?)\*\*/gs, '<strong>$1</strong>')
                            .replace(/\r?\n/g, '<br>');
                        return `<p style="margin:0 0 10px;">${formatted}</p>`;
                    })
                    .join('');
            };

            const syncLegalPreview = (textareaId) => {
                const textarea = document.getElementById(textareaId);
                const preview = document.getElementById(`${textareaId}-preview`);
                if (textarea && preview && !preview.hidden) {
                    preview.innerHTML = renderLegalPreviewHtml(textarea.value);
                }
            };

            const toggleBoldSelection = (textarea) => {
                if (!textarea) return;
                const start = textarea.selectionStart ?? 0;
                const end = textarea.selectionEnd ?? 0;
                const value = textarea.value;
                const selected = value.slice(start, end);

                if (!selected) {
                    const placeholder = 'bold text';
                    textarea.value = `${value.slice(0, start)}**${placeholder}**${value.slice(end)}`;
                    textarea.focus();
                    textarea.setSelectionRange(start + 2, start + 2 + placeholder.length);
                    syncLegalPreview(textarea.id);
                    return;
                }

                // Unwrap if selection itself is wrapped in **...**
                if (selected.startsWith('**') && selected.endsWith('**') && selected.length > 4) {
                    const unwrapped = selected.slice(2, -2);
                    textarea.value = `${value.slice(0, start)}${unwrapped}${value.slice(end)}`;
                    textarea.focus();
                    textarea.setSelectionRange(start, start + unwrapped.length);
                    syncLegalPreview(textarea.id);
                    return;
                }

                // Unwrap if immediately surrounded by ** outside selection
                if (start >= 2 && value.slice(start - 2, start) === '**' && value.slice(end, end + 2) === '**') {
                    textarea.value = `${value.slice(0, start - 2)}${selected}${value.slice(end + 2)}`;
                    textarea.focus();
                    textarea.setSelectionRange(start - 2, end - 2);
                    syncLegalPreview(textarea.id);
                    return;
                }

                textarea.value = `${value.slice(0, start)}**${selected}**${value.slice(end)}`;
                textarea.focus();
                textarea.setSelectionRange(start + 2, end + 2);
                syncLegalPreview(textarea.id);
            };

            legalForm.querySelectorAll('[data-legal-bold]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const targetId = btn.dataset.legalBold;
                    const textarea = document.getElementById(targetId);
                    toggleBoldSelection(textarea);
                });
            });

            legalForm.querySelectorAll('[data-legal-preview-toggle]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const targetId = btn.dataset.legalPreviewToggle;
                    const preview = document.getElementById(`${targetId}-preview`);
                    if (!preview) return;
                    const show = preview.hidden;
                    preview.hidden = !show;
                    btn.setAttribute('aria-pressed', show ? 'true' : 'false');
                    btn.textContent = show ? 'Hide Preview' : 'Preview';
                    if (show) {
                        syncLegalPreview(targetId);
                    }
                });
            });

            ['set-terms', 'set-privacy'].forEach((id) => {
                const textarea = document.getElementById(id);
                if (!textarea) return;
                textarea.addEventListener('input', () => syncLegalPreview(id));
                textarea.addEventListener('keydown', (e) => {
                    if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'b') {
                        e.preventDefault();
                        toggleBoldSelection(textarea);
                    }
                });
            });

            legalForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                const submitBtn = legalForm.querySelector('button[type="submit"]');
                if (submitBtn) submitBtn.disabled = true;
                try {
                    const { ok, data } = await apiRequest(state.endpoints.updateLegal, 'PUT', {
                        registration_terms: legalForm.elements.registration_terms.value.trim(),
                        privacy_policy: legalForm.elements.privacy_policy.value.trim(),
                    });
                    if (!ok) {
                        Store.toast(firstError(data, 'Unable to publish legal policies.'), 'danger');
                        return;
                    }
                    state.legal = data.legal || state.legal;
                    Store.toast(data.message || 'Legal policies published.', 'success');
                } catch {
                    Store.toast('Network error while saving legal policies.', 'danger');
                } finally {
                    if (submitBtn) submitBtn.disabled = false;
                }
            });
        }
    };

    /* ======================================================================
       RESPONSIVE TABLES (Compact Expandable Mobile List Rows)
       ====================================================================== */
    const initResponsiveTables = () => {
        const ACTION_RE = /action|submit payment proof|proof\s*&\s*action/i;
        const STATUS_RE = /\bstatus\b|\battendance\b/i;
        const WIDE_RE = /email|note|description|target|address|proof/i;
        const ID_RE = /\bid\b|reference|range/i;
        const CHEVRON_SVG = '<svg class="p-table__mchevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>';

        const cleanText = (el) => (el ? el.textContent.replace(/\s+/g, ' ').trim() : '');

        const annotateTable = (table) => {
            const theadRow = table.querySelector('thead tr');
            const tbody = table.querySelector('tbody');
            if (!theadRow || !tbody) return;

            const allThs = [...theadRow.querySelectorAll('th')];
            const visibleThs = allThs.filter((th) => !th.hidden && getComputedStyle(th).display !== 'none');

            [...tbody.children].forEach((tr) => {
                if (tr.tagName !== 'TR') return;
                if (tr.querySelector(':scope > td.p-table__mhead')) return;

                const cells = [...tr.children].filter((el) => el.tagName === 'TD');
                if (!cells.length) return;

                if (cells.length === 1 && (cells[0].hasAttribute('colspan') || cells[0].classList.contains('p-table__empty'))) {
                    tr.classList.add('p-table__row--empty');
                    return;
                }

                const useVisibleHeaders = cells.length === visibleThs.length && visibleThs.length !== allThs.length;
                const headers = (useVisibleHeaders ? visibleThs : allThs).map((th) => th.textContent.trim());

                let primaryCell = null;
                let statusCell = null;
                let idCell = null;
                const secondaryTexts = [];

                cells.forEach((td, idx) => {
                    const label = headers[idx] || '';
                    if (label) {
                        td.dataset.label = label;
                    }

                    const isAction = Boolean(td.querySelector('.p-table__actions')) || ACTION_RE.test(label);
                    const isStatus = !isAction && STATUS_RE.test(label) && Boolean(td.querySelector('.p-badge'));

                    if (isAction) {
                        td.classList.add('p-table__cell--actions');
                        return;
                    }

                    if (!primaryCell && td.querySelector('.p-table__primary')) {
                        primaryCell = td;
                        td.classList.add('p-table__cell--primary');
                        if (!td.querySelector('.p-table__sub')) {
                            td.classList.add('p-table__cell--redundant');
                        } else {
                            td.classList.add('p-table__cell--wide');
                        }
                        return;
                    }

                    if (isStatus && !statusCell) {
                        statusCell = td;
                        td.classList.add('p-table__cell--status');
                        return;
                    }

                    if (WIDE_RE.test(label) || td.querySelector('.p-table__sub')) {
                        td.classList.add('p-table__cell--wide');
                    }

                    const text = cleanText(td);
                    if (!idCell && (td.querySelector('.p-table__id') || ID_RE.test(label)) && text) {
                        idCell = td;
                    } else if (text && text !== '—' && text !== '-' && secondaryTexts.length < 2 && !WIDE_RE.test(label)) {
                        const isPlainNumber = td.classList.contains('p-table__num') || /^\d+(?:,\d+)*%?$/.test(text);
                        secondaryTexts.push(isPlainNumber && label ? `${label}: ${text}` : text);
                    }
                });

                if (!primaryCell) {
                    primaryCell = cells.find(
                        (td) => !td.classList.contains('p-table__cell--actions') && !td.classList.contains('p-table__cell--status')
                    ) || statusCell;
                    if (primaryCell) {
                        primaryCell.classList.add('p-table__cell--primary', 'p-table__cell--redundant');
                        if (idCell === primaryCell) idCell = null;
                    }
                }

                // Determine primary title text
                const primaryTitleEl = primaryCell?.querySelector('.p-table__primary');
                const titleText = cleanText(primaryTitleEl || primaryCell) || 'Details';

                // Determine right-side pill (prefer Status badge; fallback to ID chip)
                let rightPillHtml = '';
                if (statusCell) {
                    const badge = statusCell.querySelector('.p-badge');
                    if (badge) {
                        rightPillHtml = badge.outerHTML;
                    }
                } else if (idCell) {
                    const idText = cleanText(idCell);
                    if (idText) {
                        rightPillHtml = `<span class="p-table__mid-chip">${esc(idText)}</span>`;
                    }
                }

                // Build concise subtitle line (up to 2 key items)
                const subParts = [];
                if (statusCell && idCell) {
                    const idText = cleanText(idCell);
                    if (idText) subParts.push(idText);
                }
                const primarySub = cleanText(primaryCell?.querySelector('.p-table__sub'));
                if (primarySub && subParts.length < 2) {
                    subParts.push(primarySub);
                }
                for (const item of secondaryTexts) {
                    if (subParts.length >= 2) break;
                    if (item !== titleText && !subParts.includes(item)) {
                        subParts.push(item);
                    }
                }

                const mhead = document.createElement('td');
                mhead.className = 'p-table__mhead';
                mhead.innerHTML = `
                    <button type="button" class="p-table__mtoggle" aria-expanded="false">
                        <span class="p-table__mhead-main">
                            <span class="p-table__mhead-title">${esc(titleText)}</span>
                            ${subParts.length ? `<span class="p-table__mhead-sub">${esc(subParts.join(' · '))}</span>` : ''}
                        </span>
                        <span class="p-table__mhead-right">
                            ${rightPillHtml}
                            ${CHEVRON_SVG}
                        </span>
                    </button>
                `;

                const toggleBtn = mhead.querySelector('.p-table__mtoggle');
                toggleBtn.addEventListener('click', () => {
                    const next = !tr.classList.contains('is-expanded');
                    tr.classList.toggle('is-expanded', next);
                    toggleBtn.setAttribute('aria-expanded', String(next));
                });

                tr.prepend(mhead);
            });
        };

        document.querySelectorAll('table.p-table').forEach((table) => {
            annotateTable(table);
            const tbody = table.querySelector('tbody');
            if (!tbody) return;
            const observer = new MutationObserver(() => annotateTable(table));
            observer.observe(tbody, { childList: true });
        });
    };

    /* ======================================================================
       BOOTSTRAP
       ====================================================================== */
    bindDialogs();
    initResponsiveTables();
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
        'scanner-main-venue': () => initScanner(session),
        'scanner-activity': () => initScanner(session),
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
