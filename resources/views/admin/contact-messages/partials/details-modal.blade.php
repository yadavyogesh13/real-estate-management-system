
<div class="modal fade" id="contactMessageDetailsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">

            <div class="modal-header">
                <div>
                    <h5 class="modal-title">Contact Message Details</h5>
                    <small class="text-muted" id="messageDetailsDate">-</small>
                </div>

                <button type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                        aria-label="Close"></button>
            </div>

            <div class="modal-body">

                <div id="messageDetailsLoading" class="text-center py-5">
                    <div class="spinner-border text-primary"></div>
                    <p class="text-muted mt-2 mb-0">Loading message details...</p>
                </div>

                <div id="messageDetailsContent" class="d-none">

                    <div class="d-flex justify-content-between align-items-start mb-4">
                        <div>
                            <h5 id="messageDetailsName" class="mb-1">-</h5>
                            <span class="text-muted" id="messageDetailsSource">-</span>
                        </div>

                        <span class="badge" id="messageDetailsStatus">-</span>
                    </div>

                    <div class="row g-3 mb-4">

                        <div class="col-md-6">
                            <div class="border rounded p-3 h-100">
                                <small class="text-muted d-block mb-1">Email</small>
                                <div id="messageDetailsEmail">-</div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="border rounded p-3 h-100">
                                <small class="text-muted d-block mb-1">Phone</small>
                                <div id="messageDetailsPhone">-</div>
                            </div>
                        </div>

                        <div class="col-md-12">
                            <div class="border rounded p-3">
                                <small class="text-muted d-block mb-1">Subject</small>
                                <strong id="messageDetailsSubject">-</strong>
                            </div>
                        </div>

                    </div>

                    <h6 class="mb-2">Message</h6>

                    <div class="border rounded p-3 bg-light mb-4"
                         style="white-space: pre-wrap; overflow-wrap: anywhere;"
                         id="messageDetailsBody">
                    </div>

                    <div id="messagePropertySection" class="d-none mb-4">
                        <h6 class="mb-2">Related Property</h6>

                        <div class="border rounded p-3">
                            <strong id="messagePropertyTitle">-</strong>
                            <div class="small text-muted mt-1" id="messagePropertyCode"></div>
                        </div>
                    </div>

                    <div class="row g-3">

                        <div class="col-md-6">
                            <small class="text-muted d-block mb-1">Assigned To</small>

                            <strong id="messageDetailsAssignedTo">Not Assigned</strong>

                            <div class="input-group input-group-sm mt-2">
                                <select id="messageAssignAgent" class="form-select">
                                    <option value="">Select Agent</option>
                                </select>

                                <button type="button"
                                        class="btn btn-primary"
                                        id="assignContactMessageBtn">
                                    Assign
                                </button>
                            </div>

                            <div id="messageAssignError"
                                class="text-danger small mt-1 d-none"></div>
                        </div>

                        <div class="col-md-6">
                            <small class="text-muted d-block">Created By</small>
                            <strong id="messageDetailsCreatedBy">-</strong>
                        </div>

                    </div>

                    <div id="messageReplySection" class="border-top mt-4 pt-3 d-none">
                        <h6 class="mb-2">Previous Reply</h6>

                        <div class="border rounded p-3 bg-light"
                             style="white-space: pre-wrap; overflow-wrap: anywhere;"
                             id="messageDetailsReply">
                        </div>

                        <small class="text-muted d-block mt-2" id="messageDetailsRepliedAt"></small>
                    </div>

                </div>

                <div id="messageDetailsError" class="alert alert-danger d-none"></div>

            </div>

            <div class="modal-footer">
                <button type="button"
                        class="btn btn-secondary"
                        data-bs-dismiss="modal">
                    Close
                </button>
            </div>

        </div>
    </div>
</div>
