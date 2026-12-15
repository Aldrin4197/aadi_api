import { onBeforeUnmount, ref } from 'vue';
import axios from 'axios';
import { IMAGE_UPLOAD_TYPES, isSupportedUpload } from '../Components/fileUpload.mjs';

export function useListingPhotoUpload(form, photoLimit, showUpgradeHint) {
    const uploading = ref(false);
    const uploadError = ref('');
    const photoQueue = ref([]);
    let photoSequence = 0;
    const uploadController = ref(null);
    let disposed = false;

    function removeQueuedPhoto(item) {
        if (item.preview) URL.revokeObjectURL(item.preview);
        photoQueue.value = photoQueue.value.filter(entry => entry.id !== item.id);
        uploadError.value = '';
    }

    function choosePhotos(event) {
        uploadError.value = '';
        const files = Array.from(event.target.files || []);
        event.target.value = '';
        if (files.length + form.photos.length + photoQueue.value.length > photoLimit) {
            uploadError.value = `You can add up to ${photoLimit} photos.${showUpgradeHint() ? ' Aadi Plus members can add more.' : ''}`;
            return;
        }
        for (const file of files) {
            const valid = isSupportedUpload(file, IMAGE_UPLOAD_TYPES);
            photoQueue.value.push({ id: ++photoSequence, file, preview: valid ? URL.createObjectURL(file) : '', status: valid ? 'queued' : 'invalid', progress: 0, error: valid ? '' : 'Choose a JPG, PNG, or WebP image up to 5 MB.' });
        }
        processPhotos();
    }

    async function processPhotos() {
        if (uploading.value) return;
        uploading.value = true;
        try {
            let item;
            while (!disposed && (item = photoQueue.value.find(entry => entry.status === 'queued'))) {
                item.status = 'uploading';
                item.error = '';
                item.progress = 0;
                uploadController.value = new AbortController();
                const data = new FormData();
                data.append('photo', item.file);
                try {
                    const response = await axios.post('/listing-photos', data, {
                        signal: uploadController.value.signal,
                        onUploadProgress: event => { if (event.total) item.progress = Math.round(event.loaded / event.total * 100); },
                    });
                    if (!disposed) {
                        form.photos.push(response.data.url);
                        removeQueuedPhoto(item);
                    }
                } catch (error) {
                    if (!disposed) {
                        item.status = 'failed';
                        item.error = axios.isCancel(error) ? 'Upload cancelled. Retry or remove this photo.' : (error.response?.data?.message || 'Upload failed. Please try again.');
                    }
                } finally {
                    uploadController.value = null;
                }
            }
        } finally {
            uploading.value = false;
        }
    }

    function retryPhoto(item) {
        item.status = 'queued';
        processPhotos();
    }

    function cancelUpload() {
        uploadController.value?.abort();
    }

    onBeforeUnmount(() => {
        disposed = true;
        cancelUpload();
        photoQueue.value.forEach(item => { if (item.preview) URL.revokeObjectURL(item.preview); });
    });

    return { uploading, uploadError, photoQueue, uploadController, choosePhotos, removeQueuedPhoto, retryPhoto };
}
