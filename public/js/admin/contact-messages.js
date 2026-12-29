
document.addEventListener('DOMContentLoaded', function () {

    let currentPage = 1;
    let searchTimer = null;

    const tableBody = document.getElementById('contactMessageTableBody');

    const escapeHtml = (value) => {
        return String(value ?? '').replace(/[&<>"']/g, function (char) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            }[char];
        });
    };

    function showMessageToast(message, type = 'success') {
        const toastElement = document.getElementById('contactMessageToast');
        const toastMessage = document.getElementById('contactMessageToastMessage');

        if (!toastElement || !toastMessage) return;

        toastElement.className = `toast align-items-center text-bg-${type} border-0`;
        toastMessage.textContent = message;

        bootstrap.Toast.getOrCreateInstance(toastElement).show();
    }

    function getFilters() {
        return {
            page: currentPage,
            per_page: document.getElementById('messagePerPage').value,
            search: document.getElementById('messageSearch').value.trim(),
            status: document.getElementById('messageStatusFilter').value,
            source: document.getElementById('messageSourceFilter').value,
            date_from: document.getElementById('messageDateFrom').value,
            date_to: document.getElementById('messageDateTo').value
        };
    }

    async function loadMessages(page = 1) {
        currentPage = page;

        tableBody.innerHTML = `
            <tr>
                <td colspan="9" class="text-center py-5">
                    <div class="spinner-border spinner-border-sm text-primary"></div>
                    <span class="ms-2">Loading messages...</span>
                </td>
            </tr>
        `;

        try {
            const params = new URLSearchParams(getFilters());

            const response = await AdminAPI.get(
                `/admin/contact-messages/data?${params.toString()}`
            );

            if (!response.success) {
                throw new Error(response.message || 'Unable to load messages.');
            }

            renderMessages(response.data || []);
            renderStatistics(response.statistics || {});
            AdminUI.renderPagination(
                document.getElementById('messagePagination'),
                document.getElementById('messagePaginationInfo'),
                response.meta || {},
                loadMessages
            );

        } catch (error) {
            console.error('Contact messages error:', error);

            tableBody.innerHTML = `
                <tr>
                    <td colspan="9" class="text-center text-danger py-4">
                        Unable to load contact messages.
                    </td>
                </tr>
            `;

            showMessageToast(error.message || 'Something went wrong.', 'danger');
        }
    }

    function renderMessages(messages) {
        if (!messages.length) {
            tableBody.innerHTML = `
                <tr>
                    <td colspan="9" class="text-center text-muted py-5">
                        No contact messages found.
                    </td>
                </tr>
            `;
            return;
        }

        tableBody.innerHTML = messages.map((message, index) => {
            const statusClass = {
                new: 'primary',
                in_progress: 'warning',
                replied: 'success',
                closed: 'secondary'
            }[message.status] || 'secondary';

            const assignedName =
                message.assigned_user?.name ||
                message.assignedUser?.name ||
                'Not Assigned';

            const createdAt = message.created_at
                ? new Date(message.created_at).toLocaleDateString('en-IN')
                : '-';

            return `
                <tr>
                    <td>${index + 1}</td>

                    <td>
                        <strong>${escapeHtml(message.name)}</strong>
                    </td>

                    <td>
                        <div>${escapeHtml(message.email || '-')}</div>
                        <small class="text-muted">
                            ${escapeHtml(message.phone || '-')}
                        </small>
                    </td>

                    <td>${escapeHtml(message.subject || '-')}</td>

                    <td>
                        ${escapeHtml(message.source || '-')}
                    </td>

                    <td>${escapeHtml(assignedName)}</td>

                    <td>
                        <span class="badge bg-${statusClass}">
                            ${escapeHtml(message.status?.replaceAll('_', ' ') || '-')}
                        </span>
                    </td>

                    <td>${escapeHtml(createdAt)}</td>

                    <td>
                        <button type="button"
                                class="btn btn-sm btn-outline-primary view-contact-message"
                                data-id="${Number(message.id)}"
                                title="View Message">
                            <i class="bi bi-eye"></i>
                        </button>
                    </td>
                </tr>
            `;
        }).join('');
    }

    function renderStatistics(stats) {
        document.getElementById('totalMessages').textContent =
            stats.total ?? 0;

        document.getElementById('newMessages').textContent =
            stats.new ?? 0;

        document.getElementById('inProgressMessages').textContent =
            stats.in_progress ?? 0;

        document.getElementById('repliedMessages').textContent =
            stats.replied ?? 0;

        document.getElementById('closedMessages').textContent =
            stats.closed ?? 0;
    }

    // Search with debounce
    document.getElementById('messageSearch').addEventListener('input', function () {
        clearTimeout(searchTimer);

        searchTimer = setTimeout(() => {
            loadMessages(1);
        }, 400);
    });

    // Filter changes
    [
        'messageStatusFilter',
        'messageSourceFilter',
        'messageDateFrom',
        'messageDateTo',
        'messagePerPage'
    ].forEach(id => {
        document.getElementById(id).addEventListener('change', () => {
            loadMessages(1);
        });
    });

    // Reset filters
    document.getElementById('resetMessageFilters').addEventListener('click', () => {
        document.getElementById('messageSearch').value = '';
        document.getElementById('messageStatusFilter').value = '';
        document.getElementById('messageSourceFilter').value = '';
        document.getElementById('messageDateFrom').value = '';
        document.getElementById('messageDateTo').value = '';
        document.getElementById('messagePerPage').value = '10';

        loadMessages(1);
    });

    // Expose refresh function for later actions
    window.loadContactMessages = loadMessages;


    // Contact Message Details Modal
    const detailsModalElement = document.getElementById(
        'contactMessageDetailsModal'
    );

    const detailsModal = bootstrap.Modal.getOrCreateInstance(
        detailsModalElement
    );

    async function viewContactMessage(messageId) {

        const loading = document.getElementById('messageDetailsLoading');
        const content = document.getElementById('messageDetailsContent');
        const errorBox = document.getElementById('messageDetailsError');

        loading.classList.remove('d-none');
        content.classList.add('d-none');
        errorBox.classList.add('d-none');

        detailsModal.show();

        try {
            const response = await AdminAPI.get(
                `/admin/contact-messages/${messageId}`
            );

            if (response.success === false) {
                throw new Error(response.message || 'Unable to load message.');
            }

            // Supports Laravel Resource responses and wrapped JSON responses.
            let message = response.data ?? response;

            if (message.data) {
                message = message.data;
            }

            if (Array.isArray(message)) {
                message = message[0];
            }

            if (!message || !message.id) {
                throw new Error('Invalid contact message response.');
            }

            const assignedUser =
                message.assigned_user ||
                message.assignedUser ||
                null;

            const creator =
                message.creator || null;

            const property =
                message.property || null;

            const statusClass = {
                new: 'bg-primary',
                in_progress: 'bg-warning text-dark',
                replied: 'bg-success',
                closed: 'bg-secondary'
            }[message.status] || 'bg-secondary';

            document.getElementById('messageDetailsName').textContent =
                message.name || '-';

            document.getElementById('messageDetailsDate').textContent =
                message.created_at
                    ? new Date(message.created_at).toLocaleString('en-IN')
                    : '-';

            document.getElementById('messageDetailsSource').textContent =
                `Source: ${message.source || '-'}`;

            const statusElement = document.getElementById(
                'messageDetailsStatus'
            );

            statusElement.className = `badge ${statusClass}`;
            statusElement.textContent =
                (message.status || '-').replaceAll('_', ' ');

            document.getElementById('messageDetailsEmail').textContent =
                message.email || '-';

            document.getElementById('messageDetailsPhone').textContent =
                message.phone || '-';

            document.getElementById('messageDetailsSubject').textContent =
                message.subject || '-';

            document.getElementById('messageDetailsBody').textContent =
                message.message || '-';

            document.getElementById('messageDetailsAssignedTo').textContent =
                assignedUser?.name || 'Not Assigned';

            document.getElementById('messageDetailsCreatedBy').textContent =
                creator?.name || '-';

            // Related property
            const propertySection = document.getElementById(
                'messagePropertySection'
            );

            if (property) {
                propertySection.classList.remove('d-none');

                document.getElementById('messagePropertyTitle').textContent =
                    property.title || '-';

                document.getElementById('messagePropertyCode').textContent =
                    property.property_code
                        ? `Property Code: ${property.property_code}`
                        : '';
            } else {
                propertySection.classList.add('d-none');
            }

            // Previous reply
            const replySection = document.getElementById(
                'messageReplySection'
            );

            if (message.reply_message) {
                replySection.classList.remove('d-none');

                document.getElementById('messageDetailsReply').textContent =
                    message.reply_message;

                document.getElementById('messageDetailsRepliedAt').textContent =
                    message.replied_at
                        ? `Replied at: ${new Date(message.replied_at).toLocaleString('en-IN')}`
                        : '';
            } else {
                replySection.classList.add('d-none');
            }

            loading.classList.add('d-none');
            content.classList.remove('d-none');

        } catch (error) {
            console.error('Message details error:', error);

            loading.classList.add('d-none');
            errorBox.textContent =
                error.message || 'Unable to load message details.';

            errorBox.classList.remove('d-none');
        }
    }


    // Agent assignment
    let contactMessageAgents = [];
    let currentContactMessageId = null;

    async function loadContactMessageAgents() {
        const select = document.getElementById('messageAssignAgent');

        try {
            const response = await AdminAPI.get(
                '/admin/contact-messages/options'
            );

            if (!response.success) {
                throw new Error(response.message || 'Unable to load agents.');
            }

            contactMessageAgents = response.data?.agents || [];

            select.innerHTML = `
                <option value="">Select Agent</option>
                ${contactMessageAgents.map(agent => `
                    <option value="${Number(agent.id)}">
                        ${escapeHtml(agent.name)}
                    </option>
                `).join('')}
            `;

        } catch (error) {
            console.error('Agent options error:', error);
            select.innerHTML = '<option value="">Unable to load agents</option>';
            showMessageToast(error.message || 'Unable to load agents.', 'danger');
        }
    }

    // Load agents when the details modal opens
    detailsModalElement.addEventListener('show.bs.modal', function () {
        loadContactMessageAgents();
    });

    // Set the currently assigned agent when displaying message details.
    // Add this inside viewContactMessage(), after assignedUser is determined:
    //
    // document.getElementById('messageAssignAgent').value =
    //     assignedUser?.id ? String(assignedUser.id) : '';

    async function assignContactMessage() {
        const button = document.getElementById('assignContactMessageBtn');
        const select = document.getElementById('messageAssignAgent');
        const errorBox = document.getElementById('messageAssignError');

        const assignedTo = select.value;

        errorBox.classList.add('d-none');
        errorBox.textContent = '';

        if (!currentContactMessageId) {
            errorBox.textContent = 'No contact message selected.';
            errorBox.classList.remove('d-none');
            return;
        }

        if (!assignedTo) {
            errorBox.textContent = 'Please select an agent.';
            errorBox.classList.remove('d-none');
            return;
        }

        button.disabled = true;
        button.textContent = 'Assigning...';

        try {
            const response = await AdminAPI.patch(
                `/admin/contact-messages/${currentContactMessageId}/assign`,
                {
                    assigned_to: Number(assignedTo)
                }
            );

            if (response.success === false) {
                throw new Error(response.message || 'Assignment failed.');
            }

            const selectedAgent = contactMessageAgents.find(
                agent => Number(agent.id) === Number(assignedTo)
            );

            document.getElementById('messageDetailsAssignedTo').textContent =
                selectedAgent?.name || 'Assigned';

            showMessageToast(
                response.message || 'Contact message assigned successfully.'
            );

            await loadMessages(currentPage);

        } catch (error) {
            console.error('Assignment error:', error);

            errorBox.textContent =
                error.message || 'Unable to assign contact message.';

            errorBox.classList.remove('d-none');

        } finally {
            button.disabled = false;
            button.textContent = 'Assign';
        }
    }

    document.getElementById('assignContactMessageBtn')
        .addEventListener('click', assignContactMessage);


    // Event delegation for View buttons
    tableBody.addEventListener('click', function (event) {

        const button = event.target.closest('.view-contact-message');

        if (!button) return;

        const messageId = Number(button.dataset.id);

        if (!messageId) return;

        viewContactMessage(messageId);
    });


    // Initial load
    loadMessages();

});
