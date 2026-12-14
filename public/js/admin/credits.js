document.addEventListener('DOMContentLoaded', () => {
    const manager = document.getElementById('creditManager');
    if (!manager) return;

    const api = window.SkillBridgeAdminApi;
    const apiUrl = manager.dataset.apiUrl;
    const statusFilter = document.getElementById('creditStatusFilter');
    const list = document.getElementById('creditsList');
    const count = document.getElementById('creditsCount');
    const pagination = document.getElementById('creditsPagination');
    const message = document.getElementById('creditsMessage');
    let currentPage = Number(manager.dataset.currentPage) || 1;

    function element(tag, text, className = '') {
        const node = document.createElement(tag);
        if (text !== null) node.textContent = text;
        if (className) node.className = className;
        return node;
    }

    function display(requests) {
        list.replaceChildren();
        if (!requests.length) {
            list.appendChild(element('p', `No ${statusFilter.value} credit requests.`, 'mu'));
            return;
        }

        requests.forEach((creditRequest) => {
            const panel = element('article', null, 'panel mb');
            const heading = element('div', null, 'panel-head');
            const title = element('h3', null);
            title.append(element('i', null, 'fa-solid fa-coins'), document.createTextNode(` +1 credit · ${creditRequest.user?.name || 'Unknown user'}`));
            heading.append(title, element('span', creditRequest.status, api.badgeClass(creditRequest.status)));
            panel.appendChild(heading);
            panel.appendChild(element(
                'p',
                `${creditRequest.user?.email || ''} · Requested ${creditRequest.created_at ? new Date(creditRequest.created_at).toLocaleString() : ''}`,
                'small mu mb',
            ));

            if (creditRequest.session) {
                const session = creditRequest.session;
                let details = `${session.skill || 'General session'} · ${session.scheduled_at ? new Date(session.scheduled_at).toLocaleString() : ''}`;
                if (session.exchange) {
                    details += ` · ${session.exchange.requester || 'Unknown'} ↔ ${session.exchange.recipient || 'Unknown'} · ${session.exchange.listing || 'Listing unavailable'}`;
                }
                panel.appendChild(element('div', details, 'wants mb'));
            } else {
                panel.appendChild(element('div', 'The related session no longer exists. This request cannot be approved.', 'flash flash-warn'));
            }

            if (creditRequest.status === 'pending' && creditRequest.session) {
                const form = element('form', null, 'cluster mt');
                form.dataset.creditRequestId = creditRequest.id;
                const note = document.createElement('textarea');
                note.name = 'review_note';
                note.className = 'inp';
                note.rows = 2;
                note.maxLength = 1000;
                note.placeholder = 'Optional review note';
                note.setAttribute('aria-label', 'Review note');
                const approve = element('button', 'Approve +1 credit', 'b by sm');
                approve.type = 'submit';
                approve.value = 'approved';
                const reject = element('button', 'Reject', 'b b-danger sm');
                reject.type = 'submit';
                reject.value = 'rejected';
                form.append(note, approve, reject);
                panel.appendChild(form);
            } else if (creditRequest.reviewer) {
                panel.appendChild(element(
                    'p',
                    `Reviewed by ${creditRequest.reviewer.name} · ${creditRequest.reviewed_at ? new Date(creditRequest.reviewed_at).toLocaleString() : ''}`,
                    'small mu',
                ));
                if (creditRequest.review_note) panel.appendChild(element('p', creditRequest.review_note, 'small mt'));
            }

            list.appendChild(panel);
        });
    }

    function renderPagination(meta) {
        pagination.replaceChildren();
        if (meta.last_page <= 1) return;
        pagination.appendChild(element('span', `Page ${meta.current_page} of ${meta.last_page}`, 'small mu'));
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
        list.innerHTML = '<div class="panel">Loading credit requests…</div>';
        const params = new URLSearchParams({ status: statusFilter.value, page: String(page), per_page: '15' });
        try {
            const result = await api.request(`${apiUrl}?${params}`);
            if (page > result.meta.last_page && result.meta.last_page > 0) {
                await load(result.meta.last_page);
                return;
            }
            display(result.data);
            renderPagination(result.meta);
            count.textContent = `${result.meta.total} ${result.meta.total === 1 ? 'request' : 'requests'}`;
            currentPage = result.meta.current_page;
            api.showMessage(message, '');
        } catch (error) {
            list.replaceChildren(element('div', 'Credit requests could not be loaded.', 'panel'));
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
        if (!(form instanceof HTMLFormElement) || !form.dataset.creditRequestId) return;
        event.preventDefault();
        const decision = event.submitter?.value;
        if (!['approved', 'rejected'].includes(decision)) return;
        if (decision === 'rejected' && !window.confirm('Reject this credit request? Any pending credit already spent may become a debt.')) return;

        try {
            const result = await api.request(`${apiUrl}/${form.dataset.creditRequestId}`, {
                method: 'PATCH',
                body: JSON.stringify({
                    decision,
                    review_note: form.elements.review_note.value,
                }),
            });
            await load(currentPage);
            api.showMessage(message, result.message);
        } catch (error) {
            api.showMessage(message, error.message, true);
        }
    });

});
