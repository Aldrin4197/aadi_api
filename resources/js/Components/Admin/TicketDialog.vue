<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue';
import axios from 'axios';

const props = defineProps({
    ticketId: { type: String, required: true },
    options: { type: Object, required: true },
    me: { type: String, default: null },
});
const emit = defineEmits(['close', 'changed']);

const dialog = ref(null);
const thread = ref(null);
const ticket = ref(null);
const loadError = ref('');
const busy = ref(false);
const error = ref('');
const kind = ref('reply');
const body = ref('');

const mine = computed(() => ticket.value && ticket.value.assignedToId === props.me);
const dateText = value => (value ? new Date(value).toLocaleString('en-PH', { dateStyle: 'medium', timeStyle: 'short' }) : '—');
const span = (from, to) => {
    if (!from || !to) return '—';
    const minutes = Math.max(0, Math.round((new Date(to) - new Date(from)) / 60000));
    if (minutes < 60) return `${minutes} min`;
    return minutes < 2880 ? `${(minutes / 60).toFixed(1)} h` : `${Math.round(minutes / 1440)} days`;
};

async function load() {
    try {
        const { data } = await axios.get(`/admin/tickets/${props.ticketId}`);
        ticket.value = data.ticket;
        loadError.value = '';
        await nextTick();
        if (thread.value) thread.value.scrollTop = thread.value.scrollHeight;
    } catch {
        loadError.value = 'This ticket could not be loaded.';
    }
}
async function send(method, url, payload) {
    if (busy.value) return;
    busy.value = true;
    error.value = '';
    try {
        const { data } = await axios({ method, url, data: payload });
        ticket.value = data.ticket;
        emit('changed');
        await nextTick();
        if (thread.value) thread.value.scrollTop = thread.value.scrollHeight;
        return true;
    } catch (failure) {
        const errors = failure.response?.data?.errors;
        error.value = errors ? Object.values(errors).flat().join(' ') : 'That did not save. Please try again.';
        return false;
    } finally {
        busy.value = false;
    }
}
const update = changes => send('patch', `/admin/tickets/${props.ticketId}`, changes);
async function post() {
    if (body.value.trim().length < 2) return;
    if (await send('post', `/admin/tickets/${props.ticketId}/messages`, { kind: kind.value, body: body.value.trim() })) body.value = '';
}

let overflow, opener;
onMounted(() => {
    opener = window.document.activeElement;
    overflow = window.document.body.style.overflow;
    window.document.body.style.overflow = 'hidden';
    dialog.value.showModal();
    load();
});
onBeforeUnmount(() => { dialog.value?.close(); window.document.body.style.overflow = overflow; opener?.focus?.(); });
</script>

