document.addEventListener('DOMContentLoaded', function () {

    // --------------------------------------------------
    // Quick activity logging
    // Reuses the activity form from Step 23.5.
    // --------------------------------------------------

    document.querySelectorAll('[data-quick-log]').forEach(button => {

        button.addEventListener('click', function () {

            const type = this.dataset.quickLog;

            const activityForm = document.getElementById('leadActivityForm');

            if (!activityForm) {
                alert('Lead activity form was not found.');
                return;
            }

            const typeInput = activityForm.querySelector('[name="activity_type"]');
            const subjectInput = activityForm.querySelector('[name="subject"]');
            const descriptionInput = activityForm.querySelector('[name="description"]');
            const activityDateInput = activityForm.querySelector('[name="activity_at"]');

            if (typeInput) {
                typeInput.value = type;
            }

            if (subjectInput) {
                const subjects = {
                    call: 'Customer phone call',
                    whatsapp: 'WhatsApp conversation',
                    email: 'Customer email',
                    meeting: 'Customer meeting'
                };

                subjectInput.value = subjects[type] || 'Customer interaction';
            }

            if (activityDateInput && !activityDateInput.value) {
                const now = new Date();
                const localDateTime = new Date(
                    now.getTime() - now.getTimezoneOffset() * 60000
                ).toISOString().slice(0, 16);

                activityDateInput.value = localDateTime;
            }

            // Bring the existing activity form into view.
            activityForm.scrollIntoView({
                behavior: 'smooth',
                block: 'center'
            });

            descriptionInput?.focus();
        });

    });


    // --------------------------------------------------
    // Follow-up status indicator
    // --------------------------------------------------

    const followUpInput = document.getElementById('leadFollowUpDate');
    const statusText = document.getElementById('leadFollowUpStatusText');
    const statusBox = document.getElementById('leadFollowUpStatus');

    if (!followUpInput || !statusText || !statusBox) {
        return;
    }

    function updateFollowUpStatus() {

        const value = followUpInput.value;

        statusBox.classList.remove(
            'alert-danger',
            'alert-warning',
            'alert-success',
            'alert-light'
        );

        if (!value) {
            statusText.textContent = 'No follow-up scheduled.';
            statusBox.classList.add('alert-light');
            return;
        }

        const selected = new Date(value);
        const now = new Date();

        const today = new Date(
            now.getFullYear(),
            now.getMonth(),
            now.getDate()
        );

        const selectedDay = new Date(
            selected.getFullYear(),
            selected.getMonth(),
            selected.getDate()
        );

        if (Number.isNaN(selected.getTime())) {
            statusText.textContent = 'Invalid follow-up date.';
            statusBox.classList.add('alert-light');
            return;
        }

        if (selected < now) {
            statusText.textContent = `Overdue since ${selected.toLocaleString('en-IN')}`;
            statusBox.classList.add('alert-danger');
        } else if (selectedDay.getTime() === today.getTime()) {
            statusText.textContent = `Due today at ${selected.toLocaleTimeString('en-IN', {
                hour: '2-digit',
                minute: '2-digit'
            })}`;
            statusBox.classList.add('alert-warning');
        } else {
            statusText.textContent = `Upcoming: ${selected.toLocaleString('en-IN')}`;
            statusBox.classList.add('alert-success');
        }
    }

    followUpInput.addEventListener('change', updateFollowUpStatus);

    // Initial display uses the value populated by the Lead Details page.
    updateFollowUpStatus();

});