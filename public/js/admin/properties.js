let propertyModal;
let currentPage = 1;
let searchTimer = null;
let propertyOptions = {};

document.addEventListener('DOMContentLoaded', async function () {
    propertyModal = new bootstrap.Modal(
        document.getElementById('propertyModal')
    );

    await loadPropertyOptions();
    await loadProperties();

    bindPropertyEvents();
});


// --------------------------------------------------
// HTML escaping
// --------------------------------------------------

function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, char => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    })[char]);
}


// --------------------------------------------------
// Notifications
// --------------------------------------------------

function showToast(message, type = 'success') {
    const toastElement = document.getElementById('propertyToast');
    const toastMessage = document.getElementById('propertyToastMessage');

    // Prevent JavaScript errors if toast HTML is missing.
    if (!toastElement || !toastMessage) {
        console.error('Toast elements not found in property index Blade file.');
        console.log(message);
        return;
    }

    toastElement.className = `toast align-items-center border-0 text-bg-${type}`;

    toastMessage.textContent = message;

    if (typeof bootstrap !== 'undefined' && bootstrap.Toast) {
        const toast = bootstrap.Toast.getOrCreateInstance(toastElement);
        toast.show();
    } else {
        console.error('Bootstrap Toast JavaScript is not loaded.');
    }
}


// --------------------------------------------------
// Load dropdown options
// --------------------------------------------------

async function loadPropertyOptions() {
    try {
        const response = await AdminAPI.get('/admin/properties/options');

        propertyOptions = response;

        const categoryOptions = response.categories.map(category => `
            <option value="${category.id}">
                ${escapeHtml(category.name)}
            </option>
        `).join('');

        const locationOptions = response.locations.map(location => `
            <option value="${location.id}">
                ${escapeHtml(location.name)}
            </option>
        `).join('');

        document.getElementById('filterCategory').innerHTML =
            '<option value="">All categories</option>' + categoryOptions;

        document.getElementById('filterLocation').innerHTML =
            '<option value="">All locations</option>' + locationOptions;

        document.getElementById('category_id').innerHTML =
            '<option value="">Select category</option>' + categoryOptions;

        document.getElementById('location_id').innerHTML =
            '<option value="">Select location</option>' + locationOptions;

        document.getElementById('amenitiesList').innerHTML =
            response.amenities.map(amenity => `
                <div class="col-md-3">
                    <div class="form-check">
                        <input
                            type="checkbox"
                            class="form-check-input amenity-checkbox"
                            name="amenity_ids[]"
                            value="${amenity.id}"
                            id="amenity_${amenity.id}">

                        <label class="form-check-label"
                               for="amenity_${amenity.id}">
                            ${escapeHtml(amenity.name)}
                        </label>
                    </div>
                </div>
            `).join('');

    } catch (error) {
        showToast(error.message || 'Unable to load dropdown options.', 'danger');
    }
}


// --------------------------------------------------
// Fetch property list
// --------------------------------------------------

async function loadProperties(page = 1) {
    currentPage = page;

    const params = new URLSearchParams({
        page,
        search: document.getElementById('search').value,
        status: document.getElementById('filterStatus').value,
        listing_type: document.getElementById('filterListingType').value,
        category_id: document.getElementById('filterCategory').value,
        location_id: document.getElementById('filterLocation').value
    });

    // Featured filter
    const featuredFilter = document.getElementById('featuredFilter');

    if (featuredFilter && featuredFilter.value !== '') {
        params.set('is_featured', featuredFilter.value);
    }

    const tbody = document.getElementById('propertiesTableBody');

    tbody.innerHTML = `
        <tr>
            <td colspan="9" class="text-center py-4">
                <div class="spinner-border spinner-border-sm"></div>
                Loading properties...
            </td>
        </tr>
    `;

    try {
        const response = await AdminAPI.get(
            `/admin/properties/data?${params.toString()}`
        );

        renderProperties(response.data || []);
        renderPagination(response.meta);

    } catch (error) {
        tbody.innerHTML = `
            <tr>
                <td colspan="9" class="text-center text-danger">
                    ${escapeHtml(error.message)}
                </td>
            </tr>
        `;
    }
}



