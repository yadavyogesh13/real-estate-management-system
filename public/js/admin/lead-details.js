document.addEventListener('DOMContentLoaded', async function () {

    const loading = document.getElementById('leadDetailsLoading');
    const errorBox = document.getElementById('leadDetailsError');
    const content = document.getElementById('leadDetailsContent');

    function toDateTimeLocal(value) {
        if (!value) return '';

        const date = new Date(value);

        if (Number.isNaN(date.getTime())) return '';

        const localDate = new Date(
            date.getTime() - date.getTimezoneOffset() * 60000
        );

        return localDate.toISOString().slice(0, 16);
    }

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, function (char) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            }[char];
        });
    }

    function setText(id, value) {
        const element = document.getElementById(id);

        if (element) {
            element.textContent = value ?? '-';
        }
    }

    function formatLabel(value) {
        if (!value) return '-';

        return String(value)
            .replaceAll('_', ' ')
            .replace(/\b\w/g, char => char.toUpperCase());
    }

    function formatCurrency(value) {
        if (value === null || value === undefined || value === '') {
            return '-';
        }

        return new Intl.NumberFormat('en-IN', {
            style: 'currency',
            currency: 'INR',
            maximumFractionDigits: 0
        }).format(Number(value));
    }

    function formatDate(value) {
        if (!value) return '-';

        const date = new Date(value);

        if (Number.isNaN(date.getTime())) return '-';

        return date.toLocaleString('en-IN', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    }

    function showError(message) {
        loading.classList.add('d-none');
        content.classList.add('d-none');
        errorBox.textContent = message;
        errorBox.classList.remove('d-none');
    }

    function renderProperties(properties) {
        const container = document.getElementById('leadProperties');

        if (!Array.isArray(properties) || properties.length === 0) {
            container.textContent = 'No properties linked to this lead.';
            return;
        }

        container.innerHTML = properties.map(property => `
            <div class="border rounded p-3 mb-2">
                <strong>${escapeHtml(property.title)}</strong>
                <div class="small text-muted mt-1">
                    ${escapeHtml(property.property_code || '')}
                    ${property.listing_type
                        ? ' · ' + escapeHtml(formatLabel(property.listing_type))
                        : ''}
                </div>
            </div>
        `).join('');
    }

    function renderActivities(activities) {
        const container = document.getElementById('leadActivities');

        if (!Array.isArray(activities) || activities.length === 0) {
            container.innerHTML = '<p class="text-muted mb-0">No activities recorded.</p>';
            return;
        }

        container.innerHTML = activities.map(activity => {
            const creator = activity.created_by?.name || 'System';

            return `
                <div class="activity-item">
                    <div class="fw-semibold">
                        ${escapeHtml(formatLabel(activity.activity_type || activity.type || 'Activity'))}
                    </div>

                    <div class="activity-description mt-1">
                        ${escapeHtml(activity.description || activity.title || '-')}
                    </div>

                    <div class="small text-muted mt-2">
                        ${escapeHtml(creator)}
                        ·
                        ${escapeHtml(formatDate(activity.created_at))}
                    </div>
                </div>
            `;
        }).join('');
    }

    function renderLead(lead) {
        setText('leadName', lead.name);
        setText('leadPhone', lead.phone);
        setText('leadAlternatePhone', lead.alternate_phone);
        setText('leadEmail', lead.email);
        setText('leadAgent', lead.assigned_to?.name || 'Unassigned');
        setText('leadCreatedBy', lead.created_by?.name || '-');

        setText('leadBudgetMin', formatCurrency(lead.budget_min));
        setText('leadBudgetMax', formatCurrency(lead.budget_max));
        setText('leadListingType', formatLabel(lead.preferred_listing_type));

        setText('leadCategory', lead.preferred_category?.name || '-');
        setText('leadLocation', lead.preferred_location?.name || '-');
        setText('leadBedrooms', lead.preferred_bedrooms
            ? `${lead.preferred_bedrooms} BHK`
            : '-');

        const areaMin = lead.preferred_area_min;
        const areaMax = lead.preferred_area_max;

        let area = '-';

        if (areaMin || areaMax) {
            area = `${areaMin || 'Any'} - ${areaMax || 'Any'}`;
        }

        setText('leadArea', area);
        setText('leadMessage', lead.message || 'No message provided.');
        setText('leadCreatedAt', formatDate(lead.created_at));

        const status = document.getElementById('leadStatus');
        status.textContent = formatLabel(lead.status);
        status.className = 'badge bg-secondary';

        const priority = document.getElementById('leadPriority');
        priority.textContent = formatLabel(lead.priority);
        priority.className = 'badge bg-info';

        setText('leadSource', formatLabel(lead.source));

        renderProperties(lead.properties || []);
        // renderActivities(lead.activities || []);

        const followUp = document.getElementById('currentFollowUp');
        const followUpInput = document.getElementById('leadFollowUpDate');

        if (followUp) {
            followUp.textContent = lead.next_follow_up_at
                ? formatDate(lead.next_follow_up_at)
                : 'Not scheduled';
        }

        if (followUpInput) {
            followUpInput.value = toDateTimeLocal(lead.next_follow_up_at);
        }
    }

    async function loadLeadDetails() {
        try {
            const response = await AdminAPI.get(window.LEAD_DETAILS_URL);

            if (!response || response.success !== true || !response.data) {
                throw new Error(response?.message || 'Unable to load lead details.');
            }

            renderLead(response.data);

            loading.classList.add('d-none');
            errorBox.classList.add('d-none');
            content.classList.remove('d-none');

        } catch (error) {
            console.error('Lead details error:', error);
            showError(error.message || 'Something went wrong while loading lead details.');
        }
    }

    await loadLeadDetails();
});