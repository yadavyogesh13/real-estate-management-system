document.addEventListener('DOMContentLoaded', function () {
    const config = window.LEAD_SITE_VISIT_CONFIG;

    if (!config) return;

    const baseUrl = config.baseUrl;

    const list = document.getElementById('siteVisitList');
    const feedback = document.getElementById('siteVisitFeedbackMessages');

    const form = document.getElementById('siteVisitForm');
    const modalElement = document.getElementById('siteVisitModal');
    const completeModalElement = document.getElementById('completeSiteVisitModal');
    const cancelModalElement = document.getElementById('cancelSiteVisitModal');

    if (!list || !form || !modalElement) return;

    const visitModal = new bootstrap.Modal(modalElement);
    const completeModal = new bootstrap.Modal(completeModalElement);
    const cancelModal = new bootstrap.Modal(cancelModalElement);

    const propertySelect = document.getElementById('siteVisitProperty');
    const agentSelect = document.getElementById('siteVisitAgent');

    let visits = [];
    let editMode = 'create';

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

    function showFeedback(message, type = 'success') {
        feedback.innerHTML = `
            <div class="alert alert-${type} alert-dismissible fade show">
                ${escapeHtml(message)}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `;
    }

    function formatDate(value) {
        if (!value) return '—';

        const date = new Date(value);

        return isNaN(date.getTime())
            ? escapeHtml(value)
            : date.toLocaleString('en-IN', {
                day: '2-digit',
                month: 'short',
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });
    }

    function badgeClass(status) {
        const classes = {
            scheduled: 'bg-primary',
            confirmed: 'bg-info text-dark',
            completed: 'bg-success',
            cancelled: 'bg-danger',
            rescheduled: 'bg-warning text-dark',
            no_show: 'bg-secondary'
        };

        return classes[status] || 'bg-secondary';
    }

    function statusLabel(status) {
        return String(status || '')
            .replaceAll('_', ' ')
            .replace(/\b\w/g, char => char.toUpperCase());
    }

    function isClosed(status) {
        return ['completed', 'cancelled', 'no_show'].includes(status);
    }

    function renderVisits() {
        if (!visits.length) {
            list.innerHTML = `
                <div class="text-center text-muted py-4">
                    <i class="bi bi-calendar-x fs-2"></i>
                    <p class="mb-0 mt-2">No site visits scheduled for this lead.</p>
                </div>
            `;
            return;
        }

        list.innerHTML = visits.map(visit => {
            const closed = isClosed(visit.status);

            const propertyName = visit.property?.title || 'Property';
            const propertyCode = visit.property?.property_code || '';
            const agentName = visit.assigned_user?.name
                || visit.assignedUser?.name
                || 'Not assigned';

            return `
                <div class="border rounded p-3 mb-3">
                    <div class="d-flex justify-content-between flex-wrap gap-2">
                        <div>
                            <h6 class="mb-1">${escapeHtml(propertyName)}</h6>
                            <small class="text-muted">
                                ${escapeHtml(propertyCode)}
                            </small>
                        </div>

                        <span class="badge ${badgeClass(visit.status)}">
                            ${escapeHtml(statusLabel(visit.status))}
                        </span>
                    </div>

                    <hr>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <small class="text-muted">Scheduled Date</small>
                            <div>${formatDate(visit.scheduled_at)}</div>
                        </div>

                        <div class="col-md-6">
                            <small class="text-muted">Assigned Agent</small>
                            <div>${escapeHtml(agentName)}</div>
                        </div>

                        <div class="col-md-6">
                            <small class="text-muted">Meeting Point</small>
                            <div>${escapeHtml(visit.meeting_point || '—')}</div>
                        </div>

                        <div class="col-md-6">
                            <small class="text-muted">Outcome</small>
                            <div>${escapeHtml(visit.outcome || '—')}</div>
                        </div>

                        ${visit.feedback ? `
                            <div class="col-12">
                                <small class="text-muted">Customer Feedback</small>
                                <div>${escapeHtml(visit.feedback)}</div>
                            </div>
                        ` : ''}
                    </div>

                    <div class="d-flex flex-wrap gap-2 mt-3">
                        ${!closed ? `
                            ${config.permissions?.update ? `<button class="btn btn-sm btn-outline-primary"
                                data-action="edit" data-id="${visit.id}">
                                Edit
                            </button>` : ''}

                            ${config.permissions?.confirm && (visit.status === 'scheduled' || visit.status === 'rescheduled') ? `
                                <button class="btn btn-sm btn-outline-info"
                                    data-action="confirm" data-id="${visit.id}">
                                    Confirm
                                </button>
                            ` : ''}

                            ${config.permissions?.complete ? `<button class="btn btn-sm btn-outline-success"
                                data-action="complete" data-id="${visit.id}">
                                Complete
                            </button>` : ''}

                            ${config.permissions?.reschedule ? `<button class="btn btn-sm btn-outline-warning"
                                data-action="reschedule" data-id="${visit.id}">
                                Reschedule
                            </button>` : ''}

                            ${config.permissions?.noShow ? `<button class="btn btn-sm btn-outline-secondary"
                                data-action="no-show" data-id="${visit.id}">
                                No Show
                            </button>` : ''}

                            ${config.permissions?.cancel ? `<button class="btn btn-sm btn-outline-danger"
                                data-action="cancel" data-id="${visit.id}">
                                Cancel
                            </button>` : ''}
                        ` : ''}
                    </div>
                </div>
            `;
        }).join('');
    }

    function renderPagination(meta) {
        const container = document.getElementById('siteVisitPagination');
        if (!container) return;

        if (!meta || meta.last_page <= 1) {
            container.innerHTML = '';
            return;
        }

        let html = '<nav aria-label="Site visit pagination"><ul class="pagination pagination-sm">';
        for (let page = 1; page <= meta.last_page; page += 1) {
            html += `<li class="page-item ${page === meta.current_page ? 'active' : ''}">
                <button type="button" class="page-link" data-visit-page="${page}">${page}</button>
            </li>`;
        }
        html += '</ul></nav>';
        container.innerHTML = html;
    }

    async function loadVisits(page = 1) {
        list.innerHTML = '<div class="text-center py-3">Loading visits...</div>';

        try {
            const response = await AdminAPI.get(`${baseUrl}?page=${page}`);
            const pageData = response.data || {};

            visits = Array.isArray(pageData) ? pageData : (pageData.data || []);
            renderVisits();
            renderPagination(Array.isArray(pageData) ? null : pageData);
        } catch (error) {
            list.innerHTML = `
                <div class="alert alert-danger">
                    Unable to load site visits.
                </div>
            `;
        }
    }

    async function loadOptions() {
        try {
            const response = await AdminAPI.get(config.optionsUrl);
            const data = response.data || {};

            propertySelect.innerHTML = '<option value="">Select Property</option>';

            (data.properties || []).forEach(property => {
                const option = document.createElement('option');
                option.value = property.id;
                option.textContent =
                    `${property.title} (${property.property_code || property.id})`;
                propertySelect.appendChild(option);
            });

            if (!agentSelect) return;

            agentSelect.innerHTML = '<option value="">Unassigned</option>';

            (data.agents || []).forEach(agent => {
                const option = document.createElement('option');
                option.value = agent.id;
                option.textContent = agent.name;
                agentSelect.appendChild(option);
            });
        } catch (error) {
            showFeedback('Unable to load properties and agents.', 'danger');
        }
    }

    function resetForm() {
        form.reset();
        editMode = 'create';

        document.getElementById('siteVisitId').value = '';
        const errorBox = document.getElementById('siteVisitFormError');
        errorBox.textContent = '';
        errorBox.classList.add('d-none');
        document.getElementById('siteVisitModalTitle').textContent =
            'Schedule Property Visit';
    }

    function openAddModal() {
        resetForm();
        visitModal.show();
    }

    function openEditModal(visit, mode = 'update') {
        resetForm();
        editMode = mode;

        document.getElementById('siteVisitId').value = visit.id;
        propertySelect.value = visit.property_id;
        if (agentSelect) agentSelect.value = visit.assigned_to || '';

        // Convert the server datetime into the format required by datetime-local.
        if (visit.scheduled_at) {
            const date = new Date(visit.scheduled_at);
            const localDate = new Date(
                date.getTime() - date.getTimezoneOffset() * 60000
            ).toISOString().slice(0, 16);

            document.getElementById('siteVisitDate').value = localDate;
        }

        document.getElementById('siteVisitMeetingPoint').value =
            visit.meeting_point || '';

        document.getElementById('siteVisitCustomerNotes').value =
            visit.customer_notes || '';

        document.getElementById('siteVisitInternalNotes').value =
            visit.internal_notes || '';

        document.getElementById('siteVisitModalTitle').textContent =
            mode === 'reschedule' ? 'Reschedule Site Visit' : 'Edit Site Visit';

        visitModal.show();
    }

    function formatDateForServer(value) {
        // datetime-local provides local time without a timezone suffix.
        // Laravel will interpret this according to the application's timezone.
        return value ? value.replace('T', ' ') + ':00' : '';
    }

    document.getElementById('addSiteVisitBtn')?.addEventListener('click', openAddModal);

    form.addEventListener('submit', async function (event) {
        event.preventDefault();

        const id = document.getElementById('siteVisitId').value;
        const button = document.getElementById('saveSiteVisitBtn');
        const errorBox = document.getElementById('siteVisitFormError');

        errorBox.textContent = '';
        errorBox.classList.add('d-none');

        const payload = {
            property_id: propertySelect.value,
            ...(config.canAssign ? { assigned_to: agentSelect.value || null } : {}),
            scheduled_at: formatDateForServer(
                document.getElementById('siteVisitDate').value
            ),
            meeting_point: document.getElementById('siteVisitMeetingPoint').value,
            customer_notes: document.getElementById('siteVisitCustomerNotes').value,
            internal_notes: document.getElementById('siteVisitInternalNotes').value
        };

        button.disabled = true;
        button.textContent = 'Saving...';

        try {
            if (id && editMode === 'reschedule') {
                await AdminAPI.patch(`${baseUrl}/${id}/reschedule`, {
                    scheduled_at: payload.scheduled_at,
                    meeting_point: payload.meeting_point,
                    customer_notes: payload.customer_notes
                });
                showFeedback('Site visit rescheduled successfully.');
            } else if (id) {
                await AdminAPI.put(`${baseUrl}/${id}`, payload);
                showFeedback('Site visit updated successfully.');
            } else {
                await AdminAPI.post(baseUrl, payload);
                showFeedback('Site visit scheduled successfully.');
            }

            visitModal.hide();
            await loadVisits();
        } catch (error) {
            errorBox.classList.remove('d-none');
            errorBox.textContent =
                error.message || 'Unable to save site visit.';
        } finally {
            button.disabled = false;
            button.textContent = 'Save Visit';
        }
    });

    document.getElementById('siteVisitPagination')?.addEventListener('click', event => {
        const button = event.target.closest('[data-visit-page]');
        if (button) loadVisits(Number(button.dataset.visitPage));
    });

    list.addEventListener('click', async function (event) {
        const button = event.target.closest('[data-action]');
        if (!button) return;

        const id = button.dataset.id;
        const action = button.dataset.action;
        const visit = visits.find(item => String(item.id) === String(id));

        if (!visit) return;

        if (action === 'edit') {
            openEditModal(visit, 'update');
            return;
        }

        if (action === 'complete') {
            document.getElementById('completeSiteVisitForm').reset();
            document.getElementById('completeSiteVisitId').value = id;
            completeModal.show();
            return;
        }

        if (action === 'cancel') {
            document.getElementById('cancelSiteVisitForm').reset();
            document.getElementById('cancelSiteVisitId').value = id;
            cancelModal.show();
            return;
        }

        if (action === 'reschedule') {
            openEditModal(visit, 'reschedule');
            return;
        }

        const urls = {
            confirm: `${baseUrl}/${id}/confirm`,
            'no-show': `${baseUrl}/${id}/no-show`
        };

        if (!urls[action]) return;

        if (!confirm(`Are you sure you want to ${action.replace('-', ' ')} this visit?`)) {
            return;
        }

        try {
            await AdminAPI.patch(urls[action], {});
            showFeedback(`Visit ${action.replace('-', ' ')} updated successfully.`);
            await loadVisits();
        } catch (error) {
            showFeedback(error.message || 'Unable to update visit.', 'danger');
        }
    });

    document.getElementById('completeSiteVisitForm')
        .addEventListener('submit', async function (event) {
            event.preventDefault();

            const id = document.getElementById('completeSiteVisitId').value;

            const payload = {
                feedback: document.getElementById('siteVisitFeedback').value,
                outcome: document.getElementById('siteVisitOutcome').value,
                internal_notes: document.getElementById('siteVisitCompletionNotes').value
            };

            try {
                await AdminAPI.patch(`${baseUrl}/${id}/complete`, payload);
                completeModal.hide();
                showFeedback('Visit completed successfully.');
                await loadVisits();
            } catch (error) {
                showFeedback(error.message || 'Unable to complete visit.', 'danger');
            }
        });

    document.getElementById('cancelSiteVisitForm')
        .addEventListener('submit', async function (event) {
            event.preventDefault();

            const id = document.getElementById('cancelSiteVisitId').value;
            const reason = document.getElementById('siteVisitCancellationReason').value;

            try {
                await AdminAPI.patch(`${baseUrl}/${id}/cancel`, {
                    cancellation_reason: reason
                });

                cancelModal.hide();
                showFeedback('Visit cancelled successfully.');
                await loadVisits();
            } catch (error) {
                showFeedback(error.message || 'Unable to cancel visit.', 'danger');
            }
        });

    loadOptions().then(loadVisits);
});