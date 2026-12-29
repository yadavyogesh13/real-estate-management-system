@extends('admin.layouts.app')

@section('title', 'Lead Details')

@section('content')
<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">Lead Details</h4>
            <p class="text-muted mb-0">View customer information and enquiry history.</p>
        </div>

        <div class="d-flex gap-2">
            <a href="{{ route('admin.leads.index') }}"
               class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Back to Leads
            </a>

            @if(auth()->user()?->role?->slug === 'admin' ||
                auth()->user()?->hasPermission('lead.update'))
                <a href="{{ route('admin.leads.index', ['editLead' => $lead->id]) }}"
                   class="btn btn-primary"
                   id="editLeadLink">
                    <i class="bi bi-pencil"></i> Edit Lead
                </a>
            @endif
        </div>
    </div>

    <div id="leadDetailsLoading" class="text-center py-5">
        <div class="spinner-border text-primary"></div>
        <p class="text-muted mt-2">Loading lead details...</p>
    </div>

    <div id="leadDetailsError" class="alert alert-danger d-none"></div>

    <div id="leadDetailsContent" class="d-none">

        {{-- Customer overview --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h3 class="mb-1" id="leadName">-</h3>
                        <div class="text-muted">
                            Lead ID: #{{ $lead->id }}
                        </div>
                        <div class="mt-3 d-flex flex-wrap gap-2">
                            <span id="leadStatus" class="badge bg-secondary">-</span>
                            <span id="leadPriority" class="badge bg-info">-</span>
                            <span id="leadSource" class="badge bg-light text-dark">-</span>
                        </div>
                    </div>
                    <div class="col-md-4 text-md-end mt-3 mt-md-0">
                        <div class="text-muted small">Created on</div>
                        <strong id="leadCreatedAt">-</strong>
                    </div>
                </div>
            </div>
        </div>

        {{-- Lead Communication Workspace --}}
<div class="card mt-4">
    <div class="card-header">
        <h5 class="mb-0">Communication Workspace</h5>
        <small class="text-muted">Contact the customer and record every interaction.</small>
    </div>

    <div class="card-body">
        <div class="d-flex flex-wrap gap-2 mb-3">

            @if($lead->phone)
                <a href="tel:{{ $lead->phone }}"
                   class="btn btn-outline-primary">
                    <i class="bi bi-telephone"></i> Call
                </a>

                <a href="https://wa.me/{{ preg_replace('/\D+/', '', $lead->phone) }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="btn btn-outline-success">
                    <i class="bi bi-whatsapp"></i> WhatsApp
                </a>
            @endif

            @if($lead->email)
                <a href="mailto:{{ $lead->email }}"
                   class="btn btn-outline-info">
                    <i class="bi bi-envelope"></i> Email
                </a>
            @endif
        </div>

        <hr>

        @if(auth()->user()?->role?->slug === 'admin' || auth()->user()?->hasPermission('lead.activity.create'))
        <h6 class="mb-3">Quick Log Interaction</h6>

        <div class="d-flex flex-wrap gap-2">
            <button type="button"
                    class="btn btn-sm btn-light border"
                    data-quick-log="call">
                <i class="bi bi-telephone"></i> Log Call
            </button>

            <button type="button"
                    class="btn btn-sm btn-light border"
                    data-quick-log="whatsapp">
                <i class="bi bi-whatsapp"></i> Log WhatsApp
            </button>

            <button type="button"
                    class="btn btn-sm btn-light border"
                    data-quick-log="email">
                <i class="bi bi-envelope"></i> Log Email
            </button>

            <button type="button"
                    class="btn btn-sm btn-light border"
                    data-quick-log="meeting">
                <i class="bi bi-people"></i> Log Meeting
            </button>
        </div>

        <small class="text-muted d-block mt-3">
            Quick Log opens the existing activity form below. Save the interaction
            there to add it to the lead's activity history.
        </small>
        @endif
    </div>
</div>

        {{-- Lead Management --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0">Lead Management</h5>
            </div>

            <div class="card-body">
                <div id="leadManagementFeedback"></div>

                <div class="row g-3">

                    {{-- Agent Assignment --}}
                    @if(auth()->user()?->role?->slug === 'admin' || auth()->user()?->hasPermission('lead.assign'))
                    <div class="col-lg-4 col-md-6">
                        <label for="leadAssignedAgent" class="form-label">
                            Assigned Agent
                        </label>

                        <select id="leadAssignedAgent" class="form-select">
                            <option value="">Unassigned</option>
                        </select>

                        <button type="button"
                                id="assignLeadBtn"
                                class="btn btn-outline-primary btn-sm mt-2">
                            <i class="bi bi-person-check"></i>
                            Assign Agent
                        </button>
                    </div>
                    @endif

                    {{-- Status --}}
                    @if(auth()->user()?->role?->slug === 'admin' || auth()->user()?->hasPermission('lead.status.update'))
                    <div class="col-lg-4 col-md-6">
                        <label for="leadStatusSelect" class="form-label">
                            Lead Status
                        </label>

                        <select id="leadStatusSelect" class="form-select">
                            <option value="new">New</option>
                            <option value="contacted">Contacted</option>
                            <option value="qualified">Qualified</option>
                            <option value="visit_scheduled">Visit Scheduled</option>
                            <option value="negotiation">Negotiation</option>
                        </select>

                        <button type="button"
                                id="updateLeadStatusBtn"
                                class="btn btn-outline-primary btn-sm mt-2">
                            <i class="bi bi-arrow-repeat"></i>
                            Update Status
                        </button>
                    </div>
                    @endif

                    {{-- Priority --}}
                    @if(auth()->user()?->role?->slug === 'admin' || auth()->user()?->hasPermission('lead.update'))
                    <div class="col-lg-4 col-md-6">
                        <label for="leadPrioritySelect" class="form-label">
                            Lead Priority
                        </label>

                        <select id="leadPrioritySelect" class="form-select">
                            <option value="low">Low</option>
                            <option value="medium">Medium</option>
                            <option value="high">High</option>
                            <option value="urgent">Urgent</option>
                        </select>

                        <button type="button"
                                id="updateLeadPriorityBtn"
                                class="btn btn-outline-primary btn-sm mt-2">
                            <i class="bi bi-flag"></i>
                            Update Priority
                        </button>
                    </div>
                    @endif

                </div>
            </div>
        </div>

        {{-- Lead Closing Actions --}}
        <div class="border-top mt-4 pt-3">
            <h6 class="mb-3">Lead Closing Actions</h6>

            <div class="d-flex flex-wrap gap-2">

                @if(auth()->user()?->role?->slug === 'admin' ||
                    auth()->user()?->hasPermission('lead.convert'))

                    <button type="button"
                            class="btn btn-success"
                            id="convertLeadBtn">
                        <i class="bi bi-check-circle"></i>
                        Convert Lead
                    </button>

                @endif

                @if(auth()->user()?->role?->slug === 'admin' ||
                    auth()->user()?->hasPermission('lead.mark_lost'))

                    <button type="button"
                            class="btn btn-outline-danger"
                            id="markLeadLostBtn">
                        <i class="bi bi-x-circle"></i>
                        Mark as Lost
                    </button>

                @endif

            </div>

            <div class="mt-3 small text-muted" id="leadClosingInfo"></div>
        </div>

        <div class="row g-4">

            {{-- Customer information --}}
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">Customer Information</h5>
                    </div>
                    <div class="card-body">
                        <div class="detail-row">
                            <span>Phone</span>
                            <strong id="leadPhone">-</strong>
                        </div>
                        <div class="detail-row">
                            <span>Alternate Phone</span>
                            <strong id="leadAlternatePhone">-</strong>
                        </div>
                        <div class="detail-row">
                            <span>Email</span>
                            <strong id="leadEmail">-</strong>
                        </div>
                        <div class="detail-row">
                            <span>Assigned Agent</span>
                            <strong id="leadAgent">Unassigned</strong>
                        </div>
                        <div class="detail-row">
                            <span>Created By</span>
                            <strong id="leadCreatedBy">-</strong>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Budget information --}}
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">Budget & Requirements</h5>
                    </div>
                    <div class="card-body">
                        <div class="detail-row">
                            <span>Minimum Budget</span>
                            <strong id="leadBudgetMin">-</strong>
                        </div>
                        <div class="detail-row">
                            <span>Maximum Budget</span>
                            <strong id="leadBudgetMax">-</strong>
                        </div>
                        <div class="detail-row">
                            <span>Listing Type</span>
                            <strong id="leadListingType">-</strong>
                        </div>
                        <div class="detail-row">
                            <span>Category</span>
                            <strong id="leadCategory">-</strong>
                        </div>
                        <div class="detail-row">
                            <span>Location</span>
                            <strong id="leadLocation">-</strong>
                        </div>
                        <div class="detail-row">
                            <span>Bedrooms</span>
                            <strong id="leadBedrooms">-</strong>
                        </div>
                        <div class="detail-row">
                            <span>Area Range</span>
                            <strong id="leadArea">-</strong>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Enquiry message --}}
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">Enquiry Message</h5>
                    </div>
                    <div class="card-body">
                        <p class="mb-0" id="leadMessage">No message provided.</p>
                    </div>
                </div>
            </div>

            {{-- Related properties --}}
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">Interested Properties</h5>
                    </div>
                    <div class="card-body">
                        <div id="leadProperties" class="text-muted">
                            No properties linked to this lead.
                        </div>
                    </div>
                </div>
            </div>

            {{-- Add Activity --}}
            @if(auth()->user()?->role?->slug === 'admin' || auth()->user()?->hasPermission('lead.activity.create'))
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">Add Lead Activity</h5>
                    </div>

                    <div class="card-body">

                        <form id="leadActivityForm">

                            <div class="row g-3">

                                <div class="col-md-4">
                                    <label class="form-label">
                                        Activity Type <span class="text-danger">*</span>
                                    </label>

                                    <select name="activity_type"
                                            id="activityType"
                                            class="form-select"
                                            required>
                                        <option value="">Select Activity</option>
                                        <option value="call">Call</option>
                                        <option value="whatsapp">WhatsApp</option>
                                        <option value="email">Email</option>
                                        <option value="meeting">Meeting</option>
                                        <option value="note">Note</option>
                                    </select>

                                    <div class="invalid-feedback" data-error="activity_type"></div>
                                </div>

                                <div class="col-md-8">
                                    <label class="form-label">Subject</label>

                                    <input type="text"
                                        name="subject"
                                        class="form-control"
                                        maxlength="255"
                                        placeholder="Example: Discussed 2 BHK requirement">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Activity Date & Time</label>

                                    <input type="datetime-local"
                                        name="activity_at"
                                        class="form-control"
                                        id="activityAt">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Next Follow-up</label>

                                    <input type="datetime-local"
                                        name="next_follow_up_at"
                                        class="form-control"
                                        id="activityNextFollowUp">
                                </div>

                                <div class="col-md-12">
                                    <label class="form-label">Description</label>

                                    <textarea name="description"
                                            class="form-control"
                                            rows="3"
                                            placeholder="Write activity details..."></textarea>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Outcome</label>

                                    <input type="text"
                                        name="outcome"
                                        class="form-control"
                                        maxlength="100"
                                        placeholder="Example: Customer interested">
                                </div>

                                <div class="col-md-6 d-flex align-items-end">
                                    <button type="submit"
                                            class="btn btn-primary"
                                            id="saveActivityBtn">

                                        <span class="activity-save-text">
                                            <i class="bi bi-plus-circle"></i>
                                            Save Activity
                                        </span>

                                        <span class="activity-save-loading d-none">
                                            <span class="spinner-border spinner-border-sm"></span>
                                            Saving...
                                        </span>
                                    </button>
                                </div>

                            </div>

                        </form>

                    </div>
                </div>
            </div>
            @endif

            {{-- Site Visit Management --}}
            @if(auth()->user()?->role?->slug === 'admin' || auth()->user()?->hasPermission('site_visit.view'))
