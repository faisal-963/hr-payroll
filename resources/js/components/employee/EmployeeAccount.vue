<script setup>
import { ref } from 'vue';
import { api } from '../../api';
import { t } from '../../kit/i18n';
import { codes, label } from '../../labels';
import { toast } from '../../toast';
import { useForm } from '../../composables/useForm';
import Badge from '../Badge.vue';
import FormActions from '../FormActions.vue';
import FormField from '../FormField.vue';
import Modal from '../Modal.vue';
import Panel from '../Panel.vue';

/** The sign-in of this person, so they can send requests and see their payslips themselves. */
const props = defineProps({ employee: { type: Object, required: true } });
const emit = defineEmits(['changed']);

const open = ref(false);
const form = useForm({ email: '', password: '', role: 'employee', is_active: true });

function edit() {
    const account = props.employee.account;
    form.reset(account ? { ...account } : { email: props.employee.email ?? '' });
    open.value = true;
}

async function save() {
    if (!(await form.submit((data) => api.put(`/employees/${props.employee.id}/account`, { ...data, password: data.password || null })))) return;
    toast.success(t('account.saved'));
    open.value = false;
    emit('changed');
}
</script>

<template>
    <Panel :title="t('account.title')">
        <template #actions><button class="btn-secondary btn-small" @click="edit">{{ employee.account ? t('common.edit') : t('account.create') }}</button></template>

        <p v-if="!employee.account" class="text-soft">{{ t('account.none') }}</p>
        <template v-else>
            <p class="wrap-break-word"><bdi>{{ employee.account.email }}</bdi></p>
            <p class="mt-2 flex flex-wrap gap-1">
                <Badge :tone="employee.account.role === 'hr' ? 'piece' : 'soft'">{{ label('roles', employee.account.role) }}</Badge>
                <Badge :tone="employee.account.is_active ? 'act' : 'danger'">{{ employee.account.is_active ? t('account.active') : t('account.inactive') }}</Badge>
            </p>
        </template>

        <Modal :open="open" :title="t('account.title')" @close="open = false">
            <form class="space-y-4" @submit.prevent="save">
                <FormField :label="t('fields.email')" name="email" :errors="form.errors">
                    <input v-model="form.fields.email" type="email" class="input" required autocomplete="off" />
                </FormField>
                <FormField :label="t('fields.password')" name="password" :errors="form.errors" :hint="employee.account ? t('account.keepPassword') : t('account.passwordHint')" :optional="Boolean(employee.account)">
                    <input v-model="form.fields.password" type="password" class="input" :required="!employee.account" minlength="8" autocomplete="new-password" />
                </FormField>
                <FormField :label="t('fields.role')" name="role" :errors="form.errors" :hint="t(`account.roles.${form.fields.role}`)">
                    <select v-model="form.fields.role" class="input">
                        <option v-for="code in codes('roles')" :key="code" :value="code">{{ label('roles', code) }}</option>
                    </select>
                </FormField>
                <label class="flex items-center gap-2"><input v-model="form.fields.is_active" type="checkbox" class="size-4 accent-act" /> {{ t('account.activeLabel') }}</label>
                <FormActions :saving="form.saving" @cancel="open = false" />
            </form>
        </Modal>
    </Panel>
</template>
