<script setup>
import { api, query } from '../api';
import RecordPicker from '../kit/RecordPicker.vue';

/** Chooses one of the employees the user may see. */
defineProps({ text: String, none: String, required: Boolean });
const model = defineModel({ type: [String, Number], default: '' });
defineEmits(['choose']);

async function search(term) {
    const { data } = await api.get(`/employees${query({ search: term })}`);
    return data.slice(0, 12).map((person) => ({ value: person.id, label: person.name, hint: person.position.title }));
}
</script>

<template>
    <RecordPicker v-model="model" :search="search" :text="text" :none="none" :required="required" @choose="$emit('choose', $event)" />
</template>
