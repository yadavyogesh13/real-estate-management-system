
<div class="modal fade" id="propertyEnquiriesModal"
     tabindex="-1" aria-hidden="true">

    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">

            <div class="modal-header">
                <div>
                    <h5 class="modal-title">Property Enquiries</h5>
                    <small class="text-muted" id="propertyEnquiriesTitle"></small>
                </div>

                <button type="button" class="btn-close"
                        data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">

                <div id="propertyEnquiriesLoading"
                     class="text-center py-4 d-none">
                    <div class="spinner-border spinner-border-sm"></div>
                    Loading enquiries...
                </div>

                <div id="propertyEnquiriesError"
                     class="alert alert-danger d-none"></div>

                <div id="propertyEnquiriesEmpty"
                     class="alert alert-info d-none">
                    No enquiries have been received for this property.
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Customer</th>
                                <th>Contact</th>
                                <th>Subject / Message</th>
                                <th>Source</th>
                                <th>Status</th>
                                <th>Date</th>
                            </tr>
                        </thead>

                        <tbody id="propertyEnquiriesTableBody">
                        </tbody>
                    </table>
                </div>

                <nav class="mt-3" aria-label="Property enquiry pagination">
                    <ul class="pagination pagination-sm mb-0" id="propertyEnquiriesPagination"></ul>
                </nav>

            </div>

            <div class="modal-footer">
                <span class="text-muted me-auto"
                      id="propertyEnquiriesCount"></span>

                <button type="button" class="btn btn-secondary"
                        data-bs-dismiss="modal">
                    Close
                </button>
            </div>

        </div>
    </div>
</div>
