<script setup>
import { useForm } from '@inertiajs/vue3';

const props = defineProps({ owner: { type: Object, required: true } });
const form = useForm({ aadi_plus_until: props.owner.aadi_plus_until?.slice(0, 10) || '' });
const today = new Date().toISOString().slice(0, 10);
function update(clear = false) {
    if (clear) form.aadi_plus_until = '';
    form.transform(data => ({ ...data, aadi_plus_until: data.aadi_plus_until || null }))
        .patch(`/admin/users/${props.owner.id}/aadi-plus`, { preserveScroll: true });
}
</script>

<template>
    <section class="plus" aria-labelledby="plus-title">
        <h2 id="plus-title">Aadi Plus</h2>
        <p>{{ owner.aadiPlus ? `Active until ${owner.aadi_plus_until?.slice(0, 10)}` : 'No active entitlement' }}. This admin-managed entitlement has no checkout or billing.</p>
        <form @submit.prevent="update()">
            <label>Entitlement end date<input v-model="form.aadi_plus_until" type="date" :min="today" :disabled="form.processing" /></label>
            <div class="actions">
                <button type="submit" class="btn btn-primary" :disabled="form.processing">{{ form.processing ? 'Saving…' : 'Update entitlement' }}</button>
                <button v-if="owner.aadiPlus || form.aadi_plus_until" type="button" class="btn btn-danger" :disabled="form.processing" @click="update(true)">Remove</button>
            </div>
        </form>
        <p v-if="form.errors.aadi_plus_until" role="alert" class="error">{{ form.errors.aadi_plus_until }}</p>
    </section>
</template>

<style scoped>
.plus { color: var(--ds-text); }
h2 { margin: 0; color: var(--ds-text-strong); font-size: var(--aadi-type-body); font-weight: 600; }
p { margin: 8px 0; line-height: 1.5; }
form, label { display: grid; gap: 8px; }
label { margin-top: 12px; }
input { max-width: 400px; }
.actions { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 4px; }
.error { color: var(--ds-danger-text); }
</style>
