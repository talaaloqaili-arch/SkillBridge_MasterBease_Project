document.addEventListener('DOMContentLoaded', () => {
    const editor = document.getElementById('exchangeEditor');
    if (!editor) return;

    const api = window.SkillBridgeAdminApi;
    const form = document.getElementById('exchangeStatusForm');
    const statusInput = document.getElementById('status');
    const statusBadge = document.getElementById('exchangeStatusBadge');
    const message = document.getElementById('exchangeMessage');

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!window.confirm("Override this exchange's status? Participants are not notified of admin changes.")) return;

        try {
            const result = await api.request(editor.dataset.apiUrl, {
                method: 'PATCH',
                body: JSON.stringify({ status: statusInput.value }),
            });
            statusInput.value = result.data.status;
            const badge = statusBadge.querySelector('.badge');
            badge.textContent = result.data.status;
            badge.className = api.badgeClass(result.data.status);
            api.showMessage(message, result.message);
        } catch (error) {
            api.showMessage(message, error.message, true);
        }
    });
});
