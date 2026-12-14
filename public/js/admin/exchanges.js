document.addEventListener('DOMContentLoaded', () => {
    const manager = document.getElementById('exchangeManager');
    if (!manager) return;

    const api = window.SkillBridgeAdminApi;
    const apiUrl = manager.dataset.apiUrl;
    const showUrl = manager.dataset.showUrl;
    const filters = document.getElementById('exchangeFilters');
    const searchInput = document.getElementById('exchangeSearch');
    const statusFilter = document.getElementById('exchangeStatusFilter');
    const table = document.getElementById('exchangesTable');
    const count = document.getElementById('exchangesCount');
    const pagination = document.getElementById('exchangesPagination');
    const message = document.getElementById('exchangesMessage');
    let currentPage = Number(manager.dataset.currentPage) || 1;
    let searchTimer;

    function cell(row, text, className = '') {
        const element = document.createElement('td');
        element.textContent = text;
        if (className) element.className = className;
        row.appendChild(element);
        return element;
    }

    function display(exchanges) {
        table.replaceChildren();
        if (!exchanges.length) {
            const row = document.createElement('tr');
            const empty = cell(row, 'No exchanges found.', 'mu');
            empty.colSpan = 8;
            table.appendChild(row);
            return;
        }

        exchanges.forEach((exchange) => {
            const row = document.createElement('tr');
            cell(row, `#${exchange.id}`, 'xs mu');
            cell(row, exchange.listing?.title || 'Listing unavailable');
            cell(row, `${exchange.requester?.name || 'Unknown'} → ${exchange.recipient?.name || 'Unknown'}`);
            cell(row, exchange.status);
            cell(row, String(exchange.sessions_count));
            cell(row, String(exchange.messages_count));
            cell(row, exchange.created_at ? new Date(exchange.created_at).toLocaleDateString() : '—');

            const action = document.createElement('td');
            const link = document.createElement('a');
            link.className = 'b sm';
            link.href = showUrl.replace('__EXCHANGE__', encodeURIComponent(String(exchange.id)));
            link.textContent = 'View';
            action.appendChild(link);
            row.appendChild(action);
            table.appendChild(row);
        });
    }

    function renderPagination(meta) {
        pagination.replaceChildren();
        if (meta.last_page <= 1) return;
        const summary = document.createElement('span');
        summary.className = 'small mu';
        summary.textContent = `Page ${meta.current_page} of ${meta.last_page}`;
        pagination.appendChild(summary);
        [
            ['Previous', meta.current_page - 1, meta.current_page <= 1],
            ['Next', meta.current_page + 1, meta.current_page >= meta.last_page],
        ].forEach(([label, page, disabled]) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'b sm';
            button.textContent = label;
            button.disabled = disabled;
            button.addEventListener('click', () => load(page));
            pagination.appendChild(button);
        });
    }

    async function load(page = 1) {
        table.innerHTML = '<tr><td colspan="8">Loading exchanges…</td></tr>';
        const params = new URLSearchParams({
            q: searchInput.value.trim(),
            status: statusFilter.value,
            per_page: '15',
            page: String(page),
        });
        try {
            const result = await api.request(`${apiUrl}?${params}`);
            if (page > result.meta.last_page && result.meta.last_page > 0) {
                await load(result.meta.last_page);
                return;
            }
            display(result.data);
            renderPagination(result.meta);
            count.textContent = `${result.meta.total} ${result.meta.total === 1 ? 'exchange' : 'exchanges'}`;
            currentPage = result.meta.current_page;
            api.showMessage(message, '');
        } catch (error) {
            table.innerHTML = '<tr><td colspan="8">Exchanges could not be loaded.</td></tr>';
            renderPagination({ last_page: 1 });
            api.showMessage(message, error.message, true);
        }
    }

    filters.addEventListener('submit', (event) => {
        event.preventDefault();
        load(1);
    });
    searchInput.addEventListener('input', () => {
        window.clearTimeout(searchTimer);
        searchTimer = window.setTimeout(() => load(1), 250);
    });
    statusFilter.addEventListener('change', () => load(1));
    pagination.addEventListener('click', (event) => {
        const link = event.target.closest('a[href]');
        if (!link) return;
        const page = Number(new URL(link.href, window.location.href).searchParams.get('page'));
        if (!Number.isInteger(page) || page < 1) return;
        event.preventDefault();
        load(page);
    });
});
