import { test } from 'node:test';
import assert from 'node:assert/strict';
import { File } from 'node:buffer';
import axios from 'axios';
import { createRenderer } from 'vue';
import { useListingPhotoUpload } from '../../resources/js/composables/useListingPhotoUpload.js';

function mountUpload(form, limit = 2) {
    let upload;
    const renderer = createRenderer({
        createComment: () => ({}),
        insert: () => {},
        remove: () => {},
        parentNode: () => null,
        nextSibling: () => null,
    });
    const app = renderer.createApp({
        setup() {
            upload = useListingPhotoUpload(form, limit, () => true);
            return () => null;
        },
    });
    app.mount({});
    return { upload, unmount: () => app.unmount() };
}

const settle = () => new Promise(resolve => setImmediate(resolve));
const selection = files => ({ target: { files, value: 'selected' } });

test('listing photo uploads enforce limits, report failures and allow retries', async () => {
    const originalPost = axios.post;
    const form = { photos: [] };
    const { upload, unmount } = mountUpload(form, 1);
    let attempts = 0;
    axios.post = async () => {
        attempts++;
        if (attempts === 1) throw new Error('network error');
        return { data: { url: '/photo.jpg' } };
    };
    try {
        const file = new File(['image'], 'photo.jpg', { type: 'image/jpeg' });
        const tooMany = selection([file, file]);
        upload.choosePhotos(tooMany);
        assert.equal(tooMany.target.value, '');
        assert.match(upload.uploadError.value, /up to 1 photos/);
        assert.equal(attempts, 0);

        upload.choosePhotos(selection([file]));
        await settle();
        assert.equal(upload.photoQueue.value[0].status, 'failed');
        assert.equal(upload.photoQueue.value[0].error, 'Upload failed. Please try again.');
        upload.retryPhoto(upload.photoQueue.value[0]);
        await settle();
        assert.deepEqual(form.photos, ['/photo.jpg']);
        assert.equal(upload.photoQueue.value.length, 0);
    } finally {
        unmount();
        axios.post = originalPost;
    }
});

test('unmounting aborts an in-flight upload without adding its result', async () => {
    const originalPost = axios.post;
    const form = { photos: [] };
    const { upload, unmount } = mountUpload(form);
    let signal;
    let resolveUpload;
    axios.post = (url, data, options) => {
        signal = options.signal;
        return new Promise(resolve => { resolveUpload = resolve; });
    };
    try {
        upload.choosePhotos(selection([new File(['image'], 'photo.jpg', { type: 'image/jpeg' })]));
        unmount();
        assert.equal(signal.aborted, true);
        resolveUpload({ data: { url: '/photo.jpg' } });
        await settle();
        assert.deepEqual(form.photos, []);
    } finally {
        axios.post = originalPost;
    }
});

test('cancelling an upload leaves it available for retry or removal', async () => {
    const originalPost = axios.post;
    const form = { photos: [] };
    const { upload, unmount } = mountUpload(form);
    axios.post = (url, data, options) => new Promise((resolve, reject) => {
        options.signal.addEventListener('abort', () => reject(new axios.CanceledError()));
    });
    try {
        upload.choosePhotos(selection([new File(['image'], 'photo.jpg', { type: 'image/jpeg' })]));
        upload.uploadController.value.abort();
        await settle();
        assert.equal(upload.photoQueue.value[0].status, 'failed');
        assert.equal(upload.photoQueue.value[0].error, 'Upload cancelled. Retry or remove this photo.');
        upload.removeQueuedPhoto(upload.photoQueue.value[0]);
        assert.equal(upload.photoQueue.value.length, 0);
        assert.deepEqual(form.photos, []);
    } finally {
        unmount();
        axios.post = originalPost;
    }
});