<template>
    <Teleport to=".admin-shell">
        <dialog ref="dialog" class="ticket" aria-labelledby="ticket-title" @close="emit('close')" @click="event => { if (event.target === dialog) dialog.close(); }">
            <p v-if="loadError" class="load-error" role="alert">{{ loadError }} <button type="button" class="btn btn-sm" @click="load">Try again</button></p>
            <template v-else-if="ticket">
                <header>
                    <div>
                        <p class="ref">{{ ticket.reference }} · {{ options.categories[ticket.category] }}</p>
                        <h2 id="ticket-title">{{ ticket.subject }}</h2>
                        <p class="who"><strong>{{ ticket.name }}</strong> · <a :href="`mailto:${ticket.email}`">{{ ticket.email }}</a><span v-if="ticket.member" class="tag">Aadi member</span><span v-else class="tag plain">Guest</span></p>
                    </div>
                    <button type="button" class="close" aria-label="Close ticket" autofocus @click="dialog.close()">×</button>
                </header>

                <div class="grid">
                    <section class="main" aria-label="Conversation">
                        <div ref="thread" class="thread">
                            <article class="bubble original">
                                <span class="meta">{{ ticket.name }} · {{ dateText(ticket.createdAt) }}</span>
                                <p>{{ ticket.message }}</p>
                            </article>
                            <template v-for="message in ticket.messages" :key="message.id">
                                <p v-if="message.kind === 'event'" class="event">{{ message.body }} <span>{{ message.author }} · {{ dateText(message.createdAt) }}</span></p>
                                <article v-else class="bubble" :class="message.kind">
                                    <span class="meta">
                                        <strong>{{ message.kind === 'note' ? 'Internal note' : 'Reply sent' }}</strong> · {{ message.author }} · {{ dateText(message.createdAt) }}
                                        <em v-if="message.kind === 'reply'" :class="message.emailed ? 'ok' : 'warn'">{{ message.emailed ? 'Emailed' : 'Not emailed' }}</em>
                                    </span>
                                    <p>{{ message.body }}</p>
                                </article>
                            </template>
                        </div>

                        <form class="composer" @submit.prevent="post">
                            <div class="kinds tabs" role="group" aria-label="Message type">
                                <button type="button" :aria-pressed="kind === 'reply'" @click="kind = 'reply'">Reply to {{ ticket.name.split(' ')[0] }}</button>
                                <button type="button" :aria-pressed="kind === 'note'" @click="kind = 'note'">Internal note</button>
                            </div>
                            <label class="sr-only" for="ticket-body">{{ kind === 'reply' ? 'Reply' : 'Internal note' }}</label>
                            <textarea id="ticket-body" v-model="body" rows="4" maxlength="4000" :placeholder="kind === 'reply' ? `Written to ${ticket.email} by email.` : 'Only visible to admins.'" :disabled="busy" />
                            <div class="composer-foot">
                                <small>{{ kind === 'reply' ? 'Sends an email and marks the first response.' : 'Saved to the ticket history. Not emailed.' }}</small>
                                <button type="submit" class="btn btn-primary" :disabled="busy || body.trim().length < 2">{{ busy ? 'Sending…' : kind === 'reply' ? 'Send reply' : 'Save note' }}</button>
                            </div>
                        </form>
                        <p v-if="error" class="error" role="alert">{{ error }}</p>
                    </section>

                    <aside aria-label="Ticket details">
                        <label>Status
                            <select :value="ticket.status" :disabled="busy" @change="update({ status: $event.target.value })"><option v-for="(label, key) in options.statuses" :key="key" :value="key">{{ label }}</option></select>
                        </label>
                        <label>Priority
                            <select :value="ticket.priority" :disabled="busy" @change="update({ priority: $event.target.value })"><option v-for="(label, key) in options.priorities" :key="key" :value="key">{{ label }}</option></select>
                        </label>
                        <div class="assign">
                            <label>Assigned to
                                <select :value="ticket.assignedToId || ''" :disabled="busy" @change="update({ assignee: $event.target.value || 'none' })">
                                    <option value="">Nobody yet</option>
                                    <option v-for="admin in options.staff" :key="admin.id" :value="admin.id">{{ admin.name }}{{ admin.id === me ? ' (you)' : '' }}</option>
                                </select>
                            </label>
                            <button v-if="!mine" type="button" class="btn" :disabled="busy" @click="update({ assignee: 'me' })">Assign to me</button>
                        </div>
                        <button v-if="!['resolved', 'closed'].includes(ticket.status)" type="button" class="btn btn-primary" :disabled="busy" @click="update({ status: 'resolved' })">Mark as resolved</button>
                        <dl>
                            <dt>Opened</dt><dd>{{ dateText(ticket.createdAt) }}</dd>
                            <dt>First response</dt><dd>{{ ticket.firstResponseAt ? `${dateText(ticket.firstResponseAt)} (${span(ticket.createdAt, ticket.firstResponseAt)})` : 'Not yet' }}</dd>
                            <dt>Resolved</dt><dd>{{ ticket.resolvedAt ? `${dateText(ticket.resolvedAt)} (${span(ticket.createdAt, ticket.resolvedAt)})` : 'Not yet' }}</dd>
                        </dl>
                    </aside>
                </div>
            </template>
            <p v-else class="loading" role="status">Loading ticket…</p>
        </dialog>
    </Teleport>
</template>

