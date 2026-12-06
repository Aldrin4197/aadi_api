<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import '../../../css/home-landing.css';
import HomeCommunity from './HomeCommunity.vue';
import HomeDownload from './HomeDownload.vue';
import HomeMoments from './HomeMoments.vue';
import HomeSupport from './HomeSupport.vue';
import AadiHeroScene from './AadiHeroScene.vue';

defineProps({ content: { type: Object, default: () => ({}) } });
const page = usePage();
const hasProviderRole = computed(() => Object.values(page.props.auth?.providerRoles || {}).includes('approved'));
const landing = ref(null);
const sceneContainer = ref(null);
const sceneVisible = ref(false);
const activeScene = ref('spaces');
const scenes = {
    spaces: { label: 'Spaces', image: 'space-studio' },
    haul: { label: 'Vehicles', image: 'vehicle-van' },
    raketeer: { label: 'Rakets', image: 'raket-repair' },
};
let revealObserver;
let sceneObserver;
onMounted(() => {
    if ('IntersectionObserver' in window && sceneContainer.value) {
        sceneObserver = new IntersectionObserver(entries => {
            if (entries.some(entry => entry.isIntersecting)) {
                sceneVisible.value = true;
                sceneObserver.disconnect();
            }
        }, { rootMargin: '300px' });
        sceneObserver.observe(sceneContainer.value);
    } else {
        sceneVisible.value = true;
    }
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || !('IntersectionObserver' in window)) return;
    const revealDelays = new WeakMap();
    revealObserver = new IntersectionObserver(entries => {
        entries.forEach(entry => {
            if (!entry.isIntersecting) return;
            if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches && typeof entry.target.animate === 'function') {
                const decorative = revealDelays.has(entry.target);
                entry.target.animate(
                    [{ opacity: decorative ? 0.8 : 0.65, transform: decorative ? 'translateY(8px)' : 'translateY(12px)' }, { opacity: 1, transform: 'translateY(0)' }],
                    { duration: 450, delay: revealDelays.get(entry.target) || 0, fill: 'backwards', easing: 'cubic-bezier(0.23, 1, 0.32, 1)' },
                );
            }
            revealObserver.unobserve(entry.target);
        });
    }, { threshold: 0.1 });
    landing.value?.querySelectorAll('.landing-section-heading h2, .landing-provider-copy h2, .download-copy h2, .support-copy h2').forEach(element => revealObserver.observe(element));
    landing.value?.querySelectorAll('.landing-steps').forEach(group => {
        group.querySelectorAll('.landing-step-number').forEach((element, index) => {
            revealDelays.set(element, index * 50);
            revealObserver.observe(element);
        });
    });
    landing.value?.querySelectorAll('.moments-grid').forEach(group => {
        group.querySelectorAll('.moment figure').forEach((element, index) => {
            revealDelays.set(element, index * 50);
            revealObserver.observe(element);
        });
    });
    landing.value?.querySelectorAll('.download-art').forEach(element => {
        revealDelays.set(element, 0);
        revealObserver.observe(element);
    });
});
onBeforeUnmount(() => { revealObserver?.disconnect(); sceneObserver?.disconnect(); });
const steps = [
    { title: 'Search nearby', text: 'Choose a category and search a city, use your location, or pick a point on the map.' },
    { title: 'Compare your choices', text: 'Filter by type, price, and distance. Compare up to three listings and check their rate periods.' },
    { title: 'Connect with a provider', text: 'Preview details and reviews. Sign in to save a listing or send a request for the provider to respond to.' },
];
const questions = [
    { title: 'Can I browse without an account?', text: 'Yes. Search the map, filter listings, and compare prices freely. Open a preview without signing in. Log in or register for full listing details and saved favorites.' },
    { title: 'How do nearby results work?', text: 'Use your location or choose a center on the map, then set a search radius. Results are ordered by distance from that point. Distances are straight-line estimates.' },
    { title: 'Can I list more than one kind of offering?', text: 'Yes. One account can apply separately as a landlord, vehicle owner, and service provider. Each role needs approval before you can publish listings for it.' },
    { title: 'Can I book or pay through Aadi?', text: 'The current web app helps you discover and compare listings. Online booking and payments are not available yet.' },
];
</script>

