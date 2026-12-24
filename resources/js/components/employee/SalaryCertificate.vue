<script setup>
import { ref } from 'vue';
import { api, query } from '../../api';
import { t } from '../../kit/i18n';
import { toast } from '../../toast';
import FormActions from '../FormActions.vue';
import FormField from '../FormField.vue';
import Modal from '../Modal.vue';

/** The button that makes a salary certificate as a PDF, after asking who it is for. */
const props = defineProps({ employee: { type: Object, required: true } });

const open = ref(false);
const addressedTo = ref('');
const busy = ref(false);

async function download() {
    busy.value = true;
    try {
        await api.download(`/employees/${props.employee.id}/salary-certificate${query({ addressed_to: addressedTo.value.trim() })}`, `salary-certificate-${props.employee.code}.pdf`);
        open.value = false;
    } catch (e) {
        toast.error(e.message);
    } finally {
        busy.value = false;
    }
}
</script>

<template>
    <button type="button" class="btn-secondary btn-small" @click="open = true">{{ t('certificate.title') }}</button>

    <Modal :open="open" :title="t('certificate.title')" @close="open = false">
        <form class="space-y-4" @submit.prevent="download">
            <FormField :label="t('certificate.addressedTo')" :hint="t('certificate.hint')" optional>
                <input v-model="addressedTo" class="input" maxlength="150" />
            </FormField>
            <FormActions :saving="busy" :label="t('certificate.download')" @cancel="open = false" />
        </form>
    </Modal>
</template>