// --------------------------------------------------
// Render property table
// --------------------------------------------------

function renderProperties(properties) {
    const tbody = document.getElementById('propertiesTableBody');

    if (!properties.length) {
        tbody.innerHTML = `
            <tr>
                <td colspan="9" class="text-center py-4">
                    No properties found.
                </td>
            </tr>
        `;
        return;
    }

    tbody.innerHTML = properties.map(property => {
        const image = property.image_url
            ? `<img src="${escapeHtml(property.image_url)}"
                    width="55" height="45"
                    class="rounded object-fit-cover"
                    alt="">`
            : '<span class="text-muted">No image</span>';

        const statusClass = {
            draft: 'secondary',
            published: 'success',
            sold: 'primary',
            rented: 'info',
            inactive: 'dark'
        }[property.status] || 'secondary';

        return `
            <tr>
                <td>${image}</td>
                <td>
                    <strong>${escapeHtml(property.title)}</strong>
                    <div class="small text-muted">${escapeHtml(property.property_code)}</div>
                </td>
                <td>${escapeHtml(property.category)}</td>
                <td>${escapeHtml(property.location)}</td>
                <td>₹${Number(property.price || 0).toLocaleString('en-IN')}</td>
                <td>${escapeHtml(property.listing_type)}</td>

                <td>
                    <span class="badge text-bg-${statusClass}">
                        ${escapeHtml(property.status)}
                    </span>
                </td>

                <td>
                    ${property.is_featured
                ? '<span class="badge text-bg-warning">Featured</span>'
                : '<span class="text-muted">—</span>'}
                </td>

                <td>
                    <div class="btn-group btn-group-sm">
                        <button type="button"
                                class="btn btn-sm btn-outline-warning toggle-featured-property"
                                data-id="${property.id}"
                                data-featured="${property.is_featured ? 1 : 0}"
                                title="${property.is_featured ? 'Remove Featured' : 'Mark as Featured'}">

                            <i class="bi ${property.is_featured
                                ? 'bi-star-fill'
                                : 'bi-star'}"></i>
                        </button>
                        <button class="btn btn-outline-primary"
                                onclick="editProperty(${property.id})"
                                title="Edit">
                            <i class="bi bi-pencil"></i>
                        </button>

                        <button class="btn btn-outline-secondary"
                                onclick="changePropertyStatus(
                                    ${property.id},
                                    '${escapeHtml(property.status)}'
                                )"
                                title="Change status">
                            <i class="bi bi-arrow-repeat"></i>
                        </button>

                        <button class="btn btn-sm btn-outline-info manage-property-images"
                                data-id="${property.id}"
                                data-title="${escapeHtml(property.title)}"
                                title="Manage Images">
                            <i class="bi bi-images"></i>
                        </button>

                        <button type="button"
                                class="btn btn-sm btn-outline-warning manage-property-documents"
                                data-id="${property.id}"
                                data-title="${escapeHtml(property.title)}"
                                title="Manage Documents">
                            <i class="bi bi-file-earmark-text"></i>
                        </button>

                        <button type="button"
                            class="btn btn-sm btn-outline-secondary view-property-history"
                            data-id="${property.id}"
                            data-title="${escapeHtml(property.title)}"
                            title="View Status History">

                            <i class="bi bi-clock-history"></i>
                        </button>


                        <button type="button"
                            class="btn btn-sm btn-outline-primary view-property-enquiries"
                            data-id="${property.id}"
                            data-title="${escapeHtml(property.title)}"
                            title="View Enquiries">

                            <i class="bi bi-envelope"></i>
                        </button>


                        <button class="btn btn-outline-danger"
                                onclick="deleteProperty(${property.id})"
                                title="Delete">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `;
    }).join('');
}


