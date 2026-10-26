<template>
    <NuxtLoadingIndicator :height="3" color="repeating-linear-gradient(to right,#4f46e5,#8b5cf6,#d946ef)" />

    <NuxtLayout>
        <NuxtPage />
    </NuxtLayout>
</template>

<script setup>
import { NuxtLoadingIndicator, NuxtLayout, NuxtPage } from './nuxt-compat';
</script>