<template>
    <div ref="landing" class="home-landing">
        <section id="how-it-works" class="landing-how" aria-labelledby="how-title" tabindex="-1">
            <div class="landing-section">
                <span id="aadi-features"></span>
                <div class="landing-how-layout">
                    <div class="landing-how-intro landing-section-heading">
                        <div>
                            <h2 id="how-title">How Aadi works.</h2>
                            <p>Discover spaces, vehicles, and local services in three simple steps.</p>
                            <a href="#explore-map" class="landing-text-link">Explore the map <span aria-hidden="true">↗</span></a>
                        </div>
                    </div>
                    <ol class="landing-steps">
                        <li v-for="(step, index) in steps" :key="step.title">
                            <span class="landing-step-number" aria-hidden="true">0{{ index + 1 }}</span>
                            <div><h3>{{ step.title }}</h3><p>{{ step.text }}</p></div>
                        </li>
                    </ol>
                </div>
            </div>
        </section>

        <HomeMoments />
        <HomeCommunity v-if="content.reviews?.length" :reviews="content.reviews" />
        <HomeDownload :downloads="content.downloads || {}" />

        <section id="for-providers" class="landing-section" aria-labelledby="provider-title" tabindex="-1">
            <div class="landing-provider">
                <div class="landing-provider-copy">
                    <p class="landing-kicker">SHARE WHAT YOU OFFER</p>
                    <h2 id="provider-title">Your next customer<br /><span>could be nearby.</span></h2>
                    <p>Put your rental space, vehicle, or service on the map. Apply for the provider role that fits your offering, then manage your approved listings, photos, and rates from one workspace.</p>
                    <Link :href="hasProviderRole ? '/my-listings' : '/become-provider'" class="button primary">{{ hasProviderRole ? 'Open provider workspace' : 'Become a provider' }} <span aria-hidden="true">↗</span></Link>
                    <p class="landing-provider-note">{{ page.props.auth?.user ? 'Each provider role is reviewed separately.' : 'Log in or register to start your application.' }}</p>
                </div>
                <div class="landing-provider-aside">
                    <div ref="sceneContainer" class="landing-provider-scene">
                        <p class="landing-scene-label">Preview your offering in 3D</p>
                        <div class="landing-scene-tabs" role="group" aria-label="Choose an offering type">
                            <button v-for="(scene, key) in scenes" :key="key" type="button" :aria-pressed="activeScene === key" @click="activeScene = key">{{ scene.label }}</button>
                        </div>
                        <AadiHeroScene v-if="sceneVisible" :category="activeScene" :fallback-src="`/images/illustrations/${scenes[activeScene].image}.svg`" :label="scenes[activeScene].label" />
                        <img v-else class="landing-scene-placeholder" :src="`/images/illustrations/${scenes[activeScene].image}.svg`" :alt="`${scenes[activeScene].label} illustration`" width="480" height="300" loading="lazy" />
                    </div>
                    <p>Built around your offering.</p>
                    <ul><li>One account, multiple provider roles</li><li>Photos, rates, and map locations</li><li>Update your listings as your plans change</li></ul>
                </div>
            </div>
        </section>

        <section id="aadi-questions" class="landing-section landing-faq" aria-labelledby="questions-title">
            <div class="landing-section-heading"><div><p class="landing-kicker">Before you get started</p><h2 id="questions-title">A few things to know.</h2></div></div>
            <div class="landing-questions"><details v-for="question in questions" :key="question.title"><summary>{{ question.title }}</summary><p>{{ question.text }}</p></details></div>
        </section>
        <HomeSupport />
    </div>
</template>