// --------------------------------------------------
// Pagination
// --------------------------------------------------

function renderPagination(meta) {
    const container = document.getElementById('pagination');

    if (!meta || meta.last_page <= 1) {
        container.innerHTML = '';
    } else {
        let html = `
            <div class="btn-group btn-group-sm">
                <button class="btn btn-outline-secondary"
                        ${meta.current_page <= 1 ? 'disabled' : ''}
                        onclick="loadProperties(${meta.current_page - 1})">
                    Previous
                </button>
        `;

        for (let page = 1; page <= meta.last_page; page++) {
            html += `
                <button class="btn ${page === meta.current_page
                    ? 'btn-primary'
                    : 'btn-outline-secondary'
                }"
                onclick="loadProperties(${page})">
                    ${page}
                </button>
            `;
        }

        html += `
                <button class="btn btn-outline-secondary"
                        ${meta.current_page >= meta.last_page ? 'disabled' : ''}
                        onclick="loadProperties(${meta.current_page + 1})">
                    Next
                </button>
            </div>
        `;

        container.innerHTML = html;
    }

    const start = meta.total === 0
        ? 0
        : ((meta.current_page - 1) * meta.per_page) + 1;

    const end = Math.min(meta.current_page * meta.per_page, meta.total);

    document.getElementById('paginationInfo').textContent =
        `Showing ${start}–${end} of ${meta.total} properties`;
}


// --------------------------------------------------
// Reset form
// --------------------------------------------------

function resetPropertyForm() {
    const form = document.getElementById('propertyForm');

    form.reset();

    document.getElementById('propertyId').value = '';
    document.getElementById('imagePreview').innerHTML = '';
    document.getElementById('existingImages').innerHTML = '';
    document.getElementById('existingImagesSection').classList.add('d-none');
    document.getElementById('formError').classList.add('d-none');

    form.querySelectorAll('.is-invalid').forEach(element => {
        element.classList.remove('is-invalid');
    });

    form.querySelectorAll('.invalid-feedback').forEach(element => {
        element.remove();
    });
}


// --------------------------------------------------
// Open create modal
// --------------------------------------------------

function openCreateModal() {
    resetPropertyForm();

    document.getElementById('propertyModalTitle').textContent =
        'Add Property';

    propertyModal.show();
}


// --------------------------------------------------
// Edit property
// --------------------------------------------------

async function editProperty(id) {
    resetPropertyForm();

    try {
        const response = await AdminAPI.get(`/admin/properties/${id}`);

        const property = response.data;
        const form = document.getElementById('propertyForm');

        document.getElementById('propertyId').value = property.id;

        Object.keys(property).forEach(key => {
            const field = form.elements.namedItem(key);

            if (!field || field instanceof RadioNodeList) {
                return;
            }

            if (field.type === 'checkbox') {
                field.checked = Boolean(property[key]);
            } else if (field.type !== 'file') {
                field.value = property[key] ?? '';
            }
        });

        // Amenities
        (property.amenity_ids || []).forEach(id => {
            const checkbox = document.getElementById(`amenity_${id}`);
            if (checkbox) checkbox.checked = true;
        });

        // Existing images
        renderExistingImages(property.images || []);

        document.getElementById('propertyModalTitle').textContent =
            'Edit Property';

        propertyModal.show();

    } catch (error) {
        showToast(error.message || 'Unable to load property.', 'danger');
    }
}


// --------------------------------------------------
// Existing image rendering
// --------------------------------------------------

