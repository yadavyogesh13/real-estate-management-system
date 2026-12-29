document.addEventListener('DOMContentLoaded', function () {

    const urls = window.LEAD_MANAGEMENT_URLS;

    if (!urls) {
        console.error('Lead management URLs are missing.');
        return;
    }

    const agentSelect = document.getElementById('leadAssignedAgent');
    const statusSelect = document.getElementById('leadStatusSelect');
    const prioritySelect = document.getElementById('leadPrioritySelect');

    const assignButton = document.getElementById('assignLeadBtn');
    const statusButton = document.getElementById('updateLeadStatusBtn');
    const priorityButton = document.getElementById('updateLeadPriorityBtn');

    const feedback = document.getElementById('leadManagementFeedback');

    if (!feedback) {
        console.error('Lead management HTML elements are missing.');
        return;
    }

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, char => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        })[char]);
    }

    function showFeedback(message, type = 'success') {
        feedback.innerHTML = `
            <div class="alert alert-${escapeHtml(type)} alert-dismissible fade show">
                ${escapeHtml(message)}
                <button type="button"
                        class="btn-close"
                        data-bs-dismiss="alert">
                </button>
            </div>
        `;
    }

    function setButtonLoading(button, loading, originalText) {
        button.disabled = loading;

        button.innerHTML = loading
            ? '<span class="spinner-border spinner-border-sm"></span> Please wait...'
            : originalText;
    }

    async function loadAgents() {
        if (!agentSelect) return;

        try {
            const response = await AdminAPI.get(urls.options);

            if (!response.success) {
                throw new Error(response.message || 'Unable to load agents.');
            }

            const agents = response.data?.agents || [];

            agentSelect.innerHTML = `
                <option value="">Unassigned</option>
                ${agents.map(agent => `
                    <option value="${Number(agent.id)}">
                        ${escapeHtml(agent.name)}
                    </option>
                `).join('')}
            `;

        } catch (error) {
            console.error('Agent loading error:', error);
            showFeedback(error.message || 'Unable to load agents.', 'danger');
        }
    }

    function setCurrentValues(lead) {
        if (!agentSelect) {
            // Assignment controls are not rendered without assignment permission.
        } else if (lead.assigned_to) {
            const assignedId = typeof lead.assigned_to === 'object'
                ? lead.assigned_to.id
                : lead.assigned_to;
            agentSelect.value = String(assignedId);
        } else {
            agentSelect.value = '';
        }

        if (statusSelect) {
            const status = lead.status || 'new';
            if (!Array.from(statusSelect.options).some(option => option.value === status)) {
                statusSelect.add(new Option(status.replaceAll('_', ' '), status));
            }
            statusSelect.value = status;

            const isClosed = ['converted', 'lost'].includes(status);
            statusSelect.disabled = isClosed;
            if (statusButton) statusButton.disabled = isClosed;
        }

        if (prioritySelect) prioritySelect.value = lead.priority || 'medium';
    }

    async function loadCurrentLead() {
        try {
            const response = await AdminAPI.get(window.LEAD_DETAILS_URL);

            if (response.success && response.data) {
                setCurrentValues(response.data);
            }
        } catch (error) {
            console.error('Unable to load current lead values:', error);
        }
    }

    // Assign agent
    assignButton?.addEventListener('click', async function () {

        const originalText = '<i class="bi bi-person-check"></i> Assign Agent';

        setButtonLoading(assignButton, true, originalText);

        try {
            const response = await AdminAPI.patch(urls.assign, {
                assigned_to: agentSelect.value ? Number(agentSelect.value) : null
            });

            if (!response.success) {
                throw new Error(response.message || 'Assignment failed.');
            }

            showFeedback(response.message || 'Agent assigned successfully.');

            const assignedAgent = response.data?.assigned_to?.name
                || agentSelect.selectedOptions[0]?.textContent
                || 'Unassigned';
            const leadAgent = document.getElementById('leadAgent');
            if (leadAgent) leadAgent.textContent = assignedAgent;

        } catch (error) {
            console.error('Lead assignment error:', error);

            showFeedback(
                error.message || 'Unable to assign lead.',
                'danger'
            );
        } finally {
            setButtonLoading(assignButton, false, originalText);
        }
    });

    // Update status
    statusButton?.addEventListener('click', async function () {

        const originalText = '<i class="bi bi-arrow-repeat"></i> Update Status';

        setButtonLoading(statusButton, true, originalText);

        try {
            const response = await AdminAPI.patch(urls.status, {
                status: statusSelect.value
            });

            if (!response.success) {
                throw new Error(response.message || 'Status update failed.');
            }

            showFeedback(response.message || 'Lead status updated.');

            const statusBadge = document.getElementById('leadStatus');

            if (statusBadge) {
                statusBadge.textContent = statusSelect.options[
                    statusSelect.selectedIndex
                ].text;
            }

        } catch (error) {
            console.error('Lead status error:', error);

            showFeedback(
                error.message || 'Unable to update status.',
                'danger'
            );
        } finally {
            setButtonLoading(statusButton, false, originalText);
        }
    });

    // Update priority
    priorityButton?.addEventListener('click', async function () {

        const originalText = '<i class="bi bi-flag"></i> Update Priority';

        setButtonLoading(priorityButton, true, originalText);

        try {
            const response = await AdminAPI.patch(urls.priority, {
                priority: prioritySelect.value
            });

            if (!response.success) {
                throw new Error(response.message || 'Priority update failed.');
            }

            showFeedback(response.message || 'Lead priority updated.');

            const priorityBadge = document.getElementById('leadPriority');

            if (priorityBadge) {
                priorityBadge.textContent = prioritySelect.options[
                    prioritySelect.selectedIndex
                ].text;
            }

        } catch (error) {
            console.error('Lead priority error:', error);

            showFeedback(
                error.message || 'Unable to update priority.',
                'danger'
            );
        } finally {
            setButtonLoading(priorityButton, false, originalText);
        }
    });

    // Initial load
    async function initialize() {
        await loadAgents();
        await loadCurrentLead();
    }

    initialize();

});