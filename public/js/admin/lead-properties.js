document.addEventListener('DOMContentLoaded', function () {
    const leadId = window.LEAD_ID;
    const baseUrl = `/admin/leads/${leadId}/properties`;

    const list = document.getElementById('matchedPropertiesList');
    const modalElement = document.getElementById('matchedPropertyModal');

    if (!leadId || !list) return;

    const canManage = window.CAN_MANAGE_LEAD_PROPERTIES === true;

    let matchedProperties = [];
    let availableProperties = [];

    const modal = modalElement
        ? new bootstrap.Modal(modalElement)
        : null;

    const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, char => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    })[char]);

    const formatCurrency = value => {
        if (value === null || value === undefined || value === '') return '-';

        return '₹' + Number(value).toLocaleString('en-IN', {
            maximumFractionDigits: 0
        });
    };

    function showMessage(message, type = 'success') {
        if (typeof window.showToast === 'function') {
            window.showToast(message, type);
        } else {
            console.info(message);
        }
    }

    function showFormError(message) {
        const element = document.getElementById('matchedPropertyError');

        if (!element) return;

        element.textContent = message;
        element.classList.remove('d-none');
    }

    function clearFormError() {
        const element = document.getElementById('matchedPropertyError');

        if (!element) return;

        element.textContent = '';
        element.classList.add('d-none');
    }

    function renderProperties() {
        if (!matchedProperties.length) {
            list.innerHTML = `
                <div class="text-center text-muted py-4">
                    <i class="bi bi-house fs-2"></i>
                    <p class="mb-0 mt-2">No properties matched with this lead.</p>
                </div>`;
            return;
        }

        list.innerHTML = matchedProperties.map(property => {
            const pivot = property.pivot || {};

            return `
                <div class="border rounded p-3 mb-3"
                     data-matched-property="${property.id}">

                    <div class="d-flex justify-content-between flex-wrap gap-2">
                        <div>
                            <h6 class="mb-1">${escapeHtml(property.title)}</h6>
                            <small class="text-muted">
                                ${escapeHtml(property.property_code || '')}
                            </small>
                        </div>

                        ${pivot.is_primary
                            ? '<span class="badge bg-primary">Primary Property</span>'
                            : ''}
                    </div>

                    <div class="row mt-2 g-2">
                        <div class="col-md-4">
                            <small class="text-muted">Price</small>
                            <div class="fw-semibold">${escapeHtml(formatCurrency(property.price))}</div>
                        </div>

                        <div class="col-md-4">
                            <small class="text-muted">Bedrooms</small>
                            <div class="fw-semibold">${escapeHtml(property.bedrooms ?? '-')}</div>
                        </div>

                        <div class="col-md-4">
                            <small class="text-muted">Location</small>
                            <div class="fw-semibold">${escapeHtml(property.location || '-')}</div>
                        </div>
                    </div>

                    ${canManage ? `
                        <hr>

                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Interest Status</label>
                                <select class="form-select form-select-sm"
                                        data-field="interest_status">
                                    <option value="interested"
                                        ${pivot.interest_status === 'interested' ? 'selected' : ''}>
                                        Interested
                                    </option>
                                    <option value="shortlisted"
                                        ${pivot.interest_status === 'shortlisted' ? 'selected' : ''}>
                                        Shortlisted
                                    </option>
                                    <option value="not_interested"
                                        ${pivot.interest_status === 'not_interested' ? 'selected' : ''}>
                                        Not Interested
                                    </option>
                                    <option value="visited"
                                        ${pivot.interest_status === 'visited' ? 'selected' : ''}>
                                        Visited
                                    </option>
                                </select>
                            </div>

                            <div class="col-md-4 d-flex align-items-end">
                                <div class="form-check mb-2">
                                    <input class="form-check-input"
                                           type="checkbox"
                                           data-field="is_primary"
                                           ${pivot.is_primary ? 'checked' : ''}>
                                    <label class="form-check-label">
                                        Primary property
                                    </label>
                                </div>
                            </div>

                            <div class="col-md-4 d-flex align-items-end">
                                <button type="button"
                                        class="btn btn-sm btn-outline-danger"
                                        data-action="remove"
                                        data-id="${property.id}">
                                    <i class="bi bi-trash"></i> Remove
                                </button>
                            </div>

                            <div class="col-12">
                                <label class="form-label">Notes</label>
                                <textarea class="form-control form-control-sm"
                                          data-field="notes"
                                          rows="2"
                                          maxlength="1000">${escapeHtml(pivot.notes || '')}</textarea>
                            </div>
                        </div>
                    ` : `
                        <div class="mt-2">
                            <small class="text-muted">Interest:</small>
                            ${escapeHtml(pivot.interest_status || '-')}
                            ${pivot.notes ? `
                                <p class="mb-0 mt-1">${escapeHtml(pivot.notes)}</p>
                            ` : ''}
                        </div>
                    `}
                </div>`;
        }).join('');
    }

    async function loadProperties() {
        list.innerHTML = '<div class="text-center py-4">Loading matched properties...</div>';

        try {
            const response = await AdminAPI.get(baseUrl);

            if (!response.success) {
                throw new Error(response.message || 'Unable to load matched properties.');
            }

            matchedProperties = response.data || [];
            renderProperties();
        } catch (error) {
            list.innerHTML = `
                <div class="alert alert-danger">
                    ${escapeHtml(error.message || 'Unable to load properties.')}
                </div>`;
        }
    }

    async function loadAvailableProperties() {
        const response = await AdminAPI.get(`${baseUrl}/options`);

        if (!response.success) {
            throw new Error(response.message || 'Unable to load available properties.');
        }

        availableProperties = response.data || [];

        const select = document.getElementById('matchedPropertySelect');

        select.innerHTML = '<option value="">Select property</option>';

        availableProperties.forEach(property => {
            const option = document.createElement('option');

            option.value = property.id;
            option.textContent =
                `${property.title} (${property.property_code || 'No code'}) - ${formatCurrency(property.price)}`;

            select.appendChild(option);
        });
    }

    function collectCurrentProperties() {
        return Array.from(list.querySelectorAll('[data-matched-property]'))
            .map(card => {
                const propertyId = Number(card.dataset.matchedProperty);

                const current = matchedProperties.find(
                    item => Number(item.id) === propertyId
                );

                return {
                    property_id: propertyId,
                    is_primary: card.querySelector('[data-field="is_primary"]')?.checked || false,
                    interest_status: card.querySelector('[data-field="interest_status"]')?.value || 'interested',
                    notes: card.querySelector('[data-field="notes"]')?.value || ''
                };
            });
    }

    document.getElementById('addMatchedPropertyBtn')?.addEventListener('click', async function () {
        clearFormError();

        document.getElementById('matchedPropertyForm').reset();

        try {
            await loadAvailableProperties();

            if (!availableProperties.length) {
                showMessage('No additional published properties are available.', 'info');
                return;
            }

            modal.show();
        } catch (error) {
            showMessage(error.message || 'Unable to load properties.', 'danger');
        }
    });

    document.getElementById('matchedPropertyForm')?.addEventListener('submit', async function (event) {
        event.preventDefault();
        clearFormError();

        const propertyId = Number(
            document.getElementById('matchedPropertySelect').value
        );

        if (!propertyId) {
            showFormError('Please select a property.');
            return;
        }

        const existing = collectCurrentProperties();

        if (existing.some(item => item.property_id === propertyId)) {
            showFormError('This property is already associated with this lead.');
            return;
        }

        const newProperty = {
            property_id: propertyId,
            is_primary: document.getElementById('matchedPropertyPrimary').checked,
            interest_status: document.getElementById('matchedPropertyInterest').value,
            notes: document.getElementById('matchedPropertyNotes').value
        };

        if (newProperty.is_primary) {
            existing.forEach(item => item.is_primary = false);
        }

        existing.push(newProperty);

        try {
            const response = await AdminAPI.put(baseUrl, {
                properties: existing
            });

            if (!response.success) {
                throw new Error(response.message || 'Unable to add property.');
            }

            modal.hide();

            await loadProperties();

            showMessage(response.message || 'Property added successfully.');
        } catch (error) {
            showFormError(error.message || 'Unable to add property.');
        }
    });

    document.getElementById('saveMatchedPropertiesBtn')?.addEventListener('click', async function () {
        const properties = collectCurrentProperties();

        const primaryCount = properties.filter(item => item.is_primary).length;

        if (primaryCount > 1) {
            showMessage('Only one property can be primary.', 'danger');
            return;
        }

        const button = this;
        button.disabled = true;

        try {
            const response = await AdminAPI.put(baseUrl, {
                properties: properties
            });

            if (!response.success) {
                throw new Error(response.message || 'Unable to save property changes.');
            }

            await loadProperties();

            showMessage(response.message || 'Property matching updated.');
        } catch (error) {
            showMessage(error.message || 'Unable to save property changes.', 'danger');
        } finally {
            button.disabled = false;
        }
    });

    list.addEventListener('click', async function (event) {
        const button = event.target.closest('[data-action="remove"]');

        if (!button) return;

        const propertyId = button.dataset.id;

        if (!confirm('Remove this property from the lead?')) return;

        try {
            const response = await AdminAPI.delete(
                `${baseUrl}/${propertyId}`
            );

            if (!response.success) {
                throw new Error(response.message || 'Unable to remove property.');
            }

            await loadProperties();

            showMessage(response.message || 'Property removed successfully.');
        } catch (error) {
            showMessage(error.message || 'Unable to remove property.', 'danger');
        }
    });

    loadProperties();
});