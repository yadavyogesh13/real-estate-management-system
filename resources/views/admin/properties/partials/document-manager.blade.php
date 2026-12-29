
<div class="modal fade" id="propertyDocumentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">

            <div class="modal-header">
                <div>
                    <h5 class="modal-title">Property Documents</h5>
                    <small class="text-muted" id="documentPropertyTitle"></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">

                <!-- Upload Form -->
                <div class="card mb-4">
                    <div class="card-body">
                        <h6 class="mb-3">Upload Documents</h6>

                        <div class="row g-3">

                            <div class="col-md-6">
                                <label class="form-label">Select Documents</label>
                                <input type="file"
                                       id="propertyDocumentsInput"
                                       class="form-control"
                                       accept=".pdf,.doc,.docx"
                                       multiple>

                                <small class="text-muted">
                                    PDF, DOC and DOCX. Maximum 10 MB per file.
                                    Maximum 10 files.
                                </small>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Document Type</label>
                                <select id="propertyDocumentType" class="form-select">
                                    <option value="">Select document type</option>
                                    <option value="legal">Legal Document</option>
                                    <option value="ownership">Ownership Proof</option>
                                    <option value="agreement">Agreement</option>
                                    <option value="tax">Tax Document</option>
                                    <option value="floor_plan">Floor Plan</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>

                        </div>

                        <div id="selectedDocumentNames" class="mt-3 small"></div>

                        <div id="documentUploadError"
                             class="text-danger small mt-2"></div>

                        <button type="button"
                                class="btn btn-primary mt-3"
                                id="uploadPropertyDocumentsBtn">
                            <i class="bi bi-cloud-upload"></i>
                            Upload Documents
                        </button>
                    </div>
                </div>

                <!-- Document List -->
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="mb-0">Uploaded Documents</h6>
                    <span class="badge bg-secondary" id="documentCount">0 Documents</span>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Document Name</th>
                                <th>Type</th>
                                <th>Uploaded By</th>
                                <th>Uploaded Date</th>
                                <th width="150">Actions</th>
                            </tr>
                        </thead>

                        <tbody id="propertyDocumentTableBody">
                            <tr>
                                <td colspan="5" class="text-center text-muted">
                                    Loading documents...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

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
