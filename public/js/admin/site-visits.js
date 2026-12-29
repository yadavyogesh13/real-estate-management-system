
document.addEventListener('DOMContentLoaded', function () {

    const tableBody = document.getElementById('siteVisitTableBody');

    if (!tableBody) {
        return;
    }

    const searchInput = document.getElementById('visitSearch');
    const statusFilter = document.getElementById('visitStatusFilter');
    const dateFrom = document.getElementById('visitDateFrom');
    const dateTo = document.getElementById('visitDateTo');
    const perPage = document.getElementById('visitPerPage');
    const pagination = document.getElementById('visitPagination');
    const paginationInfo = document.getElementById('visitPaginationInfo');

    let currentVisits = [];
    let currentPage = 1;
    let searchTimer = null;

    /**
     * Escape values before inserting them into HTML.
     */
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

    /**
     * Convert status into a readable badge.
     */
    function statusBadge(status) {

        const labels = {
            scheduled: 'Scheduled',
            confirmed: 'Confirmed',
            rescheduled: 'Rescheduled',
            completed: 'Completed',
            cancelled: 'Cancelled',
            no_show: 'No Show'
        };

        const classes = {
            scheduled: 'bg-primary',
            confirmed: 'bg-info text-dark',
            rescheduled: 'bg-warning text-dark',
            completed: 'bg-success',
            cancelled: 'bg-danger',
            no_show: 'bg-secondary'
        };

        const label = labels[status] || status;
        const badgeClass = classes[status] || 'bg-secondary';

        return `<span class="badge ${badgeClass}">
            ${escapeHtml(label)}
        </span>`;
    }

    /**
     * Load dashboard statistics.
     */
    async function loadStatistics() {

        try {
            const response = await AdminAPI.get(
                window.SITE_VISIT_URLS.statistics
            );

            if (!response.success) {
                throw new Error(response.message || 'Unable to load statistics.');
            }

            const stats = response.data;

            document.getElementById('totalVisits').textContent = stats.total ?? 0;
            document.getElementById('scheduledVisits').textContent = stats.scheduled ?? 0;
            document.getElementById('completedVisits').textContent = stats.completed ?? 0;
            document.getElementById('cancelledVisits').textContent = stats.cancelled ?? 0;
            document.getElementById('todayVisits').textContent = stats.today ?? 0;

        } catch (error) {
            console.error('Site visit statistics error:', error);
        }
    }

    /**
     * Build listing query parameters.
     */
    function getFilters(page = 1) {

        const params = new URLSearchParams();

        params.set('page', page);
        params.set('per_page', perPage.value);

        if (searchInput.value.trim()) {
            params.set('search', searchInput.value.trim());
        }

        if (statusFilter.value) {
            params.set('status', statusFilter.value);
        }

        if (dateFrom.value) {
            params.set('date_from', dateFrom.value);
        }

        if (dateTo.value) {
            params.set('date_to', dateTo.value);
        }

        return params.toString();
    }

    /**
     * Render visit records.
     */
    function renderVisits(visits, meta) {

        if (!visits.length) {
            tableBody.innerHTML = `
                <tr>
                    <td colspan="7" class="text-center text-muted py-4">
                        No site visits found.
                    </td>
                </tr>
            `;

            return;
        }

        tableBody.innerHTML = visits.map((visit, index) => {

            const rowNumber =
                (meta.current_page - 1) * meta.per_page + index + 1;

            return `
                <tr>
                    <td>${rowNumber}</td>

                    <td>
                        <strong>${escapeHtml(visit.lead?.name)}</strong>
                        <br>
                        <small class="text-muted">
                            ${escapeHtml(visit.lead?.phone)}
                        </small>
                    </td>

                    <td>
                        <strong>${escapeHtml(visit.property?.title)}</strong>
                        <br>
                        <small class="text-muted">
                            ${escapeHtml(visit.property?.property_code)}
                        </small>
                    </td>

                    <td>${escapeHtml(visit.scheduled_at)}</td>

                    <td>${escapeHtml(visit.assigned_user?.name)}</td>

                    <td>${statusBadge(visit.status)}</td>

                    <td>${escapeHtml(visit.meeting_point || 'N/A')}</td>
                    
                    <td>
                        ${
                            ['scheduled', 'confirmed', 'rescheduled'].includes(visit.status)
                            ? `
                                ${
                                    window.CAN_RESCHEDULE_SITE_VISIT
                                    ? `<button type="button"
                                            class="btn btn-sm btn-outline-warning reschedule-site-visit mb-1"
                                            data-id="${visit.id}">
                                        <i class="bi bi-calendar-event"></i>
                                        Reschedule
                                    </button>`
                                    : ''
                                }

                                ${
                                    window.CAN_ASSIGN_SITE_VISIT
                                    ? `<button type="button"
                                            class="btn btn-sm btn-outline-info reassign-site-visit mb-1"
                                            data-id="${visit.id}">
                                        <i class="bi bi-person"></i>
                                        Reassign
                                    </button>`
                                    : ''
                                }

                                ${
                                    window.CAN_UPDATE_SITE_VISIT
                                    ? `<button type="button"
                                            class="btn btn-sm btn-outline-primary edit-site-visit mb-1"
                                            data-id="${visit.id}">
                                        <i class="bi bi-pencil"></i>
                                        Edit
                                    </button>`
                                    : ''
                                }

                                ${
                                    window.CAN_COMPLETE_SITE_VISIT
                                    ? `<button type="button"
                                            class="btn btn-sm btn-outline-success complete-site-visit mb-1"
                                            data-id="${visit.id}">
                                        <i class="bi bi-check-circle"></i>
                                        Complete
                                    </button>`
                                    : ''
                                }

                                ${
                                    window.CAN_MARK_NO_SHOW
                                    ? `<button type="button"
                                            class="btn btn-sm btn-outline-secondary no-show-site-visit mb-1"
                                            data-id="${visit.id}">
                                        <i class="bi bi-person-x"></i>
                                        No-Show
                                    </button>`
                                    : ''
                                }

                                ${
                                    window.CAN_CANCEL_SITE_VISIT
                                    ? `<button type="button"
                                            class="btn btn-sm btn-outline-danger cancel-site-visit mb-1"
                                            data-id="${visit.id}">
                                        <i class="bi bi-x-circle"></i>
                                        Cancel
                                    </button>`
                                    : ''
                                }
                            `
                            : '<span class="text-muted">Closed</span>'
                        }
                    </td>

                </tr>
            `;

        }).join('');
    }

    /**
     * Render pagination.
     */
    function renderPagination(meta) {

        pagination.innerHTML = '';

        if (!meta || meta.last_page <= 1) {
            return;
        }

        const current = meta.current_page;
        const last = meta.last_page;

        function addPage(label, page, disabled = false, active = false) {

            const li = document.createElement('li');

            li.className = `page-item
                ${disabled ? 'disabled' : ''}
                ${active ? 'active' : ''}`;

            const button = document.createElement('button');

            button.type = 'button';
            button.className = 'page-link';
            button.textContent = label;
            button.disabled = disabled;

            button.addEventListener('click', function () {
                loadVisits(page);
            });

            li.appendChild(button);
            pagination.appendChild(li);
        }

        addPage('Previous', current - 1, current === 1);

        for (let page = 1; page <= last; page++) {

            if (
                page === 1 ||
                page === last ||
                Math.abs(page - current) <= 2
            ) {
                addPage(String(page), page, false, page === current);
            }
        }

        addPage('Next', current + 1, current === last);
    }

    /**
     * Load site visits from the server.
     */
    async function loadVisits(page = 1) {

        currentPage = page;

        tableBody.innerHTML = `
            <tr>
                <td colspan="7" class="text-center py-4">
                    <div class="spinner-border spinner-border-sm"></div>
                    Loading site visits...
                </td>
            </tr>
        `;

        try {

            const url = window.SITE_VISIT_URLS.data + '?' + getFilters(page);

            const response = await AdminAPI.get(url);

            if (!response.success) {
                throw new Error(response.message || 'Unable to load site visits.');
            }

            currentVisits = response.data;

            renderVisits(response.data, response.meta);

            const meta = response.meta;

            paginationInfo.textContent =
                `Showing ${meta.from ?? 0} to ${meta.to ?? 0} of ${meta.total} records`;

            renderPagination(meta);

        } catch (error) {

            console.error('Site visit listing error:', error);

            tableBody.innerHTML = `
                <tr>
                    <td colspan="7" class="text-center text-danger py-4">
                        ${escapeHtml(error.message || 'Failed to load site visits.')}
                    </td>
                </tr>
            `;

            pagination.innerHTML = '';
            paginationInfo.textContent = 'Unable to load records.';
        }
    }

    /**
     * Search with debounce.
     */
    searchInput.addEventListener('input', function () {

        clearTimeout(searchTimer);

        searchTimer = setTimeout(function () {
            loadVisits(1);
        }, 400);
    });

    /**
     * Filter events.
     */
    statusFilter.addEventListener('change', () => loadVisits(1));
    dateFrom.addEventListener('change', () => loadVisits(1));
    dateTo.addEventListener('change', () => loadVisits(1));
    perPage.addEventListener('change', () => loadVisits(1));

    /**
     * Reset all filters.
     */
    document.getElementById('resetVisitFilters')
        .addEventListener('click', function () {

            searchInput.value = '';
            statusFilter.value = '';
            dateFrom.value = '';
            dateTo.value = '';
            perPage.value = '10';

            loadVisits(1);
        });

    // Initial page load.
    loadStatistics();
    loadVisits(currentPage);
    

    // =============================================
    // Schedule and Edit Site Visits
    // =============================================

    const siteVisitModalElement = document.getElementById('siteVisitModal');
    const siteVisitForm = document.getElementById('siteVisitForm');

    const siteVisitModal = siteVisitModalElement
        ? new bootstrap.Modal(siteVisitModalElement)
        : null;

    const siteVisitId = document.getElementById('siteVisitId');
    const siteVisitModalLabel = document.getElementById('siteVisitModalLabel');
    const saveSiteVisitBtn = document.getElementById('saveSiteVisitBtn');
    const scheduleFields = document.getElementById('scheduleFields');
    const formError = document.getElementById('siteVisitFormError');

    const leadSelect = document.getElementById('visitLead');
    const propertySelect = document.getElementById('visitProperty');
    const agentSelect = document.getElementById('visitAgent');

    let visitOptionsLoaded = false;

    /**
     * Show form errors.
     */
    function showFormError(message) {
        formError.textContent = message;
        formError.classList.remove('d-none');
    }

    /**
     * Reset form errors.
     */
    function clearFormError() {
        formError.textContent = '';
        formError.classList.add('d-none');
    }

    /**
     * Load dropdown options.
     */
    async function loadVisitOptions() {

        if (visitOptionsLoaded) {
            return;
        }

        const response = await AdminAPI.get(
            window.SITE_VISIT_URLS.options
        );

        if (!response.success) {
            throw new Error(response.message || 'Unable to load options.');
        }

        const data = response.data;

        leadSelect.innerHTML = '<option value="">Select Lead</option>';

        data.leads.forEach(lead => {
            leadSelect.add(new Option(
                `${lead.name} (${lead.phone || 'No phone'})`,
                lead.id
            ));
        });

        propertySelect.innerHTML =
            '<option value="">Select Property</option>';

        data.properties.forEach(property => {
            propertySelect.add(new Option(
                `${property.title} (${property.property_code || 'N/A'})`,
                property.id
            ));
        });

        agentSelect.innerHTML = '<option value="">Unassigned</option>';

        data.agents.forEach(agent => {
            agentSelect.add(new Option(agent.name, agent.id));
        });

        visitOptionsLoaded = true;
    }

    /**
     * Reset modal for a new visit.
     */
    function openCreateVisitModal() {

        if (!siteVisitModal) return;

        siteVisitForm.reset();
        siteVisitId.value = '';

        clearFormError();

        siteVisitModalLabel.textContent = 'Schedule Site Visit';
        saveSiteVisitBtn.textContent = 'Schedule Visit';

        scheduleFields.classList.remove('d-none');

        [leadSelect, propertySelect,
        document.getElementById('visitScheduledAt')].forEach(input => {
            input.disabled = false;
            input.required = true;
        });

        document.getElementById('visitLead').disabled = false;
        document.getElementById('visitProperty').disabled = false;

        siteVisitModal.show();

        loadVisitOptions().catch(error => {
            showFormError(error.message);
        });
    }

    /**
     * Open existing visit for editing.
     */
    async function openEditVisitModal(id) {

        if (!siteVisitModal) return;

        try {

            clearFormError();

            await loadVisitOptions();

            const visit = currentVisits.find(item => Number(item.id) === Number(id));

            if (!visit) {
                throw new Error('Site visit record not found. Refresh the listing.');
            }

            siteVisitForm.reset();

            siteVisitId.value = visit.id;

            siteVisitModalLabel.textContent = 'Edit Site Visit';
            saveSiteVisitBtn.textContent = 'Update Visit';

            // Do not allow changing lead/property during a normal edit.
            scheduleFields.classList.add('d-none');

            [leadSelect, propertySelect,
            document.getElementById('visitScheduledAt')].forEach(input => {
                input.disabled = true;
                input.required = false;
            });

            document.getElementById('visitMeetingPoint').value =
                visit.meeting_point || '';

            document.getElementById('visitCustomerNotes').value =
                visit.customer_notes || '';

            document.getElementById('visitInternalNotes').value =
                visit.internal_notes || '';

            siteVisitModal.show();

        } catch (error) {
            alert(error.message || 'Unable to open site visit.');
        }
    }

    /**
     * Schedule button.
     */
    const addSiteVisitBtn = document.getElementById('addSiteVisitBtn');

    if (addSiteVisitBtn) {
        addSiteVisitBtn.addEventListener('click', openCreateVisitModal);
    }

    /**
     * Edit button using event delegation.
     */
    tableBody.addEventListener('click', function (event) {

        const button = event.target.closest('.edit-site-visit');

        if (!button) return;

        openEditVisitModal(button.dataset.id);
    });

    /**
     * Save or update site visit.
     */
    siteVisitForm.addEventListener('submit', async function (event) {

        event.preventDefault();

        clearFormError();

        const id = siteVisitId.value;
        const isEditing = Boolean(id);

        const payload = {
            meeting_point: document.getElementById('visitMeetingPoint').value,
            customer_notes: document.getElementById('visitCustomerNotes').value,
            internal_notes: document.getElementById('visitInternalNotes').value
        };

        if (!isEditing) {

            payload.lead_id = leadSelect.value;
            payload.property_id = propertySelect.value;
            payload.assigned_to = agentSelect.value || null;
            payload.scheduled_at = document.getElementById('visitScheduledAt').value;

            if (!payload.lead_id || !payload.property_id || !payload.scheduled_at) {
                showFormError('Please select a lead, property and visit date/time.');
                return;
            }
        }

        saveSiteVisitBtn.disabled = true;
        saveSiteVisitBtn.textContent = isEditing ? 'Updating...' : 'Scheduling...';

        try {

            let response;

            if (isEditing) {

                response = await AdminAPI.put(
                    `${window.SITE_VISIT_URLS.update}/${id}`,
                    payload
                );

            } else {

                response = await AdminAPI.post(
                    window.SITE_VISIT_URLS.store,
                    payload
                );
            }

            if (!response.success) {
                throw new Error(response.message || 'Unable to save site visit.');
            }

            siteVisitModal.hide();

            await Promise.all([
                loadVisits(1),
                loadStatistics()
            ]);

        } catch (error) {

            console.error('Save site visit error:', error);

            let message = error.message || 'Something went wrong.';

            // Laravel validation response support.
            if (error.errors) {
                message = Object.values(error.errors).flat().join('\n');
            }

            showFormError(message);

        } finally {

            saveSiteVisitBtn.disabled = false;
            saveSiteVisitBtn.textContent = isEditing
                ? 'Update Visit'
                : 'Schedule Visit';
        }
    });


    // =============================================
    // Reschedule and Reassign Site Visits
    // =============================================

    const rescheduleModalElement =
        document.getElementById('rescheduleVisitModal');

    const reassignModalElement =
        document.getElementById('reassignVisitModal');

    const rescheduleModal = rescheduleModalElement
        ? new bootstrap.Modal(rescheduleModalElement)
        : null;

    const reassignModal = reassignModalElement
        ? new bootstrap.Modal(reassignModalElement)
        : null;

    const rescheduleForm =
        document.getElementById('rescheduleVisitForm');

    const reassignForm =
        document.getElementById('reassignVisitForm');

    const reassignAgent =
        document.getElementById('reassignAgent');

    const rescheduleError =
        document.getElementById('rescheduleVisitError');

    const reassignError =
        document.getElementById('reassignVisitError');

    let reassignOptionsLoaded = false;

    /**
     * Show reschedule error.
     */
    function showRescheduleError(message) {
        rescheduleError.textContent = message;
        rescheduleError.classList.remove('d-none');
    }

    /**
     * Show reassignment error.
     */
    function showReassignError(message) {
        reassignError.textContent = message;
        reassignError.classList.remove('d-none');
    }

    /**
     * Load agents for reassignment.
     */
    async function loadReassignAgents() {

        if (reassignOptionsLoaded) return;

        const response = await AdminAPI.get(
            window.SITE_VISIT_URLS.options
        );

        if (!response.success) {
            throw new Error(response.message || 'Unable to load agents.');
        }

        reassignAgent.innerHTML = '<option value="">Select Agent</option>';

        response.data.agents.forEach(agent => {
            reassignAgent.add(new Option(agent.name, agent.id));
        });

        reassignOptionsLoaded = true;
    }

    /**
     * Open reschedule modal.
     */
    function openRescheduleModal(id) {

        const visit = currentVisits.find(
            item => Number(item.id) === Number(id)
        );

        if (!visit) {
            alert('Site visit not found. Refresh the listing.');
            return;
        }

        document.getElementById('rescheduleVisitId').value = visit.id;

        document.getElementById('rescheduleDateTime').value = visit.scheduled_at_input || '';

        rescheduleError.textContent = '';
        rescheduleError.classList.add('d-none');

        rescheduleModal.show();
    }

    /**
     * Open reassign modal.
     */
    async function openReassignModal(id) {

        const visit = currentVisits.find(
            item => Number(item.id) === Number(id)
        );

        if (!visit) {
            alert('Site visit not found. Refresh the listing.');
            return;
        }

        try {

            await loadReassignAgents();

            document.getElementById('reassignVisitId').value = visit.id;

            reassignAgent.value =
                visit.assigned_user?.id || '';

            reassignError.textContent = '';
            reassignError.classList.add('d-none');

            reassignModal.show();

        } catch (error) {
            alert(error.message || 'Unable to load agents.');
        }
    }

    /**
     * Handle action buttons.
     */
    tableBody.addEventListener('click', function (event) {

        const rescheduleButton =
            event.target.closest('.reschedule-site-visit');

        const reassignButton =
            event.target.closest('.reassign-site-visit');

        if (rescheduleButton) {
            openRescheduleModal(rescheduleButton.dataset.id);
        }

        if (reassignButton) {
            openReassignModal(reassignButton.dataset.id);
        }
    });

    /**
     * Submit reschedule request.
     */
    rescheduleForm.addEventListener('submit', async function (event) {

        event.preventDefault();

        const id = document.getElementById('rescheduleVisitId').value;

        const scheduledAt =
            document.getElementById('rescheduleDateTime').value;

        const button = document.getElementById('saveRescheduleBtn');

        if (!scheduledAt) {
            showRescheduleError('Please select a new date and time.');
            return;
        }

        button.disabled = true;
        button.textContent = 'Rescheduling...';

        try {

            const response = await AdminAPI.patch(
                `${window.SITE_VISIT_URLS.reschedule}/${id}/reschedule`,
                { scheduled_at: scheduledAt }
            );

            if (!response.success) {
                throw new Error(response.message || 'Unable to reschedule visit.');
            }

            rescheduleModal.hide();

            await Promise.all([
                loadVisits(currentPage),
                loadStatistics()
            ]);

        } catch (error) {

            let message = error.message || 'Unable to reschedule visit.';

            if (error.errors) {
                message = Object.values(error.errors).flat().join('\n');
            }

            showRescheduleError(message);

        } finally {

            button.disabled = false;
            button.textContent = 'Reschedule Visit';
        }
    });

    /**
     * Submit reassignment request.
     */
    reassignForm.addEventListener('submit', async function (event) {

        event.preventDefault();

        const id = document.getElementById('reassignVisitId').value;
        const assignedTo = reassignAgent.value;

        const button = document.getElementById('saveReassignBtn');

        if (!assignedTo) {
            showReassignError('Please select an agent.');
            return;
        }

        button.disabled = true;
        button.textContent = 'Reassigning...';

        try {

            const response = await AdminAPI.patch(
                `${window.SITE_VISIT_URLS.assign}/${id}/assign`,
                { assigned_to: assignedTo }
            );

            if (!response.success) {
                throw new Error(response.message || 'Unable to reassign visit.');
            }

            reassignModal.hide();

            await loadVisits(currentPage);

        } catch (error) {

            let message = error.message || 'Unable to reassign visit.';

            if (error.errors) {
                message = Object.values(error.errors).flat().join('\n');
            }

            showReassignError(message);

        } finally {

            button.disabled = false;
            button.textContent = 'Reassign Visit';
        }
    });


    // =============================================
    // Complete, No-Show and Cancel Site Visits
    // =============================================

    const completeModalElement =
        document.getElementById('completeVisitModal');

    const noShowModalElement =
        document.getElementById('noShowVisitModal');

    const cancelModalElement =
        document.getElementById('cancelVisitModal');

    const completeModal = completeModalElement
        ? new bootstrap.Modal(completeModalElement)
        : null;

    const noShowModal = noShowModalElement
        ? new bootstrap.Modal(noShowModalElement)
        : null;

    const cancelModal = cancelModalElement
        ? new bootstrap.Modal(cancelModalElement)
        : null;

    const completeForm = document.getElementById('completeVisitForm');
    const cancelForm = document.getElementById('cancelVisitForm');

    const completeError = document.getElementById('completeVisitError');
    const noShowError = document.getElementById('noShowVisitError');
    const cancelError = document.getElementById('cancelVisitError');

    /**
     * Display an error in a modal.
     */
    function displayVisitActionError(element, message) {
        element.textContent = message;
        element.classList.remove('d-none');
    }

    /**
     * Hide an error.
     */
    function clearVisitActionError(element) {
        element.textContent = '';
        element.classList.add('d-none');
    }

    /**
     * Find visit from currently loaded records.
     */
    function findCurrentVisit(id) {
        return currentVisits.find(
            visit => Number(visit.id) === Number(id)
        );
    }

    /**
     * Handle action buttons using event delegation.
     */
    tableBody.addEventListener('click', function (event) {

        const completeButton =
            event.target.closest('.complete-site-visit');

        const noShowButton =
            event.target.closest('.no-show-site-visit');

        const cancelButton =
            event.target.closest('.cancel-site-visit');

        if (completeButton) {

            const visit = findCurrentVisit(completeButton.dataset.id);

            if (!visit) {
                alert('Site visit not found. Refresh the listing.');
                return;
            }

            completeForm.reset();

            document.getElementById('completeVisitId').value = visit.id;

            clearVisitActionError(completeError);

            completeModal.show();
        }

        if (noShowButton) {

            const visit = findCurrentVisit(noShowButton.dataset.id);

            if (!visit) {
                alert('Site visit not found. Refresh the listing.');
                return;
            }

            document.getElementById('noShowVisitId').value = visit.id;

            clearVisitActionError(noShowError);

            noShowModal.show();
        }

        if (cancelButton) {

            const visit = findCurrentVisit(cancelButton.dataset.id);

            if (!visit) {
                alert('Site visit not found. Refresh the listing.');
                return;
            }

            cancelForm.reset();

            document.getElementById('cancelVisitId').value = visit.id;

            clearVisitActionError(cancelError);

            cancelModal.show();
        }
    });

    /**
     * Complete visit.
     */
    completeForm.addEventListener('submit', async function (event) {

        event.preventDefault();

        const id = document.getElementById('completeVisitId').value;

        const button = document.getElementById('saveCompleteVisitBtn');

        const payload = {
            outcome: document.getElementById('completeVisitOutcome').value,
            feedback: document.getElementById('completeVisitFeedback').value,
            internal_notes: document.getElementById('completeVisitNotes').value
        };

        if (!payload.outcome) {
            displayVisitActionError(
                completeError,
                'Please select the visit outcome.'
            );
            return;
        }

        button.disabled = true;
        button.textContent = 'Completing...';

        try {

            const response = await AdminAPI.patch(
                `${window.SITE_VISIT_URLS.complete}/${id}/complete`,
                payload
            );

            if (!response.success) {
                throw new Error(response.message || 'Unable to complete visit.');
            }

            completeModal.hide();

            await Promise.all([
                loadVisits(currentPage),
                loadStatistics()
            ]);

        } catch (error) {

            let message = error.message || 'Unable to complete visit.';

            if (error.errors) {
                message = Object.values(error.errors).flat().join('\n');
            }

            displayVisitActionError(completeError, message);

        } finally {

            button.disabled = false;
            button.textContent = 'Complete Visit';
        }
    });

    /**
     * Mark visit as no-show.
     */
    document.getElementById('confirmNoShowBtn').addEventListener('click', async function () {

        const id = document.getElementById('noShowVisitId').value;

        const button = this;

        button.disabled = true;
        button.textContent = 'Updating...';

        try {

            const response = await AdminAPI.patch(
                `${window.SITE_VISIT_URLS.noShow}/${id}/no-show`,
                {}
            );

            if (!response.success) {
                throw new Error(response.message || 'Unable to update visit.');
            }

            noShowModal.hide();

            await Promise.all([
                loadVisits(currentPage),
                loadStatistics()
            ]);

        } catch (error) {

            displayVisitActionError(
                noShowError,
                error.message || 'Unable to mark visit as no-show.'
            );

        } finally {

            button.disabled = false;
            button.textContent = 'Confirm No-Show';
        }
    });

    /**
     * Cancel visit.
     */
    cancelForm.addEventListener('submit', async function (event) {

        event.preventDefault();

        const id = document.getElementById('cancelVisitId').value;

        const reason = document.getElementById('cancelVisitReason').value.trim();

        const button = document.getElementById('saveCancelVisitBtn');

        if (reason.length < 3) {
            displayVisitActionError(
                cancelError,
                'Please enter a cancellation reason of at least 3 characters.'
            );
            return;
        }

        button.disabled = true;
        button.textContent = 'Cancelling...';

        try {

            const response = await AdminAPI.patch(
                `${window.SITE_VISIT_URLS.cancel}/${id}/cancel`,
                { cancellation_reason: reason }
            );

            if (!response.success) {
                throw new Error(response.message || 'Unable to cancel visit.');
            }

            cancelModal.hide();

            await Promise.all([
                loadVisits(currentPage),
                loadStatistics()
            ]);

        } catch (error) {

            let message = error.message || 'Unable to cancel visit.';

            if (error.errors) {
                message = Object.values(error.errors).flat().join('\n');
            }

            displayVisitActionError(cancelError, message);

        } finally {

            button.disabled = false;
            button.textContent = 'Cancel Visit';
        }
    });


});
