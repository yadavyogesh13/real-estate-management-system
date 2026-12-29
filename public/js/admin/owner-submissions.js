document.addEventListener('DOMContentLoaded', () => {
    const config = window.OWNER_SUBMISSIONS_CONFIG;
    const body = document.getElementById('submissionTableBody');
    const modalElement = document.getElementById('submissionModal');
    const modal = bootstrap.Modal.getOrCreateInstance(modalElement);
    const pagination = document.getElementById('submissionPagination');
    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
    })[char]);
    let page = 1;
    let selectedSubmission = null;
    let searchTimer;

    function notify(message, error = false) {
        const element = document.getElementById('submissionToast');
        element.classList.toggle('text-bg-danger', error);
        element.classList.toggle('text-bg-success', !error);
        document.getElementById('submissionToastMessage').textContent = message;
        bootstrap.Toast.getOrCreateInstance(element).show();
    }

    function unwrap(response) {
        let data = response.data;
        if (data?.data && !Array.isArray(data)) data = data.data;
        return data;
    }

    async function loadSubmissions(nextPage = 1) {
        page = nextPage;
        body.innerHTML = '<tr><td colspan="9" class="text-center py-5"><span class="spinner-border spinner-border-sm me-2"></span>Loading submissions...</td></tr>';
        const params = new URLSearchParams({
            page,
            per_page: document.getElementById('submissionPerPage').value
        });
        const search = document.getElementById('submissionSearch').value.trim();
        const status = document.getElementById('submissionStatus').value;
        const listingType = document.getElementById('submissionListingType').value;
        const dateFrom = document.getElementById('submissionDateFrom').value;
        const dateTo = document.getElementById('submissionDateTo').value;
        if (search) params.set('search', search);
        if (status) params.set('status', status);
        if (listingType) params.set('listing_type', listingType);
        if (dateFrom) params.set('date_from', dateFrom);
        if (dateTo) params.set('date_to', dateTo);
        try {
            const response = await AdminAPI.get(`/api/v1/owner-submissions?${params}`);
            const records = response.data?.data || [];
            renderRows(records);
            AdminUI.renderPagination(
                pagination,
                document.getElementById('submissionPaginationInfo'),
                response.meta || {},
                loadSubmissions
            );
        } catch (error) {
            body.innerHTML = `<tr><td colspan="9" class="text-center text-danger py-4">${escapeHtml(error.message || 'Unable to load owner submissions.')}</td></tr>`;
        }
    }

    function renderRows(records) {
        if (!records.length) {
            body.innerHTML = '<tr><td colspan="9" class="text-center text-muted py-5">No submissions found.</td></tr>';
            return;
        }
        body.innerHTML = records.map((item) => {
            const statusColor = { pending: 'warning', under_review: 'info', approved: 'success', rejected: 'danger', converted: 'secondary' }[item.status] || 'secondary';
            const price = item.property?.expected_price;
            const formattedPrice = price === null || price === undefined ? '—' : new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR', maximumFractionDigits: 0 }).format(price);
            const received = item.created_at ? new Date(item.created_at).toLocaleDateString('en-IN') : '—';
            return `<tr>
                <td><strong>${escapeHtml(item.property?.title || 'Untitled property')}</strong><small class="d-block text-muted">${escapeHtml(item.property?.listing_type || '')}</small></td>
                <td>${escapeHtml(item.owner?.name)}<small class="d-block text-muted">${escapeHtml(item.owner?.phone || item.owner?.email || '')}</small></td>
                <td>${escapeHtml(item.category?.name || '—')}<small class="d-block text-muted">${escapeHtml(item.location?.name || '—')}</small></td>
                <td>${escapeHtml(item.property?.listing_type || '—')}</td>
                <td>${escapeHtml(formattedPrice)}</td>
                <td>${escapeHtml(item.reviewer?.name || 'Unassigned')}</td>
                <td><span class="badge text-bg-${statusColor}">${escapeHtml(String(item.status || 'unknown').replaceAll('_', ' '))}</span></td>
                <td>${escapeHtml(received)}</td>
                <td class="text-end"><button class="btn btn-sm btn-outline-primary" type="button" data-submission-id="${Number(item.id)}">Review</button></td>
            </tr>`;
        }).join('');
    }

    function renderDetails(item) {
        const owner = item.owner || {};
        const property = item.property || {};
        const images = Array.isArray(property.images) ? property.images : [];
        const imageMarkup = images.length
            ? `<div class="d-flex flex-wrap gap-2 mt-3">${images.map((path) => {
                const url = String(path).startsWith('http') ? path : `/storage/${String(path).split('/').map(encodeURIComponent).join('/')}`;
                return `<a href="${escapeHtml(url)}" target="_blank" rel="noopener"><img src="${escapeHtml(url)}" alt="" class="rounded border" style="width:100px;height:80px;object-fit:cover"></a>`;
            }).join('')}</div>`
            : '';
        const info = [
            ['Owner', owner.name], ['Email', owner.email], ['Phone', owner.phone],
            ['Property', property.title], ['Listing type', property.listing_type],
            ['Expected price', property.expected_price], ['Area', property.area ? `${property.area} ${property.area_unit || ''}` : ''],
            ['Bedrooms / bathrooms', [property.bedrooms, property.bathrooms].filter((value) => value !== null && value !== undefined).join(' / ')],
            ['Category', item.category?.name], ['Location', item.location?.name],
            ['Address', property.address], ['Description', property.description],
            ['Reviewer', item.reviewer?.name], ['Status', item.status?.replaceAll('_', ' ')],
            ['Received', item.created_at ? new Date(item.created_at).toLocaleString('en-IN') : ''],
            ['Rejection reason', item.rejection_reason], ['Admin notes', item.admin_notes]
        ];
        document.getElementById('submissionDetails').innerHTML = `
            <div class="row g-3">${info.map(([label, value]) => `<div class="col-md-6"><small class="text-muted d-block">${escapeHtml(label)}</small><div class="text-break">${escapeHtml(value || '—')}</div></div>`).join('')}</div>
            ${imageMarkup}`;
        const actionable = ['pending', 'under_review'].includes(item.status);
        document.getElementById('submissionAssignWrap').classList.toggle('d-none', !actionable || !config.permissions.assign);
        document.getElementById('submissionRejectWrap').classList.add('d-none');
        document.getElementById('submissionReviewer').value = item.reviewer?.id ? String(item.reviewer.id) : '';
        document.getElementById('submissionRejectionReason').value = '';
        document.getElementById('submissionAdminNotes').value = item.admin_notes || '';
        document.getElementById('rejectSubmissionButton').classList.toggle('d-none', !actionable || !config.permissions.reject);
        document.getElementById('approveSubmissionButton').classList.toggle('d-none', !actionable || !config.permissions.approve);
        document.getElementById('convertSubmissionButton').classList.toggle('d-none', item.status !== 'approved' || !config.permissions.convert);
        document.getElementById('submissionError').classList.add('d-none');
    }

    async function openSubmission(id) {
        try {
            document.getElementById('submissionDetails').innerHTML = '<div class="text-center py-4"><span class="spinner-border spinner-border-sm me-2"></span>Loading details...</div>';
            document.getElementById('submissionError').classList.add('d-none');
            modal.show();
            const response = await AdminAPI.get(`/api/v1/owner-submissions/${id}`);
            selectedSubmission = unwrap(response);
            if (!selectedSubmission?.id) throw new Error('Invalid submission response.');
            renderDetails(selectedSubmission);
        } catch (error) {
            document.getElementById('submissionError').textContent = error.message || 'Unable to load submission.';
            document.getElementById('submissionError').classList.remove('d-none');
        }
    }

    async function performAction(button, action, payload = {}) {
        if (!selectedSubmission) return;
        button.disabled = true;
        try {
            const response = action === 'convert'
                ? await AdminAPI.post(`/api/v1/owner-submissions/${selectedSubmission.id}/convert`, payload)
                : await AdminAPI.patch(`/api/v1/owner-submissions/${selectedSubmission.id}/${action}`, payload);
            notify(response.message || 'Submission updated.');
            modal.hide();
            await loadSubmissions(page);
        } catch (error) {
            const box = document.getElementById('submissionError');
            box.textContent = error.errors ? Object.values(error.errors).flat().join(' ') : (error.message || 'Unable to update submission.');
            box.classList.remove('d-none');
        } finally {
            button.disabled = false;
        }
    }

    body.addEventListener('click', (event) => {
        const button = event.target.closest('[data-submission-id]');
        if (button) openSubmission(Number(button.dataset.submissionId));
    });
    document.getElementById('submissionSearch').addEventListener('input', () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => loadSubmissions(1), 300);
    });
    document.getElementById('submissionStatus').addEventListener('change', () => loadSubmissions(1));
    ['submissionListingType', 'submissionDateFrom', 'submissionDateTo'].forEach((id) => {
        document.getElementById(id).addEventListener('change', () => loadSubmissions(1));
    });
    document.getElementById('submissionPerPage').addEventListener('change', () => loadSubmissions(1));
    document.getElementById('assignSubmissionButton').addEventListener('click', (event) => {
        const reviewedBy = document.getElementById('submissionReviewer').value;
        if (!reviewedBy) {
            notify('Select a reviewer first.', true);
            return;
        }
        performAction(event.currentTarget, 'assign-reviewer', { reviewed_by: Number(reviewedBy) });
    });
    document.getElementById('approveSubmissionButton').addEventListener('click', (event) => {
        if (window.confirm('Approve this property submission?')) performAction(event.currentTarget, 'approve');
    });
    document.getElementById('rejectSubmissionButton').addEventListener('click', (event) => {
        const wrap = document.getElementById('submissionRejectWrap');
        if (wrap.classList.contains('d-none')) {
            wrap.classList.remove('d-none');
            document.getElementById('submissionRejectionReason').focus();
            return;
        }
        const rejectionReason = document.getElementById('submissionRejectionReason').value.trim();
        if (!rejectionReason) {
            notify('Enter a rejection reason.', true);
            return;
        }
        performAction(event.currentTarget, 'reject', {
            rejection_reason: rejectionReason,
            admin_notes: document.getElementById('submissionAdminNotes').value.trim() || null
        });
    });
    document.getElementById('convertSubmissionButton').addEventListener('click', (event) => {
        if (window.confirm('Convert this approved submission into a draft property?')) performAction(event.currentTarget, 'convert');
    });
    loadSubmissions();
});
