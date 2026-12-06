import assert from 'node:assert/strict';
import test from 'node:test';
import { createSSRApp } from 'vue';
import { renderToString } from '@vue/server-renderer';
import { createServer } from 'vite';

test('Feed galleries render photos in order and the viewer starts at the selected image', async () => {
    const server = await createServer({
        configFile: 'vite.config.js',
        server: { middlewareMode: true },
        appType: 'custom',
        logLevel: 'silent',
    });

    try {
        const { default: FeedPhotoGallery } = await server.ssrLoadModule('/resources/js/Components/Marketplace/FeedPhotoGallery.vue');
        const { default: ListingGallery } = await server.ssrLoadModule('/resources/js/Components/Marketplace/ListingGallery.vue');
        const photos = ['/photo-1.jpg', '/photo-2.jpg', '/photo-3.jpg', '/photo-4.jpg'];
        for (let count = 1; count <= 4; count++) {
            const html = await renderToString(createSSRApp(FeedPhotoGallery, { photos: photos.slice(0, count), title: 'Request' }));
            assert.match(html, new RegExp(`photo-count-${count}`));
            const sources = [...html.matchAll(/src="(\/photo-\d\.jpg)"/g)].map(match => match[1]);
            assert.deepEqual(sources, photos.slice(0, count));
            assert.equal((html.match(/aria-haspopup="dialog"/g) || []).length, count);
        }
        const viewer = await renderToString(createSSRApp(ListingGallery, { photos, title: 'Request', featured: false, initialIndex: 2 }));
        assert.match(viewer, /src="\/photo-3\.jpg" alt="Request, photo 3"/);
        assert.match(viewer, /3 \/ 4/);
        assert.match(viewer, /aria-label="Show photo 3" aria-pressed="true"/);
    } finally {
        await server.close();
    }
});

test('post options show owner actions only for the owner and retain links for visitors', async () => {
    const server = await createServer({
        configFile: 'vite.config.js',
        server: { middlewareMode: true },
        appType: 'custom',
        logLevel: 'silent',
    });
    try {
        const { default: FeedPostMenu } = await server.ssrLoadModule('/resources/js/Components/Marketplace/FeedPostMenu.vue');
        const post = { id: 'post-id', title: 'Need a van', mine: true, status: 'open' };
        const owner = await renderToString(createSSRApp(FeedPostMenu, { post }));
        assert.match(owner, /More options for Need a van/);
        assert.match(owner, /Copy link/);
        assert.match(owner, /\/wanted\?similar=post-id/);
        assert.match(owner, /Close post/);
        assert.match(owner, /Delete post/);
        const visitor = await renderToString(createSSRApp(FeedPostMenu, { post: { ...post, mine: false } }));
        assert.doesNotMatch(visitor, /Close post|Delete post/);
        const removed = await renderToString(createSSRApp(FeedPostMenu, { post: { ...post, status: 'removed' } }));
        assert.doesNotMatch(removed, /Close post|Reopen post/);
        assert.match(removed, /Delete post/);
    } finally {
        await server.close();
    }
});
