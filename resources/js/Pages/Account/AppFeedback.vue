<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AccountLayout from '@/Layouts/AccountLayout.vue';
import AccountPageHeader from '@/Components/Account/AccountPageHeader.vue';

const props = defineProps({ feedback: { type: Object, default: null } });
const form = useForm({ rating: props.feedback?.rating ?? null, body: props.feedback?.body ?? '' });

function submit() {
    form.put('/app-feedback', { preserveScroll: true });
}
</script>

<template>
    <Head title="App feedback" />
    <AccountLayout>
        <main class="account-page feedback-page">
            <AccountPageHeader title="App feedback" description="Help us make Aadi better for everyone." />
            <form class="feedback-form" @submit.prevent="submit">
                <h2>How is your experience with Aadi?</h2>
                <p>Your rating and optional feedback are private to the Aadi team. You can update them any time.</p>
                <fieldset :aria-describedby="form.errors.rating ? 'feedback-rating-error' : undefined">
                    <legend>Your rating <span>(required)</span></legend>
                    <div class="stars">
                        <label v-for="rating in 5" :key="rating">
                            <input v-model.number="form.rating" type="radio" name="rating" :value="rating" required />
                            <span :class="{ selected: form.rating >= rating }" aria-hidden="true">★</span>
                            <span class="sr-only">{{ rating }} {{ rating === 1 ? 'star' : 'stars' }}</span>
                        </label>
                    </div>
                    <p v-if="form.errors.rating" id="feedback-rating-error" class="error" role="alert">{{ form.errors.rating }}</p>
                </fieldset>
                <label for="feedback-body" class="field-label">Tell us more <span>(optional)</span></label>
                <textarea id="feedback-body" v-model="form.body" rows="5" maxlength="2000" placeholder="What works well, or what could we improve?" :aria-invalid="!!form.errors.body" :aria-describedby="form.errors.body ? 'feedback-body-error' : undefined" />
                <p v-if="form.errors.body" id="feedback-body-error" class="error" role="alert">{{ form.errors.body }}</p>
                <p class="note">Please do not include passwords, payment details, or other sensitive information.</p>
                <button type="submit" class="button primary" :disabled="form.processing">{{ form.processing ? 'Saving…' : feedback ? 'Update feedback' : 'Send feedback' }}</button>
            </form>
        </main>
    </AccountLayout>
</template>

<style scoped>
.feedback-form { max-width:620px; padding:28px; border:1px solid var(--line); border-radius:var(--ds-radius-xl,14px); background:var(--ds-bg-surface,#fff); }
.feedback-form h2 { margin:0 0 8px; font-size:var(--aadi-type-heading); font-weight:700; color:var(--aadi-dark); }
.feedback-form > p { margin:0 0 24px; color:var(--muted); font-size:var(--aadi-type-body); line-height:1.6; }
fieldset { margin:0 0 24px; padding:0; border:0; }
legend,.field-label { color:var(--aadi-dark); font-size:var(--aadi-type-body); font-weight:700; }
legend span,.field-label span { color:var(--muted); font-weight:500; }
.stars { display:flex; gap:4px; margin-top:8px; }
.stars label { position:relative; display:grid; place-items:center; width:44px; height:44px; cursor:pointer; }
.stars input { position:absolute; width:1px; height:1px; opacity:0; }
.stars label > span[aria-hidden] { font-size:var(--aadi-type-title); line-height:1; color:var(--ds-text-muted,#849791); }
.stars label > span.selected { color:var(--ds-warn,#b26912); }
.stars input:focus-visible + span { outline:2px solid var(--ds-accent,#137671); outline-offset:3px; border-radius:4px; }
.sr-only { position:absolute; width:1px; height:1px; padding:0; margin:-1px; overflow:hidden; clip:rect(0,0,0,0); white-space:nowrap; border:0; }
.field-label { display:block; margin-bottom:8px; }
textarea { display:block; width:100%; min-height:130px; padding:12px; border:1px solid var(--ds-border,#cbded8); border-radius:var(--ds-radius-md,10px); background:var(--ds-input-bg,#fff); color:var(--ds-text,#183e3b); resize:vertical; font:inherit; font-size:var(--aadi-type-body); line-height:1.5; }
textarea:focus-visible { outline:2px solid var(--ds-accent,#137671); outline-offset:2px; }
textarea[aria-invalid=true] { border-color:var(--ds-danger,#b42318); }
.feedback-form .error { margin:8px 0; color:var(--ds-danger-text,#b42318); font-size:var(--aadi-type-body); }
.feedback-form .note { margin:10px 0 22px; font-size:var(--aadi-type-caption); }
.feedback-form .button { min-height:44px; padding:10px 20px; }
.feedback-form .button:disabled { opacity:.6; cursor:wait; }
@media(max-width:600px) { .feedback-form { padding:20px; } }
@media(pointer:coarse) { textarea { font-size:var(--aadi-type-body); } }
</style>
