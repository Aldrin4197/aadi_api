<script setup>
import StatePanel from '@/Components/State/StatePanel.vue';
import FormSummary from '@/Components/State/FormSummary.vue';
import { computed, onBeforeUnmount, reactive, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import Layout from '@/Layouts/MarketplaceLayout.vue';
import CityPicker from '@/Components/Marketplace/CityPicker.vue';
import DiscoveryMap from '@/Components/Marketplace/DiscoveryMap.vue';
import UserAvatar from '@/Components/Account/UserAvatar.vue';
import FeedPhotoGallery from '@/Components/Marketplace/FeedPhotoGallery.vue';
import FeedPostMenu from '@/Components/Marketplace/FeedPostMenu.vue';
import SearchIcon from '@/Components/Marketplace/SearchIcon.vue';

const props = defineProps({ posts: { type: Object, required: true }, filters: { type: Object, required: true } });
const user = computed(() => usePage().props.auth?.user);
const services = { spaces: 'Properties', haul: 'Vehicles', raketeer: 'Rakets & services' };
const serviceIcons = {
    spaces: 'M3 11l9-8 9 8M5 9v12h14V9M9 21v-8h6v8',
    haul: 'M3 5h12v12H3zM15 9h4l3 4v4h-7M5 17v3h3v-3M17 17v3h3v-3',
    raketeer: 'M3 7h18v14H3zM8 7V3h8v4M3 12l9 4 9-4',
};
const hints = {
    spaces: 'Looking for a 2-bedroom apartment near the market',
    haul: 'Need a van for a house move',
    raketeer: 'Anyone who can repair my washing machine?',
};
const search = ref(props.filters.q);
const filtersOpen = ref(false);
const composing = ref(false);
const selectedCity = ref(null);
const photoPreviews = ref([]);
const replying = ref(null);
const reporting = ref(null);
const deleting = ref(null);
const reportDialog = ref(null);
const deleteDialog = ref(null);
const reportForm = useForm({ reason: '' });
const deleteForm = useForm({});
const deleteError = ref('');
const replies = reactive({});
const liking = reactive({});
const likeErrors = reactive({});
const today = new Date().toISOString().slice(0, 10);

const form = useForm({ service: props.filters.service || 'spaces', title: '', details: '', city: '', neededOn: '', budget: '', photos: [] });

function go(patch = {}) {
    const next = { service: props.filters.service, q: search.value, mine: props.filters.mine ? 1 : '', ...patch };
    router.get('/wanted', Object.fromEntries(Object.entries(next).filter(([, v]) => v)), { preserveState: true, preserveScroll: true });
}
function submit() {
    if (!form.city) {
        form.setError('city', 'Choose a city or municipality.');
        return;
    }
    if (form.photos.length > 4) {
        form.setError('photos', 'Choose up to 4 photos.');
        return;
    }
    form.transform(data => ({ ...data, neededOn: data.neededOn || null, budget: data.budget === '' ? null : data.budget }))
        .post('/wanted', { forceFormData: true, preserveScroll: true, onSuccess: () => { form.reset(); clearPhotoPreviews(); selectedCity.value = null; composing.value = false; } });
}
function clearPhotoPreviews() {
    photoPreviews.value.forEach(url => URL.revokeObjectURL(url));
    photoPreviews.value = [];
}
function choosePhotos(event) {
    clearPhotoPreviews();
    form.photos = Array.from(event.target.files || []);
    form.clearErrors(...Object.keys(form.errors).filter(key => key === 'photos' || key.startsWith('photos.')));
    if (form.photos.length > 4) {
        form.setError('photos', 'Choose up to 4 photos.');
        return;
    }
    photoPreviews.value = form.photos.map(file => URL.createObjectURL(file));
}
onBeforeUnmount(clearPhotoPreviews);
function toggleLike(post) {
    if (liking[post.id]) return;
    liking[post.id] = true;
    likeErrors[post.id] = '';
    const options = { preserveScroll: true, onError: () => { likeErrors[post.id] = 'Could not update your like. Please try again.'; }, onFinish: () => { liking[post.id] = false; } };
    if (post.liked) router.delete(`/wanted/${post.id}/like`, options);
    else router.put(`/wanted/${post.id}/like`, {}, options);
}
function chooseCity(city) {
    selectedCity.value = city;
    form.city = city.label;
    form.clearErrors('city');
}
function clearCity() {
    selectedCity.value = null;
    form.city = '';
}
function setStatus(post, status) { router.patch(`/wanted/${post.id}`, { status }, { preserveScroll: true }); }
function openDelete(post) {
    deleting.value = post;
    deleteError.value = '';
    deleteForm.clearErrors();
    deleteDialog.value.showModal();
}
function remove() {
    if (!deleting.value || deleteForm.processing) return;
    deleteError.value = '';
    deleteForm.delete(`/wanted/${deleting.value.id}`, {
        preserveScroll: true,
        onSuccess: () => deleteDialog.value.close(),
        onError: () => { deleteError.value = 'Could not delete this post. Please try again.'; },
    });
}
function reply(post) {
    router.post(`/wanted/${post.id}/messages`, { body: replies[post.id] || '' }, { preserveScroll: true });
}
function openReport(post) {
    reporting.value = post;
    reportForm.reset();
    reportForm.clearErrors();
    reportDialog.value.showModal();
}
function report() {
    if (!reporting.value || reportForm.processing) return;
    reportForm.post(`/wanted/${reporting.value.id}/reports`, {
        preserveScroll: true,
        onSuccess: () => reportDialog.value.close(),
    });
}
const money = value => `₱${Number(value).toLocaleString()}`;
const day = value => new Date(`${value}T00:00:00`).toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' });
</script>

<template>
    <Layout>
        <Head title="Feed" />
        <div class="wanted-shell">
        <aside class="wanted-side" aria-label="Feed navigation">
            <section class="side-card">
                <h2>Browse</h2>
                <nav aria-label="Feed views">
                    <a href="#" :class="{ current: !filters.service && !filters.mine }" @click.prevent="go({ service: '', mine: '' })"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16" /></svg>All posts</a>
                    <a v-if="user" href="#" :class="{ current: filters.mine }" @click.prevent="go({ mine: 1 })"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M16 7a4 4 0 11-8 0 4 4 0 018 0M4 21v-2a8 8 0 0116 0v2" /></svg>My posts</a>
                    <a v-for="(label, key) in services" :key="key" href="#" :class="{ current: filters.service === key }" @click.prevent="go({ service: key })"><svg viewBox="0 0 24 24" aria-hidden="true"><path :d="serviceIcons[key]" /></svg>{{ label }}</a>
                </nav>
            </section>
            <section v-if="user" class="side-card">
                <h2>Quick links</h2>
                <nav aria-label="Quick links">
                    <Link href="/explore"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 3l6 3 6-3v15l-6 3-6-3-6 3V6zM9 3v15M15 6v15" /></svg>Map</Link>
                    <Link href="/saved-listings"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h12v18l-6-4-6 4z" /></svg>Saved listings</Link>
                    <Link href="/messages"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4h16v13H8l-4 3zM8 9h8M8 13h5" /></svg>Inbox</Link>
                    <Link :href="`/providers/${user.id}`"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M16 7a4 4 0 11-8 0 4 4 0 018 0M4 21v-2a8 8 0 0116 0v2" /></svg>My public profile</Link>
                </nav>
            </section>
            <section class="side-card side-tip">
                <h2>How it works</h2>
                <p>Post what you need. Providers reply privately in your inbox, and only your city or area is shown.</p>
            </section>
        </aside>
        <main class="wanted">
            <header class="wanted-head">
                <div>
                    <p class="wanted-eyebrow">Aadi / Feed</p>
                    <h1>Tell people what you need</h1>
                    <p class="wanted-lede">Post a request and providers reply privately in your inbox. Only your city or area is shown.</p>
                </div>
                <button v-if="user" type="button" class="wanted-cta" @click="composing = !composing">{{ composing ? 'Cancel' : 'Post a request' }}</button>
                <Link v-else href="/login" class="wanted-cta">Log in to post</Link>
            </header>

            <section v-if="composing && !user?.emailVerified" class="verify-notice" role="status">
                <strong>Verify your email to post a request.</strong>
                <p>Open the verification link sent to your email, or request a new one.</p>
                <Link href="/verify-email">Verify your email</Link>
            </section>
            <form v-else-if="composing" class="wanted-form" @submit.prevent="submit">
                <FormSummary :errors="form.errors" :labels="{ service: 'Category', title: 'What you need', neededOn: 'Needed on', budget: 'Budget', details: 'Details', city: 'City', photos: 'Photos', verification: 'Email verification' }" />
                <div class="wanted-fields">
                <label>Category
                    <select v-model="form.service" name="service">
                        <option v-for="(label, key) in services" :key="key" :value="key">{{ label }}</option>
                    </select>
                </label>
                <label class="wide">What do you need?
                    <input v-model="form.title" name="title" :aria-invalid="!!form.errors.title" maxlength="120" :placeholder="hints[form.service]" required />
                    <small v-if="form.errors.title" class="err">{{ form.errors.title }}</small>
                </label>
                <label>Needed on <span class="opt">(optional)</span>
                    <input v-model="form.neededOn" name="neededOn" :aria-invalid="!!form.errors.neededOn" type="date" :min="today" />
                    <small v-if="form.errors.neededOn" class="err">{{ form.errors.neededOn }}</small>
                </label>
                <label>Budget in ₱ <span class="opt">(optional)</span>
                    <input v-model="form.budget" name="budget" type="number" min="0" inputmode="numeric" />
                    <small v-if="form.errors.budget" class="err">{{ form.errors.budget }}</small>
                </label>
                <label class="wide">Details <span class="opt">(optional)</span>
                    <textarea v-model="form.details" name="details" rows="3" maxlength="1000" placeholder="Anything a provider should know. Do not include your exact address or phone number."></textarea>
                    <small v-if="form.errors.details" class="err">{{ form.errors.details }}</small>
                </label>
                <label class="wide">Photos <span class="opt">(optional, up to 4)</span>
                    <input type="file" name="photos" accept="image/jpeg,image/png,image/webp" multiple @change="choosePhotos" />
                    <small>JPG, PNG or WebP, up to 5 MB each. Signed-in users can see your photos, which may contain location details.</small>
                    <small v-if="form.errors.photos" class="err" role="alert">{{ form.errors.photos }}</small>
                    <small v-for="(error, key) in form.errors" v-show="String(key).startsWith('photos.')" :key="key" class="err" role="alert">{{ error }}</small>
                </label>
                <FeedPhotoGallery v-if="photoPreviews.length" :photos="photoPreviews" :title="form.title || 'Photo preview'" :service="form.service" class="wide upload-preview" />
                <p v-if="form.errors.verification" class="err wide" role="alert">{{ form.errors.verification }} <Link id="verification" href="/verify-email">Verify your email</Link></p>
                <button class="wanted-cta" :disabled="form.processing">Post request</button>
                </div>
                <aside class="wanted-location" aria-labelledby="wanted-location-title">
                    <h2 id="wanted-location-title">City or municipality</h2>
                    <p>Choose the area where you need help. Only the city or municipality is saved and shown.</p>
                    <CityPicker id="city" :selected="form.city" clear-label="Clear selection" load-error="City search could not load. Try again." @select="chooseCity" @clear="clearCity" />
                    <small v-if="form.errors.city" class="err" role="alert">{{ form.errors.city }}</small>
                    <DiscoveryMap v-if="selectedCity" :center="[selectedCity.lat, selectedCity.lng]" :searchable="false" :scroll-wheel-zoom="false" :preview="false" aria-label="Selected city map" />
                    <div v-else class="wanted-map-placeholder">Choose a city to see it on the map.</div>
                    <p class="wanted-map-note">The map shows the city center, not an exact address.</p>
                </aside>
            </form>

            <div class="wanted-filters">
                <form class="wanted-search" @submit.prevent="go()">
                    <input v-model="search" type="search" placeholder="Search title or area" aria-label="Search requests" />
                    <button type="button" class="filter-toggle" :aria-expanded="filtersOpen" aria-controls="wanted-filter-options" @click="filtersOpen = !filtersOpen">
                        <SearchIcon name="filters" />
                        <span>Filters</span>
                        <span v-if="filters.service || filters.mine" class="filter-indicator" aria-label="Filters active"></span>
                    </button>
                </form>
                <p v-if="filters.service || filters.mine" class="filter-summary">Showing: {{ [filters.service ? services[filters.service] : '', filters.mine ? 'My posts' : ''].filter(Boolean).join(' · ') }}</p>
                <p v-if="filters.similar" class="filter-summary">Similar to “{{ filters.similar.title }}” · {{ filters.similar.keywords.length ? 'matching title words' : 'no searchable title words' }}. <Link href="/wanted">Clear filter</Link></p>
                <p v-if="filters.post" class="filter-summary">Showing one post. <Link href="/wanted">View all posts</Link></p>
                <div v-show="filtersOpen" id="wanted-filter-options" class="filter-options">
                    <div>
                        <p>Category</p>
                        <nav aria-label="Category">
                            <button type="button" :aria-pressed="!filters.service" @click="go({ service: '' })">All</button>
                            <button v-for="(label, key) in services" :key="key" type="button" :aria-pressed="filters.service === key" @click="go({ service: key })">{{ label }}</button>
                        </nav>
                    </div>
                    <div v-if="user">
                        <p>Posts</p>
                        <nav aria-label="Scope">
                            <button type="button" :aria-pressed="!filters.mine" @click="go({ mine: '' })">Everyone</button>
                            <button type="button" :aria-pressed="filters.mine" @click="go({ mine: 1 })">My posts</button>
                        </nav>
                    </div>
                </div>
            </div>

            <StatePanel v-if="!posts.data.length && posts.current_page > posts.last_page" class="wanted-empty" kind="empty" title="No posts on this page"><Link :href="posts.first_page_url" class="button">Return to the first page</Link></StatePanel>
            <StatePanel v-else-if="!posts.data.length" class="wanted-empty" :kind="filters.mine && !filters.service && !filters.q ? 'empty' : 'no-results'" :title="filters.mine && !filters.service && !filters.q ? 'You have not posted anything yet' : 'No requests match'" :description="filters.mine && !filters.service && !filters.q ? 'Post what you need and providers can respond.' : 'Try another category or area, or clear your search.'"><Link v-if="filters.q || filters.service" href="/wanted" class="button">Clear filters</Link></StatePanel>

            <ul class="wanted-list">
                <li v-for="post in posts.data" :key="post.id" :class="{ closed: post.status === 'closed' }">
                    <header class="wanted-author">
                        <UserAvatar :user="post.author" />
                        <div>
                            <Link :href="`/providers/${post.author.id}`" class="wanted-author-name">{{ post.author.name }}</Link>
                            <time :datetime="post.createdAt">{{ new Date(post.createdAt).toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' }) }}</time>
                        </div>
                        <FeedPostMenu :post="post" @status="setStatus(post, $event)" @delete="openDelete(post)" />
                    </header>
                    <div class="meta">
                        <span class="tag">{{ services[post.service] }}</span>
                        <span v-if="post.status !== 'open'" class="tag muted">{{ post.status === 'removed' ? 'Removed by admin' : 'Closed' }}</span>
                        <span class="where">{{ post.city }}</span>
                    </div>
                    <h2>{{ post.title }}</h2>
                    <p v-if="post.details" class="details">{{ post.details }}</p>
                    <FeedPhotoGallery v-if="post.photos.length" :photos="post.photos" :title="post.title" :service="post.service" class="wanted-photos" />
                    <dl>
                        <div v-if="post.neededOn"><dt>Needed on</dt><dd>{{ day(post.neededOn) }}</dd></div>
                        <div v-if="post.budget !== null"><dt>Budget</dt><dd>{{ money(post.budget) }}</dd></div>
                    </dl>
                    <div class="actions">
                        <button v-if="post.status === 'open'" type="button" class="icon-action like-btn" :aria-label="`${post.liked ? 'Unlike' : 'Like'} post, ${post.likesCount} ${post.likesCount === 1 ? 'like' : 'likes'}`" :title="post.liked ? 'Unlike post' : 'Like post'" :aria-pressed="post.liked" :disabled="liking[post.id]" @click="toggleLike(post)">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 10v10H4a2 2 0 0 1-2-2v-6a2 2 0 0 1 2-2h3Zm0 10h10.2a2 2 0 0 0 2-1.6l1.2-6A2 2 0 0 0 18.4 10H15l.5-3.1a3 3 0 0 0-1.1-2.8L13 3 7 10Z"/></svg>
                            <span aria-hidden="true">{{ post.likesCount }}</span>
                        </button>
                        <span v-else-if="post.likesCount" class="like-count">{{ post.likesCount }} {{ post.likesCount === 1 ? 'like' : 'likes' }}</span>
                        <Link v-if="!post.mine && !user" href="/login" class="icon-action" aria-label="Log in to reply privately" title="Log in to reply privately">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 11.5a8.5 8.5 0 0 1-8.5 8.5 9 9 0 0 1-3.7-.8L4 20.5l1.3-4.1A8.5 8.5 0 1 1 21 11.5Z"/></svg>
                        </Link>
                        <template v-else-if="!post.mine && post.status === 'open'">
                            <button type="button" class="icon-action" aria-label="Reply privately" title="Reply privately" :aria-expanded="replying === post.id" @click="replying = replying === post.id ? null : post.id">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 11.5a8.5 8.5 0 0 1-8.5 8.5 9 9 0 0 1-3.7-.8L4 20.5l1.3-4.1A8.5 8.5 0 1 1 21 11.5Z"/></svg>
                            </button>
                            <button type="button" class="icon-action report-action" aria-label="Report post" title="Report post" aria-haspopup="dialog" @click="openReport(post)">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3.5v17m1-16h11l-2.5 4L18 12H7"/></svg>
                            </button>
                        </template>
                    </div>
                    <p v-if="likeErrors[post.id]" class="err" role="alert">{{ likeErrors[post.id] }}</p>
                    <form v-if="replying === post.id" class="reply" @submit.prevent="reply(post)">
                        <textarea v-model="replies[post.id]" rows="3" maxlength="2000" placeholder="Say how you can help, your rate, and when you are free." required></textarea>
                        <button class="wanted-cta">Send message</button>
                    </form>
                </li>
            </ul>

            <nav v-if="posts.last_page > 1" class="pager" aria-label="Feed pages">
                <Link v-if="posts.prev_page_url" :href="posts.prev_page_url" aria-label="Previous page">Previous</Link>
                <span v-else class="pager-disabled" aria-disabled="true">Previous</span>
                <template v-for="(link, index) in posts.links.slice(1, -1)" :key="index">
                    <span v-if="link.active" class="pager-current" aria-current="page">{{ link.label }}</span>
                    <Link v-else-if="link.url" :href="link.url" :aria-label="`Page ${link.label}`">{{ link.label }}</Link>
                    <span v-else aria-hidden="true">…</span>
                </template>
                <Link v-if="posts.next_page_url" :href="posts.next_page_url" aria-label="Next page">Next</Link>
                <span v-else class="pager-disabled" aria-disabled="true">Next</span>
            </nav>
        </main>
        </div>
        <Teleport to="body">
            <dialog ref="deleteDialog" class="post-dialog" aria-labelledby="delete-post-title" aria-describedby="delete-post-description" @keydown.esc.stop.prevent="!deleteForm.processing && deleteDialog.close()" @cancel="deleteForm.processing && $event.preventDefault()" @close="deleting = null">
                <div class="post-dialog-content">
                    <h2 id="delete-post-title">Delete this post?</h2>
                    <p id="delete-post-description">“{{ deleting?.title }}” and its photos and likes will be permanently deleted. This cannot be undone.</p>
                    <p v-if="deleteError" class="err" role="alert">{{ deleteError }}</p>
                    <div class="post-dialog-actions">
                        <button type="button" class="dialog-cancel" :disabled="deleteForm.processing" autofocus @click="deleteDialog.close()">Cancel</button>
                        <button type="button" class="dialog-delete" :disabled="deleteForm.processing" @click="remove">{{ deleteForm.processing ? 'Deleting…' : 'Delete post' }}</button>
                    </div>
                </div>
            </dialog>
            <dialog ref="reportDialog" class="post-dialog" aria-labelledby="report-post-title" aria-describedby="report-post-description" @keydown.esc.stop.prevent="!reportForm.processing && reportDialog.close()" @cancel="reportForm.processing && $event.preventDefault()" @close="reporting = null">
                <form class="post-dialog-content" @submit.prevent="report">
                    <h2 id="report-post-title">Report post</h2>
                    <p id="report-post-description">Tell us what is wrong with “{{ reporting?.title }}”. Reports are reviewed by administrators.</p>
                    <label class="post-dialog-label" for="report-post-reason">What happened?</label>
                    <textarea id="report-post-reason" v-model="reportForm.reason" rows="5" minlength="10" maxlength="500" required autofocus :aria-invalid="!!reportForm.errors.reason" :aria-describedby="reportForm.errors.reason ? 'report-post-error' : undefined" @input="reportForm.clearErrors('reason')"></textarea>
                    <p class="post-dialog-note">Please do not include sensitive information unless necessary.</p>
                    <p v-if="reportForm.errors.reason" id="report-post-error" class="err" role="alert">{{ reportForm.errors.reason }}</p>
                    <div class="post-dialog-actions">
                        <button type="button" class="dialog-cancel" :disabled="reportForm.processing" @click="reportDialog.close()">Cancel</button>
                        <button type="submit" class="dialog-submit" :disabled="reportForm.processing">{{ reportForm.processing ? 'Sending…' : 'Submit report' }}</button>
                    </div>
                </form>
            </dialog>
        </Teleport>
    </Layout>
</template>

<style scoped>
.wanted-shell { display:grid; grid-template-columns:240px minmax(0, 1fr); gap:32px; max-width:1240px; margin:0 auto; padding:0 24px; align-items:start; }
.wanted-side { position:sticky; top:88px; display:grid; gap:16px; margin-top:56px; }
.side-card { padding:16px; border:1px solid var(--ds-border, var(--line)); border-radius:16px; background:var(--ds-bg-surface, #fff); }
.side-card h2 { margin:0 0 10px; padding:0 8px; color:var(--ds-text-muted, var(--muted)); font-size:var(--aadi-type-caption); letter-spacing:.08em; text-transform:uppercase; }
.side-card nav { display:grid; gap:2px; }
.side-card nav a { display:flex; align-items:center; gap:10px; min-height:40px; padding:0 10px; border-radius:10px; color:var(--ds-text, var(--ink)); font-size:var(--aadi-type-body); font-weight:600; text-decoration:none; transition:background-color 150ms ease; }
.side-card nav a svg { width:var(--aadi-icon-size); height:var(--aadi-icon-size); flex:none; fill:none; stroke:currentColor; stroke-width:1.8; stroke-linecap:round; stroke-linejoin:round; }
.side-card nav a.current { background:color-mix(in srgb, var(--teal) 14%, transparent); color:var(--teal); }
@media (hover:hover) and (pointer:fine) { .side-card nav a:hover { background:var(--ds-bg-subtle, #eff5f1); } }
.side-tip p { margin:0; padding:0 8px; color:var(--ds-text-muted, var(--muted)); font-size:var(--aadi-type-body); line-height:1.55; }
@media (max-width:1023px) { .wanted-shell { display:block; padding:0; } .wanted-side { display:none; } }
.wanted { max-width:960px; margin:0 auto; padding:56px 24px 90px; }
.wanted-shell .wanted { max-width:none; padding-left:0; padding-right:0; }
@media (max-width:1023px) { .wanted-shell .wanted { padding-left:24px; padding-right:24px; } }
.wanted-head { display:flex; flex-wrap:wrap; gap:20px; align-items:flex-end; justify-content:space-between; margin-bottom:32px; }
.wanted-eyebrow { margin:0 0 10px; color:var(--teal); font-size:var(--aadi-type-caption); font-weight:700; letter-spacing:.12em; text-transform:uppercase; }
.wanted-head h1 { margin:0 0 10px; text-wrap:balance; }
.wanted-lede { margin:0; max-width:520px; color:var(--muted); line-height:1.6; text-wrap:pretty; }
.wanted-cta { display:inline-flex; align-items:center; justify-content:center; min-height:44px; padding:0 22px; border:0; border-radius:10px; background:var(--teal); color:#fff; font-weight:700; cursor:pointer; transition:transform .15s ease, opacity .15s ease; }
.wanted-cta:hover { opacity:.9; }
.wanted-cta:active { transform:scale(.98); }
.wanted-cta:disabled { opacity:.6; cursor:default; }
.wanted-form { display:grid; grid-template-columns:minmax(0, 1fr) minmax(0, 1fr); gap:28px; padding:24px; margin-bottom:32px; border:1px solid var(--line); border-radius:14px; background:#fff; }
.wanted-fields { display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:16px; align-content:start; }
.wanted-form label { display:grid; gap:6px; font-size:var(--aadi-type-body); font-weight:700; }
.wanted-fields .wide { grid-column:1 / -1; }
.wanted-form input, .wanted-form select, .wanted-form textarea, .reply textarea, .wanted-filters input { width:100%; padding:10px 12px; border:1px solid var(--line); border-radius:8px; font:inherit; font-weight:400; background:#fff; }
.wanted-fields .wanted-cta { grid-column:1 / -1; justify-self:start; }
.wanted-location { min-width:0; }
.wanted-location h2 { margin:0 0 6px; font-size:var(--aadi-type-body); }
.wanted-location p { margin:0 0 12px; color:var(--muted); font-size:var(--aadi-type-body); line-height:1.5; }
.wanted-location .map-wrap, .wanted-map-placeholder { position:relative; top:0; height:260px; min-height:0; margin-top:12px; }
.wanted-map-placeholder { display:grid; place-items:center; padding:20px; border-radius:14px; background:#edf2ee; color:var(--muted); font-size:var(--aadi-type-body); text-align:center; }
.wanted-location .wanted-map-note { margin:8px 0 0; font-size:var(--aadi-type-caption); }
.verify-notice { margin-bottom:32px; padding:20px 24px; border:1px solid var(--line); border-radius:14px; background:#fff; }
.verify-notice p { margin:6px 0; color:var(--muted); font-size:var(--aadi-type-body); }
.verify-notice a, .wanted-fields .err a { color:var(--teal); text-decoration:underline; font-weight:700; }
.opt { color:var(--muted); font-weight:400; }
.err { color:#b42318; font-weight:400; }
.wanted-filters { display:grid; gap:12px; margin-bottom:24px; }
.wanted-search { display:flex; align-items:stretch; gap:10px; }
.wanted-search input { min-width:0; flex:1; }
.wanted-filters .filter-toggle { display:inline-flex; align-items:center; justify-content:center; gap:7px; min-height:44px; padding:0 14px; border:1px solid var(--line); border-radius:8px; background:#fff; color:var(--teal); white-space:nowrap; }
.filter-toggle[aria-expanded=true] { border-color:var(--teal); }
.filter-indicator { width:7px; height:7px; border-radius:50%; background:var(--teal); }
.filter-summary { margin:0; color:var(--muted); font-size:var(--aadi-type-body); }
.filter-summary a { color:var(--teal); font-weight:700; text-decoration:underline; }
.filter-options { display:flex; flex-wrap:wrap; gap:16px 28px; padding:16px; border:1px solid var(--line); border-radius:10px; background:#fff; }
.filter-options p { margin:0 0 8px; color:var(--muted); font-size:var(--aadi-type-caption); font-weight:700; }
.wanted-filters nav { display:flex; flex-wrap:wrap; gap:6px; }
.wanted-filters button { font-size:var(--aadi-type-body); font-weight:600; cursor:pointer; }
.wanted-filters nav button { min-height:36px; padding:0 14px; border:1px solid var(--line); border-radius:999px; background:transparent; }
.wanted-filters nav button[aria-pressed=true] { border-color:var(--teal); background:var(--teal); color:#fff; }
.wanted-filters button:focus-visible { outline:2px solid var(--teal); outline-offset:2px; }
.wanted-empty { padding:48px 0; color:var(--muted); text-align:center; }
.wanted-empty a { color:var(--teal); text-decoration:underline; }
.wanted-list { display:grid; gap:20px; padding:0; margin:0; list-style:none; }
.wanted-list li { padding:24px; border:1px solid var(--ds-border, var(--line)); border-radius:16px; background:var(--ds-bg-surface, #fff); transition:border-color 160ms ease; }
@media (hover:hover) and (pointer:fine) { .wanted-list li:hover { border-color:color-mix(in srgb, var(--teal) 45%, var(--ds-border, var(--line))); } }
.wanted-list li.closed { opacity:.65; }
.meta { display:flex; flex-wrap:wrap; gap:8px; align-items:center; margin-bottom:10px; font-size:var(--aadi-type-caption); }
.tag { padding:3px 10px; border-radius:999px; background:color-mix(in srgb, var(--teal) 14%, transparent); color:var(--teal); font-weight:700; }
.tag.muted { background:#eee; color:#555; }
.where { color:var(--muted); }
.wanted-list h2 { margin:0 0 8px; font-size:var(--aadi-type-heading); line-height:1.3; letter-spacing:-.01em; text-transform:none; text-wrap:balance; }
.details { margin:0 0 12px; color:var(--ds-text-muted, #405c57); line-height:1.65; white-space:pre-line; overflow-wrap:anywhere; }
dl { display:flex; flex-wrap:wrap; gap:8px 12px; margin:0 0 14px; font-size:var(--aadi-type-body); }
dl > div { padding:8px 14px; border:1px solid var(--ds-border-subtle, var(--line)); border-radius:10px; background:var(--ds-bg-subtle, #f6f9f7); }
dt { color:var(--muted); font-size:var(--aadi-type-caption); text-transform:uppercase; letter-spacing:.06em; }
dd { margin:2px 0 0; font-weight:700; font-variant-numeric:tabular-nums; }
.wanted-author { display:flex; align-items:center; gap:12px; margin-bottom:14px; }
.wanted-author > div:not(.post-menu) { flex:1; min-width:0; }
.wanted-author-name { display:block; font-size:var(--aadi-type-body); font-weight:700; color:var(--ink); }
.wanted-author time { display:block; color:var(--muted); font-size:var(--aadi-type-caption); }
.wanted-photos { margin:14px 0; overflow:hidden; border-radius:12px; }
.upload-preview { overflow:hidden; border-radius:10px; }
.actions { display:flex; flex-wrap:wrap; gap:10px; align-items:center; margin-top:4px; padding-top:6px; border-top:1px solid var(--ds-border-subtle, var(--line)); }
.actions button { display:inline-flex; align-items:center; min-height:38px; padding:0 16px; border:1px solid var(--line); border-radius:8px; background:transparent; font-size:var(--aadi-type-body); font-weight:700; cursor:pointer; }
.actions .icon-action { display:inline-flex; align-items:center; justify-content:center; gap:5px; min-width:44px; min-height:44px; padding:0 6px; border:0; background:transparent; color:var(--teal); cursor:pointer; text-decoration:none; font-size:var(--aadi-type-body); font-weight:700; }
.icon-action svg { width:20px; height:20px; fill:none; stroke:currentColor; stroke-width:1.8; stroke-linecap:round; stroke-linejoin:round; }
.icon-action:hover, .icon-action[aria-expanded=true] { color:#0b504a; }
.icon-action:focus-visible { outline:2px solid var(--teal); outline-offset:2px; }
.icon-action:disabled { opacity:.6; cursor:wait; }
.like-btn[aria-pressed=true] svg { fill:currentColor; }
.actions .report-action { color:#825139; }
.like-count { color:var(--muted); font-size:var(--aadi-type-body); }
.actions .danger { color:#b42318; }
.reply { display:grid; gap:10px; justify-items:start; margin-top:14px; }
.post-dialog { width:min(440px, calc(100% - 32px)); max-height:min(90dvh, 680px); padding:0; overflow:auto; border:1px solid #dce7e4; border-radius:14px; background:#fff; color:#193e3b; box-shadow:0 24px 64px #193e3b30; }
.post-dialog::backdrop { background:#102a2870; }
.post-dialog-content { display:grid; gap:16px; padding:24px; }
.post-dialog h2 { margin:0; font-size:var(--aadi-type-heading); line-height:1.3; }
.post-dialog p { margin:0; line-height:1.5; overflow-wrap:anywhere; }
.post-dialog-label { font-weight:600; }
.post-dialog textarea { width:100%; min-height:130px; padding:12px; resize:vertical; border:1px solid #b8cfca; border-radius:8px; background:#fff; color:#193e3b; font:inherit; font-size:var(--aadi-type-body); line-height:1.5; }
.post-dialog .post-dialog-note { color:#586e6c; font-size:var(--aadi-type-body); }
.post-dialog-actions { display:flex; justify-content:flex-end; gap:8px; }
.post-dialog-actions button { min-height:44px; padding:10px 16px; border:1px solid #cbdedb; border-radius:9px; font:inherit; font-weight:600; cursor:pointer; }
.post-dialog-actions .dialog-cancel { background:#fff; color:#193e3b; }
.post-dialog-actions .dialog-submit { border-color:#137671; background:#137671; color:#fff; }
.post-dialog-actions .dialog-delete { border-color:#b42318; background:#b42318; color:#fff; }
.post-dialog-actions button:disabled { cursor:wait; opacity:.65; }
.post-dialog :is(button,textarea):focus-visible { outline:2px solid #137671; outline-offset:2px; }
.pager { display:flex; flex-wrap:wrap; gap:8px; justify-content:center; align-items:center; margin-top:28px; }
.pager a, .pager-current, .pager-disabled { display:inline-flex; align-items:center; justify-content:center; min-width:44px; min-height:44px; padding:6px 12px; border:1px solid var(--line); border-radius:8px; font-size:var(--aadi-type-body); }
.pager-current { background:var(--teal); border-color:var(--teal); color:#fff; }
.pager-disabled { color:var(--muted); }
.pager a:focus-visible { outline:2px solid var(--teal); outline-offset:2px; }
@media (max-width:640px) {
    .wanted { padding:36px 16px 70px; }
    .wanted-form { grid-template-columns:minmax(0, 1fr); padding:18px; }
    .wanted-location { grid-row:1; }
    .wanted-location .map-wrap, .wanted-map-placeholder { height:220px; }
}
@media (max-width:480px) {
    .post-dialog { width:calc(100% - 24px); }
    .post-dialog-content { padding:20px; }
    .post-dialog-actions { display:grid; grid-template-columns:1fr 1fr; }
}
</style>