<div class="card mt-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div>
            <h5 class="mb-0">Site Visits</h5>
            <small class="text-muted">Schedule and manage property visits for this lead.</small>
        </div>

        @if(auth()->user()->role?->slug === 'admin' || auth()->user()->hasPermission('site_visit.create'))
            <button type="button" class="btn btn-primary btn-sm" id="addSiteVisitBtn">
                <i class="bi bi-calendar-plus"></i> Schedule Visit
            </button>
        @endif
    </div>

    <div class="card-body">
        <div id="siteVisitFeedbackMessages" class="mb-3"></div>
        <div id="siteVisitList">
            <div class="text-center py-4 text-muted">
                Loading site visits...
            </div>
        </div>

        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3">
            <small class="text-muted" id="siteVisitPaginationInfo"></small>
            <nav aria-label="Lead site visit pagination">
                <ul class="pagination pagination-sm mb-0" id="siteVisitPagination"></ul>
            </nav>
        </div>
    </div>
</div>

{{-- Schedule / Reschedule Modal --}}
<div class="modal fade" id="siteVisitModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <form id="siteVisitForm">
                @csrf

                <div class="modal-header">
                    <h5 class="modal-title" id="siteVisitModalTitle">Schedule Site Visit</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <input type="hidden" id="siteVisitId">

                    <div class="mb-3" id="siteVisitPropertyGroup">
                        <label class="form-label">Property <span class="text-danger">*</span></label>
                        <select class="form-select" id="siteVisitProperty" required>
                            <option value="">Select property</option>
                        </select>
                    </div>

                    @if(auth()->user()->role?->slug === 'admin' || auth()->user()->hasPermission('site_visit.assign'))
                        <div class="mb-3" id="siteVisitAgentGroup">
                            <label class="form-label">Assigned Agent</label>
                            <select class="form-select" id="siteVisitAgent">
                                <option value="">Unassigned</option>
                            </select>
                        </div>
                    @endif

                    <div class="mb-3">
                        <label class="form-label">Visit Date & Time <span class="text-danger">*</span></label>
                        <input type="datetime-local" class="form-control" id="siteVisitDate" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Meeting Point</label>
                        <input type="text" class="form-control" id="siteVisitMeetingPoint"
                               maxlength="255" placeholder="e.g. Property entrance">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Customer Notes</label>
                        <textarea class="form-control" id="siteVisitCustomerNotes" rows="2"></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Internal Notes</label>
                        <textarea class="form-control" id="siteVisitInternalNotes" rows="2"></textarea>
                    </div>

                    <div class="alert alert-danger d-none" id="siteVisitFormError"></div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary" id="saveSiteVisitBtn">
                        Save Visit
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Complete Visit Modal --}}
<div class="modal fade" id="completeSiteVisitModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="completeSiteVisitForm">
                <div class="modal-header">
                    <h5 class="modal-title">Complete Site Visit</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <input type="hidden" id="completeSiteVisitId">

                    <div class="mb-3">
                        <label class="form-label">Outcome <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="siteVisitOutcome"
                               maxlength="1000" required
                               placeholder="e.g. Customer interested in the property">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Customer Feedback</label>
                        <textarea class="form-control" id="siteVisitFeedback" rows="3"></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Internal Notes</label>
                        <textarea class="form-control" id="siteVisitCompletionNotes" rows="2"></textarea>
                    </div>

                    <div class="alert alert-danger d-none" id="completeSiteVisitError"></div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-success">Complete Visit</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Cancel Visit Modal --}}
