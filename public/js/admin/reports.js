document.addEventListener('DOMContentLoaded', () => {
    const result = document.getElementById('reportResult');
    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
    })[char]);

    function display(value) {
        if (value === null || value === undefined || value === '') return '—';
        if (typeof value === 'object') return JSON.stringify(value);
        return String(value);
    }

    function renderSection(title, value) {
        if (Array.isArray(value)) {
            if (!value.length) return `<section class="content-card p-3 mb-3"><h2 class="h6">${escapeHtml(title)}</h2><p class="text-muted mb-0">No records.</p></section>`;
            if (typeof value[0] !== 'object' || value[0] === null) {
                return `<section class="content-card p-3 mb-3"><h2 class="h6">${escapeHtml(title)}</h2><p class="mb-0">${escapeHtml(value.map(display).join(', '))}</p></section>`;
            }
            const columns = [...new Set(value.flatMap((row) => Object.keys(row)))];
            return `<section class="content-card p-3 mb-3"><h2 class="h6 text-capitalize">${escapeHtml(title.replaceAll('_', ' '))}</h2><div class="table-responsive"><table class="table table-sm table-hover mb-0"><thead class="table-light"><tr>${columns.map((column) => `<th class="text-capitalize">${escapeHtml(column.replaceAll('_', ' '))}</th>`).join('')}</tr></thead><tbody>${value.map((row) => `<tr>${columns.map((column) => `<td>${escapeHtml(display(row[column]))}</td>`).join('')}</tr>`).join('')}</tbody></table></div></section>`;
        }
        if (value && typeof value === 'object') {
            return `<section class="content-card p-3 mb-3"><h2 class="h6 text-capitalize">${escapeHtml(title.replaceAll('_', ' '))}</h2><div class="row g-3">${Object.entries(value).map(([key, item]) => `<div class="col-sm-6 col-xl-3"><small class="text-muted text-capitalize">${escapeHtml(key.replaceAll('_', ' '))}</small><div class="fw-semibold text-break">${escapeHtml(display(item))}</div></div>`).join('')}</div></section>`;
        }
        return `<section class="content-card p-3 mb-3"><h2 class="h6">${escapeHtml(title)}</h2><p class="mb-0">${escapeHtml(display(value))}</p></section>`;
    }

    async function loadReport() {
        const type = document.getElementById('reportType').value;
        const params = new URLSearchParams({ group_by: document.getElementById('reportGroupBy').value });
        const from = document.getElementById('reportDateFrom').value;
        const to = document.getElementById('reportDateTo').value;
        if (from) params.set('date_from', from);
        if (to) params.set('date_to', to);
        result.innerHTML = '<div class="content-card p-4 text-center text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Loading report...</div>';
        try {
            const response = await AdminAPI.get(`/api/v1/reports/${type}?${params}`);
            const data = response.data;
            if (Array.isArray(data)) {
                result.innerHTML = renderSection('Report results', data);
            } else if (data && typeof data === 'object') {
                result.innerHTML = Object.entries(data).map(([key, value]) => renderSection(key, value)).join('');
            } else {
                result.innerHTML = renderSection('Report results', data);
            }
        } catch (error) {
            result.innerHTML = `<div class="alert alert-danger">${escapeHtml(error.message || 'Unable to load report.')}</div>`;
        }
    }

    document.getElementById('loadReport').addEventListener('click', loadReport);
    document.getElementById('reportType').addEventListener('change', loadReport);
    loadReport();
});
