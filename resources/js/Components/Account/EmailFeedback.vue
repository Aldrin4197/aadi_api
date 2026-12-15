<script setup>
import { computed, nextTick, ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { showToast } from '@/Components/toast.mjs';
const page = usePage();
const dialog = ref(null);
const outcome = ref(null);
async function openModal(value) {
  outcome.value = value;
  await nextTick();
  if (dialog.value && !dialog.value.open) dialog.value.showModal();
}
function closeModal() { dialog.value?.close(); outcome.value = null; }

watch(() => page.props, props => {
  const sent = props.flash?.verification;
  if (sent === 'verification-link-sent') showToast(`Verification email sent to ${props.auth?.user?.email ?? 'your inbox'}. Check your inbox and spam folder.`);
  else if (sent === 'delivery-failed') showToast('We could not send the verification email. Please try again shortly.', 'error');
  if (props.flash?.emailVerified) openModal(props.flash.emailVerified);
}, { immediate: true });

const alreadyVerified = computed(() => outcome.value === 'already');
</script>
<template>
  <Teleport to="body">
    <dialog v-if="outcome" ref="dialog" class="verified-dialog" aria-labelledby="verified-title" @close="outcome = null" @click="event => { if (event.target === dialog) closeModal(); }">
      <div class="verified-body">
        <span class="verified-mark" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 12.5l4.2 4.2L19 7" /></svg></span>
        <h2 id="verified-title">{{ alreadyVerified ? 'Your email is already verified' : 'Email verified!' }}</h2>
        <p>{{ alreadyVerified ? 'Nothing more to do. Your account is ready.' : `Thanks for confirming ${page.props.auth?.user?.email ?? 'your email'}. Your account now has a verified badge, and you can apply for provider roles.` }}</p>
        <div class="verified-actions">
          <Link href="/become-provider" class="verified-primary" @click="closeModal">Apply for a provider role</Link>
          <button type="button" autofocus @click="closeModal">Continue</button>
        </div>
      </div>
    </dialog>
  </Teleport>
</template>
<style scoped>
@keyframes toast-in { from { opacity: 0; transform: translateY(-8px) scale(.98); } }
.verified-dialog { border: 0; padding: 0; border-radius: 18px; width: min(440px, calc(100vw - 32px)); box-shadow: 0 24px 64px #00000040; color: var(--ds-text,#193e3b); background: var(--ds-bg-surface,#fff); }
.verified-dialog::backdrop { background: #193e3b66; }
.verified-dialog[open] { animation: toast-in 240ms cubic-bezier(.23, 1, .32, 1); }
.verified-body { padding: 32px 28px 26px; text-align: center; }
.verified-mark { display: grid; place-items: center; width: 64px; height: 64px; margin: 0 auto 16px; border-radius: 50%; background: #e3f6ea; }
.verified-mark svg { width: var(--aadi-icon-size); height: var(--aadi-icon-size); fill: none; stroke: #1c8a4c; stroke-width: 2.4; stroke-linecap: round; stroke-linejoin: round; }
.verified-body h2 { margin: 0 0 8px; font-size: var(--aadi-type-heading); font-weight: 650; }
.verified-body p { margin: 0 0 22px; color: var(--ds-text-muted,#64746d); font-size: var(--aadi-type-body); line-height: 1.6; }
.verified-actions { display: grid; gap: 10px; }
.verified-actions a, .verified-actions button { display: flex; align-items: center; justify-content: center; min-height: 46px; border-radius: 10px; font-size: var(--aadi-type-body); font-weight: 600; cursor: pointer; border: 1px solid var(--ds-border,#dce6e2); background: var(--ds-bg-surface,#fff); color: var(--ds-text,#193e3b); }
.verified-actions .verified-primary { background: #167c71; border-color: #167c71; color: #fff; }
@media (prefers-reduced-motion: reduce) { .verified-dialog[open] { animation: none; } }
</style>