<div class="modal fade" id="cancelSiteVisitModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="cancelSiteVisitForm">
                <div class="modal-header">
                    <h5 class="modal-title">Cancel Site Visit</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <input type="hidden" id="cancelSiteVisitId">

                    <label class="form-label">Cancellation Reason <span class="text-danger">*</span></label>
                    <textarea class="form-control" id="siteVisitCancellationReason"
                              rows="3" minlength="3" maxlength="1000" required></textarea>

                    <div class="alert alert-danger d-none mt-2" id="cancelSiteVisitError"></div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-danger">Cancel Visit</button>
                </div>
            </form>
        </div>
    </div>
</div>
            @endif

            {{-- Follow-up Reminder --}}
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">Follow-up Reminder</h5>
                    </div>

                    <div class="card-body">

                        <div class="row align-items-end g-3">

                            <div class="col-md-6">
                                <label class="form-label">
                                    Next Follow-up Date & Time
                                </label>

                                <input type="datetime-local"
                                    id="leadFollowUpDate"
                                    class="form-control"
                                    @disabled(!(auth()->user()?->role?->slug === 'admin' || auth()->user()?->hasPermission('lead.follow_up.update')))> 
                            </div>

                            <div class="col-md-6">
                                @if(auth()->user()?->role?->slug === 'admin' || auth()->user()?->hasPermission('lead.follow_up.update'))
                                <button type="button"
                                        class="btn btn-primary"
                                        id="saveFollowUpBtn">
                                    <i class="bi bi-calendar-check"></i>
                                    Save Follow-up
                                </button>

                                <button type="button"
                                        class="btn btn-outline-danger"
                                        id="clearFollowUpBtn">
                                    Clear
                                </button>
                                @endif
                            </div>

                        </div>

                        <div class="mt-3 text-muted small">
                            Current follow-up:
                            <strong id="currentFollowUp">Not scheduled</strong>
                        </div>

                    </div>
                </div>
            </div>

            {{-- Activity Timeline --}}
            @if(auth()->user()?->role?->slug === 'admin' || auth()->user()?->hasPermission('lead.activity.view'))
            <div class="col-12">
                <div class="card border-0 shadow-sm">

                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Activity History</h5>

                        <button type="button"
                                class="btn btn-sm btn-outline-secondary"
                                id="refreshActivitiesBtn">
                            <i class="bi bi-arrow-clockwise"></i>
                            Refresh
                        </button>
                    </div>

                    <div class="card-body">

                        <div id="leadActivitiesLoading" class="text-center py-3 d-none">
                            <div class="spinner-border spinner-border-sm text-primary"></div>
                            <span class="ms-2">Loading activities...</span>
                        </div>

                        <div id="leadActivitiesError" class="alert alert-danger d-none"></div>

                        <div id="leadActivities">
                            <p class="text-muted mb-0">Loading activities...</p>
                        </div>

                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3">
                            <small class="text-muted" id="activityPaginationInfo"></small>
                            <nav aria-label="Lead activity pagination">
                                <ul class="pagination pagination-sm mb-0" id="activityPagination"></ul>
                            </nav>
                        </div>

                    </div>
                </div>
            </div>
            @endif

        </div>
    </div>
