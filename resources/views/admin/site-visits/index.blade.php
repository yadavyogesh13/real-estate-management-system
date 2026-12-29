@extends('admin.layouts.app')



@section('title', 'Site Visit Management')

@section('content')

<div class="container-fluid">

    {{-- Page Header --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">Site Visit Management</h4>
            <p class="text-muted mb-0">
                Manage property visits, schedules and customer appointments.
            </p>
        </div>

        @if(auth()->user()->role?->slug === 'admin' ||
            auth()->user()->hasPermission('site_visit.create'))
            <button type="button" class="btn btn-primary" id="addSiteVisitBtn">
                <i class="bi bi-plus-lg"></i>
                Schedule Site Visit
            </button>
        @endif
    </div>


    <div class="d-flex flex-wrap gap-2">

        <div class="btn-group" role="group">
            <button type="button"
                    class="btn btn-outline-primary active"
                    id="showListViewBtn">
                <i class="bi bi-list-ul"></i> List
            </button>

            <button type="button"
                    class="btn btn-outline-primary"
                    id="showCalendarViewBtn">
                <i class="bi bi-calendar3"></i> Calendar
            </button>
        </div>

        @if(auth()->user()->role?->slug === 'admin' ||
            auth()->user()->hasPermission('site_visit.create'))

            <button type="button"
                    class="btn btn-primary"
                    id="addSiteVisitBtn">
                <i class="bi bi-plus-circle"></i>
                Schedule Site Visit
            </button>

        @endif

    </div>


    {{-- Statistics --}}
    <div class="row g-3 mb-4">

        <div class="col-md col-sm-6">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted">Total Visits</div>
                    <h3 id="totalVisits">0</h3>
                </div>
            </div>
        </div>

        <div class="col-md col-sm-6">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted">Scheduled / Confirmed</div>
                    <h3 id="scheduledVisits">0</h3>
                </div>
            </div>
        </div>

        <div class="col-md col-sm-6">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted">Completed</div>
                    <h3 id="completedVisits">0</h3>
                </div>
            </div>
        </div>

        <div class="col-md col-sm-6">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted">Cancelled</div>
                    <h3 id="cancelledVisits">0</h3>
                </div>
            </div>
        </div>

        <div class="col-md col-sm-6">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted">Today's Visits</div>
                    <h3 id="todayVisits">0</h3>
                </div>
            </div>
        </div>

    </div>

    {{-- Listing --}}
    <div class="card">

        <div class="card-header">
            <h5 class="mb-0">All Site Visits</h5>
        </div>

        <div class="card-body">
            <div id="siteVisitListView">

                {{-- Filters --}}
                <div class="row g-3 mb-3">

                    <div class="col-md-4">
                        <label class="form-label">Search</label>
                        <input type="text"
                            id="visitSearch"
                            class="form-control"
                            placeholder="Customer, phone, property or code">
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">Status</label>
                        <select id="visitStatusFilter" class="form-select">
                            <option value="">All Statuses</option>
                            <option value="scheduled">Scheduled</option>
                            <option value="confirmed">Confirmed</option>
                            <option value="rescheduled">Rescheduled</option>
                            <option value="completed">Completed</option>
                            <option value="cancelled">Cancelled</option>
                            <option value="no_show">No Show</option>
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">Date From</label>
                        <input type="date"
                            id="visitDateFrom"
                            class="form-control">
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">Date To</label>
                        <input type="date"
                            id="visitDateTo"
                            class="form-control">
                    </div>

                    <div class="col-md-2">
                        <label class="form-label" for="visitPerPage">Rows per page</label>
                        <select id="visitPerPage" class="form-select">
                            <option value="10" selected>10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                    </div>

                    <div class="col-12">
                        <button type="button"
                                class="btn btn-outline-secondary btn-sm"
                                id="resetVisitFilters">
                            <i class="bi bi-arrow-counterclockwise"></i>
                            Reset Filters
                        </button>
                    </div>

                </div>

                {{-- Table --}}
                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Customer</th>
                                <th>Property</th>
                                <th>Scheduled Date</th>
                                <th>Assigned Agent</th>
                                <th>Status</th>
                                <th>Meeting Point</th>
                                <th>Actions</th>
                            </tr>
                        </thead>

                        <tbody id="siteVisitTableBody">
                            <tr>
                                <td colspan="8" class="text-center py-4">
                                    Loading site visits...
                                </td>
                            </tr>
                        </tbody>

                    </table>

                </div>

                {{-- Pagination --}}
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">

                    <div class="text-muted small" id="visitPaginationInfo">
                        Showing 0 records
                    </div>

                    <nav>
                        <ul class="pagination pagination-sm mb-0"
                            id="visitPagination">
                        </ul>
                    </nav>

                </div>
            </div>
        </div>
    </div>

</div>


{{-- Calendar View --}}
<div id="siteVisitCalendarView" class="card d-none">

    <div class="card-header d-flex flex-wrap justify-content-between
                align-items-center gap-3">

        <div>
            <h5 class="mb-0" id="calendarHeading">
                Site Visit Calendar
            </h5>
            <small class="text-muted">
                View scheduled visits by date
            </small>
        </div>

        <div class="d-flex flex-wrap gap-2 align-items-center">

            <button type="button"
                    class="btn btn-sm btn-outline-secondary"
                    id="calendarPreviousBtn">
                <i class="bi bi-chevron-left"></i>
            </button>

            <button type="button"
                    class="btn btn-sm btn-outline-primary"
                    id="calendarTodayBtn">
                Today
            </button>

            <button type="button"
                    class="btn btn-sm btn-outline-secondary"
                    id="calendarNextBtn">
                <i class="bi bi-chevron-right"></i>
            </button>

            <select class="form-select form-select-sm"
                    id="calendarViewType"
                    style="width:120px">
                <option value="month">Month</option>
                <option value="week">Week</option>
                <option value="day">Day</option>
            </select>

        </div>

    </div>

    <div class="card-body">

        <div id="siteVisitCalendarLoading"
             class="text-center py-4 d-none">
            <div class="spinner-border text-primary"></div>
            <p class="text-muted mt-2 mb-0">Loading calendar...</p>
        </div>

        <div id="siteVisitCalendarError"
             class="alert alert-danger d-none"></div>

        <div id="siteVisitCalendar"></div>

        <div class="d-flex flex-wrap gap-3 mt-4">

            <span>
                <span class="badge bg-primary">&nbsp;</span>
                Scheduled
            </span>

            <span>
                <span class="badge bg-info">&nbsp;</span>
                Confirmed
            </span>

            <span>
                <span class="badge bg-warning text-dark">&nbsp;</span>
                Rescheduled
            </span>

            <span>
                <span class="badge bg-success">&nbsp;</span>
                Completed
            </span>

            <span>
                <span class="badge bg-secondary">&nbsp;</span>
                No-Show
            </span>

            <span>
                <span class="badge bg-danger">&nbsp;</span>
                Cancelled
            </span>

        </div>

    </div>
</div>


{{-- Schedule / Edit Site Visit Modal --}}
<div class="modal fade" id="siteVisitModal" tabindex="-1"
     aria-labelledby="siteVisitModalLabel" aria-hidden="true">

    <div class="modal-dialog modal-lg modal-dialog-scrollable">

        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title" id="siteVisitModalLabel">
                    Schedule Site Visit
                </h5>

                <button type="button" class="btn-close"
                        data-bs-dismiss="modal"></button>
            </div>

            <form id="siteVisitForm">

                <div class="modal-body">

                    <input type="hidden" id="siteVisitId">

                    <div class="alert alert-danger d-none"
                         id="siteVisitFormError"></div>

                    {{-- Creation-only fields --}}
                    <div id="scheduleFields">

                        <div class="mb-3">
                            <label class="form-label">
                                Select Lead <span class="text-danger">*</span>
                            </label>

                            <select class="form-select" id="visitLead" required>
                                <option value="">Select Lead</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">
                                Select Property <span class="text-danger">*</span>
                            </label>

                            <select class="form-select" id="visitProperty" required>
                                <option value="">Select Property</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Assign Agent</label>

                            <select class="form-select" id="visitAgent">
                                <option value="">Unassigned</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">
                                Visit Date & Time
                                <span class="text-danger">*</span>
                            </label>

                            <input type="datetime-local"
                                   class="form-control"
                                   id="visitScheduledAt"
                                   required>
                        </div>

                    </div>

                    {{-- Editable fields --}}
                    <div class="mb-3">
                        <label class="form-label">Meeting Point</label>

                        <input type="text"
                               class="form-control"
                               id="visitMeetingPoint"
                               maxlength="255"
                               placeholder="Enter meeting location">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Customer Notes</label>

                        <textarea class="form-control"
                                  id="visitCustomerNotes"
                                  rows="3"
                                  maxlength="2000"></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Internal Notes</label>

                        <textarea class="form-control"
                                  id="visitInternalNotes"
                                  rows="3"
                                  maxlength="2000"></textarea>
                    </div>

                </div>

                <div class="modal-footer">

                    <button type="button"
                            class="btn btn-secondary"
                            data-bs-dismiss="modal">
                        Close
                    </button>

                    <button type="submit"
                            class="btn btn-primary"
                            id="saveSiteVisitBtn">
                        Save Site Visit
                    </button>

                </div>

            </form>

        </div>
    </div>
</div>


{{-- Reschedule Site Visit Modal --}}
<div class="modal fade" id="rescheduleVisitModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title">Reschedule Site Visit</h5>
                <button type="button" class="btn-close"
                        data-bs-dismiss="modal"></button>
            </div>

            <form id="rescheduleVisitForm">
                <div class="modal-body">

                    <input type="hidden" id="rescheduleVisitId">

                    <div class="alert alert-danger d-none"
                         id="rescheduleVisitError"></div>

                    <div class="mb-3">
                        <label class="form-label">
                            New Visit Date & Time
                        </label>

                        <input type="datetime-local"
                               class="form-control"
                               id="rescheduleDateTime"
                               required>
                    </div>

                    <p class="text-muted small mb-0">
                        Rescheduling will change the visit status to Rescheduled.
                    </p>

                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary"
                            data-bs-dismiss="modal">
                        Cancel
                    </button>

                    <button type="submit" class="btn btn-primary"
                            id="saveRescheduleBtn">
                        Reschedule Visit
                    </button>
                </div>
            </form>

        </div>
    </div>
</div>


{{-- Reassign Site Visit Modal --}}
<div class="modal fade" id="reassignVisitModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title">Reassign Site Visit</h5>
                <button type="button" class="btn-close"
                        data-bs-dismiss="modal"></button>
            </div>

            <form id="reassignVisitForm">
                <div class="modal-body">

                    <input type="hidden" id="reassignVisitId">

                    <div class="alert alert-danger d-none"
                         id="reassignVisitError"></div>

                    <div class="mb-3">
                        <label class="form-label">
                            Select Agent
                        </label>

                        <select class="form-select"
                                id="reassignAgent"
                                required>
                            <option value="">Select Agent</option>
                        </select>
                    </div>

                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary"
                            data-bs-dismiss="modal">
                        Cancel
                    </button>

                    <button type="submit" class="btn btn-primary"
                            id="saveReassignBtn">
                        Reassign Visit
                    </button>
                </div>
            </form>

        </div>
    </div>
</div>


{{-- Complete Site Visit Modal --}}
<div class="modal fade" id="completeVisitModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title">Complete Site Visit</h5>
                <button type="button" class="btn-close"
                        data-bs-dismiss="modal"></button>
            </div>

            <form id="completeVisitForm">

                <div class="modal-body">

                    <input type="hidden" id="completeVisitId">

                    <div class="alert alert-danger d-none"
                         id="completeVisitError"></div>

                    <div class="mb-3">
                        <label class="form-label">
                            Visit Outcome <span class="text-danger">*</span>
                        </label>

                        <select class="form-select" id="completeVisitOutcome" required>
                            <option value="">Select Outcome</option>
                            <option value="interested">Interested</option>
                            <option value="not_interested">Not Interested</option>
                            <option value="negotiation">Negotiation</option>
                            <option value="follow_up_required">Follow-up Required</option>
                            <option value="other">Other</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Customer Feedback</label>

                        <textarea class="form-control"
                                  id="completeVisitFeedback"
                                  rows="4"
                                  maxlength="3000"
                                  placeholder="Enter customer feedback"></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Internal Notes</label>

                        <textarea class="form-control"
                                  id="completeVisitNotes"
                                  rows="3"
                                  maxlength="2000"
                                  placeholder="Enter internal notes"></textarea>
                    </div>

                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary"
                            data-bs-dismiss="modal">
                        Close
                    </button>

                    <button type="submit" class="btn btn-success"
                            id="saveCompleteVisitBtn">
                        Complete Visit
                    </button>
                </div>

            </form>

        </div>
    </div>
</div>


{{-- No Show Confirmation Modal --}}
<div class="modal fade" id="noShowVisitModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title">Mark Visit as No-Show</h5>
                <button type="button" class="btn-close"
                        data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">

                <input type="hidden" id="noShowVisitId">

                <p class="mb-0">
                    Are you sure you want to mark this site visit as
                    <strong>No-Show</strong>?
                </p>

                <p class="text-muted small mt-2 mb-0">
                    This action closes the visit and cannot be undone through
                    the normal visit workflow.
                </p>

                <div class="alert alert-danger d-none mt-3"
                     id="noShowVisitError"></div>

            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary"
                        data-bs-dismiss="modal">
                    Close
                </button>

                <button type="button" class="btn btn-warning"
                        id="confirmNoShowBtn">
                    Confirm No-Show
                </button>
            </div>

        </div>
    </div>
</div>


{{-- Cancel Site Visit Modal --}}
<div class="modal fade" id="cancelVisitModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title">Cancel Site Visit</h5>
                <button type="button" class="btn-close"
                        data-bs-dismiss="modal"></button>
            </div>

            <form id="cancelVisitForm">

                <div class="modal-body">

                    <input type="hidden" id="cancelVisitId">

                    <div class="alert alert-danger d-none"
                         id="cancelVisitError"></div>

                    <div class="mb-3">
                        <label class="form-label">
                            Cancellation Reason
                            <span class="text-danger">*</span>
                        </label>

                        <textarea class="form-control"
                                  id="cancelVisitReason"
                                  rows="4"
                                  minlength="3"
                                  maxlength="255"
                                  required
                                  placeholder="Explain why this visit is being cancelled"></textarea>
                    </div>

                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary"
                            data-bs-dismiss="modal">
                        Close
                    </button>

                    <button type="submit" class="btn btn-danger"
                            id="saveCancelVisitBtn">
                        Cancel Visit
                    </button>
                </div>

            </form>

        </div>
    </div>
</div>


{{-- Toast --}}
<div class="toast-container position-fixed top-0 end-0 p-3">
    <div class="toast" id="visitToast" role="alert">
        <div class="toast-header">
            <strong class="me-auto">Site Visits</strong>
            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="toast"></button>
        </div>
        <div class="toast-body" id="visitToastMessage"></div>
    </div>
</div>

@endsection

{{-- ========================================================= --}}
{{-- PAGE CSS --}}
{{-- ========================================================= --}}
@push('styles')
<style>
/* Site Visit Calendar */

.calendar-grid {
    display: grid;
    grid-template-columns: repeat(7, minmax(0, 1fr));
    border-top: 1px solid #dee2e6;
    border-left: 1px solid #dee2e6;
}

.calendar-weekday {
    padding: 12px 5px;
    text-align: center;
    font-weight: 600;
    background: #f8f9fa;
    border-right: 1px solid #dee2e6;
    border-bottom: 1px solid #dee2e6;
}

.calendar-day {
    min-height: 125px;
    padding: 7px;
    border-right: 1px solid #dee2e6;
    border-bottom: 1px solid #dee2e6;
    overflow: hidden;
}

.calendar-day.other-month {
    background: #f8f9fa;
    color: #adb5bd;
}

.calendar-day.today {
    background: #f0f7ff;
}

.calendar-day-number {
    font-weight: 600;
    margin-bottom: 7px;
}

.calendar-event {
    display: block;
    width: 100%;
    text-align: left;
    border: 0;
    border-radius: 4px;
    padding: 4px 6px;
    margin-bottom: 4px;
    font-size: 11px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    cursor: pointer;
}

.calendar-event.scheduled {
    background: #cfe2ff;
    color: #084298;
}

.calendar-event.confirmed {
    background: #cff4fc;
    color: #055160;
}

.calendar-event.rescheduled {
    background: #fff3cd;
    color: #664d03;
}

.calendar-event.completed {
    background: #d1e7dd;
    color: #0f5132;
}

.calendar-event.no_show {
    background: #e2e3e5;
    color: #41464b;
}

.calendar-event.cancelled {
    background: #f8d7da;
    color: #842029;
}

.calendar-more {
    font-size: 11px;
    color: #0d6efd;
    cursor: pointer;
}

.calendar-week-grid {
    grid-template-columns: repeat(7, minmax(0, 1fr));
}

.calendar-day-grid {
    grid-template-columns: 1fr;
}

.calendar-day-grid .calendar-day {
    min-height: 350px;
}

.calendar-day-grid .calendar-event {
    font-size: 13px;
    padding: 8px;
}

@media (max-width: 767px) {
    .calendar-day {
        min-height: 85px;
        padding: 3px;
    }

    .calendar-weekday {
        font-size: 11px;
        padding: 8px 2px;
    }

    .calendar-event {
        font-size: 9px;
        padding: 3px;
    }

    .calendar-day-number {
        font-size: 11px;
    }
}
</style>
@endpush


@push('scripts')
<script>
    window.SITE_VISIT_URLS = {
        data: @json(route('admin.site-visits.data')),
        statistics: @json(route('admin.site-visits.statistics')),
        options: @json(route('admin.site-visits.options')),
        store: @json(route('admin.site-visits.store')),
        update: @json(url('/admin/site-visits')),
        reschedule: @json(url('/admin/site-visits')),
        assign: @json(url('/admin/site-visits')),
        complete: @json(url('/admin/site-visits')),
        noShow: @json(url('/admin/site-visits')),
        cancel: @json(url('/admin/site-visits')),
        calendarData: @json(route('admin.site-visits.calendar-data')),
    };  

    window.CAN_CREATE_SITE_VISIT = @json(
        auth()->user()->role?->slug === 'admin' ||
        auth()->user()->hasPermission('site_visit.create')
    );

    window.CAN_UPDATE_SITE_VISIT = @json(
        auth()->user()->role?->slug === 'admin' ||
        auth()->user()->hasPermission('site_visit.update')
    );

    window.CAN_RESCHEDULE_SITE_VISIT = @json(
        auth()->user()->role?->slug === 'admin' ||
        auth()->user()->hasPermission('site_visit.reschedule')
    );

    window.CAN_ASSIGN_SITE_VISIT = @json(
        auth()->user()->role?->slug === 'admin' ||
        auth()->user()->hasPermission('site_visit.assign')
    );

    window.CAN_COMPLETE_SITE_VISIT = @json(
        auth()->user()->role?->slug === 'admin' ||
        auth()->user()->hasPermission('site_visit.complete')
    );

    window.CAN_MARK_NO_SHOW = @json(
        auth()->user()->role?->slug === 'admin' ||
        auth()->user()->hasPermission('site_visit.no_show')
    );

    window.CAN_CANCEL_SITE_VISIT = @json(
        auth()->user()->role?->slug === 'admin' ||
        auth()->user()->hasPermission('site_visit.cancel')
    );
</script>

<script src="{{ asset('js/admin-api.js') }}"></script>
<script src="{{ asset('js/admin/site-visits.js') }}"></script>
<script src="{{ asset('js/admin/site-visit-calendar.js') }}"></script>
@endpush
