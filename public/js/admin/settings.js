document.addEventListener('DOMContentLoaded', () => {
    const manager = document.getElementById('settingsManager');
    if (!manager) return;

    const api = window.SkillBridgeAdminApi;
    const form = document.getElementById('settingsForm');
    const message = document.getElementById('settingsMessage');
    const apiUrl = manager.dataset.apiUrl;
    const preview = {
        siteName: document.getElementById('settingsPreviewName'),
        tagline: document.getElementById('settingsPreviewTagline'),
        registration: document.getElementById('settingsPreviewRegistration'),
        listingLimit: document.getElementById('settingsPreviewListingLimit'),
        announcement: document.getElementById('settingsPreviewAnnouncement'),
    };

    function updatePreview(settings) {
        const registrationsAllowed = Boolean(settings.allow_registration);
        const announcementVisible = String(settings.announcement || '').trim().length > 0;

        preview.siteName.textContent = settings.site_name;
        preview.tagline.textContent = settings.tagline;
        preview.registration.textContent = registrationsAllowed ? 'Open' : 'Paused';
        preview.registration.className = `badge ${registrationsAllowed ? 'badge-green' : 'badge-gray'}`;
        preview.listingLimit.textContent = settings.max_active_listings;
        preview.announcement.textContent = announcementVisible ? 'Visible' : 'Hidden';
        preview.announcement.className = `badge ${announcementVisible ? 'badge-blue' : 'badge-gray'}`;
    }

    function fill(settings) {
        form.elements.site_name.value = settings.site_name;
        form.elements.tagline.value = settings.tagline;
        form.elements.contact_email.value = settings.contact_email;
        form.elements.max_active_listings.value = settings.max_active_listings;
        form.elements.announcement.value = settings.announcement;
        form.querySelector('input[type="checkbox"][name="allow_registration"]').checked = Boolean(settings.allow_registration);
        updatePreview(settings);
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const data = {
            site_name: form.elements.site_name.value.trim(),
            tagline: form.elements.tagline.value.trim(),
            contact_email: form.elements.contact_email.value.trim(),
            allow_registration: form.querySelector('input[type="checkbox"][name="allow_registration"]').checked,
            max_active_listings: Number(form.elements.max_active_listings.value),
            announcement: form.elements.announcement.value.trim(),
        };

        try {
            const result = await api.request(apiUrl, {
                method: 'PUT',
                body: JSON.stringify(data),
            });
            fill(result.data);
            api.showMessage(message, result.message);
        } catch (error) {
            api.showMessage(message, error.message, true);
        }
    });
});
