document.addEventListener('DOMContentLoaded', function () {

    const urls = window.LEAD_CLOSING_URLS;

    if (!urls) {
        console.error('Lead closing URLs are missing.');
        return;
    }

    const convertButton = document.getElementById('convertLeadBtn');
    const lostButton = document.getElementById('markLeadLostBtn');

    const confirmConvertButton = document.getElementById('confirmConvertLeadBtn');
    const confirmLostButton = document.getElementById('confirmMarkLostBtn');

    const convertModalElement = document.getElementById('convertLeadModal');
    const lostModalElement = document.getElementById('markLostLeadModal');

    const reasonSelect = document.getElementById('leadLostReason');
    const descriptionInput = document.getElementById('leadLostDescription');
    const lostError = document.getElementById('leadLostError');

    const closingInfo = document.getElementById('leadClosingInfo');

    if (
        !convertButton ||
        !lostButton ||
        !confirmConvertButton ||
        !confirmLostButton ||
        !convertModalElement ||
        !lostModalElement
    ) {
        console.error('Lead closing elements are missing.');
        return;
    }

    const convertModal = bootstrap.Modal.getOrCreateInstance(
        convertModalElement
    );

    const lostModal = bootstrap.Modal.getOrCreateInstance(
        lostModalElement
    );

    let currentStatus = 'new';

    function showFeedback(message, type = 'success') {
        let container = document.getElementById('leadClosingFeedback');

        if (!container) {
            container = document.createElement('div');
            container.id = 'leadClosingFeedback';
            container.className = 'mb-3';

            closingInfo.before(container);
        }

        container.innerHTML = `
            <div class="alert alert-${type} alert-dismissible fade show">
                ${escapeHtml(message)}
                <button type="button"
                        class="btn-close"
                        data-bs-dismiss="alert"></button>
            </div>
        `;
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

    function setLoading(button, loading, textClass, loadingClass) {
        button.disabled = loading;

        button.querySelector(`.${textClass}`)
            ?.classList.toggle('d-none', loading);

        button.querySelector(`.${loadingClass}`)
            ?.classList.toggle('d-none', !loading);
    }

    function setClosedState(status, lead = {}) {
        currentStatus = status;

        const statusSelect = document.getElementById('leadStatusSelect');
        const prioritySelect = document.getElementById('leadPrioritySelect');
        const agentSelect = document.getElementById('leadAssignedAgent');

        const statusBadge = document.getElementById('leadStatus');

        if (statusBadge) {
            statusBadge.textContent = status === 'converted'
                ? 'Converted'
                : 'Lost';

            statusBadge.className = status === 'converted'
                ? 'badge bg-success'
                : 'badge bg-danger';
        }

        if (statusSelect) {
            statusSelect.value = status;
            statusSelect.disabled = true;
        }

        if (prioritySelect) {
            prioritySelect.disabled = true;
        }

        if (agentSelect) {
            agentSelect.disabled = true;
        }

        const statusButton = document.getElementById('updateLeadStatusBtn');
        const priorityButton = document.getElementById('updateLeadPriorityBtn');
        const assignButton = document.getElementById('assignLeadBtn');

        if (statusButton) statusButton.disabled = true;
        if (priorityButton) priorityButton.disabled = true;
        if (assignButton) assignButton.disabled = true;

        convertButton.disabled = true;
        lostButton.disabled = true;

        convertButton.classList.add('d-none');
        lostButton.classList.add('d-none');

        if (status === 'converted') {
            closingInfo.textContent = lead.converted_at
                ? `Converted on ${new Date(lead.converted_at).toLocaleString('en-IN')}`
                : 'This lead has been converted.';
        } else {
            closingInfo.textContent = lead.lost_reason
                ? `Lost reason: ${lead.lost_reason}`
                : 'This lead has been marked as lost.';
        }
    }

    async function loadCurrentStatus() {
        try {
            const response = await AdminAPI.get(window.LEAD_DETAILS_URL);

            if (!response.success || !response.data) {
                return;
            }

            const lead = response.data;

            currentStatus = lead.status || 'new';

            if (currentStatus === 'converted' || currentStatus === 'lost') {
                setClosedState(currentStatus, lead);
            } else {
                closingInfo.textContent = 'This lead is currently active.';
            }

        } catch (error) {
            console.error('Unable to load lead closing status:', error);
        }
    }

    // Open convert confirmation
    convertButton.addEventListener('click', function () {
        if (currentStatus === 'converted' || currentStatus === 'lost') {
            return;
        }

        convertModal.show();
    });

    // Convert lead
    confirmConvertButton.addEventListener('click', async function () {

        if (currentStatus === 'converted' || currentStatus === 'lost') {
            return;
        }

        setLoading(
            confirmConvertButton,
            true,
            'convert-btn-text',
            'convert-btn-loading'
        );

        try {
            const response = await AdminAPI.post(urls.convert, {});

            if (!response.success) {
                throw new Error(response.message || 'Unable to convert lead.');
            }

            convertModal.hide();

            setClosedState('converted', response.data || {});

            showFeedback(
                response.message || 'Lead converted successfully.'
            );

            document.dispatchEvent(new CustomEvent('lead:closed', {
                detail: {
                    status: 'converted',
                    lead: response.data
                }
            }));

        } catch (error) {
            console.error('Lead conversion error:', error);

            showFeedback(
                error.message || 'Unable to convert lead.',
                'danger'
            );

        } finally {
            setLoading(
                confirmConvertButton,
                false,
                'convert-btn-text',
                'convert-btn-loading'
            );
        }
    });

    // Open lost modal
    lostButton.addEventListener('click', function () {

        if (currentStatus === 'converted' || currentStatus === 'lost') {
            return;
        }

        reasonSelect.value = '';
        descriptionInput.value = '';
        lostError.textContent = '';

        lostModal.show();
    });

    // Mark lead as lost
    confirmLostButton.addEventListener('click', async function () {

        if (currentStatus === 'converted' || currentStatus === 'lost') {
            return;
        }

        const reason = reasonSelect.value.trim();
        const description = descriptionInput.value.trim();

        if (!reason) {
            lostError.textContent = 'Please select a reason.';
            return;
        }

        const fullReason = description
            ? `${reason}: ${description}`
            : reason;

        setLoading(
            confirmLostButton,
            true,
            'lost-btn-text',
            'lost-btn-loading'
        );

        try {
            const response = await AdminAPI.post(urls.markLost, {
                reason: fullReason
            });

            if (!response.success) {
                throw new Error(response.message || 'Unable to mark lead as lost.');
            }

            lostModal.hide();

            setClosedState('lost', response.data || {
                lost_reason: fullReason
            });

            showFeedback(
                response.message || 'Lead marked as lost successfully.'
            );

            document.dispatchEvent(new CustomEvent('lead:closed', {
                detail: {
                    status: 'lost',
                    lead: response.data
                }
            }));

        } catch (error) {
            console.error('Mark lead lost error:', error);

            lostError.textContent =
                error.message || 'Unable to mark lead as lost.';

        } finally {
            setLoading(
                confirmLostButton,
                false,
                'lost-btn-text',
                'lost-btn-loading'
            );
        }
    });

    loadCurrentStatus();

});