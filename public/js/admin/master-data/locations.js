
document.addEventListener('DOMContentLoaded', function () {

    const tableBody = document.getElementById('locationTableBody');
    const searchInput = document.getElementById('locationSearch');
    const typeFilter = document.getElementById('locationTypeFilter');
    const statusFilter = document.getElementById('locationStatusFilter');
    const perPageSelect = document.getElementById('locationPerPage');
    const pagination = document.getElementById('locationPagination');
    const paginationInfo = document.getElementById('locationPaginationInfo');

    const modalElement = document.getElementById('locationModal');
    const modal = bootstrap.Modal.getOrCreateInstance(modalElement);

    const form = document.getElementById('locationForm');
    const saveButton = document.getElementById('saveLocationBtn');

    const toastElement = document.getElementById('locationToast');
    const toastMessage = document.getElementById('locationToastMessage');
    const toast = bootstrap.Toast.getOrCreateInstance(toastElement);

    let currentPage = 1;
    let searchTimer = null;

    const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, char => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    })[char]);

    function showToast(message) {
        toastMessage.textContent = message;
        toast.show();
    }

    function clearErrors() {
        form.querySelectorAll('.is-invalid').forEach(element => {
            element.classList.remove('is-invalid');
        });

        form.querySelectorAll('.invalid-feedback').forEach(element => {
            element.textContent = '';
        });
    }

    function showValidationErrors(errors) {
        clearErrors();

        Object.entries(errors || {}).forEach(([field, messages]) => {
            const input = form.querySelector(`[name="${field}"]`);

            const errorElement = document.getElementById(
                'location' + field.charAt(0).toUpperCase() + field.slice(1) + 'Error'
            );

            if (input) {
                input.classList.add('is-invalid');
            }

            if (errorElement) {
                errorElement.textContent = messages[0];
            }
        });
    }

    async function loadParentLocations(selectedId = null, editingId = null) {

        const response = await AdminAPI.get(LOCATION_ROUTES.options);

        if (!response.success) {
            throw new Error(response.message || 'Unable to load parent locations.');
        }

        const select = document.getElementById('locationParent');

        select.innerHTML = '<option value="">No Parent Location</option>';

        response.data.forEach(location => {

            // Prevent selecting itself as its own parent.
            if (Number(location.id) === Number(editingId)) {
                return;
            }

            const option = document.createElement('option');

            option.value = location.id;
            option.textContent = location.name;

            if (Number(location.id) === Number(selectedId)) {
                option.selected = true;
            }

            select.appendChild(option);
        });
    }

    async function loadLocations(page = 1) {

        currentPage = page;

        tableBody.innerHTML = `
            <tr>
                <td colspan="8" class="text-center py-4">
                    Loading locations...
                </td>
            </tr>
        `;

        const params = new URLSearchParams({
            page: currentPage,
            search: searchInput.value.trim(),
            location_type: typeFilter.value,
            is_active: statusFilter.value,
            per_page: perPageSelect.value
        });

        try {

            const response = await AdminAPI.get(
                `${LOCATION_ROUTES.data}?${params.toString()}`
            );

            if (!response.success) {
                throw new Error(response.message || 'Unable to load locations.');
            }

            renderLocations(response.data || []);
            AdminUI.renderPagination(pagination, paginationInfo, response.meta, loadLocations);

        } catch (error) {

            tableBody.innerHTML = `
                <tr>
                    <td colspan="8" class="text-center text-danger py-4">
                        ${escapeHtml(error.message)}
                    </td>
                </tr>
            `;
        }
    }

    function renderLocations(locations) {

        if (!locations.length) {
            tableBody.innerHTML = `
                <tr>
                    <td colspan="8" class="text-center text-muted py-4">
                        No locations found.
                    </td>
                </tr>
            `;
            return;
        }

        const start = (currentPage - 1) * Number(perPageSelect.value);

        tableBody.innerHTML = locations.map((location, index) => {

            const isActive = Boolean(Number(location.is_active));

            return `
                <tr>
                    <td>${start + index + 1}</td>

                    <td>
                        <strong>${escapeHtml(location.name)}</strong>
                    </td>

                    <td>${escapeHtml(location.parent?.name || '-')}</td>

                    <td>
                        ${escapeHtml(location.location_type || '-')}
                    </td>

                    <td>${escapeHtml(location.slug || '-')}</td>

                    <td>${escapeHtml(location.pincode || '-')}</td>

                    <td>
                        <span class="badge ${isActive ? 'bg-success' : 'bg-secondary'}">
                            ${isActive ? 'Active' : 'Inactive'}
                        </span>
                    </td>

                    <td>
                        <button
                            class="btn btn-sm btn-outline-primary edit-location"
                            data-id="${location.id}"
                            title="Edit"
                        >
                            <i class="bi bi-pencil"></i>
                        </button>

                        <button
                            class="btn btn-sm btn-outline-${isActive ? 'danger' : 'success'} toggle-location-status"
                            data-id="${location.id}"
                            data-status="${isActive ? 0 : 1}"
                            title="${isActive ? 'Deactivate' : 'Activate'}"
                        >
                            <i class="bi bi-${isActive ? 'toggle-on' : 'toggle-off'}"></i>
                        </button>
                    </td>
                </tr>
            `;
        }).join('');
    }

    function resetForm() {

        form.reset();

        document.getElementById('locationId').value = '';
        document.getElementById('locationIsActive').checked = true;
        document.getElementById('locationSortOrder').value = 0;

        clearErrors();
    }

    async function openAddModal() {

        resetForm();

        document.getElementById('locationModalLabel').textContent = 'Add Location';
        saveButton.textContent = 'Save Location';

        try {
            await loadParentLocations();
            modal.show();
        } catch (error) {
            showToast(error.message);
        }
    }

    async function openEditModal(id) {

        resetForm();

        try {

            const response = await AdminAPI.get(
                `${LOCATION_ROUTES.show}/${id}`
            );

            if (!response.success) {
                throw new Error(response.message || 'Unable to load location.');
            }

            const location = response.data;

            document.getElementById('locationId').value = location.id;
            document.getElementById('locationName').value = location.name || '';
            document.getElementById('locationSlug').value = location.slug || '';
            document.getElementById('locationType').value = location.location_type || '';
            document.getElementById('locationPincode').value = location.pincode || '';
            document.getElementById('locationCode').value = location.code || '';
            document.getElementById('locationSortOrder').value = location.sort_order ?? 0;
            document.getElementById('locationIsActive').checked =
                Boolean(Number(location.is_active));

            await loadParentLocations(location.parent_id, location.id);

            document.getElementById('locationModalLabel').textContent = 'Edit Location';
            saveButton.textContent = 'Update Location';

            modal.show();

        } catch (error) {
            showToast(error.message);
        }
    }

    form.addEventListener('submit', async function (event) {

        event.preventDefault();

        clearErrors();

        const id = document.getElementById('locationId').value;

        const payload = {
            name: document.getElementById('locationName').value.trim(),
            slug: document.getElementById('locationSlug').value.trim(),
            location_type: document.getElementById('locationType').value,
            parent_id: document.getElementById('locationParent').value || null,
            pincode: document.getElementById('locationPincode').value.trim() || null,
            code: document.getElementById('locationCode').value.trim() || null,
            sort_order: Number(document.getElementById('locationSortOrder').value || 0),
            is_active: document.getElementById('locationIsActive').checked ? 1 : 0
        };

        saveButton.disabled = true;
        saveButton.textContent = 'Saving...';

        try {

            let response;

            if (id) {
                response = await AdminAPI.put(
                    `${LOCATION_ROUTES.update}/${id}`,
                    payload
                );
            } else {
                response = await AdminAPI.post(
                    LOCATION_ROUTES.store,
                    payload
                );
            }

            if (!response.success) {
                throw new Error(response.message || 'Unable to save location.');
            }

            modal.hide();

            showToast(response.message || 'Location saved successfully.');

            await loadLocations(currentPage);

        } catch (error) {

            if (error.errors) {
                showValidationErrors(error.errors);
            } else {
                showToast(error.message || 'Something went wrong.');
            }

        } finally {

            saveButton.disabled = false;

            saveButton.textContent = id
                ? 'Update Location'
                : 'Save Location';
        }
    });

    tableBody.addEventListener('click', async function (event) {

        const editButton = event.target.closest('.edit-location');
        const statusButton = event.target.closest('.toggle-location-status');

        if (editButton) {
            await openEditModal(editButton.dataset.id);
            return;
        }

        if (statusButton) {

            const id = statusButton.dataset.id;
            const status = Number(statusButton.dataset.status);

            const action = status ? 'activate' : 'deactivate';

            if (!confirm(`Are you sure you want to ${action} this location?`)) {
                return;
            }

            try {

                const response = await AdminAPI.patch(
                    `${LOCATION_ROUTES.status}/${id}/status`,
                    { is_active: status }
                );

                if (!response.success) {
                    throw new Error(response.message || 'Status update failed.');
                }

                showToast(response.message || 'Location status updated.');

                await loadLocations(currentPage);

            } catch (error) {
                showToast(error.message);
            }
        }
    });

    document.getElementById('addLocationBtn')
        ?.addEventListener('click', openAddModal);

    searchInput.addEventListener('input', function () {

        clearTimeout(searchTimer);

        searchTimer = setTimeout(() => {
            loadLocations(1);
        }, 400);
    });

    typeFilter.addEventListener('change', () => loadLocations(1));

    statusFilter.addEventListener('change', () => loadLocations(1));

    perPageSelect.addEventListener('change', () => loadLocations(1));

    // Automatically generate slug from location name.
    document.getElementById('locationName').addEventListener('input', function () {

        const slugInput = document.getElementById('locationSlug');

        if (slugInput.dataset.manual === 'true') return;

        slugInput.value = this.value
            .toLowerCase()
            .trim()
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-|-$/g, '');
    });

    document.getElementById('locationSlug').addEventListener('input', function () {
        this.dataset.manual = 'true';
    });

    modalElement.addEventListener('hidden.bs.modal', resetForm);

    loadLocations(1);

});
