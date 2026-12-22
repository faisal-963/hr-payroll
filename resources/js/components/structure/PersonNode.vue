<script setup>
import { computed } from 'vue';
import { t } from '../../kit/i18n';

/** A person, and the people who report to them underneath. */
const props = defineProps({ person: { type: Object, required: true } });

const count = (node) => node.children.reduce((sum, child) => sum + 1 + count(child), 0);
const below = computed(() => count(props.person));
</script>

<template>
    <li>
        <details v-if="person.children.length" open>
            <summary class="person">
                <RouterLink :to="`/employees/${person.id}`" class="link"><bdi>{{ person.name }}</bdi></RouterLink>
                <span class="text-soft"><bdi>{{ person.position }}</bdi></span>
                <span class="ms-auto text-sm text-soft">{{ t('structure.below', { n: below }) }}</span>
            </summary>
            <ul class="mt-1 ms-4 space-y-1 sm:ms-8"><PersonNode v-for="child in person.children" :key="child.id" :person="child" /></ul>
        </details>
        <div v-else class="person leaf">
            <RouterLink :to="`/employees/${person.id}`" class="link"><bdi>{{ person.name }}</bdi></RouterLink>
            <span class="text-soft"><bdi>{{ person.position }}</bdi></span>
        </div>
    </li>
</template>

<style scoped>
.person { display: flex; flex-wrap: wrap; align-items: baseline; column-gap: .75rem; padding: .4rem .75rem; background: var(--paper); border-inline-start: 4px solid var(--p); }
summary.person { cursor: pointer; }
.leaf { border-color: var(--line); }
</style>
