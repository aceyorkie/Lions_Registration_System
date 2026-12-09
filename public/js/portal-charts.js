/**
 * Lightweight SVG Chart Renderer — Styled after the clean Invo. dashboard aesthetic.
 * Zero external library dependencies; crisp on every screen and interactive on hover.
 */
(() => {
    'use strict';

    const ns = 'http://www.w3.org/2000/svg';

    const esc = (s) => String(s ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');

    /**
     * Rounded vertical bar chart with vivid Lions Blue active bar + dark tooltip callout.
     */
    const renderBarChart = (el, items, options = {}) => {
        if (!el) return;
        const safeItems = items.length ? items : [{ label: 'No data', value: 0 }];
        const maxVal = Math.max(...safeItems.map((i) => i.value), 1);
        const w = 620;
        const h = 220;
        const padTop = 36;
        const padBottom = 30;
        const plotH = h - padTop - padBottom;
        const step = w / safeItems.length;
        const barW = Math.min(44, Math.max(18, step * 0.56));
        const suffix = options.suffix || '';

        let maxIdx = 0;
        safeItems.forEach((it, idx) => {
            if (it.value >= safeItems[maxIdx].value) maxIdx = idx;
        });

        const bars = safeItems.map((item, idx) => {
            const barH = Math.max(10, Math.round((item.value / maxVal) * plotH));
            const x = Math.round(idx * step + (step - barW) / 2);
            const y = padTop + (plotH - barH);
            const activeClass = idx === maxIdx ? ' is-active' : '';
            return `
                <g class="chart-bar-group" data-idx="${idx}">
                    <rect
                        class="chart-bar-bg${activeClass}"
                        x="${x}" y="${y}" width="${barW}" height="${barH}" rx="10"
                        data-x="${x + barW / 2}" data-y="${y}" data-val="${esc(item.value)}${esc(suffix)}" data-label="${esc(item.label)}"
                    />
                    <text class="chart-label" x="${x + barW / 2}" y="${h - 8}" text-anchor="middle">${esc(item.label)}</text>
                </g>
            `;
        }).join('');

        el.innerHTML = `
            <div class="chart-tooltip" style="opacity:0"></div>
            <svg class="chart-svg" viewBox="0 0 ${w} ${h}" role="img" aria-label="${esc(options.ariaLabel || 'Bar chart')}">
                <defs>
                    <linearGradient id="lionsBlueGrad" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#1E63D6" />
                        <stop offset="100%" stop-color="#00338D" />
                    </linearGradient>
                </defs>
                ${bars}
            </svg>
        `;

        const tooltip = el.querySelector('.chart-tooltip');
        const svg = el.querySelector('svg');
        const rects = [...el.querySelectorAll('.chart-bar-bg')];

        const showTip = (rect) => {
            rects.forEach((r) => r.classList.remove('is-active'));
            rect.classList.add('is-active');
            const xRatio = Number(rect.dataset.x) / w;
            const yRatio = Number(rect.dataset.y) / h;
            tooltip.textContent = `${rect.dataset.label}: ${rect.dataset.val}`;
            tooltip.style.left = `${(xRatio * 100).toFixed(2)}%`;
            tooltip.style.top = `${Math.max(12, yRatio * svg.clientHeight - 8)}px`;
            tooltip.style.opacity = '1';
        };

        rects.forEach((rect) => {
            rect.addEventListener('mouseenter', () => showTip(rect));
            rect.addEventListener('click', () => showTip(rect));
        });

        window.requestAnimationFrame(() => {
            if (rects[maxIdx]) showTip(rects[maxIdx]);
        });
    };

    /**
     * Smooth area + line chart in Lions Blue with yellow highlight nodes.
     */
    const renderLineChart = (el, items, options = {}) => {
        if (!el) return;
        const safeItems = items.length ? items : [{ label: 'No data', value: 0 }];
        const maxVal = Math.max(...safeItems.map((i) => i.value), 1);
        const w = 620;
        const h = 220;
        const padX = 34;
        const padTop = 32;
        const padBottom = 30;
        const plotW = w - padX * 2;
        const plotH = h - padTop - padBottom;

        const pts = safeItems.map((item, idx) => {
            const x = safeItems.length === 1 ? w / 2 : padX + (idx / (safeItems.length - 1)) * plotW;
            const y = padTop + plotH - (item.value / maxVal) * plotH;
            return { x, y, ...item };
        });

        let linePath = `M ${pts[0].x} ${pts[0].y}`;
        for (let i = 1; i < pts.length; i++) {
            const prev = pts[i - 1];
            const curr = pts[i];
            const cx = (prev.x + curr.x) / 2;
            linePath += ` C ${cx} ${prev.y}, ${cx} ${curr.y}, ${curr.x} ${curr.y}`;
        }
        const areaPath = `${linePath} L ${pts[pts.length - 1].x} ${padTop + plotH} L ${pts[0].x} ${padTop + plotH} Z`;

        const gridLines = [0, 0.5, 1].map((t) => {
            const y = padTop + plotH * t;
            return `<line x1="${padX}" x2="${w - padX}" y1="${y}" y2="${y}" stroke="#e6ecf5" stroke-dasharray="4 4" />`;
        }).join('');

        const dots = pts.map((p) => `
            <circle cx="${p.x}" cy="${p.y}" r="5.5" fill="#ffffff" stroke="#00338D" stroke-width="3"
                class="line-dot" style="cursor:pointer" data-x="${p.x}" data-y="${p.y}" data-label="${esc(p.label)}" data-val="${esc(p.value)}" />
            <text class="chart-label" x="${p.x}" y="${h - 8}" text-anchor="middle">${esc(p.label)}</text>
        `).join('');

        el.innerHTML = `
            <div class="chart-tooltip" style="opacity:0"></div>
            <svg class="chart-svg" viewBox="0 0 ${w} ${h}" role="img" aria-label="${esc(options.ariaLabel || 'Line chart')}">
                <defs>
                    <linearGradient id="lionsAreaGrad" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#1E63D6" stop-opacity="0.22" />
                        <stop offset="100%" stop-color="#1E63D6" stop-opacity="0.01" />
                    </linearGradient>
                </defs>
                ${gridLines}
                <path d="${areaPath}" fill="url(#lionsAreaGrad)" />
                <path d="${linePath}" fill="none" stroke="#00338D" stroke-width="3" stroke-linecap="round" />
                ${dots}
            </svg>
        `;

        const tooltip = el.querySelector('.chart-tooltip');
        const svg = el.querySelector('svg');
        el.querySelectorAll('.line-dot').forEach((dot) => {
            dot.addEventListener('mouseenter', () => {
                const xRatio = Number(dot.dataset.x) / w;
                const yRatio = Number(dot.dataset.y) / h;
                tooltip.textContent = `${dot.dataset.label}: ${dot.dataset.val}`;
                tooltip.style.left = `${(xRatio * 100).toFixed(2)}%`;
                tooltip.style.top = `${Math.max(12, yRatio * svg.clientHeight - 10)}px`;
                tooltip.style.opacity = '1';
            });
            dot.addEventListener('mouseleave', () => { tooltip.style.opacity = '0'; });
        });
    };

    /**
     * Crisp SVG Doughnut Chart with center metric & legend.
     */
    const renderDoughnutChart = (el, segments, centerLabel = 'Total') => {
        if (!el) return;
        const total = segments.reduce((sum, s) => sum + s.value, 0);
        const r = 58;
        const c = 2 * Math.PI * r;
        let offset = 0;

        const arcs = total > 0
            ? segments.map((seg) => {
                const frac = seg.value / total;
                const dash = frac * c;
                const arc = `<circle cx="80" cy="80" r="${r}" fill="none" stroke="${seg.color}" stroke-width="20" stroke-dasharray="${dash} ${c - dash}" stroke-dashoffset="${-offset}" transform="rotate(-90 80 80)" />`;
                offset += dash;
                return arc;
            }).join('')
            : `<circle cx="80" cy="80" r="${r}" fill="none" stroke="#e6ecf5" stroke-width="20" />`;

        const legend = segments.map((seg) => {
            const pct = total > 0 ? Math.round((seg.value / total) * 100) : 0;
            return `
                <div class="doughnut-legend__item">
                    <span class="doughnut-legend__left">
                        <span class="doughnut-legend__dot" style="background:${seg.color}"></span>
                        ${esc(seg.label)}
                    </span>
                    <span>
                        <span class="doughnut-legend__val">${seg.value}</span>
                        <span class="doughnut-legend__pct">(${pct}%)</span>
                    </span>
                </div>
            `;
        }).join('');

        el.innerHTML = `
            <div class="doughnut-wrap">
                <svg width="160" height="160" viewBox="0 0 160 160" role="img" aria-label="${esc(centerLabel)} breakdown">
                    <circle cx="80" cy="80" r="${r}" fill="none" stroke="#f0f4fa" stroke-width="20" />
                    ${arcs}
                    <text x="80" y="76" text-anchor="middle" font-size="24" font-weight="800" fill="#0f1b3d">${total}</text>
                    <text x="80" y="96" text-anchor="middle" font-size="11.5" font-weight="600" fill="#6e7894">${esc(centerLabel)}</text>
                </svg>
                <div class="doughnut-legend">${legend}</div>
            </div>
        `;
    };

    /**
     * Horizontal breakdown bars (for Activities / Clubs).
     */
    const renderHorizontalBars = (el, items, accent = 'blue') => {
        if (!el) return;
        const maxVal = Math.max(...items.map((i) => i.value), 1);
        const total = items.reduce((sum, i) => sum + i.value, 0);

        if (!items.length) {
            el.innerHTML = '<p class="p-help">No data available for current filter.</p>';
            return;
        }

        el.innerHTML = `<div class="hbar-list">${items.map((item, idx) => {
            const width = Math.max(item.value > 0 ? 6 : 0, Math.round((item.value / maxVal) * 100));
            const pct = total > 0 ? Math.round((item.value / total) * 100) : 0;
            const barClass = accent === 'alternate' && idx % 2 === 1 ? 'hbar-fill hbar-fill--yellow' : 'hbar-fill';
            return `
                <div class="hbar-item">
                    <div class="hbar-item__top">
                        <strong>${esc(item.label)}</strong>
                        <span>${item.value} (${pct}%)</span>
                    </div>
                    <div class="hbar-track"><div class="${barClass}" style="width:${width}%"></div></div>
                </div>
            `;
        }).join('')}</div>`;
    };

    window.LionsCharts = {
        renderBarChart,
        renderLineChart,
        renderDoughnutChart,
        renderHorizontalBars,
    };
})();
