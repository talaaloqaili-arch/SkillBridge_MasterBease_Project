function initReportAnalytics(analytics) {
    const api = window.SkillBridgeAdminApi;
    const apiUrl = analytics.dataset.apiUrl;
    const periodFilter = document.getElementById('analyticsPeriod');
    const message = document.getElementById('analyticsMessage');
    const chartInstances = {};
    let requestId = 0;
    let activeRequest = null;
    const root = document.documentElement;
    const darkTheme = root.dataset.theme === 'dark'
        || (!root.dataset.theme && window.matchMedia('(prefers-color-scheme: dark)').matches);

    const colors = {
        navy: getComputedStyle(document.documentElement).getPropertyValue('--navy').trim() || '#001830',
        gold: getComputedStyle(document.documentElement).getPropertyValue('--y').trim() || '#e5b000',
        blue: getComputedStyle(document.documentElement).getPropertyValue('--blue').trim() || '#2857a4',
        success: getComputedStyle(document.documentElement).getPropertyValue('--ok').trim() || '#16a34a',
        danger: getComputedStyle(document.documentElement).getPropertyValue('--bad').trim() || '#dc2626',
        text: darkTheme ? '#fff' : getComputedStyle(root).getPropertyValue('--mu').trim() || '#657487',
        border: getComputedStyle(document.documentElement).getPropertyValue('--bd').trim() || '#e3e9f0',
    };

    function setChartState(canvas, state, text = '') {
        const card = canvas.closest('.analytics-card');
        const loading = card.querySelector('[data-chart-loading]');
        const empty = card.querySelector('[data-chart-empty]');

        loading.hidden = state !== 'loading';
        empty.hidden = state !== 'empty';
        canvas.hidden = state !== 'chart';
        if (state === 'empty') empty.textContent = text || 'No data is available for this period yet.';
    }

    if (!api || !periodFilter || !message) {
        analytics.querySelectorAll('[data-chart]').forEach((canvas) => {
            const card = canvas.closest('.analytics-card');
            card.querySelector('[data-chart-loading]').hidden = true;
            const empty = card.querySelector('[data-chart-empty]');
            empty.textContent = 'Analytics could not be initialized. Reload the page and try again.';
            empty.hidden = false;
        });
        return;
    }

    function chartOptions(type, datasetCount, horizontal = false) {
        const hasAxes = type !== 'doughnut';
        return {
            responsive: true,
            maintainAspectRatio: false,
            indexAxis: horizontal ? 'y' : 'x',
            interaction: { intersect: false, mode: 'index' },
            plugins: {
                legend: {
                    display: type === 'doughnut' || datasetCount > 1,
                    position: 'bottom',
                    labels: { color: colors.text, usePointStyle: true, padding: 18 },
                },
                tooltip: { enabled: true },
            },
            ...(hasAxes ? {
                scales: {
                    x: {
                        beginAtZero: true,
                        grid: { color: colors.border },
                        ticks: { color: colors.text, precision: 0, maxTicksLimit: 8, maxRotation: 0 },
                    },
                    y: {
                        beginAtZero: !horizontal,
                        grid: { color: horizontal ? colors.border : 'transparent' },
                        ticks: { color: colors.text, precision: 0 },
                    },
                },
            } : {}),
        };
    }

    function renderChart(key, type, labels, datasets, options = {}) {
        const canvas = analytics.querySelector(`[data-chart="${key}"]`);
        const values = datasets.flatMap((dataset) => dataset.data);
        const hasValues = values.some((value) => Number(value) > 0);

        if (chartInstances[key]) chartInstances[key].destroy();
        if (!hasValues) {
            setChartState(canvas, 'empty');
            return;
        }
        if (!window.Chart) throw new Error('The chart library could not be loaded. Check your internet connection and try again.');

        setChartState(canvas, 'chart');
        chartInstances[key] = new window.Chart(canvas, {
            type,
            data: { labels, datasets },
            options: {
                ...chartOptions(type, datasets.length, options.horizontal),
                ...options.chart,
            },
        });
    }

    function renderAnalytics(data) {
        const number = new Intl.NumberFormat();
        Object.entries(data.summary).forEach(([key, value]) => {
            const target = analytics.querySelector(`[data-summary="${key}"]`);
            if (target) target.textContent = number.format(value);
        });

        const chart = data.charts;
        const sharedLine = { tension: 0.35, pointRadius: 3, pointHoverRadius: 5, borderWidth: 3 };
        renderChart('user-growth', 'line', chart.user_growth.labels, [
            {
                label: 'Selected period',
                data: chart.user_growth.data,
                borderColor: colors.navy,
                backgroundColor: colors.navy,
                ...sharedLine,
            },
            {
                label: 'Previous period',
                data: chart.user_growth.previous,
                borderColor: colors.text,
                backgroundColor: colors.text,
                borderDash: [6, 4],
                pointRadius: 2,
                pointHoverRadius: 4,
                borderWidth: 2,
                tension: 0.35,
            },
        ]);
        renderChart('popular-skills', 'bar', chart.popular_skills.labels, [{
            label: 'Students offering',
            data: chart.popular_skills.data,
            backgroundColor: colors.blue,
            borderRadius: 6,
            maxBarThickness: 26,
        }], { horizontal: true });
        renderChart('category-listings', 'doughnut', chart.category_listings.labels, [{
            label: 'Active offers',
            data: chart.category_listings.data,
            backgroundColor: [colors.navy, colors.gold, colors.blue, colors.success, colors.danger],
            borderWidth: 0,
            hoverOffset: 6,
        }]);
        renderChart('exchange-status', 'doughnut', chart.exchange_status.labels, [{
            label: 'Exchanges',
            data: chart.exchange_status.data,
            backgroundColor: [colors.gold, colors.blue, colors.success, colors.danger],
            borderWidth: 0,
            hoverOffset: 6,
        }]);
        renderChart('exchange-activity', 'line', chart.exchange_activity.labels, [
            {
                label: 'Exchanges created',
                data: chart.exchange_activity.created,
                borderColor: colors.blue,
                backgroundColor: colors.blue,
                ...sharedLine,
            },
            {
                label: 'Exchanges completed',
                data: chart.exchange_activity.completed,
                borderColor: colors.gold,
                backgroundColor: colors.gold,
                ...sharedLine,
            },
        ]);
        renderChart('user-activity', 'doughnut', chart.user_activity.labels, [{
            label: 'Student accounts',
            data: chart.user_activity.data,
            backgroundColor: [colors.success, colors.danger],
            borderWidth: 0,
            hoverOffset: 6,
        }]);
        renderChart('student-participation', 'bar', chart.student_participation.labels, [{
            label: 'Participating students',
            data: chart.student_participation.data,
            backgroundColor: colors.navy,
            borderRadius: 6,
            maxBarThickness: 28,
        }]);
    }

    async function loadAnalytics() {
        const currentRequest = ++requestId;
        if (activeRequest) activeRequest.abort();
        const controller = new AbortController();
        activeRequest = controller;
        analytics.setAttribute('aria-busy', 'true');

        try {
            api.showMessage(message, '');
            analytics.querySelectorAll('[data-chart]').forEach((canvas) => setChartState(canvas, 'loading'));
            const params = new URLSearchParams({ period: periodFilter.value });
            const timeout = window.setTimeout(() => controller.abort(), 15000);
            let result;
            try {
                result = await api.request(`${apiUrl}?${params}`, { signal: controller.signal });
            } finally {
                window.clearTimeout(timeout);
            }
            if (currentRequest !== requestId) return;
            renderAnalytics(result);
        } catch (error) {
            if (currentRequest !== requestId) return;
            analytics.querySelectorAll('[data-chart]').forEach((canvas) => {
                setChartState(canvas, 'empty', 'Chart data could not be loaded.');
            });
            const errorMessage = error.name === 'AbortError'
                ? 'Analytics timed out. Change the period or reload the page to try again.'
                : error.message;
            api.showMessage(message, errorMessage, true);
        } finally {
            if (currentRequest === requestId) {
                activeRequest = null;
                analytics.setAttribute('aria-busy', 'false');
            }
        }
    }

    periodFilter.addEventListener('change', loadAnalytics);
    loadAnalytics();
}

