document.addEventListener('DOMContentLoaded', () => {
    const config = window.AGENT_MANAGEMENT;
    const body = document.getElementById('agentTableBody');
    const form = document.getElementById('agentForm');
    const modalElement = document.getElementById('agentModal');
    const modal = bootstrap.Modal.getOrCreateInstance(modalElement);
    const pagination = document.getElementById('agentPagination');
    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
    })[char]);
    const permissionGroups = Object.groupBy
        ? Object.groupBy(config.permissions, (permission) => permission.module)
        : config.permissions.reduce((groups, permission) => {
            (groups[permission.module] ||= []).push(permission);
            return groups;
        }, {});

    let currentPage = 1;
    let activeAgentId = null;
    let searchTimer;

    function notify(message, isError = false) {
        const element = document.getElementById('agentToast');
        element.classList.toggle('text-bg-danger', isError);
        element.classList.toggle('text-bg-success', !isError);
        document.getElementById('agentToastMessage').textContent = message;
        bootstrap.Toast.getOrCreateInstance(element).show();
    }

    function renderPermissionGroups(selectedIds = []) {
        const selected = new Set((selectedIds || []).map(Number));
        document.getElementById('agentPermissionGroups').innerHTML =
            Object.entries(permissionGroups).map(([module, permissions]) => `
                <div class="col-md-6 col-xl-4">
                    <section class="border rounded p-3 h-100" data-permission-module="${escapeHtml(module)}">
                        <h4 class="h6 text-capitalize mb-3">${escapeHtml(module.replaceAll('_', ' '))}</h4>
                        <div class="d-grid gap-2">
                            ${permissions.map((permission) => `
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="agent-permission-${Number(permission.id)}" value="${Number(permission.id)}" data-permission-id="${Number(permission.id)}" data-permission-slug="${escapeHtml(permission.slug)}" ${selected.has(Number(permission.id)) ? 'checked' : ''}>
                                    <label class="form-check-label" for="agent-permission-${Number(permission.id)}" title="${escapeHtml(permission.description || permission.slug)}">${escapeHtml(permission.name)}</label>
                                </div>
                            `).join('')}
                        </div>
                    </section>
                </div>
            `).join('');
        updatePermissionCount();
    }

    function updatePermissionCount() {
        const count = document.querySelectorAll('#agentPermissionGroups [data-permission-id]:checked').length;
        document.getElementById('selectedPermissionCount').textContent = `${count} selected`;
    }

    async function loadAgents(page = 1) {
        currentPage = page;
        body.innerHTML = '<tr><td colspan="6" class="text-center py-5"><span class="spinner-border spinner-border-sm me-2"></span>Loading agents...</td></tr>';
        const params = new URLSearchParams({
            page,
            per_page: document.getElementById('agentPerPage').value
        });
        const search = document.getElementById('agentSearch').value.trim();
        const status = document.getElementById('agentStatusFilter').value;
        if (search) params.set('search', search);
        if (status) params.set('status', status);
        try {
            const response = await AdminAPI.get(`${config.data}?${params}`);
            renderAgents(response.data || []);
            AdminUI.renderPagination(
                pagination,
                document.getElementById('agentPaginationInfo'),
                response.meta || {},
                loadAgents
            );
        } catch (error) {
            body.innerHTML = `<tr><td colspan="6" class="text-center text-danger py-4">${escapeHtml(error.message || 'Unable to load agents.')}</td></tr>`;
        }
    }

    function renderAgents(agents) {
        if (!agents.length) {
            body.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-5">No agents found.</td></tr>';
            return;
        }
        body.innerHTML = agents.map((agent) => {
            const permissions = agent.permissions || [];
            const preview = permissions.slice(0, 3).map((item) => escapeHtml(item.name)).join(', ');
            const more = permissions.length > 3 ? ` <span class="text-muted">+${permissions.length - 3} more</span>` : '';
            const isActive = agent.status === 'active';
            return `<tr>
                <td><strong>${escapeHtml(agent.name)}</strong><small class="d-block text-muted">${escapeHtml(agent.email)}</small></td>
                <td>${escapeHtml(agent.phone || '—')}</td>
                <td>${escapeHtml(agent.role?.name || 'No role')}</td>
                <td><span class="small">${preview || '<span class="text-muted">No module access</span>'}${more}</span></td>
                <td><span class="badge text-bg-${isActive ? 'success' : 'secondary'}">${isActive ? 'Active' : 'Inactive'}</span></td>
                <td class="text-end text-nowrap">
                    <button class="btn btn-sm btn-outline-primary" type="button" data-action="edit" data-id="${Number(agent.id)}" title="Edit agent"><i class="bi bi-pencil"></i></button>
                    <button class="btn btn-sm btn-outline-${isActive ? 'danger' : 'success'}" type="button" data-action="toggle" data-id="${Number(agent.id)}" data-status="${isActive ? 'inactive' : 'active'}" title="${isActive ? 'Deactivate' : 'Activate'} agent"><i class="bi bi-${isActive ? 'person-x' : 'person-check'}"></i></button>
                </td>
            </tr>`;
        }).join('');
    }

    function resetForm() {
        form.reset();
        activeAgentId = null;
        document.getElementById('agentModalTitle').textContent = 'Add agent';
        document.getElementById('saveAgentButton').textContent = 'Create agent';
        document.getElementById('agentPassword').required = true;
        document.getElementById('agentPasswordRequired').classList.remove('d-none');
        document.getElementById('agentPasswordHint').textContent = 'Use at least 12 characters.';
        document.getElementById('agentPasswordConfirmationWrap').classList.remove('d-none');
        document.getElementById('agentFormError').classList.add('d-none');
        renderPermissionGroups();
    }

    function openCreateForm() {
        resetForm();
        modal.show();
    }

    async function openEditForm(id) {
        resetForm();
        try {
            const response = await AdminAPI.get(`${config.base}/${id}`);
            const agent = response.data;
            activeAgentId = agent.id;
            form.elements.name.value = agent.name || '';
            form.elements.email.value = agent.email || '';
            form.elements.phone.value = agent.phone || '';
            form.elements.password.value = '';
            form.elements.password.required = false;
            form.elements.password_confirmation.value = '';
            document.getElementById('agentModalTitle').textContent = 'Edit agent';
            document.getElementById('saveAgentButton').textContent = 'Save changes';
            document.getElementById('agentPasswordRequired').classList.add('d-none');
            document.getElementById('agentPasswordHint').textContent = 'Leave blank to keep the current password.';
            renderPermissionGroups(agent.permission_ids || []);
            modal.show();
        } catch (error) {
            notify(error.message || 'Unable to load agent details.', true);
        }
    }

    async function saveAgent(event) {
        event.preventDefault();
        const button = document.getElementById('saveAgentButton');
        const errorBox = document.getElementById('agentFormError');
        const permissionIds = Array.from(document.querySelectorAll('#agentPermissionGroups [data-permission-id]:checked'))
            .map((checkbox) => Number(checkbox.dataset.permissionId));
        const payload = {
            name: form.elements.name.value.trim(),
            email: form.elements.email.value.trim(),
            phone: form.elements.phone.value.trim() || null,
            permission_ids: permissionIds
        };
        const password = form.elements.password.value;
        if (password) {
            payload.password = password;
            payload.password_confirmation = form.elements.password_confirmation.value;
        }
        button.disabled = true;
        errorBox.classList.add('d-none');
        try {
            const response = activeAgentId
                ? await AdminAPI.put(`${config.base}/${activeAgentId}`, payload)
                : await AdminAPI.post(config.base, payload);
            modal.hide();
            notify(response.message || (activeAgentId ? 'Agent updated.' : 'Agent created.'));
            await loadAgents(currentPage);
        } catch (error) {
            errorBox.textContent = error.errors
                ? Object.values(error.errors).flat().join(' ')
                : (error.message || 'Unable to save agent.');
            errorBox.classList.remove('d-none');
        } finally {
            button.disabled = false;
        }
    }

    async function handleAction(button) {
        const id = Number(button.dataset.id);
        if (button.dataset.action === 'edit') {
            await openEditForm(id);
            return;
        }
        const status = button.dataset.status;
        const action = status === 'active' ? 'activate' : 'deactivate';
        if (!window.confirm(`Are you sure you want to ${action} this agent?`)) return;
        button.disabled = true;
        try {
            const response = await AdminAPI.patch(`${config.base}/${id}/status`, { status });
            notify(response.message || `Agent ${status}.`);
            await loadAgents(currentPage);
        } catch (error) {
            notify(error.message || 'Unable to update agent status.', true);
        } finally {
            button.disabled = false;
        }
    }

    document.getElementById('addAgentButton').addEventListener('click', openCreateForm);
    form.addEventListener('submit', saveAgent);
    body.addEventListener('click', (event) => {
        const button = event.target.closest('[data-action]');
        if (button) handleAction(button);
    });
    document.getElementById('agentSearch').addEventListener('input', () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => loadAgents(1), 300);
    });
    document.getElementById('agentStatusFilter').addEventListener('change', () => loadAgents(1));
    document.getElementById('agentPerPage').addEventListener('change', () => loadAgents(1));
    document.getElementById('agentPermissionGroups').addEventListener('change', (event) => {
        const checkbox = event.target.closest('[data-permission-id]');
        if (!checkbox) return;
        const permission = config.permissions.find((item) => Number(item.id) === Number(checkbox.dataset.permissionId));
        if (!permission) return;
        const modulePermissions = permissionGroups[permission.module] || [];
        if (checkbox.checked && !permission.slug.endsWith('.view')) {
            const viewPermission = modulePermissions.find((item) => item.slug.endsWith('.view'));
            const viewInput = viewPermission && document.querySelector(`[data-permission-id="${Number(viewPermission.id)}"]`);
            if (viewInput) viewInput.checked = true;
        } else if (!checkbox.checked && permission.slug.endsWith('.view')) {
            modulePermissions.forEach((item) => {
                const moduleInput = document.querySelector(`[data-permission-id="${Number(item.id)}"]`);
                if (moduleInput) moduleInput.checked = false;
            });
        }
        updatePermissionCount();
    });
    modalElement.addEventListener('hidden.bs.modal', resetForm);

    resetForm();
    loadAgents();
});
