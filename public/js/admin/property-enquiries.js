
document.addEventListener('DOMContentLoaded', function () {

    const modalElement = document.getElementById(
        'propertyEnquiriesModal'
    );

    if (!modalElement) return;

    const modal = new bootstrap.Modal(modalElement);

    const tbody = document.getElementById(
        'propertyEnquiriesTableBody'
    );

    const loading = document.getElementById(
        'propertyEnquiriesLoading'
    );

    const empty = document.getElementById(
        'propertyEnquiriesEmpty'
    );

    const errorBox = document.getElementById(
        'propertyEnquiriesError'
    );

    const title = document.getElementById(
        'propertyEnquiriesTitle'
    );

    const count = document.getElementById(
        'propertyEnquiriesCount'
    );

    const pagination = document.getElementById(
        'propertyEnquiriesPagination'
    );

    let currentPropertyId = null;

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

    function resetModal() {
        tbody.innerHTML = '';
        pagination.innerHTML = '';
        count.textContent = '';

        empty.classList.add('d-none');
        errorBox.classList.add('d-none');
        loading.classList.add('d-none');
    }

    function renderEnquiries(enquiries) {

        if (!enquiries.length) {
            empty.classList.remove('d-none');
            return;
        }

        tbody.innerHTML = enquiries.map(enquiry => `
            <tr>
                <td>
                    <strong>${escapeHtml(enquiry.name)}</strong>
                    <div class="small text-muted">
                        ID: #${enquiry.id}
                    </div>
                </td>

                <td>
                    ${
                        enquiry.phone
                            ? `<div>
                                <i class="bi bi-telephone"></i>
                                ${escapeHtml(enquiry.phone)}
                               </div>`
                            : ''
                    }

                    ${
                        enquiry.email
                            ? `<div class="small">
                                ${escapeHtml(enquiry.email)}
                               </div>`
                            : ''
                    }
                </td>

                <td>
                    <strong>
                        ${escapeHtml(enquiry.subject || 'General enquiry')}
                    </strong>

                    <div class="small text-muted">
                        ${escapeHtml(enquiry.message)}
                    </div>
                </td>

                <td>${escapeHtml(enquiry.source || '-')}</td>

                <td>
                    <span class="badge bg-info">
                        ${escapeHtml(enquiry.status)}
                    </span>
                </td>

                <td>
                    <small>${escapeHtml(enquiry.created_at || '-')}</small>
                </td>
            </tr>
        `).join('');
    }

    async function loadEnquiries(page = 1) {

        resetModal();
        loading.classList.remove('d-none');

        try {

            const response = await AdminAPI.get(
                `/admin/properties/${currentPropertyId}/enquiries?page=${page}`
            );

            loading.classList.add('d-none');

            renderEnquiries(response.data || []);
            AdminUI.renderPagination(pagination, count, response.meta, loadEnquiries);

        } catch (error) {

            loading.classList.add('d-none');

            errorBox.textContent =
                error.message || 'Unable to load enquiries.';

            errorBox.classList.remove('d-none');
        }
    }

    // Open property enquiries modal
    document.addEventListener('click', function (event) {

        const button = event.target.closest(
            '.view-property-enquiries'
        );

        if (!button) return;

        currentPropertyId = button.dataset.id;

        title.textContent = button.dataset.title;

        modal.show();

        loadEnquiries(1);
    });

});
