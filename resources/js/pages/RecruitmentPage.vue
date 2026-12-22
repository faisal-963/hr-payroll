<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { api } from '../api';
import { date } from '../format';
import { t } from '../kit/i18n';
import { useNewForm } from '../composables/useNewForm';
import { useResource } from '../composables/useResource';
import Badge from '../components/Badge.vue';
import ConfirmDialog from '../components/ConfirmDialog.vue';
import EmptyState from '../components/EmptyState.vue';
import LoadError from '../components/LoadError.vue';
import PageHeader from '../components/PageHeader.vue';
import Panel from '../components/Panel.vue';
import Skeleton from '../components/Skeleton.vue';
import VacancyFormModal from '../components/VacancyFormModal.vue';

const router = useRouter();
const vacancies = useResource(() => '/vacancies');
const creating = useNewForm();
const editing = ref(null);
const deleting = ref(null);
</script>

<template>
    <PageHeader :title="t('nav.recruitment')" :subtitle="t('recruitment.subtitle')">
        <div class="flex flex-wrap items-center gap-2">
            <a href="/careers" target="_blank" class="btn-secondary">{{ t('recruitment.page') }}</a>
            <button class="btn" @click="creating = true">{{ t('recruitment.new') }}</button>
        </div>
    </PageHeader>

    <Panel>
        <LoadError v-if="vacancies.error" :error="vacancies.error" @retry="vacancies.load" />
        <Skeleton v-else-if="!vacancies.data" class="h-40 w-full" />
        <EmptyState v-else-if="!vacancies.data.length" :title="t('recruitment.empty')"><button class="btn" @click="creating = true">{{ t('recruitment.new') }}</button></EmptyState>
        <div v-else class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ t('fields.position') }}</th>
                        <th>{{ t('fields.department') }}</th>
                        <th>{{ t('fields.status') }}</th>
                        <th class="num">{{ t('recruitment.candidates') }}</th>
                        <th class="num">{{ t('recruitment.hired') }}</th>
                        <th>{{ t('recruitment.since') }}</th>
                        <th><span class="sr-only">{{ t('common.actions') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="vacancy in vacancies.data" :key="vacancy.id">
                        <td><RouterLink :to="`/recruitment/${vacancy.id}`" class="link"><bdi>{{ vacancy.position.title }}</bdi></RouterLink></td>
                        <td class="text-soft"><bdi>{{ vacancy.department }}</bdi></td>
                        <td><Badge :tone="vacancy.is_open ? 'act' : 'soft'">{{ vacancy.is_open ? t('recruitment.open') : t('recruitment.closed') }}</Badge></td>
                        <td class="num">{{ vacancy.candidates }}</td>
                        <td class="num">{{ t('structure.filled', { filled: vacancy.hired, planned: vacancy.openings }) }}</td>
                        <td class="text-soft">{{ date(vacancy.created_at) }}</td>
                        <td class="text-end">
                            <button class="row-action" @click="editing = vacancy">{{ t('common.edit') }}</button>
                            <button class="row-action-danger" @click="deleting = vacancy">{{ t('common.delete') }}</button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </Panel>

    <VacancyFormModal :open="creating" @close="creating = false" @saved="(vacancy) => router.push(`/recruitment/${vacancy.id}`)" />
    <VacancyFormModal :open="Boolean(editing)" :vacancy="editing" @close="editing = null" @saved="vacancies.load" />
    <ConfirmDialog
        :open="Boolean(deleting)"
        :message="t('recruitment.deleteText')"
        :action="() => api.del(`/vacancies/${deleting.id}`)"
        @close="deleting = null"
        @done="vacancies.load"
    />
</template>
