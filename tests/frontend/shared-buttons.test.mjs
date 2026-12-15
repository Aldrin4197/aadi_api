import assert from 'node:assert/strict';
import test from 'node:test';
import { createSSRApp, h } from 'vue';
import { renderToString } from '@vue/server-renderer';
import { createServer } from 'vite';

test('button wrappers preserve native types, attributes and content', async () => {
    const server = await createServer({
        configFile: 'vite.config.js',
        server: { middlewareMode: true },
        appType: 'custom',
        logLevel: 'silent',
    });
    try {
        for (const name of ['PrimaryButton', 'SecondaryButton', 'DangerButton']) {
            const { default: Button } = await server.ssrLoadModule(`/resources/js/Components/${name}.vue`);
            const render = props => renderToString(createSSRApp({ render: () => h(Button, props, () => 'Continue') }));
            const defaults = await render({ id: 'action', disabled: true, 'aria-label': 'Continue action' });
            assert.match(defaults, /^<button\b/);
            assert.match(defaults, /id="action"/);
            assert.match(defaults, /disabled/);
            assert.match(defaults, /aria-label="Continue action"/);
            assert.match(defaults.replace(/<!--.*?-->/g, ''), />Continue<\/button>$/);
            if (name === 'SecondaryButton') assert.match(defaults, /type="button"/);
            else assert.doesNotMatch(defaults, /type="/);

            const submit = await render({ type: 'submit' });
            assert.match(submit, /type="submit"/);
        }
    } finally {
        await server.close();
    }
});
