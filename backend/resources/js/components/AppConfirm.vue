<template>
    <AppModal :open="state.open" size="sm" :title="state.title" @close="answer(false)">
        <p v-if="state.message" class="text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ state.message }}</p>
        <slot />

        <template #footer>
            <button type="button" class="btn btn-secondary" @click="answer(false)">{{ state.cancelLabel }}</button>
            <button type="button" class="btn" :class="state.tone === 'danger' ? 'btn-danger' : 'btn-primary'" @click="answer(true)">
                {{ state.confirmLabel }}
            </button>
        </template>
    </AppModal>
</template>

<script setup>
/*
| The one confirmation dialog, mounted once in each layout.
|
| Pages never mount this themselves - they call `useConfirm().ask(...)` and
| await the answer, so a page only ever carries the question:
|
|   if (!(await confirm.ask({ title: 'Delete this invoice?' }))) return;
*/
const { state, answer } = useConfirm();
</script>