</div>

{{-- Convert Lead Confirmation Modal --}}
<div class="modal fade" id="convertLeadModal" tabindex="-1"
     aria-labelledby="convertLeadModalLabel" aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title" id="convertLeadModalLabel">
                    Convert Lead
                </h5>

                <button type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">
                <p class="mb-2">
                    Are you sure you want to convert this lead?
                </p>

                <div class="alert alert-success mb-0">
                    <i class="bi bi-info-circle"></i>
                    This will mark the lead as converted in your CRM.
                </div>
            </div>

            <div class="modal-footer">
                <button type="button"
                        class="btn btn-secondary"
                        data-bs-dismiss="modal">
                    Cancel
                </button>

                <button type="button"
                        class="btn btn-success"
                        id="confirmConvertLeadBtn">
                    <span class="convert-btn-text">Yes, Convert Lead</span>
                    <span class="convert-btn-loading d-none">
                        <span class="spinner-border spinner-border-sm"></span>
                        Converting...
                    </span>
                </button>
            </div>

        </div>
    </div>
</div>


{{-- Mark Lead as Lost Modal --}}
<div class="modal fade" id="markLostLeadModal" tabindex="-1"
     aria-labelledby="markLostLeadModalLabel" aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title" id="markLostLeadModalLabel">
                    Mark Lead as Lost
                </h5>

                <button type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">

                <label for="leadLostReason" class="form-label">
                    Reason for Lost <span class="text-danger">*</span>
                </label>

                <select id="leadLostReason" class="form-select mb-3">
                    <option value="">Select Reason</option>
                    <option value="Budget mismatch">Budget mismatch</option>
                    <option value="Property not suitable">Property not suitable</option>
                    <option value="Customer not interested">Customer not interested</option>
                    <option value="Purchased from another broker">Purchased from another broker</option>
                    <option value="Unable to contact">Unable to contact</option>
                    <option value="Duplicate enquiry">Duplicate enquiry</option>
                    <option value="Other">Other</option>
                </select>

                <label for="leadLostDescription" class="form-label">
                    Additional Details
                </label>

                <textarea id="leadLostDescription"
                          class="form-control"
                          rows="3"
                          maxlength="1000"
                          placeholder="Provide additional details..."></textarea>

                <div id="leadLostError"
                     class="text-danger small mt-2"></div>

            </div>

            <div class="modal-footer">

                <button type="button"
                        class="btn btn-secondary"
                        data-bs-dismiss="modal">
                    Cancel
                </button>

                <button type="button"
                        class="btn btn-danger"
                        id="confirmMarkLostBtn">
                    <span class="lost-btn-text">Confirm Lost</span>

                    <span class="lost-btn-loading d-none">
                        <span class="spinner-border spinner-border-sm"></span>
                        Saving...
                    </span>
                </button>

            </div>

        </div>
    </div>
