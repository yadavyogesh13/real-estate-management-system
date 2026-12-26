document.addEventListener('DOMContentLoaded', function () {

    const form = document.getElementById('leadActivityForm');

    const activityContainer = document.getElementById('leadActivities');
    const loading = document.getElementById('leadActivitiesLoading');
    const errorBox = document.getElementById('leadActivitiesError');
    const pagination = document.getElementById('activityPagination');

    const saveActivityBtn = document.getElementById('saveActivityBtn');
    const saveFollowUpBtn = document.getElementById('saveFollowUpBtn');
    const clearFollowUpBtn = document.getElementById('clearFollowUpBtn');

    const followUpInput = document.getElementById('leadFollowUpDate');
    const currentFollowUp = document.getElementById('currentFollowUp');

    let currentPage = 1;

    if (!window.LEAD_ACTIVITIES_URL) {
        console.error('Lead activity elements or URLs are missing.');
        return;
    }

    // --------------------------------------------------
    // Helpers
    // --------------------------------------------------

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

    function formatLabel(value) {
        if (!value) return '-';

        return String(value)
            .replaceAll('_', ' ')
            .replace(/\b\w/g, char => char.toUpperCase());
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

    function toDateTimeLocal(value) {
        if (!value) return '';

        const date = new Date(value);

        if (Number.isNaN(date.getTime())) return '';

        const localDate = new Date(
            date.getTime() - date.getTimezoneOffset() * 60000
        );

        return localDate.toISOString().slice(0, 16);
    }

    function showFeedback(message, type = 'success') {
        let container = document.getElementById('leadActivityFeedback');

        if (!container) {
            container = document.createElement('div');
            container.id = 'leadActivityFeedback';
            container.className = 'mb-3';

            const cardBody = form?.closest('.card-body');

            if (cardBody) {
                cardBody.prepend(container);
            }
        }

        container.innerHTML = `
            <div class="alert alert-${escapeHtml(type)} alert-dismissible fade show"
                 role="alert">
                ${escapeHtml(message)}
                <button type="button"
                        class="btn-close"
                        data-bs-dismiss="alert"></button>
            </div>
        `;
    }

    function setActivitySaving(isSaving) {
        if (!saveActivityBtn) return;

        saveActivityBtn.disabled = isSaving;

        saveActivityBtn.querySelector('.activity-save-text')
            ?.classList.toggle('d-none', isSaving);

        saveActivityBtn.querySelector('.activity-save-loading')
            ?.classList.toggle('d-none', !isSaving);
    }

    function setFollowUpSaving(isSaving) {
        if (saveFollowUpBtn) saveFollowUpBtn.disabled = isSaving;
        if (clearFollowUpBtn) clearFollowUpBtn.disabled = isSaving;

        if (saveFollowUpBtn) {
            saveFollowUpBtn.innerHTML = isSaving
                ? '<span class="spinner-border spinner-border-sm"></span> Saving...'
                : '<i class="bi bi-calendar-check"></i> Save Follow-up';
        }
    }

    function displayValidationErrors(errors) {
        Object.entries(errors || {}).forEach(([field, messages]) => {
            const input = form.querySelector(`[name="${field}"]`);

            if (input) {
                input.classList.add('is-invalid');

                let feedback = input.parentElement.querySelector(
                    '.invalid-feedback'
                );

                if (!feedback) {
                    feedback = document.createElement('div');
                    feedback.className = 'invalid-feedback';
                    input.parentElement.appendChild(feedback);
                }

                feedback.textContent = Array.isArray(messages)
                    ? messages[0]
                    : messages;
            }
        });
    }

    function clearValidationErrors() {
        form.querySelectorAll('.is-invalid').forEach(input => {
            input.classList.remove('is-invalid');
        });

        form.querySelectorAll('.invalid-feedback').forEach(feedback => {
            feedback.textContent = '';
        });
    }

    // --------------------------------------------------
    // Activity rendering
    // --------------------------------------------------

    function getActivityIcon(type) {
        const icons = {
            call: 'telephone',
            whatsapp: 'whatsapp',
            email: 'envelope',
            meeting: 'people',
            note: 'journal-text',
            follow_up: 'calendar-check',
            status_change: 'arrow-left-right'
        };

        return icons[type] || 'activity';
    }

    function renderActivities(activities) {

        if (!Array.isArray(activities) || activities.length === 0) {
            activityContainer.innerHTML = `
                <div class="text-center text-muted py-4">
                    <i class="bi bi-clock-history fs-2"></i>
                    <p class="mb-0 mt-2">No activities recorded yet.</p>
                </div>
            `;

            return;
        }

        activityContainer.innerHTML = activities.map(activity => {

            const type = activity.activity_type || 'note';
            const performedBy = activity.performed_by?.name || 'System';

            return `
                <div class="activity-item">

                    <div class="d-flex justify-content-between flex-wrap gap-2">

                        <div class="fw-semibold">
                            <i class="bi bi-${escapeHtml(getActivityIcon(type))} me-1"></i>
                            ${escapeHtml(formatLabel(type))}
                        </div>

                        <small class="text-muted">
                            ${escapeHtml(formatDate(activity.activity_at))}
                        </small>

                    </div>

                    ${activity.subject ? `
                        <div class="fw-semibold mt-2">
                            ${escapeHtml(activity.subject)}
                        </div>
                    ` : ''}

                    ${activity.description ? `
                        <div class="activity-description mt-1">
                            ${escapeHtml(activity.description)}
                        </div>
                    ` : ''}

                    ${activity.outcome ? `
                        <div class="small mt-2">
                            <strong>Outcome:</strong>
                            ${escapeHtml(activity.outcome)}
                        </div>
                    ` : ''}

                    ${activity.next_follow_up_at ? `
                        <div class="small text-primary mt-2">
                            <i class="bi bi-calendar-event"></i>
                            Next follow-up:
                            ${escapeHtml(formatDate(activity.next_follow_up_at))}
                        </div>
                    ` : ''}

                    <div class="small text-muted mt-2">
                        Recorded by ${escapeHtml(performedBy)}
                    </div>

                </div>
            `;
        }).join('');
    }

    function renderPagination(meta) {

        if (!meta || meta.last_page <= 1) {
            pagination.innerHTML = '';
            return;
        }

        let html = `
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <small class="text-muted">
                    Page ${meta.current_page} of ${meta.last_page}
                    · ${meta.total} activities
                </small>

                <div class="btn-group">
        `;

        html += `
            <button type="button"
                    class="btn btn-sm btn-outline-secondary"
                    data-page="${meta.current_page - 1}"
                    ${meta.current_page <= 1 ? 'disabled' : ''}>
                Previous
            </button>
        `;

        html += `
            <button type="button"
                    class="btn btn-sm btn-outline-secondary"
                    data-page="${meta.current_page + 1}"
                    ${meta.current_page >= meta.last_page ? 'disabled' : ''}>
                Next
            </button>
        `;

        html += '</div></div>';

        pagination.innerHTML = html;
    }

    // --------------------------------------------------
    // Load activities
    // --------------------------------------------------

    async function loadActivities(page = 1) {
        if (!activityContainer || !loading || !errorBox || !pagination) return;

        currentPage = page;

        loading.classList.remove('d-none');
        errorBox.classList.add('d-none');

        try {

            const response = await AdminAPI.get(
                `${window.LEAD_ACTIVITIES_URL}?page=${page}`
            );

            if (!response.success) {
                throw new Error(
                    response.message || 'Unable to load activities.'
                );
            }

            const items = response.data?.items || [];
            const meta = response.data?.pagination || {};

            renderActivities(items);
            renderPagination(meta);

        } catch (error) {

            console.error('Activity loading error:', error);

            errorBox.textContent =
                error.message || 'Unable to load lead activities.';

            errorBox.classList.remove('d-none');

        } finally {
            loading.classList.add('d-none');
        }
    }

    // --------------------------------------------------
    // Add activity
    // --------------------------------------------------

    form?.addEventListener('submit', async function (event) {

        event.preventDefault();

        clearValidationErrors();
        setActivitySaving(true);

        const formData = new FormData(form);
        const payload = {};

        formData.forEach((value, key) => {
            if (String(value).trim() !== '') {
                payload[key] = value;
            }
        });

        try {

            const response = await AdminAPI.post(
                window.LEAD_ACTIVITIES_URL,
                payload
            );

            if (!response.success) {
                throw new Error(
                    response.message || 'Unable to save activity.'
                );
            }

            form.reset();

            showFeedback(
                response.message || 'Activity saved successfully.'
            );

            await loadActivities(1);

            // Update the current follow-up display if one was submitted.
            if (payload.next_follow_up_at) {
                currentFollowUp.textContent = formatDate(
                    payload.next_follow_up_at
                );

                followUpInput.value = payload.next_follow_up_at;
            }

        } catch (error) {

            console.error('Activity save error:', error);

            if (error.errors) {
                displayValidationErrors(error.errors);
            }

            showFeedback(
                error.message || 'Unable to save activity.',
                'danger'
            );

        } finally {
            setActivitySaving(false);
        }
    });

    // --------------------------------------------------
    // Schedule / clear follow-up
    // --------------------------------------------------

    async function updateFollowUp(value) {

        setFollowUpSaving(true);

        try {

            const response = await AdminAPI.patch(
                window.LEAD_FOLLOW_UP_URL,
                {
                    next_follow_up_at: value || null
                }
            );

            if (!response.success) {
                throw new Error(
                    response.message || 'Unable to update follow-up.'
                );
            }

            currentFollowUp.textContent = value
                ? formatDate(value)
                : 'Not scheduled';

            showFeedback(
                response.message || 'Follow-up updated successfully.'
            );

            await loadActivities(1);

        } catch (error) {

            console.error('Follow-up update error:', error);

            showFeedback(
                error.message || 'Unable to update follow-up.',
                'danger'
            );

        } finally {
            setFollowUpSaving(false);
        }
    }

    saveFollowUpBtn?.addEventListener('click', function () {

        if (!followUpInput.value) {
            showFeedback('Please select a follow-up date and time.', 'danger');
            return;
        }

        updateFollowUp(followUpInput.value);
    });

    clearFollowUpBtn?.addEventListener('click', function () {
        updateFollowUp(null);
    });

    // --------------------------------------------------
    // Pagination and refresh
    // --------------------------------------------------

    pagination?.addEventListener('click', function (event) {

        const button = event.target.closest('[data-page]');

        if (!button || button.disabled) return;

        const page = Number(button.dataset.page);

        if (page > 0) {
            loadActivities(page);
        }
    });

    document.getElementById('refreshActivitiesBtn')
        ?.addEventListener('click', function () {
            loadActivities(currentPage);
        });

    // --------------------------------------------------
    // Initial load
    // --------------------------------------------------

    if (activityContainer) loadActivities();

});