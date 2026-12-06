import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { resolveHeroCategory } from '../../resources/js/Components/Marketplace/aadiHeroScene.js';

test('hero categories map to the supplied scene poses', () => {
    assert.equal(resolveHeroCategory('spaces'), 'spaces');
    assert.equal(resolveHeroCategory('haul'), 'vehicles');
    assert.equal(resolveHeroCategory('raketeer'), 'rakets');
});

test('hero shows the illustrative image and preserves search', async () => {
    const hero = await readFile(new URL('../../resources/js/Components/Marketplace/HomeHero.vue', import.meta.url), 'utf8');
    const image = await readFile(new URL('../../public/images/landing/aadi-hero.jpg', import.meta.url));
    assert.ok(image.length > 0);
    assert.match(hero, /src="\/images\/landing\/aadi-hero\.jpg"/);
    assert.doesNotMatch(hero, /Illustrative image\. Explore live listings below\./);
    assert.doesNotMatch(hero, /Browse freely\. Requests require an account/);
    assert.match(hero, /:aria-pressed="active === key"/);
    assert.match(hero, /emit\('search'/);
    assert.match(hero, /emit\('locate'/);
});

test('the 3D scene retains its fallback and cleanup', async () => {
    const landing = await readFile(new URL('../../resources/js/Components/Marketplace/HomeLanding.vue', import.meta.url), 'utf8');
    const footer = await readFile(new URL('../../resources/js/Components/Marketplace/SiteFooter.vue', import.meta.url), 'utf8');
    const scene = await readFile(new URL('../../resources/js/Components/Marketplace/AadiHeroScene.vue', import.meta.url), 'utf8');
    const engine = await readFile(new URL('../../resources/js/Components/Marketplace/aadiHeroScene.js', import.meta.url), 'utf8');
    const howItWorks = landing.match(/<section id="how-it-works"[\s\S]*?<\/section>/)?.[0] ?? '';
    const providerSection = landing.match(/<section id="for-providers"[\s\S]*?<\/section>/)?.[0] ?? '';
    assert.match(scene, /await import\('\.\/aadiHeroScene\.js'\)/);
    assert.match(landing, /<AadiHeroScene v-if="sceneVisible" :category="activeScene"/);
    assert.doesNotMatch(howItWorks, /AadiHeroScene|landing-scene/);
    assert.match(providerSection, /<AadiHeroScene v-if="sceneVisible" :category="activeScene"/);
    assert.match(providerSection, /Preview your offering in 3D/);
    assert.doesNotMatch(landing, /id="discover-aadi"|<HomeFeatured/);
    assert.doesNotMatch(footer, /featured-listings/);
    assert.match(landing, /:aria-pressed="activeScene === key"/);
    assert.match(landing, /sceneObserver\?\.disconnect\(\)/);
    assert.match(scene, /v-if="!ready"/);
    assert.match(scene, /onBeforeUnmount\(\(\) => \{ disposed = true; controller\?\.dispose\(\)/);
    assert.match(engine, /visibilitychange.*syncRendering/);
    assert.match(engine, /prefers-reduced-motion: reduce/);
    assert.match(engine, /animateActivity\(dt,!ambientPaused&&!reduceMotion\.matches&&!orbit\.dragging,currentCategory\)/);
    assert.match(engine, /Paint roller/);
    assert.match(engine, /Computer monitor/);
    assert.match(engine, /Television frame/);
});