<style scoped>
.ticket { margin:auto; width:min(1040px, calc(100% - 32px)); max-height:calc(100dvh - 32px); overflow:auto; overscroll-behavior:contain; border:0; border-radius:var(--ds-radius-xl); padding:0; background:var(--ds-bg-surface); color:var(--ds-text); font-family:Quicksand, system-ui, sans-serif; box-shadow:var(--ds-shadow); }
.ticket::backdrop { background:var(--ds-overlay); }
.ticket header { display:flex; justify-content:space-between; gap:20px; padding:22px 24px; border-bottom:1px solid var(--ds-border); }
.ref { font-size:var(--aadi-type-caption); color:var(--ds-text-muted); margin:0 0 6px; font-weight:700; letter-spacing:.03em; }
.ticket h2 { font-size:var(--aadi-type-heading); font-weight:700; margin:0; overflow-wrap:anywhere; }
.who { margin:10px 0 0; font-size:var(--aadi-type-body); color:var(--ds-text); }
.who a { color:var(--ds-accent); text-decoration:underline; }
.tag { margin-left:10px; padding:3px 8px; border-radius:999px; background:var(--ds-good-bg); color:var(--ds-good); font-size:var(--aadi-type-caption); font-weight:700; }
.tag.plain { background:var(--ds-bg-subtle); color:var(--ds-text-muted); }
.close { width:var(--ds-control-h); height:var(--ds-control-h); font-size:var(--aadi-type-heading); flex:none; border-radius:var(--ds-radius-md); cursor:pointer; background:transparent; color:var(--ds-text); border-color:transparent; }
.grid { display:grid; grid-template-columns:minmax(0, 1fr) 290px; }
.main { padding:20px 24px; min-width:0; display:flex; flex-direction:column; gap:16px; }
aside { padding:20px 22px; background:var(--ds-bg-subtle); border-left:1px solid var(--ds-border); display:flex; flex-direction:column; gap:16px; }
.thread { display:flex; flex-direction:column; gap:12px; max-height:340px; overflow-y:auto; padding-right:4px; }
.bubble { padding:12px 14px; border-radius:var(--ds-radius-lg); background:var(--ds-bg-subtle); max-width:92%; }
.bubble.original { background:var(--ds-bg-surface); border:1px solid var(--ds-border); }
.bubble.reply { background:var(--ds-info-bg); align-self:flex-end; color:var(--ds-info); }
.bubble.note { background:var(--ds-warn-bg); align-self:flex-end; color:var(--ds-warn-text); }
.bubble p { margin:6px 0 0; font-size:var(--aadi-type-body); line-height:1.6; white-space:pre-wrap; overflow-wrap:anywhere; }
.meta { display:block; font-size:var(--aadi-type-caption); color:var(--ds-text-muted); }
.meta em { margin-left:8px; font-style:normal; font-weight:700; }
.meta em.ok { color:var(--ds-good); }
.meta em.warn { color:var(--ds-warn-text); }
.event { margin:0; text-align:center; font-size:var(--aadi-type-caption); color:var(--ds-text-muted); }
.event span { display:block; font-size:var(--aadi-type-caption); color:var(--ds-text-muted); }
.composer { display:flex; flex-direction:column; gap:10px; }
.kinds { align-self:flex-start; }
.ticket textarea, .ticket select { width:100%; }
.ticket select { min-height:var(--ds-control-h); }
.composer-foot { display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; }
.composer-foot small { color:var(--ds-text-muted); font-size:var(--aadi-type-caption); }
.error { color:var(--ds-danger-text); font-size:var(--aadi-type-body); margin:0; }
aside label { display:grid; gap:6px; font-size:var(--aadi-type-caption); font-weight:700; text-transform:uppercase; letter-spacing:.04em; color:var(--ds-text-muted); }
.assign { display:flex; flex-direction:column; gap:6px; font-size:var(--aadi-type-caption); }
.assign span { font-size:var(--aadi-type-caption); font-weight:700; text-transform:uppercase; letter-spacing:.04em; color:var(--ds-text-muted); }
.assign strong { font-size:var(--aadi-type-body); }
aside dl { margin:0; display:grid; gap:4px; font-size:var(--aadi-type-caption); }
aside dt { font-size:var(--aadi-type-caption); font-weight:700; text-transform:uppercase; letter-spacing:.04em; color:var(--ds-text-muted); margin-top:8px; }
aside dd { margin:0; }
.loading, .load-error { padding:48px 24px; text-align:center; font-size:var(--aadi-type-body); color:var(--ds-text-muted); margin:0; }
.load-error { color:var(--ds-danger-text); }
.load-error button { margin-left:8px; text-decoration:underline; color:var(--ds-accent); cursor:pointer; background:transparent; border-color:transparent; }
.ticket button:disabled, .ticket select:disabled { opacity:.55; cursor:not-allowed; }
.ticket :is(button, a, select, textarea):focus-visible { outline:3px solid var(--ds-focus); outline-offset:2px; }
@media (max-width:820px) {
  .grid { grid-template-columns:1fr; }
  aside { border-left:0; border-top:1px solid var(--ds-border); order:-1; }
  .ticket { width:calc(100% - 16px); max-height:calc(100dvh - 16px); }
  .ticket header, .main { padding:18px; }
  .bubble { max-width:100%; }
}
</style>