</div>

{{-- Lead Property Matching --}}
<div class="card mt-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div>
            <h5 class="mb-0">Matched Properties</h5>
            <small class="text-muted">
                Properties suggested to this customer.
            </small>
        </div>

        @if(auth()->user()->role?->slug === 'admin' ||
            auth()->user()->hasPermission('lead.property.manage'))
            <button type="button"
                    class="btn btn-primary btn-sm"
                    id="addMatchedPropertyBtn">
                <i class="bi bi-plus-circle"></i>
                Add Property
            </button>
        @endif
    </div>

    <div class="card-body">
        <div id="matchedPropertiesList">
            <div class="text-center text-muted py-4">
                Loading matched properties...
            </div>
        </div>

        @if(auth()->user()->role?->slug === 'admin' ||
            auth()->user()->hasPermission('lead.property.manage'))
            <div class="text-end mt-3">
                <button type="button"
                        class="btn btn-success"
                        id="saveMatchedPropertiesBtn">
                    <i class="bi bi-check-circle"></i>
                    Save Changes
                </button>
            </div>
        @endif
    </div>
</div>

{{-- Add Property Modal --}}
<div class="modal fade" id="matchedPropertyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form id="matchedPropertyForm">
                <div class="modal-header">
                    <h5 class="modal-title">Add Matched Property</h5>
                    <button type="button" class="btn-close"
                            data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">
                            Select Property <span class="text-danger">*</span>
                        </label>

                        <select class="form-select" id="matchedPropertySelect" required>
                            <option value="">Select property</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Interest Status</label>
                        <select class="form-select" id="matchedPropertyInterest">
                            <option value="interested">Interested</option>
                            <option value="shortlisted">Shortlisted</option>
                            <option value="not_interested">Not Interested</option>
                            <option value="visited">Visited</option>
                        </select>
                    </div>

                    <div class="form-check mb-3">
                        <input type="checkbox" class="form-check-input"
                               id="matchedPropertyPrimary">
                        <label class="form-check-label"
                               for="matchedPropertyPrimary">
                            Mark as primary property
                        </label>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Notes</label>
                        <textarea class="form-control"
                                  id="matchedPropertyNotes"
                                  rows="3"
                                  maxlength="1000"
                                  placeholder="Customer preferences or discussion notes"></textarea>
                    </div>

                    <div class="alert alert-danger d-none"
                         id="matchedPropertyError"></div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light"
                            data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">
                        Add Property
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .detail-row {
        display: flex;
        justify-content: space-between;
        gap: 15px;
        padding: 12px 0;
        border-bottom: 1px solid #eee;
    }

    .detail-row:last-child {
        border-bottom: 0;
    }

    .detail-row span {
        color: #6c757d;
    }

    .detail-row strong {
        text-align: right;
        overflow-wrap: anywhere;
    }

    .activity-item {
        border-left: 3px solid #0d6efd;
        padding: 0 0 20px 18px;
        margin-left: 8px;
        position: relative;
    }

    .activity-item:last-child {
        padding-bottom: 0;
    }

    .activity-item::before {
        content: "";
        position: absolute;
        left: -7px;
        top: 2px;
        width: 11px;
        height: 11px;
        border-radius: 50%;
        background: #0d6efd;
    }

    .activity-description {
        white-space: pre-wrap;
        overflow-wrap: anywhere;
    }