document.addEventListener('DOMContentLoaded', () => {
    const analytics = document.getElementById('reportAnalytics');
    if (analytics) initReportAnalytics(analytics);

    const manager = document.getElementById('reportManager');
    if (!manager) return;

    const api = window.SkillBridgeAdminApi;
    const apiUrl = manager.dataset.apiUrl;
    const statusFilter = document.getElementById('reportStatusFilter');
    const list = document.getElementById('reportsList');
    const count = document.getElementById('reportsCount');
    const pagination = document.getElementById('reportsPagination');
    const message = document.getElementById('reportsMessage');
    let currentPage = Number(manager.dataset.currentPage) || 1;

    function element(tag, text, className = '') {
        const node = document.createElement(tag);
        if (text !== null) node.textContent = text;
        if (className) node.className = className;
        return node;
    }

    function display(reports) {
        list.replaceChildren();
        if (!reports.length) {
            list.appendChild(element('p', `No ${statusFilter.value} reports. Nothing needs your attention here.`, 'mu'));
            return;
        }

        reports.forEach((report) => {
            const panel = element('article', null, 'panel mb');
            const header = element('div', null, 'panel-head');
            const title = element('h3', null);
            const icon = element('i', null, 'fa-solid fa-flag');
            title.append(icon, document.createTextNode(` ${report.reason} — ${report.reportable_type} #${report.reportable_id}`));
            const badge = element('span', report.status, api.badgeClass(report.status));
            header.append(title, badge);
            panel.appendChild(header);

            panel.appendChild(element(
                'p',
                `Reported by ${report.reporter?.name || 'Unknown user'} · ${report.created_at ? new Date(report.created_at).toLocaleString() : ''}`,
                'small mu mb',
            ));
            if (report.description) panel.appendChild(element('p', report.description, 'small break mb'));
            panel.appendChild(element(
                'div',
                report.target?.description || 'The reported content has already been deleted.',
                'wants mb break',
            ));

            const form = element('form', null, 'cluster');
            form.dataset.reportId = report.id;
            const statusLabel = element('label', 'Status', 'sr-only');
            statusLabel.htmlFor = `report-status-${report.id}`;
            const status = element('select', null, 'inp');
            status.id = statusLabel.htmlFor;
            status.name = 'status';
            ['pending', 'reviewed', 'resolved', 'dismissed'].forEach((value) => {
                const option = element('option', value.charAt(0).toUpperCase() + value.slice(1));
                option.value = value;
                option.selected = report.status === value;
                status.appendChild(option);
            });
            form.append(statusLabel, status);

            if (report.target) {
                const suspendLabel = element('label', null, 'check small');
                const suspend = document.createElement('input');
                suspend.type = 'checkbox';
                suspend.name = 'suspend';
                suspend.value = '1';
                suspendLabel.append(suspend, document.createTextNode(' Suspend the content owner'));
                form.appendChild(suspendLabel);
            }

            const save = element('button', 'Save', 'b by sm');
            save.type = 'submit';
            form.appendChild(save);
            panel.appendChild(form);
            list.appendChild(panel);
        });
    }

    function renderPagination(meta) {
        pagination.replaceChildren();
        if (meta.last_page <= 1) return;
        const summary = element('span', `Page ${meta.current_page} of ${meta.last_page}`, 'small mu');
        pagination.appendChild(summary);
        [
            ['Previous', meta.current_page - 1, meta.current_page <= 1],
            ['Next', meta.current_page + 1, meta.current_page >= meta.last_page],
        ].forEach(([label, page, disabled]) => {
            const button = element('button', label, 'b sm');
            button.type = 'button';
            button.disabled = disabled;
            button.addEventListener('click', () => load(page));
            pagination.appendChild(button);
        });
    }

    async function load(page = 1) {
        list.innerHTML = '<div class="panel">Loading reports…</div>';
        const params = new URLSearchParams({ status: statusFilter.value, page: String(page), per_page: '15' });
        try {
            const result = await api.request(`${apiUrl}?${params}`);
            if (page > result.meta.last_page && result.meta.last_page > 0) {
                await load(result.meta.last_page);
                return;
            }
            display(result.data);
            renderPagination(result.meta);
            count.textContent = `${result.meta.total} ${result.meta.total === 1 ? 'report' : 'reports'}`;
            currentPage = result.meta.current_page;
            api.showMessage(message, '');
        } catch (error) {
            list.replaceChildren(element('div', 'Reports could not be loaded.', 'panel'));
            renderPagination({ last_page: 1 });
            api.showMessage(message, error.message, true);
        }
    }

    statusFilter.addEventListener('change', () => load(1));
    pagination.addEventListener('click', (event) => {
        const link = event.target.closest('a[href]');
        if (!link) return;
        const page = Number(new URL(link.href, window.location.href).searchParams.get('page'));
        if (!Number.isInteger(page) || page < 1) return;
        event.preventDefault();
        load(page);
    });

    list.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.dataset.reportId) return;
        event.preventDefault();
        const status = form.elements.status.value;
        const suspend = form.elements.suspend?.checked || false;
        try {
            const result = await api.request(`${apiUrl}/${form.dataset.reportId}`, {
                method: 'PATCH',
                body: JSON.stringify({ status, suspend }),
            });
            await load(currentPage);
            api.showMessage(message, result.message);
        } catch (error) {
            api.showMessage(message, error.message, true);
        }
    });

});
