import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFile, readdir } from 'node:fs/promises';
import { join } from 'node:path';
import postcss from 'postcss';
import { parse } from '@vue/compiler-sfc';

async function sourceFiles(dir) {
    const entries = await readdir(dir, { withFileTypes: true });
    const nested = await Promise.all(entries.map(entry => {
        const path = join(dir, entry.name);
        return entry.isDirectory() ? sourceFiles(path) : /\.(css|vue)$/.test(path) ? [path] : [];
    }));
    return nested.flat();
}

test('app typography uses the shared modular scale except marketing headlines and artwork', async () => {
    const app = await readFile('resources/css/app.css', 'utf8');
    for (const [role, size] of [['caption', '0.8125rem'], ['body', '1rem'], ['subheading', '1.1875rem'], ['heading', '1.4375rem'], ['section', '1.75rem'], ['title', '2.0625rem'], ['display', '2.5rem'], ['display-large', '3rem']]) {
        assert.ok(app.includes(`--aadi-type-${role}: ${size};`), `${role} must use ${size}`);
    }

    for (const file of [...await sourceFiles('resources/css'), ...await sourceFiles('resources/js')]) {
        const source = await readFile(file, 'utf8');
        const styles = file.endsWith('.vue') ? parse(source, { filename: file }).descriptor.styles.map(style => style.content) : [source];
        for (const style of styles) {
            postcss.parse(style, { from: file }).walkDecls(decl => {
                if (/^--(?:ap|ar|as|ab)-(?:font|title)$/.test(decl.prop)) {
                    assert.match(decl.value, /^var\(--aadi-type-(?:caption|body|subheading|heading|section|title|display|display-large)\)$/, `${file}: ${decl.prop}`);
                }
                if (decl.prop === 'font') {
                    assert.doesNotMatch(decl.value, /\d(?:px|rem)(?:\/|\s)/, `${file}: font shorthand`);
                }
                if (decl.prop !== 'font-size') return;
                const marketingException = file.endsWith('home-landing.css') &&
                    ['.home-landing h2', '.marketplace .aadi-hero h1', '.review-quote-mark'].includes(decl.parent.selector);
                if (!marketingException) {
                    assert.match(decl.value, /^(?:inherit|var\(--(?:aadi|ds|ap|ar|as|ab)-)/, `${file}: ${decl.parent.selector}`);
                }
            });
        }
    }
});
