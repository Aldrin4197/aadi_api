import { test } from 'node:test';
import assert from 'node:assert/strict';
import { DOCUMENT_UPLOAD_TYPES, IMAGE_UPLOAD_TYPES, MAX_UPLOAD_BYTES, formatUploadSize, isSupportedUpload } from '../../resources/js/Components/fileUpload.mjs';

test('upload checks enforce the shared file type and five-megabyte limit', () => {
    assert.equal(isSupportedUpload({ type: 'image/png', size: MAX_UPLOAD_BYTES }, IMAGE_UPLOAD_TYPES), true);
    assert.equal(isSupportedUpload({ type: 'image/png', size: MAX_UPLOAD_BYTES + 1 }, IMAGE_UPLOAD_TYPES), false);
    assert.equal(isSupportedUpload({ type: 'application/pdf', size: 100 }, IMAGE_UPLOAD_TYPES), false);
    assert.equal(isSupportedUpload({ type: 'application/pdf', size: 100 }, DOCUMENT_UPLOAD_TYPES), true);
    assert.equal(isSupportedUpload({ type: '', size: 100 }, DOCUMENT_UPLOAD_TYPES), false);
    assert.equal(formatUploadSize({ size: MAX_UPLOAD_BYTES }), '5.00 MB');
});
