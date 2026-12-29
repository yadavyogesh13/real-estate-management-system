
<div class="modal fade" id="propertyStatusHistoryModal"
     tabindex="-1" aria-hidden="true">

    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">

            <div class="modal-header">
                <div>
                    <h5 class="modal-title">Property Status History</h5>
                    <small class="text-muted" id="statusHistoryPropertyTitle"></small>
                </div>

                <button type="button" class="btn-close"
                        data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">

                <div id="statusHistoryLoading"
                     class="text-center py-4 d-none">
                    <div class="spinner-border spinner-border-sm"></div>
                    Loading history...
                </div>

                <div id="statusHistoryEmpty"
                     class="alert alert-info d-none">
                    No status history available for this property.
                </div>

                <div id="statusHistoryError"
                     class="alert alert-danger d-none"></div>

                <div id="statusHistoryTimeline"></div>

            </div>

            <div class="modal-footer">
                <span class="text-muted me-auto"
                      id="statusHistoryCount"></span>

                <button type="button" class="btn btn-secondary"
                        data-bs-dismiss="modal">
                    Close
                </button>
            </div>

        </div>
    </div>
</div>

<style>
    .status-history-item {
        position: relative;
        padding: 0 0 22px 28px;
        border-left: 2px solid #dee2e6;
        margin-left: 8px;
    }

    .status-history-item:last-child {
        border-left-color: transparent;
        padding-bottom: 0;
    }

    .status-history-dot {
        position: absolute;
        left: -7px;
        top: 3px;
        width: 12px;
        height: 12px;
        background: #0d6efd;
        border-radius: 50%;
    }

    .status-history-reason {
        background: #f8f9fa;
        padding: 8px 12px;
        border-radius: 6px;
        margin-top: 8px;
    }
</style>
