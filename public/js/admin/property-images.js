
document.addEventListener('DOMContentLoaded', function () {

    const modalElement = document.getElementById('propertyImageModal');

    if (!modalElement) return;

    const galleryModal = new bootstrap.Modal(modalElement);

    const gallery = document.getElementById('propertyImageGallery');
    const propertyImagesInput = document.getElementById('propertyImagesInput');
    const previewContainer = document.getElementById('imagePreviewContainer');
    const uploadButton = document.getElementById('uploadPropertyImagesBtn');
    const uploadError = document.getElementById('imageUploadError');

    let currentPropertyId = null;
    let selectedFiles = [];

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, function (char) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            }[char];
        });
    }

    function showError(message) {
        uploadError.textContent = message || '';
    }

    function showToast(message, type = 'success') {
        if (typeof window.showToast === 'function') {
            window.showToast(message, type);
            return;
        }

        alert(message);
    }

    async function loadGallery() {
        if (!currentPropertyId) return;

        gallery.innerHTML = `
            <div class="col-12 text-center py-4">
                <div class="spinner-border text-primary"></div>
            </div>
        `;

        try {
            const response = await AdminAPI.get(
                `/admin/properties/${currentPropertyId}/images`
            );

            if (!response.success) {
                throw new Error(response.message || 'Unable to load images.');
            }

            renderGallery(response.data || []);

        } catch (error) {
            gallery.innerHTML = `
                <div class="col-12 text-danger text-center">
                    ${escapeHtml(error.message)}
                </div>
            `;
        }
    }

    function renderGallery(images) {
        document.getElementById('galleryImageCount').textContent =
            `${images.length} Images`;

        if (!images.length) {
            gallery.innerHTML = `
                <div class="col-12 text-center text-muted py-5">
                    <i class="bi bi-images fs-1"></i>
                    <p class="mt-2">No images uploaded yet.</p>
                </div>
            `;
            return;
        }

        gallery.innerHTML = images.map(image => `
            <div class="col-md-4 col-lg-3">
                <div class="property-gallery-card">

                    ${image.is_primary ? `
                        <span class="badge bg-success primary-image-badge">
                            Primary Image
                        </span>
                    ` : ''}

                    <img src="${escapeHtml(image.image_url)}"
                         class="property-gallery-image"
                         alt="${escapeHtml(image.image_alt)}">

                    <div class="property-gallery-actions">
                        ${!image.is_primary ? `
                            <button type="button"
                                    class="btn btn-sm btn-outline-primary set-primary-image"
                                    data-id="${image.id}">
                                <i class="bi bi-star"></i> Set Primary
                            </button>
                        ` : ''}

                        <button type="button"
                                class="btn btn-sm btn-outline-danger delete-property-image"
                                data-id="${image.id}">
                            <i class="bi bi-trash"></i> Delete
                        </button>
                    </div>
                </div>
            </div>
        `).join('');
    }

    // Open gallery
    document.addEventListener('click', function (event) {
        const button = event.target.closest('.manage-property-images');

        if (!button) return;

        currentPropertyId = button.dataset.id;

        document.getElementById('galleryPropertyTitle').textContent =
            button.dataset.title || '';

        propertyImagesInput.value = '';
        selectedFiles = [];
        previewContainer.innerHTML = '';
        showError('');

        galleryModal.show();
        loadGallery();
    });

    // Select and preview images
    propertyImagesInput.addEventListener('change', function () {
        selectedFiles = Array.from(this.files || []);
        previewContainer.innerHTML = '';
        showError('');

        if (selectedFiles.length > 10) {
            showError('You can upload a maximum of 10 images at a time.');
            selectedFiles = [];
            this.value = '';
            return;
        }

        selectedFiles.forEach(file => {
            if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
                showError('Only JPG, PNG and WEBP images are allowed.');
                selectedFiles = [];
                this.value = '';
                previewContainer.innerHTML = '';
                return;
            }

            if (file.size > 5 * 1024 * 1024) {
                showError(`${file.name} exceeds the 5 MB limit.`);
                selectedFiles = [];
                this.value = '';
                previewContainer.innerHTML = '';
                return;
            }

            const reader = new FileReader();

            reader.onload = function (e) {
                const col = document.createElement('div');
                col.className = 'col-md-3';

                const image = document.createElement('img');
                image.src = e.target.result;
                image.className = 'image-preview';
                image.alt = file.name;

                col.appendChild(image);
                previewContainer.appendChild(col);
            };

            reader.readAsDataURL(file);
        });
    });

    // Upload images
    uploadButton.addEventListener('click', async function () {
        if (!currentPropertyId) return;

        if (!selectedFiles.length) {
            showError('Please select at least one image.');
            return;
        }

        const formData = new FormData();

        selectedFiles.forEach(file => {
            formData.append('images[]', file);
        });

        formData.append(
            'image_alt',
            document.getElementById('propertyImageAlt').value
        );

        uploadButton.disabled = true;
        uploadButton.innerHTML = `
            <span class="spinner-border spinner-border-sm"></span>
            Uploading...
        `;

        showError('');

        try {
            const response = await AdminAPI.post(
                `/admin/properties/${currentPropertyId}/images`,
                formData
            );

            if (!response.success) {
                throw new Error(response.message || 'Upload failed.');
            }

            selectedFiles = [];
            propertyImagesInput.value = '';
            previewContainer.innerHTML = '';

            showToast('Images uploaded successfully.');
            await loadGallery();

        } catch (error) {
            showError(error.message);
        } finally {
            uploadButton.disabled = false;
            uploadButton.innerHTML = `
                <i class="bi bi-cloud-upload"></i>
                Upload Images
            `;
        }
    });

    // Set primary image or delete image
    gallery.addEventListener('click', async function (event) {
        const primaryButton = event.target.closest('.set-primary-image');
        const deleteButton = event.target.closest('.delete-property-image');

        if (primaryButton) {
            const imageId = primaryButton.dataset.id;

            try {
                const response = await AdminAPI.patch(
                    `/admin/properties/${currentPropertyId}/images/${imageId}/primary`,
                    {}
                );

                if (!response.success) {
                    throw new Error(response.message || 'Unable to update primary image.');
                }

                showToast('Primary image updated.');
                await loadGallery();

            } catch (error) {
                showError(error.message);
            }
        }

        if (deleteButton) {
            const imageId = deleteButton.dataset.id;

            if (!confirm('Are you sure you want to delete this image?')) {
                return;
            }

            try {
                const response = await AdminAPI.delete(
                    `/admin/properties/${currentPropertyId}/images/${imageId}`
                );

                if (!response.success) {
                    throw new Error(response.message || 'Unable to delete image.');
                }

                showToast('Image deleted successfully.');
                await loadGallery();

            } catch (error) {
                showError(error.message);
            }
        }
    });

    // Clean up temporary preview URLs and state when modal closes
    modalElement.addEventListener('hidden.bs.modal', function () {
        selectedFiles = [];
        currentPropertyId = null;
        propertyImagesInput.value = '';
        previewContainer.innerHTML = '';
        showError('');
    });

});
