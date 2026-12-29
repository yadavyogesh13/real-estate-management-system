
<div class="modal fade" id="propertyImageModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">

            <div class="modal-header">
                <div>
                    <h5 class="modal-title">Property Image Gallery</h5>
                    <small class="text-muted" id="galleryPropertyTitle"></small>
                </div>
                <button type="button" class="btn-close"
                        data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">

                <!-- Upload Section -->
                <div class="card mb-4">
                    <div class="card-body">
                        <h6 class="mb-3">Upload Property Images</h6>

                        <div class="mb-3">
                            <label class="form-label">Select Images</label>
                            <input type="file"
                                   id="propertyImagesInput"
                                   class="form-control"
                                   accept="image/jpeg,image/png,image/webp"
                                   multiple>
                            <small class="text-muted">
                                JPG, PNG and WEBP. Maximum 5 MB per image.
                                Maximum 10 images per upload.
                            </small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Image Alt Text</label>
                            <input type="text"
                                   id="propertyImageAlt"
                                   class="form-control"
                                   maxlength="255"
                                   placeholder="Example: 2 BHK living room">
                        </div>

                        <div id="imagePreviewContainer"
                             class="row g-3 mb-3"></div>

                        <button type="button"
                                class="btn btn-primary"
                                id="uploadPropertyImagesBtn">
                            <i class="bi bi-cloud-upload"></i>
                            Upload Images
                        </button>

                        <div id="imageUploadError"
                             class="text-danger small mt-2"></div>
                    </div>
                </div>

                <!-- Gallery -->
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="mb-0">Uploaded Images</h6>
                    <span class="badge bg-secondary" id="galleryImageCount">0 Images</span>
                </div>

                <div id="propertyImageGallery" class="row g-3">
                    <div class="col-12 text-center text-muted py-4">
                        Loading images...
                    </div>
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

<style>
    .property-gallery-card {
        position: relative;
        border: 1px solid #dee2e6;
        border-radius: 10px;
        overflow: hidden;
        background: #fff;
    }

    .property-gallery-image {
        width: 100%;
        height: 190px;
        object-fit: cover;
    }

    .property-gallery-actions {
        padding: 10px;
        display: flex;
        gap: 6px;
        flex-wrap: wrap;
    }

    .image-preview {
        width: 100%;
        height: 130px;
        object-fit: cover;
        border-radius: 8px;
    }

    .primary-image-badge {
        position: absolute;
        top: 8px;
        left: 8px;
        z-index: 2;
    }
</style>
