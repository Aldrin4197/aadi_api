import assert from 'node:assert/strict';
import test from 'node:test';
import { createRenderer, onMounted } from 'vue';
import { useMountedDialog } from '../../resources/js/composables/useMountedDialog.js';

function mountDialog(restoreFocus) {
    const calls = [];
    const previousDocument = globalThis.document;
    globalThis.document = {
        activeElement: { focus: () => calls.push('focus') },
        body: { style: { overflow: 'auto' } },
    };
    const renderer = createRenderer({
        createComment: () => ({}), insert: () => {}, remove: () => {},
        parentNode: () => null, nextSibling: () => null,
    });
    const app = renderer.createApp({
        setup() {
            const dialog = useMountedDialog({ restoreFocus });
            dialog.value = {
                showModal: () => calls.push(`open:${document.body.style.overflow}`),
                close: () => calls.push('close'),
            };
            onMounted(() => calls.push('ready'));
            return () => null;
        },
    });
    app.mount({});
    return {
        calls,
        unmount() {
            app.unmount();
            const overflow = document.body.style.overflow;
            globalThis.document = previousDocument;
            return overflow;
        },
    };
}

test('mounted dialog opens before dependent work and restores scroll and focus', () => {
    const dialog = mountDialog(true);
    assert.deepEqual(dialog.calls, ['open:hidden', 'ready']);
    assert.equal(dialog.unmount(), 'auto');
    assert.deepEqual(dialog.calls, ['open:hidden', 'ready', 'close', 'focus']);
});

test('mounted dialog can leave focus restoration to the browser', () => {
    const dialog = mountDialog(false);
    assert.equal(dialog.unmount(), 'auto');
    assert.deepEqual(dialog.calls, ['open:hidden', 'ready', 'close']);
});
