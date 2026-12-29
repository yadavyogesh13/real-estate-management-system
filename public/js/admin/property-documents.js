
document.addEventListener('DOMContentLoaded', function () {

    const modalElement = document.getElementById('propertyDocumentModal');

    if (!modalElement) return;

    const modal = new bootstrap.Modal(modalElement);

    const fileInput = document.getElementById('propertyDocumentsInput');
    const documentType = document.getElementById('propertyDocumentType');
    const tableBody = document.getElementById('propertyDocumentTableBody');
    const uploadButton = document.getElementById('uploadPropertyDocumentsBtn');
    const errorBox = document.getElementById('documentUploadError');

    let currentPropertyId = null;

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, char => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        })[char]);
    }

    function showError(message) {
        errorBox.textContent = message || '';
    }

    function showToast(message, type = 'success') {
        if (typeof window.showToast === 'function') {
            window.showToast(message, type);
        } else {
            alert(message);
        }
    }

    async function loadDocuments() {

        if (!currentPropertyId) return;

        tableBody.innerHTML = `
            <tr>
                <td colspan="5" class="text-center">
                    <div class="spinner-border spinner-border-sm"></div>
                    Loading...
                </td>
            </tr>
        `;

        try {
            const response = await AdminAPI.get(
                `/admin/properties/${currentPropertyId}/documents`
            );

            if (!response.success) {
                throw new Error(response.message || 'Unable to load documents.');
            }

            renderDocuments(response.data || []);

        } catch (error) {
            tableBody.innerHTML = `
                <tr>
                    <td colspan="5" class="text-center text-danger">
                        ${escapeHtml(error.message)}
                    </td>
                </tr>
            `;
        }
    }

    function renderDocuments(documents) {

        document.getElementById('documentCount').textContent =
            `${documents.length} Documents`;

        if (!documents.length) {
            tableBody.innerHTML = `
                <tr>
                    <td colspan="5" class="text-center text-muted py-4">
                        No documents uploaded yet.
                    </td>
                </tr>
            `;
            return;
        }

        tableBody.innerHTML = documents.map(document => `
            <tr>
                <td>
                    <i class="bi bi-file-earmark-text text-primary me-2"></i>
                    ${escapeHtml(document.document_name)}
                </td>

                <td>
                    <span class="badge bg-info">
                        ${escapeHtml(document.document_type)}
                    </span>
                </td>

                <td>${escapeHtml(document.uploaded_by || 'N/A')}</td>

                <td>${escapeHtml(document.created_at || 'N/A')}</td>

                <td>
                    <button type="button"
                            class="btn btn-sm btn-outline-success download-property-document"
                            data-url="${escapeHtml(document.download_url)}"
                            title="Download">
                        <i class="bi bi-download"></i>
                    </button>

                    <button type="button"
                            class="btn btn-sm btn-outline-danger delete-property-document"
                            data-id="${document.id}"
                            title="Delete">
                        <i class="bi bi-trash"></i>
                    </button>
                </td>
            </tr>
        `).join('');
    }

    // Open document manager
    document.addEventListener('click', function (event) {

        const button = event.target.closest('.manage-property-documents');

        if (!button) return;

        currentPropertyId = button.dataset.id;

        document.getElementById('documentPropertyTitle').textContent =
            button.dataset.title || '';

        fileInput.value = '';
        documentType.value = '';
        document.getElementById('selectedDocumentNames').textContent = '';

        showError('');

        modal.show();
        loadDocuments();
    });

    // Show selected filenames
    fileInput.addEventListener('change', function () {

        const files = Array.from(this.files || []);
        const names = document.getElementById('selectedDocumentNames');

        names.innerHTML = '';

        if (files.length > 10) {
            showError('Maximum 10 documents are allowed.');
            this.value = '';
            return;
        }

        const allowedExtensions = ['pdf', 'doc', 'docx'];

        for (const file of files) {

            const extension = file.name.split('.').pop().toLowerCase();

            if (!allowedExtensions.includes(extension)) {
                showError('Only PDF, DOC and DOCX files are allowed.');
                this.value = '';
                names.textContent = '';
                return;
            }

            if (file.size > 10 * 1024 * 1024) {
                showError(`${file.name} exceeds the 10 MB limit.`);
                this.value = '';
                names.textContent = '';
                return;
            }
        }

        showError('');

        names.textContent = files.length
            ? files.map(file => file.name).join(', ')
            : 'No documents selected.';
    });

    // Upload documents
    uploadButton.addEventListener('click', async function () {

        const files = Array.from(fileInput.files || []);

        if (!files.length) {
            showError('Please select at least one document.');
            return;
        }

        if (!documentType.value) {
            showError('Please select a document type.');
            return;
        }

        const formData = new FormData();

        files.forEach(file => {
            formData.append('documents[]', file);
        });

        formData.append('document_type', documentType.value);

        uploadButton.disabled = true;
        uploadButton.textContent = 'Uploading...';

        showError('');

        try {
            const response = await AdminAPI.post(
                `/admin/properties/${currentPropertyId}/documents`,
                formData
            );

            if (!response.success) {
                throw new Error(response.message || 'Upload failed.');
            }

            fileInput.value = '';
            document.getElementById('selectedDocumentNames').textContent = '';

            showToast('Documents uploaded successfully.');

            await loadDocuments();

        } catch (error) {
            showError(error.message);
        } finally {
            uploadButton.disabled = false;
            uploadButton.innerHTML =
                '<i class="bi bi-cloud-upload"></i> Upload Documents';
        }
    });

    // Download and delete actions
    tableBody.addEventListener('click', async function (event) {

        const downloadButton = event.target.closest('.download-property-document');
        const deleteButton = event.target.closest('.delete-property-document');

        if (downloadButton) {

            const url = downloadButton.dataset.url;

            try {
                const response = await fetch(url, {
                    method: 'GET',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': '*/*',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                if (!response.ok) {
                    throw new Error('Unable to download document.');
                }

                const blob = await response.blob();
                const objectUrl = URL.createObjectURL(blob);

                const link = document.createElement('a');
                link.href = objectUrl;
                link.download = 'property-document';
                document.body.appendChild(link);
                link.click();
                link.remove();

                URL.revokeObjectURL(objectUrl);

            } catch (error) {
                showError(error.message);
            }
        }

        if (deleteButton) {

            const documentId = deleteButton.dataset.id;

            if (!confirm('Are you sure you want to delete this document?')) {
                return;
            }

            try {
                const response = await AdminAPI.delete(
                    `/admin/properties/${currentPropertyId}/documents/${documentId}`
                );

                if (!response.success) {
                    throw new Error(response.message || 'Delete failed.');
                }

                showToast('Document deleted successfully.');

                await loadDocuments();

            } catch (error) {
                showError(error.message);
            }
        }
    });

    modalElement.addEventListener('hidden.bs.modal', function () {
        currentPropertyId = null;
        fileInput.value = '';
        documentType.value = '';
        document.getElementById('selectedDocumentNames').textContent = '';
        showError('');
    });

});
