
document.addEventListener('DOMContentLoaded', function () {

    const tableBody = document.getElementById('categoryTableBody');
    const searchInput = document.getElementById('categorySearch');
    const statusFilter = document.getElementById('categoryStatusFilter');
    const perPageSelect = document.getElementById('categoryPerPage');
    const pagination = document.getElementById('categoryPagination');
    const paginationInfo = document.getElementById('categoryPaginationInfo');

    const categoryModalElement = document.getElementById('categoryModal');
    const categoryModal = bootstrap.Modal.getOrCreateInstance(categoryModalElement);

    const categoryForm = document.getElementById('categoryForm');
    const saveButton = document.getElementById('saveCategoryBtn');

    const toastElement = document.getElementById('categoryToast');
    const toastMessage = document.getElementById('categoryToastMessage');
    const categoryToast = bootstrap.Toast.getOrCreateInstance(toastElement);

    let currentPage = 1;
    let searchTimer = null;

    const escapeHtml = (value) => {
        return String(value ?? '').replace(/[&<>"']/g, char => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        })[char]);
    };

    function showToast(message) {
        toastMessage.textContent = message;
        categoryToast.show();
    }

    function clearErrors() {
        categoryForm.querySelectorAll('.is-invalid').forEach(element => {
            element.classList.remove('is-invalid');
        });

        categoryForm.querySelectorAll('.invalid-feedback').forEach(element => {
            element.textContent = '';
        });
    }

    function showValidationErrors(errors) {
        clearErrors();

        Object.entries(errors || {}).forEach(([field, messages]) => {

            const input = categoryForm.querySelector(`[name="${field}"]`);
            const errorElement = document.getElementById(
                'category' + field.charAt(0).toUpperCase() + field.slice(1) + 'Error'
            );

            if (input) {
                input.classList.add('is-invalid');
            }

            if (errorElement) {
                errorElement.textContent = messages[0];
            }
        });
    }

    async function loadParentCategories(selectedId = null, editingId = null) {

        const response = await AdminAPI.get(CATEGORY_ROUTES.options);

        if (!response.success) {
            throw new Error(response.message || 'Unable to load categories.');
        }

        const select = document.getElementById('categoryParent');

        select.innerHTML = '<option value="">Main Category</option>';

        response.data.forEach(category => {

            if (Number(category.id) === Number(editingId)) {
                return;
            }

            const option = document.createElement('option');

            option.value = category.id;
            option.textContent = category.name;

            if (Number(category.id) === Number(selectedId)) {
                option.selected = true;
            }

            select.appendChild(option);
        });
    }

    async function loadCategories(page = 1) {

        currentPage = page;

        tableBody.innerHTML = `
            <tr>
                <td colspan="7" class="text-center py-4">
                    Loading categories...
                </td>
            </tr>
        `;

        const params = new URLSearchParams({
            page: currentPage,
            search: searchInput.value.trim(),
            is_active: statusFilter.value,
            per_page: perPageSelect.value
        });

        try {

            const response = await AdminAPI.get(
                `${CATEGORY_ROUTES.data}?${params.toString()}`
            );

            if (!response.success) {
                throw new Error(response.message || 'Unable to load categories.');
            }

            renderCategories(response.data || []);
            AdminUI.renderPagination(pagination, paginationInfo, response.meta, loadCategories);

        } catch (error) {

            tableBody.innerHTML = `
                <tr>
                    <td colspan="7" class="text-center text-danger py-4">
                        ${escapeHtml(error.message)}
                    </td>
                </tr>
            `;
        }
    }

    function renderCategories(categories) {

        if (!categories.length) {
            tableBody.innerHTML = `
                <tr>
                    <td colspan="7" class="text-center text-muted py-4">
                        No categories found.
                    </td>
                </tr>
            `;
            return;
        }

        const start = (currentPage - 1) * Number(perPageSelect.value);

        tableBody.innerHTML = categories.map((category, index) => {

            const isActive = Boolean(Number(category.is_active));

            return `
                <tr>
                    <td>${start + index + 1}</td>

                    <td>
                        <strong>${escapeHtml(category.name)}</strong>
                    </td>

                    <td>
                        ${escapeHtml(category.parent?.name || '-')}
                    </td>

                    <td>
                        ${escapeHtml(category.slug || '-')}
                    </td>

                    <td>${escapeHtml(category.sort_order ?? 0)}</td>

                    <td>
                        <span class="badge ${isActive ? 'bg-success' : 'bg-secondary'}">
                            ${isActive ? 'Active' : 'Inactive'}
                        </span>
                    </td>

                    <td>
                        <button
                            class="btn btn-sm btn-outline-primary edit-category"
                            data-id="${category.id}"
                            title="Edit"
                        >
                            <i class="bi bi-pencil"></i>
                        </button>

                        <button
                            class="btn btn-sm btn-outline-${isActive ? 'danger' : 'success'} toggle-category-status"
                            data-id="${category.id}"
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

        categoryForm.reset();

        document.getElementById('categoryId').value = '';
        document.getElementById('categoryIsActive').checked = true;
        document.getElementById('categorySortOrder').value = 0;

        clearErrors();
    }

    function openAddModal() {

        resetForm();

        document.getElementById('categoryModalLabel').textContent = 'Add Category';
        saveButton.textContent = 'Save Category';

        loadParentCategories()
            .then(() => categoryModal.show())
            .catch(error => showToast(error.message));
    }

    async function openEditModal(id) {

        resetForm();

        try {

            const response = await AdminAPI.get(
                `${CATEGORY_ROUTES.show}/${id}`
            );

            if (!response.success) {
                throw new Error(response.message || 'Unable to load category.');
            }

            const category = response.data;

            document.getElementById('categoryId').value = category.id;
            document.getElementById('categoryName').value = category.name || '';
            document.getElementById('categorySlug').value = category.slug || '';
            document.getElementById('categorySortOrder').value = category.sort_order ?? 0;
            document.getElementById('categoryDescription').value = category.description || '';
            document.getElementById('categoryIsActive').checked = Boolean(Number(category.is_active));

            await loadParentCategories(category.parent_id, category.id);

            document.getElementById('categoryModalLabel').textContent = 'Edit Category';
            saveButton.textContent = 'Update Category';

            categoryModal.show();

        } catch (error) {
            showToast(error.message);
        }
    }

    categoryForm.addEventListener('submit', async function (event) {

        event.preventDefault();

        clearErrors();

        const id = document.getElementById('categoryId').value;

        const payload = {
            name: document.getElementById('categoryName').value.trim(),
            slug: document.getElementById('categorySlug').value.trim(),
            parent_id: document.getElementById('categoryParent').value || null,
            description: document.getElementById('categoryDescription').value.trim(),
            sort_order: Number(document.getElementById('categorySortOrder').value || 0),
            is_active: document.getElementById('categoryIsActive').checked ? 1 : 0
        };

        saveButton.disabled = true;
        saveButton.textContent = 'Saving...';

        try {

            let response;

            if (id) {
                response = await AdminAPI.put(
                    `${CATEGORY_ROUTES.update}/${id}`,
                    payload
                );
            } else {
                response = await AdminAPI.post(
                    CATEGORY_ROUTES.store,
                    payload
                );
            }

            if (!response.success) {
                throw new Error(response.message || 'Unable to save category.');
            }

            categoryModal.hide();

            showToast(response.message || 'Category saved successfully.');

            await loadCategories(currentPage);

        } catch (error) {

            if (error.errors) {
                showValidationErrors(error.errors);
            } else {
                showToast(error.message || 'Something went wrong.');
            }

        } finally {

            saveButton.disabled = false;

            saveButton.textContent = id
                ? 'Update Category'
                : 'Save Category';
        }
    });

    tableBody.addEventListener('click', async function (event) {

        const editButton = event.target.closest('.edit-category');
        const statusButton = event.target.closest('.toggle-category-status');

        if (editButton) {
            await openEditModal(editButton.dataset.id);
            return;
        }

        if (statusButton) {

            const id = statusButton.dataset.id;
            const status = Number(statusButton.dataset.status);

            const action = status ? 'activate' : 'deactivate';

            if (!confirm(`Are you sure you want to ${action} this category?`)) {
                return;
            }

            try {

                const response = await AdminAPI.patch(
                    `${CATEGORY_ROUTES.status}/${id}/status`,
                    { is_active: status }
                );

                if (!response.success) {
                    throw new Error(response.message || 'Status update failed.');
                }

                showToast(response.message || 'Status updated successfully.');

                await loadCategories(currentPage);

            } catch (error) {
                showToast(error.message);
            }
        }
    });

    document.getElementById('addCategoryBtn')
        ?.addEventListener('click', openAddModal);

    searchInput.addEventListener('input', function () {

        clearTimeout(searchTimer);

        searchTimer = setTimeout(() => {
            loadCategories(1);
        }, 400);
    });

    statusFilter.addEventListener('change', () => loadCategories(1));

    perPageSelect.addEventListener('change', () => loadCategories(1));

    // Automatically generate slug from category name.
    document.getElementById('categoryName').addEventListener('input', function () {

        const slugInput = document.getElementById('categorySlug');

        if (slugInput.dataset.manual === 'true') return;

        slugInput.value = this.value
            .toLowerCase()
            .trim()
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-|-$/g, '');
    });

    document.getElementById('categorySlug').addEventListener('input', function () {
        this.dataset.manual = 'true';
    });

    categoryModalElement.addEventListener('hidden.bs.modal', resetForm);

    loadCategories(1);

});
