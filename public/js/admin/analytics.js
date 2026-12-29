document.addEventListener('DOMContentLoaded', () => {
    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
    })[char]);
    const params = () => {
        const values = new URLSearchParams();
        const from = document.getElementById('analyticsFrom').value;
        const to = document.getElementById('analyticsTo').value;
        if (from) values.set('from', from);
        if (to) values.set('to', to);
        return values;
    };

    async function loadAnalytics() {
        const query = params().toString();
        const suffix = query ? `?${query}` : '';
        const topParams = params();
        topParams.set('limit', '10');
        const summary = document.getElementById('analyticsSummary');
        const dailyBody = document.getElementById('dailyViewsBody');
        const topBody = document.getElementById('topPropertiesBody');
        summary.innerHTML = '<div class="col-12"><div class="content-card p-4 text-center text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Loading analytics...</div></div>';
        try {
            const [overviewResponse, topResponse] = await Promise.all([
                AdminAPI.get(`/api/v1/admin/analytics/property-views${suffix}`),
                AdminAPI.get(`/api/v1/admin/analytics/top-properties?${topParams}`)
            ]);
            const overview = overviewResponse.data || {};
            const stats = overview.summary || {};
            const entries = Object.entries(stats);
            summary.innerHTML = entries.length ? entries.map(([label, value]) => `
                <div class="col-sm-6 col-xl-3">
                    <div class="content-card p-3 h-100">
                        <small class="text-muted text-capitalize">${escapeHtml(label.replaceAll('_', ' '))}</small>
                        <div class="fs-4 fw-semibold mt-1">${escapeHtml(typeof value === 'number' ? new Intl.NumberFormat().format(value) : value)}</div>
                    </div>
                </div>
            `).join('') : '<div class="col-12"><div class="content-card p-3 text-muted">No analytics are available for this period.</div></div>';

            const dailyRows = Array.isArray(overview.daily_views) ? overview.daily_views : [];
            dailyBody.innerHTML = dailyRows.length ? dailyRows.map((row) => {
                const values = Object.values(row || {});
                return `<tr><td>${escapeHtml(row.date || row.day || values[0] || '—')}</td><td class="text-end">${escapeHtml(row.views ?? row.total_views ?? values[1] ?? 0)}</td></tr>`;
            }).join('') : '<tr><td colspan="2" class="text-center text-muted py-4">No views recorded for this period.</td></tr>';

            const topRows = topResponse.data?.properties || [];
            topBody.innerHTML = topRows.length ? topRows.map((row) => {
                const title = row.title || row.property?.title || `Property #${row.property_id || row.id || ''}`;
                const views = row.views ?? row.total_views ?? row.views_count ?? 0;
                const id = Number(row.property_id || row.id || row.property?.id);
                return `<tr><td>${escapeHtml(title)}</td><td class="text-end">${escapeHtml(new Intl.NumberFormat().format(Number(views) || 0))}</td><td class="text-end">${id ? `<button class="btn btn-sm btn-outline-primary" type="button" data-property-id="${id}">Details</button>` : ''}</td></tr>`;
            }).join('') : '<tr><td colspan="3" class="text-center text-muted py-4">No property views recorded for this period.</td></tr>';
        } catch (error) {
            const message = escapeHtml(error.message || 'Unable to load analytics.');
            summary.innerHTML = `<div class="col-12"><div class="alert alert-danger mb-0">${message}</div></div>`;
            dailyBody.innerHTML = `<tr><td colspan="2" class="text-center text-danger py-4">${message}</td></tr>`;
            topBody.innerHTML = `<tr><td colspan="3" class="text-center text-danger py-4">${message}</td></tr>`;
        }
    }

    document.getElementById('topPropertiesBody').addEventListener('click', async (event) => {
        const button = event.target.closest('[data-property-id]');
        if (!button) return;
        const details = document.getElementById('analyticsPropertyDetails');
        details.innerHTML = '<div class="text-center py-4"><span class="spinner-border spinner-border-sm me-2"></span>Loading...</div>';
        document.getElementById('analyticsPropertyModalTitle').textContent = 'Property views';
        bootstrap.Modal.getOrCreateInstance(document.getElementById('analyticsPropertyModal')).show();
        const query = params().toString();
        try {
            const response = await AdminAPI.get(`/api/v1/admin/analytics/properties/${Number(button.dataset.propertyId)}/views${query ? `?${query}` : ''}`);
            const analytics = response.data?.analytics || {};
            const rows = Object.entries(analytics);
            details.innerHTML = rows.length ? rows.map(([label, value]) => {
                if (Array.isArray(value)) {
                    if (!value.length) return `<section class="mt-3"><h3 class="h6 text-capitalize">${escapeHtml(label.replaceAll('_', ' '))}</h3><p class="text-muted">No data.</p></section>`;
                    const columns = [...new Set(value.flatMap((item) => Object.keys(item)))];
                    return `<section class="mt-3"><h3 class="h6 text-capitalize">${escapeHtml(label.replaceAll('_', ' '))}</h3><div class="table-responsive"><table class="table table-sm"><thead><tr>${columns.map((column) => `<th class="text-capitalize">${escapeHtml(column.replaceAll('_', ' '))}</th>`).join('')}</tr></thead><tbody>${value.map((item) => `<tr>${columns.map((column) => `<td>${escapeHtml(item[column])}</td>`).join('')}</tr>`).join('')}</tbody></table></div></section>`;
                }
                return `<div class="d-inline-block me-4 mb-2"><small class="text-muted text-capitalize d-block">${escapeHtml(label.replaceAll('_', ' '))}</small><strong>${escapeHtml(typeof value === 'number' ? new Intl.NumberFormat().format(value) : value)}</strong></div>`;
            }).join('') : '<p class="text-muted mb-0">No view details are available.</p>';
        } catch (error) {
            details.innerHTML = `<div class="alert alert-danger mb-0">${escapeHtml(error.message || 'Unable to load property analytics.')}</div>`;
        }
    });

    document.getElementById('refreshAnalytics').addEventListener('click', loadAnalytics);
    loadAnalytics();
});
