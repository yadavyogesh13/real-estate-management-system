(() => {
    const callbacks = new WeakMap();
    const boundContainers = new WeakSet();

    function addPage(container, label, page, options = {}) {
        const item = document.createElement('li');
        item.className = `page-item${options.active ? ' active' : ''}${options.disabled ? ' disabled' : ''}`;

        if (options.ellipsis) {
            const span = document.createElement('span');
            span.className = 'page-link';
            span.textContent = '...';
            span.setAttribute('aria-hidden', 'true');
            item.appendChild(span);
        } else {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'page-link';
            button.dataset.adminPage = String(page);
            button.textContent = label;
            button.disabled = Boolean(options.disabled || options.active);

            if (options.active) {
                button.setAttribute('aria-current', 'page');
            } else if (options.ariaLabel) {
                button.setAttribute('aria-label', options.ariaLabel);
            }

            item.appendChild(button);
        }

        container.appendChild(item);
    }

    function renderPagination(container, info, meta, onPageChange) {
        if (!container) return;

        const last = Math.max(1, Number(meta?.last_page) || 1);
        const current = Math.min(last, Math.max(1, Number(meta?.current_page) || 1));
        const rawTotal = Number(meta?.total);
        const hasTotal = meta?.total !== null && meta?.total !== undefined
            && Number.isFinite(rawTotal) && rawTotal >= 0;
        const total = hasTotal ? rawTotal : 0;
        const perPage = Math.max(1, Number(meta?.per_page) || total || 1);

        callbacks.set(container, onPageChange);

        if (!boundContainers.has(container)) {
            container.addEventListener('click', (event) => {
                const button = event.target.closest('[data-admin-page]');
                const page = Number(button?.dataset.adminPage);

                if (!button || button.disabled || !Number.isInteger(page)) return;
                callbacks.get(container)?.(page);
            });
            boundContainers.add(container);
        }

        container.replaceChildren();
        container.classList.add('pagination', 'pagination-sm', 'mb-0', 'admin-pagination');

        if (info) {
            info.setAttribute('aria-live', 'polite');
            info.textContent = hasTotal
                ? (total
                    ? `Showing ${((current - 1) * perPage) + 1}–${Math.min(current * perPage, total)} of ${total}`
                    : 'No records to display')
                : `Page ${current} of ${last}`;
        }

        if (last <= 1) return;

        addPage(container, '‹', current - 1, {
            disabled: current === 1,
            ariaLabel: 'Previous page',
        });

        const start = Math.max(1, current - 2);
        const end = Math.min(last, current + 2);

        if (start > 1) {
            addPage(container, '1', 1, { active: current === 1 });
            if (start > 2) addPage(container, '...', null, { ellipsis: true, disabled: true });
        }

        for (let page = start; page <= end; page += 1) {
            addPage(container, String(page), page, { active: page === current });
        }

        if (end < last) {
            if (end < last - 1) addPage(container, '...', null, { ellipsis: true, disabled: true });
            addPage(container, String(last), last);
        }

        addPage(container, '›', current + 1, {
            disabled: current === last,
            ariaLabel: 'Next page',
        });
    }

    window.AdminUI = Object.freeze({ renderPagination });
})();
