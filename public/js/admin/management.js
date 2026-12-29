document.addEventListener('DOMContentLoaded', () => {
    const config = window.ADMIN_MANAGEMENT;
    const apiRoot = `/api/v1/admin/${config.module}`;
    const toast = bootstrap.Toast.getOrCreateInstance(document.getElementById('managementToast'));
    const toastMessage = document.getElementById('managementToastMessage');
    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
    })[char]);
    const schemas = {
        'blog-categories': {
            resource: 'blog-categories',
            columns: [['name', 'Name'], ['slug', 'Slug'], ['parent.name', 'Parent'], ['sort_order', 'Order'], ['is_active', 'Active']],
            filters: ['is_active'],
            fields: [
                ['name', 'Name', 'text', true], ['slug', 'Slug', 'text', true],
                ['parent_id', 'Parent category', 'parent'], ['description', 'Description', 'textarea'],
                ['image', 'Image URL', 'url'],
                ['sort_order', 'Sort order', 'number'], ['is_active', 'Active', 'checkbox']
            ]
        },
        blogs: {
            resource: 'blogs',
            columns: [['title', 'Title'], ['author.name', 'Author'], ['status', 'Status'], ['is_featured', 'Featured'], ['published_at', 'Published']],
            filters: ['status', 'is_featured'],
            fields: [
                ['title', 'Title', 'text', true], ['slug', 'Slug', 'text', true],
                ['excerpt', 'Excerpt', 'textarea'], ['content', 'Content', 'textarea', true],
                ['featured_image', 'Featured image', 'file'], ['featured_image_alt', 'Image alt text', 'text'],
                ['is_featured', 'Featured', 'checkbox'], ['category_ids', 'Categories', 'categories'],
                ['seo.meta_title', 'SEO title', 'text'], ['seo.meta_description', 'SEO description', 'textarea'],
                ['seo.meta_keywords', 'SEO keywords', 'text'], ['seo.canonical_url', 'Canonical URL', 'url'],
                ['seo.og_image', 'Open Graph image URL', 'url'], ['seo.robots', 'Robots', 'text']
            ]
        },
        pages: {
            resource: 'pages',
            columns: [['title', 'Title'], ['slug', 'Slug'], ['author.name', 'Author'], ['status', 'Status'], ['published_at', 'Published']],
            filters: ['status'],
            fields: [
                ['title', 'Title', 'text', true], ['slug', 'Slug', 'text', true],
                ['content', 'Content', 'textarea', true], ['featured_image', 'Featured image', 'file'],
                ['meta_title', 'SEO title', 'text'], ['meta_description', 'SEO description', 'textarea'],
                ['canonical_url', 'Canonical URL', 'url'], ['robots', 'Robots', 'text']
            ]
        },
        faqs: {
            resource: 'faqs',
            columns: [['question', 'Question'], ['category', 'Category'], ['sort_order', 'Order'], ['is_active', 'Active']],
            filters: ['is_active'],
            fields: [
                ['category', 'Category', 'text'], ['question', 'Question', 'text', true],
                ['answer', 'Answer', 'textarea', true], ['sort_order', 'Sort order', 'number'],
                ['is_active', 'Active', 'checkbox']
            ]
        },
        testimonials: {
            resource: 'testimonials',
            columns: [['customer_name', 'Customer'], ['designation', 'Designation'], ['rating', 'Rating'], ['is_featured', 'Featured'], ['is_active', 'Active']],
            filters: ['is_active', 'is_featured'],
            fields: [
                ['customer_name', 'Customer name', 'text', true], ['designation', 'Designation', 'text'],
                ['location', 'Location', 'text'], ['content', 'Testimonial', 'textarea', true],
                ['image', 'Customer image', 'file'], ['rating', 'Rating (1-5)', 'number'],
                ['is_featured', 'Featured', 'checkbox'], ['is_active', 'Active', 'checkbox'],
                ['sort_order', 'Sort order', 'number']
            ]
        },
        'social-links': {
            resource: 'social-links',
            columns: [['platform', 'Platform'], ['label', 'Label'], ['url', 'URL'], ['sort_order', 'Order'], ['is_active', 'Active']],
            filters: ['is_active'],
            fields: [
                ['platform', 'Platform', 'text', true], ['label', 'Label', 'text'],
                ['url', 'URL', 'url', true], ['icon', 'Icon class', 'text'],
                ['sort_order', 'Sort order', 'number'], ['is_active', 'Active', 'checkbox']
            ]
        }
    };

    function notify(message, isError = false) {
        toastMessage.textContent = message;
        const element = document.getElementById('managementToast');
        element.classList.toggle('text-bg-danger', isError);
        element.classList.toggle('text-bg-success', !isError);
        toast.show();
    }

    function valueAt(record, path) {
        return path.split('.').reduce((value, key) => value?.[key], record);
    }

    function displayValue(value, key) {
        if (['is_active', 'is_featured'].includes(key)) {
            return Number(value) ? 'Yes' : 'No';
        }
        if (Array.isArray(value)) return value.length ? value.join(', ') : '—';
        if (value === null || value === undefined || value === '') return '—';
        if (typeof value === 'object') return value.name || '—';
        return String(value);
    }

    const isSettings = config.module === 'settings';
    const settingsForm = document.getElementById('settingsForm');
    if (isSettings) {
        loadSettings();
        if (config.permissions.update) settingsForm?.addEventListener('submit', saveSettings);
        return;
    }

    const schema = schemas[config.module];
    const base = `/api/v1/admin/${schema.resource}`;
    const tbody = document.getElementById('recordTableBody');
    const tableHead = document.getElementById('recordTableHead');
    const search = document.getElementById('recordSearch');
    const statusFilter = document.getElementById('recordStatusFilter');
    const perPage = document.getElementById('recordPerPage');
    const pagination = document.getElementById('recordPagination');
    const modalElement = document.getElementById('recordModal');
    const modal = bootstrap.Modal.getOrCreateInstance(modalElement);
    const form = document.getElementById('recordForm');
    let currentPage = 1;
    let activeRecordId = null;
    let searchTimer;

    tableHead.innerHTML = `<tr>${schema.columns.map(([, label]) => `<th>${escapeHtml(label)}</th>`).join('')}<th class="text-end">Actions</th></tr>`;
    if (!schema.filters.includes('status')) document.getElementById('recordStatusFilterWrap').classList.add('d-none');
    if (!schema.filters.includes('is_featured') && !schema.filters.includes('is_active')) {
        statusFilter.innerHTML = '<option value="">All</option>';
    } else if (schema.filters.includes('is_featured') && !schema.filters.includes('is_active')) {
        statusFilter.innerHTML = '<option value="">All</option><option value="1">Featured</option><option value="0">Not featured</option>';
        statusFilter.setAttribute('aria-label', 'Featured filter');
    } else if (!schema.filters.includes('status')) {
        statusFilter.innerHTML = '<option value="">All</option><option value="1">Active</option><option value="0">Inactive</option>';
        statusFilter.setAttribute('aria-label', 'Active status filter');
    }

    async function loadRecords(page = 1) {
        currentPage = page;
        tbody.innerHTML = `<tr><td colspan="${schema.columns.length + 1}" class="text-center py-5"><span class="spinner-border spinner-border-sm me-2"></span>Loading...</td></tr>`;
        const params = new URLSearchParams({ page, per_page: perPage.value });
        if (search.value.trim()) params.set('search', search.value.trim());
        const filter = statusFilter.value;
        if (filter !== '') {
            if (schema.filters.includes('status')) params.set('status', filter);
            else if (schema.filters.includes('is_active')) params.set('is_active', filter);
            else if (schema.filters.includes('is_featured')) params.set('is_featured', filter);
        }

        try {
            const response = await AdminAPI.get(`${base}?${params}`);
            const paginator = response.data || {};
            const records = Array.isArray(paginator) ? paginator : (paginator.data || []);
            const meta = paginator.meta || paginator;
            renderRecords(records);
            AdminUI.renderPagination(
                pagination,
                document.getElementById('recordPaginationInfo'),
                meta,
                loadRecords
            );
        } catch (error) {
            tbody.innerHTML = `<tr><td colspan="${schema.columns.length + 1}" class="text-center text-danger py-4">${escapeHtml(error.message || 'Unable to load records.')}</td></tr>`;
        }
    }

    function renderRecords(records) {
        if (!records.length) {
            tbody.innerHTML = `<tr><td colspan="${schema.columns.length + 1}" class="text-center text-muted py-5">No records found.</td></tr>`;
            return;
        }
        tbody.innerHTML = records.map((record) => {
            const cells = schema.columns.map(([key]) => {
                let value = valueAt(record, key);
                if (key === 'published_at' && value) value = new Date(value).toLocaleDateString();
                const text = displayValue(value, key);
                const badge = ['status', 'is_active', 'is_featured'].includes(key);
                return `<td>${badge ? `<span class="badge text-bg-${key === 'status' ? (value === 'published' ? 'success' : 'secondary') : (text === 'Yes' ? 'success' : 'light')}">${escapeHtml(text)}</span>` : `<span class="${key === 'title' || key === 'question' || key === 'name' || key === 'customer_name' ? 'fw-semibold' : ''}">${escapeHtml(text)}</span>`}</td>`;
            }).join('');
            const actions = [];
            if (config.permissions.update) actions.push(`<button class="btn btn-sm btn-outline-primary" data-action="edit" data-id="${Number(record.id)}" title="Edit"><i class="bi bi-pencil"></i></button>`);
            if (config.permissions.update && schema.filters.includes('is_active')) {
                actions.push(`<button class="btn btn-sm btn-outline-secondary" data-action="toggle" data-id="${Number(record.id)}" data-state="${record.is_active ? 0 : 1}" title="Toggle active"><i class="bi bi-toggle-${record.is_active ? 'on' : 'off'}"></i></button>`);
            }
            if (config.permissions.publish && ['blogs', 'pages'].includes(config.module)) {
                const published = record.status === 'published';
                actions.push(`<button class="btn btn-sm btn-outline-${published ? 'warning' : 'success'}" data-action="${published ? 'unpublish' : 'publish'}" data-id="${Number(record.id)}" title="${published ? 'Unpublish' : 'Publish'}"><i class="bi bi-${published ? 'eye-slash' : 'check2-circle'}"></i></button>`);
            }
            if (config.permissions.delete) actions.push(`<button class="btn btn-sm btn-outline-danger" data-action="delete" data-id="${Number(record.id)}" title="Delete"><i class="bi bi-trash"></i></button>`);
            return `<tr>${cells}<td class="text-end text-nowrap">${actions.join(' ') || '<span class="text-muted">—</span>'}</td></tr>`;
        }).join('');
    }

    async function loadFieldOptions(field, currentValue, recordId) {
        const response = await AdminAPI.get('/api/v1/admin/blog-categories?per_page=100');
        const page = response.data || {};
        let categories = Array.isArray(page) ? page : (page.data || []);
        categories = categories.filter((item) => Number(item.id) !== Number(recordId));
        const selectedIds = field === 'category_ids' ? (currentValue || []).map((item) => Number(item.id || item)) : [];
        const options = field === 'parent_id'
            ? `<option value="">No parent</option>${categories.map((item) => `<option value="${Number(item.id)}" ${Number(item.id) === Number(currentValue) ? 'selected' : ''}>${escapeHtml(item.name)}</option>`).join('')}`
            : categories.map((item) => `<option value="${Number(item.id)}" ${selectedIds.includes(Number(item.id)) ? 'selected' : ''}>${escapeHtml(item.name)}</option>`).join('');
        return options;
    }

    async function openForm(record = null) {
        activeRecordId = record?.id || null;
        form.reset();
        document.getElementById('recordFormError').classList.add('d-none');
        document.getElementById('recordModalTitle').textContent = `${record ? 'Edit' : 'Add'} ${config.title.replace(/s$/, '')}`;
        document.getElementById('saveRecordButton').textContent = record ? 'Save changes' : 'Create';
        const wrapper = document.getElementById('recordFields');
        wrapper.innerHTML = '';
        for (const [name, label, type, required] of schema.fields) {
            const value = name.startsWith('seo.') ? valueAt(record?.seo, name.slice(4)) : valueAt(record, name);
            const id = `field-${name.replaceAll('.', '-')}`;
            let input;
            if (type === 'textarea') {
                input = `<textarea class="form-control" id="${id}" name="${name}" rows="${name === 'content' || name === 'answer' ? 6 : 3}" ${required ? 'required' : ''}>${escapeHtml(value || '')}</textarea>`;
            } else if (type === 'checkbox') {
                input = `<div class="form-check mt-2"><input class="form-check-input" type="checkbox" id="${id}" name="${name}" ${value ? 'checked' : ''}><label class="form-check-label" for="${id}">${escapeHtml(label)}</label></div>`;
            } else if (type === 'file') {
                input = `<input class="form-control" type="file" id="${id}" name="${name}" accept="image/jpeg,image/png,image/webp"><div class="form-text">Optional image, up to 5 MB.</div>`;
            } else if (type === 'parent' || type === 'categories') {
                if (type === 'categories' && !config.canViewBlogCategories) {
                    input = '<div class="form-text">Category selection is unavailable for your account.</div>';
                } else {
                    const options = await loadFieldOptions(name, value, record?.id);
                    input = `<select class="form-select" id="${id}" name="${name}" ${type === 'categories' ? 'multiple size="4"' : ''} ${required ? 'required' : ''}>${options}</select>`;
                }
            } else {
                input = `<input class="form-control" type="${type}" id="${id}" name="${name}" value="${escapeHtml(value ?? '')}" ${type === 'number' ? 'min="0"' : ''} ${required ? 'required' : ''}>`;
            }
            wrapper.insertAdjacentHTML('beforeend', `<div class="col-md-${type === 'textarea' ? '12' : '6'}"><label class="form-label" for="${id}">${escapeHtml(label)}${required ? ' <span class="text-danger">*</span>' : ''}</label>${input}</div>`);
        }
        modal.show();
    }

    async function saveRecord(event) {
        event.preventDefault();
        const button = document.getElementById('saveRecordButton');
        const errorBox = document.getElementById('recordFormError');
        const data = new FormData();
        schema.fields.forEach(([name, , type]) => {
            if (type === 'checkbox') {
                data.append(name, form.elements[name].checked ? '1' : '0');
            } else if (type === 'categories') {
                if (!config.canViewBlogCategories) return;
                const selected = Array.from(form.elements[name].selectedOptions);
                selected.forEach((option) => data.append('category_ids[]', option.value));
                if (activeRecordId && selected.length === 0) data.append('category_ids[]', '');
            } else if (name.startsWith('seo.')) {
                data.append(`seo[${name.slice(4)}]`, form.elements[name].value.trim());
            } else if (type === 'file') {
                if (form.elements[name].files[0]) data.append(name, form.elements[name].files[0]);
            } else {
                const value = form.elements[name].value.trim();
                data.append(name, value);
            }
        });
        const url = activeRecordId ? `${base}/${activeRecordId}` : base;
        if (activeRecordId) data.append('_method', 'PUT');
        if (button) button.disabled = true;
        errorBox.classList.add('d-none');
        try {
            await AdminAPI.request(url, { method: 'POST', body: data });
            modal.hide();
            notify(activeRecordId ? 'Changes saved.' : 'Record created.');
            await loadRecords(currentPage);
        } catch (error) {
            const messages = error.errors ? Object.values(error.errors).flat().join(' ') : error.message;
            errorBox.textContent = messages || 'Unable to save this record.';
            errorBox.classList.remove('d-none');
        } finally {
            button.disabled = false;
        }
    }

    async function handleAction(button) {
        const id = Number(button.dataset.id);
        const action = button.dataset.action;
        try {
            if (action === 'edit') {
                const response = await AdminAPI.get(`${base}/${id}`);
                await openForm(response.data);
                return;
            }
            if (action === 'delete') {
                if (!window.confirm('Delete this record? This cannot be undone.')) return;
                await AdminAPI.delete(`${base}/${id}`);
            } else if (action === 'toggle') {
                await AdminAPI.patch(`${base}/${id}/status`, { is_active: Number(button.dataset.state) });
            } else {
                await AdminAPI.patch(`${base}/${id}/${action}`, {});
            }
            notify('Changes saved.');
            await loadRecords(currentPage);
        } catch (error) {
            notify(error.message || 'Unable to complete this action.', true);
        }
    }

    async function loadSettings() {
        const container = document.getElementById('settingsContainer');
        try {
            const response = await AdminAPI.get('/api/v1/admin/settings');
            const groups = response.data || {};
            const entries = Object.entries(groups);
            if (!entries.length) {
                container.innerHTML = '<div class="content-card p-4 text-muted">No settings are configured.</div>';
                return;
            }
            container.innerHTML = entries.map(([group, settings]) => `
                <section class="content-card p-3 p-lg-4 mb-3">
                    <h2 class="h6 text-capitalize mb-3">${escapeHtml(group.replaceAll('_', ' '))}</h2>
                    <div class="row g-3">
                        ${settings.map((setting) => {
                            const type = String(setting.type || 'string').toLowerCase();
                            const value = setting.value ?? '';
                            let input;
                            if (['boolean', 'bool'].includes(type)) {
                                input = `<select class="form-select" data-setting-value><option value="1" ${['1', 'true'].includes(String(value).toLowerCase()) ? 'selected' : ''}>Enabled</option><option value="0" ${['0', 'false', ''].includes(String(value).toLowerCase()) ? 'selected' : ''}>Disabled</option></select>`;
                            } else if (type === 'text' || type === 'json') {
                                let shown = value;
                                if (type === 'json' && typeof value !== 'string') shown = JSON.stringify(value, null, 2);
                                input = `<textarea class="form-control" rows="3" data-setting-value>${escapeHtml(shown)}</textarea>`;
                            } else {
                                input = `<input class="form-control" type="${['int', 'integer'].includes(type) ? 'number' : 'text'}" value="${escapeHtml(value)}" data-setting-value>`;
                            }
                            return `<div class="col-md-6"><label class="form-label">${escapeHtml(setting.label || setting.key)}</label>${input}<div class="form-text">${escapeHtml(setting.description || setting.key)}</div><input type="hidden" data-setting-group value="${escapeHtml(group)}"><input type="hidden" data-setting-key value="${escapeHtml(setting.key)}"><input type="hidden" data-setting-type value="${escapeHtml(type)}"></div>`;
                        }).join('')}
                    </div>
                </section>
            `).join('');
            if (!config.permissions.update) settingsForm.querySelectorAll('[data-setting-value]').forEach((input) => { input.disabled = true; });
        } catch (error) {
            container.innerHTML = `<div class="alert alert-danger">${escapeHtml(error.message || 'Unable to load settings.')}</div>`;
        }
    }

    async function saveSettings(event) {
        event.preventDefault();
        const button = document.getElementById('saveSettingsButton');
        const settings = [];
        try {
            document.querySelectorAll('#settingsContainer [data-setting-value]').forEach((input) => {
                const field = input.closest('.col-md-6');
                const type = field.querySelector('[data-setting-type]').value;
                let value = input.value;
                if (['boolean', 'bool'].includes(type)) value = value === '1';
                else if (['integer', 'int'].includes(type)) value = value === '' ? null : Number(value);
                else if (type === 'json') value = JSON.parse(value);
                settings.push({
                    group: field.querySelector('[data-setting-group]').value,
                    key: field.querySelector('[data-setting-key]').value,
                    value
                });
            });
            button.disabled = true;
            await AdminAPI.put('/api/v1/admin/settings', { settings });
            notify('Website settings updated.');
        } catch (error) {
            notify(error.message || 'Enter valid values before saving settings.', true);
        } finally {
            if (button) button.disabled = false;
        }
    }

    document.getElementById('addRecordButton')?.addEventListener('click', () => {
        openForm().catch((error) => notify(error.message || 'Unable to open the form.', true));
    });
    form.addEventListener('submit', saveRecord);
    tbody.addEventListener('click', (event) => {
        const button = event.target.closest('[data-action]');
        if (button) handleAction(button);
    });
    search.addEventListener('input', () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => loadRecords(1), 300);
    });
    statusFilter.addEventListener('change', () => loadRecords(1));
    perPage.addEventListener('change', () => loadRecords(1));
    document.getElementById('recordFields').addEventListener('input', (event) => {
        if (event.target.name !== 'title' && event.target.name !== 'name') return;
        const slug = form.elements.slug;
        if (!slug || slug.dataset.manual === 'true') return;
        slug.value = event.target.value.toLowerCase().trim().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
    });
    document.getElementById('recordFields').addEventListener('input', (event) => {
        if (event.target.name === 'slug') event.target.dataset.manual = 'true';
    });
    modalElement.addEventListener('hidden.bs.modal', () => {
        form.reset();
        activeRecordId = null;
    });
    loadRecords();
});
