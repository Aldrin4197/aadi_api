<script setup>
import { ref } from 'vue';
import CityPicker from '@/Components/Marketplace/CityPicker.vue';

const props = defineProps({ modelValue: { type: String, default: '' }, id: String, required: Boolean, maxlength: { type: Number, default: 255 }, area: Boolean });
const emit = defineEmits(['update:modelValue']);
const selected = ref('');

function chooseCity(city) {
    selected.value = city.label;
    emit('update:modelValue', city.label);
}
function clearCity() {
    selected.value = '';
    if (!props.area) emit('update:modelValue', '');
}
function inputLocation(event) {
    if (props.area) selected.value = '';
    emit('update:modelValue', event.target.value);
}
</script>

<template>
    <div class="address-city">
        <input :id="id" :value="modelValue" :required="required" :maxlength="maxlength" :autocomplete="area ? 'street-address' : 'address-level2'" :placeholder="area ? 'Address or service area' : 'City or municipality'" @input="inputLocation" />
        <CityPicker :selected="area ? selected : modelValue" clear-label="Clear city selection" @select="chooseCity" @clear="clearCity" />
        <small v-if="area">Choose a city as a starting point, then add the address or service area above. Choosing another city replaces the text above.</small>
        <small v-else>Search the city directory or enter a city manually.</small>
    </div>
</template>

<style scoped>
.address-city { display:grid; gap:8px; min-width:0; }
.address-city > input { width:100%; min-height:44px; padding:10px 12px; border:1px solid #cbded9; border-radius:9px; background:#fff; font-size:var(--aadi-type-body); }
.address-city small { color:#586e6c; line-height:1.5; font-size:var(--aadi-type-caption); }
</style>
