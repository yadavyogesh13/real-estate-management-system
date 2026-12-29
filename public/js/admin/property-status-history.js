
document.addEventListener('DOMContentLoaded', function () {

    const modalElement = document.getElementById(
        'propertyStatusHistoryModal'
    );

    if (!modalElement) {
        return;
    }

    const historyModal = new bootstrap.Modal(modalElement);

    const timeline = document.getElementById('statusHistoryTimeline');
    const loading = document.getElementById('statusHistoryLoading');
    const empty = document.getElementById('statusHistoryEmpty');
    const errorBox = document.getElementById('statusHistoryError');
    const count = document.getElementById('statusHistoryCount');
    const title = document.getElementById('statusHistoryPropertyTitle');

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

    function resetHistoryModal() {
        timeline.innerHTML = '';
        errorBox.classList.add('d-none');
        empty.classList.add('d-none');
        loading.classList.add('d-none');
        count.textContent = '';
    }

    async function loadStatusHistory(propertyId) {

        resetHistoryModal();
        loading.classList.remove('d-none');

        try {
            const response = await AdminAPI.get(
                `/admin/properties/${propertyId}/status-history`
            );

            loading.classList.add('d-none');

            const histories = response.data || [];

            count.textContent =
                `Total changes: ${response.meta?.total ?? histories.length}`;

            if (histories.length === 0) {
                empty.classList.remove('d-none');
                return;
            }

            timeline.innerHTML = histories.map(history => {

                const previousStatus = history.previous_status
                    ? escapeHtml(history.previous_status)
                    : 'Initial status';

                return `
                    <div class="status-history-item">

                        <span class="status-history-dot"></span>

                        <div class="d-flex justify-content-between flex-wrap gap-2">

                            <div>
                                <strong>
                                    ${previousStatus}
                                    <i class="bi bi-arrow-right mx-1"></i>
                                    ${escapeHtml(history.new_status)}
                                </strong>

                                <div class="small text-muted mt-1">
                                    Changed by:
                                    ${escapeHtml(history.changed_by)}
                                </div>
                            </div>

                            <small class="text-muted">
                                ${escapeHtml(history.created_at)}
                            </small>

                        </div>

                        ${
                            history.reason
                                ? `
                                    <div class="status-history-reason small">
                                        <strong>Reason:</strong>
                                        ${escapeHtml(history.reason)}
                                    </div>
                                `
                                : ''
                        }

                    </div>
                `;
            }).join('');

        } catch (error) {

            loading.classList.add('d-none');

            errorBox.textContent =
                error.message || 'Unable to load property status history.';

            errorBox.classList.remove('d-none');
        }
    }

    // Open history modal
    document.addEventListener('click', function (event) {

        const button = event.target.closest(
            '.view-property-history'
        );

        if (!button) {
            return;
        }

        const propertyId = button.dataset.id;
        const propertyTitle = button.dataset.title;

        title.textContent = propertyTitle;

        historyModal.show();

        loadStatusHistory(propertyId);
    });

});
