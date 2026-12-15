<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

const page = usePage();
const signedIn = computed(() => Boolean(page.props.auth?.user));
const isHome = computed(() => page.url.split(/[?#]/)[0] === '/');
const hasReviews = computed(() => Boolean(page.props.landing?.reviews?.length));
const year = new Date().getFullYear();
const homeSection = id => isHome.value ? `#${id}` : `/#${id}`;
</script>

<template>
    <footer class="site-footer">
        <div class="footer-inner">
            <div class="footer-main">
                <div class="footer-brand">
                    <Link :href="signedIn ? '/explore' : '/'" :aria-label="signedIn ? 'Aadi map' : 'Aadi home'" class="footer-logo">
                        <img src="/images/logos/Aadi_Color.png" alt="Aadi" width="104" height="104" loading="lazy" decoding="async" />
                    </Link>
                    <p class="footer-tagline">Good things. Nearby.</p>
                    <p class="footer-description">Discover spaces, vehicles, and local services in your community.</p>
                </div>

                <nav class="footer-links" aria-label="Footer navigation">
                    <div class="footer-group">
                        <h2>Explore</h2>
                        <a v-if="!signedIn" :href="homeSection('explore-map')">Explore the map</a>
                        <Link v-else href="/explore">Explore the map</Link>
                        <template v-if="!signedIn">
                            <a :href="homeSection('how-it-works')">How it works</a>
                            <a v-if="isHome && hasReviews" href="#community-reviews">Reviews</a>
                            <a :href="homeSection('download-aadi')">Get the app</a>
                        </template>
                    </div>
                    <div class="footer-group">
                        <h2>For you</h2>
                        <Link href="/become-provider">Become a provider</Link>
                        <Link v-if="signedIn" href="/profile">Your account</Link>
                        <Link v-else href="/register">Create an account</Link>
                        <a v-if="!signedIn" :href="homeSection('support')">Support</a>
                        <a href="mailto:info@aadirentals.com">Contact us</a>
                    </div>
                    <div class="footer-group">
                        <h2>Legal</h2>
                        <Link href="/privacy-policy">Privacy Policy</Link>
                        <Link href="/terms-of-service">Terms of Service</Link>
                        <Link href="/data-deletion">Data Deletion</Link>
                    </div>
                </nav>
            </div>
            <div class="footer-bottom">
                <p>&copy; {{ year }} Aadi. All rights reserved.</p>
                <a href="mailto:info@aadirentals.com">info@aadirentals.com</a>
            </div>
        </div>
    </footer>
</template>

<style scoped>
.site-footer { background:#f2f9f8; border-top:1px solid #dce6e2; color:#193e3b; }
.footer-inner { max-width:1200px; margin:0 auto; padding:56px 24px 24px; }
.footer-main { display:grid; grid-template-columns:minmax(220px, 1fr) minmax(0, 1.6fr); gap:48px; }
.footer-logo { display:inline-flex; align-items:center; }
.footer-logo img { width:104px; height:104px; object-fit:contain; }
.footer-tagline { margin:12px 0 0; font-size:var(--aadi-type-body); font-weight:700; }
.footer-description { max-width:270px; margin:8px 0 0; color:#526a64; font-size:var(--aadi-type-body); }
.footer-links { display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:28px; }
.footer-group { display:flex; flex-direction:column; align-items:flex-start; gap:4px; }
.footer-group h2 { margin:0 0 12px; color:#193e3b; font-size:var(--aadi-type-body); font-weight:700; letter-spacing:0; }
.footer-group a, .footer-bottom a { color:#405d57; font-size:var(--aadi-type-body); font-weight:600; }
.footer-group a { display:inline-flex; align-items:center; min-height:44px; }
.footer-bottom { display:flex; justify-content:space-between; align-items:center; gap:16px; margin-top:48px; padding-top:20px; border-top:1px solid #d5e5e0; }
.footer-bottom p { margin:0; color:#526a64; font-size:var(--aadi-type-caption); }
.footer-bottom a { overflow-wrap:anywhere; font-size:var(--aadi-type-caption); }
@media (hover:hover) and (pointer:fine) { .site-footer a:hover { color:#126c63; text-decoration:underline; text-underline-offset:4px; } }
@media (max-width:760px) {
    .footer-inner { padding:40px 20px 24px; }
    .footer-main { grid-template-columns:1fr; gap:32px; }
    .footer-links { grid-template-columns:repeat(2, minmax(0, 1fr)); gap:28px 20px; }
    .footer-bottom { align-items:flex-start; flex-direction:column; margin-top:32px; gap:8px; }
}
</style>
