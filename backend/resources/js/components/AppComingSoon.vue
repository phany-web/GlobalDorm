<template>
    <div>
        <AppPageHeader :title="title" :subtitle="subtitle" :currency="false" />

        <div class="card">
            <AppEmpty :title="t('comingSoon.title', { title: tc(title) })" :message="message" :icon="icon">
                <template #action>
                    <NuxtLink to="/dashboard" class="btn btn-secondary btn-sm">
                        <ArrowLeft class="h-4 w-4" />
                        {{ tc('Back to the overview') }}
                    </NuxtLink>
                </template>
            </AppEmpty>
        </div>
    </div>
</template>

<script setup>
import { ArrowLeft } from '@lucide/vue';

/*
| The standing-in page for a section of the dashboard this app has not been
| given a screen for yet.
|
| The sidebar (utils/constants.js) lists every section the dorm has, and the
| router only knows the pages that exist on disk - so a menu entry pointing at a
| page that was never written cannot go anywhere. Instead of hiding the section
| from the menu and pretending it does not exist, each unported section gets one
| of these: the link works, the visitor is told plainly what they are looking at,
| and the file is deleted the moment the real page takes its place.
*/
defineProps({
    /** The section's name, exactly as the menu spells it. */
    title: { type: String, required: true },
    subtitle: { type: String, default: '' },
    /** One honest line about what is (not yet) here. */
    message: {
        type: String,
        default: 'This part of GSCDorm has not been moved across yet. The menu entry works - the screen behind it is still to come.',
    },
    /** The @lucide/vue component to draw. */
    icon: { type: [Object, Function], required: true },
});

const { t, tc } = useLocale();
</script>