function renderExistingImages(images) {
    const container = document.getElementById('existingImages');

    if (!images.length) {
        document.getElementById('existingImagesSection').classList.add('d-none');
        return;
    }

    document.getElementById('existingImagesSection').classList.remove('d-none');

    container.innerHTML = images.map(image => `
        <div class="col-md-3" id="propertyImage_${image.id}">
            <div class="card">
                <img src="${escapeHtml(image.url)}"
                     class="card-img-top"
                     style="height:130px;object-fit:cover"
                     alt="${escapeHtml(image.alt)}">

                <div class="card-body p-2">
                    ${image.is_primary
            ? '<span class="badge text-bg-success">Primary</span>'
            : `<button type="button"
                                   class="btn btn-sm btn-outline-success"
                                   onclick="setPrimaryImage(
                                       ${document.getElementById('propertyId').value},
                                       ${image.id}
                                   )">
                               Make Primary
                           </button>`}

                    <button type="button"
                            class="btn btn-sm btn-outline-danger"
                            onclick="deletePropertyImage(
                                ${document.getElementById('propertyId').value},
                                ${image.id}
                            )">
                        Delete
                    </button>
                </div>
            </div>
        </div>
    `).join('');
}


// --------------------------------------------------
// Image preview
// --------------------------------------------------

document.getElementById('propertyImages').addEventListener('change', function () {
    const container = document.getElementById('imagePreview');

    container.innerHTML = '';

    const files = Array.from(this.files);

    files.forEach(file => {
        if (!file.type.startsWith('image/')) return;

        const url = URL.createObjectURL(file);

        container.innerHTML += `
            <div class="col-md-2">
                <img src="${url}"
                     class="img-thumbnail"
                     style="height:100px;width:100%;object-fit:cover"
                     alt="">
            </div>
        `;
    });
});


// --------------------------------------------------
// Create / Update property
// --------------------------------------------------

const propertyForm = document.getElementById('propertyForm');

if (propertyForm) {
    propertyForm.addEventListener('submit', async function (e) {
        e.preventDefault();

        const form = this;
        const propertyId = document.getElementById('propertyId').value;
        const button = document.getElementById('savePropertyBtn');

        const formData = new FormData(form);

        if (propertyId) {
            // Laravel method spoofing is important for multipart updates.
            formData.append('_method', 'PUT');
        }

        // Clear previous validation errors.
        clearValidationErrors();

        button.disabled = true;
        button.textContent = 'Saving...';

        try {
            const url = propertyId
                ? `/admin/properties/${propertyId}`
                : '/admin/properties';

            const response = await AdminAPI.request(url, {
                method: 'POST',
                body: formData
            });

            propertyModal.hide();

            showToast(response.message || 'Property saved successfully.');

            await loadProperties(currentPage);

        } catch (error) {
            if (error.type === 'validation') {
                showValidationErrors(error.errors);
            } else {
                showToast(error.message || 'Unable to save property.', 'danger');
            }
        } finally {
            button.disabled = false;
            button.textContent = 'Save Property';
        }
    });
} else {
    console.error('Property form not found. Check form ID in form.blade.php');
}

// --------------------------------------------------
// Validation display
// --------------------------------------------------

function clearValidationErrors() {
    document.querySelectorAll('#propertyForm .is-invalid').forEach(field => {
        field.classList.remove('is-invalid');
    });

    document.querySelectorAll('#propertyForm .invalid-feedback').forEach(error => {
        error.remove();
    });

    document.getElementById('formError').classList.add('d-none');
}

function showValidationErrors(errors) {
    Object.entries(errors).forEach(([key, messages]) => {
        const fieldName = key.replace(/\.(\d+)/g, '[$1]');
        const field = document.querySelector(
            `#propertyForm [name="${CSS.escape(fieldName)}"]`
        );

        if (field) {
            field.classList.add('is-invalid');

            const error = document.createElement('div');
            error.className = 'invalid-feedback';
            error.textContent = messages[0];

            field.insertAdjacentElement('afterend', error);
        }
    });

    const firstMessage = Object.values(errors)[0]?.[0];

    if (firstMessage) {
        const errorBox = document.getElementById('formError');
        errorBox.textContent = firstMessage;
        errorBox.classList.remove('d-none');
    }
}


// --------------------------------------------------
// Delete property
// --------------------------------------------------

