<div class="card mt-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div>
            <h5 class="mb-0">Property Site Visits</h5>
            <small class="text-muted">Schedule and track property visits for this lead.</small>
        </div>

        @if(auth()->user()->role?->slug === 'admin' || auth()->user()->hasPermission('site_visit.create'))
            <button type="button" class="btn btn-primary btn-sm" id="addSiteVisitBtn">
                <i class="bi bi-plus-lg"></i> Schedule Visit
            </button>
        @endif
    </div>

    <div class="card-body">
        <div id="siteVisitFeedback" class="mb-3"></div>

        <div id="siteVisitList">
            <div class="text-center py-4 text-muted">
                Loading site visits...
            </div>
        </div>
    </div>
</div>

{{-- Schedule / Edit Modal --}}
<div class="modal fade" id="siteVisitModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <form id="siteVisitForm">
                @csrf

                <div class="modal-header">
                    <h5 class="modal-title" id="siteVisitModalTitle">Schedule Property Visit</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <input type="hidden" id="siteVisitId">

                    <div class="mb-3">
                        <label class="form-label">Property <span class="text-danger">*</span></label>
                        <select class="form-select" name="property_id" id="visitProperty" required>
                            <option value="">Select Property</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Assigned Agent</label>
                        <select class="form-select" name="assigned_to" id="visitAgent">
                            <option value="">Select Agent</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Visit Date & Time <span class="text-danger">*</span></label>
                        <input type="datetime-local" class="form-control"
                               name="scheduled_at" id="visitScheduledAt" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Meeting Point</label>
                        <input type="text" class="form-control"
                               name="meeting_point" id="visitMeetingPoint"
                               maxlength="255" placeholder="e.g. Property entrance">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Customer Notes</label>
                        <textarea class="form-control" name="customer_notes"
                                  id="visitCustomerNotes" rows="2"></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Internal Notes</label>
                        <textarea class="form-control" name="internal_notes"
                                  id="visitInternalNotes" rows="2"></textarea>
                    </div>

                    <div id="siteVisitFormErrors" class="text-danger"></div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        Close
                    </button>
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
                        <label class="form-label">Customer Feedback</label>
                        <textarea class="form-control" id="visitFeedback" rows="3"></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Visit Outcome</label>
                        <textarea class="form-control" id="visitOutcome" rows="3"
                                  placeholder="e.g. Customer liked the property and requested a price negotiation."></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Internal Notes</label>
                        <textarea class="form-control" id="visitCompletionNotes" rows="2"></textarea>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        Close
                    </button>
                    <button type="submit" class="btn btn-success">
                        Complete Visit
                    </button>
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

                    <label class="form-label">Cancellation Reason</label>
                    <textarea class="form-control" id="visitCancellationReason"
                              rows="3" minlength="3" maxlength="1000" required></textarea>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        Close
                    </button>
                    <button type="submit" class="btn btn-danger">
                        Cancel Visit
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>