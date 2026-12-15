export const MAX_UPLOAD_BYTES = 5 * 1024 * 1024;
export const IMAGE_UPLOAD_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
export const DOCUMENT_UPLOAD_TYPES = [...IMAGE_UPLOAD_TYPES, 'application/pdf'];

export function isSupportedUpload(file, types) {
    return types.includes(file.type) && file.size <= MAX_UPLOAD_BYTES;
}

export function formatUploadSize(file) {
    return `${(file.size / 1048576).toFixed(2)} MB`;
}