async function deleteProperty(id) {
    if (!confirm('Are you sure you want to delete this property?')) {
        return;
    }

    try {
        const response = await AdminAPI.delete(`/admin/properties/${id}`);

        showToast(response.message);
        await loadProperties(currentPage);

    } catch (error) {
        showToast(error.message || 'Unable to delete property.', 'danger');
    }
}


// --------------------------------------------------
// Change status
// --------------------------------------------------

async function changePropertyStatus(id, currentStatus) {
    const statuses = ['draft', 'published', 'sold', 'rented', 'inactive'];

    const newStatus = prompt(
        `Enter new status:\n${statuses.join(', ')}`,
        currentStatus
    );

    if (!newStatus || !statuses.includes(newStatus)) {
        return;
    }

    try {
        const response = await AdminAPI.patch(
            `/admin/properties/${id}/status`,
            { status: newStatus }
        );

        showToast(response.message);
        await loadProperties(currentPage);

    } catch (error) {
        showToast(error.message || 'Unable to update status.', 'danger');
    }
}


// --------------------------------------------------
// Set primary image
// --------------------------------------------------

async function setPrimaryImage(propertyId, imageId) {
    try {
        const response = await AdminAPI.patch(
            `/admin/properties/${propertyId}/images/${imageId}/primary`,
            {}
        );

        showToast(response.message);
        await editProperty(propertyId);

    } catch (error) {
        showToast(error.message || 'Unable to update primary image.', 'danger');
    }
}


// --------------------------------------------------
// Delete property image
// --------------------------------------------------

async function deletePropertyImage(propertyId, imageId) {
    if (!confirm('Delete this image?')) return;

    try {
        const response = await AdminAPI.delete(
            `/admin/properties/${propertyId}/images/${imageId}`
        );

        showToast(response.message);
        await editProperty(propertyId);

    } catch (error) {
        showToast(error.message || 'Unable to delete image.', 'danger');
    }
}


// --------------------------------------------------
// Event bindings
// --------------------------------------------------

function bindPropertyEvents() {
    document.getElementById('addPropertyBtn')?.addEventListener(
        'click',
        openCreateModal
    );

    document.getElementById('search').addEventListener('input', function () {
        clearTimeout(searchTimer);

        searchTimer = setTimeout(() => {
            loadProperties(1);
        }, 400);
    });

    [
        'filterStatus',
        'filterListingType',
        'filterCategory',
        'filterLocation'
    ].forEach(id => {
        document.getElementById(id).addEventListener('change', () => {
            loadProperties(1);
        });
    });

    document.getElementById('resetFilters').addEventListener('click', () => {
        document.getElementById('search').value = '';
        document.getElementById('filterStatus').value = '';
        document.getElementById('filterListingType').value = '';
        document.getElementById('filterCategory').value = '';
        document.getElementById('filterLocation').value = '';

        loadProperties(1);
    });
}

// Toggle featured property status
document.addEventListener('click', async function (event) {

    const button = event.target.closest('.toggle-featured-property');

    if (!button) return;

    const propertyId = button.dataset.id;

    const currentStatus = button.dataset.featured === '1';

    const newStatus = !currentStatus;

    button.disabled = true;

    try {

        const response = await AdminAPI.patch(
            `/admin/properties/${propertyId}/featured`,
            {
                is_featured: newStatus ? 1 : 0
            }
        );

        if (!response.success) {
            throw new Error(
                response.message || 'Unable to update featured status.'
            );
        }

        if (typeof window.showToast === 'function') {
            window.showToast(response.message, 'success');
        }

        // Refresh property listing.
        if (typeof window.loadProperties === 'function') {
            window.loadProperties();
        } else if (typeof window.refreshPropertyList === 'function') {
            window.refreshPropertyList();
        }

    } catch (error) {

        alert(error.message);

    } finally {

        button.disabled = false;

    }

});


document.getElementById('featuredFilter')
    ?.addEventListener('change', function () {
        loadProperties(1);
    });
