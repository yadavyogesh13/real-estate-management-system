document.addEventListener('DOMContentLoaded', function () {
    const baseUrl = '/admin/master-data/amenities';

    const routes = {
        data: `${baseUrl}/data`,
        options: `${baseUrl}/options`,
        store: baseUrl,
        show: id => `${baseUrl}/${id}`,
        update: id => `${baseUrl}/${id}`,
        status: id => `${baseUrl}/${id}/status`
    };

    let currentPage = 1;
    let amenityModal = null;

    const tableBody = document.getElementById('amenityTableBody');
    const form = document.getElementById('amenityForm');
    const modalElement = document.getElementById('amenityModal');

    if (!tableBody || !form || !modalElement) {
        console.error('Amenity management elements were not found.');
        return;
    }

    amenityModal = new bootstrap.Modal(modalElement);

    // Safely escape values before inserting them into HTML.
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

    function showToast(message, type = 'success') {
        const toastElement = document.getElementById('amenityToast');
        const messageElement = document.getElementById('amenityToastMessage');

        if (!toastElement || !messageElement) return;

        messageElement.textContent = message;

        toastElement.classList.remove('text-bg-success', 'text-bg-danger');
        toastElement.classList.add(
            type === 'error' ? 'text-bg-danger' : 'text-bg-success'
        );

        bootstrap.Toast.getOrCreateInstance(toastElement).show();
    }

    function showFormError(message) {
        const errorElement = document.getElementById('amenityFormError');

        errorElement.textContent = message;
        errorElement.classList.remove('d-none');
    }

    function clearFormError() {
        const errorElement = document.getElementById('amenityFormError');

        errorElement.textContent = '';
        errorElement.classList.add('d-none');
    }

    function getErrorMessage(error) {
        if (error?.errors) {
            return Object.values(error.errors).flat().join('\n');
        }

        return error?.message || 'Something went wrong. Please try again.';
    }

    // Load available amenity groups.
    async function loadOptions() {
        try {
            const response = await AdminAPI.get(routes.options);
            const groups = response?.data?.groups || [];

            const filter = document.getElementById('amenityGroupFilter');
            const suggestions = document.getElementById('amenityGroupSuggestions');

            filter.innerHTML = '<option value="">All Groups</option>';
            suggestions.innerHTML = '';

            groups.forEach(group => {
                const value = String(group);

                filter.insertAdjacentHTML(
                    'beforeend',
                    `<option value="${escapeHtml(value)}">${escapeHtml(value)}</option>`
                );

                suggestions.insertAdjacentHTML(
                    'beforeend',
                    `<option value="${escapeHtml(value)}"></option>`
                );
            });
        } catch (error) {
            console.error('Unable to load amenity options:', error);
        }
    }

    // Load amenities using AJAX.
    async function loadAmenities(page = 1) {
        currentPage = page;

        tableBody.innerHTML = `
            <tr>
                <td colspan="8" class="text-center py-4">
                    Loading amenities...
                </td>
            </tr>
        `;

        const params = new URLSearchParams({
            page: currentPage,
            search: document.getElementById('amenitySearch').value,
            group: document.getElementById('amenityGroupFilter').value,
            is_active: document.getElementById('amenityStatusFilter').value,
            per_page: document.getElementById('amenityPerPage').value
        });

        try {
            const response = await AdminAPI.get(
                `${routes.data}?${params.toString()}`
            );

            const amenities = response?.data || [];
            const meta = response?.meta || {};

            renderAmenities(amenities, meta);
        } catch (error) {
            console.error(error);

            tableBody.innerHTML = `
                <tr>
                    <td colspan="8" class="text-center text-danger py-4">
                        Unable to load amenities.
                    </td>
                </tr>
            `;

            showToast(getErrorMessage(error), 'error');
        }
    }

    function renderAmenities(amenities, meta) {
        if (!Array.isArray(amenities) || amenities.length === 0) {
            tableBody.innerHTML = `
                <tr>
                    <td colspan="8" class="text-center text-muted py-4">
                        No amenities found.
                    </td>
                </tr>
            `;
        } else {
            const perPage = Number(meta.per_page || 20);
            const page = Number(meta.current_page || currentPage);
            const start = ((page - 1) * perPage) + 1;

            tableBody.innerHTML = amenities.map((amenity, index) => {
                const active = Boolean(Number(amenity.is_active));

                return `
                    <tr>
                        <td>${start + index}</td>

                        <td>
                            <strong>${escapeHtml(amenity.name)}</strong>
                        </td>

                        <td>
                            <small>${escapeHtml(amenity.slug)}</small>
                        </td>

                        <td>${escapeHtml(amenity.group || '-')}</td>

                        <td>${escapeHtml(amenity.icon || '-')}</td>

                        <td>${escapeHtml(amenity.sort_order ?? 0)}</td>

                        <td>
                            <span class="badge ${active ? 'bg-success' : 'bg-secondary'}">
                                ${active ? 'Active' : 'Inactive'}
                            </span>
                        </td>

                        <td>
                            <div class="d-flex gap-1">

                                <button type="button"
                                        class="btn btn-sm btn-outline-primary edit-amenity-btn"
                                        data-id="${Number(amenity.id)}"
                                        title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </button>

                                <button type="button"
                                        class="btn btn-sm ${active ? 'btn-outline-danger' : 'btn-outline-success'} toggle-amenity-btn"
                                        data-id="${Number(amenity.id)}"
                                        data-active="${active ? 1 : 0}"
                                        title="${active ? 'Deactivate' : 'Activate'}">
                                    <i class="bi ${active ? 'bi-toggle-on' : 'bi-toggle-off'}"></i>
                                </button>

                            </div>
                        </td>
                    </tr>
                `;
            }).join('');
        }

        AdminUI.renderPagination(
            document.getElementById('amenityPagination'),
            document.getElementById('amenityPaginationInfo'),
            meta,
            loadAmenities
        );
    }

    function resetForm() {
        form.reset();

        document.getElementById('amenityId').value = '';
        document.getElementById('amenitySortOrder').value = 0;
        document.getElementById('amenityIsActive').checked = true;
        document.getElementById('amenitySlug').dataset.manual = 'false';

        clearFormError();
    }

    function generateSlug(value) {
        return String(value)
            .toLowerCase()
            .trim()
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '');
    }

    // Automatically generate slug from name unless manually edited.
    document.getElementById('amenityName').addEventListener('input', function () {
        const slugInput = document.getElementById('amenitySlug');

        if (slugInput.dataset.manual !== 'true') {
            slugInput.value = generateSlug(this.value);
        }
    });

    document.getElementById('amenitySlug').addEventListener('input', function () {
        this.dataset.manual = 'true';
    });

    document.getElementById('addAmenityBtn')?.addEventListener('click', function () {
        resetForm();

        document.getElementById('amenityModalLabel').textContent = 'Add Amenity';
        document.getElementById('saveAmenityBtn').textContent = 'Save Amenity';

        amenityModal.show();
    });

    // Load an existing amenity into the edit form.
    async function editAmenity(id) {
        resetForm();

        try {
            const response = await AdminAPI.get(routes.show(id));
            const amenity = response?.data;

            if (!amenity) {
                throw new Error('Amenity details not found.');
            }

            document.getElementById('amenityId').value = amenity.id;
            document.getElementById('amenityName').value = amenity.name || '';
            document.getElementById('amenitySlug').value = amenity.slug || '';
            document.getElementById('amenitySlug').dataset.manual = 'true';
            document.getElementById('amenityGroup').value = amenity.group || '';
            document.getElementById('amenityIcon').value = amenity.icon || '';
            document.getElementById('amenitySortOrder').value = amenity.sort_order ?? 0;
            document.getElementById('amenityDescription').value = amenity.description || '';
            document.getElementById('amenityIsActive').checked = Boolean(Number(amenity.is_active));

            document.getElementById('amenityModalLabel').textContent = 'Edit Amenity';
            document.getElementById('saveAmenityBtn').textContent = 'Update Amenity';

            amenityModal.show();
        } catch (error) {
            showToast(getErrorMessage(error), 'error');
        }
    }

    // Save or update amenity.
    form.addEventListener('submit', async function (event) {
        event.preventDefault();
        clearFormError();

        const id = document.getElementById('amenityId').value;

        const payload = {
            name: document.getElementById('amenityName').value.trim(),
            slug: document.getElementById('amenitySlug').value.trim(),
            group: document.getElementById('amenityGroup').value.trim() || null,
            icon: document.getElementById('amenityIcon').value.trim() || null,
            sort_order: Number(document.getElementById('amenitySortOrder').value || 0),
            description: document.getElementById('amenityDescription').value.trim() || null,
            is_active: document.getElementById('amenityIsActive').checked
        };

        const saveButton = document.getElementById('saveAmenityBtn');
        saveButton.disabled = true;
        saveButton.textContent = 'Saving...';

        try {
            let response;

            if (id) {
                response = await AdminAPI.put(routes.update(id), payload);
            } else {
                response = await AdminAPI.post(routes.store, payload);
            }

            amenityModal.hide();
            showToast(response?.message || 'Amenity saved successfully.');
            await loadOptions();
            await loadAmenities(currentPage);

        } catch (error) {
            showFormError(getErrorMessage(error));
        } finally {
            saveButton.disabled = false;
            saveButton.textContent = id ? 'Update Amenity' : 'Save Amenity';
        }
    });

    // Activate or deactivate amenity.
    async function toggleAmenity(id, currentlyActive) {
        const action = currentlyActive ? 'deactivate' : 'activate';

        if (!confirm(`Are you sure you want to ${action} this amenity?`)) {
            return;
        }

        try {
            const response = await AdminAPI.patch(routes.status(id), {
                is_active: !currentlyActive
            });

            showToast(response?.message || `Amenity ${action}d successfully.`);
            await loadOptions();
            await loadAmenities(currentPage);

        } catch (error) {
            showToast(getErrorMessage(error), 'error');
        }
    }

    // Event delegation for table actions.
    tableBody.addEventListener('click', function (event) {
        const editButton = event.target.closest('.edit-amenity-btn');
        const toggleButton = event.target.closest('.toggle-amenity-btn');

        if (editButton) {
            editAmenity(editButton.dataset.id);
            return;
        }

        if (toggleButton) {
            toggleAmenity(
                toggleButton.dataset.id,
                toggleButton.dataset.active === '1'
            );
        }
    });

    // Filters.
    let searchTimeout = null;

    document.getElementById('amenitySearch').addEventListener('input', function () {
        clearTimeout(searchTimeout);

        searchTimeout = setTimeout(() => {
            loadAmenities(1);
        }, 400);
    });

    [
        'amenityGroupFilter',
        'amenityStatusFilter',
        'amenityPerPage'
    ].forEach(id => {
        document.getElementById(id).addEventListener('change', () => {
            loadAmenities(1);
        });
    });

    // Initial page load.
    async function initialize() {
        await loadOptions();
        await loadAmenities(1);
    }

    initialize();
});