</style>
@endpush

@push('scripts')

<script>
    window.LEAD_DETAILS_URL = @json(route('admin.leads.show', $lead->id));
    window.LEAD_ID = @json($lead->id);

    window.LEAD_ACTIVITIES_URL = @json(
        route('admin.leads.activities.index', $lead->id)
    );

    window.LEAD_FOLLOW_UP_URL = @json(
        route('admin.leads.follow-up', $lead->id)
    );

    window.LEAD_MANAGEMENT_URLS = {
        options: @json(route('admin.leads.options')),
        assign: @json(route('admin.leads.assign', $lead->id)),
        status: @json(route('admin.leads.status', $lead->id)),
        priority: @json(route('admin.leads.priority', $lead->id))
    };

    window.LEAD_CLOSING_URLS = {
        convert: @json(route('admin.leads.convert', $lead->id)),
        markLost: @json(route('admin.leads.mark-lost', $lead->id))
    };

    window.LEAD_SITE_VISIT_CONFIG = {
        leadId: @json($lead->id),
        baseUrl: @json(url('/admin/leads/' . $lead->id . '/site-visits')),
        optionsUrl: @json(route('admin.leads.site-visits.options', $lead->id)),
        canAssign: @json(auth()->user()->role?->slug === 'admin' || auth()->user()->hasPermission('site_visit.assign')),
        permissions: {
            create: @json(auth()->user()->role?->slug === 'admin' || auth()->user()->hasPermission('site_visit.create')),
            update: @json(auth()->user()->role?->slug === 'admin' || auth()->user()->hasPermission('site_visit.update')),
            confirm: @json(auth()->user()->role?->slug === 'admin' || auth()->user()->hasPermission('site_visit.confirm')),
            complete: @json(auth()->user()->role?->slug === 'admin' || auth()->user()->hasPermission('site_visit.complete')),
            reschedule: @json(auth()->user()->role?->slug === 'admin' || auth()->user()->hasPermission('site_visit.reschedule')),
            noShow: @json(auth()->user()->role?->slug === 'admin' || auth()->user()->hasPermission('site_visit.no_show')),
            cancel: @json(auth()->user()->role?->slug === 'admin' || auth()->user()->hasPermission('site_visit.cancel'))
        }
    };

    window.LEAD_ID = @json($lead->id);

    window.CAN_MANAGE_LEAD_PROPERTIES = @json(
        auth()->user()->role?->slug === 'admin' ||
        auth()->user()->hasPermission('lead.property.manage')
    );
</script>

<script src="{{ asset('js/admin-api.js') }}"></script>
<script src="{{ asset('js/admin/lead-details.js') }}"></script>
<script src="{{ asset('js/admin/lead-activities.js') }}"></script>
<script src="{{ asset('js/admin/lead-management.js') }}"></script>
<script src="{{ asset('js/admin/lead-closing.js') }}"></script>
<script src="{{ asset('js/admin/lead-site-visits.js') }}"></script>
<script src="{{ asset('js/admin/lead-properties.js') }}"></script>
<script src="{{ asset('js/admin/lead-communication.js') }}"></script>

@endpush