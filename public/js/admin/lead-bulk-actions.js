document.addEventListener('DOMContentLoaded', function () {
    const API_URL = '/admin/leads';

    const selectedCount = document.getElementById('selectedLeadCount');
    const selectAll = document.getElementById('selectAllLeads');

    const bulkAssignAgent = document.getElementById('bulkAssignAgent');
    const bulkAssignBtn = document.getElementById('bulkAssignBtn');

    const bulkStatus = document.getElementById('bulkStatus');
    const bulkStatusBtn = document.getElementById('bulkStatusBtn');

    const bulkPriority = document.getElementById('bulkPriority');
    const bulkPriorityBtn = document.getElementById('bulkPriorityBtn');

    const exportBtn = document.getElementById('exportLeadsBtn');

    const saveFilterName = document.getElementById('savedFilterName');
    const saveFilterBtn = document.getElementById('saveLeadFilterBtn');
    const savedFiltersSelect = document.getElementById('savedLeadFilters');
    const deleteSavedFilterBtn = document.getElementById('deleteSavedLeadFilterBtn');

    const STORAGE_KEY = 'admin_lead_saved_filters';

    function getSelectedLeadIds() {
        return Array.from(
            document.querySelectorAll('.lead-row-checkbox:checked')
        ).map(checkbox => Number(checkbox.value));
    }

    function updateSelectionUI() {
        const checkboxes = Array.from(
            document.querySelectorAll('.lead-row-checkbox')
        );

        const selected = getSelectedLeadIds();

        if (selectedCount) {
            selectedCount.textContent = selected.length;
        }

        // Disable bulk buttons if no leads are selected.
        [
            bulkAssignBtn,
            bulkStatusBtn,
            bulkPriorityBtn
        ].forEach(button => {
            if (button) {
                button.disabled = selected.length === 0;
            }
        });

        if (selectAll) {
            selectAll.checked =
                checkboxes.length > 0 &&
                checkboxes.every(checkbox => checkbox.checked);

            selectAll.indeterminate =
                selected.length > 0 &&
                selected.length < checkboxes.length;
        }
    }

    function clearSelection() {
        document.querySelectorAll('.lead-row-checkbox').forEach(checkbox => {
            checkbox.checked = false;
        });

        if (selectAll) {
            selectAll.checked = false;
            selectAll.indeterminate = false;
        }

        updateSelectionUI();
    }

    function showMessage(message, type = 'success') {
        // Reuse the existing Batch 23 toast.
        if (typeof showToast === 'function') {
            showToast(message, type);
            return;
        }

        // Fallback if showToast is scoped inside another JS file.
        alert(message);
    }

    async function sendBulkRequest(endpoint, payload) {
        const ids = getSelectedLeadIds();

        if (ids.length === 0) {
            showMessage('Please select at least one lead.', 'warning');
            return;
        }

        if (ids.length > 100) {
            showMessage('Please select no more than 100 leads at a time.', 'warning');
            return;
        }

        payload.lead_ids = ids;

        try {
            let response;

            if (typeof AdminAPI === 'undefined') {
                throw new Error('AdminAPI helper is not loaded.');
            }

            response = await AdminAPI.post(`${API_URL}${endpoint}`, payload);

            if (!response || response.success !== true) {
                throw new Error(response?.message || 'Unable to update selected leads.');
            }

            showMessage(response.message || 'Selected leads updated successfully.');

            clearSelection();

            // Refresh the existing listing.
            if (typeof loadLeads === 'function') {
                await loadLeads();
            } else {
                window.location.reload();
            }

        } catch (error) {
            showMessage(error.message || 'Something went wrong.', 'danger');
        }
    }

    // Select all leads on the currently displayed page.
    selectAll?.addEventListener('change', function () {
        document.querySelectorAll('.lead-row-checkbox').forEach(checkbox => {
            checkbox.checked = selectAll.checked;
        });

        updateSelectionUI();
    });

    // Event delegation: works when table rows are replaced by AJAX.
    document.addEventListener('change', function (event) {
        if (event.target.matches('.lead-row-checkbox')) {
            updateSelectionUI();
        }
    });

    // Bulk assignment.
    bulkAssignBtn?.addEventListener('click', function () {
        const assignedTo = bulkAssignAgent?.value;

        if (!assignedTo) {
            showMessage('Please select an agent.', 'warning');
            return;
        }

        sendBulkRequest('/bulk/assign', {
            assigned_to: assignedTo
        });
    });

    // Bulk status update.
    bulkStatusBtn?.addEventListener('click', function () {
        const status = bulkStatus?.value;

        if (!status) {
            showMessage('Please select a status.', 'warning');
            return;
        }

        sendBulkRequest('/bulk/status', { status });
    });

    // Bulk priority update.
    bulkPriorityBtn?.addEventListener('click', function () {
        const priority = bulkPriority?.value;

        if (!priority) {
            showMessage('Please select a priority.', 'warning');
            return;
        }

        sendBulkRequest('/bulk/priority', { priority });
    });

    // Load agents for bulk assignment.
    async function loadBulkAgents() {
        if (!bulkAssignAgent) {
            return;
        }

        try {
            const response = await AdminAPI.get(`${API_URL}/options`);

            const agents = response?.data?.agents || [];

            bulkAssignAgent.innerHTML = '<option value="">Assign agent...</option>';

            agents.forEach(agent => {
                const option = document.createElement('option');
                option.value = agent.id;
                option.textContent = agent.name;
                bulkAssignAgent.appendChild(option);
            });

        } catch (error) {
            console.error('Unable to load agents for bulk assignment:', error);
        }
    }

    // Export current filtered results.
    exportBtn?.addEventListener('click', function () {
        const filters = typeof getFilters === 'function'
            ? getFilters()
            : {};

        const query = new URLSearchParams();

        Object.entries(filters).forEach(([key, value]) => {
            if (value !== null && value !== undefined && value !== '') {
                query.set(key, value);
            }
        });

        window.location.href = `${API_URL}/export?${query.toString()}`;
    });

    // Saved filters stored in this browser.
    function getSavedFilters() {
        try {
            return JSON.parse(localStorage.getItem(STORAGE_KEY) || '{}');
        } catch (error) {
            return {};
        }
    }

    function renderSavedFilters() {
        if (!savedFiltersSelect) {
            return;
        }

        const savedFilters = getSavedFilters();

        savedFiltersSelect.innerHTML = '<option value="">Saved filters...</option>';

        Object.keys(savedFilters).forEach(name => {
            const option = document.createElement('option');
            option.value = name;
            option.textContent = name;
            savedFiltersSelect.appendChild(option);
        });
    }

    saveFilterBtn?.addEventListener('click', function () {
        const name = saveFilterName?.value.trim();

        if (!name) {
            showMessage('Enter a name for this filter.', 'warning');
            return;
        }

        const filters = typeof getFilters === 'function'
            ? getFilters()
            : {};

        const saved = getSavedFilters();
        saved[name] = filters;

        localStorage.setItem(STORAGE_KEY, JSON.stringify(saved));

        renderSavedFilters();

        if (savedFiltersSelect) {
            savedFiltersSelect.value = name;
        }

        showMessage('Filter saved in this browser.');
    });

    savedFiltersSelect?.addEventListener('change', function () {
        const name = savedFiltersSelect.value;

        if (!name) {
            return;
        }

        const saved = getSavedFilters();
        const filters = saved[name];

        if (!filters) {
            return;
        }

        // Restore filter values using the existing filter element IDs.
        const filterElements = {
            search: 'leadSearch',
            status: 'leadStatusFilter',
            source: 'leadSourceFilter',
            priority: 'leadPriorityFilter',
            assigned_to: 'leadAgentFilter',
            listing_type: 'leadListingTypeFilter',
            date_from: 'leadDateFrom',
            date_to: 'leadDateTo',
            per_page: 'leadPerPage'
        };

        Object.entries(filterElements).forEach(([key, elementId]) => {
            const element = document.getElementById(elementId);

            if (element && filters[key] !== undefined) {
                element.value = filters[key];
            }
        });

        if (typeof loadLeads === 'function') {
            loadLeads();
        }
    });

    deleteSavedFilterBtn?.addEventListener('click', function () {
        const name = savedFiltersSelect?.value;

        if (!name) {
            showMessage('Select a saved filter first.', 'warning');
            return;
        }

        const saved = getSavedFilters();
        delete saved[name];

        localStorage.setItem(STORAGE_KEY, JSON.stringify(saved));

        renderSavedFilters();

        showMessage('Saved filter deleted.');
    });

    // Initial setup.
    loadBulkAgents();
    renderSavedFilters();
    updateSelectionUI();
});