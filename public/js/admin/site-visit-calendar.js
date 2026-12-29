
document.addEventListener('DOMContentLoaded', function () {

    const calendarElement = document.getElementById('siteVisitCalendar');

    if (!calendarElement) return;

    const listView = document.getElementById('siteVisitListView');
    const calendarView = document.getElementById('siteVisitCalendarView');

    const listButton = document.getElementById('showListViewBtn');
    const calendarButton = document.getElementById('showCalendarViewBtn');

    const heading = document.getElementById('calendarHeading');
    const viewType = document.getElementById('calendarViewType');

    const loading = document.getElementById('siteVisitCalendarLoading');
    const errorBox = document.getElementById('siteVisitCalendarError');

    const previousButton = document.getElementById('calendarPreviousBtn');
    const nextButton = document.getElementById('calendarNextBtn');
    const todayButton = document.getElementById('calendarTodayBtn');

    let currentDate = new Date();
    let calendarEvents = [];
    let requestNumber = 0;

    const weekdayNames = [
        'Sunday', 'Monday', 'Tuesday', 'Wednesday',
        'Thursday', 'Friday', 'Saturday'
    ];

    function pad(value) {
        return String(value).padStart(2, '0');
    }

    function dateKey(date) {
        return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
    }

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, character => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        })[character]);
    }

    function startOfWeek(date) {
        const result = new Date(date);
        result.setHours(0, 0, 0, 0);
        result.setDate(result.getDate() - result.getDay());
        return result;
    }

    function endOfWeek(date) {
        const result = startOfWeek(date);
        result.setDate(result.getDate() + 6);
        result.setHours(23, 59, 59, 999);
        return result;
    }

    function getCalendarRange() {
        const mode = viewType.value;

        if (mode === 'month') {
            const first = new Date(
                currentDate.getFullYear(),
                currentDate.getMonth(),
                1
            );

            const last = new Date(
                currentDate.getFullYear(),
                currentDate.getMonth() + 1,
                0
            );

            const start = startOfWeek(first);
            const end = endOfWeek(last);

            return { start, end };
        }

        if (mode === 'week') {
            return {
                start: startOfWeek(currentDate),
                end: endOfWeek(currentDate)
            };
        }

        const start = new Date(currentDate);
        start.setHours(0, 0, 0, 0);

        const end = new Date(currentDate);
        end.setHours(23, 59, 59, 999);

        return { start, end };
    }

    function getHeading() {
        const mode = viewType.value;

        if (mode === 'month') {
            return currentDate.toLocaleDateString('en-IN', {
                month: 'long',
                year: 'numeric'
            });
        }

        if (mode === 'week') {
            const range = getCalendarRange();

            return `${range.start.toLocaleDateString('en-IN')} - ${range.end.toLocaleDateString('en-IN')}`;
        }

        return currentDate.toLocaleDateString('en-IN', {
            weekday: 'long',
            day: 'numeric',
            month: 'long',
            year: 'numeric'
        });
    }

    function getEventTime(event) {
        const date = new Date(event.start);

        return date.toLocaleTimeString('en-IN', {
            hour: '2-digit',
            minute: '2-digit',
            hour12: true
        });
    }

    function getEventHtml(event) {
        const customer = escapeHtml(event.lead?.name || event.title);
        const property = escapeHtml(event.property?.title || 'Property not available');
        const time = getEventTime(event);
        const status = escapeHtml(event.status || 'scheduled');

        return `
            <button type="button"
                    class="calendar-event ${status}"
                    data-event-id="${event.id}"
                    title="${customer} - ${property}">
                ${time} | ${customer}
            </button>
        `;
    }

    function groupEventsByDate() {
        const grouped = {};

        calendarEvents.forEach(event => {
            const date = new Date(event.start);
            const key = dateKey(date);

            if (!grouped[key]) {
                grouped[key] = [];
            }

            grouped[key].push(event);
        });

        return grouped;
    }

    function renderDay(date, grouped, currentMonth = null) {
        const key = dateKey(date);
        const today = dateKey(new Date());

        const otherMonth = currentMonth !== null &&
            date.getMonth() !== currentMonth;

        const events = grouped[key] || [];

        const visibleEvents = events.slice(0, 3);

        const more = events.length > 3
            ? `<div class="calendar-more">+${events.length - 3} more</div>`
            : '';

        return `
            <div class="calendar-day
                ${otherMonth ? 'other-month' : ''}
                ${key === today ? 'today' : ''}">

                <div class="calendar-day-number">
                    ${date.getDate()}
                </div>

                ${visibleEvents.map(getEventHtml).join('')}

                ${more}
            </div>
        `;
    }

    function renderMonth(grouped) {
        const firstDay = new Date(
            currentDate.getFullYear(),
            currentDate.getMonth(),
            1
        );

        const lastDay = new Date(
            currentDate.getFullYear(),
            currentDate.getMonth() + 1,
            0
        );

        const start = startOfWeek(firstDay);
        const end = endOfWeek(lastDay);

        let html = `
            <div class="calendar-grid">
                ${weekdayNames.map(day =>
                    `<div class="calendar-weekday">${day.slice(0, 3)}</div>`
                ).join('')}
        `;

        const date = new Date(start);

        while (date <= end) {
            html += renderDay(date, grouped, currentDate.getMonth());
            date.setDate(date.getDate() + 1);
        }

        html += '</div>';

        calendarElement.innerHTML = html;
    }

    function renderWeek(grouped) {
        const start = startOfWeek(currentDate);

        let html = `
            <div class="calendar-grid calendar-week-grid">
                ${weekdayNames.map(day =>
                    `<div class="calendar-weekday">${day.slice(0, 3)}</div>`
                ).join('')}
        `;

        const date = new Date(start);

        for (let i = 0; i < 7; i++) {
            html += renderDay(date, grouped);
            date.setDate(date.getDate() + 1);
        }

        html += '</div>';

        calendarElement.innerHTML = html;
    }

    function renderSingleDay(grouped) {
        const date = new Date(currentDate);
        const key = dateKey(date);
        const events = grouped[key] || [];

        calendarElement.innerHTML = `
            <div class="calendar-grid calendar-day-grid">
                <div class="calendar-weekday">
                    ${weekdayNames[date.getDay()]}
                </div>

                <div class="calendar-day today">
                    <div class="calendar-day-number">
                        ${date.getDate()}
                    </div>

                    ${
                        events.length
                        ? events.map(getEventHtml).join('')
                        : '<p class="text-muted mb-0">No site visits scheduled.</p>'
                    }
                </div>
            </div>
        `;
    }

    function renderCalendar() {
        const grouped = groupEventsByDate();

        heading.textContent = getHeading();

        if (viewType.value === 'month') {
            renderMonth(grouped);
        } else if (viewType.value === 'week') {
            renderWeek(grouped);
        } else {
            renderSingleDay(grouped);
        }
    }

    async function loadCalendar() {
        const thisRequest = ++requestNumber;

        const range = getCalendarRange();

        const start = dateKey(range.start);
        const end = dateKey(range.end);

        loading.classList.remove('d-none');
        errorBox.classList.add('d-none');

        try {
            const url = new URL(
                window.SITE_VISIT_URLS.calendarData,
                window.location.origin
            );

            url.searchParams.set('start', start);
            url.searchParams.set('end', end);

            const response = await AdminAPI.get(
                url.pathname + url.search
            );

            if (thisRequest !== requestNumber) return;

            if (!response.success) {
                throw new Error(
                    response.message || 'Unable to load calendar.'
                );
            }

            calendarEvents = response.data || [];

            renderCalendar();

        } catch (error) {

            if (thisRequest !== requestNumber) return;

            errorBox.textContent =
                error.message || 'Unable to load calendar.';

            errorBox.classList.remove('d-none');

        } finally {

            if (thisRequest === requestNumber) {
                loading.classList.add('d-none');
            }
        }
    }

    function changeView(view) {
        listView.classList.toggle('d-none', view !== 'list');
        calendarView.classList.toggle('d-none', view !== 'calendar');

        listButton.classList.toggle('active', view === 'list');
        calendarButton.classList.toggle('active', view === 'calendar');

        if (view === 'calendar') {
            loadCalendar();
        }
    }

    listButton.addEventListener('click', () => changeView('list'));

    calendarButton.addEventListener('click', () => changeView('calendar'));

    previousButton.addEventListener('click', function () {
        if (viewType.value === 'month') {
            currentDate.setDate(1);
            currentDate.setMonth(currentDate.getMonth() - 1);
        } else if (viewType.value === 'week') {
            currentDate.setDate(currentDate.getDate() - 7);
        } else {
            currentDate.setDate(currentDate.getDate() - 1);
        }

        loadCalendar();
    });

    nextButton.addEventListener('click', function () {
        if (viewType.value === 'month') {
            currentDate.setDate(1);
            currentDate.setMonth(currentDate.getMonth() + 1);
        } else if (viewType.value === 'week') {
            currentDate.setDate(currentDate.getDate() + 7);
        } else {
            currentDate.setDate(currentDate.getDate() + 1);
        }

        loadCalendar();
    });

    todayButton.addEventListener('click', function () {
        currentDate = new Date();
        loadCalendar();
    });

    viewType.addEventListener('change', loadCalendar);

    // Clicking a calendar event opens its visit details.
    calendarElement.addEventListener('click', function (event) {

        const button = event.target.closest('.calendar-event');

        if (!button) return;

        const visit = calendarEvents.find(
            item => Number(item.id) === Number(button.dataset.eventId)
        );

        if (!visit) return;

        const details = [
            `Customer: ${visit.lead?.name || 'N/A'}`,
            `Phone: ${visit.lead?.phone || 'N/A'}`,
            `Property: ${visit.property?.title || 'N/A'}`,
            `Property Code: ${visit.property?.property_code || 'N/A'}`,
            `Agent: ${visit.agent?.name || 'Unassigned'}`,
            `Date & Time: ${new Date(visit.start).toLocaleString('en-IN')}`,
            `Status: ${visit.status}`,
            `Meeting Point: ${visit.meeting_point || 'N/A'}`
        ];

        alert(details.join('\n'));
    });

    // Allow other scripts to refresh the calendar after an action.
    window.refreshSiteVisitCalendar = loadCalendar;

});
