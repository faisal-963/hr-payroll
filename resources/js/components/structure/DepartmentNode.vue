<script setup>
import { t } from '../../kit/i18n';
import { isLanded } from '../../landed';

/** A department with its positions, and the departments inside it: the component draws itself again for each of them. */
defineProps({ department: { type: Object, required: true } });
defineEmits(['edit', 'remove']); // (what, item, defaults?)

/** What the plan still allows; drawn hatched, like everything that is left. */
const free = (position) => Math.max(0, position.headcount - position.filled);
</script>

<template>
    <li>
        <div class="flex flex-wrap items-center justify-between gap-2 border-s-4 border-piece bg-paper px-3 py-1.5" :class="{ land: isLanded('/departments', department.id) }">
            <h2 class="font-semibold"><bdi>{{ department.name }}</bdi></h2>
            <span>
                <button class="row-action" @click="$emit('edit', 'position', null, { department_id: department.id })">{{ t('structure.newPosition') }}</button>
                <button class="row-action" @click="$emit('edit', 'department', department)">{{ t('common.edit') }}</button>
                <button class="row-action-danger" @click="$emit('remove', 'department', department)">{{ t('common.delete') }}</button>
            </span>
        </div>
        <ul>
            <li
                v-for="position in department.positions"
                :key="position.id"
                class="grid items-center gap-x-4 gap-y-1 border-b border-line px-3 py-2 sm:grid-cols-[minmax(0,1fr)_10rem_6rem_auto]"
                :class="{ land: isLanded('/positions', position.id) }"
            >
                <bdi>{{ position.title }}</bdi>
                <span class="pieces h-3" aria-hidden="true">
                    <span v-if="position.filled" class="bg-piece" :style="{ flex: position.filled }"></span>
                    <span v-if="free(position)" class="hatch" :style="{ flex: free(position) }"></span>
                </span>
                <span class="text-sm tabular-nums" :class="position.filled > position.headcount ? 'text-warn' : 'text-soft'">{{ t('structure.filled', { filled: position.filled, planned: position.headcount }) }}</span>
                <span class="sm:text-end">
                    <button class="row-action" @click="$emit('edit', 'position', { ...position, department_id: department.id })">{{ t('common.edit') }}</button>
                    <button class="row-action-danger" @click="$emit('remove', 'position', position)">{{ t('common.delete') }}</button>
                </span>
            </li>
        </ul>
        <ul v-if="department.children.length" class="mt-2 ms-4 space-y-3 sm:ms-8">
            <DepartmentNode v-for="child in department.children" :key="child.id" :department="child" @edit="(...args) => $emit('edit', ...args)" @remove="(...args) => $emit('remove', ...args)" />
        </ul>
    </li>
</template>
