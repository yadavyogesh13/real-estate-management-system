
document.addEventListener('DOMContentLoaded', async function () {

    const API_URL = '/admin/leads';

    let currentPage = 1;
    let searchTimeout = null;

    const elements = {
        search: document.getElementById('leadSearch'),
        status: document.getElementById('leadStatusFilter'),
        source: document.getElementById('leadSourceFilter'),
        priority: document.getElementById('leadPriorityFilter'),
        agent: document.getElementById('leadAgentFilter'),
        listingType: document.getElementById('leadListingTypeFilter'),
        category: document.getElementById('leadCategory'),
        location: document.getElementById('leadLocation'),
        dateFrom: document.getElementById('leadDateFrom'),
        dateTo: document.getElementById('leadDateTo'),
        perPage: document.getElementById('leadPerPage'),
        table: document.getElementById('leadTableBody'),
        pagination: document.getElementById('leadPagination'),
        paginationInfo: document.getElementById('leadPaginationInfo')
    };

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

    function showToast(message, type = 'danger') {
        const toastElement = document.getElementById('leadToast');
        const messageElement = document.getElementById('leadToastMessage');

        if (!toastElement || !messageElement) {
            console.error(message);
            return;
        }

        const allowedTypes = ['success', 'danger', 'warning', 'info'];
        const toastType = allowedTypes.includes(type) ? type : 'danger';

        toastElement.className =
            `toast align-items-center border-0 text-bg-${toastType}`;

        messageElement.textContent = message;

        if (window.bootstrap?.Toast) {
            bootstrap.Toast.getOrCreateInstance(toastElement).show();
        } else {
            console.error('Bootstrap Toast JavaScript is not loaded.');
        }
    }

    function formatLabel(value) {
        if (!value) return '—';

        return String(value)
            .replaceAll('_', ' ')
            .replace(/\b\w/g, char => char.toUpperCase());
    }

    function formatCurrency(value) {
        if (value === null || value === undefined || value === '') {
            return 'Not specified';
        }

        return '₹' + Number(value).toLocaleString('en-IN', {
            maximumFractionDigits: 0
        });
    }

    function formatBudget(lead) {
        const min = lead.budget_min;
        const max = lead.budget_max;

        if (min && max) {
            return `${formatCurrency(min)} - ${formatCurrency(max)}`;
        }

        if (min) return `From ${formatCurrency(min)}`;
        if (max) return `Up to ${formatCurrency(max)}`;

        return 'Not specified';
    }

    function formatDate(date) {
        if (!date) return '—';

        const parsedDate = new Date(date);

        if (Number.isNaN(parsedDate.getTime())) {
            return '—';
        }

        return parsedDate.toLocaleDateString('en-IN', {
            day: '2-digit',
            month: 'short',
            year: 'numeric'
        });
    }

    function renderStatistics(stats = {}) {
        document.getElementById('totalLeads').textContent =
            stats.total ?? 0;

        document.getElementById('newLeads').textContent =
            stats.new ?? 0;

        document.getElementById('qualifiedLeads').textContent =
            stats.qualified ?? 0;

        document.getElementById('convertedLeads').textContent =
            stats.converted ?? 0;

        document.getElementById('lostLeads').textContent =
            stats.lost ?? 0;
    }

    function renderLeads(leads) {
        if (!elements.table) return;

        if (!leads || leads.length === 0) {
            elements.table.innerHTML = `
                <tr>
                    <td colspan="10" class="text-center py-5">
                        <i class="bi bi-inbox fs-2 text-muted"></i>
                        <p class="text-muted mb-0 mt-2">
                            No leads found.
                        </p>
                    </td>
                </tr>
            `;
            return;
        }

        elements.table.innerHTML = leads.map(lead => {

            const status = String(lead.status || 'new').toLowerCase();
            const priority = String(lead.priority || 'medium').toLowerCase();

            return `
                <tr>
                    <td>
                        <input
                            type="checkbox"
                            class="form-check-input lead-row-checkbox"
                            value="${lead.id}"
                            aria-label="Select lead ${lead.id}"
                        >
                    </td>
                    <td>
                        <div class="lead-customer-name">
                            ${escapeHtml(lead.name)}
                        </div>
                        <div class="lead-customer-email">
                            ${escapeHtml(lead.email || '')}
                        </div>
                    </td>

                    <td>${escapeHtml(lead.phone || '—')}</td>

                    <td>${escapeHtml(formatLabel(lead.source))}</td>

                    <td>${escapeHtml(formatBudget(lead))}</td>

                    <td>
                        ${escapeHtml(lead.preferred_location_name || '—')}
                    </td>

                    <td>
                        ${escapeHtml(lead.assigned_agent_name || 'Unassigned')}
                    </td>

                    <td>
                        <span class="lead-priority lead-priority-${escapeHtml(priority)}">
                            ${escapeHtml(formatLabel(priority))}
                        </span>
                    </td>

                    <td>
                        <span class="lead-status lead-status-${escapeHtml(status)}">
                            ${escapeHtml(formatLabel(status))}
                        </span>
                    </td>

                    <td>${escapeHtml(formatDate(lead.created_at))}</td>

                    <td class="text-end">
                        ${window.CAN_UPDATE_LEADS ? `<button type="button"
                                class="btn btn-sm btn-outline-primary edit-lead-btn"
                                data-id="${Number(lead.id)}"
                                title="Edit Lead">
                            <i class="bi bi-pencil"></i>
                        </button>` : ''}
                        <a href="/admin/leads/${Number(lead.id)}/view"
                        class="btn btn-sm btn-outline-info"
                        title="View Lead">
                            <i class="bi bi-eye"></i>
                        </a>
                    </td>
                </tr>
            `;
        }).join('');
    }

    function renderPagination(meta) {
        if (!elements.pagination) return;

        const current = Number(meta.current_page || 1);
        const last = Number(meta.last_page || 1);

        let html = '';

        html += `
            <li class="page-item ${current <= 1 ? 'disabled' : ''}">
                <button class="page-link" data-page="${current - 1}">
                    Previous
                </button>
            </li>
        `;

        const start = Math.max(1, current - 2);
        const end = Math.min(last, current + 2);

        if (start > 1) {
            html += `
                <li class="page-item">
                    <button class="page-link" data-page="1">1</button>
                </li>
            `;

            if (start > 2) {
                html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
            }
        }

        for (let page = start; page <= end; page++) {
            html += `
                <li class="page-item ${page === current ? 'active' : ''}">
                    <button class="page-link" data-page="${page}">
                        ${page}
                    </button>
                </li>
            `;
        }

        if (end < last) {
            if (end < last - 1) {
                html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
            }

            html += `
                <li class="page-item">
                    <button class="page-link" data-page="${last}">
                        ${last}
                    </button>
                </li>
            `;
        }

        html += `
            <li class="page-item ${current >= last ? 'disabled' : ''}">
                <button class="page-link" data-page="${current + 1}">
                    Next
                </button>
            </li>
        `;

        elements.pagination.innerHTML = html;
    }

    function renderPaginationInfo(meta) {
        if (!elements.paginationInfo) return;

        elements.paginationInfo.textContent =
            `Showing ${meta.from ?? 0} to ${meta.to ?? 0} of ${meta.total ?? 0} leads`;
    }

    function getFilters() {
        const params = new URLSearchParams();

        params.set('page', currentPage);
        params.set('per_page', elements.perPage?.value || 10);

        const requestedEditLead = new URLSearchParams(window.location.search).get('editLead');
        if (requestedEditLead) params.set('lead_id', requestedEditLead);

        const filters = {
            search: elements.search?.value.trim(),
            status: elements.status?.value,
            source: elements.source?.value,
            priority: elements.priority?.value,
            assigned_to: elements.agent?.value,
            listing_type: elements.listingType?.value,
            date_from: elements.dateFrom?.value,
            date_to: elements.dateTo?.value
        };

        Object.entries(filters).forEach(([key, value]) => {
            if (value) params.set(key, value);
        });

        return params.toString();
    }

    async function loadLeads() {
        try {
            elements.table.innerHTML = `
                <tr>
                    <td colspan="10" class="text-center py-5">
                        <div class="spinner-border spinner-border-sm text-primary"></div>
                        <p class="text-muted mt-2 mb-0">Loading leads...</p>
                    </td>
                </tr>
            `;

            const response = await AdminAPI.get(
                `${API_URL}/data?${getFilters()}`
            );

            if (!response.success) {
                throw new Error(response.message || 'Unable to load leads.');
            }

            renderLeads(response.data || []);
            renderStatistics(response.statistics || {});
            renderPagination(response.meta || {});
            renderPaginationInfo(response.meta || {});

        } catch (error) {
            console.error('Lead loading error:', error);

            elements.table.innerHTML = `
                <tr>
                    <td colspan="10" class="text-center text-danger py-5">
                        Unable to load leads. Please try again.
                    </td>
                </tr>
            `;

            showToast(error.message || 'Unable to load leads.');
        }
    }

    function appendOptions(select, items, placeholder, valueKey, labelKey) {
        if (!select) return;

        select.innerHTML = `<option value="">${escapeHtml(placeholder)}</option>`;

        items.forEach(item => {
            const value = item[valueKey];
            const label = item[labelKey];

            select.insertAdjacentHTML(
                'beforeend',
                `<option value="${escapeHtml(value)}">${escapeHtml(label)}</option>`
            );
        });
    }

    async function loadLeadOptions() {
        try {
            const response = await AdminAPI.get(`${API_URL}/options`);

            if (!response.success) {
                throw new Error(response.message || 'Unable to load filter options.');
            }

            const data = response.data || {};

            appendOptions(
                elements.agent,
                data.agents || [],
                'All Agents',
                'id',
                'name'
            );

            appendOptions(
                elements.category,
                data.categories || [],
                'Select Category',
                'id',
                'name'
            );

            appendOptions(
                elements.location,
                data.locations || [],
                'Select Location',
                'id',
                'name'
            );

            appendOptions(
                elements.status,
                data.statuses || [],
                'All Statuses',
                'value',
                'label'
            );

            appendOptions(
                elements.source,
                (data.sources || []).map(value => ({
                    value,
                    label: formatLabel(value)
                })),
                'All Sources',
                'value',
                'label'
            );

            appendOptions(
                elements.priority,
                (data.priorities || []).map(value => ({
                    value,
                    label: formatLabel(value)
                })),
                'All Priorities',
                'value',
                'label'
            );

        } catch (error) {
            console.error('Lead options error:', error);
            showToast(error.message || 'Unable to load filter options.');
        }
    }

    // Search with debounce.
    elements.search?.addEventListener('input', function () {
        clearTimeout(searchTimeout);

        searchTimeout = setTimeout(() => {
            currentPage = 1;
            loadLeads();
        }, 400);
    });

    // Apply filters.
    document.getElementById('applyLeadFilters')?.addEventListener('click', function () {
        currentPage = 1;
        loadLeads();
    });

    // Reset filters.
    document.getElementById('resetLeadFilters')?.addEventListener('click', function () {
        elements.search.value = '';
        elements.status.value = '';
        elements.source.value = '';
        elements.priority.value = '';
        elements.agent.value = '';
        elements.listingType.value = '';
        elements.dateFrom.value = '';
        elements.dateTo.value = '';
        elements.perPage.value = '10';

        currentPage = 1;
        loadLeads();
    });

    // Change pagination.
    elements.pagination?.addEventListener('click', function (event) {
        const button = event.target.closest('button[data-page]');

        if (!button) return;

        const page = Number(button.dataset.page);

        if (page < 1) return;

        currentPage = page;
        loadLeads();
    });

    // Refresh.
    document.getElementById('refreshLeadsBtn')?.addEventListener('click', function () {
        loadLeads();
    });

    // Per-page change.
    elements.perPage?.addEventListener('change', function () {
        currentPage = 1;
        loadLeads();
    });

    // ==========================================
    // ADD / EDIT LEAD FUNCTIONALITY
    // ==========================================

    const leadModalElement = document.getElementById('leadModal');
    const leadForm = document.getElementById('leadForm');
    const leadSaveButton = document.getElementById('saveLeadBtn');

    const leadModal = leadModalElement && window.bootstrap?.Modal
        ? bootstrap.Modal.getOrCreateInstance(leadModalElement)
        : null;


    // Clear previous validation errors.
    function clearLeadErrors() {
        if (!leadForm) return;

        leadForm.querySelectorAll('.is-invalid').forEach(input => {
            input.classList.remove('is-invalid');
        });

        leadForm.querySelectorAll('.invalid-feedback').forEach(error => {
            error.textContent = '';
        });
    }


    // Display Laravel validation errors.
    function displayLeadErrors(errors = {}) {
        clearLeadErrors();

        Object.entries(errors).forEach(([field, messages]) => {

            const input = leadForm.querySelector(`[name="${field}"]`);

            if (!input) return;

            input.classList.add('is-invalid');

            const feedback = input.parentElement.querySelector('.invalid-feedback');

            if (feedback) {
                feedback.textContent = Array.isArray(messages)
                    ? messages[0]
                    : messages;
            }
        });
    }


    // Set save button loading state.
    function setLeadSaving(isSaving) {
        if (!leadSaveButton) return;

        leadSaveButton.disabled = isSaving;

        leadSaveButton.querySelector('.save-lead-text')
            ?.classList.toggle('d-none', isSaving);

        leadSaveButton.querySelector('.save-lead-loading')
            ?.classList.toggle('d-none', !isSaving);
    }


    // Reset the form.
    function resetLeadForm() {
        leadForm.reset();

        document.getElementById('leadId').value = '';

        document.getElementById('leadPriority').value = 'medium';

        clearLeadErrors();
    }


    // Fill form for editing.
    function fillLeadForm(lead) {

        const fields = {
            name: 'leadName',
            phone: 'leadPhone',
            email: 'leadEmail',
            alternate_phone: 'leadAlternatePhone',
            source: 'leadSource',
            priority: 'leadPriority',
            preferred_listing_type: 'leadPreferredListingType',
            message: 'leadMessage',
            budget_min: 'leadBudgetMin',
            budget_max: 'leadBudgetMax',
            preferred_category_id: 'leadCategory',
            preferred_location_id: 'leadLocation',
            preferred_bedrooms: 'leadBedrooms',
            preferred_area_min: 'leadAreaMin',
            preferred_area_max: 'leadAreaMax'
        };

        Object.entries(fields).forEach(([field, elementId]) => {

            const element = document.getElementById(elementId);

            if (element) {
                element.value = lead[field] ?? '';
            }
        });

        document.getElementById('leadId').value = lead.id;
    }


    // Open Add Lead modal.
    document.getElementById('addLeadBtn')?.addEventListener('click', function () {

        resetLeadForm();

        document.getElementById('leadModalLabel').textContent = 'Add New Lead';

        document.querySelector('.save-lead-text').innerHTML =
            '<i class="bi bi-check-circle me-1"></i> Save Lead';

        leadModal?.show();
    });


    // Open Edit Lead modal.
    elements.table?.addEventListener('click', async function (event) {

        const editButton = event.target.closest('.edit-lead-btn');

        if (!editButton) return;

        const leadId = editButton.dataset.id;

        if (!leadId) return;

        try {

            editButton.disabled = true;

            const response = await AdminAPI.get(
                `${API_URL}/${encodeURIComponent(leadId)}/edit-data`
            );

            if (!response.success) {
                throw new Error(response.message || 'Unable to fetch lead details.');
            }

            resetLeadForm();

            fillLeadForm(response.data);

            document.getElementById('leadModalLabel').textContent = 'Edit Lead';

            document.querySelector('.save-lead-text').innerHTML =
                '<i class="bi bi-check-circle me-1"></i> Update Lead';

            leadModal?.show();

        } catch (error) {

            console.error('Edit lead error:', error);

            showToast(error.message || 'Unable to open lead.');

        } finally {

            editButton.disabled = false;
        }
    });


    // Submit Add / Edit Lead form.
    leadForm?.addEventListener('submit', async function (event) {

        event.preventDefault();

        clearLeadErrors();

        const leadId = document.getElementById('leadId').value;

        const formData = new FormData(leadForm);
        const payload = {};

        formData.forEach((value, key) => {
            if (key !== 'lead_id') {
                payload[key] = value === '' ? null : value;
            }
        });

        const url = leadId
            ? `${API_URL}/${encodeURIComponent(leadId)}`
            : API_URL;

        try {

            setLeadSaving(true);

            const response = leadId
                ? await AdminAPI.put(url, payload)
                : await AdminAPI.post(url, payload);

            if (!response.success) {
                throw new Error(response.message || 'Unable to save lead.');
            }

            leadModal?.hide();

            showToast(
                response.message || 'Lead saved successfully.',
                'success'
            );

            currentPage = 1;

            await loadLeads();

        } catch (error) {

            console.error('Save lead error:', error);

            if (error.errors) {
                displayLeadErrors(error.errors);
            }

            showToast(
                error.message || 'Unable to save lead.',
                'danger'
            );

        } finally {

            setLeadSaving(false);
        }
    });


    // Clear form when modal closes.
    leadModalElement?.addEventListener('hidden.bs.modal', function () {
        resetLeadForm();
        setLeadSaving(false);
    });

    // Initial page load.
    await loadLeadOptions();
    await loadLeads();

    const editLeadId = new URLSearchParams(window.location.search).get('editLead');
    if (editLeadId && window.CAN_UPDATE_LEADS) {
        const editButton = elements.table?.querySelector(
            `.edit-lead-btn[data-id="${CSS.escape(editLeadId)}"]`
        );
        if (editButton) {
            editButton.click();
            window.history.replaceState({}, '', window.location.pathname);
        }
    }

    window.getFilters = getFilters;
    window.loadLeads = loadLeads;
});
