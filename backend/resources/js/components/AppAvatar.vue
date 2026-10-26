<template>
    <span
        class="relative inline-flex shrink-0 items-center justify-center overflow-hidden rounded-full bg-gradient-to-br from-brand-500 to-violet-500 font-semibold text-white select-none"
        :class="sizes[size]"
        :title="name || ''"
    >
        <img v-if="src" :src="src" :alt="name || 'Photo'" class="h-full w-full object-cover" />
        <template v-else>{{ letters }}</template>
    </span>
</template>

<script setup>
import { computed } from 'vue';

/*
| A person's photo, or their initials when there is none.
|
| The API stores a Cloudinary URL or a path on its own public disk, so `photo`
| is passed through mediaUrl() before it is used as a src.
*/
const props = defineProps({
    name: { type: String, default: '' },
    photo: { type: String, default: '' },
    size: { type: String, default: 'md' },
});

const sizes = {
    xs: 'h-7 w-7 text-[10px]',
    sm: 'h-9 w-9 text-xs',
    md: 'h-11 w-11 text-sm',
    lg: 'h-16 w-16 text-lg',
    xl: 'h-24 w-24 text-2xl',
};

const { initials, mediaUrl } = useFormat();

const src = computed(() => mediaUrl(props.photo));
const letters = computed(() => initials(props.name));
</script>
